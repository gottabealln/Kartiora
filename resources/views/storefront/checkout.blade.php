@extends('layouts.storefront')

@section('title', 'Checkout — ' . ($vendor['name'] ?? 'Store'))

@push('head')
<style>
    body { background: #F4F7FC !important; }
    .chk-topbar {
        background: #FFFFFF;
        border-bottom: 1px solid #E2E8F0;
        position: sticky;
        top: 0;
        z-index: 1020;
    }
    .chk-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 20px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
    }
    .chk-method {
        border: 1.5px solid #E2E8F0;
        border-radius: 14px;
        padding: 0.8rem 0.95rem;
        cursor: pointer;
        transition: all 0.15s ease;
        background: #FAFBFD;
    }
    .chk-method.active {
        border-color: var(--gv-blue, #003B95);
        background: var(--gv-lavender-soft, #EEF4FF);
        box-shadow: 0 0 0 3px rgba(var(--gv-primary-rgb, 0, 59, 149), 0.1);
    }
    @keyframes kfCircleDraw { from { stroke-dashoffset: 166; } to { stroke-dashoffset: 0; } }
    @keyframes kfCheckDraw { from { stroke-dashoffset: 48; } to { stroke-dashoffset: 0; } }
    @keyframes kfPopScale { 0% { transform: scale(0.75); opacity: 0; } 70% { transform: scale(1.06); opacity: 1; } 100% { transform: scale(1); opacity: 1; } }
    @keyframes kfShake { 0%,100% { transform: translateX(0); } 20%,60% { transform: translateX(-6px); } 40%,80% { transform: translateX(6px); } }
    .kf-anim-wrap { animation: kfPopScale 0.42s cubic-bezier(.22,1,.36,1) both; }
    .kf-circle-ok { stroke-dasharray: 166; stroke-dashoffset: 166; animation: kfCircleDraw 0.55s ease forwards; }
    .kf-check-ok  { stroke-dasharray: 48;  stroke-dashoffset: 48;  animation: kfCheckDraw 0.35s 0.4s ease forwards; }
    .kf-cancel-shake { animation: kfPopScale 0.35s ease both, kfShake 0.42s 0.35s ease; }
    .kf-circle-err { stroke-dasharray: 166; stroke-dashoffset: 166; animation: kfCircleDraw 0.45s ease forwards; }
    .kf-x-err { stroke-dasharray: 48; stroke-dashoffset: 48; animation: kfCheckDraw 0.3s 0.35s ease forwards; }
</style>
@endpush

@section('content')
<header class="chk-topbar py-2 py-md-3">
    <div class="container d-flex align-items-center justify-content-between gap-2" style="max-width:1020px;">
        <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="text-decoration-none d-inline-flex align-items-center gap-2 min-w-0">
            @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $vendor['name'] }}" style="width:32px;height:32px;border-radius:8px;object-fit:cover;border:1px solid #E2E8F0;">
            @endif
            <span class="fw-bold text-truncate" style="color:var(--gv-blue, #003B95);font-size:1.02rem;">{{ $vendor['name'] }}</span>
        </a>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <span class="badge rounded-pill bg-success-subtle text-success fw-semibold d-none d-sm-inline-flex align-items-center">
                <i class="bi bi-shield-lock-fill me-1"></i>Secure Checkout
            </span>
            <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>Store
            </a>
        </div>
    </div>
</header>

