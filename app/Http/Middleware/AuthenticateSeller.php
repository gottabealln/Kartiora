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
            $request->attributes->set('is_admin_demo', false);
            $request->attributes->set('active_vendor', $vendor);
            $request->attributes->set('is_superadmin_impersonating', false);
            return $next($request);
        }

        return redirect('/login');
    }
}
