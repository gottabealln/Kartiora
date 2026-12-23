<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\Reseller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $clientId = trim((string) config('services.google.client_id'));
        $secret   = trim((string) config('services.google.client_secret'));
        $intent   = in_array($request->query('intent'), ['seller', 'reseller', 'buyer'], true)
            ? (string) $request->query('intent')
            : 'seller';
        $store    = trim((string) $request->query('store', ''));

        $fallbackUrl = match ($intent) {
            'reseller' => '/reseller/login',
            'buyer'    => $store !== '' ? ('/store/' . urlencode($store) . '/login') : '/buyer-profile',
            default    => '/login',
        };

        if ($clientId === '' || $secret === '') {
            return redirect($fallbackUrl)->with('auth_error', 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to your .env file.');
        }

        $state = bin2hex(random_bytes(24));
        session([
            'google_oauth_state'  => $state,
            'google_oauth_intent' => $intent,
            'google_oauth_store'  => $store,
        ]);

        $redirectUri = $this->redirectUri();
        $params = http_build_query([
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function callback(Request $request)
    {
        $intent = (string) session('google_oauth_intent', 'seller');
        $store  = (string) session('google_oauth_store', '');
        $saved  = (string) session('google_oauth_state', '');
        session()->forget(['google_oauth_state', 'google_oauth_intent', 'google_oauth_store']);

        $fallbackUrl = match ($intent) {
            'reseller' => '/reseller/login',
            'buyer'    => $store !== '' ? ('/store/' . urlencode($store) . '/login') : '/buyer-profile',
            default    => '/login',
        };

        if ($request->filled('error')) {
            return redirect($fallbackUrl)->with('auth_error', 'Google Sign-In was cancelled.');
        }

        $state = (string) $request->query('state', '');
        $code  = (string) $request->query('code', '');
        if ($saved === '' || $state === '' || !hash_equals($saved, $state) || $code === '') {
            return redirect($fallbackUrl)->with('auth_error', 'Invalid or expired Google Sign-In session. Please try again.');
        }

        $clientId    = trim((string) config('services.google.client_id'));
        $secret      = trim((string) config('services.google.client_secret'));
        $redirectUri = $this->redirectUri();

        try {
            $tokenResp = $this->httpClient()->asForm()->post('https://oauth2.googleapis.com/token', [
                'code'          => $code,
                'client_id'     => $clientId,
                'client_secret' => $secret,
                'redirect_uri'  => $redirectUri,
                'grant_type'    => 'authorization_code',
            ]);

            if (!$tokenResp->successful()) {
                return redirect($fallbackUrl)->with('auth_error', 'Failed to verify Google authorization code.');
            }

            $accessToken = (string) $tokenResp->json('access_token', '');
            if ($accessToken === '') {
                return redirect($fallbackUrl)->with('auth_error', 'Google did not return an access token.');
            }

            $userResp = $this->httpClient()
                ->withToken($accessToken)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (!$userResp->successful()) {
                return redirect($fallbackUrl)->with('auth_error', 'Could not fetch your Google profile information.');
            }

            $profile  = $userResp->json();
            $email    = strtolower(trim((string) ($profile['email'] ?? '')));
            $verified = !empty($profile['email_verified']);
            $name     = trim((string) ($profile['name'] ?? '')) ?: explode('@', $email)[0];

            if ($email === '' || !$verified) {
                return redirect($fallbackUrl)->with('auth_error', 'Your Google account email must be verified to sign in.');
            }
        } catch (\Throwable $e) {
            return redirect($fallbackUrl)->with('auth_error', 'Google Sign-In error: ' . $e->getMessage());
        }

        if ($intent === 'password_reset' || $intent === 'buyer_password_reset') {
            $isBuyerReset = $intent === 'buyer_password_reset';
            $account = $isBuyerReset
                ? Buyer::whereRaw('LOWER(email) = ?', [$email])->first()
                : Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();

            if (!$account) {
                $roleParam = $isBuyerReset ? ['role' => 'buyer'] : [];
                return redirect()->route('password.request', $roleParam)
                    ->withErrors(['email' => "No " . ($isBuyerReset ? 'buyer' : 'seller') . " account is registered with Google email {$email}."]);
            }

            $resetToken = Str::random(64);
            \Illuminate\Support\Facades\DB::table('password_reset_otps')->where('email', $email)->delete();
            \Illuminate\Support\Facades\DB::table('password_reset_otps')->insert([
                'email'       => $email,
                'otp_hash'    => Hash::make(Str::random(16)),
                'attempts'    => 0,
                'expires_at'  => now()->addMinutes(15),
                'verified_at' => now(),
                'reset_token' => $resetToken,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            session([
                'pw_reset_email' => $email,
                'pw_reset_token' => $resetToken,
                'pw_reset_role'  => $isBuyerReset ? 'buyer' : 'seller',
                'pw_reset_store' => $store,
            ]);

            return redirect()->route('password.reset.form')
                ->with('status', "Google account ({$email}) verified! Enter your new password below.");
        }

        if ($intent === 'reseller') {
            $reseller = Reseller::whereRaw('LOWER(email) = ?', [$email])->first();
            if (!$reseller) {
                return redirect('/reseller/login?mode=register')
                    ->with('auth_error', "Signed in with Google as {$email}. Complete the partner registration details below to create your account!")
                    ->withInput(['email' => $email, 'full_name' => $name, 'name' => $name]);
            }
            Auth::guard('reseller')->login($reseller);
            $request->session()->regenerate();
            return redirect('/reseller/overview');
        }

        if ($intent === 'buyer') {
            $buyer = Buyer::whereRaw('LOWER(email) = ?', [$email])->first();
            $isNewBuyer = false;
            if (!$buyer) {
                $buyer = Buyer::create([
                    'name'          => $name,
                    'email'         => $email,
                    'password_hash' => Hash::make(Str::random(32)),
                ]);
                $isNewBuyer = true;
            }
            $pendingCheckout = session()->pull('buyer_checkout_redirect');
            Auth::guard('buyer')->login($buyer);
            $request->session()->regenerate();

            if (is_string($pendingCheckout) && str_starts_with($pendingCheckout, '/store/')) {
                return redirect($pendingCheckout);
            }

            $storeQs = $store !== '' ? ('&store=' . urlencode($store)) : '';
            if ($isNewBuyer || empty(trim((string) $buyer->address_line)) || empty(trim((string) $buyer->phone))) {
                return redirect('/buyer-profile?view=settings' . $storeQs)
                    ->with('buyer_flash', [
                        'type' => 'success',
                        'msg'  => 'Signed in with Google! Please add your phone number and delivery address below for faster checkout.',
                    ]);
            }
            return redirect('/buyer-profile' . ($store !== '' ? ('?store=' . urlencode($store)) : ''));
        }

        // Default: Seller login
        $vendor = Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();
        if (!$vendor) {
            $baseSlug = Str::slug(explode('@', $email)[0]) ?: 'store';
            $baseSlug = preg_replace('/[^a-z0-9]/', '', strtolower($baseSlug)) ?: 'store';
            $slug     = $baseSlug;
            $suffix   = 1;
            while (Vendor::whereRaw('LOWER(subdomain) = ?', [$slug])->exists()) {
                $slug = $baseSlug . (++$suffix);
            }

            session([
                'pending_seller' => [
                    'from_google'   => true,
                    'business_name' => $name . ' Store',
                    'subdomain'     => $slug,
                    'seller_name'   => $name,
                    'email'         => $email,
                    'password_hash' => Hash::make(Str::random(32)),
                    'plan_tier'     => 'starter',
                    'billing_cycle' => 'monthly',
                ],
            ]);

            return redirect('/seller-onboarding');
        }

        Auth::guard('seller')->login($vendor);
        $request->session()->regenerate();
        session(['vendor_id' => $vendor->id, 'seller_vendor_id' => $vendor->id]);

        if (trim((string) ($vendor->address ?? '')) === '' || trim((string) ($vendor->phone ?? '')) === '') {
            return redirect('/admin/store')->with('admin_flash', [
                'type' => 'info',
                'msg'  => 'Welcome! Please complete your store address, phone number, and business details below.',
            ]);
        }

        return redirect('/admin/store');
    }

    private function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect'));
        return $configured !== '' ? $configured : url('/auth/google/callback');
    }

    private function httpClient()
    {
        $client = Http::acceptJson()->timeout(12);
        $configured = (string) (env('RAZORPAY_CA_BUNDLE') ?: ini_get('curl.cainfo') ?: ini_get('openssl.cafile'));
        if ($configured !== '' && is_file($configured)) {
            return $client->withOptions(['verify' => $configured]);
        }
        foreach (['C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\xampp\\php\\extras\\ssl\\cacert.pem'] as $path) {
            if (is_file($path)) {
                return $client->withOptions(['verify' => $path]);
            }
        }
        return $client;
    }
}
