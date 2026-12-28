<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $reseller->name }} — Channel Partner Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <style>
        body { background: #F1F5F9; color: #0F172A; font-family: 'Inter', sans-serif; }
        h1, h2, h3 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .rd-hero {
            background: linear-gradient(135deg, #003B95 0%, #1E1B4B 100%);
            color: #FFFFFF; border-radius: 22px; padding: 1.5rem 1.75rem;
            box-shadow: 0 16px 36px rgba(0, 59, 149, 0.18);
        }
        .rd-avatar {
            width: 56px; height: 56px; border-radius: 16px;
            background: rgba(255,255,255,0.16); border: 1.5px solid rgba(255,255,255,0.3);
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.2rem; color: #fff; flex-shrink: 0;
        }
        .rd-kpi {
            background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px;
            padding: 1rem 1.15rem; height: 100%; box-shadow: 0 4px 14px rgba(15,23,42,.04);
        }
        .rd-kpi-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;
        }
        .rd-card {
            background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 18px;
            padding: 1.25rem 1.4rem; box-shadow: 0 6px 20px rgba(15,23,42,.04);
        }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<div class="container py-4" style="max-width:1080px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="/sadm012/hierarchy" class="btn btn-sm btn-white bg-white border rounded-pill px-3 fw-semibold shadow-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Hierarchy
        </a>
        <span class="small text-muted font-monospace">ID #{{ $reseller->id }} · {{ $reseller->reseller_code }}</span>
    </div>

    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 border-0 shadow-sm small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif

    <!-- Hero Profile Card -->
    <div class="rd-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rd-avatar">{{ strtoupper(substr($reseller->name, 0, 2)) }}</div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h4 fw-bold mb-0 text-white">{{ $reseller->name }}</h1>
                        <span class="badge rounded-pill bg-white text-primary fw-bold">{{ $tier?->name ?? 'Unassigned' }} · {{ $tier?->share_percent ?? 0 }}%</span>
                        <span class="badge rounded-pill bg-{{ $reseller->status === 'active' ? 'success' : ($reseller->status === 'pending' ? 'warning text-dark' : 'danger') }}">{{ ucfirst($reseller->status) }}</span>
                    </div>
                    <div class="small" style="color:rgba(255,255,255,0.82);">
                        <i class="bi bi-envelope me-1"></i>{{ $reseller->email }}
                        @if($reseller->phone) · <i class="bi bi-telephone ms-2 me-1"></i>{{ $reseller->phone }}@endif
                    </div>
                    <div class="small mt-1" style="color:rgba(255,255,255,0.72);">
                        <i class="bi bi-diagram-3 me-1"></i>Upline Parent:
                        @if($parent)
                            <a href="/sadm012/hierarchy/reseller/{{ $parent->id }}" class="text-white fw-semibold">{{ $parent->name }} ({{ $parent->reseller_code }})</a>
                        @else
                            <span class="text-white fw-semibold">Kartiora (Platform Root)</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="/sadm012/hierarchy/reseller/{{ $reseller->id }}/impersonate" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold text-dark shadow-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Open {{ $tier?->name ?? 'Reseller' }} Dashboard
                </a>
                <form method="POST" action="/sadm012/hierarchy/reseller/{{ $reseller->id }}/status" class="d-flex gap-2 bg-white bg-opacity-10 p-2 rounded-pill">
                    @csrf
                    <select name="status" class="form-select form-select-sm rounded-pill border-0" style="min-width:120px;">
                        <option value="active" {{ $reseller->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="pending" {{ $reseller->status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="suspended" {{ $reseller->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    </select>
                    <button class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-primary">Update</button>
                </form>
            </div>
        </div>
    </div>

    <!-- KYC & Payout Bank Details (Always Visible to Super Admin) -->
    @php
        $hasKyc = !empty($reseller->pan_number) || !empty($reseller->id_proof_number) || !empty($reseller->bank_account_number) || !empty($reseller->passport_photo_path);
    @endphp
    <div class="rd-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-vcard-fill text-primary me-2"></i>KYC &amp; Payout Bank Details</h2>
            @if($hasKyc)
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Submitted</span>
            @else
                <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-hourglass-split me-1"></i>KYC Not Yet Submitted</span>
            @endif
        </div>
        <div class="row g-3 align-items-center small">
            @if(!empty($reseller->passport_photo_path))
                <div class="col-auto">
                    <a href="{{ assetUrl($reseller->passport_photo_path) }}" target="_blank" title="View full passport photo">
                        <img src="{{ assetUrl($reseller->passport_photo_path) }}" alt="Passport Photo"
                             class="rounded-3 border shadow-sm" style="width:76px;height:92px;object-fit:cover;">
                    </a>
                </div>
            @endif
            <div class="col-md-4">
                <div class="text-muted">PAN Card Number</div>
                <div class="fw-bold font-monospace">{{ $reseller->pan_number ?: '—' }}</div>
                <div class="text-muted mt-2">Personal ID ({{ strtoupper(str_replace('_', ' ', (string) ($reseller->id_proof_type ?: 'ID'))) }})</div>
                <div class="fw-bold font-monospace">{{ $reseller->id_proof_number ?: '—' }}</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted">Bank Account Holder</div>
                <div class="fw-bold">{{ $reseller->bank_account_holder ?: '—' }}</div>
                <div class="text-muted mt-2">Bank &amp; Account</div>
                <div class="fw-bold">
                    {{ $reseller->bank_name ?: '—' }}
                    @if(!empty($reseller->bank_account_number)) · <span class="font-monospace">{{ $reseller->bank_account_number }}</span>@endif
                    @if(!empty($reseller->bank_ifsc)) · IFSC: <span class="font-monospace">{{ $reseller->bank_ifsc }}</span>@endif
                </div>
            </div>
        </div>
    </div>

    <!-- 6 KPI Analytics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Downline</span>
                    <span class="rd-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></span>
                </div>
                <div class="h5 fw-bold mb-0">{{ $directCount }} <span class="small text-muted fw-normal">/ {{ $totalDownline }}</span></div>
                <div class="text-muted" style="font-size:0.7rem;">Direct / Total</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Orders</span>
                    <span class="rd-kpi-icon bg-info-subtle text-info"><i class="bi bi-bag-check-fill"></i></span>
                </div>
                <div class="h5 fw-bold mb-0">{{ $ordersCount }}</div>
                <div class="text-muted" style="font-size:0.7rem;">Commissioned</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Total Earned</span>
                    <span class="rd-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-currency-rupee"></i></span>
                </div>
                <div class="h5 fw-bold text-primary mb-0">₹{{ number_format($earnedPaise / 100, 2) }}</div>
                <div class="text-muted" style="font-size:0.7rem;">Eff. {{ $effectivePct }}% share</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Paid Out</span>
                    <span class="rd-kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></span>
                </div>
                <div class="h5 fw-bold text-success mb-0">₹{{ number_format($paidPaise / 100, 2) }}</div>
                <div class="text-muted" style="font-size:0.7rem;">Settled</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Pending</span>
                    <span class="rd-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <div class="h5 fw-bold text-warning mb-0">₹{{ number_format($pendingPaise / 100, 2) }}</div>
                <div class="text-muted" style="font-size:0.7rem;">Payout due</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="rd-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Avg / Order</span>
                    <span class="rd-kpi-icon bg-secondary-subtle text-dark"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <div class="h5 fw-bold mb-0">₹{{ number_format($avgCommPaise / 100, 2) }}</div>
                <div class="text-muted" style="font-size:0.7rem;">Pool ₹{{ number_format($poolPaise / 100, 0) }}</div>
            </div>
        </div>
    </div>

    <!-- Daily / Weekly / Monthly / Yearly Commission Analytics -->
    @include('partials.analytics-period-panel', [
        'panelId'       => 'resellerDetailAnalytics',
        'panelTitle'    => 'Channel Partner Commission Analytics',
        'revenueLabel'  => 'Commission Earned',
        'countLabel'    => 'Ledger Entries',
        'accentColor'   => '#003B95',
        'periodData'    => \App\Services\AnalyticsPeriodService::forResellerCommissions((int) ($reseller->id ?? 0)),
    ])

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="rd-card h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Commission Earnings per Order</h2>
                <div style="height:220px;"><canvas id="rdEarningsChart"></canvas></div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="rd-card h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Paid vs Pending Split</h2>
                <div style="height:220px;"><canvas id="rdPayoutChart"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Top Downline Performers & Move Parent -->
    <div class="row g-3 mb-4">
        @if($topDownline->isNotEmpty())
        <div class="col-12 col-lg-7">
            <div class="rd-card h-100">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-trophy-fill me-2 text-warning"></i>Top Downline Performers</h2>
                <div class="table-responsive">
                    <table class="table table-sm small align-middle mb-0">
                        <thead><tr><th>Channel Partner</th><th>Tier</th><th>Orders</th><th>Earned</th></tr></thead>
                        <tbody>
                            @foreach($topDownline as $td)
                                <tr>
                                    <td><a href="/sadm012/hierarchy/reseller/{{ $td->id }}" class="fw-semibold text-decoration-none">{{ $td->name }}</a></td>
                                    <td><span class="badge bg-light text-dark border">{{ $td->tier_name }}</span></td>
                                    <td>{{ $td->orders_cnt }}</td>
                                    <td class="fw-bold text-primary">₹{{ number_format(((int) $td->earned_paise) / 100, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @if($eligibleParents->isNotEmpty())
        <div class="col-12 {{ $topDownline->isNotEmpty() ? 'col-lg-5' : '' }}">
            <div class="rd-card h-100">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Move to Different Parent</h2>
                <p class="small text-muted mb-3">Reassigning a channel partner updates their future upline chain while keeping all past ledger entries intact.</p>
                <form method="POST" action="/sadm012/hierarchy/reseller/{{ $reseller->id }}/move" class="d-flex flex-column gap-2">
                    @csrf
                    <select name="new_parent_id" class="form-select form-select-sm rounded-3">
                        @foreach($eligibleParents as $ep)
                            <option value="{{ $ep->id }}" {{ (int) $reseller->parent_reseller_id === (int) $ep->id ? 'selected' : '' }}>{{ $ep->name }} ({{ $ep->reseller_code }})</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">Move Channel Partner</button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <!-- Commission Ledger -->
    <div class="rd-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Commission Ledger</h2>
            <span class="small text-muted">{{ $ledger->total() }} entries</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm small align-middle mb-0">
                <thead class="table-light"><tr><th>Order</th><th>Profit Pool</th><th>Applied %</th><th>Commission</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    @forelse($ledger as $row)
                        <tr>
                            <td class="font-monospace fw-semibold">#{{ $row->order_id }}</td>
                            <td class="text-muted">₹{{ number_format(((int) $row->pool_paise) / 100, 2) }}</td>
                            <td><span class="badge bg-primary-subtle text-primary">{{ $row->percent_applied }}%</span></td>
                            <td class="fw-bold text-dark">₹{{ number_format(((int) $row->amount_paise) / 100, 2) }}</td>
                            <td>
                                <span class="badge rounded-pill bg-{{ $row->status === 'paid' ? 'success' : ($row->status === 'reversed' ? 'danger' : 'primary') }}">
                                    {{ ucfirst($row->status) }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $row->created_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No commission entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $ledger->links() }}</div>
    </div>
</div>

<script>
const labels = @json($chartLabels ?? []);
const values = @json($chartValues ?? []);
const paidVal = {{ round($paidPaise / 100, 2) }};
const pendVal = {{ round($pendingPaise / 100, 2) }};

new Chart(document.getElementById('rdEarningsChart'), {
    type: 'bar',
    data: {
        labels: labels.length ? labels : ['No orders yet'],
        datasets: [{
            label: 'Commission (₹)',
            data: values.length ? values : [0],
            backgroundColor: 'rgba(37, 99, 235, 0.85)',
            borderRadius: 8,
            maxBarThickness: 36
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: '#F1F5F9' } }, x: { grid: { display: false } } }
    }
});

new Chart(document.getElementById('rdPayoutChart'), {
    type: 'doughnut',
    data: {
        labels: ['Paid Out (₹)', 'Pending (₹)'],
        datasets: [{
            data: (paidVal + pendVal) > 0 ? [paidVal, pendVal] : [0, 1],
            backgroundColor: ['#10B981', '#F59E0B'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>
</body>
</html>
