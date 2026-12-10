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
        $expectedEmail = strtolower(trim((string) config('app.superadmin_email', 'admin@smartb.com')));
        $expectedPass  = (string) config('app.superadmin_pass', 'superadmin123');

        $email    = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($email === $expectedEmail && hash_equals($expectedPass, $password)) {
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