<main class="container py-4" style="max-width:1020px;">
    <div id="chkEmptyState" class="chk-card p-5 text-center d-none">
        <i class="bi bi-bag-x fs-1 text-muted mb-2 d-block"></i>
        <h2 class="h5 fw-bold mb-1">Your checkout cart is empty</h2>
        <p class="small text-muted mb-3">Add a product from {{ $vendor['name'] }} to proceed to checkout.</p>
        <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="btn btn-gv-primary rounded-pill px-4">Browse Products</a>
    </div>

    <div id="chkSuccessState" class="chk-card p-4 p-md-5 text-center mx-auto d-none" style="max-width:520px;">
        <div id="chkSuccessIcon" class="kf-anim-wrap d-inline-flex align-items-center justify-content-center mb-3">
            <svg width="76" height="76" viewBox="0 0 56 56" fill="none" aria-hidden="true">
                <circle cx="28" cy="28" r="25" fill="#ECFDF5"/>
                <circle class="kf-circle-ok" cx="28" cy="28" r="25" stroke="#10B981" stroke-width="3" stroke-linecap="round"/>
                <path class="kf-check-ok" d="M17.5 28.5L24.5 35.5L39 21" stroke="#059669" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h1 id="chkSuccessTitle" class="h4 fw-bold mb-1">Order Placed!</h1>
        <p id="chkSuccessSub" class="small text-muted mb-3">Thank you for shopping with {{ $vendor['name'] }}. Your order has been confirmed.</p>
        <div class="d-inline-block px-4 py-2 rounded-3 mb-4 font-monospace fw-bold fs-5"
             style="background:var(--gv-lavender-soft, #EEF4FF);color:var(--gv-blue, #003B95);" id="chkOrderCode"></div>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
            <a id="chkTrackLink" href="#" class="btn btn-gv-primary rounded-pill px-4">
                <i class="bi bi-truck me-1"></i>Track My Order
            </a>
            <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="btn btn-outline-secondary rounded-pill px-4">
                Continue Shopping
            </a>
        </div>
    </div>

    <div id="chkMainGrid" class="row g-4 align-items-start">
        <!-- Left: Shipping & Payment -->
        <div class="col-12 col-lg-7">
            <form id="pageCheckoutForm" class="chk-card p-4">
                <h1 class="h5 fw-bold mb-3"><i class="bi bi-geo-alt-fill me-2" style="color:var(--gv-blue);"></i>Delivery Details</h1>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Full Name *</label>
                        <input type="text" name="buyer_name" class="form-control rounded-3" required
                               value="{{ $activeBuyer['name'] ?? '' }}" placeholder="Your full name">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Phone / WhatsApp *</label>
                        <input type="tel" name="buyer_phone" class="form-control rounded-3" required
                               value="{{ $activeBuyer['phone'] ?? '' }}" placeholder="+91 98765 43210">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Email Address</label>
                        <input type="email" name="buyer_email" class="form-control rounded-3"
                               value="{{ $activeBuyer['email'] ?? '' }}" placeholder="you@example.com">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Shipping Address *</label>
                        <textarea name="shipping_address" rows="2" class="form-control rounded-3" required
                                  placeholder="House / Flat No, Street, Area">{{ $activeBuyer['address'] ?? '' }}</textarea>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">City *</label>
                        <input type="text" name="city" class="form-control rounded-3" required
                               value="{{ $activeBuyer['city'] ?? '' }}" placeholder="Bengaluru">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Pincode *</label>
                        <input type="text" name="pincode" class="form-control rounded-3" required
                               value="{{ $activeBuyer['pincode'] ?? '' }}" placeholder="560038">
                    </div>
                </div>

                @php
                    $directUpiId   = trim((string) ($vendor['upi_id'] ?? ''));
                    $directUpiName = trim((string) ($vendor['upi_payee_name'] ?? '')) ?: (string) ($vendor['name'] ?? 'Store');
                    $directUpiOn   = $directUpiId !== '' && (!array_key_exists('upi_enabled', $vendor) || (bool) $vendor['upi_enabled']);
                @endphp
                <h2 class="h6 fw-bold mb-2 pt-3 border-top"><i class="bi bi-credit-card-2-front-fill me-2" style="color:var(--gv-blue);"></i>Payment Method</h2>
                <div class="d-flex flex-column gap-2 mb-3">
                    <label class="chk-method active d-flex align-items-center gap-3">
                        <input type="radio" class="form-check-input m-0" name="payment_method" value="upi" checked>
                        <div class="flex-grow-1">
                            <div class="fw-bold small">UPI / GPay / PhonePe</div>
                            <div class="text-muted" style="font-size:0.74rem;">
                                {{ $directUpiOn ? ('Pay directly to ' . $directUpiName . ' (' . $directUpiId . ')') : 'Instant secure verification via Razorpay' }}
                            </div>
                        </div>
                        <i class="bi bi-qr-code-scan fs-5" style="color:var(--gv-blue);"></i>
                    </label>
                    @if($directUpiOn)
                        <div id="directUpiBox" class="p-3 rounded-4 border" style="background:#F8FAFC;border-color:#CBD5E1!important;">
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-2">
                                <img id="directUpiQr"
                                     src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data={{ urlencode('upi://pay?pa=' . $directUpiId . '&pn=' . $directUpiName . '&cu=INR') }}"
                                     alt="Scan UPI QR" class="rounded-3 border bg-white p-1" width="104" height="104">
                                <div class="flex-grow-1" style="min-width:180px;">
                                    <div class="small fw-bold text-dark">Direct Seller UPI</div>
                                    <div class="small text-primary fw-semibold">{{ $directUpiId }}</div>
                                    <div class="text-muted" style="font-size:0.74rem;">Payee: {{ $directUpiName }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <a id="directUpiLink" href="upi://pay?pa={{ rawurlencode($directUpiId) }}&pn={{ rawurlencode($directUpiName) }}&cu=INR"
                                           class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" style="font-size:0.74rem;">
                                            <i class="bi bi-phone me-1"></i>Open GPay / PhonePe / Paytm
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2">
                                <label class="form-label mb-1" style="font-size:0.74rem;font-weight:700;">UPI Transaction ID / UTR <span class="text-danger">*</span></label>
                                <input type="text" id="directUpiUtrInput" name="upi_utr" class="form-control form-control-sm" minlength="6" placeholder="Enter exact 12-digit UTR after paying" required>
                                <div class="alert alert-warning py-1 px-2 mt-2 mb-0 d-flex align-items-start gap-2 rounded-3" style="font-size:0.72rem;background:#FFFBEB;border:1px solid #FDE68A;color:#92400E;">
                                    <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                                    <span><strong>Important:</strong> Please type the exact, correct UTR / Transaction ID from your UPI app so the seller can verify your payment faster and approve your order without delay.</span>
                                </div>
                            </div>
                        </div>
                    @endif
                    @php
                        $sellerRzpCfg = \App\Services\RazorpayService::getVendorPublicConfig($vendor);
                        $sellerRzpOn  = !empty($sellerRzpCfg['is_configured']);
                    @endphp
                    @if($sellerRzpOn)
                        <label class="chk-method d-flex align-items-center gap-3">
                            <input type="radio" class="form-check-input m-0" name="payment_method" value="razorpay">
                            <div class="flex-grow-1">
                                <div class="fw-bold small d-flex align-items-center gap-2">
                                    <span>Pay Online (Razorpay)</span>
                                    @if(($sellerRzpCfg['mode'] ?? 'test') === 'test')
                                        <span class="badge rounded-pill" style="background:#FEF3C7;color:#92400E;font-size:0.62rem;">TEST</span>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size:0.74rem;">Cards, UPI, NetBanking &amp; Wallets · Paid directly to {{ $vendor['name'] ?? 'store' }}</div>
                            </div>
                            <i class="bi bi-shield-lock-fill fs-5" style="color:#0C2461;"></i>
                        </label>
                    @endif
                    <label class="chk-method d-flex align-items-center gap-3">
                        <input type="radio" class="form-check-input m-0" name="payment_method" value="card">
                        <div class="flex-grow-1">
                            <div class="fw-bold small">Credit / Debit Card</div>
                            <div class="text-muted" style="font-size:0.74rem;">Visa, Mastercard, RuPay</div>
                        </div>
                        <i class="bi bi-credit-card fs-5" style="color:var(--gv-blue);"></i>
                    </label>
                    <label class="chk-method d-flex align-items-center gap-3">
                        <input type="radio" class="form-check-input m-0" name="payment_method" value="cod">
                        <div class="flex-grow-1">
                            <div class="fw-bold small">Cash on Delivery (COD)</div>
                            <div class="text-muted" style="font-size:0.74rem;">Pay when your order arrives</div>
                        </div>
                        <i class="bi bi-cash-stack fs-5" style="color:var(--gv-blue);"></i>
                    </label>
                </div>

                <div id="chkErrorBox" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-3"></div>

                <button type="submit" id="chkSubmitBtn" class="btn btn-gv-primary w-100 py-2 rounded-pill fw-bold">
                    Proceed to Payment <i class="bi bi-lock-fill ms-1"></i>
                </button>
            </form>
        </div>

        <!-- Right: Order Summary -->
        <div class="col-12 col-lg-5">
            <div class="chk-card p-4">
                <h2 class="h6 fw-bold mb-3">Order Summary</h2>
                <div id="chkItemsList" class="d-flex flex-column gap-3 mb-3"></div>

                @if(!empty($storeLoyalty['is_enabled']))
                <div class="p-3 rounded-4 mb-3" style="background:#ECFDF5;border:1px solid #A7F3D0;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small text-success"><i class="bi bi-coin me-1"></i>{{ $storeLoyalty['program_name'] ?? 'Store Loyalty Points' }}</span>
                        <span class="badge rounded-pill bg-success">{{ (int) ($buyerLoyaltyPoints ?? 0) }} pts</span>
                    </div>
                    @php
                        $minRedeem = max(1, (int) ($storeLoyalty['min_redeem_points'] ?? 50));
                        $ptVal     = (float) ($storeLoyalty['point_value_inr'] ?? 1.0);
                        $maxPct    = (int) ($storeLoyalty['max_redeem_percent'] ?? 20);
                    @endphp
                    @if(($buyerLoyaltyPoints ?? 0) >= $minRedeem)
                        <div class="form-check form-switch mt-2 mb-1">
                            <input class="form-check-input" type="checkbox" id="chkUseLoyalty">
                            <label class="form-check-label small fw-semibold text-dark" for="chkUseLoyalty">
                                Redeem points (up to {{ $maxPct }}% off · ₹{{ $ptVal }}/pt)
                            </label>
                        </div>
                        <div id="chkLoyaltyInputWrap" class="d-none mt-2">
                            <div class="input-group input-group-sm">
                                <input type="number" id="chkRedeemPoints" class="form-control" min="{{ $minRedeem }}" value="{{ $minRedeem }}">
                                <span class="input-group-text">pts</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size:0.7rem;" id="chkLoyaltyHint">Min {{ $minRedeem }} pts</div>
                        </div>
                    @elseif(!empty($activeBuyer))
                        <div class="text-muted" style="font-size:0.74rem;">
                            Earn {{ max(0, $minRedeem - (int) ($buyerLoyaltyPoints ?? 0)) }} more pts to unlock redemption (min {{ $minRedeem }} pts).
                        </div>
                    @else
                        <div class="text-muted" style="font-size:0.74rem;">
                            <a href="/buyer-profile?store={{ urlencode($vendor['subdomain']) }}" class="fw-semibold text-success">Sign in</a> to redeem your {{ $vendor['name'] }} loyalty points (min {{ $minRedeem }} pts).
                        </div>
                    @endif
                </div>
                @endif

                <div class="border-top pt-3 small d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between text-muted">
                        <span>Subtotal</span>
                        <span id="chkSubtotal" class="fw-semibold text-dark">₹0</span>
                    </div>
                    <div id="chkLoyaltyRow" class="d-flex justify-content-between text-success d-none">
                        <span>Loyalty Discount</span>
                        <span id="chkLoyaltyDiscount" class="fw-semibold">- ₹0</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                        <span>Shipping</span>
                        <span class="text-success fw-semibold">Free</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-1">
                        <span class="fw-bold fs-6">Total Payable</span>
                        <span id="chkGrandTotal" class="fw-bold fs-5" style="color:var(--gv-blue);">₹0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
@endsection

@push('scripts_before_bootstrap')
<script>
    window.KARTIORA_PRODUCTS   = {!! json_encode($productsJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    window.KARTIORA_VENDOR_ID  = {{ (int) ($vendor['id'] ?? 0) }};
    window.KARTIORA_STORE_SLUG = {!! json_encode($vendor['subdomain'] ?? '') !!};
    window.KARTIORA_STORE_NAME = {!! json_encode($vendor['name'] ?? '') !!};
</script>
@endpush

@push('scripts')
<script>
(() => {
    const mode      = @json($mode);
    const productId = {{ (int) $productId }};
    const initQty   = {{ (int) $qty }};
    const initOpts  = @json($options);
    const vendorId  = window.KARTIORA_VENDOR_ID;
    const slug      = window.KARTIORA_STORE_SLUG;
    const products  = window.KARTIORA_PRODUCTS || [];
    const byId      = new Map(products.map(p => [Number(p.id), p]));
    const cartKey   = 'kartiora_cart_' + slug;

    let items = [];
    if (mode === 'cart') {
        try {
            const raw = JSON.parse(localStorage.getItem(cartKey) || '[]');
            if (Array.isArray(raw)) {
                items = raw.filter(it => byId.has(Number(it.id))).map(it => ({
                    id: Number(it.id),
                    qty: Math.max(1, Number(it.qty || 1)),
                    selected_options: it.selected_options || ''
                }));
            }
        } catch (e) {}
    } else if (productId > 0 && byId.has(productId)) {
        items = [{ id: productId, qty: initQty, selected_options: initOpts }];
    }

    const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

    if (!items.length) {
        document.getElementById('chkMainGrid').classList.add('d-none');
        document.getElementById('chkEmptyState').classList.remove('d-none');
        return;
    }

    // Render summary
    let subtotal = 0;
    const listEl = document.getElementById('chkItemsList');
    listEl.innerHTML = items.map(it => {
        const p = byId.get(it.id);
        const line = p.price * it.qty;
        subtotal += line;
        return `
            <div class="d-flex align-items-center gap-3" style="min-width:0;">
                <img src="${p.image}" alt="" style="width:54px;height:54px;border-radius:12px;object-fit:cover;border:1px solid #E2E8F0;flex-shrink:0;">
                <div class="flex-grow-1" style="min-width:0;overflow:hidden;">
                    <div class="fw-bold small text-truncate">${p.name}</div>
                    ${it.selected_options ? `<div class="text-primary text-truncate" style="font-size:0.72rem;">${it.selected_options}</div>` : ''}
                    <div class="text-muted" style="font-size:0.76rem;">Qty: ${it.qty} × ${fmt(p.price)}</div>
                </div>
                <div class="fw-bold small text-nowrap flex-shrink-0 text-end">${fmt(line)}</div>
            </div>
        `;
    }).join('');
    document.getElementById('chkSubtotal').textContent = fmt(subtotal);
    document.getElementById('chkGrandTotal').textContent = fmt(subtotal);

    // Loyalty Points Redemption logic
    const loyaltyCfg = @json($storeLoyalty ?? []);
    const buyerPts   = {{ (int) ($buyerLoyaltyPoints ?? 0) }};
    const minRedeem  = Math.max(1, Number(loyaltyCfg.min_redeem_points || 50));
    const ptVal      = Math.max(0.01, Number(loyaltyCfg.point_value_inr || 1));
    const maxPct     = Math.max(1, Math.min(100, Number(loyaltyCfg.max_redeem_percent || 20)));
    const maxPts     = Math.min(buyerPts, Math.floor((subtotal * (maxPct / 100)) / ptVal));

    let activeRedeemPts = 0;
    let activePayable   = subtotal;

    const useLoyaltyCb  = document.getElementById('chkUseLoyalty');
    const loyaltyWrap   = document.getElementById('chkLoyaltyInputWrap');
    const loyaltyInp    = document.getElementById('chkRedeemPoints');
    const loyaltyHint   = document.getElementById('chkLoyaltyHint');
    const loyaltyRow    = document.getElementById('chkLoyaltyRow');
    const loyaltyDiscEl = document.getElementById('chkLoyaltyDiscount');

    function updateTotals() {
        let disc = 0;
        if (useLoyaltyCb?.checked && maxPts >= minRedeem) {
            let pts = parseInt(loyaltyInp?.value || minRedeem, 10) || minRedeem;
            pts = Math.max(minRedeem, Math.min(maxPts, pts));
            if (loyaltyInp) { loyaltyInp.max = maxPts; loyaltyInp.value = pts; }
            activeRedeemPts = pts;
            disc = Math.min(subtotal - 1, Math.round(pts * ptVal * 100) / 100);
            loyaltyRow?.classList.remove('d-none');
            if (loyaltyDiscEl) loyaltyDiscEl.textContent = '- ' + fmt(disc);
        } else {
            activeRedeemPts = 0;
            loyaltyRow?.classList.add('d-none');
        }
        activePayable = Math.max(1, Math.round((subtotal - disc) * 100) / 100);
        document.getElementById('chkGrandTotal').textContent = fmt(activePayable);
        const selMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'upi';
        const upiBox = document.getElementById('directUpiBox');
        const upiInp = document.getElementById('directUpiUtrInput');
        if (upiBox) upiBox.classList.toggle('d-none', selMethod !== 'upi');
        if (upiInp) upiInp.required = (selMethod === 'upi');
        const btn = document.getElementById('chkSubmitBtn');
        btn.innerHTML = selMethod === 'cod'
            ? 'Confirm COD Order (' + fmt(activePayable) + ') <i class="bi bi-check2-circle ms-1"></i>'
            : 'Pay ' + fmt(activePayable) + ' &amp; Place Order <i class="bi bi-lock-fill ms-1"></i>';
    }

    if (useLoyaltyCb) {
        if (loyaltyInp) { loyaltyInp.max = maxPts; loyaltyInp.value = Math.min(maxPts, minRedeem); }
        if (loyaltyHint) loyaltyHint.textContent = `Min ${minRedeem} pts · Max ${maxPts} pts for this order`;
        useLoyaltyCb.addEventListener('change', () => {
            loyaltyWrap?.classList.toggle('d-none', !useLoyaltyCb.checked);
            updateTotals();
        });
        loyaltyInp?.addEventListener('input', updateTotals);
    }

    // Highlight active payment method card
    document.querySelectorAll('.chk-method').forEach(lbl => {
        lbl.addEventListener('click', () => {
            document.querySelectorAll('.chk-method').forEach(x => x.classList.remove('active'));
            lbl.classList.add('active');
            setTimeout(updateTotals, 0);
        });
    });
    updateTotals();

    // Submit checkout
    document.getElementById('pageCheckoutForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const btn = document.getElementById('chkSubmitBtn');
        const errBox = document.getElementById('chkErrorBox');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
        errBox.classList.add('d-none');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const payMethod = String(fd.get('payment_method') || 'upi').toLowerCase();
            const hasDirectUpi = Boolean(document.getElementById('directUpiBox'));
            const isManualUpi = (payMethod === 'upi' && hasDirectUpi);
            const upiUtr = String(fd.get('upi_utr') || '').trim();
            let paymentIntentId = '';
            let paymentSignature = '';

            if (isManualUpi && upiUtr.length < 6) {
                throw new Error('Please enter a valid UPI Transaction ID / UTR number (minimum 6 characters) so we can verify your payment.');
            }

            if (payMethod !== 'cod' && !isManualUpi && typeof window.kartioraRunOrderPayment === 'function') {
                const verified = await window.kartioraRunOrderPayment({
                    vendorId,
                    payMethod,
                    items,
                    redeemPoints: activeRedeemPts,
                    buyerName: fd.get('buyer_name') || '',
                    buyerEmail: fd.get('buyer_email') || '',
                    buyerPhone: fd.get('buyer_phone') || '',
                    csrfToken
                });
                paymentIntentId = verified.intent_id || '';
                paymentSignature = verified.payment_signature || '';
            }

            const resp = await fetch('/api/place_order', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    vendor_id: vendorId,
                    buyer_name: fd.get('buyer_name') || '',
                    buyer_email: fd.get('buyer_email') || '',
                    buyer_phone: fd.get('buyer_phone') || '',
                    shipping_address: fd.get('shipping_address') || '',
                    city: fd.get('city') || '',
                    pincode: fd.get('pincode') || '',
                    payment_method: payMethod,
                    upi_utr: upiUtr,
                    payment_intent_id: paymentIntentId,
                    payment_signature: paymentSignature,
                    redeem_points: activeRedeemPts,
                    items
                })
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) throw new Error(data.error || 'Could not place order.');

            if (isManualUpi && (data.order_code || (data.order && data.order.order_code))) {
                const oc = data.order_code || data.order.order_code;
                try {
                    const prev = JSON.parse(localStorage.getItem('kt_recent_orders') || '[]');
                    if (!prev.includes(oc)) prev.unshift(oc);
                    localStorage.setItem('kt_recent_orders', JSON.stringify(prev.slice(0, 15)));
                } catch (_) {}
            }

            if (mode === 'cart') {
                localStorage.removeItem(cartKey);
            }
            const iconWrap  = document.getElementById('chkSuccessIcon');
            const titleEl   = document.getElementById('chkSuccessTitle');
            const subEl     = document.getElementById('chkSuccessSub');
            const storeName = window.KARTIORA_STORE_NAME || 'our store';
            if (isManualUpi || data.upi_approval_status === 'pending') {
                if (iconWrap) iconWrap.innerHTML = '<div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:76px;height:76px;background:#FEF3C7;color:#B45309;font-size:2rem;border:3px solid #F59E0B;"><i class="bi bi-hourglass-split"></i></div>';
                if (titleEl) titleEl.textContent = 'Order Is Under Verification';
                if (subEl) subEl.textContent = 'We received your Transaction ID / UTR (' + (data.upi_utr || upiUtr) + '). Your order will be confirmed once ' + storeName + ' verifies your payment against their bank statement.';
            } else {
                if (titleEl) titleEl.textContent = 'Order Confirmed!';
                if (subEl) subEl.textContent = 'Thank you for shopping with ' + storeName + '. Your order has been confirmed.';
            }
            document.getElementById('chkOrderCode').textContent = data.order_code;
            document.getElementById('chkTrackLink').href = data.track_url;
            document.getElementById('chkMainGrid').classList.add('d-none');
            document.getElementById('chkSuccessState').classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });

            window.addEventListener('kt-upi-status-update', function (ev) {
                const al = ev.detail || {};
                if (al.order_code !== data.order_code) return;
                if (al.upi_approval_status === 'approved') {
                    if (iconWrap) iconWrap.innerHTML = '<svg width="76" height="76" viewBox="0 0 56 56" fill="none" aria-hidden="true"><circle cx="28" cy="28" r="25" fill="#ECFDF5"/><circle cx="28" cy="28" r="25" stroke="#10B981" stroke-width="3"/><path d="M17.5 28.5L24.5 35.5L39 21" stroke="#059669" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    if (titleEl) titleEl.textContent = 'Order Confirmed!';
                    if (subEl) subEl.textContent = 'Your payment has been verified and approved by ' + storeName + '. Thank you for shopping with us!';
                } else if (al.upi_approval_status === 'flagged') {
                    if (iconWrap) iconWrap.innerHTML = '<div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:76px;height:76px;background:#FEE2E2;color:#B91C1C;font-size:2rem;border:3px solid #EF4444;"><i class="bi bi-exclamation-triangle-fill"></i></div>';
                    if (titleEl) titleEl.textContent = 'Re-submit Your Transaction ID';
                    if (subEl) subEl.textContent = (al.upi_flag_note || 'The seller could not verify your UPI payment. Please re-submit your correct Transaction ID / UTR.');
                }
            });
        } catch (err) {
            errBox.textContent = err.message || 'Checkout failed. Please try again.';
            errBox.classList.remove('d-none');
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    });
})();
</script>
@endpush
