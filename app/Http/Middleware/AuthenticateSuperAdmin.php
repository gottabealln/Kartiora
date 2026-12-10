<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('superadmin_auth') !== true) {
            return redirect('/superadmin/login');
        }

        return $next($request);
    }
}
