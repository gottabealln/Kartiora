@extends('layouts.superadmin')

@section('content')
    <div class="sa-page-head">
        <div>
            <h1 class="sa-page-title">Overview &amp; Analytics</h1>
            <p class="sa-page-sub">Real-time revenue, subdomain growth, and seller activity across Kartiora.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/superadmin/onboard" class="sa-btn-primary">
                <i class="bi bi-person-plus-fill"></i> Onboard Seller
            </a>
            <a href="/superadmin/pricing" class="sa-btn-ghost">
                <i class="bi bi-tags"></i> Edit Pricing &amp; Offers
            </a>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-top">
                    <span class="sa-kpi-label">Monthly Recurring Revenue</span>
                    <span class="sa-kpi-icon" style="background: #EBF2FF; color: #003B95;"><i class="bi bi-currency-rupee"></i></span>
                </div>
                <div class="sa-kpi-value">{{ formatINR($mrr) }}</div>
                <div class="sa-kpi-meta">
                    <span class="sa-kpi-pill" style="background: #ECFDF5; color: #047857;">{{ formatINR($mrr * 12) }}/yr ARR</span>
                    <span>{{ $activeSellers }} active</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-top">
                    <span class="sa-kpi-label">Sellers &amp; Subdomains</span>
                    <span class="sa-kpi-icon" style="background: #FFF2E6; color: #FF7A00;"><i class="bi bi-shop-window"></i></span>
                </div>
                <div class="sa-kpi-value">{{ $totalSellers }}</div>
                <div class="sa-kpi-meta">
                    <span class="sa-kpi-pill" style="background: #EBF2FF; color: #003B95;">+{{ $newLast7Days }} new (7d)</span>
                    <span>{{ $trialSellers }} trial</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-top">
                    <span class="sa-kpi-label">Analytics Unlocked</span>
                    <span class="sa-kpi-icon" style="background: #ECFDF5; color: #047857;"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <div class="sa-kpi-value">{{ $analyticsEnabled }} <span class="fs-6 fw-semibold text-muted">/ {{ $totalSellers }}</span></div>
                <div class="sa-kpi-meta">
                    <span>{{ $totalSellers > 0 ? round(($analyticsEnabled / $totalSellers) * 100) : 0 }}% of stores enabled</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-top">
                    <span class="sa-kpi-label">Open Support Messages</span>
                    <span class="sa-kpi-icon" style="background: #FEF2F2; color: #DC2626;"><i class="bi bi-chat-dots-fill"></i></span>
                </div>
                <div class="sa-kpi-value">{{ $totalUnreadMsgs }}</div>
                <div class="sa-kpi-meta">
                    <a href="/superadmin/messages" class="text-decoration-none fw-semibold">Open Support Inbox →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart + Newest Subdomain Buyers -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <h2 class="sa-card-title"><i class="bi bi-pie-chart-fill text-primary"></i> Revenue &amp; Sellers by Pricing Plan</h2>
                    <a href="/superadmin/pricing" class="small fw-semibold text-decoration-none">Edit Plans →</a>
                </div>
                <div class="sa-card-body">
                    <div class="row align-items-center g-4">
                        <div class="col-12 col-sm-5 d-flex justify-content-center">
                            <div style="width: 210px; height: 210px;">
                                <canvas id="planRevenueChart"></canvas>
                            </div>
                        </div>
                        <div class="col-12 col-sm-7">
                            @php $tierColors = ['starter' => '#003B95', 'growth' => '#FF7A00', 'pro' => '#047857']; @endphp
                            @foreach($plans as $tierKey => $planMeta)
                                @php
                                    $tCount = $tierStats[$tierKey]['count'];
                                    $tRev   = $tierStats[$tierKey]['revenue'];
                                    $pct    = $mrr > 0 ? round(($tRev / $mrr) * 100) : 0;
                                @endphp
                                <div class="sa-tier-row">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="sa-tier-dot" style="background: {{ $tierColors[$tierKey] }};"></span>
                                        <div>
                                            <div class="fw-bold small text-dark">{{ $planMeta['label'] }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                {{ $tCount }} {{ $tCount === 1 ? 'seller' : 'sellers' }} · {{ formatINR($planMeta['monthly_price']) }}/mo
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold small text-dark">{{ formatINR($tRev) }}/mo</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $pct }}% of MRR</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="sa-card h-100">
                <div class="sa-card-header">
                    <h2 class="sa-card-title"><i class="bi bi-rocket-takeoff-fill" style="color: var(--sa-accent);"></i> Newest Subdomain Buyers</h2>
                    <a href="/superadmin/sellers" class="small fw-semibold text-decoration-none">View All →</a>
                </div>
                <div class="sa-card-body">
                    @foreach($newestSellers as $ns)
                        @php
                            $nsTier  = isset($plans[$ns['plan_tier'] ?? 'starter']) ? $ns['plan_tier'] : 'starter';
                            $nsPlan  = $plans[$nsTier];
                            $nsPrice = (float)($ns['plan_price'] ?? (($ns['billing_cycle'] ?? 'monthly') === 'yearly' ? $nsPlan['yearly_price'] : $nsPlan['monthly_price']));
                            $nsDate  = !empty($ns['created_at']) ? date('d M Y', strtotime($ns['created_at'])) : 'Recently';
                        @endphp
                        <div class="sa-new-seller">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <div class="sa-avatar" style="background: {{ $ns['theme_primary'] ?: '#003B95' }};">
                                    @if(!empty($ns['logo_path']))
                                        <img src="/{{ ltrim($ns['logo_path'], '/') }}" alt="{{ $ns['name'] }}">
                                    @else
                                        {{ $ns['logo_initials'] ?: makeInitials($ns['name']) }}
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold small text-dark text-truncate">{{ $ns['name'] }}</div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
                                        <a href="/store/{{ urlencode($ns['subdomain']) }}" target="_blank" class="sa-subdomain-link">
                                            {{ $ns['subdomain'] }}.kartiora.in
                                        </a>
                                        <span class="text-muted" style="font-size: 0.72rem;">{{ $nsDate }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <span class="sa-plan-badge" style="background: {{ $nsPlan['badge_bg'] }}; color: {{ $nsPlan['badge_color'] }};">{{ $nsPlan['label'] }}</span>
                                <div class="fw-bold mt-1" style="font-size: 0.78rem;">{{ formatINR($nsPrice) }}/mo</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Seller Activity Preview -->
    <div class="sa-card">
        <div class="sa-card-header">
            <h2 class="sa-card-title"><i class="bi bi-clock-history text-primary"></i> Recent Seller Activity</h2>
            <a href="/superadmin/activity" class="small fw-semibold text-decoration-none">Full History →</a>
        </div>
        <div class="table-responsive">
            <table class="sa-table">
                <tbody>
                    @if(empty($activityLogs))
                        <tr><td class="text-muted small py-4 text-center">No seller activity recorded yet.</td></tr>
                    @else
                        @foreach($activityLogs as $log)
                            @php
                                $badge = $actionBadgeMap[$log['action_type']] ?? ['label' => $log['action_type'], 'bg' => '#F1F5F9', 'color' => '#475569', 'icon' => 'bi-activity'];
                            @endphp
                            <tr>
                                <td style="width: 210px;">
                                    <div class="fw-bold small text-dark">{{ $log['vendor_name'] }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $log['vendor_subdomain'] }}.kartiora.in</div>
                                </td>
                                <td style="width: 150px;">
                                    <span class="sa-act-pill" style="background: {{ $badge['bg'] }}; color: {{ $badge['color'] }};">
                                        <i class="bi {{ $badge['icon'] }}"></i> {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark">{{ $log['summary'] }}</div>
                                    @if(!empty($log['details']))
                                        <div class="text-muted" style="font-size: 0.76rem;">{{ $log['details'] }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-muted small" style="white-space: nowrap;">
                                    {{ !empty($log['created_at']) ? date('d M, h:i A', strtotime($log['created_at'])) : '' }}
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const PLAN_CATALOG = {!! json_encode($plans) !!};
    const ctx = document.getElementById('planRevenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [PLAN_CATALOG.starter.label, PLAN_CATALOG.growth.label, PLAN_CATALOG.pro.label],
                datasets: [{
                    data: [
                        {{ (float)$tierStats['starter']['revenue'] }},
                        {{ (float)$tierStats['growth']['revenue'] }},
                        {{ (float)$tierStats['pro']['revenue'] }}
                    ],
                    backgroundColor: ['#003B95', '#FF7A00', '#047857'],
                    borderWidth: 3,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                cutout: '66%',
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => ' ₹' + Number(c.raw || 0).toLocaleString('en-IN') + '/mo'
                        }
                    }
                }
            }
        });
    }
</script>
@endpush
