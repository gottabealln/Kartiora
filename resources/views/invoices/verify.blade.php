<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Invoice {{ $invoiceNumber }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="card border-0 shadow-sm p-4" style="max-width:440px;width:100%;border-radius:16px;">
    <div class="text-center mb-3">
        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 mb-2"><i class="bi bi-patch-check-fill me-1"></i>Authentic Invoice</span>
        <h1 class="h5 fw-bold mb-0">{{ $invoiceNumber }}</h1>
        <div class="small text-muted">{{ $documentType }}</div>
    </div>
    <table class="table table-sm small mb-0">
        <tr><td class="text-muted">Issued By</td><td class="text-end fw-semibold">{{ $sellerName }}</td></tr>
        <tr><td class="text-muted">Issue Date</td><td class="text-end fw-semibold">{{ $issuedAt }}</td></tr>
        <tr><td class="text-muted">Grand Total</td><td class="text-end fw-bold">{{ $grandTotal }}</td></tr>
        <tr><td class="text-muted">Status</td><td class="text-end"><span class="badge bg-dark">{{ $status }}</span></td></tr>
        <tr><td class="text-muted">Checksum</td><td class="text-end"><code>{{ $checksumShort }}â€¦</code></td></tr>
    </table>
</div>
</body>
</html>
