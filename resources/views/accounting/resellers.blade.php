@extends('accounting.layout')
@section('title', 'Reseller Accounts & Payouts — Kartiora Accounting')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">Channel Partner Accounts, Payouts &amp; Adjustments</h1>
        <div class="small text-muted">Min payout threshold: ₹{{ number_format(((int)$settings['min_payout_paise'])/100, 2) }} · TDS: {{ ((int)$settings['tds_rate_bps'])/100 }}% above ₹{{ number_format(((int)$settings['tds_threshold_paise'])/100, 2) }}/yr</div>
    </div>
</div>

<div class="acc-card p-4 mb-4">
    <form method="GET" action="/accounting/resellers" class="row g-2 mb-3">
        <div class="col-md-5"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search channel partner name, code, email…"></div>
        <div class="col-md-3">
            <select name="tier_id" class="form-select form-select-sm">
                <option value="">All Tiers</option>
                @foreach($tiers as $t)<option value="{{ $t->id }}" {{ $tierId == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table table-sm small align-middle">
            <thead><tr><th>Channel Partner</th><th>Tier</th><th class="text-end">Earned</th><th class="text-end">Paid</th><th class="text-end">Pending</th><th class="text-end">Reversed</th><th></th></tr></thead>
            <tbody>
                @foreach($resellers as $r)
                    @php $b = $balances[$r->id]; @endphp
                    <tr>
                        <td><strong>{{ $r->name }}</strong><div class="text-muted font-monospace" style="font-size:0.72rem;">{{ $r->reseller_code }}</div></td>
                        <td>{{ $r->tier_name ?: 'Standalone' }}</td>
                        <td class="text-end">₹{{ number_format($b['earned_paise']/100, 2) }}</td>
                        <td class="text-end text-success">₹{{ number_format($b['paid_paise']/100, 2) }}</td>
                        <td class="text-end fw-bold text-primary">₹{{ number_format($b['pending_paise']/100, 2) }}</td>
                        <td class="text-end text-danger">₹{{ number_format($b['reversed_paise']/100, 2) }}</td>
                        <td class="text-end"><a href="/accounting/resellers/{{ $r->id }}/statement" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2">Statement</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $resellers->links() }}
</div>

@if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Create Payout Batch (Maker-Checker)</h2>
            <form method="POST" action="/accounting/payouts/batch" class="row g-2">
                @csrf
                <div class="col-md-5"><input type="number" name="reseller_id" class="form-control form-control-sm" required placeholder="Channel Partner ID"></div>
                <div class="col-md-4"><input type="number" step="0.01" name="amount_inr" class="form-control form-control-sm" required placeholder="Amount (₹)"></div>
                <div class="col-md-3"><button class="btn btn-sm btn-primary w-100 rounded-pill">Create</button></div>
                <div class="col-12"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Batch notes (optional)"></div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Manual Adjustment (Bonus / Penalty / Correction)</h2>
            <form method="POST" action="/accounting/adjustments" class="row g-2">
                @csrf
                <div class="col-md-4"><input type="number" name="reseller_id" class="form-control form-control-sm" required placeholder="Channel Partner ID"></div>
                <div class="col-md-4">
                    <select name="type" class="form-select form-select-sm">
                        <option value="bonus">Bonus (+)</option>
                        <option value="penalty">Penalty (-)</option>
                        <option value="correction">Correction</option>
                    </select>
                </div>
                <div class="col-md-4"><input type="number" step="0.01" name="amount_inr" class="form-control form-control-sm" required placeholder="Amount (₹)"></div>
                <div class="col-md-9"><input type="text" name="reason" class="form-control form-control-sm" required placeholder="Mandatory reason for adjustment"></div>
                <div class="col-md-3"><button class="btn btn-sm btn-outline-primary w-100 rounded-pill">Submit</button></div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="acc-card p-4 mb-4" id="payouts">
    <h2 class="h6 fw-bold mb-3">Payout Batches</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead><tr><th>Batch</th><th>Gross</th><th>TDS</th><th>Net</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($batches as $b)
                    <tr>
                        <td class="font-monospace fw-bold">{{ $b->batch_code }}</td>
                        <td>₹{{ number_format($b->total_gross_paise/100, 2) }}</td>
                        <td>₹{{ number_format($b->total_tds_paise/100, 2) }}</td>
                        <td class="fw-bold">₹{{ number_format($b->total_net_paise/100, 2) }}</td>
                        <td><span class="badge bg-{{ $b->status === 'paid' ? 'success' : ($b->status === 'rejected' ? 'danger' : 'warning text-dark') }}">{{ $b->status }}</span></td>
                        <td>
                            @if($b->status === 'pending_approval' && in_array($actor['role'], ['accounts_manager', 'superadmin'], true))
                                <form method="POST" action="/accounting/payouts/batch/{{ $b->id }}/approve" class="d-inline">
                                    @csrf
                                    <button name="decision" value="approve" class="btn btn-sm btn-success rounded-pill py-0 px-2">Approve</button>
                                    <button name="decision" value="reject" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">Reject</button>
                                </form>
                            @endif
                            @if($b->status === 'approved' && in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                                @foreach($b->items as $it)
                                    @if(in_array($it->status, ['approved', 'partial'], true))
                                    <form method="POST" action="/accounting/payouts/item/{{ $it->id }}/settle" enctype="multipart/form-data" class="d-inline-flex gap-1 align-items-center mt-1">
                                        @csrf
                                        <input type="text" name="utr_reference" class="form-control form-control-sm" style="width:120px;" placeholder="UTR Ref" required>
                                        <button name="status" value="paid" class="btn btn-sm btn-primary rounded-pill py-0 px-2">Mark Paid</button>
                                    </form>
                                    @endif
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-2">No payout batches yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="acc-card p-4" id="adjustments">
    <h2 class="h6 fw-bold mb-3">Pending &amp; Recent Adjustments</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead><tr><th>Channel Partner</th><th>Type</th><th>Amount</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($adjustments as $a)
                    <tr>
                        <td>{{ $a->reseller?->name ?? ('#'.$a->reseller_id) }}</td>
                        <td>{{ ucfirst($a->type) }}</td>
                        <td class="fw-bold {{ $a->amount_paise >= 0 ? 'text-success' : 'text-danger' }}">₹{{ number_format($a->amount_paise/100, 2) }}</td>
                        <td>{{ $a->reason }}</td>
                        <td><span class="badge bg-{{ $a->status === 'approved' ? 'success' : ($a->status === 'rejected' ? 'danger' : 'warning text-dark') }}">{{ $a->status }}</span></td>
                        <td>
                            @if($a->status === 'pending' && in_array($actor['role'], ['accounts_manager', 'superadmin'], true))
                                <form method="POST" action="/accounting/adjustments/{{ $a->id }}/approve" class="d-inline">
                                    @csrf
                                    <button name="decision" value="approve" class="btn btn-sm btn-success rounded-pill py-0 px-2">Approve</button>
                                    <button name="decision" value="reject" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">Reject</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-2">No adjustments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
