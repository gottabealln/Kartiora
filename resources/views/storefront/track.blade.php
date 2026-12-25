@php
    $trVendor  = isset($vendor) && $vendor
        ? (is_array($vendor) ? $vendor : $vendor->toArray())
        : (!empty($storeSlug) ? optional(\App\Models\Vendor::where('subdomain', $storeSlug)->first())->toArray() : null);
    $trPrimary = !empty($trVendor['theme_primary']) ? $trVendor['theme_primary'] : '#003B95';
    $trAccent  = !empty($trVendor['theme_accent']) ? $trVendor['theme_accent'] : '#FF7A00';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Track Your Order â€” Kartiora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --tr-primary: {{ $trPrimary }};
            --tr-accent: {{ $trAccent }};
            --bs-primary: {{ $trPrimary }};
            --bs-link-color: {{ $trPrimary }};
        }
        body { background: #F4F7FC; color: #07193A; font-family: 'Inter', sans-serif; overflow-x: clip; }
        .text-primary { color: var(--tr-primary) !important; }
        .btn-outline-primary { color: var(--tr-primary) !important; border-color: var(--tr-primary) !important; }
        .btn-outline-primary:hover { background-color: var(--tr-primary) !important; color: #fff !important; }
        h1, h2, h3, h4, h5 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .tr-nav { background: rgba(255,255,255,0.92); backdrop-filter: blur(12px); border-bottom: 1px solid #E2E8F0; }
        .tr-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 22px; box-shadow: 0 10px 30px rgba(7,25,58,0.05); }
        .tr-timeline { position: relative; padding-left: 2rem; }
        .tr-timeline::before {
            content: ''; position: absolute; left: 11px; top: 8px; bottom: 8px; width: 2px; background: #E2E8F0;
        }
        .tr-step { position: relative; padding-bottom: 1.4rem; }
        .tr-step:last-child { padding-bottom: 0; }
        .tr-dot {
            position: absolute; left: -2rem; top: 2px; width: 24px; height: 24px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-size: 0.72rem;
            background: #E2E8F0; color: #64748B; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px #E2E8F0;
        }
        .tr-step.is-done .tr-dot { background: #047857; color: #fff; box-shadow: 0 0 0 2px #A7F3D0; }
        .tr-step.is-current .tr-dot { background: var(--tr-accent); color: #fff; box-shadow: 0 0 0 4px color-mix(in srgb, var(--tr-accent) 22%, transparent); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>

    <nav class="tr-nav sticky-top py-3">
        <div class="container d-flex align-items-center justify-content-between gap-2" style="max-width: 960px;">
            <a href="{{ $backUrl }}" class="text-decoration-none d-inline-flex align-items-center gap-2 fw-bold" style="color:var(--tr-primary);">
                <i class="bi bi-arrow-left"></i> {{ $backLabel }}
            </a>
            <a href="/buyer-profile{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                <i class="bi bi-person-circle me-1"></i>Buyer Profile
            </a>
        </div>
    </nav>

    <main class="container py-4 py-md-5" style="max-width: 960px;">
        <!-- Search Order ID Box -->
        <div class="tr-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h1 class="h4 fw-bold mb-1"><i class="bi bi-truck text-primary me-2"></i>Track Your Order</h1>
                    <p class="text-muted small mb-0">Enter your Order ID to view live courier shipment updates.</p>
                </div>
                <span class="badge rounded-pill px-3 py-2" style="background:color-mix(in srgb, var(--tr-accent) 15%, #fff);color:var(--tr-primary);">
                    <i class="bi bi-broadcast me-1"></i>Demo Courier API Connected
                </span>
            </div>

            <form method="GET" action="/track" class="d-flex flex-column flex-sm-row gap-2">
                @if($storeSlug !== '')
                    <input type="hidden" name="store" value="{{ $storeSlug }}">
                @endif
                <input type="text" name="order" class="form-control form-control-lg rounded-pill px-4 font-monospace"
                       required placeholder="Enter Order ID (e.g. SB-2026-1001)" value="{{ $orderCode }}">
                <button type="submit" class="btn rounded-pill px-4 fw-bold text-white flex-shrink-0" style="background:var(--tr-primary);">
                    Track Package
                </button>
            </form>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 small text-muted">
                <span>Have a guest Order ID? Enter it above to look up a specific package.</span>
                @if(empty($activeBuyer))
                    <a href="/buyer-profile{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}" class="fw-semibold text-primary text-decoration-none">Sign in to see all your orders automatically â†’</a>
                @endif
            </div>
        </div>

        @if(!$order && !empty($buyerOrders))
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0"><i class="bi bi-box-seam text-primary me-2"></i>Your Ordered Products &amp; Live Tracking</h2>
                <span class="small text-muted fw-semibold">{{ count($buyerOrders) }} order(s)</span>
            </div>

            <div class="d-flex flex-column gap-3 mb-4">
                @foreach($buyerOrders as $bo)
                    @php $sm = $bo['status_meta']; @endphp
                    @foreach($bo['items'] as $item)
                        <div class="tr-card p-3 p-md-4">
                            <div class="d-flex flex-wrap align-items-start gap-3 pb-3 mb-3 border-bottom">
                                <img src="{{ !empty($item['image_path']) ? assetUrl($item['image_path']) : 'https://placehold.co/120x120/EEF4FF/003B95?text=Item' }}"
                                     alt="{{ $item['product_name'] }}"
                                     style="width:68px;height:68px;border-radius:14px;object-fit:cover;border:1px solid #E2E8F0;flex-shrink:0;">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-bold text-dark">{{ $item['product_name'] }}</div>
                                            <div class="small text-muted">
                                                Qty: {{ (int) ($item['quantity'] ?? $item['qty'] ?? 1) }} Â· {{ formatINR((float) ($item['line_total'] ?? $item['unit_price'] ?? 0)) }}
                                                Â· Order <span class="font-monospace fw-semibold text-primary">{{ $bo['order_code'] }}</span>
                                            </div>
                                        </div>
                                        <span class="badge rounded-pill px-3 py-2" style="background:{{ $sm['bg'] }};color:{{ $sm['color'] }};">
                                            <i class="bi {{ $sm['icon'] }} me-1"></i>{{ $sm['label'] }}
                                        </span>
                                    </div>
                                    @if(!empty($bo['courier_name']) || !empty($bo['tracking_number']))
                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-truck me-1"></i>{{ $bo['courier_name'] ?: 'Courier' }}
                                            @if(!empty($bo['tracking_number'])) Â· AWB: <span class="font-monospace">{{ $bo['tracking_number'] }}</span>@endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Compact Product Tracking Steps -->
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach($bo['timeline'] as $st)
                                    <span class="badge rounded-pill px-2 py-1 {{ !empty($st['done']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }}" style="font-size:0.72rem;">
                                        <i class="bi {{ !empty($st['done']) ? 'bi-check-circle-fill' : 'bi-circle' }} me-1"></i>{{ $st['title'] ?? $st['label'] ?? '' }}
                                    </span>
                                @endforeach
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="/store/{{ urlencode($bo['store_slug']) }}/track?order={{ urlencode($bo['order_code']) }}"
                                   class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                    Full Courier Timeline
                                </a>
                                @if((!isset($bo['returns_enabled']) || !empty($bo['returns_enabled'])) && strtolower((string) ($bo['status'] ?? '')) === 'delivered')
                                    <a href="/store/{{ urlencode($bo['store_slug']) }}/return/{{ urlencode($bo['order_code']) }}"
                                       class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-arrow-return-left me-1"></i>Return / Replace Item
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        @endif

        @if($notFound)
            <div class="alert alert-warning rounded-4 border-0 shadow-sm">
                <i class="bi bi-search me-2"></i>We couldn't find an order with ID <strong>{{ $orderCode }}</strong>. Please double-check your Order ID.
            </div>
        @elseif($order)
            @php $stMeta = \App\Services\OrderService::getOrderStatusMeta($order['status']); @endphp
            <div class="row g-4">
                <!-- Left: Courier Timeline -->
                <div class="col-12 col-lg-7">
                    <div class="tr-card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                            <div>
                                <div class="small text-muted">Order ID</div>
                                <div class="h5 fw-bold font-monospace mb-0 text-primary">{{ $order['order_code'] }}</div>
                                @if(!empty($order['store_slug']) && strtolower((string) ($order['status'] ?? '')) === 'delivered')
                                    <a href="/store/{{ urlencode($order['store_slug']) }}/return/{{ urlencode($order['order_code']) }}"
                                       class="btn btn-sm btn-outline-danger rounded-pill mt-2 fw-semibold">
                                        <i class="bi bi-arrow-return-left me-1"></i>Return / Replace Item (7-Day Window)
                                    </a>
                                @endif
                            </div>
                            <span class="badge rounded-pill px-3 py-2" style="background:{{ $stMeta['bg'] }};color:{{ $stMeta['color'] }};">
                                <i class="bi {{ $stMeta['icon'] }} me-1"></i>{{ $stMeta['label'] }}
                            </span>
                        </div>

                        @if(!empty($order['tracking_number']) || !empty($order['courier_name']))
                            <div class="rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2"
                                 style="background:#F4F7FC;border:1px solid #DCE5F4;">
                                <div>
                                    <div class="small text-muted">Courier Partner</div>
                                    <div class="fw-bold small">{{ $order['courier_name'] ?: 'Kartiora Logistics (Demo API)' }}</div>
                                </div>
                                <div class="text-sm-end">
                                    <div class="small text-muted">Tracking / AWB Number</div>
                                    <div class="fw-bold font-monospace text-primary">{{ $order['tracking_number'] ?: 'Pending Dispatch' }}</div>
                                </div>
                            </div>
                        @endif

                        @if($order['status'] === 'cancelled')
                            <div class="alert alert-danger rounded-4 mb-0">
                                <i class="bi bi-x-circle-fill me-2"></i>This order was cancelled. {{ $order['tracking_note'] }}
                            </div>
                        @else
                            <div class="tr-timeline">
                                @foreach($timeline as $ev)
                                    <div class="tr-step {{ $ev['done'] ? 'is-done' : '' }} {{ $ev['current'] ? 'is-current' : '' }}">
                                        <span class="tr-dot">
                                            <i class="bi {{ $ev['done'] ? 'bi-check-lg' : 'bi-circle' }}"></i>
                                        </span>
                                        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-1">
                                            <div class="fw-bold small {{ $ev['done'] ? 'text-dark' : 'text-muted' }}">{{ $ev['title'] }}</div>
                                            <div class="text-muted" style="font-size:0.74rem;">{{ $ev['time'] }}</div>
                                        </div>
                                        <div class="small text-muted mt-1">{{ $ev['desc'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Right: Order Summary & Shipping Address -->
                <div class="col-12 col-lg-5">
                    <div class="tr-card p-4 mb-3">
                        <h2 class="h6 fw-bold mb-3">Order Items</h2>
                        @foreach($items as $it)
                            <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom small">
                                <div>
                                    <div class="fw-semibold">{{ $it['product_name'] }}</div>
                                    @if(!empty($it['selected_options']))
                                        <div class="text-primary" style="font-size:0.74rem;">{{ $it['selected_options'] }}</div>
                                    @endif
                                    <div class="text-muted">Qty: {{ (int)$it['quantity'] }}</div>
                                </div>
                                <div class="fw-bold">{{ formatINR((float)$it['unit_price'] * (int)$it['quantity']) }}</div>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between align-items-center pt-3">
                            <span class="fw-semibold text-muted small">Total ({{ strtoupper($order['payment_method']) }})</span>
                            <span class="h5 fw-bold text-primary mb-0">{{ formatINR((float)$order['total_amount']) }}</span>
                        </div>
                    </div>

                    <div class="tr-card p-4">
                        <h2 class="h6 fw-bold mb-2">Delivery Details</h2>
                        <div class="small fw-bold">{{ $order['buyer_name'] }}</div>
                        <div class="small text-muted mb-1">{{ $order['buyer_phone'] }}</div>
                        <div class="small text-muted mb-3">
                            {{ $order['shipping_address'] }}{{ $order['city'] ? ', ' . $order['city'] : '' }}{{ $order['state'] ? ', ' . $order['state'] : '' }}{{ $order['pincode'] ? ' - ' . $order['pincode'] : '' }}
                        </div>
                        <div class="small text-muted pt-2 border-top">
                            Sold by: <a href="/store/{{ urlencode($order['store_slug']) }}" class="fw-bold text-decoration-none">{{ $order['store_name'] }}</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>
</body>
</html>
