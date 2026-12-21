@extends('accounting.layout')
@section('title', 'Accounting Dashboard — Kartiora Books')
@section('content')
<div class="sa-page-head mb-3">
    <div>
        <h1 class="sa-page-title">Accounting &amp; Finance Overview</h1>
        <p class="sa-page-sub mb-0">Zoho Books-style financial command center for receivables, payables, cash flow, and expenses.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
            <a href="/accounting/clients" class="acc-btn-orange"><i class="bi bi-plus-circle-fill"></i> New Invoice</a>
            <a href="/accounting/expenses" class="sa-btn-ghost"><i class="bi bi-cash-stack"></i> Record Expense</a>
        @endif
        <a href="/accounting/reports" class="sa-btn-ghost"><i class="bi bi-file-earmark-spreadsheet"></i> Reports &amp; Tax</a>
    </div>
</div>

<!-- Alerts Strip -->
@if($overdueCount > 0 || $failedPayoutsCount > 0 || $unreconciledCount > 0)
<div class="acc-card p-3 mb-4 d-flex flex-wrap gap-2 align-items-center small" style="background:#FFFBEB;border-color:#FDE68A;">
    <span class="fw-bold text-warning-emphasis"><i class="bi bi-exclamation-triangle-fill me-1"></i>Attention:</span>
    @if($overdueCount > 0)<a href="/accounting/clients" class="badge rounded-pill bg-danger text-decoration-none px-3 py-2">{{ $overdueCount }} Overdue Invoices →</a>@endif
    @if($failedPayoutsCount > 0)<a href="/accounting/resellers" class="badge rounded-pill bg-dark text-decoration-none px-3 py-2">{{ $failedPayoutsCount }} Failed Payouts →</a>@endif
    @if($unreconciledCount > 0)<a href="/accounting/reconciliation" class="badge rounded-pill bg-warning text-dark border text-decoration-none px-3 py-2">{{ $unreconciledCount }} Unreconciled Items →</a>@endif
</div>
@endif

<!-- ROW 1: Zoho Books Total Receivables & Total Payables Cards -->
@php
    $recDen = max(1, $receivablesPaise);
    $recCurrPct = round(($receivablesCurrentPaise / $recDen) * 100);
    $recOverPct = 100 - $recCurrPct;

    $payDen = max(1, $payablesTotalPaise);
    $payCurrPct = round(($payablesCurrentPaise / $payDen) * 100);
    $payOverPct = 100 - $payCurrPct;
