@extends($printMode ? 'accounting.print-shell' : 'reseller.accounting.layout')
@section('title', 'Account Statement — ' . $partner->reseller_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0">{{ $partner->business_name ?: $partner->name }} — Account Statement</h1>
        <div class="small text-muted font-monospace">{{ $partner->reseller_code }} · {{ $tier?->name ?? 'Channel Partner' }} · Period: {{ $from }} to {{ $to }}</div>
    </div>
    @if(!$printMode)
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ $base_path }}/statement?from={{ $from }}&to={{ $to }}&format=csv" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="bi bi-download me-1"></i>Export CSV</a>
        <a href="{{ $base_path }}/statement?from={{ $from }}&to={{ $to }}&format=pdf" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3"><i class="bi bi-printer me-1"></i>Print / Save PDF</a>
    </div>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Total Earned</div><div class="h5 fw-bold text-primary mb-0">₹{{ number_format($snap['total_earned_inr'], 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Adjustments (Net)</div><div class="h5 fw-bold mb-0">₹{{ number_format($snap['adj_net_inr'], 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Settled (+ TDS)</div><div class="h5 fw-bold text-success mb-0">₹{{ number_format($snap['paid_out_inr'] + $snap['tds_total_inr'], 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Closing Receivable</div><div class="h5 fw-bold text-warning mb-0">₹{{ number_format($snap['pending_payout_inr'], 2) }}</div></div></div>
</div>

<div class="acc-card p-3 mb-4 small">
    <div class="fw-bold mb-1"><i class="bi bi-shield-check text-primary me-1"></i>Tax &amp; KYC Summary</div>
    <div class="text-muted">
        PAN on File: <strong class="text-dark font-monospace">{{ $partner->pan_number ?: 'Not provided' }}</strong> ·
        GSTIN: <strong class="text-dark font-monospace">{{ $taxProf?->gstin ?: 'Unregistered / Not applicable' }}</strong> ·
        TDS Deducted in Period: <strong class="text-dark">₹{{ number_format($snap['tds_total_inr'], 2) }}</strong> ·
        My Logged Expenses: <strong class="text-dark">₹{{ number_format($snap['expenses_inr'], 2) }}</strong>
    </div>
</div>

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Chronological Running-Balance Ledger</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Credit (₹)</th><th class="text-end">Debit (₹)</th><th class="text-end">Running Balance (₹)</th></tr>
            </thead>
            <tbody>
                @forelse($events as $e)
                    <tr>
                        <td>{{ $e['date'] }}</td>
                        <td>{{ $e['type'] }}</td>
                        <td>{{ $e['ref'] }}</td>
                        <td class="text-end text-success">{{ $e['credit'] > 0 ? '₹' . number_format($e['credit'], 2) : '—' }}</td>
                        <td class="text-end text-danger">{{ $e['debit'] > 0 ? '₹' . number_format($e['debit'], 2) : '—' }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($e['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-4">No statement entries recorded in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
