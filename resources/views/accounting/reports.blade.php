@extends('accounting.layout')
@section('title', 'Tax, Reports, Period Closing & Audit — Kartiora Accounting')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-0">Tax (GST/TDS), Financial Reports, Period Closing &amp; Audit Log</h1>
        <div class="small text-muted">Verify configurable GST &amp; TDS rates/thresholds with your Chartered Accountant before filing.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="/accounting/reports/export/trial_balance" class="btn btn-sm btn-outline-primary rounded-pill">Export Trial Balance CSV</a>
        <a href="/accounting/reports/export/gstr1" class="btn btn-sm btn-outline-success rounded-pill">Export GSTR-1 CSV</a>
        <a href="/accounting/reports/export/tds" class="btn btn-sm btn-outline-dark rounded-pill">Export TDS CSV</a>
    </div>
</div>

<!-- GST & TDS Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">GST Taxable Value</div><div class="h5 fw-bold mb-0">₹{{ number_format($gstSummary['taxable_paise']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">CGST + SGST</div><div class="h5 fw-bold text-primary mb-0">₹{{ number_format(($gstSummary['cgst_paise'] + $gstSummary['sgst_paise'])/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">IGST</div><div class="h5 fw-bold text-info mb-0">₹{{ number_format($gstSummary['igst_paise']/100, 2) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="acc-card p-3"><div class="small text-muted">TDS Deducted (Channel Partners)</div><div class="h5 fw-bold text-danger mb-0">₹{{ number_format($tdsSummaryPaise/100, 2) }}</div></div></div>
</div>

<!-- Trial Balance -->
<div class="acc-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Trial Balance</h2>
    <table class="table table-sm small align-middle mb-0">
        <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="text-end">Total Debit</th><th class="text-end">Total Credit</th></tr></thead>
        <tbody>
            @php $tDr = 0; $tCr = 0; @endphp
            @foreach($trialBalance as $tb)
                @php $tDr += (int)$tb->dr; $tCr += (int)$tb->cr; @endphp
                <tr>
                    <td class="font-monospace">{{ $tb->code }}</td>
                    <td>{{ $tb->name }}</td>
                    <td>{{ ucfirst($tb->type) }}</td>
                    <td class="text-end">₹{{ number_format($tb->dr/100, 2) }}</td>
                    <td class="text-end">₹{{ number_format($tb->cr/100, 2) }}</td>
                </tr>
            @endforeach
            <tr class="table-light fw-bold">
                <td colspan="3">Totals (Must Balance)</td>
                <td class="text-end">₹{{ number_format($tDr/100, 2) }}</td>
                <td class="text-end">₹{{ number_format($tCr/100, 2) }}</td>
            </tr>
        </tbody>
    </table>
</div>

@if(in_array($actor['role'], ['accounts_manager', 'superadmin'], true))
<div class="row g-3 mb-4" id="periods">
    <div class="col-lg-5">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-2">Close Accounting Period (Lock Month)</h2>
            <form method="POST" action="/accounting/periods/close" class="row g-2 mb-3">
                @csrf
                <div class="col-5"><input type="month" name="period_ym" class="form-control form-control-sm" required></div>
                <div class="col-4"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes"></div>
                <div class="col-3"><button class="btn btn-sm btn-danger w-100 rounded-pill">Close</button></div>
            </form>
            <div class="small">
                @forelse($periods as $p)
                    <span class="badge bg-{{ $p->status === 'closed' ? 'danger' : 'success' }} me-1">{{ $p->period_ym }} ({{ $p->status }})</span>
                @empty
                    <span class="text-muted">No closed periods yet.</span>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="acc-card p-4 h-100">
            <h2 class="h6 fw-bold mb-2">Tax &amp; Payout Settings (Accounts Manager Only)</h2>
            <form method="POST" action="/accounting/settings" class="row g-2">
                @csrf
                <div class="col-md-4"><label class="small text-muted">Company GSTIN</label><input type="text" name="company_gstin" value="{{ $settings['company_gstin'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="small text-muted">State</label><input type="text" name="company_state_code" value="{{ $settings['company_state_code'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="small text-muted">Min Payout (paise)</label><input type="number" name="min_payout_paise" value="{{ $settings['min_payout_paise'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="small text-muted">TDS Rate (bps)</label><input type="number" name="tds_rate_bps" value="{{ $settings['tds_rate_bps'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="small text-muted">TDS Threshold (paise)</label><input type="number" name="tds_threshold_paise" value="{{ $settings['tds_threshold_paise'] }}" class="form-control form-control-sm"></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100 rounded-pill">Save Settings</button></div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="acc-card p-4">
    <h2 class="h6 fw-bold mb-3">Accounting Audit Log</h2>
    <div class="table-responsive">
        <table class="table table-sm small mb-0">
            <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th><th>IP</th></tr></thead>
            <tbody>
                @forelse($audit as $al)
                    <tr>
                        <td>{{ $al->created_at }}</td>
                        <td>{{ $al->actor_type }} #{{ $al->actor_id }} ({{ $al->actor_role }})</td>
                        <td class="font-monospace">{{ $al->action }}</td>
                        <td>{{ $al->target_type }} #{{ $al->target_id }}</td>
                        <td class="font-monospace">{{ $al->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center py-2">No audit logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
