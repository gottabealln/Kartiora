@extends('layouts.partner')

@section('title', 'Plans & Pricing — ' . $reseller['business_name'])

@section('hero')
    <div class="container py-4 py-lg-5 text-center fractal-hero-layer" style="max-width: 820px;">
        <div class="smartb-eyebrow mb-3">
            <i class="bi bi-tags-fill"></i>
            <span>PLANS BY {{ strtoupper($reseller['business_name']) }}</span>
        </div>
        <h1 class="hero-display-title mb-3">
            Simple, Transparent <span class="hero-title-accent">Store Plans</span>
        </h1>
        <p class="hero-subtitle mx-auto mb-4">
            Keep 100% of every sale with <strong>0% sales commission</strong>. Custom domain, mobile storefront, and dedicated support from <strong>{{ $reseller['business_name'] }}</strong> included on every plan.
        </p>

        <!-- Billing Cycle Toggle -->
        <div class="d-inline-flex align-items-center gap-1 p-1 bg-white border rounded-pill shadow-sm">
            <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold rp-cycle-btn active" data-cycle="monthly"
                    style="background:var(--rp-primary);color:#fff;">Monthly</button>
            <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold rp-cycle-btn" data-cycle="yearly"
                    style="color:#51617E;">Yearly <span class="badge rounded-pill ms-1" style="background:var(--rp-accent);color:#fff;font-size:0.68rem;">2 Months Free</span></button>
        </div>
    </div>
@endsection

