<?php

namespace App\Http\Middleware;

use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        // Guest Demo Preview Mode (?preview=demo) is publicly accessible
        if ($request->query('preview') === 'demo') {
            $request->attributes->set('is_admin_demo', true);
            $request->attributes->set('active_vendor', null);
            return $next($request);
        }

        // Super Admin Impersonating a Seller
        if (session('superadmin_auth') && session('superadmin_impersonating_vendor_id')) {
            $vendor = Vendor::find((int) session('superadmin_impersonating_vendor_id'));
            if ($vendor) {
                $request->attributes->set('is_admin_demo', false);
                $request->attributes->set('active_vendor', $vendor);
                $request->attributes->set('is_superadmin_impersonating', true);
                return $next($request);
            }
            session()->forget('superadmin_impersonating_vendor_id');
        }

        // Standard Seller Guard
        if (Auth::guard('seller')->check()) {
            $vendor = Auth::guard('seller')->user();
            $grace  = \App\Services\SubscriptionGraceService::enforceForVendor($vendor);

            $request->attributes->set('is_admin_demo', false);
            $request->attributes->set('active_vendor', $vendor);
            $request->attributes->set('is_superadmin_impersonating', false);
            $request->attributes->set('is_seller_staff', false);
            $request->attributes->set('seller_staff', null);
            $request->attributes->set('subscription_grace', $grace);

            // If past 3-day grace period (suspended), gate Store Studio to /admin/upgrade so seller can renew
            if (!empty($grace['is_suspended']) && !$request->is('admin/upgrade') && !$request->is('admin/upgrade/*')) {
                return redirect('/admin/upgrade')->with('admin_flash', [
                    'type' => 'danger',
                    'msg'  => 'Your subscription expired and the 3-day grace period has ended. Your account is currently suspended — please renew your monthly or annual plan to restore access immediately.',
                ]);
            }

            return $next($request);
        }

        // Seller Staff Guard (scoped to parent vendor + assigned role permissions)
        if (Auth::guard('seller_staff')->check()) {
            $staff  = Auth::guard('seller_staff')->user();
            $vendor = Vendor::find((int) $staff->vendor_id);

            if (!$vendor || ($staff->status ?? '') !== 'active') {
                Auth::guard('seller_staff')->logout();
                return redirect('/login')->with('error', 'Your staff account is inactive. Please contact your store owner.');
            }

            $grace = \App\Services\SubscriptionGraceService::enforceForVendor($vendor);
            if (!empty($grace['is_suspended'])) {
                Auth::guard('seller_staff')->logout();
                return redirect('/login')->with('error', 'This store subscription is currently suspended. Please ask the store owner to renew the plan.');
            }

            $request->attributes->set('is_admin_demo', false);
            $request->attributes->set('active_vendor', $vendor);
            $request->attributes->set('is_superadmin_impersonating', false);
            $request->attributes->set('is_seller_staff', true);
            $request->attributes->set('seller_staff', $staff);
            $request->attributes->set('subscription_grace', $grace);

            // Enforce strict role/tab permissions
            $fallbackUrl = '/admin/' . $staff->firstAllowedTab();
            if ($request->is('admin/upgrade') || $request->is('admin/upgrade/*') || $request->route('tab') === 'staff') {
                return redirect($fallbackUrl)->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'Only the store owner can manage plans and staff accounts.',
                ]);
            }
            if (($request->is('admin/editor') || $request->is('admin/editor/*') || $request->is('admin/themes') || $request->is('admin/themes/*')) && !$staff->canAccessTab('store')) {
                return redirect($fallbackUrl)->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'You do not have permission to edit the storefront or themes.',
                ]);
            }
            if (($request->is('admin/invoices') || $request->is('admin/invoices/*') || $request->is('admin/orders/*')) && !$staff->canAccessTab('orders')) {
                return redirect($fallbackUrl)->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'You do not have permission to access orders or invoices.',
                ]);
            }
            $tab = (string) ($request->route('tab') ?? '');
            if ($tab !== '' && !$staff->canAccessTab($tab)) {
                return redirect($fallbackUrl)->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'You do not have permission to access the "' . ucfirst($tab) . '" section.',
                ]);
            }

            return $next($request);
        }

        return redirect('/login');
    }
}
