<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shipping Label — {{ $order->order_code }}</title>
    <style>
        @page { margin: 8px; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #0F172A;
            margin: 0;
            padding: 0;
        }
        .label-frame {
            border: 2px dashed #0F172A;
            border-radius: 6px;
            padding: 8px;
        }
        .hdr-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0F172A;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .hdr-table td { vertical-align: middle; padding-bottom: 6px; }
        .store-logo {
            max-height: 34px;
            max-width: 90px;
            object-fit: contain;
        }
        .store-name {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0F172A;
        }
        .pay-badge {
            display: inline-block;
            border: 2px solid #0F172A;
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            background: #0F172A;
            color: #FFFFFF;
        }
        .pay-badge.cod {
            background: #FFFFFF;
            color: #0F172A;
        }
        .section-box {
            border: 1.5px solid #0F172A;
            border-radius: 4px;
            padding: 7px 8px;
            margin-bottom: 7px;
        }
        .section-lbl {
            font-size: 8px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #475569;
            margin-bottom: 3px;
        }
        .buyer-name {
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 3px;
        }
        .buyer-addr {
            font-size: 10.5px;
            line-height: 1.38;
            margin-bottom: 4px;
        }
        .pincode-box {
            display: inline-block;
            border: 1.5px solid #0F172A;
            padding: 2px 7px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            margin-top: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
            border: 1.5px solid #0F172A;
        }
        .meta-table td {
            border: 1px solid #94A3B8;
            padding: 4px 6px;
            font-size: 9px;
            vertical-align: top;
        }
        .order-code-bar {
            text-align: center;
            border: 1.5px solid #0F172A;
            border-radius: 4px;
            padding: 6px;
            margin-bottom: 7px;
            background: #F8FAFC;
        }
        .order-code-big {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.1em;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }
        .items-table th {
            background: #0F172A;
            color: #FFFFFF;
            font-size: 8.5px;
            text-align: left;
            padding: 4px 6px;
            text-transform: uppercase;
        }
        .items-table td {
            border-bottom: 1px solid #CBD5E1;
            padding: 4px 6px;
            font-size: 9.2px;
        }
        .from-box {
            border-top: 1.5px dashed #64748B;
            padding-top: 6px;
            font-size: 8.5px;
            color: #334155;
            line-height: 1.35;
        }
        .cut-hint {
            text-align: center;
            font-size: 7.5px;
            color: #64748B;
            margin-top: 5px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    @php
        $isCod = strtolower((string) ($order->payment_method ?? '')) === 'cod';
        $totalQty = 0;
        foreach ($items as $it) {
            $totalQty += max(1, (int) ($it->quantity ?? 1));
        }
    @endphp
    <div class="label-frame">
        <table class="hdr-table">
            <tr>
                <td style="width:62%;">
                    @if(!empty($logoDataUri))
                        <img src="{{ $logoDataUri }}" alt="{{ $sellerName }}" class="store-logo"><br>
                    @endif
                    <div class="store-name">{{ $sellerName }}</div>
                </td>
                <td style="width:38%;text-align:right;">
                    <div class="pay-badge {{ $isCod ? 'cod' : '' }}">
                        @if($isCod)
                            COD<br>₹{{ number_format((float) $order->total_amount, 0) }}
                        @else
                            PREPAID
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- DELIVER TO -->
        <div class="section-box">
            <div class="section-lbl">Deliver To (Ship To)</div>
            <div class="buyer-name">{{ $order->buyer_name }}</div>
            <div class="buyer-addr">
                {{ $order->shipping_address }}<br>
                {{ trim(implode(', ', array_filter([$order->city ?? '', $order->state ?? '']))) }}
            </div>
            @if(!empty($order->pincode))
                <div class="pincode-box">PIN: {{ $order->pincode }}</div>
            @endif
            @if(!empty($order->buyer_phone))
                <div style="margin-top:4px;font-weight:700;font-size:10px;">Phone: {{ $order->buyer_phone }}</div>
            @endif
        </div>

        <!-- ORDER CODE / AWB -->
        <div class="order-code-bar">
            <div style="font-size:7.5px;text-transform:uppercase;letter-spacing:0.08em;color:#475569;margin-bottom:2px;">
                {{ !empty($order->tracking_number) ? ('AWB / Tracking: ' . $order->tracking_number . ' · ') : '' }}Order Reference
            </div>
            <div class="order-code-big">{{ $order->order_code }}</div>
        </div>

        <!-- META -->
        <table class="meta-table">
            <tr>
                <td style="width:34%;">
                    <strong>Date:</strong><br>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y') : date('d M Y') }}
                </td>
                <td style="width:36%;">
                    <strong>Invoice No:</strong><br>{{ $invoiceNumber ?: '—' }}
                </td>
                <td style="width:30%;">
                    <strong>Total Qty:</strong><br>{{ max(1, $totalQty) }} item(s)
                </td>
            </tr>
        </table>

        <!-- ITEMS -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:76%;">Package Contents</th>
                    <th style="width:24%;text-align:right;">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $it)
                    <tr>
                        <td>
                            {{ $it->product_name }}
                            @if(!empty($it->selected_options))
                                <br><span style="font-size:8px;color:#475569;">{{ $it->selected_options }}</span>
                            @endif
                        </td>
                        <td style="text-align:right;font-weight:700;">{{ (int) ($it->quantity ?? 1) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td>Order {{ $order->order_code }}</td>
                        <td style="text-align:right;font-weight:700;">1</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- RETURN / FROM ADDRESS -->
        <div class="from-box">
            <strong>RETURN / SHIPPED FROM:</strong> {{ $sellerName }}
            @if(!empty($sellerAddress)) · {{ $sellerAddress }} @endif
            @if(!empty($sellerPhone)) · Ph: {{ $sellerPhone }} @endif
            @if(!empty($sellerGstin)) · GSTIN: {{ $sellerGstin }} @endif
        </div>

        <div class="cut-hint">Stick on top of package · Handle with care</div>
    </div>
</body>
</html>
