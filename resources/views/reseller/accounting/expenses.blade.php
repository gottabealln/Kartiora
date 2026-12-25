@extends('reseller.accounting.layout')
@section('title', 'My Expenses — ' . $partner->reseller_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-0">My Business Expenses</h1>
        <div class="small text-muted">Track district travel, local marketing, associate incentives, events, and input GST</div>
    </div>
    <a href="{{ $base_path }}/expenses?from={{ $from }}&to={{ $to }}&format=csv" class="btn btn-sm btn-dark rounded-pill px-3">
        <i class="bi bi-download me-1"></i>Export Expenses CSV
    </a>
</div>

<!-- Record New Expense Card -->
<div class="acc-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3"><i class="bi bi-plus-circle-fill text-primary me-1"></i>Record Expense</h2>
    <form method="POST" action="{{ $base_path }}/expenses" class="row g-2 align-items-end">
        @csrf
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Date *</label>
            <input type="date" name="expense_date" class="form-control form-control-sm" required value="{{ date('Y-m-d') }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Category *</label>
            <select name="category" class="form-select form-select-sm" required>
                <option value="Field Travel & Fuel">Field Travel &amp; Fuel</option>
                <option value="Local Marketing & Ads">Local Marketing &amp; Ads</option>
                <option value="Associate Incentives">Associate Incentives</option>
                <option value="Trade Events & Demos">Trade Events &amp; Demos</option>
                <option value="Office & Telecom">Office &amp; Telecom</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Vendor / Payee</label>
            <input type="text" name="payee_name" class="form-control form-control-sm" placeholder="e.g. Print Shop">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Amount (₹) *</label>
            <input type="number" step="0.01" min="1" name="amount_inr" class="form-control form-control-sm" required placeholder="0.00">
        </div>
        <div class="col-6 col-md-1">
            <label class="form-label small fw-semibold mb-1">GST (₹)</label>
            <input type="number" step="0.01" min="0" name="gst_inr" class="form-control form-control-sm" value="0">
        </div>
        <div class="col-6 col-md-1">
            <label class="form-label small fw-semibold mb-1">Mode</label>
            <select name="payment_mode" class="form-select form-select-sm">
                <option>UPI</option><option>Bank Transfer</option><option>Card</option><option>Cash</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold">Add Expense</button>
        </div>
        <div class="col-md-6">
            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional notes or purpose…">
        </div>
        <div class="col-md-6">
            <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="Optional UTR / Bill / Invoice number…">
        </div>
    </form>
</div>

<div class="acc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">Expense Ledger ({{ $snap['expenses']->count() }} entries)</h2>
        <span class="fw-bold text-danger small">Total: ₹{{ number_format($snap['expenses_inr'], 2) }} (GST: ₹{{ number_format($snap['expenses_gst_inr'], 2) }})</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Category</th><th>Payee</th><th>Mode / Ref</th><th>Notes</th><th class="text-end">GST</th><th class="text-end">Amount</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($snap['expenses'] as $ex)
                    <tr>
                        <td>{{ $ex->expense_date }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $ex->category }}</span></td>
                        <td>{{ $ex->payee_name ?: '—' }}</td>
                        <td>{{ $ex->payment_mode }} {{ $ex->reference_no ? '· ' . $ex->reference_no : '' }}</td>
                        <td class="text-muted">{{ $ex->notes ?: '—' }}</td>
                        <td class="text-end text-muted">₹{{ number_format((float) $ex->gst_inr, 2) }}</td>
                        <td class="text-end fw-bold text-danger">₹{{ number_format((float) $ex->amount_inr, 2) }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ $base_path }}/expenses/{{ $ex->id }}/delete" onsubmit="return confirm('Delete this expense entry?')">
                                @csrf
                                <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No expenses logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
