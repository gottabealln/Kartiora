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

        return redirect('/login');
    }
}
