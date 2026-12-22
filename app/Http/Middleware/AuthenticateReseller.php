<?php

namespace App\Http\Middleware;

use App\Models\Reseller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateReseller
{
    public function handle(Request $request, Closure $next): Response
    {
        $reseller = null;
        $isStaff  = false;
        $staffPerms = [];
        $isImpersonating = false;

        // 1. Super Admin impersonating a reseller
        if (session('superadmin_auth') && session('superadmin_impersonating_reseller_id')) {
            $reseller = Reseller::find((int) session('superadmin_impersonating_reseller_id'));
            if ($reseller) {
                $isImpersonating = true;
            } else {
                session()->forget('superadmin_impersonating_reseller_id');
            }
        }

        // 2. Reseller Owner Guard
        if (!$reseller && Auth::guard('reseller')->check()) {
            $candidate = Auth::guard('reseller')->user();
            $grace = \App\Services\SubscriptionGraceService::enforceForReseller($candidate);

            if (!empty($grace['is_suspended']) || ($candidate->status ?? '') === 'suspended') {
                session(['suspended_reseller_id' => (int) $candidate->id]);
                return redirect('/reseller/payment-gateway?recharge=1')->with('rs_flash', [
                    'type' => 'danger',
                    'msg'  => 'Your subscription expired and the 3-day grace period has ended. Your account is suspended — please renew monthly or annually to reactivate.',
                ]);
            }

            if (($candidate->status ?? '') === 'active') {
                $reseller = $candidate;
            } else {
                Auth::guard('reseller')->logout();
                return redirect('/reseller/login')->with('error', 'Your channel partner account is currently ' . $candidate->status . '.');
            }
        }

        // 3. Reseller Staff Guard (scoped strictly to parent reseller_id + tab permissions)
        if (!$reseller && Auth::guard('reseller_staff')->check()) {
            $staff = Auth::guard('reseller_staff')->user();
            $parent = Reseller::find((int) $staff->reseller_id);
            if ($staff->status === 'active' && $parent && $parent->status === 'active') {
                $reseller = $parent;
                $isStaff  = true;
                $staffPerms = [
                    'id'        => (int) $staff->id,
                    'name'      => $staff->name,
                    'role'      => $staff->role_label,
                    'customers' => !empty($staff->perm_customers),
                    'sales'     => !empty($staff->perm_sales),
                    'wallet'    => !empty($staff->perm_wallet),
                    'marketing' => !empty($staff->perm_marketing),
                    'reports'   => !empty($staff->perm_reports),
                ];
            } else {
                Auth::guard('reseller_staff')->logout();
                return redirect('/reseller/login')->with('error', 'This staff account or parent reseller account is inactive.');
            }
        }

        if (!$reseller) {
            return redirect('/reseller/login');
        }

        // Enforce staff tab permissions
        if ($isStaff) {
            $tab = (string) $request->route('tab', 'overview');
            $denied = ($tab === 'staff')
                || ($tab === 'customers' && empty($staffPerms['customers']))
                || ($tab === 'wallet' && empty($staffPerms['wallet']))
                || ($tab === 'marketing' && empty($staffPerms['marketing']));

            if ($denied) {
                return redirect('/reseller/overview')->with('rs_flash', [
                    'type' => 'danger',
                    'msg'  => 'You do not have permission to access that section.',
                ]);
            }
        }

        // Strict tenant binding for downstream controllers & queries
        $request->attributes->set('active_reseller', $reseller);
        $request->attributes->set('reseller_id', (int) $reseller->id);
        $request->attributes->set('is_reseller_staff', $isStaff);
        $request->attributes->set('reseller_staff_perms', $staffPerms);
        $request->attributes->set('is_impersonating_reseller', $isImpersonating);

        return $next($request);
    }
}
