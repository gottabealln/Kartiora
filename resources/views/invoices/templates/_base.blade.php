@php
    $seller = $snap['seller'] ?? [];
    $buyer  = $snap['buyer'] ?? [];
    $order  = $snap['order'] ?? [];
    $items  = $snap['items'] ?? [];
    $totals = $snap['totals'] ?? [];
    $accent = $seller['accent_color'] ?? '#003B95';
    $dateFmt = $seller['date_format'] ?? 'd M Y';
    $isGst = !empty($seller['gst_registered']);
    $hasIgst = ((int) ($totals['igst_paise'] ?? 0)) > 0;
    $status = strtoupper((string) ($invoice->status ?? 'PAID'));
    $statusBg = match ($status) {
        'PAID' => '#DCFCE7',
        'REFUNDED', 'CANCELLED' => '#FEE2E2',
        default => '#FEF3C7',
    };
    $statusFg = match ($status) {
        'PAID' => '#166534',
        'REFUNDED', 'CANCELLED' => '#991B1B',
        default => '#92400E',
    };
    $fmt = fn (int $p) => ($p < 0 ? '-' : '') . '&#8377;' . number_format(abs($p) / 100, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 28px 28px 42px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1E293B; line-height: 1.45; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .top-bar { height: 6px; background: {{ $accent }}; margin-bottom: 14px; }
        .header-tbl td { vertical-align: top; }
        .logo-img { max-height: 52px; max-width: 170px; object-fit: contain; margin-bottom: 6px; }
        .wordmark { font-size: 18px; font-weight: 700; color: {{ $accent }}; letter-spacing: -0.02em; margin-bottom: 4px; }
        .doc-title { font-size: 20px; font-weight: 700; color: {{ $style === 'minimal' ? '#0F172A' : $accent }}; text-align: right; letter-spacing: 0.04em; }
        .status-pill { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: 9px; font-weight: 700; background: {{ $statusBg }}; color: {{ $statusFg }}; margin-top: 4px; }
        .meta-box { background: {{ $style === 'minimal' ? '#FFFFFF' : '#F8FAFC' }}; border: 1px solid #E2E8F0; border-radius: 6px; padding: 10px 12px; margin: 12px 0; }
        .meta-lbl { font-size: 8px; text-transform: uppercase; color: #64748B; font-weight: 700; letter-spacing: 0.04em; }
        .meta-val { font-size: 10px; font-weight: 700; color: #0F172A; }
        .items-tbl { margin-top: 10px; }
        .items-tbl thead { display: table-header-group; }
        .items-tbl th {
            background: {{ $style === 'classic' ? '#0F172A' : ($style === 'minimal' ? '#F1F5F9' : $accent) }};
            color: {{ $style === 'minimal' ? '#0F172A' : '#FFFFFF' }};
            font-size: 8.5px; text-transform: uppercase; padding: 7px 6px; text-align: left; border: 1px solid #E2E8F0;
        }
        .items-tbl td { padding: 7px 6px; border: 1px solid #E2E8F0; vertical-align: top; word-wrap: break-word; }
        .items-tbl tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .totals-wrap { margin-top: 12px; page-break-inside: avoid; }
        .totals-tbl td { padding: 4px 6px; font-size: 9.5px; }
        .grand-row td { font-size: 12px; font-weight: 700; border-top: 2px solid {{ $accent }}; border-bottom: 2px solid {{ $accent }}; padding: 7px 6px; color: {{ $accent }}; }
        .words-box { background: #F8FAFC; border: 1px solid #E2E8F0; padding: 7px 10px; border-radius: 5px; font-size: 9px; margin-top: 8px; }
        .footer-box { margin-top: 16px; border-top: 1px solid #CBD5E1; padding-top: 10px; font-size: 8.5px; color: #475569; page-break-inside: avoid; }
        .sig-img { max-height: 44px; max-width: 140px; }
        .page-footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #94A3B8; text-align: center; }
    </style>
</head>
<body>
    @if($style === 'modern')
        <div class="top-bar"></div>
    @endif

    <table class="header-tbl">
        <tr>
            <td style="width:58%;">
                @if(!empty($seller['logo_data_uri']))
                    <img src="{{ $seller['logo_data_uri'] }}" alt="Logo" class="logo-img"><br>
                @else
                    <div class="wordmark">{{ $seller['business_name'] ?? 'Store' }}</div>
                @endif
                <div style="font-weight:700;font-size:11px;">{{ $seller['business_name'] ?? '' }}</div>
                @if(!empty($seller['address']))<div>{{ $seller['address'] }}</div>@endif
                <div>
                    @if(!empty($seller['phone']))Phone: {{ $seller['phone'] }} &nbsp;@endif
                    @if(!empty($seller['email']))Email: {{ $seller['email'] }}@endif
                </div>
                @if(!empty($seller['website']))<div>Web: {{ $seller['website'] }}</div>@endif
                @if(!empty($seller['gstin']))<div><strong>GSTIN:</strong> {{ $seller['gstin'] }}</div>@endif
                @if(!empty($seller['pan']))<div><strong>PAN:</strong> {{ $seller['pan'] }}</div>@endif
            </td>
            <td style="width:42%;text-align:right;">
                <div class="doc-title">{{ $snap['document_title'] ?? ($isGst ? 'TAX INVOICE' : 'INVOICE') }}</div>
                <div class="status-pill">{{ $status }}</div>
                <table style="margin-top:8px;width:100%;font-size:9px;">
                    <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Invoice No:</td><td style="font-weight:700;text-align:right;">{{ $invoice->invoice_number }}</td></tr>
                    <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Invoice Date:</td><td style="font-weight:700;text-align:right;">{{ $invoice->issued_at ? $invoice->issued_at->format($dateFmt) : '' }}</td></tr>
                    <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Order No:</td><td style="font-weight:700;text-align:right;">{{ $order['order_code'] ?? $invoice->order_code }}</td></tr>
                    <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Payment:</td><td style="font-weight:700;text-align:right;">{{ $order['payment_method'] ?? 'Online' }}</td></tr>
                    @if(!empty($order['payment_reference']))
                        <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Ref / UTR:</td><td style="font-weight:700;text-align:right;">{{ $order['payment_reference'] }}</td></tr>
                    @endif
                    @if(!empty($snap['original_invoice_number']))
                        <tr><td style="color:#64748B;text-align:right;padding:2px 6px;">Orig. Invoice:</td><td style="font-weight:700;text-align:right;">{{ $snap['original_invoice_number'] }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <div class="meta-box">
        <table>
            <tr>
                <td style="width:50%;vertical-align:top;padding-right:10px;">
                    <div class="meta-lbl">Billed To</div>
                    <div class="meta-val">{{ $buyer['name'] ?? 'Customer' }}</div>
                    @if(!empty($buyer['billing_address']))<div>{{ $buyer['billing_address'] }}</div>@endif
                    @if(!empty($buyer['phone']))<div>Phone: {{ $buyer['phone'] }}</div>@endif
                    @if(!empty($buyer['email']))<div>Email: {{ $buyer['email'] }}</div>@endif
                    @if(!empty($buyer['gstin']))<div><strong>Buyer GSTIN:</strong> {{ $buyer['gstin'] }}</div>@endif
                </td>
                <td style="width:50%;vertical-align:top;padding-left:10px;border-left:1px solid #E2E8F0;">
                    <div class="meta-lbl">Shipped To &amp; Place of Supply</div>
                    <div class="meta-val">{{ $buyer['name'] ?? 'Customer' }}</div>
                    @if(!empty($buyer['shipping_address']))<div>{{ $buyer['shipping_address'] }}</div>@endif
                    <div><strong>Place of Supply:</strong> {{ $buyer['place_of_supply'] ?? ($seller['state_name'] ?? 'India') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-tbl">
        <thead>
            <tr>
                <th style="width:5%;">#</th>
                <th style="width:36%;">Item Description</th>
                @if($isGst)<th style="width:9%;">HSN</th>@endif
                <th class="num" style="width:7%;">Qty</th>
                <th class="num" style="width:13%;">Unit Price</th>
                <th class="num" style="width:13%;">Taxable</th>
                @if($isGst)
                    <th class="num" style="width:10%;">{{ $hasIgst ? 'IGST' : 'CGST+SGST' }}</th>
                @endif
                <th class="num" style="width:14%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $it)
                <tr>
                    <td>{{ $it['serial_no'] ?? $loop->iteration }}</td>
                    <td>
                        <strong>{{ $it['name'] ?? 'Item' }}</strong>
                        @if(!empty($it['variant_sku']))<br><span style="color:#64748B;font-size:8.5px;">{{ $it['variant_sku'] }}</span>@endif
                    </td>
                    @if($isGst)<td>{{ $it['hsn_code'] ?? '-' }}</td>@endif
                    <td class="num">{{ $it['quantity'] ?? 1 }}</td>
                    <td class="num">{!! $fmt((int) ($it['unit_price_paise'] ?? 0)) !!}</td>
                    <td class="num">{!! $fmt((int) ($it['taxable_value_paise'] ?? 0)) !!}</td>
                    @if($isGst)
                        <td class="num">
                            @if($hasIgst)
                                {!! $fmt((int) ($it['igst_paise'] ?? 0)) !!}
                            @else
                                {!! $fmt((int) (($it['cgst_paise'] ?? 0) + ($it['sgst_paise'] ?? 0))) !!}
                            @endif
                        </td>
                    @endif
                    <td class="num"><strong>{!! $fmt((int) ($it['line_total_paise'] ?? 0)) !!}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-wrap">
        <table>
            <tr>
                <td style="width:55%;vertical-align:top;padding-right:14px;">
                    <div class="words-box">
                        <strong>Amount in Words:</strong><br>
                        {{ $totals['amount_in_words'] ?? '' }}
                    </div>
                    @if(!empty($seller['show_bank']) && (!empty($seller['bank_name']) || !empty($seller['upi_id'])))
                        <div class="words-box" style="margin-top:6px;">
                            <strong>Payment / Bank Details:</strong><br>
                            @if(!empty($seller['bank_name']))Bank: {{ $seller['bank_name'] }} | A/C: {{ $seller['bank_account_no'] }} | IFSC: {{ $seller['bank_ifsc'] }}<br>@endif
                            @if(!empty($seller['upi_id']))UPI ID: {{ $seller['upi_id'] }}@endif
                        </div>
                    @endif
                </td>
                <td style="width:45%;vertical-align:top;">
                    <table class="totals-tbl">
                        <tr><td>Subtotal</td><td class="num">{!! $fmt((int) ($totals['subtotal_paise'] ?? 0)) !!}</td></tr>
                        @if(((int) ($totals['discount_paise'] ?? 0)) > 0)
                            <tr><td>Discount</td><td class="num">-{!! $fmt((int) $totals['discount_paise']) !!}</td></tr>
                        @endif
                        @if(((int) ($totals['shipping_paise'] ?? 0)) > 0)
                            <tr><td>Shipping</td><td class="num">{!! $fmt((int) $totals['shipping_paise']) !!}</td></tr>
                        @endif
                        @if($isGst && ((int) ($totals['cgst_paise'] ?? 0)) > 0)
                            <tr><td>CGST</td><td class="num">{!! $fmt((int) $totals['cgst_paise']) !!}</td></tr>
                            <tr><td>SGST</td><td class="num">{!! $fmt((int) $totals['sgst_paise']) !!}</td></tr>
                        @elseif($isGst && ((int) ($totals['igst_paise'] ?? 0)) > 0)
                            <tr><td>IGST</td><td class="num">{!! $fmt((int) $totals['igst_paise']) !!}</td></tr>
                        @endif
                        @if(((int) ($totals['round_off_paise'] ?? 0)) !== 0)
                            <tr><td>Round Off</td><td class="num">{!! $fmt((int) $totals['round_off_paise']) !!}</td></tr>
                        @endif
                        <tr class="grand-row"><td>Grand Total</td><td class="num">{!! $fmt((int) ($totals['grand_total_paise'] ?? 0)) !!}</td></tr>
                        <tr><td>Amount Paid</td><td class="num">{!! $fmt((int) ($totals['amount_paid_paise'] ?? 0)) !!}</td></tr>
                        <tr><td><strong>Balance Due</strong></td><td class="num"><strong>{!! $fmt((int) ($totals['balance_due_paise'] ?? 0)) !!}</strong></td></tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-box">
        <table>
            <tr>
                <td style="width:65%;vertical-align:top;padding-right:10px;">
                    @if(!empty($seller['terms']))<div><strong>Terms &amp; Conditions:</strong> {{ $seller['terms'] }}</div>@endif
                    @if(!empty($seller['footer_note']))<div style="margin-top:4px;">{{ $seller['footer_note'] }}</div>@endif
                    <div style="margin-top:4px;color:#64748B;">Verify this invoice online: {{ $verifyUrl }}</div>
                </td>
                <td style="width:35%;text-align:right;vertical-align:bottom;">
                    @if(!empty($seller['signature_uri']))
                        <img src="{{ $seller['signature_uri'] }}" alt="Signature" class="sig-img"><br>
                    @endif
                    <div style="font-weight:700;color:#0F172A;">For {{ $seller['business_name'] ?? 'Seller' }}</div>
                    <div style="color:#64748B;">Authorized Signatory</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="page-footer">This is a computer-generated invoice and does not require a physical signature.</div>
</body>
</html>
