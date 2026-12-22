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

            if ($name === '' || $businessName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                return redirect('/reseller/login?mode=register')->with('error', 'Please fill your name, business name, valid email, and a password (6+ chars).');
            }

            if (Reseller::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect('/reseller/login?mode=register')->with('error', 'A reseller account with this email already exists.');
            }

            // If an invite code was provided (optional), validate it strictly before proceeding
            if ($inviteCode !== '') {
                $preview = InviteCodeService::preview($inviteCode);
                if (!$preview['ok']) {
                    return redirect('/reseller/login?mode=register')->with('error', $preview['error'] ?? 'Invalid or expired invite code.');
                }
            }

            $walletPack = (int) $request->input('wallet_pack', 0);
            if ($walletPack >= 1000) {
                session([
                    'pending_reseller' => [
                        'name'          => $name,
                        'business_name' => $businessName,
                        'email'         => $email,
                        'phone'         => $phone,
                        'password_hash' => Hash::make($pass),
                        'invite_code'   => $inviteCode,
                        'referral_code' => $inviteCode,
                        'level_type'    => $inviteCode !== '' ? 'sub' : ($walletPack >= 5000 ? 'master' : 'individual'),
                        'wallet_amount' => $walletPack,
                    ],
                ]);
                return redirect('/reseller/payment-gateway?amount=' . $walletPack);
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
                    return redirect('/reseller/login?mode=register')->with('error', $redeem['error']);
                }

                $created = $redeem['reseller'];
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
            $created = Reseller::create([
                'reseller_code'      => $resCode,
                'parent_reseller_id' => $parentId,
                'level_type'         => $levelType,
                'name'               => $name,
                'business_name'      => $businessName,
                'email'              => $email,
                'password_hash'      => Hash::make($pass),
                'phone'              => $phone,
                'min_wallet_balance' => (float) ($settings['min_wallet_balance'] ?? 1000),
                'kartiora_share_pct' => (float) ($settings['kartiora_share_pct'] ?? 60),
                'status'             => $autoApprove ? 'active' : 'pending',
            ]);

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
