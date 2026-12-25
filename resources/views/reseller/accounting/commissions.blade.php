@extends('reseller.accounting.layout')
@section('title', 'Sales & Commissions — ' . $partner->reseller_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0">Sales &amp; Commissions Ledger</h1>
        <div class="small text-muted">Storekeeper subscriptions &amp; hierarchy revenue share credited to <strong>{{ $partner->reseller_code }}</strong></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
            <button class="btn btn-sm btn-outline-primary rounded-pill px-3">Filter</button>
        </form>
        <a href="{{ $base_path }}/commissions?from={{ $from }}&to={{ $to }}&format=csv" class="btn btn-sm btn-dark rounded-pill px-3">
            <i class="bi bi-download me-1"></i>Export CSV
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="acc-card p-3"><div class="small text-muted">Gross Subscription Volume</div><div class="h4 fw-bold mb-0">₹{{ number_format($snap['gross_sales_inr'], 2) }}</div></div></div>
    <div class="col-md-4"><div class="acc-card p-3"><div class="small text-muted">Applicable Partner Share</div><div class="h4 fw-bold text-primary mb-0">{{ $share_pct }}%</div></div></div>
    <div class="col-md-4"><div class="acc-card p-3"><div class="small text-muted">Total Commission Earned</div><div class="h4 fw-bold text-success mb-0">₹{{ number_format($snap['total_earned_inr'], 2) }}</div></div></div>
</div>

<div class="acc-card p-4">
    <div class="table-responsive">
        <table class="table table-hover table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Source</th><th>Store / Reference</th><th>Plan</th><th class="text-end">Gross (₹)</th><th class="text-center">Share %</th><th class="text-end">Earned (₹)</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($snap['comm_items'] as $ci)
                    <tr>
                        <td>{{ $ci['date'] }}</td>
                        <td>{{ $ci['source'] }}</td>
                        <td class="fw-semibold">{{ $ci['reference'] }}</td>
                        <td>{{ $ci['plan'] }}</td>
                        <td class="text-end">₹{{ number_format($ci['gross_inr'], 2) }}</td>
                        <td class="text-center">{{ $ci['share_pct'] }}%</td>
                        <td class="text-end fw-bold {{ $ci['earned_inr'] >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format($ci['earned_inr'], 2) }}</td>
                        <td><span class="badge bg-success-subtle text-success">{{ ucfirst($ci['status']) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No sales or commission entries found in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
