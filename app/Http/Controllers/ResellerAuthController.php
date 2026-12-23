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
                if (($reseller->status ?? '') === 'inactive') {
                    return back()->with('error', 'Your channel partner account is currently inactive. Please contact Kartiora Support.');
                }

                $grace = \App\Services\SubscriptionGraceService::enforceForReseller($reseller);
                if (!empty($grace['is_suspended']) || ($reseller->status ?? '') === 'suspended') {
                    $request->session()->regenerate();
                    session(['suspended_reseller_id' => (int) $reseller->id]);
                    return redirect('/reseller/payment-gateway?recharge=1')->with('rs_flash', [
                        'type' => 'danger',
                        'msg'  => 'Your subscription expired and the 3-day grace period has ended. Renew your monthly or annual plan to reactivate your account.',
                    ]);
                }

                $reseller->last_login_at = now();
                $reseller->save();

                $request->session()->regenerate();
                Auth::guard('reseller_staff')->logout();
                Auth::guard('reseller')->login($reseller);
                $request->session()->forget('superadmin_impersonating_reseller_id');

                return redirect('/reseller/overview');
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

                return redirect('/reseller/overview');
            }

            return back()->with('error', 'Invalid email or password. Try the demo account below.');
        }

        if ($action === 'register') {
            $name         = trim((string) $request->input('name', ''));
            $businessName = trim((string) $request->input('business_name', ''));
            $email        = strtolower(trim((string) $request->input('email', '')));
            $phone        = trim((string) $request->input('phone', ''));
            $pass         = (string) $request->input('password', '');
            $inviteCode   = strtoupper(trim((string) $request->input('invite_code', $request->input('referral_code', ''))));

            $panNumber     = strtoupper(preg_replace('/\s+/', '', trim((string) $request->input('pan_number', ''))));
            $idProofType   = strtolower(trim((string) $request->input('id_proof_type', '')));
            $idProofNumber = trim((string) $request->input('id_proof_number', ''));
            $bankHolder    = trim((string) $request->input('bank_account_holder', ''));
            $bankName      = trim((string) $request->input('bank_name', ''));
            $bankAccNo     = preg_replace('/\s+/', '', trim((string) $request->input('bank_account_number', '')));
            $bankIfsc      = strtoupper(preg_replace('/\s+/', '', trim((string) $request->input('bank_ifsc', ''))));

            if ($name === '' || $businessName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'Please fill your name, business name, valid email, and a password (6+ chars).');
            }

            if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $panNumber)) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'Please enter a valid 10-character PAN Card Number (e.g. ABCDE1234F).');
            }
            if (!in_array($idProofType, ['aadhaar', 'driving_license', 'passport', 'voter_id'], true) || $idProofNumber === '') {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'Please select your Personal ID type and enter the ID number.');
            }
            if ($bankHolder === '' || $bankName === '' || strlen($bankAccNo) < 6 || strlen($bankIfsc) < 8) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'Please enter complete Bank Details (Account Holder Name, Bank Name, Account Number, and IFSC Code).');
            }
            if (!$request->hasFile('passport_photo')) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'Please upload your passport-size photo.');
            }

            if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', 'A channel partner account with this email already exists.');
            }

            // If an invite code was provided (optional), validate it strictly before proceeding
            if ($inviteCode !== '') {
                $preview = InviteCodeService::preview($inviteCode);
                if (!$preview['ok']) {
                    return redirect('/reseller/login?mode=register')->withInput()->with('error', $preview['error'] ?? 'Invalid or expired invite code.');
                }
            }

            $photoErr = null;
            $passportPhotoPath = \App\Services\UploadService::handleImageUpload($request->file('passport_photo'), 'partner_kyc', $photoErr);
            if ($photoErr || !$passportPhotoPath) {
                return redirect('/reseller/login?mode=register')->withInput()->with('error', $photoErr ?: 'Could not upload passport photo. Please use a valid JPG/PNG/WebP image.');
            }

            $kycAttrs = [
                'pan_number'          => $panNumber,
                'id_proof_type'       => $idProofType,
                'id_proof_number'     => substr($idProofNumber, 0, 60),
                'passport_photo_path' => $passportPhotoPath,
                'bank_account_holder' => substr($bankHolder, 0, 120),
                'bank_name'           => substr($bankName, 0, 120),
                'bank_account_number' => substr($bankAccNo, 0, 40),
                'bank_ifsc'           => substr($bankIfsc, 0, 20),
            ];

            $billingCycle = strtolower(trim((string) $request->input('billing_cycle', 'monthly')));
            if (in_array($billingCycle, ['monthly', 'yearly'], true)) {
                session([
                    'pending_reseller' => array_merge([
                        'name'          => $name,
                        'business_name' => $businessName,
                        'email'         => $email,
                        'phone'         => $phone,
                        'password_hash' => Hash::make($pass),
                        'invite_code'   => $inviteCode,
                        'referral_code' => $inviteCode,
                        'level_type'    => $inviteCode !== '' ? 'sub' : 'individual',
                        'billing_cycle' => $billingCycle,
                    ], $kycAttrs),
                ]);
                return redirect('/reseller/payment-gateway?cycle=' . $billingCycle);
            }

            // Free registration WITH invite code -> redeem strictly into that invite's tier & parent hierarchy
            if ($inviteCode !== '') {
                $redeem = InviteCodeService::redeemAndRegister($inviteCode, [
                    'name'          => $name,
                    'business_name' => $businessName,
                    'email'         => $email,
                    'phone'         => $phone,
                    'password'      => $pass,
                ], $request->ip());

                if (!$redeem['ok']) {
                    return redirect('/reseller/login?mode=register')->withInput()->with('error', $redeem['error']);
                }

                $created = $redeem['reseller'];
                if (\Illuminate\Support\Facades\Schema::hasColumn('resellers', 'pan_number')) {
                    $created->update($kycAttrs);
                }
                if ($created->status === 'active') {
                    $request->session()->regenerate();
                    Auth::guard('reseller')->login($created);
                    return redirect('/reseller/overview')->with('rs_flash', [
                        'type' => 'success',
                        'msg'  => 'Welcome! You joined under your invite hierarchy (' . $created->reseller_code . ').',
                    ]);
                }

                return redirect('/reseller/login')->with('info', 'Application submitted under your invite hierarchy (' . $created->reseller_code . ')! Pending approval.');
            }

            $settings    = ResellerHelperService::getPlatformSettings();
            $autoApprove = !empty($settings['auto_approve_resellers']);
            $parentId    = null;
            $levelType   = 'individual';

            $resCode = ResellerHelperService::generateUniqueResellerCode();
            $createPayload = [
                'reseller_code'      => $resCode,
                'parent_reseller_id' => $parentId,
                'level_type'         => $levelType,
                'name'               => $name,
                'business_name'      => $businessName,
                'email'              => $email,
                'password_hash'      => Hash::make($pass),
                'phone'              => $phone,
                'min_wallet_balance' => 0,
                'kartiora_share_pct' => (float) ($settings['kartiora_share_pct'] ?? 60),
                'status'             => $autoApprove ? 'active' : 'pending',
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('resellers', 'pan_number')) {
                $createPayload = array_merge($createPayload, $kycAttrs);
            }
            $created = Reseller::create($createPayload);

            if ($autoApprove) {
                $request->session()->regenerate();
                Auth::guard('reseller')->login($created);
                return redirect('/reseller/overview');
            }

            return redirect('/reseller/login')->with('info', 'Free reseller application submitted (' . $resCode . ')! Super Admin will review and approve your account shortly.');
        }

        return redirect('/reseller/login');
    }

    public function logout(Request $request)
    {
        Auth::guard('reseller')->logout();
        Auth::guard('reseller_staff')->logout();
        $request->session()->forget('superadmin_impersonating_reseller_id');
        $request->session()->regenerateToken();

        return redirect('/reseller/login');
    }
}
