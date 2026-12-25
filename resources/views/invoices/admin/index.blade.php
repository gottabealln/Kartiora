<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoices â€” {{ $vendor->name }} | Kartiora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:1180px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <a href="/admin/orders" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Store Studio</a>
            <h1 class="h4 fw-bold mb-0 mt-1">Invoices &amp; Credit Notes</h1>
            <div class="small text-muted">{{ $vendor->name }} Â· Sequential, immutable seller-branded invoices</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.invoices.export_csv') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>GST CSV Export</a>
            <a href="{{ route('admin.invoices.settings') }}" class="btn btn-sm btn-primary"><i class="bi bi-gear me-1"></i>Invoice Settings</a>
        </div>
    </div>

    @if(session('status'))<div class="alert alert-success py-2 small">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2 small">{{ session('error') }}</div>@endif

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Issued Invoices</div><div class="h4 fw-bold mb-0">{{ $stats['total_count'] }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Credit Notes</div><div class="h4 fw-bold mb-0">{{ $stats['credit_notes'] }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Total Invoiced</div><div class="h4 fw-bold mb-0">â‚¹{{ number_format($stats['total_paise'] / 100, 2) }}</div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Total Tax</div><div class="h4 fw-bold mb-0">â‚¹{{ number_format($stats['tax_paise'] / 100, 2) }}</div></div></div>
    </div>

    <form method="GET" class="card border-0 shadow-sm p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small fw-semibold mb-1">Search</label><input type="text" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Invoice #, Order #, Buyer name/email/phone"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold mb-1">FY</label><select name="fy" class="form-select form-select-sm"><option value="">All FY</option>@foreach($fys as $fy)<option value="{{ $fy }}" @selected(request('fy')===$fy)>{{ $fy }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small fw-semibold mb-1">Status</label><select name="status" class="form-select form-select-sm"><option value="">All</option>@foreach(['paid','unpaid','refunded','cancelled'] as $st)<option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small fw-semibold mb-1">Type</label><select name="type" class="form-select form-select-sm"><option value="">All</option><option value="invoice" @selected(request('type')==='invoice')>Invoice</option><option value="credit_note" @selected(request('type')==='credit_note')>Credit Note</option></select></div>
            <div class="col-md-2 d-flex gap-1"><button class="btn btn-sm btn-dark flex-grow-1">Filter</button><a href="{{ route('admin.invoices.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.invoices.bulk_zip') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
            <span class="small fw-semibold">Showing {{ $invoices->total() }} document(s)</span>
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-zip me-1"></i>Download Selected ZIP</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width:32px;"></th>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Order #</th>
                        <th>Buyer</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        <tr>
                            <td><input type="checkbox" name="invoice_ids[]" value="{{ $inv->public_id }}" class="form-check-input"></td>
                            <td>
                                <a href="{{ route('admin.invoices.show', $inv->public_id) }}" class="fw-bold text-decoration-none">{{ $inv->invoice_number }}</a>
                                @if($inv->document_type === 'credit_note')<span class="badge bg-warning text-dark ms-1">CN</span>@endif
                            </td>
                            <td>{{ $inv->issued_at ? $inv->issued_at->format('d M Y') : '' }}</td>
                            <td>{{ $inv->order_code }}</td>
                            <td><div>{{ $inv->buyer_name }}</div><div class="text-muted" style="font-size:.75rem;">{{ $inv->buyer_email }}</div></td>
                            <td class="text-end fw-bold">â‚¹{{ number_format($inv->grand_total_paise / 100, 2) }}</td>
                            <td><span class="badge {{ $inv->status === 'paid' ? 'bg-success' : ($inv->status === 'refunded' ? 'bg-danger' : 'bg-secondary') }}">{{ strtoupper($inv->status) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.invoices.show', $inv->public_id) }}" class="btn btn-sm btn-outline-dark">View</a>
                                <a href="{{ route('admin.invoices.download', $inv->public_id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No invoices issued yet. Invoices are generated automatically when orders are paid.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $invoices->links() }}</div>
    </form>
</div>
</body>
</html>
