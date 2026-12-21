@extends('layouts.partner')

@section('title', 'Benefits — ' . $reseller['business_name'])

@section('hero')
    <div class="container py-4 py-lg-5 text-center fractal-hero-layer" style="max-width: 820px;">
        <div class="smartb-eyebrow mb-3">
            <i class="bi bi-stars"></i>
            <span>WHY CHOOSE {{ strtoupper($reseller['business_name']) }}</span>
        </div>
        <h1 class="hero-display-title mb-3">
            Built for Brands That Want <span class="hero-title-accent">100% Ownership</span>
        </h1>
        <p class="hero-subtitle mx-auto mb-4">
            Everything you need to launch, brand, and grow your online store with <strong>{{ $reseller['business_name'] }}</strong> — without paying per-order marketplace commissions.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="/partner/{{ $slug }}?mode=signup" class="btn btn-smartb-navy px-4 py-2">
                <i class="bi bi-rocket-takeoff-fill me-1"></i>Start Your Store
            </a>
            <a href="/partner/{{ $slug }}/pricing" class="btn-hero-secondary">
                <i class="bi bi-tags-fill me-1"></i>View Plans &amp; Pricing
            </a>
        </div>
    </div>
@endsection

@section('content')
    <!-- Core Benefits Grid -->
    <section class="landing-white-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="text-center mb-5">
                <div class="section-eyebrow-light mb-2">BUILT FOR SELLERS</div>
                <h2 class="section-heading mb-2">Everything included with {{ $reseller['business_name'] }}</h2>
            </div>

            <div class="row g-4">
                @php
                    $benefits = [
                        ['icon' => 'bi-percent', 'orange' => false, 'title' => '0% Sales Commission', 'desc' => 'Keep every rupee you earn. Unlike marketplaces that take 15–30% per order, you pay only a flat predictable plan fee.'],
                        ['icon' => 'bi-globe2', 'orange' => true, 'title' => 'Your Own Custom Domain', 'desc' => 'Run your storefront on your own brand domain with free SSL, your logo, your colors, and your customer relationships.'],
                        ['icon' => 'bi-lightning-charge-fill', 'orange' => false, 'title' => 'Live in Minutes', 'desc' => 'No coding or agency delays. Add products, organize categories, and start taking orders from mobile and desktop immediately.'],
                        ['icon' => 'bi-wallet2', 'orange' => true, 'title' => 'UPI, Cards & WhatsApp Checkout', 'desc' => 'Give shoppers fast Indian checkout flows with order tracking, automated notifications, and instant WhatsApp updates.'],
                        ['icon' => 'bi-gift-fill', 'orange' => false, 'title' => 'Built-In Loyalty & Coupons', 'desc' => 'Reward repeat buyers with loyalty points, promo codes, and customer profiles to boost repeat order value.'],
                        ['icon' => 'bi-headset', 'orange' => true, 'title' => 'Dedicated Local Support', 'desc' => 'Get direct onboarding, storefront setup guidance, and ongoing support straight from ' . $channel partner['business_name'] . '.'],
                    ];
                @endphp
                @foreach($benefits as $b)
                    <div class="col-md-6 col-lg-4">
                        <div class="feature-card">
                            <div class="feature-icon {{ $b['orange'] ? 'orange' : '' }}">
                                <i class="bi {{ $b['icon'] }}"></i>
                            </div>
                            <h3 class="h5 fw-bold mb-2">{{ $b['title'] }}</h3>
                            <p class="small text-muted mb-0">{{ $b['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3-Step Launch Flow -->
    <section class="landing-light-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="text-center mb-5">
                <div class="section-eyebrow-light mb-2">HOW IT WORKS</div>
                <h2 class="section-heading mb-2">Go live in 3 simple steps</h2>
                <p class="text-muted small mb-0">From signup to your first order in under 15 minutes.</p>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">01</span>
                        <h3 class="h5 fw-bold mb-2">Pick Your Plan</h3>
                        <p class="small text-muted mb-0">Choose an Explorer, Essential, or Ultimate plan from {{ $reseller['business_name'] }} — or start with a 14-day trial.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number orange">02</span>
                        <h3 class="h5 fw-bold mb-2">Brand &amp; Add Products</h3>
                        <p class="small text-muted mb-0">Upload your logo, pick your store colors, connect your custom domain, and list your products in Store Studio.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">03</span>
                        <h3 class="h5 fw-bold mb-2">Share &amp; Sell Commission-Free</h3>
                        <p class="small text-muted mb-0">Share your store link on Instagram, WhatsApp, and Google — and keep 100% of every order.</p>
                    </div>
                </div>
            </div>

            <!-- CTA Banner -->
            <div class="seller-cta-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="h4 fw-bold mb-1">Ready to launch with {{ $reseller['business_name'] }}?</h2>
                    <p class="small text-muted mb-0">
                        Compare our plans or talk directly to our team
                        @if(!empty($reseller['phone'])) at <strong>{{ $reseller['phone'] }}</strong>@endif.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/partner/{{ $slug }}/pricing" class="btn-hero-secondary">View Pricing</a>
                    <a href="/partner/{{ $slug }}?mode=signup" class="btn btn-smartb-navy px-4 py-2">Start Store <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </section>
@endsection