@section('content')
    <!-- Reseller Pricing Cards -->
    <section class="landing-light-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="row g-4 mb-5">
                @foreach($basePlans as $pk => $bp)
                    @php
                        $isPop    = ($pk === 'essential');
                        $monthly  = $pricingMap[$pk]['selling_monthly'];
                        $yearly   = $pricingMap[$pk]['selling_yearly'];
                        $features = array_map('trim', explode('·', $bp['limits']));
                    @endphp
                    <div class="col-md-4">
                        <div class="step-card d-flex flex-column" @if($isPop) style="border-color:var(--rp-accent);" @endif>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-uppercase small" style="color:var(--rp-primary);">{{ $bp['label'] }}</span>
                                @if($isPop)
                                    <span class="badge rounded-pill px-3 py-1" style="background:var(--rp-accent);color:#fff;">Most Popular</span>
                                @endif
                            </div>

                            <div class="d-flex align-items-baseline gap-1 mb-1">
                                <span class="h2 fw-bold mb-0 rp-price-val"
                                      data-monthly="{{ formatINR($monthly) }}"
                                      data-yearly="{{ formatINR($yearly) }}">{{ formatINR($monthly) }}</span>
                                <span class="text-muted small rp-price-unit">/ month + GST</span>
                            </div>
                            <div class="small text-muted mb-4 rp-price-alt"
                                 data-monthly="Or <strong>{{ formatINR($yearly) }}/year</strong> · 2 Months Free"
                                 data-yearly="Equivalent to <strong>{{ formatINR(round($yearly / 12, 2)) }}/mo</strong> · Save 2 months">
                                Or <strong>{{ formatINR($yearly) }}/year</strong> · 2 Months Free
                            </div>

                            <ul class="list-unstyled small mb-4 d-flex flex-column gap-2">
                                @foreach($features as $feat)
                                    <li class="d-flex align-items-start gap-2">
                                        <i class="bi bi-check-circle-fill mt-1" style="color:var(--rp-primary);flex-shrink:0;"></i>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                                <li class="d-flex align-items-start gap-2">
                                    <i class="bi bi-check-circle-fill mt-1" style="color:var(--rp-primary);flex-shrink:0;"></i>
                                    <span>Dedicated support by {{ $reseller['business_name'] }}</span>
                                </li>
                            </ul>

                            <a href="/partner/{{ $slug }}?mode=signup&plan={{ $pk }}&cycle=monthly"
                               data-base-href="/partner/{{ $slug }}?mode=signup&plan={{ $pk }}"
                               class="btn {{ $isPop ? 'btn-smartb-navy' : 'btn-hero-secondary' }} mt-auto w-100 py-2 rp-plan-cta">
                                Start with {{ $bp['label'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Feature Comparison Table -->
            <div class="step-card p-4">
                <h2 class="h5 fw-bold mb-3">Compare What's Included</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead>
                            <tr class="text-uppercase text-muted" style="font-size:0.75rem;">
                                <th>Feature</th>
                                <th class="text-center">Explorer</th>
                                <th class="text-center" style="color:var(--rp-primary);">Essential</th>
                                <th class="text-center">Ultimate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Product Catalog Limit</td>
                                <td class="text-center">25 products</td>
                                <td class="text-center fw-semibold">50 products</td>
                                <td class="text-center fw-semibold">Unlimited</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Sales Commission</td>
                                <td class="text-center text-success fw-bold">0%</td>
                                <td class="text-center text-success fw-bold">0%</td>
                                <td class="text-center text-success fw-bold">0%</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Custom Domain &amp; SSL</td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Staff Accounts</td>
                                <td class="text-center">1 staff</td>
                                <td class="text-center">3 staff</td>
                                <td class="text-center">10 staff</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Analytics &amp; Video Catalog</td>
                                <td class="text-center text-muted">—</td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Coupons, Loyalty &amp; CRM</td>
                                <td class="text-center text-muted">—</td>
                                <td class="text-center text-muted">—</td>
                                <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                            </tr>
                            <tr>
                                <td class="fw-semibold">Onboarding &amp; Support</td>
                                <td class="text-center">Standard</td>
                                <td class="text-center">Advanced</td>
                                <td class="text-center">Priority by {{ $reseller['business_name'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Trial / Contact CTA -->
    <section class="landing-white-section py-5">
        <div class="container py-3" style="max-width: 1140px;">
            <div class="seller-cta-banner text-center">
                <div class="section-eyebrow-light mb-2">START RISK-FREE</div>
                <h2 class="section-heading h3 mb-2">Try {{ $reseller['business_name'] }} for 14 Days at Just ₹14</h2>
                <p class="text-muted small mb-4">Launch your branded storefront today and upgrade anytime as your orders grow.</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="/partner/{{ $slug }}?mode=signup" class="btn btn-smartb-navy px-4 py-2">
                        <i class="bi bi-rocket-takeoff-fill me-1"></i>Create Your Store Now
                    </a>
                    <a href="/reseller/client-support?code={{ urlencode($reseller['reseller_code']) }}" class="btn-hero-secondary">
                        <i class="bi bi-chat-dots-fill me-1"></i>Talk to {{ $reseller['business_name'] }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function() {
            const buttons = document.querySelectorAll('.rp-cycle-btn');
            const prices  = document.querySelectorAll('.rp-price-val');
            const units   = document.querySelectorAll('.rp-price-unit');
            const alts    = document.querySelectorAll('.rp-price-alt');
            const ctas    = document.querySelectorAll('.rp-plan-cta');

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const cycle = btn.dataset.cycle;
                    buttons.forEach((b) => {
                        const isActive = b.dataset.cycle === cycle;
                        b.classList.toggle('active', isActive);
                        b.style.background = isActive ? 'var(--rp-primary)' : 'transparent';
                        b.style.color = isActive ? '#fff' : '#51617E';
                    });
                    prices.forEach((el) => { el.textContent = el.dataset[cycle]; });
                    units.forEach((el) => { el.textContent = cycle === 'yearly' ? '/ year + GST' : '/ month + GST'; });
                    alts.forEach((el) => { el.innerHTML = el.dataset[cycle]; });
                    ctas.forEach((a) => { a.href = a.dataset.baseHref + '&cycle=' + cycle; });
                });
            });
        })();
    </script>
@endpush
