<?php

namespace App\Http\Middleware;

use App\Models\SupportAgent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSupportStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Kartiora Super Admin session (full control)
        if (session('superadmin_auth')) {
            $request->attributes->set('support_staff', [
                'type'           => 'superadmin',
                'id'             => 0,
                'name'           => (string) session('superadmin_name', 'Super Admin'),
                'email'          => (string) session('superadmin_email', 'connect@kartiora.com'),
                'role'           => 'super_admin',
                'can_edit'       => true,
                'can_manage'     => true,
                'is_super_admin' => true,
            ]);
            return $next($request);
        }

        // 2. Support Agent guard (support_lead | support_agent | auditor)
        if (Auth::guard('support_agent')->check()) {
            /** @var SupportAgent $agent */
            $agent = Auth::guard('support_agent')->user();
            if ($agent && $agent->active) {
                $request->attributes->set('support_staff', [
                    'type'           => 'agent',
                    'id'             => (int) $agent->id,
                    'name'           => $agent->name,
                    'email'          => $agent->email,
                    'role'           => $agent->role,
                    'can_edit'       => $agent->canEditTickets(),
                    'can_manage'     => $agent->canManageTeamAndSettings(),
                    'is_super_admin' => $agent->isSuperAdmin(),
                ]);
                return $next($request);
            }
            Auth::guard('support_agent')->logout();
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'error' => 'Support staff authentication required.'], 401);
        }

        return redirect('/superadmin/login')->with('error', 'Please sign in as Super Admin or Support Staff.');
    }
}
