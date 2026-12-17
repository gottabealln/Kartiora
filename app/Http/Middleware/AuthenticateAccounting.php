<?php

namespace App\Http\Middleware;

use App\Models\AccountingUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAccounting
{
    /**
     * Enforces accounting access and optional role requirement:
     * - auth.accounting             -> any accounting role (accountant, accounts_manager, auditor) OR superadmin
     * - auth.accounting:write       -> accountant, accounts_manager, or superadmin (blocks auditor)
     * - auth.accounting:manager     -> accounts_manager or superadmin (blocks accountant & auditor)
     */
    public function handle(Request $request, Closure $next, ?string $required = null): Response
    {
        $actorType = null;
        $actorId   = null;
        $actorName = null;
        $actorRole = null;

        if (Auth::guard('accounting')->check()) {
            /** @var AccountingUser $user */
            $user = Auth::guard('accounting')->user();
            if ($user->status !== 'active') {
                Auth::guard('accounting')->logout();
                return redirect('/accounting/login')->with('acc_error', 'Your accounting account is suspended.');
            }
            $actorType = 'accounting_user';
            $actorId   = (int) $user->id;
            $actorName = $user->name;
            $actorRole = $user->role; // accountant | accounts_manager | auditor
        } elseif (session('superadmin_auth')) {
            $actorType = 'superadmin';
            $actorId   = 0;
            $actorName = 'Kartiora Super Admin';
            $actorRole = 'superadmin';
        } else {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
            }
            return redirect('/accounting/login');
        }

        // Role enforcement on the server
        if ($required === 'write' && !in_array($actorRole, ['accountant', 'accounts_manager', 'superadmin'], true)) {
            abort(403, 'Forbidden: read-only Auditor role cannot modify financial records.');
        }
        if ($required === 'manager' && !in_array($actorRole, ['accounts_manager', 'superadmin'], true)) {
            abort(403, 'Forbidden: Accounts Manager or Super Admin role required.');
        }

        $request->attributes->set('acc_actor_type', $actorType);
        $request->attributes->set('acc_actor_id', $actorId);
        $request->attributes->set('acc_actor_name', $actorName);
        $request->attributes->set('acc_actor_role', $actorRole);

        return $next($request);
    }
}
