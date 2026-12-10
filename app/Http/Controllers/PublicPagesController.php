<?php

namespace App\Http\Controllers;

use App\Services\PlanCatalogService;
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
            $pending['owner_name']         = trim((string) $request->input('owner_name', ''));
            $pending['phone']              = trim((string) $request->input('phone', ''));
            $pending['business_type']      = trim((string) $request->input('business_type', 'Online Store'));
            $pending['registered_address'] = trim((string) $request->input('registered_address', ''));
            $pending['gst_number']         = strtoupper(trim((string) $request->input('gst_number', '')));
            session(['pending_seller' => $pending]);
            return redirect('/payment-gateway');
        }

        return view('public.seller-onboarding', [
            'pending' => $pending,
            'plans'   => $plans,
            'error'   => session('error'),
            'token'   => csrf_token(),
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
        $gst     = round($base * 0.18, 2);
        $total   = round($base + $gst, 2);

        return view('public.payment-gateway', [
            'pending' => $pending,
            'plans'   => $plans,
            'tier'    => $tier,
            'cycle'   => $cycle,
            'base'    => $base,
            'gst'     => $gst,
            'total'   => $total,
            'error'   => session('error'),
            'token'   => csrf_token(),
        ]);
    }
}
