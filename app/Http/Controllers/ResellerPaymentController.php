<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Services\InviteCodeService;
use App\Services\ResellerHelperService;
use App\Services\SubscriptionGraceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerPaymentController extends Controller
{
    public function handle(Request $request)
    {
        // Channel partners join strictly via invite code — no payment gateway or wallet
        if (Auth::guard('reseller')->check()) {
            return redirect('/reseller/overview');
        }
        return redirect('/reseller/login?mode=register');
    }

    private function legacyHandleUnused(Request $request)
    {
        $loggedIn = Auth::guard('reseller')->check() ? Auth::guard('reseller')->user() : null;
        if (!$loggedIn && session('suspended_reseller_id')) {
            $loggedIn = Reseller::find((int) session('suspended_reseller_id'));
        }

        $isRenewal = ($request->query('recharge') === '1' || $request->query('renew') === '1' || $request->input('mode') === 'renewal' || $request->input('mode') === 'recharge' || session('suspended_reseller_id')) && $loggedIn !== null;
        $pending   = session('pending_reseller');

        if (!$isRenewal && empty($pending)) {
            return redirect('/reseller/login?mode=register');
        }

        $subscriptionPlans = [
            'monthly' => [
                'cycle' => 'monthly',
                'label' => 'Monthly Partner Plan',
                'price' => 999.0,
                'badge' => 'Billed Monthly',
                'desc'  => 'Full channel partner console, customer onboarding & analytics for 30 days',
            ],
            'yearly' => [
                'cycle' => 'yearly',
                'label' => 'Annual Partner Plan',
                'price' => 9990.0,
                'badge' => '2 Months Free',
                'desc'  => '12 months of uninterrupted channel partner access — save ₹1,998/year',
            ],
        ];

        $selectedCycle = ($request->input('billing_cycle') ?? $request->query('cycle') ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        $graceInfo = $loggedIn ? SubscriptionGraceService::evaluate(
            $loggedIn->subscription_expires_at ? (string) $loggedIn->subscription_expires_at : null,
            (string) ($loggedIn->status ?? 'active')
        ) : null;

        $payError = null;

        if ($request->isMethod('post') && $request->input('action') === 'complete_reseller_payment') {
            $payMethod = trim((string) $request->input('payment_method', 'upi')) ?: 'upi';
            $cycle     = $request->input('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
            $plan      = $subscriptionPlans[$cycle];
            $payRef    = 'PAY-CP-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

            if ($isRenewal && $loggedIn) {
                $newExpiry = SubscriptionGraceService::renewReseller($loggedIn, $cycle);
                $request->session()->forget('suspended_reseller_id');
                if (!Auth::guard('reseller')->check()) {
                    $request->session()->regenerate();
                    Auth::guard('reseller')->login($loggedIn);
                }

                return redirect('/reseller/overview')->with('rs_flash', [
                    'type' => 'success',
                    'msg'  => $plan['label'] . ' (' . formatINR($plan['price']) . ') renewed via ' . strtoupper($payMethod) . ' (' . $payRef . '). Active until ' . $newExpiry->format('M j, Y') . '!',
                ]);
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
                        $resCode = $created->reseller_code;
                    }
                } else {
                    $parentId = null;
                    if (!empty($pending['referral_code'])) {
                        $parent = Reseller::where('reseller_code', $pending['referral_code'])->first();
                        if ($parent) $parentId = (int) $parent->id;
                    }
                    $lvlType   = $pending['level_type'] ?? 'individual';
                    $tierLevel = $lvlType === 'master' ? 1 : ($lvlType === 'sub' ? 2 : 3);
                    $resCode   = ResellerHelperService::generateUniqueResellerCode($tierLevel);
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
                        'min_wallet_balance' => 0,
                        'kartiora_share_pct' => (float) ($settings['kartiora_share_pct'] ?? 60),
                        'status'             => 'active',
                    ]);
                }

                if ($created) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('resellers', 'pan_number')) {
                        $created->update([
                            'pan_number'          => $pending['pan_number'] ?? null,
                            'id_proof_type'       => $pending['id_proof_type'] ?? null,
                            'id_proof_number'     => $pending['id_proof_number'] ?? null,
                            'passport_photo_path' => $pending['passport_photo_path'] ?? null,
                            'bank_account_holder' => $pending['bank_account_holder'] ?? null,
                            'bank_name'           => $pending['bank_name'] ?? null,
                            'bank_account_number' => $pending['bank_account_number'] ?? null,
                            'bank_ifsc'           => $pending['bank_ifsc'] ?? null,
                        ]);
                    }
                    $newExpiry = SubscriptionGraceService::renewReseller($created, $cycle);
                    $request->session()->forget('pending_reseller');
                    $request->session()->regenerate();
                    Auth::guard('reseller')->login($created);

                    return redirect('/reseller/overview')->with('rs_flash', [
                        'type' => 'success',
                        'msg'  => 'Welcome to Kartiora Channel Partner Network (' . $resCode . ')! Your ' . $plan['label'] . ' is active until ' . $newExpiry->format('M j, Y') . '.',
                    ]);
                }
            }
        }

        return view('reseller.payment-gateway', [
            'isRenewal'         => $isRenewal,
            'pending'           => $pending,
            'activeReseller'    => $loggedIn ? $loggedIn->toArray() : null,
            'subscriptionPlans' => $subscriptionPlans,
            'selectedCycle'     => $selectedCycle,
            'graceInfo'         => $graceInfo,
            'payError'          => $payError,
            'token'             => csrf_token(),
        ]);
    }
}
