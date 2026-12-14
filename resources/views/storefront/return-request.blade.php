@extends('layouts.storefront')

@section('title', 'Return or Replace Item — ' . ($vendor['name'] ?? 'Store'))

@push('head')
<style>
    body { background: #F4F7FC !important; }
    .ret-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
    }
</style>
@endpush

@section('content')
<header class="bg-white border-bottom py-2 py-md-3 sticky-top" style="z-index:1020;">
    <div class="container d-flex align-items-center justify-content-between gap-2" style="max-width:780px;">
        <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="text-decoration-none d-inline-flex align-items-center gap-2 min-w-0">
            @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $vendor['name'] }}" style="width:30px;height:30px;border-radius:8px;object-fit:cover;border:1px solid #E2E8F0;">
            @endif
            <span class="fw-bold text-truncate" style="color:var(--gv-blue);">{{ $vendor['name'] }}</span>
        </a>
        <a href="/store/{{ urlencode($vendor['subdomain']) }}/track?code={{ urlencode($order['order_code']) }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>Back to Order
        </a>
    </div>
</header>

<main class="container py-4" style="max-width:780px;">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 border-0 shadow-sm mb-3 small fw-semibold">
            {{ $flash['msg'] ?? '' }}
        </div>
    @endif

    <div class="ret-card p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
            <div>
                <h1 class="h5 fw-bold mb-0">Return or Replace Item</h1>
                <div class="small text-muted">Order <span class="font-monospace fw-bold text-dark">{{ $order['order_code'] }}</span> · {{ $windowDays }}-day return window</div>
            </div>
            <span class="badge rounded-pill" style="background:var(--gv-lavender-soft);color:var(--gv-blue);">
                {{ formatINR((float) ($order['total_amount'] ?? 0)) }}
            </span>
        </div>

        <!-- Ordered Items -->
        <div class="mb-3">
            @foreach($items as $it)
                <div class="d-flex justify-content-between align-items-center py-1 small">
                    <span class="fw-semibold">{{ $it['product_name'] ?? 'Item' }} × {{ (int) ($it['quantity'] ?? $it['qty'] ?? 1) }}</span>
                    <span class="text-muted">{{ formatINR((float) ($it['line_total'] ?? $it['unit_price'] ?? 0)) }}</span>
                </div>
            @endforeach
        </div>

        @if(!empty($existing))
            <div class="p-3 rounded-4 border" style="background:#F8FAFC;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold small text-uppercase" style="color:var(--gv-blue);">
                        {{ $existing['request_type'] === 'replace' ? 'Replacement Request' : 'Return Request' }}
                    </span>
                    <span class="badge rounded-pill bg-primary">
                        {{ $statusLabels[$existing['status']] ?? ucfirst(str_replace('_', ' ', $existing['status'])) }}
                    </span>
                </div>
                <div class="small mb-1"><strong>Reason:</strong> {{ $existing['reason'] }}</div>
                @if(!empty($existing['details']))
                    <div class="small text-muted mb-2">{{ $existing['details'] }}</div>
                @endif
                @if(!empty($existing['seller_note']))
                    <div class="alert alert-info py-2 px-3 small rounded-3 mb-2">
                        <strong>Seller Update:</strong> {{ $existing['seller_note'] }}
                    </div>
                @endif
                <div class="row g-2 mt-2">
                    @if(!empty($existing['photo_path']))
                        <div class="col-6">
                            <div class="small fw-semibold mb-1">Uploaded Photo</div>
                            <img src="{{ assetUrl($existing['photo_path']) }}" alt="Return photo" class="img-fluid rounded-3 border" style="max-height:180px;object-fit:cover;">
                        </div>
                    @endif
                    @if(!empty($existing['video_path']))
                        <div class="col-6">
                            <div class="small fw-semibold mb-1">Uploaded Video</div>
                            <video src="{{ assetUrl($existing['video_path']) }}" controls class="w-100 rounded-3 border" style="max-height:180px;"></video>
                        </div>
                    @endif
                </div>
            </div>
        @elseif(!$returnsEnabled)
            <div class="alert alert-warning rounded-4 border-0 mb-0 small">
                <i class="bi bi-info-circle me-1"></i>Returns and replacements are currently turned off by {{ $vendor['name'] }}.
            </div>
        @elseif(empty($isDelivered))
            <div class="alert alert-info rounded-4 border-0 mb-0 small">
                <i class="bi bi-truck me-1"></i>Return or replacement becomes available once your order has been delivered.
            </div>
        @elseif(!$withinWindow)
            <div class="alert alert-danger rounded-4 border-0 mb-0 small">
                <i class="bi bi-clock-history me-1"></i>The {{ $windowDays }}-day return/replacement window for this order has expired ({{ $daysSince }} days since order).
            </div>
        @else
            <form method="POST" action="/store/{{ urlencode($vendor['subdomain']) }}/return/{{ urlencode($order['order_code']) }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">What would you like to do? *</label>
                    <div class="d-flex gap-3">
                        <label class="form-check">
                            <input class="form-check-input" type="radio" name="request_type" value="replace" checked>
                            <span class="form-check-label small fw-semibold">Replace Item</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="radio" name="request_type" value="return">
                            <span class="form-check-label small fw-semibold">Return for Refund</span>
                        </label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold" for="retReason">Reason *</label>
                    <select name="reason" id="retReason" class="form-select rounded-3" required>
                        <option value="">Select a reason…</option>
                        <option value="Damaged or defective item">Damaged or defective item</option>
                        <option value="Wrong item / size / color received">Wrong item / size / color received</option>
                        <option value="Item not as described">Item not as described</option>
                        <option value="Missing parts or accessories">Missing parts or accessories</option>
                        <option value="Quality issue">Quality issue</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold" for="retDetails">Describe the issue</label>
                    <textarea name="details" id="retDetails" rows="3" class="form-control rounded-3" placeholder="Share details to help the seller review and arrange pickup quickly..."></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-bold" for="retPhoto"><i class="bi bi-camera me-1 text-primary"></i>Product Photo *</label>
                        <input type="file" name="product_photo" id="retPhoto" class="form-control form-control-sm rounded-3" accept="image/*" required>
                        <div class="form-text" style="font-size:0.72rem;">JPG, PNG, or WebP (max 5 MB)</div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-bold" for="retVideo"><i class="bi bi-camera-video me-1 text-primary"></i>Unboxing / Product Video *</label>
                        <input type="file" name="product_video" id="retVideo" class="form-control form-control-sm rounded-3" accept="video/mp4,video/webm,video/ogg" required>
                        <div class="form-text" style="font-size:0.72rem;">MP4 or WebM (max 25 MB)</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-gv-primary w-100 rounded-pill py-2 fw-bold">
                    Submit Return / Replace Request <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>
        @endif
    </div>
</main>
@endsection
