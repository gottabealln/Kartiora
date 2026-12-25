<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $invoice->invoice_number }} â€” {{ $vendor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:1180px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a href="{{ route('admin.invoices.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>All Invoices</a>
            <h1 class="h4 fw-bold mb-0 mt-1">{{ $invoice->invoice_number }} <span class="badge bg-dark fs-6 ms-1">{{ strtoupper($invoice->status) }}</span></h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.invoices.download', $invoice->public_id) }}" class="btn btn-sm btn-primary"><i class="bi bi-download me-1"></i>Download PDF</a>
            <form method="POST" action="{{ route('admin.invoices.resend', $invoice->public_id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-dark"><i class="bi bi-envelope me-1"></i>Resend to Buyer</button></form>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(@json($signedShareUrl));alert('7-day signed download link copied!');"><i class="bi bi-link-45deg me-1"></i>Copy Share Link</button>
        </div>
    </div>

    @if(session('status'))<div class="alert alert-success py-2 small">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2 small">{{ session('error') }}</div>@endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm overflow-hidden">
                <iframe src="{{ route('admin.invoices.download', ['publicId' => $invoice->public_id, 'inline' => 1]) }}" style="width:100%;height:780px;border:0;" title="Invoice PDF Preview"></iframe>
            </div>
        </div>
        <div class="col-lg-4">
            @if($invoice->document_type === 'invoice')
                <div class="card border-0 shadow-sm p-3 mb-3">
                    <h6 class="fw-bold mb-2">Issue Credit Note (Refund / Adjustment)</h6>
                    <form method="POST" action="{{ route('admin.invoices.credit_note', $invoice->public_id) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small mb-1">Refund Amount (â‚¹) â€” leave blank for full</label>
                            <input type="number" step="0.01" name="refund_amount" class="form-control form-control-sm" placeholder="{{ number_format($invoice->grand_total_paise / 100, 2, '.', '') }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Reason</label>
                            <input type="text" name="reason" class="form-control form-control-sm" required value="Order Refund">
                        </div>
                        <button class="btn btn-sm btn-outline-danger w-100">Issue Credit Note</button>
                    </form>
                </div>
            @endif

            <div class="card border-0 shadow-sm p-3 mb-3">
                <h6 class="fw-bold mb-2">Immutability &amp; Checksum</h6>
                <div class="small text-muted">SHA-256 PDF Checksum:</div>
                <code class="small d-block text-break">{{ $invoice->pdf_checksum }}</code>
                <div class="small text-muted mt-2">Public Verify URL:</div>
                <a href="{{ url('/invoice/verify/' . $invoice->public_id) }}" target="_blank" class="small text-break">{{ url('/invoice/verify/' . $invoice->public_id) }}</a>
            </div>

            <div class="card border-0 shadow-sm p-3">
                <h6 class="fw-bold mb-2">Event History</h6>
                <ul class="list-unstyled small mb-0">
                    @foreach($invoice->events as $ev)
                        <li class="border-bottom py-2">
                            <strong>{{ ucfirst(str_replace('_', ' ', $ev->event_type)) }}</strong>
                            <span class="text-muted float-end">{{ $ev->created_at ? $ev->created_at->format('d M, H:i') : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
</body>
</html>
