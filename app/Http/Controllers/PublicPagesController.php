<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\PaymentGatewayService;
use App\Services\PlanCatalogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class PublicPagesController extends Controller
{
    public function pricing(Request $request)
    {
        $demoStore  = trim((string) $request->query('store', ''));
        $demoSlug   = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->query('slug', ''))));
        $signupBase = '/login?mode=signup'
            . ($demoStore !== '' ? '&business=' . urlencode($demoStore) : '')
            . ($demoSlug !== '' ? '&slug=' . urlencode($demoSlug) : '');

        return view('public.pricing', [
            'plans'       => PlanCatalogService::getPlanCatalog(),
            'bannerOffer' => PlanCatalogService::getActiveBannerOffer(),
            'demoStore'   => $demoStore,
            'demoSlug'    => $demoSlug,
            'signupBase'  => $signupBase,
        ]);
    }

    public function features()
    {
        return view('public.features');
    }

    public function howItWorks()
    {
        return view('public.how-it-works');
    }

    public function faq()
    {
        return view('public.faq');
    }

    public function sellerOnboarding(Request $request)
    {
        if (empty(session('pending_seller'))) {
            return redirect('/login?mode=signup');
        }
        $pending = session('pending_seller');
        $plans   = PlanCatalogService::getPlanCatalog();

        if ($request->isMethod('post')) {
            $pending['seller_name']        = trim((string) $request->input('seller_name', ''));
            $pending['address']            = trim((string) $request->input('address', ''));
            $pending['location']           = trim((string) $request->input('location', ''));
            $pending['phone']              = trim((string) $request->input('phone', ''));
            $pending['business_type']      = trim((string) $request->input('business_type', 'Online Store'));
            $pending['registered_address'] = trim((string) $request->input('registered_address', ''));
            $pending['gst_number']         = strtoupper(trim((string) $request->input('gst_number', '')));
            $reqTier                       = trim((string) $request->input('plan_tier', $pending['plan_tier'] ?? 'starter'));
            $pending['plan_tier']          = isset($plans[$reqTier]) ? $reqTier : 'starter';
            $pending['billing_cycle']      = $request->input('billing_cycle') === 'yearly' ? 'yearly' : 'monthly';
            session(['pending_seller' => $pending]);
            return redirect('/payment-gateway');
        }

        $currTier  = isset($plans[$pending['plan_tier'] ?? 'starter']) ? $pending['plan_tier'] : 'starter';
        $currCycle = ($pending['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';

        return view('public.seller-onboarding', [
            'pending'     => $pending,
            'plans'       => $plans,
            'planCatalog' => $plans,
            'currTier'    => $currTier,
            'currCycle'   => $currCycle,
            'error'       => session('error'),
            'token'       => csrf_token(),
        ]);
    }


    public function paymentGateway(Request $request)
    {
        if (empty(session('pending_seller'))) {
            return redirect('/pricing');
        }
        $pending = session('pending_seller');
        $plans   = PlanCatalogService::getPlanCatalog();
        $tier    = isset($plans[$pending['plan_tier'] ?? 'starter']) ? $pending['plan_tier'] : 'starter';
        $cycle   = ($pending['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        $base    = $cycle === 'yearly' ? (float) $plans[$tier]['yearly_total'] : (float) $plans[$tier]['monthly_price'];

        $payError   = null;
        $couponMsg  = null;
        $couponErr  = null;
        $offerCode  = (string) session('pending_offer_code', '');
        $action     = (string) $request->input('action', '');

        if ($request->isMethod('post') && $action === 'apply_coupon') {
            $code = strtoupper(trim((string) $request->input('coupon_code', '')));
            if ($code === '') {
                session()->forget('pending_offer_code');
                $offerCode = '';
            } elseif (PaymentGatewayService::findOffer($code, $tier)) {
                session(['pending_offer_code' => $code]);
                $offerCode = $code;
                $couponMsg = 'Offer code ' . $code . ' applied!';
            } else {
                $couponErr = 'Invalid or expired offer code for this plan.';
            }
        }

        $appliedOffer = $offerCode !== '' ? PaymentGatewayService::findOffer($offerCode, $tier) : null;
        $quote        = PaymentGatewayService::quote($base, $appliedOffer);

        if ($request->isMethod('post') && $action === 'complete_payment') {
            $method = in_array($request->input('payment_method'), ['upi', 'card', 'netbanking'], true) ? $request->input('payment_method') : 'upi';
            $res    = PaymentGatewayService::charge($quote['total'], $method, ['card_number' => $request->input('card_number')]);

            if (!$res['ok']) {
                $payError = $res['error'];
            } elseif (Vendor::where('subdomain', $pending['subdomain'])->orWhereRaw('LOWER(owner_email) = ?', [strtolower($pending['email'])])->exists()) {
                session()->forget(['pending_seller', 'pending_offer_code']);
                return redirect('/login')->with('error', 'That store or email was already registered. Please log in.');
            } else {
                $defaults = $plans[$tier]['defaults'] ?? [];
                $name     = $pending['business_name'];
                $vendor   = Vendor::create(array_merge($defaults, [
                    'subdomain'          => $pending['subdomain'],
                    'name'               => $name,
                    'logo_initials'      => makeInitials($name),
                    'business_type'      => $pending['business_type'] ?? 'Online Store',
                    'owner_name'         => $pending['seller_name'] ?? '',
                    'owner_email'        => $pending['email'],
                    'contact_email'      => $pending['email'],
                    'password_hash'      => $pending['password_hash'],
                    'phone'              => $pending['phone'] ?? '',
                    'address'            => $pending['address'] ?? '',
                    'location'           => $pending['location'] ?? '',
                    'registered_address' => $pending['registered_address'] ?? '',
                    'gst_number'         => $pending['gst_number'] ?? '',
                    'plan_tier'          => $tier,
                    'billing_cycle'      => $cycle,
                    'plan_price'         => $quote['total'],
                    'status'             => 'active',
                    'ui_theme'           => 'classic',
                ]));

                session()->forget(['pending_seller', 'pending_offer_code']);
                $request->session()->regenerate();
                Auth::guard('seller')->login($vendor);

                return redirect('/admin/store')->with('admin_flash', [
                    'type' => 'success',
                    'msg'  => 'Payment successful (' . $res['ref'] . ')! Your store ' . $name . ' is live.',
                ]);
            }
        }

        return view('public.payment-gateway', [
            'pending'      => $pending,
            'planMeta'     => $plans[$tier],
            'billingCycle' => $cycle,
            'baseAmount'   => $base,
            'discountAmt'  => $quote['discount'],
            'gstTax'       => $quote['gst'],
            'grandTotal'   => $quote['total'],
            'appliedOffer' => $appliedOffer,
            'couponMsg'    => $couponMsg,
            'couponErr'    => $couponErr,
            'payError'     => $payError,
            'isSandbox'    => PaymentGatewayService::isSandbox(),
        ]);
    }
}
