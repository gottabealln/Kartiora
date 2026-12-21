@extends('layouts.reseller')

@section('content')
    <div class="sa-page-head">
        <div>
            <h1 class="sa-page-title">Channel Partner Overview &amp; Earnings</h1>
            <p class="sa-page-sub">Isolated partner console for <strong>{{ $reseller['business_name'] }}</strong> · {{ ucfirst(str_replace('_', ' ', $reseller['level_type'])) }} Channel Partner · Split: {{ (float)(100 - $sharePct) }}% base + 100% markup.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/reseller/brand" class="sa-btn-ghost"><i class="bi bi-palette-fill"></i> Logo &amp; Colors</a>
            <a href="/reseller/customers" class="sa-btn-primary"><i class="bi bi-person-plus-fill"></i> Enroll Customer</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="sa-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold">Total Customers</span>
                    <span class="badge rounded-pill" style="background:var(--sa-primary-soft);color:var(--sa-primary);"><i class="bi bi-people-fill"></i></span>
                </div>
                <div class="h3 fw-bold mb-0" style="color:var(--sa-primary);">{{ $totalCustomers }}</div>
                <div class="text-muted" style="font-size:0.74rem;">{{ $activeCustomers }} active · {{ $monthlySubs }} mo / {{ $annualSubs }} yr</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sa-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold">Your Net Earnings</span>
                    <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <div class="h3 fw-bold mb-0 text-success">{{ formatINR($totalEarnings) }}</div>
                <div class="text-muted" style="font-size:0.74rem;">Total Sales: {{ formatINR($totalSales) }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sa-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold">Wallet Balance</span>
                    <span class="badge rounded-pill" style="background:var(--sa-accent-soft);color:var(--sa-accent);"><i class="bi bi-wallet2"></i></span>
                </div>
                <div class="h3 fw-bold mb-0 {{ $isLowBalance ? 'text-danger' : '' }}">{{ formatINR($walletBalance) }}</div>
                <div class="text-muted" style="font-size:0.74rem;">Min required: {{ formatINR($minWallet) }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="sa-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-muted fw-semibold">Kartiora Share ({{ $sharePct }}%)</span>
                    <span class="badge rounded-pill" style="background:var(--sa-accent-soft);color:var(--sa-accent);"><i class="bi bi-pie-chart-fill"></i></span>
                </div>
                <div class="h3 fw-bold mb-0" style="color:var(--sa-accent);">{{ formatINR($totalKartioraSh) }}</div>
                <div class="text-muted" style="font-size:0.74rem;">{{ $expiringSoon }} renewing soon · {{ $expiredCount }} expired</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Recent Enrolled Customers</h2>
                    <a href="/reseller/customers" class="small fw-semibold text-decoration-none" style="color:var(--sa-primary);">Manage All</a>
                </div>
                @if(empty($customers))
                    <p class="text-muted small mb-0">No customers enrolled yet. Click "Enroll Customer" to start earning!</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;">
                                <tr><th>Business / Customer</th><th>Plan</th><th class="text-end">Sold For</th><th class="text-end">Your Earning</th></tr>
                            </thead>
                            <tbody>
                                @foreach(array_slice($customers, 0, 6) as $c)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small">{{ $c['business_name'] }}</div>
                                            <div class="text-muted" style="font-size:0.72rem;">{{ $c['customer_name'] }} · {{ $c['domain_name'] ?: $c['email'] }}</div>
                                        </td>
                                        <td><span class="badge rounded-pill bg-light text-dark border">{{ ucfirst($c['plan_key']) }} · {{ ucfirst($c['billing_cycle']) }}</span></td>
                                        <td class="text-end small fw-semibold">{{ formatINR((float)$c['selling_price']) }}</td>
                                        <td class="text-end small fw-bold text-success">{{ formatINR((float)$c['reseller_total_earning']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="sa-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Latest Wallet Transactions</h2>
                    <a href="/reseller/wallet" class="small fw-semibold text-decoration-none" style="color:var(--sa-primary);">Full Ledger</a>
                </div>
                <div class="d-flex flex-column gap-2">
                    @foreach(array_slice($walletTxns, 0, 5) as $wt)
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3" style="background:var(--sa-bg);">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-truncate">{{ $wt['description'] }}</div>
                                <div class="text-muted font-monospace" style="font-size:0.7rem;">{{ $wt['txn_code'] }}</div>
                            </div>
                            <span class="fw-bold small flex-shrink-0 {{ $wt['txn_type'] === 'debit' ? 'text-danger' : 'text-success' }}">
                                {{ $wt['txn_type'] === 'debit' ? '-' : '+' }}{{ formatINR((float)$wt['amount']) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
