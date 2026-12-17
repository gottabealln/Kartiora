@extends('accounting.layout')
@section('title', 'Reconciliation & Refunds — Kartiora Accounting')
@section('content')
<h1 class="h4 fw-bold mb-1">Payments Reconciliation &amp; Refund Commission Reversals</h1>
<div class="small text-muted mb-4">Import bank/gateway settlement CSVs to auto-match against client payments &amp; payout UTRs, or reverse upline commissions on order refunds.</div>

@if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-2">Import Gateway / Bank Statement (CSV)</h2>
            <div class="small text-muted mb-2">Format: <code>date,reference,amount_inr</code> (e.g. <code>2026-12-15,UTR123456,1799.00</code>)</div>
            <form method="POST" action="/accounting/reconciliation/import" enctype="multipart/form-data">
                @csrf
                <input type="file" name="csv_file" accept=".csv,.txt" class="form-control form-control-sm mb-2">
                <textarea name="csv_text" rows="2" class="form-control form-control-sm font-monospace mb-2" placeholder="Or paste CSV rows here…"></textarea>
                <button class="btn btn-sm btn-primary rounded-pill px-3">Import &amp; Auto-Match</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-2 text-danger">Order Refund / Chargeback Commission Reversal</h2>
            <div class="small text-muted mb-2">Reverses all upline <code>commission_ledger</code> rows for an order and posts a reversing journal entry.</div>
            <form method="POST" action="/accounting/refunds/reverse">
                @csrf
                <input type="number" name="order_id" class="form-control form-control-sm mb-2" required placeholder="Order ID">
                <input type="text" name="reason" class="form-control form-control-sm mb-2" required placeholder="Refund / Chargeback reason">
                <button class="btn btn-sm btn-danger rounded-pill px-3">Reverse Upline Commissions</button>
            </form>
        </div>
    </div>
</div>
@endif

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Reconciliation Queue</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle">
            <thead><tr><th>Date</th><th>Reference</th><th class="text-end">Amount</th><th>Match</th><th>Status</th><th>Notes</th></tr></thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r->txn_date->format('Y-m-d') }}</td>
                        <td class="font-monospace">{{ $r->reference }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($r->amount_paise/100, 2) }}</td>
                        <td>{{ $r->matched_type ? ($r->matched_type . ' #' . $r->matched_id) : '—' }}</td>
                        <td><span class="badge bg-{{ $r->status === 'matched' ? 'success' : ($r->status === 'disputed' ? 'danger' : 'warning text-dark') }}">{{ $r->status }}</span></td>
                        <td>
                            @if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                            <form method="POST" action="/accounting/reconciliation/{{ $r->id }}" class="d-inline-flex gap-1">
                                @csrf
                                <select name="status" class="form-select form-select-sm" style="width:110px;">
                                    <option value="matched" {{ $r->status === 'matched' ? 'selected' : '' }}>Matched</option>
                                    <option value="unmatched" {{ $r->status === 'unmatched' ? 'selected' : '' }}>Unmatched</option>
                                    <option value="disputed" {{ $r->status === 'disputed' ? 'selected' : '' }}>Disputed</option>
                                </select>
                                <input type="text" name="notes" value="{{ $r->notes }}" class="form-control form-control-sm" style="width:130px;" placeholder="Note">
                                <button class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2">Save</button>
                            </form>
                            @else
                                {{ $r->notes ?: '—' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-3">No reconciliation rows imported yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@endsection
