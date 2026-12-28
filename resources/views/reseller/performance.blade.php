<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <title>Performance Rankings — Kartiora</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/sadm.css?v=20261207b" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F7FC; color: #0F172A; }
        .perf-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 18px; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04); }
        .perf-kpi { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; padding: 1rem 1.15rem; }
        .perf-bar-bg { height: 7px; border-radius: 999px; background: #E2E8F0; overflow: hidden; }
        .perf-bar-fill { height: 100%; border-radius: 999px; }
    </style>
</head>
<body class="py-4">
<div class="container-xl" style="max-width: 1280px;">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:28px;width:auto;">
            <div>
                <h1 class="h5 fw-bold mb-0">
                    <i class="bi bi-trophy-fill text-warning me-2"></i>
                    {{ $isSuperAdmin ? 'Network Performance & Attention Board' : 'Downline Performance & Attention Board' }}
                </h1>
                <div class="small text-muted">
                    @if($isSuperAdmin)
                        Tree-wise top performers and low-performing partners across all tiers.
                    @else
                        Strictly scoped to your downline network under <strong>{{ $me->business_name }} ({{ $me->reseller_code }})</strong>.
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(!$isSuperAdmin)
                <a href="/cptr/targets" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-bullseye me-1"></i>Targets
                </a>
                <a href="/cptr/network" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-diagram-3 me-1"></i>Network Tree
                </a>
            @else
                <a href="/sadm012/hierarchy" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-diagram-3 me-1"></i>Hierarchy Tree
                </a>
            @endif
            <a href="{{ $backUrl }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>{{ $backLabel }}
            </a>
        </div>
    </div>

    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 py-2 px-3 small mb-4">
            {{ $flash['msg'] ?? '' }}
        </div>
    @endif

    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="perf-kpi">
                <div class="small text-muted">{{ $isSuperAdmin ? 'Total Partners' : 'Downline Partners' }}</div>
                <div class="h4 fw-bold mb-0 text-primary">{{ $totalPartners }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="perf-kpi">
                <div class="small text-muted">Active</div>
                <div class="h4 fw-bold mb-0 text-success">{{ $activeCount }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="perf-kpi">
                <div class="small text-muted">Needs Attention</div>
                <div class="h4 fw-bold mb-0 text-warning">{{ count($needsAttention) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="perf-kpi">
                <div class="small text-muted">Access Revoked</div>
                <div class="h4 fw-bold mb-0 text-danger">{{ $suspendedCount }}</div>
            </div>
        </div>
    </div>

    @if($totalPartners === 0)
        <div class="perf-card p-5 text-center text-muted">
            <i class="bi bi-diagram-3 fs-1 d-block mb-2 opacity-50"></i>
            <div class="fw-bold text-dark mb-1">No Downline Partners Yet</div>
            <p class="small mb-0">Once partners join under your hierarchy tree, their performance rankings will appear here automatically.</p>
        </div>
    @else
        <!-- Top Performers vs Needs Attention Side-by-Side -->
        <div class="row g-4 mb-4">
            <!-- Top Performers -->
            <div class="col-lg-6">
                <div class="perf-card p-4 h-100" style="border-top: 3px solid #16A34A;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-award-fill text-success me-2"></i>Top Performing Partners</h2>
                        <span class="badge rounded-pill bg-success-subtle text-success">Highest Achievement</span>
                    </div>
                    @forelse($topPerformers as $idx => $tp)
                        <div class="p-3 rounded-3 border mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#FAFFFC;">
                            <div>
                                <div class="fw-bold small">
                                    <span class="badge rounded-pill bg-success text-white me-1">#{{ $idx + 1 }}</span>
                                    {{ $tp['business_name'] }}
                                    <span class="badge bg-light text-dark border ms-1 font-monospace">{{ $tp['code'] }}</span>
                                    <span class="badge bg-primary-subtle text-primary ms-1">{{ $tp['tier_name'] }}</span>
                                </div>
                                <div class="text-muted" style="font-size:0.74rem;">
                                    Tree: {{ $tp['parent_label'] }} · Sales: <strong>{{ $tp['team_sales'] }}</strong>@if($tp['target_sales'] > 0)/{{ $tp['target_sales'] }}@endif · Rev: <strong>₹{{ number_format($tp['team_revenue'], 0) }}</strong>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge rounded-pill bg-success-subtle text-success fw-bold px-2.5 py-1">{{ $tp['score'] }}%</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No active performers yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Least Performing / Needs Attention -->
            <div class="col-lg-6">
                <div class="perf-card p-4 h-100" style="border-top: 3px solid #DC2626;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Least Performing — Needs Attention</h2>
                        <span class="badge rounded-pill bg-danger-subtle text-danger">Action Required</span>
                    </div>
                    @forelse($needsAttention as $lp)
                        <div class="p-3 rounded-3 border mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#FFFBFB;">
                            <div>
                                <div class="fw-bold small">
                                    {{ $lp['business_name'] }}
                                    <span class="badge bg-light text-dark border ms-1 font-monospace">{{ $lp['code'] }}</span>
                                    <span class="badge bg-warning-subtle text-warning ms-1">{{ $lp['tier_name'] }}</span>
                                </div>
                                <div class="text-muted" style="font-size:0.74rem;">
                                    Tree: {{ $lp['parent_label'] }} · Sales: <strong>{{ $lp['team_sales'] }}</strong>@if($lp['target_sales'] > 0)/{{ $lp['target_sales'] }}@endif · Score: <strong class="text-danger">{{ $lp['score'] }}%</strong>
                                </div>
                            </div>
                            @if($canRevoke && $lp['status'] === 'active')
                                <form method="POST" action="{{ $actionBase }}/{{ $lp['id'] }}/revoke" onsubmit="return confirm('Revoke access for {{ addslashes($lp['business_name']) }} ({{ $lp['code'] }}) due to low performance?');">
                                    @csrf
                                    <input type="hidden" name="reason" value="Low target performance">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" style="font-size:0.74rem;">
                                        <i class="bi bi-slash-circle me-1"></i>Revoke Access
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">All active downline partners are meeting targets.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Tree-Wise Performance Breakdown by Tier -->
        @foreach($treeGroups as $grp)
            <div class="perf-card overflow-hidden mb-4">
                <div class="p-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#F8FAFC;">
                    <div>
                        <span class="badge rounded-pill bg-primary me-2">Level {{ $grp['tier_level'] }}</span>
                        <span class="fw-bold">{{ $grp['tier_name'] }} Tree ({{ count($grp['members']) }})</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 small">
                        @if(!empty($grp['top']))
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">
                                <i class="bi bi-trophy-fill me-1"></i>Top: {{ $grp['top']['business_name'] }} ({{ $grp['top']['score'] }}%)
                            </span>
                        @endif
                        @if(!empty($grp['least']) && count($grp['members']) > 1)
                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">
                                <i class="bi bi-exclamation-circle-fill me-1"></i>Lowest: {{ $grp['least']['business_name'] }} ({{ $grp['least']['score'] }}%)
                            </span>
                        @endif
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;background:#FAFBFD;">
                            <tr>
                                <th class="ps-4 py-2">Rank</th>
                                <th>Partner / Code</th>
                                <th>Parent Branch</th>
                                <th>Sales Progress</th>
                                <th>Revenue Progress</th>
                                <th>Status</th>
                                @if($canRevoke)<th class="pe-4 text-end">Access Control</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($grp['members'] as $i => $m)
                                <tr>
                                    <td class="ps-4 fw-bold text-muted">#{{ $i + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $m['business_name'] }}</div>
                                        <div class="text-muted" style="font-size:0.72rem;">
                                            <span class="font-monospace text-primary">{{ $m['code'] }}</span> · {{ $m['name'] }}
                                        </div>
                                    </td>
                                    <td class="text-muted">{{ $m['parent_label'] }}</td>
                                    <td style="min-width:140px;">
                                        <div class="fw-semibold">{{ $m['team_sales'] }} @if($m['target_sales'] > 0)<span class="text-muted fw-normal">/ {{ $m['target_sales'] }}</span>@endif</div>
                                        <div class="perf-bar-bg mt-1">
                                            <div class="perf-bar-fill" style="width:{{ min(100, $m['sales_pct']) }}%;background:{{ $m['sales_pct'] >= 75 ? '#16A34A' : ($m['sales_pct'] >= 40 ? '#F59E0B' : '#DC2626') }};"></div>
                                        </div>
                                    </td>
                                    <td style="min-width:150px;">
                                        <div class="fw-semibold">₹{{ number_format($m['team_revenue'], 0) }} @if($m['target_revenue'] > 0)<span class="text-muted fw-normal">/ ₹{{ number_format($m['target_revenue'], 0) }}</span>@endif</div>
                                        <div class="perf-bar-bg mt-1">
                                            <div class="perf-bar-fill" style="width:{{ min(100, $m['revenue_pct']) }}%;background:{{ $m['revenue_pct'] >= 75 ? '#16A34A' : ($m['revenue_pct'] >= 40 ? '#F59E0B' : '#DC2626') }};"></div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($m['status'] === 'active')
                                            @if($m['needs_attention'])
                                                <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle">Needs Attention</span>
                                            @else
                                                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Active</span>
                                            @endif
                                        @else
                                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle">Revoked</span>
                                        @endif
                                    </td>
                                    @if($canRevoke)
                                        <td class="pe-4 text-end">
                                            @if($m['status'] === 'active')
                                                <form method="POST" action="{{ $actionBase }}/{{ $m['id'] }}/revoke" class="d-inline" onsubmit="return confirm('Revoke access for {{ addslashes($m['business_name']) }} ({{ $m['code'] }})?');">
                                                    @csrf
                                                    <input type="hidden" name="reason" value="Low target performance">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-0.5" style="font-size:0.72rem;">
                                                        <i class="bi bi-slash-circle me-1"></i>Revoke Access
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ $actionBase }}/{{ $m['id'] }}/reactivate" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-0.5" style="font-size:0.72rem;">
                                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Restore Access
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
</div>
</body>
</html>
