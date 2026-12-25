<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\PaymentGatewayService;
use App\Services\PlanCatalogService;
use App\Services\RazorpayService;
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

    public function legal(string $page)
    {
        $docs = [
            'privacy' => [
                'title' => 'Privacy Policy',
                'sections' => [
                    ['heading' => '1. Information We Collect', 'body' => 'We collect account details (name, email, phone, shipping address) and order records strictly required to fulfill orders, process payments, and operate individual seller storefronts.'],
                    ['heading' => '2. Payment Security', 'body' => 'Online payments are processed securely via Razorpay. We never store raw card numbers or CVV codes on our servers.'],
                    ['heading' => '3. Store Isolation & Data Rights', 'body' => 'Each seller storefront operates as an isolated tenant. Buyers may request account or order data updates by contacting store support.'],
                ],
            ],
            'terms' => [
                'title' => 'Terms of Service',
                'sections' => [
                    ['heading' => '1. Platform Usage', 'body' => 'Kartiora provides independent eCommerce storefronts for sellers. Each seller is responsible for their product listings, pricing, fulfillment, and GST compliance.'],
                    ['heading' => '2. Orders & Payments', 'body' => 'Prepaid orders are confirmed only after payment verification. Inventory is reserved atomically at checkout.'],
                    ['heading' => '3. Acceptable Use', 'body' => 'Fraudulent orders, unauthorized scraping, or misuse of storefront APIs may result in account suspension.'],
                ],
            ],
            'refund-policy' => [
                'title' => 'Return, Replacement & Refund Policy',
                'sections' => [
                    ['heading' => '1. 7-Day Return & Replacement Window', 'body' => 'Eligible delivered orders may be submitted for return or replacement within the store\'s configured return window (default 7 days from delivery) with photo and unboxing video proof.'],
                    ['heading' => '2. Pickup & Inspection', 'body' => 'Once approved by the seller, the delivery partner picks up the item and returns it to the seller for inspection before replacement dispatch or refund processing.'],
                    ['heading' => '3. Refund Timelines', 'body' => 'Approved refunds for prepaid orders are issued back to the original payment method within 5–7 business days.'],
                ],
            ],
        ];
        $doc = $docs[$page] ?? $docs['privacy'];
        return view('public.legal', $doc);
    }

    public function sitemap()
    {
        $base = rtrim(url('/'), '/');
        $urls = [
            $base . '/login',
            $base . '/pricing',
            $base . '/features',
            $base . '/how-it-works',
            $base . '/faq',
            $base . '/privacy',
            $base . '/terms',
            $base . '/refund-policy',
        ];
        foreach (Vendor::where('status', 'active')->pluck('subdomain') as $slug) {
            $urls[] = $base . '/store/' . urlencode((string) $slug);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u, ENT_XML1) . '</loc></url>' . "\n";
        }
        $xml .= '</urlset>';
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function sellerOnboarding(Request $request)
    {
        if (empty(session('pending_seller'))) {
            return redirect('/login?mode=signup');
        }
        $pending = session('pending_seller');
        $plans   = PlanCatalogService::getPlanCatalog();

        if ($request->isMethod('post')) {
            if ($request->filled('business_name')) {
                $pending['business_name'] = trim((string) $request->input('business_name'));
            }
            if ($request->filled('subdomain')) {
                $cleanSlug = strtolower(preg_replace('/[^a-zA-Z0-9\-]/', '', trim((string) $request->input('subdomain'))));
                if ($cleanSlug === '') {
                    return redirect('/seller-onboarding')->with('error', 'Please enter a valid store domain name.');
                }
                if (Vendor::whereRaw('LOWER(subdomain) = ?', [$cleanSlug])->exists()) {
                    return redirect('/seller-onboarding')->with('error', 'That domain ("' . $cleanSlug . '.com") is already taken. Please choose a different domain.');
                }
                $pending['subdomain'] = $cleanSlug;
            }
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

        $rzpConfig     = RazorpayService::getPublicConfig();
        $rzpConfigured = !empty($rzpConfig['is_configured']);
        $rzpOrder      = null;

        if ($request->isMethod('post') && $action === 'complete_payment') {
            $method = in_array($request->input('payment_method'), ['upi', 'card', 'netbanking', 'razorpay'], true) ? $request->input('payment_method') : 'upi';

            if ($rzpConfigured) {
                $rOrderId = trim((string) $request->input('razorpay_order_id', ''));
                $rPayId   = trim((string) $request->input('razorpay_payment_id', ''));
                $rSig     = trim((string) $request->input('razorpay_signature', ''));
                $savedOrd = (string) session('onboarding_rzp_order_id', '');

                if ($rOrderId === '' || $rOrderId !== $savedOrd || !RazorpayService::verifySignature($rOrderId, $rPayId, $rSig)) {
                    $res = ['ok' => false, 'error' => 'Razorpay payment verification failed. Please complete the payment to activate your store.'];
                } else {
                    session()->forget('onboarding_rzp_order_id');
                    $res = ['ok' => true, 'ref' => $rPayId];
                }
            } else {
                $res = PaymentGatewayService::charge($quote['total'], $method, ['card_number' => $request->input('card_number')]);
            }

            if (!$res['ok']) {
                $payError = $res['error'];
            } elseif (Vendor::where('subdomain', $pending['subdomain'])->orWhereRaw('LOWER(owner_email) = ?', [strtolower($pending['email'])])->exists()) {
                session()->forget(['pending_seller', 'pending_offer_code']);
                return redirect('/login')->with('error', 'That store or email was already registered. Please log in.');
            } else {
                $defaults = $plans[$tier]['defaults'] ?? [];
                unset($defaults['can_loyalty'], $defaults['can_marketing']);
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
                    'ui_theme'           => 'editorial',
                ]));

                $actCode = strtoupper(trim((string) ($pending['activation_code'] ?? session('pending_seller_activation_code', ''))));
                if ($actCode !== '') {
                    try {
                        \App\Services\PartnerTargetService::recordSellerSale(
                            $vendor,
                            $actCode,
                            (float) ($quote['total'] ?? 0)
                        );
                        session()->forget('pending_seller_activation_code');
                    } catch (\Throwable $e) {
                    }
                }

                session()->forget(['pending_seller', 'pending_offer_code']);
                $request->session()->regenerate();
                Auth::guard('seller')->login($vendor);

                return redirect('/admin/store')->with('admin_flash', [
                    'type' => 'success',
                    'msg'  => 'Payment successful (' . $res['ref'] . ')! Your store ' . $name . ' is live.',
                ]);
            }
        }

        if ($rzpConfigured) {
            $amountPaise = (int) round($quote['total'] * 100);
            $ordResp = RazorpayService::createOrder($amountPaise, 'kt_onb_' . time(), [
                'store' => (string) ($pending['subdomain'] ?? ''),
                'plan'  => $tier,
                'cycle' => $cycle,
            ]);
            if (!empty($ordResp['ok']) && !empty($ordResp['order_id'])) {
                $rzpOrder = $ordResp;
                session(['onboarding_rzp_order_id' => $ordResp['order_id']]);
            } else {
                $payError = $payError ?: ('Razorpay order error: ' . ($ordResp['error'] ?? 'Unknown error'));
            }
        }

        return view('public.payment-gateway', [
            'pending'            => $pending,
            'planMeta'           => $plans[$tier],
            'billingCycle'       => $cycle,
            'baseAmount'         => $base,
            'discountAmt'        => $quote['discount'],
            'gstTax'             => $quote['gst'],
            'grandTotal'         => $quote['total'],
            'appliedOffer'       => $appliedOffer,
            'couponMsg'          => $couponMsg,
            'couponErr'          => $couponErr,
            'payError'           => $payError,
            'isSandbox'          => !$rzpConfigured && PaymentGatewayService::isSandbox(),
            'razorpayConfigured' => $rzpConfigured,
            'razorpayMode'       => $rzpConfig['mode'] ?? 'test',
            'razorpayOrder'      => $rzpOrder,
        ]);
    }
}
