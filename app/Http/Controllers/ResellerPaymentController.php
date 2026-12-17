<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Services\InviteCodeService;
use App\Services\ResellerHelperService;
use App\Services\ResellerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerPaymentController extends Controller
{
    public function handle(Request $request)
    {
        $loggedIn = Auth::guard('reseller')->check() ? Auth::guard('reseller')->user() : null;
        $isRecharge = ($request->query('recharge') === '1' || $request->input('mode') === 'recharge') && $loggedIn !== null;
        $pending    = session('pending_reseller');

        if (!$isRecharge && empty($pending)) {
            return redirect('/reseller/login?mode=register');
        }

        $walletPacks = [
            1000 => ['label' => 'Starter Wallet',     'desc' => 'Meets ₹1,000 minimum balance to start enrolling stores'],
            2500 => ['label' => 'Growth Agency Pack', 'desc' => 'Ideal for enrolling 4–6 Explorer & Essential stores'],
            5000 => ['label' => 'Master Reseller',    'desc' => 'High-volume wallet balance for agencies & teams'],
        ];

        $selectedAmt = (float) ($request->input('wallet_amount') ?? $request->query('amount') ?? ($pending['wallet_amount'] ?? 2500));
        if ($selectedAmt < 1000) $selectedAmt = 1000.0;

        $payError = null;

        if ($request->isMethod('post') && $request->input('action') === 'complete_reseller_payment') {
            $payMethod = trim((string) $request->input('payment_method', 'upi')) ?: 'upi';
            $amount    = max(1000.0, round((float) $request->input('wallet_amount', 2500), 2));
            $payRef    = 'PAY-RS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

            if ($isRecharge && $loggedIn) {
                $wRes = ResellerWalletService::recordTransaction(
                    (int) $loggedIn->id,
                    'credit',
                    $amount,
                    'Online Wallet Recharge via ' . strtoupper($payMethod) . ' (' . $payRef . ')',
                    null,
                    'gateway'
                );
                if ($wRes['ok']) {
                    return redirect('/reseller/wallet')->with('rs_flash', [
                        'type' => 'success',
                        'msg'  => 'Wallet recharged with ' . formatINR($amount) . ' via ' . strtoupper($payMethod) . ' (' . $payRef . ')!',
                    ]);
                }
                $payError = $wRes['error'];
            } elseif (!empty($pending)) {
                $settings = ResellerHelperService::getPlatformSettings();
                $created  = null;
                $resCode  = null;

                if (!empty($pending['invite_code'])) {
                    $redeem = InviteCodeService::redeemAndRegister((string) $pending['invite_code'], [
                        'name'          => $pending['name'],
                        'business_name' => $pending['business_name'],
                        'email'         => $pending['email'],
                        'phone'         => $pending['phone'] ?? '',
                        'password_hash' => $pending['password_hash'],
                    ], $request->ip());

                    if (!$redeem['ok']) {
                        $payError = $redeem['error'];
                    } else {
                        $created = $redeem['reseller'];
                        if ($created->status !== 'active') {
                            $created->status = 'active';
                            $created->save();
                        }
                        $resCode = $created->reseller_code;
                    }
                } else {
                    $parentId = null;
                    if (!empty($pending['referral_code'])) {
                        $parent = Reseller::where('reseller_code', $pending['referral_code'])->first();
                        if ($parent) $parentId = (int) $parent->id;
                    }
                    $resCode = ResellerHelperService::generateUniqueResellerCode();
                    $created = Reseller::create([
                        'reseller_code'      => $resCode,
                        'parent_reseller_id' => $parentId,
                        'level_type'         => $pending['level_type'] ?? 'individual',
                        'name'               => $pending['name'],
                        'business_name'      => $pending['business_name'],
                        'email'              => $pending['email'],
                        'password_hash'      => $pending['password_hash'],
                        'phone'              => $pending['phone'] ?? '',
                        'wallet_balance'     => 0,
                        'min_wallet_balance' => (float) ($settings['min_wallet_balance'] ?? 1000),
                        'kartiora_share_pct' => (float) ($settings['kartiora_share_pct'] ?? 60),
                        'status'             => 'active',
                    ]);
                }

                if ($created) {
                    ResellerWalletService::recordTransaction(
                        (int) $created->id,
                        'credit',
                        $amount,
                        'Opening Wallet Deposit via ' . strtoupper($payMethod) . ' (' . $payRef . ')',
                        null,
                        'gateway'
                    );

                    $request->session()->forget('pending_reseller');
                    $request->session()->regenerate();
                    Auth::guard('reseller')->login($created);

                    return redirect('/reseller/overview')->with('rs_flash', [
                        'type' => 'success',
                        'msg'  => 'Welcome to Kartiora Reseller Network (' . $resCode . ')! Your wallet has been credited with ' . formatINR($amount) . '.',
                    ]);
                }
            }
        }

        return view('reseller.payment-gateway', [
            'isRecharge'     => $isRecharge,
            'pending'        => $pending,
            'activeReseller' => $loggedIn ? $loggedIn->toArray() : null,
            'walletPacks'    => $walletPacks,
            'selectedAmt'    => $selectedAmt,
            'payError'       => $payError,
            'token'          => csrf_token(),
        ]);
    }
}