@endphp
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-arrow-down-left-circle-fill text-primary me-2"></i>Total Receivables</h2>
                @if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                    <a href="/accounting/clients" class="small fw-semibold text-decoration-none" style="color:#003B95;">+ New Invoice</a>
                @endif
            </div>
            <div class="small text-muted mb-2">Total Unpaid Invoices: <strong class="text-dark">₹{{ number_format($receivablesPaise / 100, 2) }}</strong></div>
            <div class="progress rounded-pill mb-3" style="height:10px;background:#E2E8F0;">
                <div class="progress-bar" style="width:{{ $receivablesPaise > 0 ? $recCurrPct : 100 }}%;background:#2563EB;"></div>
                @if($receivablesOverduePaise > 0)
                    <div class="progress-bar" style="width:{{ $recOverPct }}%;background:#FF7A00;"></div>
                @endif
            </div>
            <div class="row g-2 pt-2 border-top">
                <div class="col-6 border-end">
                    <div class="text-uppercase fw-bold" style="font-size:0.68rem;color:#2563EB;">Current</div>
                    <div class="h5 fw-bold mb-0">₹{{ number_format($receivablesCurrentPaise / 100, 2) }}</div>
                </div>
                <div class="col-6 ps-3">
                    <div class="text-uppercase fw-bold" style="font-size:0.68rem;color:#EA580C;">Overdue</div>
                    <div class="h5 fw-bold mb-0" style="color:#EA580C;">₹{{ number_format($receivablesOverduePaise / 100, 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-arrow-up-right-circle-fill text-warning me-2"></i>Total Payables (Commissions)</h2>
                @if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                    <a href="/accounting/resellers" class="small fw-semibold text-decoration-none" style="color:#003B95;">+ New Payout</a>
                @endif
            </div>
            <div class="small text-muted mb-2">Total Unpaid Channel Partner Commissions: <strong class="text-dark">₹{{ number_format($payablesTotalPaise / 100, 2) }}</strong></div>
            <div class="progress rounded-pill mb-3" style="height:10px;background:#E2E8F0;">
                <div class="progress-bar" style="width:{{ $payablesTotalPaise > 0 ? $payCurrPct : 100 }}%;background:#0F766E;"></div>
                @if($payablesOverduePaise > 0)
                    <div class="progress-bar" style="width:{{ $payOverPct }}%;background:#EF4444;"></div>
                @endif
            </div>
            <div class="row g-2 pt-2 border-top">
                <div class="col-6 border-end">
                    <div class="text-uppercase fw-bold" style="font-size:0.68rem;color:#0F766E;">Pending Accrual</div>
                    <div class="h5 fw-bold mb-0">₹{{ number_format($payablesCurrentPaise / 100, 2) }}</div>
                </div>
                <div class="col-6 ps-3">
                    <div class="text-uppercase fw-bold" style="font-size:0.68rem;color:#DC2626;">Approved &amp; Due</div>
                    <div class="h5 fw-bold text-danger mb-0">₹{{ number_format($payablesOverduePaise / 100, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 2: Zoho Books Signature Cash Flow Card -->
<div class="acc-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-activity text-primary me-2"></i>Cash Flow (Last 6 Months)</h2>
            <div class="small text-muted">Incoming client payments vs outgoing payouts &amp; operating expenses</div>
        </div>
        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">6-Month Net: ₹{{ number_format(($totalInflowP - $totalOutflowP) / 100, 2) }}</span>
    </div>
    <div class="row g-4 align-items-center">
        <div class="col-12 col-lg-9">
            <canvas id="zbCashFlowChart" height="95"></canvas>
        </div>
        <div class="col-12 col-lg-3 border-start-lg ps-lg-4">
            <div class="d-flex flex-column gap-3 text-lg-end">
                <div>
                    <div class="small text-muted">Incoming <span class="text-success fw-bold">(+)</span></div>
                    <div class="h5 fw-bold text-success mb-0">₹{{ number_format($totalInflowP / 100, 2) }}</div>
                </div>
                <div>
                    <div class="small text-muted">Outgoing <span class="text-danger fw-bold">(-)</span></div>
                    <div class="h5 fw-bold text-danger mb-0">₹{{ number_format($totalOutflowP / 100, 2) }}</div>
                </div>
                <div class="pt-2 border-top">
                    <div class="small text-muted">Net Cash Flow <span class="fw-bold">(=)</span></div>
                    <div class="h4 fw-bold text-primary mb-0">₹{{ number_format(($totalInflowP - $totalOutflowP) / 100, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 3: Income & Expense Bar Chart + Your Top Expenses Doughnut -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Income and Expense</h2>
                    <div class="small text-muted">Invoiced revenue vs expenses &amp; settled payouts</div>
                </div>
            </div>
            <canvas id="zbIncomeExpChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Your Top Expenses</h2>
                <a href="/accounting/expenses" class="small fw-semibold text-decoration-none" style="color:#003B95;">View All →</a>
            </div>
            <div class="row align-items-center g-3">
                <div class="col-6">
                    <canvas id="zbTopExpChart" height="170"></canvas>
                </div>
                <div class="col-6 small">
                    @php $expPalette = ['#003B95', '#FF7A00', '#10B981', '#8B5CF6', '#EF4444']; @endphp
                    @forelse($topExpenses as $idx => $te)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-truncate me-2">
                                <span style="width:9px;height:9px;border-radius:50%;background:{{ $expPalette[$idx % 5] }};display:inline-block;" class="me-1"></span>
                                {{ $te->category }}
                            </span>
                            <strong>₹{{ number_format($te->total_paise / 100, 0) }}</strong>
                        </div>
                    @empty
                        <div class="text-muted">No expenses recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 4: Zoho Books Account Watchlist (Live Ledger Balances) -->
<div class="acc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-eye-fill text-primary me-2"></i>Account Watchlist</h2>
        <a href="/accounting/ledger" class="small fw-semibold text-decoration-none" style="color:#003B95;">Open Core Ledger →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light"><tr><th>Account</th><th>Type</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Net Balance</th></tr></thead>
            <tbody>
                @foreach($watchlist as $w)
                    @php
                        $net = in_array($w->type, ['asset', 'expense'], true) ? ((int)$w->dr - (int)$w->cr) : ((int)$w->cr - (int)$w->dr);
                    @endphp
                    <tr>
                        <td><span class="font-monospace text-muted me-2">{{ $w->code }}</span><strong>{{ $w->name }}</strong></td>
                        <td><span class="badge rounded-pill bg-light text-dark border">{{ ucfirst($w->type) }}</span></td>
                        <td class="text-end">₹{{ number_format($w->dr / 100, 2) }}</td>
                        <td class="text-end">₹{{ number_format($w->cr / 100, 2) }}</td>
                        <td class="text-end fw-bold text-primary">₹{{ number_format($net / 100, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const labels = @json($chartLabels);

new Chart(document.getElementById('zbCashFlowChart'), {
    type: 'line',
    data: {
        labels,
        datasets: [
            { label: 'Incoming Cash (₹)', data: @json($chartInflow), borderColor: '#10B981', backgroundColor: 'rgba(16,185,129,0.12)', fill: true, tension: 0.35, pointRadius: 4 },
            { label: 'Outgoing Cash (₹)', data: @json($chartOutflow), borderColor: '#FF7A00', backgroundColor: 'rgba(255,122,0,0.08)', fill: true, tension: 0.35, pointRadius: 4 }
        ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true, grid: { color: '#F1F5F9' } }, x: { grid: { display: false } } } }
});

new Chart(document.getElementById('zbIncomeExpChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            { label: 'Income (₹)', data: @json($chartIncome), backgroundColor: '#10B981', borderRadius: 6, maxBarThickness: 28 },
            { label: 'Expense (₹)', data: @json($chartExpense), backgroundColor: '#EF4444', borderRadius: 6, maxBarThickness: 28 }
        ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true, grid: { color: '#F1F5F9' } }, x: { grid: { display: false } } } }
});

const expLabels = @json($topExpenses->pluck('category'));
const expData   = @json($topExpenses->pluck('total_paise')->map(fn($v) => round($v / 100, 2)));
new Chart(document.getElementById('zbTopExpChart'), {
    type: 'doughnut',
    data: {
        labels: expLabels.length ? expLabels : ['No Expenses'],
        datasets: [{
            data: expData.length ? expData : [1],
            backgroundColor: expData.length ? ['#003B95', '#FF7A00', '#10B981', '#8B5CF6', '#EF4444'] : ['#E2E8F0'],
            borderWidth: 2,
            borderColor: '#FFFFFF'
        }]
    },
    options: { responsive: true, cutout: '64%', plugins: { legend: { display: false } } }
});
</script>
@endpush
