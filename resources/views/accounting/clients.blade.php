@extends('accounting.layout')
@section('title', 'Client Accounts & Invoicing — Kartiora Accounting')
@section('content')
<h1 class="h4 fw-bold mb-1">Client Accounts, GST Invoicing &amp; Receivables Aging</h1>
<div class="small text-muted mb-4">Clients = Kartiora Sellers/Vendors paying platform subscriptions &amp; fees.</div>

<!-- Receivables Aging Buckets -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Aging 0–30 Days</div><div class="h5 fw-bold text-primary mb-0">₹{{ number_format($aging['0_30']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Aging 31–60 Days</div><div class="h5 fw-bold text-warning mb-0">₹{{ number_format($aging['31_60']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Aging 61–90 Days</div><div class="h5 fw-bold text-danger mb-0">₹{{ number_format($aging['61_90']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Aging 90+ Days</div><div class="h5 fw-bold text-dark mb-0">₹{{ number_format($aging['90_plus']/100, 2) }}</div></div></div>
</div>

@if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="acc-card p-4 mb-4" id="credit-notes">
    <h2 class="h6 fw-bold mb-3">Create GST Invoice / Credit Note / Debit Note</h2>
    <form method="POST" action="/accounting/invoices" class="row g-2">
        @csrf
        <div class="col-md-3">
            <select name="vendor_id" class="form-select form-select-sm" required>
                <option value="">Select Client (Store)…</option>
                @foreach($vendors as $v)<option value="{{ $v->id }}">{{ $v->name }} ({{ $v->subdomain }})</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="doc_type" class="form-select form-select-sm">
                <option value="invoice">Tax Invoice</option>
                <option value="credit_note">Credit Note</option>
                <option value="debit_note">Debit Note</option>
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="description" class="form-control form-control-sm" value="Kartiora Platform Subscription" required></div>
        <div class="col-md-2"><input type="number" step="0.01" name="unit_price_inr" class="form-control form-control-sm" placeholder="Amount (₹)" required></div>
        <div class="col-md-2"><input type="text" name="place_of_supply_state" class="form-control form-control-sm" value="KL" placeholder="State (KL/MH)"></div>
        <div class="col-md-2"><input type="text" name="hsn_sac" class="form-control form-control-sm" value="998314" placeholder="HSN/SAC"></div>
        <div class="col-md-2"><input type="number" step="0.1" name="gst_rate" class="form-control form-control-sm" value="18" placeholder="GST %"></div>
        <div class="col-md-2"><input type="date" name="issue_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div>
        <div class="col-md-2"><input type="date" name="due_date" class="form-control form-control-sm" value="{{ now()->addDays(15)->toDateString() }}"></div>
        <div class="col-md-2 d-flex align-items-center"><label class="small"><input type="checkbox" name="is_recurring" value="1" class="form-check-input me-1">Recurring</label></div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Generate</button></div>
    </form>
</div>
@endif

<div class="acc-card p-4 mb-4" id="invoices">
    <h2 class="h6 fw-bold mb-3">Client Invoices &amp; Payments</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle">
            <thead><tr><th>Doc No</th><th>Client</th><th>Due</th><th class="text-end">Total (incl. GST)</th><th class="text-end">Paid</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="font-monospace fw-bold"><a href="/accounting/invoices/{{ $inv->id }}/print" target="_blank">{{ $inv->invoice_no }}</a></td>
                        <td>{{ $inv->vendor?->name ?? ('#'.$inv->vendor_id) }}</td>
                        <td>{{ $inv->due_date->format('M j, Y') }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($inv->total_paise/100, 2) }}</td>
                        <td class="text-end text-success">₹{{ number_format($inv->paid_paise/100, 2) }}</td>
                        <td><span class="badge bg-{{ $inv->status === 'paid' ? 'success' : ($inv->status === 'overdue' ? 'danger' : 'warning text-dark') }}">{{ $inv->status }}</span></td>
                        <td>
                            @if($inv->paid_paise < $inv->total_paise && in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                                <form method="POST" action="/accounting/invoices/{{ $inv->id }}/pay" class="d-inline-flex gap-1">
                                    @csrf
                                    <input type="number" step="0.01" name="amount_inr" value="{{ number_format(($inv->total_paise - $inv->paid_paise)/100, 2, '.', '') }}" class="form-control form-control-sm" style="width:90px;">
                                    <input type="text" name="reference_no" placeholder="Ref/UTR" class="form-control form-control-sm" style="width:95px;">
                                    <button class="btn btn-sm btn-success rounded-pill py-0 px-2">Pay</button>
                                </form>
                                <form method="POST" action="/accounting/invoices/{{ $inv->id }}/remind" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2">Remind</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted text-center py-3">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</div>

<div class="acc-card p-4" id="payments">
    <h2 class="h6 fw-bold mb-3"><i class="bi bi-check2-square text-success me-2"></i>Payments Received</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light"><tr><th>Receipt No</th><th>Date</th><th>Client</th><th>Invoice</th><th>Method / Ref</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
                @forelse($recentPayments as $pm)
                    <tr>
                        <td class="font-monospace fw-bold">{{ $pm->receipt_no }}</td>
                        <td>{{ $pm->payment_date->format('M j, Y') }}</td>
                        <td>{{ $pm->invoice?->vendor?->name ?? ('#'.$pm->vendor_id) }}</td>
                        <td class="font-monospace">{{ $pm->invoice?->invoice_no ?? '—' }}</td>
                        <td>{{ strtoupper($pm->payment_method) }} {{ $pm->reference_no ? '· '.$pm->reference_no : '' }}</td>
                        <td class="text-end fw-bold text-success">₹{{ number_format($pm->amount_paise/100, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-3">No client payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
