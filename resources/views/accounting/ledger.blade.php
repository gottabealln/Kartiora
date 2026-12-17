@extends('accounting.layout')
@section('title', 'Manual Journals & Chart of Accounts — Kartiora Books')
@section('content')
<div class="sa-page-head mb-3">
    <div>
        <h1 class="sa-page-title">Manual Journals &amp; Chart of Accounts</h1>
        <p class="sa-page-sub mb-0">Immutable double-entry ledger. Corrections are made exclusively via reversing entries in an open period.</p>
    </div>
</div>

@if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="acc-card p-4 mb-4" id="manual-journal">
    <h2 class="h6 fw-bold mb-3"><i class="bi bi-journal-plus text-primary me-2"></i>New Manual Journal Entry</h2>
    <form method="POST" action="/accounting/ledger/manual" class="row g-2">
        @csrf
        <div class="col-md-2"><label class="small text-muted">Date</label><input type="date" name="entry_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-md-3">
            <label class="small text-muted">Debit Account</label>
            <select name="debit_account_code" class="form-select form-select-sm" required>
                @foreach($accounts as $a)<option value="{{ $a->code }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="small text-muted">Credit Account</label>
            <select name="credit_account_code" class="form-select form-select-sm" required>
                @foreach($accounts as $a)<option value="{{ $a->code }}" {{ $a->code === '1000' ? 'selected' : '' }}>{{ $a->code }} — {{ $a->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="small text-muted">Amount (₹)</label><input type="number" step="0.01" name="amount_inr" class="form-control form-control-sm" required placeholder="0.00"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold">Post Journal</button></div>
        <div class="col-12"><input type="text" name="description" class="form-control form-control-sm" required placeholder="Journal narration / notes (e.g. Monthly depreciation or bank charge adjustment)"></div>
    </form>
</div>
@endif

<div class="acc-card p-4 mb-4" id="coa">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-list-columns-reverse text-primary me-2"></i>Chart of Accounts</h2>
    </div>
    <div class="row g-2 small mb-3">
        @foreach($accounts as $a)
            <div class="col-md-4"><div class="p-2 rounded-3 bg-light border d-flex justify-content-between"><span><strong class="font-monospace">{{ $a->code }}</strong> · {{ $a->name }}</span><span class="badge bg-secondary">{{ $a->type }}</span></div></div>
        @endforeach
    </div>
    @if(in_array($actor['role'], ['accounts_manager', 'superadmin'], true))
    <form method="POST" action="/accounting/accounts" class="row g-2 pt-3 border-top">
        @csrf
        <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code (e.g. 5300)" required></div>
        <div class="col-md-5"><input type="text" name="name" class="form-control form-control-sm" placeholder="Account Name (e.g. Bank Charges)" required></div>
        <div class="col-md-3">
            <select name="type" class="form-select form-select-sm">
                <option value="asset">Asset</option>
                <option value="liability">Liability</option>
                <option value="equity">Equity</option>
                <option value="revenue">Revenue</option>
                <option value="expense" selected>Expense</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100 rounded-pill">+ Add Account</button></div>
    </form>
    @endif
</div>

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Posted Journal Entries</h2>
    @forelse($entries as $e)
        <div class="border rounded-3 p-3 mb-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div><strong class="font-monospace">{{ $e->entry_no }}</strong> · {{ $e->entry_date->format('Y-m-d') }} · <span class="badge bg-light text-dark border">{{ $e->source_type }}</span></div>
                @if(!$e->reverses_entry_id && in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                    <form method="POST" action="/accounting/ledger/{{ $e->id }}/reverse" class="d-inline-flex gap-1">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reversal reason" required style="width:170px;">
                        <button class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">Reverse</button>
                    </form>
                @endif
            </div>
            <div class="small text-muted mb-2">{{ $e->description }}</div>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Account</th><th>Memo</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
                    <tbody>
                        @foreach($e->lines as $l)
                            <tr>
                                <td><span class="font-monospace">{{ $l->account?->code }}</span> {{ $l->account?->name }}</td>
                                <td class="text-muted">{{ $l->memo }}</td>
                                <td class="text-end">{{ $l->debit_paise > 0 ? '₹'.number_format($l->debit_paise/100, 2) : '' }}</td>
                                <td class="text-end">{{ $l->credit_paise > 0 ? '₹'.number_format($l->credit_paise/100, 2) : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="text-muted small text-center py-3">No journal entries posted yet.</div>
    @endforelse
    {{ $entries->links() }}
</div>
@endsection
