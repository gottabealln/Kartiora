<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Invoices &amp; Billing â€” {{ $vendor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:960px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 fw-bold mb-0">{{ $vendor->name }} â€” Invoices &amp; Billing</h1>
            <div class="small text-muted">Your Kartiora subscription invoices and payment receipts.</div>
        </div>
        <a href="/admin/store" class="btn btn-sm btn-outline-primary rounded-pill px-3">â† Back to Studio</a>
    </div>
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <table class="table table-sm small align-middle mb-0">
            <thead><tr><th>Invoice No</th><th>Issued</th><th>Due</th><th class="text-end">Total</th><th class="text-end">Paid</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="font-monospace fw-bold">{{ $inv->invoice_no }}</td>
                        <td>{{ $inv->issue_date->format('M j, Y') }}</td>
                        <td>{{ $inv->due_date->format('M j, Y') }}</td>
                        <td class="text-end fw-bold">â‚¹{{ number_format($inv->total_paise/100, 2) }}</td>
                        <td class="text-end text-success">â‚¹{{ number_format($inv->paid_paise/100, 2) }}</td>
                        <td><span class="badge bg-{{ $inv->status === 'paid' ? 'success' : 'warning text-dark' }}">{{ $inv->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted text-center py-3">No invoices issued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-3">{{ $invoices->links() }}</div>
    </div>
</div>
</body>
</html>
