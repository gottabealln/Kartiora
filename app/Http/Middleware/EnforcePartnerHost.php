<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePartnerHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('testing')) {
            return $next($request);
        }

        $partnerHost = strtolower(trim((string) env('PARTNER_HOST', 'partner.kartiora.com')));
        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));

        // Already on partner.kartiora.com or local dev host
        if (
            $partnerHost === ''
            || $currentHost === $partnerHost
            || in_array($currentHost, ['localhost', '127.0.0.1'], true)
            || filter_var($currentHost, FILTER_VALIDATE_IP)
        ) {
            return $next($request);
        }

        // Preserve Super Admin impersonation session started on kartiora.com/sadm012
        if (session('superadmin_auth') && session('superadmin_impersonating_reseller_id')) {
            return $next($request);
        }

        // Redirect all channel partner portal traffic on kartiora.com -> partner.kartiora.com
        if (in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            $qs = $request->getQueryString();
            if ($request->is('cptr/login')) {
                return redirect()->away('https://' . $partnerHost . '/' . ($qs ? '?' . $qs : ''), 301);
            }

            return redirect()->away('https://' . $partnerHost . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
