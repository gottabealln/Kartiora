<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\ResellerStaff;
use App\Services\InviteCodeService;
use App\Services\ResellerHelperService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ResellerAuthController extends Controller
{
    public static function loginPath(Request $request): string
    {
        $partnerHost = strtolower(trim((string) env('PARTNER_HOST', 'partner.kartiora.com')));
        return strtolower($request->getHost()) === $partnerHost ? '/' : '/cptr/login';
    }

    public static function canSkipKyc($reseller): bool
    {
        if (!$reseller) {
            return false;
        }
        $haystack = strtolower(trim(
            (string) ($reseller->business_name ?? '') . ' ' .
            (string) ($reseller->name ?? '') . ' ' .
            (string) ($reseller->email ?? '')
        ));
        return str_contains($haystack, 'bizora');
    }

    public function showLogin(Request $request)
    {
        $loggedInReseller = null;
        if (Auth::guard('reseller')->check()) {
            $loggedInReseller = Auth::guard('reseller')->user()->toArray();
        } elseif (Auth::guard('reseller_staff')->check()) {
            $staff = Auth::guard('reseller_staff')->user();
            $parent = Reseller::find((int) $staff->reseller_id);
            $loggedInReseller = $parent ? $parent->toArray() : null;
        }

        $basePlans = ResellerHelperService::getBasePlans();
        $settings  = ResellerHelperService::getPlatformSettings();
        $sharePct  = (float) ($settings['kartiora_share_pct'] ?? 60);
        $mode      = $request->query('mode') === 'register' ? 'register' : 'login';
        $selPack   = (int) $request->query('pack', 2500);

        return view('reseller.login', [
            'loggedInReseller' => $loggedInReseller,
            'basePlans'        => $basePlans,
            'sharePct'         => $sharePct,
            'mode'             => $mode,
            'selPack'          => $selPack,
            'error'            => session('error'),
            'info'             => session('info'),
        ]);
    }

    public function handleAuth(Request $request)
    {
        $action = (string) $request->input('action', 'login');

        if ($action === 'login') {
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');

            $reseller = Reseller::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($reseller && Hash::check($pass, $reseller->password_hash)) {
                if (($reseller->status ?? '') === 'pending') {
                    return back()->with('error', 'Your channel partner application is pending Super Admin approval. Please check back shortly.');
                }
                if (in_array($reseller->status ?? '', ['suspended', 'inactive'], true)) {
                    return back()->with('error', 'Your channel partner account is currently ' . $reseller->status . '. Please contact Kartiora Support.');
                }

                $reseller->last_login_at = now();
                $reseller->save();

                $request->session()->regenerate();
                Auth::guard('reseller_staff')->logout();
                Auth::guard('reseller')->login($reseller);
                $request->session()->forget('superadmin_impersonating_reseller_id');

                return redirect('/cptr/overview');
            }

            // Check Reseller Staff login
            $staff = ResellerStaff::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($staff && Hash::check($pass, $staff->password_hash)) {
                $parent = Reseller::find((int) $staff->reseller_id);
                if ($staff->status !== 'active' || !$parent || $parent->status !== 'active') {
                    return back()->with('error', 'This staff account or parent reseller account is inactive.');
                }

                $request->session()->regenerate();
                Auth::guard('reseller')->logout();
                Auth::guard('reseller_staff')->login($staff);
                $request->session()->forget('superadmin_impersonating_reseller_id');

                return redirect('/cptr/overview');
            }

            return back()->with('error', 'Invalid email or password. Try the demo account below.');
        }

        $loginUrl = self::loginPath($request);
        $regUrl   = $loginUrl . '?mode=register';

        if ($action === 'register') {
            $name         = trim((string) $request->input('name', ''));
            $businessName = trim((string) $request->input('business_name', ''));
            $email        = strtolower(trim((string) $request->input('email', '')));
            $phone        = trim((string) $request->input('phone', ''));
            $pass         = (string) $request->input('password', '');
            $inviteCode   = strtoupper(trim((string) $request->input('invite_code', $request->input('referral_code', ''))));

            if ($name === '' || $businessName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                return redirect($regUrl)->withInput()->with('error', 'Please fill your name, business name, valid email, and a password (6+ chars).');
            }

            if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect($regUrl)->withInput()->with('error', 'A channel partner account with this email already exists.');
            }

            if ($inviteCode === '') {
                return redirect($regUrl)->withInput()->with('error', 'A valid Invite Code is required to register as a Channel Partner.');
            }

            $preview = InviteCodeService::preview($inviteCode);
            if (!$preview['ok']) {
                return redirect($regUrl)->withInput()->with('error', $preview['error'] ?? 'Invalid or expired invite code.');
            }

            // Invite-code registration (KYC & Bank Details are collected right after initial login)
            $redeem = InviteCodeService::redeemAndRegister($inviteCode, [
                'name'          => $name,
                'business_name' => $businessName,
                'email'         => $email,
                'phone'         => $phone,
                'password'      => $pass,
            ], $request->ip());

            if (!$redeem['ok']) {
                return redirect($regUrl)->withInput()->with('error', $redeem['error']);
            }

            $created = $redeem['reseller'];
            if ($created->status === 'active') {
                $request->session()->regenerate();
                Auth::guard('reseller')->login($created);
                if (self::canSkipKyc($created)) {
                    return redirect('/cptr/overview')->with('rs_flash', [
                        'type' => 'success',
                        'msg'  => 'Welcome! Your Bizora account is active. You can complete KYC & Bank Details anytime from the sidebar.',
                    ]);
                }
                return redirect('/cptr/kyc');
            }

            return redirect($loginUrl)->with('info', 'Application submitted under your invite hierarchy (' . $created->reseller_code . ')! Pending approval.');
        }

        return redirect($loginUrl);
    }

    public function showKyc(Request $request)
    {
        $reseller = $request->attributes->get('active_reseller') ?: Auth::guard('reseller')->user();
        if (!$reseller) {
            return redirect(self::loginPath($request));
        }
        return view('reseller.kyc', ['reseller' => $reseller]);
    }

    public function saveKyc(Request $request)
    {
        $reseller = $request->attributes->get('active_reseller') ?: Auth::guard('reseller')->user();
        if (!$reseller) {
            return redirect(self::loginPath($request));
        }

        $panNumber     = strtoupper(preg_replace('/\s+/', '', trim((string) $request->input('pan_number', ''))));
        $idProofType   = strtolower(trim((string) $request->input('id_proof_type', '')));
        $idProofNumber = trim((string) $request->input('id_proof_number', ''));
        $bankHolder    = trim((string) $request->input('bank_account_holder', ''));
        $bankName      = trim((string) $request->input('bank_name', ''));
        $bankAccNo     = preg_replace('/\s+/', '', trim((string) $request->input('bank_account_number', '')));
        $bankIfsc      = strtoupper(preg_replace('/\s+/', '', trim((string) $request->input('bank_ifsc', ''))));

        if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $panNumber)) {
            return back()->withInput()->with('error', 'Please enter a valid 10-character PAN Card Number (e.g. ABCDE1234F).');
        }
        if (!in_array($idProofType, ['aadhaar', 'driving_license', 'passport', 'voter_id'], true) || $idProofNumber === '') {
            return back()->withInput()->with('error', 'Please select your Personal ID type and enter the ID number.');
        }
        if ($bankHolder === '' || $bankName === '' || strlen($bankAccNo) < 6 || strlen($bankIfsc) < 8) {
            return back()->withInput()->with('error', 'Please enter complete Bank Details (Account Holder Name, Bank Name, Account Number, and IFSC Code).');
        }

        $passportPhotoPath = $reseller->passport_photo_path;
        if ($request->hasFile('passport_photo')) {
            $photoErr = null;
            $uploaded = \App\Services\UploadService::handleImageUpload($request->file('passport_photo'), 'partner_kyc', $photoErr);
            if ($photoErr || !$uploaded) {
                return back()->withInput()->with('error', $photoErr ?: 'Could not upload passport photo. Please use a valid JPG/PNG/WebP image.');
            }
            $passportPhotoPath = $uploaded;
        }
        if (empty($passportPhotoPath)) {
            return back()->withInput()->with('error', 'Please upload your passport-size photo.');
        }

        $reseller->update([
            'pan_number'          => $panNumber,
            'id_proof_type'       => $idProofType,
            'id_proof_number'     => substr($idProofNumber, 0, 60),
            'passport_photo_path' => $passportPhotoPath,
            'bank_account_holder' => substr($bankHolder, 0, 120),
            'bank_name'           => substr($bankName, 0, 120),
            'bank_account_number' => substr($bankAccNo, 0, 40),
            'bank_ifsc'           => substr($bankIfsc, 0, 20),
        ]);

        return redirect('/cptr/overview')->with('rs_flash', [
            'type' => 'success',
            'msg'  => 'KYC & Bank Details saved! Welcome to your Kartiora Channel Partner Dashboard.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('reseller')->logout();
        Auth::guard('reseller_staff')->logout();
        $request->session()->forget('superadmin_impersonating_reseller_id');
        $request->session()->regenerateToken();

        return redirect(self::loginPath($request));
    }
}
