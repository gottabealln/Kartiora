<?php

namespace App\Http\Controllers;

use App\Models\SellerActivityLog;
use App\Models\Vendor;
use App\Services\PlanCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LandingController extends Controller
{
    public function showLogin(Request $request)
    {
        $planCatalog = PlanCatalogService::getPlanCatalog();
        $selectedPlan = strtolower(trim((string) $request->input('plan', 'starter')));
        if (!isset($planCatalog[$selectedPlan])) {
            $selectedPlan = 'starter';
        }
        $selectedCycle = strtolower(trim((string) $request->input('cycle', 'monthly'))) === 'yearly' ? 'yearly' : 'monthly';
        $mode = $request->query('mode') === 'signup' ? 'signup' : 'login';

        $incomingActivation = strtoupper(trim((string) $request->query('activation', '')));
        if ($incomingActivation !== '') {
            session(['pending_seller_activation_code' => $incomingActivation]);
        }

        return view('auth.login', [
            'planCatalog'   => $planCatalog,
            'selectedPlan'  => $selectedPlan,
            'selectedCycle' => $selectedCycle,
            'mode'          => $mode,
            'error'         => session('error'),
        ]);
    }

    public function handleAuth(Request $request)
    {
        $action = (string) $request->input('action', 'login');
        $planCatalog = PlanCatalogService::getPlanCatalog();
        $selectedPlan = strtolower(trim((string) $request->input('plan', 'starter')));
        if (!isset($planCatalog[$selectedPlan])) {
            $selectedPlan = 'starter';
        }
        $selectedCycle = strtolower(trim((string) $request->input('cycle', 'monthly'))) === 'yearly' ? 'yearly' : 'monthly';

        if ($action === 'login') {
            $email    = strtolower(trim((string) $request->input('email', '')));
            $password = (string) $request->input('password', '');

            if ($email === '' || $password === '') {
                return back()->withInput(['email' => $email])->with('error', 'Please enter both your email and password.');
            }

            $vendor = Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();
            if ($vendor && !empty($vendor->password_hash) && Hash::check($password, $vendor->password_hash)) {
                $request->session()->regenerate();
                Auth::guard('seller_staff')->logout();
                Auth::guard('seller')->login($vendor);
                $request->session()->forget('superadmin_impersonating_vendor_id');

                // If storekeeper signed in with an activation code and wasn't credited yet, credit the sale
                $loginActCode = strtoupper(trim((string) $request->input('activation_code', session('pending_seller_activation_code', ''))));
                if ($loginActCode !== '' && empty($vendor->referred_by_reseller_id)) {
                    try {
                        \App\Services\PartnerTargetService::recordSellerSale(
                            $vendor,
                            $loginActCode,
                            (float) ($vendor->plan_price ?: 999)
                        );
                        $request->session()->forget('pending_seller_activation_code');
                    } catch (\Throwable $e) {
                    }
                }

                try {
                    SellerActivityLog::create([
                        'vendor_id'   => $vendor->id,
                        'action_type' => 'login',
                        'summary'     => 'Signed in to Store Studio',
                        'details'     => 'IP: ' . ($request->ip() ?? 'unknown'),
                    ]);
                } catch (\Throwable $e) {
                    // Do not break login flow
                }

                return redirect('/admin/store');
            }

            // Check Seller Staff Account login
            if (\Illuminate\Support\Facades\Schema::hasTable('vendor_staff')) {
                $staff = \App\Models\VendorStaff::whereRaw('LOWER(email) = ?', [$email])->first();
                if ($staff && !empty($staff->password_hash) && Hash::check($password, $staff->password_hash)) {
                    $parentVendor = Vendor::find((int) $staff->vendor_id);
                    if (!$parentVendor || $staff->status !== 'active') {
                        return back()->withInput(['email' => $email])->with('error', 'This staff account is currently inactive. Please contact your store owner.');
                    }

                    $staff->last_login_at = now();
                    $staff->save();

                    $request->session()->regenerate();
                    Auth::guard('seller')->logout();
                    Auth::guard('seller_staff')->login($staff);
                    $request->session()->forget('superadmin_impersonating_vendor_id');

                    try {
                        SellerActivityLog::create([
                            'vendor_id'   => $parentVendor->id,
                            'action_type' => 'staff_login',
                            'summary'     => 'Staff signed in: ' . $staff->name . ' (' . $staff->role_label . ')',
                            'details'     => 'IP: ' . ($request->ip() ?? 'unknown'),
                        ]);
                    } catch (\Throwable $e) {
                    }

                    return redirect('/admin/' . $staff->firstAllowedTab());
                }
            }

            return back()->withInput(['email' => $email])->with('error', 'These credentials do not match our records.');
        }

        if ($action === 'signup') {
            $reservedSubdomains = ['partner', 'partners', 'reseller', 'resellers', 'cptr', 'admin', 'superadmin', 'sadm012', 'app', 'api', 'www', 'mail', 'smtp', 'billing', 'support', 'store', 'static', 'cdn', 'kartiora'];
            $businessName = trim((string) $request->input('business_name', ''));
            $subdomain    = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->input('subdomain', ''))));
            $email        = strtolower(trim((string) $request->input('email', '')));
            $password     = (string) $request->input('password', '');

            if ($businessName === '' || $subdomain === '' || $email === '' || strlen($password) < 6) {
                return redirect('/login?mode=signup')->withInput()->with('error', 'Please fill all fields (password must be at least 6 characters).');
            }
            if (in_array($subdomain, $reservedSubdomains, true)) {
                return redirect('/login?mode=signup')->withInput()->with('error', "The domain \"{$subdomain}\" is reserved by the platform. Please choose a different store name.");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return redirect('/login?mode=signup')->withInput()->with('error', 'Please enter a valid email address.');
            }

            if (Vendor::whereRaw('LOWER(subdomain) = ?', [$subdomain])->exists()) {
                return redirect('/login?mode=signup')->withInput()->with('error', "The domain \"{$subdomain}.com\" is already taken by another store. Please choose a different domain.");
            }
            if (Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->exists()) {
                return redirect('/login?mode=signup')->withInput()->with('error', 'An account with this email address already exists. Please sign in instead.');
            }

            $activationCode = strtoupper(trim((string) $request->input('activation_code', session('pending_seller_activation_code', ''))));

            session([
                'pending_seller' => [
                    'business_name'   => $businessName,
                    'subdomain'       => $subdomain,
                    'email'           => $email,
                    'password_hash'   => Hash::make($password),
                    'plan_tier'       => $selectedPlan,
                    'billing_cycle'   => $selectedCycle,
                    'activation_code' => $activationCode,
                ],
            ]);

            return redirect('/seller-onboarding');
        }

        return redirect('/login');
    }

    public function logout(Request $request)
    {
        Auth::guard('seller')->logout();
        Auth::guard('seller_staff')->logout();
        $request->session()->forget(['superadmin_impersonating_vendor_id', 'pending_seller']);
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
