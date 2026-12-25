<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <title>Upgrade Plan â€” {{ $vendor['name'] ?? 'Kartiora' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', system-ui, sans-serif; background: #F4F7FC; color: #1E293B; }
        h1, h2, h3, h4, .plan-price { font-family: 'Outfit', system-ui, sans-serif; }
        .topbar { background: #fff; border-bottom: 1px solid #E2E8F0; }
        .plan-card {
            background: #fff;
            border: 1.5px solid #E2E8F0;
            border-radius: 22px;
            padding: 28px 26px;
            display: flex;
            flex-direction: column;
            height: 100%;
            position: relative;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .plan-card:hover { transform: translateY(-3px); box-shadow: 0 18px 38px rgba(15, 23, 42, .08); }
        .plan-card.is-starter { border-color: #CBD5E1; --ac: #133F93; }
        .plan-card.is-growth { border: 2.5px solid #2F8A41; --ac: #2F8A41; background: linear-gradient(180deg, #FFFFFF 60%, #FFF7ED 100%); box-shadow: 0 18px 40px rgba(47, 138, 65, .14); }
        .plan-card.is-pro { border: 2px solid #6D3BDC; --ac: #6D3BDC; }
        .plan-card.is-recommended { box-shadow: 0 0 0 4px rgba(249, 123, 39, .24), 0 18px 40px rgba(15, 23, 42, .12); }
        .plan-price { font-size: 2.5rem; font-weight: 800; color: var(--ac); letter-spacing: -0.03em; line-height: 1.05; }
        .plan-features { list-style: none; padding: 0; margin: 18px 0 24px; flex: 1; display: grid; gap: 9px; font-size: .9rem; }
        .plan-features li { display: flex; align-items: flex-start; gap: 9px; color: #1E293B; font-weight: 500; }
        .plan-features li.is-off { color: #94A3B8; font-weight: 400; }
        .btn-plan-starter { border: 2px solid #133F93; color: #133F93; background: transparent; border-radius: 40px; padding: 12px; font-weight: 700; }
        .btn-plan-starter:hover { background: #133F93; color: #fff; }
        .btn-plan-growth { background: linear-gradient(135deg, #43A047, #2E7D32); color: #fff; border: 0; border-radius: 40px; padding: 12px; font-weight: 700; }
        .btn-plan-growth:hover { filter: brightness(1.06); color: #fff; }
        .btn-plan-pro { background: linear-gradient(135deg, #7C4DFF, #5B21B6); color: #fff; border: 0; border-radius: 40px; padding: 12px; font-weight: 700; }
        .btn-plan-pro:hover { filter: brightness(1.06); color: #fff; }
        .cycle-switch { background: #E2E8F0; border-radius: 40px; padding: 4px; display: inline-flex; gap: 4px; }
        .cycle-btn { border: 0; background: transparent; border-radius: 36px; padding: 8px 18px; font-weight: 600; font-size: .88rem; color: #475569; cursor: pointer; }
        .cycle-btn.active { background: #fff; color: #0F172A; box-shadow: 0 2px 8px rgba(15, 23, 42, .1); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <header class="topbar py-3">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2" style="max-width:1120px;">
            <div class="d-flex align-items-center gap-3">
                <a href="/admin/store{{ $isAdminDemo ? '?preview=demo' : '' }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i>Back to Store Studio
                </a>
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:28px;">
            </div>
            <div class="small text-muted">
                Store: <strong class="text-dark">{{ $vendor['name'] ?? '' }}</strong>
            </div>
        </div>
    </header>

    <main class="container py-5" style="max-width:1120px;">
        @if(!empty($flash))
            <div class="alert alert-{{ $flash['type'] }} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
                <i class="bi {{ $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-info-circle-fill' }} me-2"></i>
                {{ $flash['msg'] }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="bg-white border rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-uppercase small fw-bold text-primary mb-1" style="letter-spacing:.08em;">Current Subscription</div>
                <h1 class="h4 fw-bold mb-1">
                    {{ $entitlements['label'] }} Plan
                    <span class="badge rounded-pill ms-1" style="background:{{ $planCatalog[$currentTier]['badge_bg'] }};color:{{ $planCatalog[$currentTier]['badge_color'] }};font-size:.72rem;">
                        {{ ucfirst($currentCycle) }}
                    </span>
                </h1>
                <div class="text-muted small">
                    Product usage:
                    <strong>{{ $productCount }} / {{ $entitlements['product_limit'] === null ? 'Unlimited' : $entitlements['product_limit'] }}</strong>
                    Â· Staff limit: <strong>{{ $entitlements['staff_limit'] }}</strong>
                    Â· Support: <strong>{{ $entitlements['support_tier'] }}</strong>
                </div>
            </div>
            <div class="cycle-switch" role="group" aria-label="Billing cycle">
                <button type="button" class="cycle-btn {{ $currentCycle === 'monthly' ? 'active' : '' }}" data-cycle="monthly">Monthly</button>
                <button type="button" class="cycle-btn {{ $currentCycle === 'yearly' ? 'active' : '' }}" data-cycle="yearly">
                    Yearly <span class="badge rounded-pill bg-success ms-1" style="font-size:.66rem;">2 Months Free</span>
                </button>
            </div>
        </div>

        @if(!empty($recommended) && isset($planCatalog[$recommended]))
            <div class="alert border-0 rounded-4 mb-4 d-flex align-items-center gap-3" style="background:#FFF7ED;color:#9A3412;">
                <i class="bi bi-stars fs-4"></i>
                <div>
                    <strong>Recommended upgrade: {{ $planCatalog[$recommended]['label'] }}</strong> â€”
                    @if($featureParam === 'loyalty')
                        unlock Loyalty Points and Marketing Tools &amp; CRM integration.
                    @elseif($featureParam === 'marketing')
                        unlock Marketing Tools, customer alerts &amp; CRM integration.
                    @elseif($featureParam === 'product_limit')
                        increase your product listing limit immediately.
                    @else
                        unlock higher limits and advanced growth features.
                    @endif
                </div>
            </div>
        @endif

        @php
            $ordered = [
                'starter' => [
                    'rank' => 1, 'cls' => 'is-starter', 'btnCls' => 'btn-plan-starter', 'badge' => '2 Months Free Yearly',
                    'features' => [
                        [true, 'Own branded store'],
                        [true, 'Custom domain connection'],
                        [true, 'Product listing: <strong>25</strong>'],
                        [true, 'Monthly order limit: <strong>Unlimited</strong>'],
                        [true, 'Sales commission: <strong>0%</strong>'],
                        [true, 'Product, Inventory &amp; Order management'],
                        [true, 'Payment &amp; Shipping integration'],
                        [false, 'Loyalty Points: â€”'],
                        [false, 'Marketing tools &amp; CRM integration: â€”'],
                        [true, 'Staff accounts: <strong>1</strong>'],
                        [true, 'Support: <strong>Standard</strong>'],
                    ],
                ],
                'growth' => [
                    'rank' => 2, 'cls' => 'is-growth', 'btnCls' => 'btn-plan-growth', 'badge' => 'â˜… Most Popular',
                    'features' => [
                        [true, 'Own branded store'],
                        [true, 'Custom domain connection'],
                        [true, 'Product listing: <strong>50</strong>'],
                        [true, 'Monthly order limit: <strong>Unlimited</strong>'],
                        [true, 'Sales commission: <strong>0%</strong>'],
                        [true, 'Product, Inventory &amp; Order management'],
                        [true, 'Payment &amp; Shipping integration'],
                        [false, 'Loyalty Points: â€”'],
                        [false, 'Marketing tools &amp; CRM integration: â€”'],
                        [true, 'Staff accounts: <strong>3</strong>'],
                        [true, 'Support: <strong>Advanced</strong>'],
                    ],
                ],
                'pro' => [
                    'rank' => 3, 'cls' => 'is-pro', 'btnCls' => 'btn-plan-pro', 'badge' => 'Full Suite',
                    'features' => [
                        [true, 'Own branded store'],
                        [true, 'Custom domain connection'],
                        [true, 'Product listing: <strong>Unlimited</strong>'],
                        [true, 'Monthly order limit: <strong>Unlimited</strong>'],
                        [true, 'Sales commission: <strong>0%</strong>'],
                        [true, 'Product, Inventory &amp; Order management'],
                        [true, 'Payment &amp; Shipping integration'],
                        [true, 'Loyalty Points: <strong>Included</strong>'],
                        [true, 'Marketing tools &amp; CRM integration: <strong>Included</strong>'],
                        [true, 'Staff accounts: <strong>10</strong>'],
                        [true, 'Support: <strong>Priority</strong>'],
                    ],
                ],
            ];
        @endphp

        @if(empty($razorpayConfigured))
            <div class="alert alert-warning border-0 rounded-4 mb-4 d-flex align-items-center gap-2 small">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>
                    <strong>Razorpay is not configured yet.</strong>
                    To complete subscription payments, the Kartiora Super Admin must add the Razorpay API Key ID and Secret Key under <strong>Super Admin â†’ Payments</strong>.
                </div>
            </div>
        @endif

        <div class="row g-4">
            @foreach($ordered as $tierKey => $meta)
                @php
                    $plan = $planCatalog[$tierKey];
                    $isCurrent = $tierKey === $currentTier;
                    $isHigher  = $meta['rank'] > $currentRank;
                    $isLower   = $meta['rank'] < $currentRank;
                    $isRec     = $tierKey === $recommended && $isHigher;
                @endphp
                <div class="col-12 col-lg-4">
                    <div class="plan-card {{ $meta['cls'] }} {{ $isRec ? 'is-recommended' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h2 class="h6 fw-bold mb-0 text-uppercase" style="color:var(--ac);letter-spacing:.04em;">
                                @if($tierKey === 'pro')<i class="bi bi-award-fill me-1"></i>@endif{{ $plan['label'] }}
                            </h2>
                            <span class="badge rounded-pill" style="background:{{ $tierKey === 'growth' ? '#2F8A41' : $plan['badge_bg'] }};color:{{ $tierKey === 'growth' ? '#fff' : $plan['badge_color'] }};font-size:.68rem;">
                                {{ $isRec ? 'Recommended' : $meta['badge'] }}
                            </span>
                        </div>
                        <p class="small text-muted mb-3">{{ $plan['subtitle'] }}</p>

                        <div class="plan-price"
                             data-monthly="â‚¹{{ number_format((float) $plan['monthly_price'], 0) }}"
                             data-yearly="â‚¹{{ number_format((float) $plan['yearly_total'], 0) }}">
                            â‚¹{{ number_format((float) ($currentCycle === 'yearly' ? $plan['yearly_total'] : $plan['monthly_price']), 0) }}
                            <span class="fs-6 fw-medium text-muted cycle-unit">/ {{ $currentCycle === 'yearly' ? 'year' : 'month' }}</span>
                        </div>
                        <div class="small text-muted mt-1">
                            Or â‚¹{{ number_format((float) $plan['yearly_total'], 0) }}/year Â· 2 Months Free
                        </div>

                        <ul class="plan-features">
                            @foreach($meta['features'] as [$enabled, $label])
                                <li class="{{ $enabled ? '' : 'is-off' }}">
                                    <i class="bi {{ $enabled ? 'bi-check-circle-fill text-success' : 'bi-dash-circle' }} mt-1"></i>
                                    <span>{!! $label !!}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if($isCurrent)
                            <form method="POST" action="/admin/upgrade" class="mt-auto">
                                @csrf
                                <input type="hidden" name="plan_tier" value="{{ $tierKey }}">
                                <input type="hidden" name="billing_cycle" class="cycle-input" value="{{ $currentCycle }}">
                                <input type="hidden" name="feature" value="{{ $featureParam }}">
                                <button type="submit" class="btn btn-light border w-100 rounded-pill py-2 fw-bold text-secondary current-btn"
                                        data-current-cycle="{{ $currentCycle }}"
                                        {{ $currentCycle === 'monthly' ? 'disabled' : '' }}>
                                    Current Plan ({{ ucfirst($currentCycle) }})
                                </button>
                            </form>
                        @elseif($isHigher)
                            <form method="POST" action="/admin/upgrade" class="mt-auto">
                                @csrf
                                <input type="hidden" name="plan_tier" value="{{ $tierKey }}">
                                <input type="hidden" name="billing_cycle" class="cycle-input" value="{{ $currentCycle }}">
                                <input type="hidden" name="feature" value="{{ $featureParam }}">
                                <button type="submit" class="btn {{ $meta['btnCls'] }} w-100">
                                    <i class="bi bi-lock-fill me-1"></i>Pay &amp; Upgrade to {{ $plan['label'] }}
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-outline-secondary w-100 rounded-pill py-2 fw-semibold mt-auto" disabled>
                                Included in your plan
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const buttons = document.querySelectorAll('.cycle-btn');
            buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const cycle = btn.dataset.cycle;
                    buttons.forEach(b => b.classList.toggle('active', b === btn));
                    document.querySelectorAll('.plan-price').forEach(el => {
                        const unit = cycle === 'yearly' ? '/ year' : '/ month';
                        el.innerHTML = el.dataset[cycle] + ' <span class="fs-6 fw-medium text-muted cycle-unit">' + unit + '</span>';
                    });
                    document.querySelectorAll('.cycle-input').forEach(i => i.value = cycle);
                    document.querySelectorAll('.current-btn').forEach(cb => {
                        const same = cb.dataset.currentCycle === cycle;
                        cb.disabled = same;
                        cb.textContent = same ? 'Current Plan (' + (cycle === 'yearly' ? 'Yearly' : 'Monthly') + ')' : 'Switch to ' + (cycle === 'yearly' ? 'Yearly' : 'Monthly');
                        cb.classList.toggle('btn-outline-primary', !same);
                        cb.classList.toggle('btn-light', same);
                    });
                });
            });
        })();
    </script>
</body>
</html>
