@extends('reseller.accounting.layout')
@section('title', 'Accounting & Finance Overview — ' . $partner->reseller_code)
@section('content')
<div class="sa-page-head mb-3">
    <div>
        <h1 class="sa-page-title">Accounting &amp; Finance Overview</h1>
        <p class="sa-page-sub mb-0">Financial command center for your revenue share, payouts, operating expenses, and net profit.</p>
    </div>
    <form method="GET" action="{{ $base_path }}" class="d-flex flex-wrap align-items-center gap-2">
        <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm" style="width:auto;">
        <span class="small text-muted">to</span>
        <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm" style="width:auto;">
        <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Apply</button>
    </form>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="acc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">Revenue Share Earned</span>
                <span class="badge rounded-pill bg-primary-subtle text-primary">{{ $share_pct }}%</span>
            </div>
            <div class="h4 fw-bold text-primary mb-1">₹{{ number_format($snap['total_earned_inr'], 2) }}</div>
            <div class="text-muted" style="font-size:0.74rem;">Gross store sales: ₹{{ number_format($snap['gross_sales_inr'], 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="acc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">Pending Payout Receivable</span>
                <i class="bi bi-hourglass-split text-warning"></i>
            </div>
            <div class="h4 fw-bold text-warning mb-1">₹{{ number_format($snap['pending_payout_inr'], 2) }}</div>
            <div class="text-muted" style="font-size:0.74rem;">Settled to date: ₹{{ number_format($snap['paid_out_inr'], 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="acc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">My Operating Expenses</span>
                <i class="bi bi-cash-stack text-danger"></i>
            </div>
            <div class="h4 fw-bold text-danger mb-1">₹{{ number_format($snap['expenses_inr'], 2) }}</div>
            <div class="text-muted" style="font-size:0.74rem;">Input GST logged: ₹{{ number_format($snap['expenses_gst_inr'], 2) }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="acc-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-muted fw-semibold">Net Partner Profit</span>
                <i class="bi bi-wallet2 text-success"></i>
            </div>
            <div class="h4 fw-bold {{ $snap['net_profit_inr'] >= 0 ? 'text-success' : 'text-danger' }} mb-1">
                ₹{{ number_format($snap['net_profit_inr'], 2) }}
            </div>
            <div class="text-muted" style="font-size:0.74rem;">TDS deducted: ₹{{ number_format($snap['tds_total_inr'], 2) }}</div>
        </div>
    </div>
</div>

<!-- 6-Month Earnings vs Expenses & Payouts Chart -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-activity text-primary me-2"></i>Income, Payouts &amp; Expenses (Last 6 Months)</h2>
                    <div class="small text-muted">Monthly revenue share earned vs. settled payouts and recorded business expenses</div>
                </div>
            </div>
            <canvas id="paccTrendChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="acc-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart-fill text-warning me-2"></i>Top Expense Categories</h2>
                <a href="{{ $base_path }}/expenses" class="small fw-semibold text-decoration-none">Manage →</a>
            </div>
            @forelse($topExpenses as $te)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <span class="fw-medium">{{ $te->category }}</span>
                    <strong>₹{{ number_format((float) $te->total_inr, 2) }}</strong>
                </div>
            @empty
                <div class="text-muted small py-4 text-center">
                    No expenses recorded yet.<br>
                    <a href="{{ $base_path }}/expenses" class="fw-semibold">Log your first field or marketing expense →</a>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Recent Sales & Commission Credits -->
<div class="acc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-receipt text-primary me-2"></i>Recent Commission Credits</h2>
        <a href="{{ $base_path }}/commissions" class="small fw-semibold text-decoration-none">View Full Commission Ledger →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Source</th><th>Store / Reference</th><th>Plan</th><th class="text-end">Gross</th><th class="text-end">Your Share</th></tr>
            </thead>
            <tbody>
                @forelse(array_slice($snap['comm_items'], 0, 8) as $ci)
                    <tr>
                        <td>{{ $ci['date'] }}</td>
                        <td>{{ $ci['source'] }}</td>
                        <td class="fw-semibold">{{ $ci['reference'] }}</td>
                        <td>{{ $ci['plan'] }}</td>
                        <td class="text-end">₹{{ number_format($ci['gross_inr'], 2) }}</td>
                        <td class="text-end fw-bold text-success">₹{{ number_format($ci['earned_inr'], 2) }} ({{ $ci['share_pct'] }}%)</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No commission credits in this date range yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('paccTrendChart');
if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [
                { label: 'Earned (₹)', data: @json($earnSeries), backgroundColor: '#003B95', borderRadius: 6 },
                { label: 'Paid Out (₹)', data: @json($paySeries), backgroundColor: '#10B981', borderRadius: 6 },
                { label: 'Expenses (₹)', data: @json($expSeries), backgroundColor: '#FF7A00', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
}
</script>
@endpush
