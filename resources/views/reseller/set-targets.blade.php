<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Set Targets — {{ $me->reseller_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .hc-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .progress { height: 7px; border-radius: 999px; background: #E2E8F0; }
        .progress-bar { border-radius: 999px; }
    </style>
</head>
<body>
@if(session('superadmin_auth') && session('superadmin_impersonating_reseller_id'))
<div class="text-white py-2 px-3" style="background:linear-gradient(90deg,#0F172A,#1E3A8A);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>
            <strong>Super Admin View:</strong> Viewing <strong>{{ $me->name }}</strong> ({{ $me->reseller_code }})
        </div>
        <div class="d-flex gap-2">
            <a href="/reseller/overview" class="btn btn-sm btn-outline-light rounded-pill py-0 px-3">Console</a>
            <a href="/superadmin/hierarchy/stop-impersonate" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill py-0 px-3">← Back to Super Admin</a>
        </div>
    </div>
</div>
@endif

<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/reseller/overview" class="btn btn-sm btn-light border rounded-pill">← Console</a>
            <a href="/reseller/targets" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold"><i class="bi bi-bullseye me-1"></i>Targets &amp; Analytics</a>
            <a href="/reseller/set-targets" class="btn btn-sm btn-primary rounded-pill fw-semibold"><i class="bi bi-sliders2-vertical me-1"></i>Set Targets</a>
            <a href="/reseller/network" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-diagram-3 me-1"></i>Hierarchy</a>
        </div>
        <span class="badge rounded-pill bg-primary-subtle text-primary font-monospace px-3 py-2">{{ $me->reseller_code }}</span>
    </div>
</header>

<main class="container py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold border-0 shadow-sm">{{ $flash['msg'] ?? '' }}</div>
    @endif

    <!-- Reference Banner: Your Own Target to Distribute -->
    @if($progress['target'])
        <div class="hc-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#EEF4FF;border-color:#C7DAFF;">
            <div class="small">
                <strong class="text-primary"><i class="bi bi-info-circle-fill me-1"></i>Your Active Target ({{ $me->reseller_code }}):</strong>
                <strong>{{ number_format($progress['target_sales']) }} sales</strong> &amp;
                <strong>₹{{ number_format($progress['target_revenue'], 0) }}</strong>
                ({{ $progress['period_start'] }} → {{ $progress['period_end'] }}) ·
                Achieved: <strong>{{ number_format($progress['team_sales']) }} sales</strong> / <strong>₹{{ number_format($progress['team_revenue'], 0) }}</strong>
            </div>
            @if($directChildren->count() > 0 && $progress['target_sales'] > 0)
                <span class="badge rounded-pill bg-white text-primary border px-3 py-2">
                    Suggested per partner: ~{{ (int) ceil($progress['target_sales'] / $directChildren->count()) }} sales
                    @if($progress['target_revenue'] > 0)
                        · ₹{{ number_format(ceil($progress['target_revenue'] / $directChildren->count()), 0) }}
                    @endif
                </span>
            @endif
        </div>
    @endif

    <!-- ASSIGN TARGET FORM -->
    <div class="hc-card p-4 mb-4">
        <h1 class="h5 fw-bold mb-1"><i class="bi bi-sliders2-vertical me-2 text-primary"></i>Set Targets for {{ $childTier?->name ?? 'Direct Downline' }}</h1>
        <p class="small text-muted mb-3">
            Assign storekeeper sales targets and/or revenue targets (₹) to individual partners directly under <strong>{{ $me->reseller_code }}</strong>, or apply a uniform target to your entire direct team.
        </p>

        @if($directChildren->isNotEmpty())
            <form method="POST" action="/reseller/targets/assign" class="row g-3 align-items-end p-3 rounded-4 bg-light border">
                @csrf
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Assign To *</label>
                    <select name="target_reseller_id" class="form-select form-select-sm" required>
                        <option value="ALL">ALL Direct Partners ({{ $directChildren->count() }})</option>
                        @foreach($directChildren as $dc)
                            <option value="{{ $dc->id }}">{{ $dc->reseller_code }} — {{ $dc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Sales Target (#)</label>
                    <input type="number" name="target_sales" class="form-control form-control-sm" min="0" placeholder="e.g. 100" value="15">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Revenue Target (₹)</label>
                    <input type="number" step="100" name="target_revenue" class="form-control form-control-sm" min="0" placeholder="e.g. 200000" value="0">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Period</label>
                    <select name="period_type" class="form-select form-select-sm">
                        <option value="monthly">This Month</option>
                        <option value="quarterly">This Quarter</option>
                        <option value="yearly">This Year</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button type="submit" class="btn btn-sm btn-success w-100 rounded-pill fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Save Target
                    </button>
                </div>
                <div class="col-12">
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional note (e.g. Monthly district onboarding goal)">
                </div>
            </form>
        @else
            <div class="alert alert-light border rounded-4 small text-muted mb-0">
                <i class="bi bi-people me-1"></i>You don't have any direct downline partners yet. Invite partners from <a href="/reseller/network" class="fw-semibold">My Network &amp; Invites</a> to set their targets here.
            </div>
        @endif
    </div>

    <!-- DOWNLINE TARGET TRACKER TABLE -->
    @if($directChildren->isNotEmpty())
    <div class="hc-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-steps me-2 text-primary"></i>Downline Target Performance ({{ $directChildren->count() }})</h2>
            <span class="small text-muted">Live rollup across each partner's branch</span>
        </div>

        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Partner</th>
                        <th>Sales Progress</th>
                        <th>Revenue Progress</th>
                        <th>Daily Pace Needed</th>
                        <th>Status</th>
                        <th>Period</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $badgeStyles = [
                            'achieved'  => ['Achieved', 'bg-success'],
                            'on_track'  => ['On Track', 'bg-primary'],
                            'at_risk'   => ['Slightly Behind', 'bg-warning text-dark'],
                            'behind'    => ['Behind', 'bg-danger'],
                            'no_target' => ['Not Set', 'bg-secondary'],
                        ];
                    @endphp
                    @foreach($directChildren as $dc)
                        @php
                            $cp = $childProgress[(int) $dc->id] ?? [];
                            $bs = $badgeStyles[$cp['pace_status'] ?? 'no_target'] ?? ['Not Set', 'bg-secondary'];
                        @endphp
                        <tr>
                            <td class="font-monospace fw-bold">{{ $dc->reseller_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $dc->name }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $dc->tier_name }}</div>
                            </td>
                            <td style="min-width:170px;">
                                <div class="d-flex justify-content-between">
                                    <span><strong>{{ $cp['team_sales'] ?? 0 }}</strong> / {{ ($cp['target_sales'] ?? 0) > 0 ? $cp['target_sales'] : '—' }}</span>
                                    <span class="text-primary fw-bold">{{ $cp['sales_pct'] ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-primary" style="width:{{ $cp['sales_pct'] ?? 0 }}%;"></div>
                                </div>
                            </td>
                            <td style="min-width:190px;">
                                <div class="d-flex justify-content-between">
                                    <span><strong>₹{{ number_format($cp['team_revenue'] ?? 0, 0) }}</strong> / {{ ($cp['target_revenue'] ?? 0) > 0 ? '₹' . number_format($cp['target_revenue'], 0) : '—' }}</span>
                                    <span class="text-success fw-bold">{{ $cp['revenue_pct'] ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-1">
                                    <div class="progress-bar bg-success" style="width:{{ $cp['revenue_pct'] ?? 0 }}%;"></div>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                @if(!empty($cp['target']))
                                    <div class="fw-semibold">{{ number_format($cp['required_daily_sales'] ?? 0, 1) }} sales/day</div>
                                    @if(($cp['target_revenue'] ?? 0) > 0)
                                        <div class="text-muted" style="font-size:0.72rem;">₹{{ number_format($cp['required_daily_revenue'] ?? 0, 0) }}/day</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="badge rounded-pill {{ $bs[1] }}">{{ $bs[0] }}</span></td>
                            <td class="text-muted text-nowrap">
                                @if(!empty($cp['target']))
                                    {{ $cp['period_start'] }} → {{ $cp['period_end'] }}
                                @else
                                    No target
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</main>
</body>
</html>
