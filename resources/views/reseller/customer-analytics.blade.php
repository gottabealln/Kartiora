<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $customer->business_name }} â€” Customer Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .ca-hero {
            background: linear-gradient(135deg, #003B95 0%, #1D4ED8 55%, #0F172A 100%);
            border-radius: 20px; color: #fff; padding: 26px 28px;
            box-shadow: 0 14px 36px rgba(0, 59, 149, 0.16);
        }
        .ca-avatar {
            width: 56px; height: 56px; border-radius: 16px;
            background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28);
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.2rem; color: #fff; flex-shrink: 0;
        }
        .ca-card {
            background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .ca-kpi {
            background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;
            padding: 16px 18px; height: 100%;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .ca-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07); }
        .ca-kpi-icon {
            width: 36px; height: 36px; border-radius: 11px;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;
        }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<div class="container py-4" style="max-width:1160px;">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <a href="/reseller/customers" class="btn btn-sm btn-white bg-white border rounded-pill px-3 shadow-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>Back to My Customers
        </a>
        <div class="d-flex gap-2">
            @if($vendor)
                <a href="/store/{{ $vendor->slug }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-shop me-1"></i>Visit Live Store
                </a>
            @endif
            <a href="/reseller/enroll" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                <i class="bi bi-person-plus-fill me-1"></i>Enroll Another Customer
            </a>
        </div>
    </div>

    <!-- Hero Profile Card -->
    <div class="ca-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="ca-avatar">{{ strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $customer->business_name), 0, 2) ?: 'ST') }}</div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h1 class="h4 fw-bold mb-0 text-white">{{ $customer->business_name }}</h1>
                        <span class="badge rounded-pill bg-white text-primary fw-bold">{{ ucfirst($customer->plan_key) }} Â· {{ ucfirst($customer->billing_cycle) }}</span>
                        <span class="badge rounded-pill bg-{{ $customer->status === 'active' ? 'success' : ($customer->status === 'trial' ? 'warning text-dark' : 'danger') }}">{{ ucfirst($customer->status) }}</span>
                    </div>
                    <div class="small" style="color:rgba(255,255,255,0.85);">
                        <i class="bi bi-person me-1"></i>{{ $customer->customer_name }}
                        Â· <i class="bi bi-envelope ms-2 me-1"></i>{{ $customer->email }}
                        @if($customer->phone) Â· <i class="bi bi-telephone ms-2 me-1"></i>{{ $customer->phone }}@endif
                    </div>
                    @if($customer->domain_name)
                        <div class="small mt-1" style="color:rgba(255,255,255,0.78);">
                            <i class="bi bi-globe me-1"></i><span class="font-monospace">{{ $customer->domain_name }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="text-md-end">
                <div class="small" style="color:rgba(255,255,255,0.75);">Subscription Renewal</div>
                <div class="fw-bold fs-6">{{ $customer->expires_at ? \Carbon\Carbon::parse($customer->expires_at)->format('M j, Y') : 'â€”' }}</div>
                <span class="badge rounded-pill {{ $daysLeft > 7 ? 'bg-success' : ($daysLeft > 0 ? 'bg-warning text-dark' : 'bg-danger') }}">
                    {{ $daysLeft > 0 ? $daysLeft . ' days remaining' : 'Expired' }}
                </span>
            </div>
        </div>
    </div>

    <!-- 6 KPI Analytics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Store GMV</span>
                    <span class="ca-kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-currency-rupee"></i></span>
                </div>
                <div class="h5 fw-bold text-primary mb-0">â‚¹{{ number_format($storeRevenue, 2) }}</div>
                <div class="text-muted" style="font-size:0.72rem;">6-month sales</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Store Orders</span>
                    <span class="ca-kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-bag-check"></i></span>
                </div>
                <div class="h5 fw-bold text-dark mb-0">{{ $storeOrdersCount }}</div>
                <div class="text-muted" style="font-size:0.72rem;">Avg â‚¹{{ $storeOrdersCount > 0 ? number_format($storeRevenue / $storeOrdersCount, 0) : '0' }}/order</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Active Catalog</span>
                    <span class="ca-kpi-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-box-seam"></i></span>
                </div>
                <div class="h5 fw-bold text-dark mb-0">{{ $storeProductsCount }}</div>
                <div class="text-muted" style="font-size:0.72rem;">Listed products</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Plan Price</span>
                    <span class="ca-kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-receipt"></i></span>
                </div>
                <div class="h5 fw-bold text-dark mb-0">â‚¹{{ number_format((float) $customer->selling_price, 2) }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ ucfirst($customer->billing_cycle) }} billing</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Your Earning</span>
                    <span class="ca-kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <div class="h5 fw-bold text-success mb-0">â‚¹{{ number_format((float) $customer->reseller_total_earning, 2) }}</div>
                <div class="text-muted" style="font-size:0.72rem;">Net partner profit</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="ca-kpi">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small text-muted fw-semibold">Renewal</span>
                    <span class="ca-kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-calendar-event"></i></span>
                </div>
                <div class="h5 fw-bold text-dark mb-0">{{ $daysLeft > 0 ? $daysLeft . 'd' : 'Due' }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ ucfirst($customer->status) }}</div>
            </div>
        </div>
    </div>

    <!-- Daily / Weekly / Monthly / Yearly Store Analytics -->
    @include('partials.analytics-period-panel', [
        'panelId'       => 'customerStoreAnalytics',
        'panelTitle'    => 'Store Sales & Order Analytics',
        'revenueLabel'  => 'Store GMV',
        'countLabel'    => 'Orders',
        'accentColor'   => '#003B95',
        'periodData'    => \App\Services\AnalyticsPeriodService::forOrders((int) ($customer->vendor_id ?? 0)),
    ])

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="ca-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>6-Month Store Revenue Trend</h2>
                        <div class="small text-muted">Monthly storefront sales performance for {{ $customer->business_name }}</div>
                    </div>
                </div>
                <canvas id="custRevChart" height="120"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="ca-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-activity me-2 text-success"></i>Monthly Order Volume</h2>
                    <div class="small text-muted mb-3">Completed orders per month</div>
                    <canvas id="custOrdChart" height="175"></canvas>
                </div>
                <div class="pt-3 border-top mt-3 small d-flex justify-content-between">
                    <span class="text-muted">Enrolled On</span>
                    <strong>{{ $customer->created_at ? \Carbon\Carbon::parse($customer->created_at)->format('M j, Y') : 'â€”' }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Subscription Summary -->
    <div class="ca-card p-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Subscription &amp; Account Summary</h2>
        <div class="row g-3 small">
            <div class="col-md-3"><div class="text-muted">Plan Tier</div><div class="fw-bold">{{ ucfirst($customer->plan_key) }} ({{ ucfirst($customer->billing_cycle) }})</div></div>
            <div class="col-md-3"><div class="text-muted">Customer Selling Price</div><div class="fw-bold">â‚¹{{ number_format((float) $customer->selling_price, 2) }}</div></div>
            <div class="col-md-3"><div class="text-muted">Your Net Earning</div><div class="fw-bold text-success">â‚¹{{ number_format((float) $customer->reseller_total_earning, 2) }}</div></div>
            <div class="col-md-3"><div class="text-muted">Domain / Subdomain</div><div class="fw-bold font-monospace">{{ $customer->domain_name ?: 'Not configured' }}</div></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const months = @json($months);
const revSeries = @json($revSeries);
const ordSeries = @json($ordSeries);

new Chart(document.getElementById('custRevChart'), {
    type: 'bar',
    data: {
        labels: months,
        datasets: [{
            label: 'Revenue (â‚¹)',
            data: revSeries,
            backgroundColor: 'rgba(37, 99, 235, 0.85)',
            borderRadius: 8,
            maxBarThickness: 38
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('custOrdChart'), {
    type: 'line',
    data: {
        labels: months,
        datasets: [{
            label: 'Orders',
            data: ordSeries,
            borderColor: '#10B981',
            backgroundColor: 'rgba(16, 185, 129, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
</body>
</html>
