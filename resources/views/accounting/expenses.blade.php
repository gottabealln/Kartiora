@extends('accounting.layout')
@section('title', 'Operating Expenses — Kartiora Accounting')
@section('content')
<h1 class="h4 fw-bold mb-1">Operating Expenses</h1>
<div class="small text-muted mb-4">Record platform operating expenses with private receipt uploads to complete Profit &amp; Loss.</div>

@if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
<div class="acc-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3">Record Expense</h2>
    <form method="POST" action="/accounting/expenses" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-2"><input type="text" name="category" class="form-control form-control-sm" required placeholder="Category (Cloud/Ops)"></div>
        <div class="col-md-3"><input type="text" name="vendor_name" class="form-control form-control-sm" required placeholder="Vendor Name"></div>
        <div class="col-md-2"><input type="number" step="0.01" name="amount_inr" class="form-control form-control-sm" required placeholder="Amount (₹)"></div>
        <div class="col-md-2"><input type="date" name="expense_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div>
        <div class="col-md-3"><input type="file" name="receipt" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf,.webp"></div>
        <div class="col-md-10"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes (optional)"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Save Expense</button></div>
    </form>
</div>
@endif

<div class="acc-card p-4">
    <div class="table-responsive">
        <table class="table table-sm small align-middle">
            <thead><tr><th>Date</th><th>Category</th><th>Vendor</th><th class="text-end">Amount</th><th>Receipt</th></tr></thead>
            <tbody>
                @forelse($expenses as $ex)
                    <tr>
                        <td>{{ $ex->expense_date->format('Y-m-d') }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $ex->category }}</span></td>
                        <td>{{ $ex->vendor_name }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($ex->amount_paise/100, 2) }}</td>
                        <td>@if($ex->receipt_path)<a href="/accounting/files/receipt/{{ $ex->id }}" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2">Download</a>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center py-3">No expenses recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $expenses->links() }}
</div>
@endsection
