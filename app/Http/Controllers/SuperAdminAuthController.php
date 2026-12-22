<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SuperAdminAuthController extends Controller
{
    public function showLogin()
    {
        if (session('superadmin_auth') === true) {
            return redirect('/superadmin/overview');
        }

        return view('superadmin.login', [
            'error' => session('error'),
        ]);
    }

    public function login(Request $request)
    {
        $isLocal       = app()->environment('local');
        $expectedEmail = strtolower(trim((string) config('app.superadmin_email', $isLocal ? 'connect@kartiora.com' : '')));
        $expectedPass  = (string) config('app.superadmin_pass', $isLocal ? 'superadmin123' : '');

        if ($expectedEmail === '' || $expectedPass === '') {
            return back()->with('error', 'Super Admin credentials are not configured in server environment variables.');
        }

        $email    = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        $passOk = str_starts_with($expectedPass, '$2y$') || str_starts_with($expectedPass, '$argon2')
            ? \Illuminate\Support\Facades\Hash::check($password, $expectedPass)
            : hash_equals($expectedPass, $password);

        if ($email === $expectedEmail && $passOk) {
            $request->session()->regenerate();
            session([
                'superadmin_auth'  => true,
                'superadmin_email' => $expectedEmail,
            ]);
            return redirect('/superadmin/overview');
        }

        return back()->withInput(['email' => $email])->with('error', 'Invalid Super Admin credentials. Use the platform owner login below.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget([
            'superadmin_auth',
            'superadmin_email',
            'superadmin_impersonating_vendor_id',
            'superadmin_impersonating_reseller_id',
        ]);
        $request->session()->regenerateToken();

        return redirect('/superadmin/login');
    }
}
