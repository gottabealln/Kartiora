@extends('reseller.accounting.layout')
@section('title', 'Payouts & Settlements — ' . $partner->reseller_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0">Payouts &amp; Settlements</h1>
        <div class="small text-muted">Bank settlements, UTR references, TDS deductions, and pending receivable balance</div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="acc-card p-3"><div class="small text-muted">Total Earned (+ Adj.)</div><div class="h5 fw-bold text-primary mb-0">₹{{ number_format($snap['total_earned_inr'] + $snap['adj_net_inr'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="acc-card p-3"><div class="small text-muted">Net Paid Out</div><div class="h5 fw-bold text-success mb-0">₹{{ number_format($snap['paid_out_inr'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="acc-card p-3"><div class="small text-muted">TDS Deducted</div><div class="h5 fw-bold text-secondary mb-0">₹{{ number_format($snap['tds_total_inr'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="acc-card p-3"><div class="small text-muted">Pending Balance</div><div class="h5 fw-bold text-warning mb-0">₹{{ number_format($snap['pending_payout_inr'], 2) }}</div></div></div>
</div>

<div class="acc-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="background:#F8FAFC;">
    <div>
        <i class="bi bi-bank me-1 text-primary"></i><strong>Registered Payout Bank Account:</strong>
        {{ $partner->bank_name ?: 'Not set' }} · A/C Holder: <strong>{{ $partner->bank_account_holder ?: $partner->name }}</strong>
        @if($partner->bank_account_number) · A/C: <code>{{ substr($partner->bank_account_number, 0, 2) . '••••' . substr($partner->bank_account_number, -4) }}</code>@endif
        @if($partner->bank_ifsc) · IFSC: <code>{{ $partner->bank_ifsc }}</code>@endif
    </div>
    <a href="/reseller/kyc" class="btn btn-sm btn-outline-primary rounded-pill">View KYC Details</a>
</div>

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Settlement History</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Batch / Ref</th><th class="text-end">Gross (₹)</th><th class="text-end">TDS (₹)</th><th class="text-end">Net Settled (₹)</th><th>UTR Reference</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($snap['payout_list'] as $p)
                    <tr>
                        <td>{{ $p['date'] }}</td>
                        <td class="font-monospace fw-semibold">{{ $p['batch'] }}</td>
                        <td class="text-end">₹{{ number_format($p['gross_inr'], 2) }}</td>
                        <td class="text-end text-muted">₹{{ number_format($p['tds_inr'], 2) }}</td>
                        <td class="text-end fw-bold text-success">₹{{ number_format($p['net_inr'], 2) }}</td>
                        <td class="font-monospace">{{ $p['utr'] }}</td>
                        <td><span class="badge bg-{{ $p['status'] === 'paid' ? 'success' : 'warning text-dark' }}">{{ ucfirst($p['status']) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No payout settlements recorded in this period yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
