<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_no }} — Kartiora Tax Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container" style="max-width:800px;">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:28px;" class="mb-2">
            <div class="small text-muted">GSTIN: {{ $settings['company_gstin'] }} · State: {{ $settings['company_state_code'] }}</div>
        </div>
        <div class="text-end">
            <h1 class="h5 fw-bold mb-0">{{ strtoupper(str_replace('_', ' ', $invoice->doc_type)) }}</h1>
            <div class="font-monospace fw-bold">{{ $invoice->invoice_no }}</div>
            <div class="small text-muted">Issued: {{ $invoice->issue_date->format('M j, Y') }} · Due: {{ $invoice->due_date->format('M j, Y') }}</div>
        </div>
    </div>
    <div class="mb-4 small">
        <div class="text-muted">Billed To:</div>
        <div class="fw-bold">{{ $invoice->vendor?->name }}</div>
        <div>Place of Supply: {{ $invoice->place_of_supply_state }} · GSTIN: {{ $invoice->client_gstin ?: 'Unregistered' }}</div>
    </div>
    <table class="table table-bordered small mb-4">
        <thead class="table-light"><tr><th>Description</th><th>HSN/SAC</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Line Total</th></tr></thead>
        <tbody>
            @foreach($invoice->items as $it)
                <tr>
                    <td>{{ $it->description }}</td>
                    <td>{{ $it->hsn_sac }}</td>
                    <td class="text-end">{{ $it->quantity }}</td>
                    <td class="text-end">₹{{ number_format($it->unit_price_paise/100, 2) }}</td>
                    <td class="text-end">₹{{ number_format($it->line_total_paise/100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="row justify-content-end small">
        <div class="col-md-5">
            <div class="d-flex justify-content-between"><span>Subtotal:</span><strong>₹{{ number_format($invoice->subtotal_paise/100, 2) }}</strong></div>
            @if($invoice->cgst_paise > 0)<div class="d-flex justify-content-between"><span>CGST:</span><span>₹{{ number_format($invoice->cgst_paise/100, 2) }}</span></div>@endif
            @if($invoice->sgst_paise > 0)<div class="d-flex justify-content-between"><span>SGST:</span><span>₹{{ number_format($invoice->sgst_paise/100, 2) }}</span></div>@endif
            @if($invoice->igst_paise > 0)<div class="d-flex justify-content-between"><span>IGST:</span><span>₹{{ number_format($invoice->igst_paise/100, 2) }}</span></div>@endif
            <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-6"><strong>Total:</strong><strong>₹{{ number_format($invoice->total_paise/100, 2) }}</strong></div>
            <div class="d-flex justify-content-between text-success"><span>Paid:</span><span>₹{{ number_format($invoice->paid_paise/100, 2) }}</span></div>
        </div>
    </div>
    <div class="mt-4 d-print-none"><button onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-4">Print / Save PDF</button></div>
</div>
</body>
</html>
