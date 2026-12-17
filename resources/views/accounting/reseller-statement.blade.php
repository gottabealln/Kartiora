@extends($printMode ? 'accounting.print-shell' : 'accounting.layout')
@section('title', 'Reseller Statement — ' . $reseller->name)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0">{{ $reseller->name }} — Account Statement</h1>
        <div class="small text-muted font-monospace">{{ $reseller->reseller_code }} · {{ $tier?->name ?? 'Standalone' }}</div>
    </div>
    @if(!$printMode)
    <div class="d-flex gap-2">
        <a href="?format=csv" class="btn btn-sm btn-outline-primary rounded-pill px-3">Export CSV</a>
        <a href="?format=pdf" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3">Print / PDF</a>
    </div>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Total Earned</div><div class="h5 fw-bold text-primary mb-0">₹{{ number_format($bal['earned_paise']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Adjustments (Net)</div><div class="h5 fw-bold mb-0">₹{{ number_format($bal['adj_net_paise']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Paid Out</div><div class="h5 fw-bold text-success mb-0">₹{{ number_format($bal['paid_paise']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">Pending Balance</div><div class="h5 fw-bold text-warning mb-0">₹{{ number_format($bal['pending_paise']/100, 2) }}</div></div></div>
</div>

@if(!$printMode && isset($actor) && in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="acc-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-2">Tax &amp; Bank Details (Encrypted at Rest · Masked)</h2>
    <div class="small text-muted mb-3">
        GSTIN: <strong>{{ $taxProf?->gstin ?: '—' }}</strong> · State: <strong>{{ $taxProf?->state_code ?: 'KL' }}</strong> ·
        PAN: <strong>{{ \App\Models\AccountingTaxProfile::mask($taxProf?->pan_encrypted) }}</strong> ·
        Bank: <strong>{{ $taxProf?->bank_name ?: '—' }}</strong> (A/C: <strong>{{ \App\Models\AccountingTaxProfile::mask($taxProf?->bank_account_encrypted) }}</strong>, IFSC: <strong>{{ \App\Models\AccountingTaxProfile::mask($taxProf?->ifsc_encrypted) }}</strong>)
    </div>
    <form method="POST" action="/accounting/tax-profile" class="row g-2">
        @csrf
        <input type="hidden" name="party_type" value="reseller">
        <input type="hidden" name="party_id" value="{{ $reseller->id }}">
        <div class="col-md-2"><input type="text" name="gstin" class="form-control form-control-sm" placeholder="GSTIN" value="{{ $taxProf?->gstin }}"></div>
        <div class="col-md-2"><input type="text" name="state_code" class="form-control form-control-sm" placeholder="State (KL)" value="{{ $taxProf?->state_code ?? 'KL' }}"></div>
        <div class="col-md-2"><input type="text" name="pan" class="form-control form-control-sm" placeholder="New PAN"></div>
        <div class="col-md-2"><input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Bank Name" value="{{ $taxProf?->bank_name }}"></div>
        <div class="col-md-2"><input type="text" name="bank_account" class="form-control form-control-sm" placeholder="New A/C No"></div>
        <div class="col-md-2"><input type="text" name="ifsc" class="form-control form-control-sm" placeholder="New IFSC"></div>
        <div class="col-12"><button class="btn btn-sm btn-outline-primary rounded-pill px-3">Save Encrypted Details</button></div>
    </form>
</div>
@endif

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Running Balance Ledger</h2>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Credit</th><th class="text-end">Debit</th><th class="text-end">Running Balance</th></tr></thead>
            <tbody>
                @forelse($events as $e)
                    <tr>
                        <td>{{ $e['date'] }}</td>
                        <td>{{ $e['type'] }}</td>
                        <td>{{ $e['ref'] }}</td>
                        <td class="text-end text-success">{{ $e['credit'] > 0 ? '₹'.number_format($e['credit']/100, 2) : '—' }}</td>
                        <td class="text-end text-danger">{{ $e['debit'] > 0 ? '₹'.number_format($e['debit']/100, 2) : '—' }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($e['balance']/100, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-3">No statement entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
