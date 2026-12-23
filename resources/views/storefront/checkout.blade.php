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

    /* Linear 3-Step Timeline */
    .chk-stepper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        max-width: 560px;
        margin: 0 auto 1.35rem;
        padding: 0 0.5rem;
    }
    .chk-stepper::before {
        content: '';
        position: absolute;
        top: 15px;
        left: 16%;
        right: 16%;
        height: 2px;
        background: #CBD5E1;
        z-index: 0;
    }
    .chk-step-item {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
        background: transparent;
        border: 0;
        padding: 0;
        cursor: default;
        min-width: 78px;
    }
    .chk-step-item.clickable { cursor: pointer; }
    .chk-step-dot {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 2px solid #CBD5E1;
        color: #94A3B8;
        font-size: 0.78rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    .chk-step-item.active .chk-step-dot {
        border-color: var(--gv-blue, #003B95);
        background: var(--gv-blue, #003B95);
        color: #FFFFFF;
        box-shadow: 0 0 0 4px rgba(var(--gv-primary-rgb, 0, 59, 149), 0.16);
    }
    .chk-step-item.done .chk-step-dot {
        border-color: var(--gv-blue, #003B95);
        background: var(--gv-blue, #003B95);
        color: #FFFFFF;
    }
    .chk-step-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748B;
    }
    .chk-step-item.active .chk-step-label,
    .chk-step-item.done .chk-step-label {
        color: #0F172A;
        font-weight: 700;
    }

    /* Amazon-style Saved Address Cards */
    .addr-card {
        border: 1.5px solid #E2E8F0;
        border-radius: 16px;
        padding: 1rem 1.05rem;
        background: #FFFFFF;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .addr-card:hover {
        border-color: #CBD5E1;
        background: #FAFBFD;
    }
    .addr-card.selected {
        border-color: var(--gv-blue, #003B95);
        background: var(--gv-lavender-soft, #F4F7FF);
        box-shadow: 0 0 0 3px rgba(var(--gv-primary-rgb, 0, 59, 149), 0.08);
    }
    .addr-radio {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 2px solid #94A3B8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 2px;
        background: #FFFFFF;
        transition: all 0.15s ease;
    }
    .addr-card.selected .addr-radio {
        border-color: var(--gv-blue, #003B95);
        border-width: 6px;
    }
    .addr-actions {
        margin-top: 0.85rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    .btn-addr-deliver {
        background: var(--gv-blue, #003B95);
        color: #FFFFFF;
        border: 0;
        border-radius: 999px;
        padding: 0.65rem 1.15rem;
        font-weight: 700;
        font-size: 0.9rem;
        width: 100%;
        transition: opacity 0.15s ease, transform 0.12s ease;
    }
    .btn-addr-deliver:hover {
        opacity: 0.93;
        color: #FFFFFF;
    }
    .btn-addr-secondary {
        background: #FFFFFF;
        color: #0F172A;
        border: 1px solid #CBD5E1;
        border-radius: 999px;
        padding: 0.55rem 1rem;
        font-weight: 600;
        font-size: 0.86rem;
        width: 100%;
    }
    .btn-addr-secondary:hover {
        background: #F8FAFC;
        border-color: #94A3B8;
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
    <div class="container d-flex align-items-center justify-content-between gap-2" style="max-width:760px;">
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

<main class="container py-4" style="max-width:760px;">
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
            <a id="chkInvoiceLink" href="#" target="_blank" class="btn btn-outline-primary rounded-pill px-4 d-none">
                <i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice
            </a>
            <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="btn btn-outline-secondary rounded-pill px-4">
                Continue Shopping
            </a>
        </div>
    </div>

    <div id="chkMainGrid">
        <!-- Linear 3-Step Timeline -->
        <nav class="chk-stepper" aria-label="Checkout Steps">
            <button type="button" class="chk-step-item active" id="chkStepNav1" data-step="1">
                <span class="chk-step-dot" id="chkStepDot1">1</span>
                <span class="chk-step-label">Summary</span>
            </button>
            <button type="button" class="chk-step-item" id="chkStepNav2" data-step="2">
                <span class="chk-step-dot" id="chkStepDot2">2</span>
                <span class="chk-step-label">Address</span>
            </button>
            <button type="button" class="chk-step-item" id="chkStepNav3" data-step="3">
                <span class="chk-step-dot" id="chkStepDot3">3</span>
                <span class="chk-step-label">Payment</span>
            </button>
        </nav>

        <!-- STEP 1: PRODUCT SUMMARY -->
        <section id="chkStep1" class="chk-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h1 class="h5 fw-bold mb-0"><i class="bi bi-bag-check-fill me-2" style="color:var(--gv-blue);"></i>Order Summary</h1>
                <span class="badge rounded-pill bg-light text-dark border fw-semibold" id="chkItemCountBadge">0 items</span>
            </div>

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

            <div class="border-top pt-3 small d-flex flex-column gap-2 mb-4">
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

            <button type="button" id="btnToAddressStep" class="btn btn-gv-primary w-100 py-2 rounded-pill fw-bold">
                Continue to Delivery Address <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </section>

        <!-- STEP 2: DELIVERY ADDRESS (AMAZON-STYLE SAVED ADDRESSES) -->
        <section id="chkStep2" class="chk-card p-4 d-none">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0"><i class="bi bi-geo-alt-fill me-2" style="color:var(--gv-blue);"></i>Select a delivery address</h2>
                    <div class="small text-muted mt-1" id="addrCountSubtitle"></div>
                </div>
                <button type="button" class="btn btn-sm btn-link text-decoration-none fw-semibold px-0" id="btnBackToSummary">
                    <i class="bi bi-arrow-left me-1"></i>Summary
                </button>
            </div>

            @if(empty($activeBuyer))
                <div class="alert py-2 px-3 small rounded-3 mb-3 d-flex align-items-center justify-content-between gap-2"
                     style="background:var(--gv-lavender-soft, #EEF4FF);border:1px solid rgba(var(--gv-primary-rgb, 0, 59, 149), 0.16);color:#0F172A;">
                    <span><i class="bi bi-person-circle me-1" style="color:var(--gv-blue);"></i>Have a saved address in your profile?</span>
                    <a href="/buyer-profile?store={{ urlencode($vendor['subdomain']) }}" class="fw-bold text-decoration-none text-nowrap" style="color:var(--gv-blue);">Sign in &rarr;</a>
                </div>
            @endif

            <!-- Saved Addresses Radio List -->
            <div id="savedAddressListWrap" class="mb-3 d-none">
                <div id="savedAddressList" class="d-flex flex-column gap-2"></div>
                <button type="button" id="btnShowMoreAddresses" class="btn btn-link btn-sm text-decoration-none fw-semibold px-0 mt-2 d-none" style="color:var(--gv-blue);">
                    Show more addresses <i class="bi bi-chevron-down ms-1"></i>
                </button>
            </div>

            <!-- Add New Delivery Address Trigger -->
            <div id="addNewAddressTriggerWrap" class="border-top pt-3 mt-2 d-none">
                <div class="fw-bold small mb-2">Add delivery address</div>
                <button type="button" id="btnOpenNewAddressForm" class="btn-addr-secondary">
                    <i class="bi bi-plus-lg me-1"></i>Add a new delivery address
                </button>
            </div>

            <!-- Inline Add / Edit Delivery Address Form -->
            <div id="addrFormWrap" class="d-none">
                <div class="d-flex align-items-center justify-content-between mb-3 pt-2 border-top" id="addrFormHeader">
                    <h3 class="h6 fw-bold mb-0" id="addrFormTitle">Add a new delivery address</h3>
                    <button type="button" id="btnCancelAddrForm" class="btn btn-sm btn-link text-muted text-decoration-none d-none">Cancel</button>
                </div>
                <div id="addrFormError" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-3"></div>
                <input type="hidden" id="addrEditId" value="">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Full Name *</label>
                        <input type="text" id="addrFullName" class="form-control rounded-3"
                               value="{{ $activeBuyer['name'] ?? '' }}" placeholder="Your full name">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold mb-1">Phone / WhatsApp *</label>
                        <input type="tel" id="addrPhone" class="form-control rounded-3"
                               value="{{ $activeBuyer['phone'] ?? '' }}" placeholder="+91 98765 43210">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Email Address</label>
                        <input type="email" id="addrEmail" class="form-control rounded-3"
                               value="{{ $activeBuyer['email'] ?? '' }}" placeholder="you@example.com">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Shipping Address *</label>
                        <textarea id="addrLine" rows="2" class="form-control rounded-3"
                                  placeholder="House / Flat No, Building, Street, Area">{{ $activeBuyer['address_line'] ?? '' }}</textarea>
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">City *</label>
                        <input type="text" id="addrCity" class="form-control rounded-3"
                               value="{{ $activeBuyer['city'] ?? '' }}" placeholder="Bengaluru">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">State</label>
                        <input type="text" id="addrState" class="form-control rounded-3"
                               value="{{ $activeBuyer['state'] ?? '' }}" placeholder="Karnataka">
                    </div>
                    <div class="col-12 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Pincode *</label>
                        <input type="text" id="addrPincode" class="form-control rounded-3"
                               value="{{ $activeBuyer['pincode'] ?? '' }}" placeholder="560038">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Delivery Instructions <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" id="addrInstructions" class="form-control rounded-3"
                               placeholder="Landmark, gate code, or preferred delivery time">
                    </div>
                    @if(!empty($activeBuyer))
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="addrMakeDefault" checked>
                            <label class="form-check-label small" for="addrMakeDefault">
                                Save as my default delivery address
                            </label>
                        </div>
                    </div>
                    @endif
                </div>
                <button type="button" id="btnSaveAndDeliver" class="btn-addr-deliver">
                    {{ !empty($activeBuyer) ? 'Save & Deliver to this address' : 'Deliver to this address' }}
                </button>
            </div>
        </section>

        <!-- STEP 3: PAYMENT & CONFIRM ORDER -->
        <section id="chkStep3" class="chk-card p-4 d-none">
            <form id="pageCheckoutForm">
                <!-- Synced hidden fields populated from Step 2 selected address -->
                <input type="hidden" name="buyer_name" id="hidBuyerName" value="{{ $activeBuyer['name'] ?? '' }}">
                <input type="hidden" name="buyer_phone" id="hidBuyerPhone" value="{{ $activeBuyer['phone'] ?? '' }}">
                <input type="hidden" name="buyer_email" id="hidBuyerEmail" value="{{ $activeBuyer['email'] ?? '' }}">
                <input type="hidden" name="shipping_address" id="hidShippingAddress" value="{{ $activeBuyer['address_line'] ?? '' }}">
                <input type="hidden" name="city" id="hidCity" value="{{ $activeBuyer['city'] ?? '' }}">
                <input type="hidden" name="pincode" id="hidPincode" value="{{ $activeBuyer['pincode'] ?? '' }}">

                <!-- Selected Delivery Address Recap -->
                <div class="p-3 rounded-4 mb-3 d-flex align-items-start justify-content-between gap-3"
                     style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="min-w-0">
                        <div class="text-muted fw-semibold text-uppercase" style="font-size:0.68rem;letter-spacing:0.04em;">Delivering to</div>
                        <div class="fw-bold small text-dark mt-1" id="recapName">—</div>
                        <div class="small text-muted" id="recapAddress">—</div>
                        <div class="small text-muted" id="recapPhone"></div>
                    </div>
                    <button type="button" id="btnChangeAddress" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold flex-shrink-0">
                        Change
                    </button>
                </div>

                <!-- Order Total Recap Bar -->
                <div class="p-3 rounded-4 mb-3 d-flex align-items-center justify-content-between gap-2"
                     style="background:var(--gv-lavender-soft, #EEF4FF);border:1px solid rgba(var(--gv-primary-rgb, 0, 59, 149), 0.16);">
                    <div>
                        <div class="small fw-semibold text-dark" id="recapItemSummary">Order Total</div>
                        <button type="button" id="btnReviewSummary" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:0.74rem;color:var(--gv-blue);">
                            Review items
                        </button>
                    </div>
                    <div class="fw-bold fs-5" style="color:var(--gv-blue);" id="chkStep3Total">₹0</div>
                </div>

                @php
                    $directUpiId   = trim((string) ($vendor['upi_id'] ?? ''));
                    $directUpiName = trim((string) ($vendor['upi_payee_name'] ?? '')) ?: (string) ($vendor['name'] ?? 'Store');
                    $directUpiOn   = $directUpiId !== '' && (!array_key_exists('upi_enabled', $vendor) || (bool) $vendor['upi_enabled']);
                @endphp
                <h2 class="h6 fw-bold mb-2 pt-2"><i class="bi bi-credit-card-2-front-fill me-2" style="color:var(--gv-blue);"></i>Payment Method</h2>
                <div class="d-flex flex-column gap-2 mb-3">
                    <label class="chk-method active d-flex align-items-center gap-3">
                        <input type="radio" class="form-check-input m-0" name="payment_method" value="upi" checked>
                        <div class="flex-grow-1">
                            <div class="fw-bold small">UPI / GPay / PhonePe</div>
                            <div class="text-muted" style="font-size:0.74rem;">
                                {{ $directUpiOn ? ('Pay directly to ' . $directUpiName . ' (' . $directUpiId . ') & enter 12-digit UTR') : 'Pay via UPI and submit your 12-digit Transaction Number (UTR) for approval' }}
                            </div>
                        </div>
                        <i class="bi bi-qr-code-scan fs-5" style="color:var(--gv-blue);"></i>
                    </label>
                    <div id="directUpiBox" class="p-3 rounded-4 border" style="background:#F8FAFC;border-color:#CBD5E1!important;">
                        @if($directUpiOn)
                            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                                <div id="directUpiQrWrap" class="rounded-3 border bg-white p-2 d-flex align-items-center justify-content-center" style="width:128px;height:128px;flex-shrink:0;">
                                    <img id="directUpiQr"
                                         src="https://quickchart.io/qr?size=160&margin=1&text={{ urlencode('upi://pay?pa=' . $directUpiId . '&pn=' . $directUpiName . '&cu=INR') }}"
                                         alt="Scan UPI QR" width="112" height="112" style="display:block;">
                                </div>
                                <div class="flex-grow-1" style="min-width:180px;">
                                    <div class="small fw-bold text-dark">Direct Seller UPI</div>
                                    <div class="small fw-semibold" style="color:var(--gv-blue);">{{ $directUpiId }}</div>
                                    <div class="text-muted" style="font-size:0.74rem;">Payee: {{ $directUpiName }} · <strong class="text-dark">Amount: <span id="directUpiAmtLabel">₹0</span></strong></div>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <a id="directUpiLink"
                                           data-upi-id="{{ $directUpiId }}"
                                           data-upi-name="{{ $directUpiName }}"
                                           href="upi://pay?pa={{ rawurlencode($directUpiId) }}&pn={{ rawurlencode($directUpiName) }}&cu=INR"
                                           class="btn btn-sm btn-gv-primary rounded-pill px-3 fw-semibold" style="font-size:0.74rem;">
                                            <i class="bi bi-phone me-1"></i>Open GPay / PhonePe / Paytm
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="mb-2">
                            <label class="form-label mb-1" style="font-size:0.76rem;font-weight:700;">12-Digit UPI Transaction Number / UTR <span class="text-danger">*</span></label>
                            <input type="text" id="directUpiUtrInput" name="upi_utr" class="form-control form-control-sm font-monospace"
                                   inputmode="numeric" pattern="\d{12}" minlength="12" maxlength="12"
                                   placeholder="Enter exact 12-digit UPI UTR (e.g. 412345678901)" required>
                            <div class="text-muted mt-1" style="font-size:0.71rem;">Mandatory · Must be exactly 12 digits from your UPI payment receipt.</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label mb-1" style="font-size:0.76rem;font-weight:700;">
                                Payment Screenshot <span class="badge rounded-pill bg-success-subtle text-success fw-semibold ms-1" style="font-size:0.65rem;">Optional · Preferred for Fast Approval</span>
                            </label>
                            <input type="file" id="directUpiScreenshotInput" name="upi_screenshot" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="alert alert-warning py-1 px-2 mt-2 mb-0 d-flex align-items-start gap-2 rounded-3" style="font-size:0.72rem;background:#FFFBEB;border:1px solid #FDE68A;color:#92400E;">
                            <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                            <span><strong>Fast Approval Tip:</strong> Enter the exact 12-digit UTR and attach a screenshot of your UPI payment so the seller can verify and confirm your order immediately.</span>
                        </div>
                    </div>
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
                            <i class="bi bi-shield-lock-fill fs-5" style="color:var(--gv-blue);"></i>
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
        </section>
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
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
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
    const isBuyerLoggedIn = {{ !empty($activeBuyer) ? 'true' : 'false' }};
    const activeBuyerData = @json($activeBuyer ?? null);
    let savedAddresses    = @json($savedAddresses ?? []);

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
    const esc = (s) => String(s || '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));

    if (!items.length) {
        document.getElementById('chkMainGrid').classList.add('d-none');
        document.getElementById('chkEmptyState').classList.remove('d-none');
        return;
    }

    // ---- Step Navigation State ----
    let currentStep = 1;
    let highestStep = 1;
    let selectedAddrId = savedAddresses.length ? Number(savedAddresses[0].id) : null;
    let chosenAddress  = null;
    let showAllAddrs   = false;

    const stepEls = {
        1: document.getElementById('chkStep1'),
        2: document.getElementById('chkStep2'),
        3: document.getElementById('chkStep3'),
    };
    const stepNavs = {
        1: document.getElementById('chkStepNav1'),
        2: document.getElementById('chkStepNav2'),
        3: document.getElementById('chkStepNav3'),
    };
    const stepDots = {
        1: document.getElementById('chkStepDot1'),
        2: document.getElementById('chkStepDot2'),
        3: document.getElementById('chkStepDot3'),
    };

    function goToStep(step) {
        currentStep = step;
        if (step > highestStep) highestStep = step;
        [1, 2, 3].forEach(n => {
            stepEls[n].classList.toggle('d-none', n !== step);
            const nav = stepNavs[n];
            const dot = stepDots[n];
            nav.classList.remove('active', 'done', 'clickable');
            if (n === step) {
                nav.classList.add('active');
                dot.innerHTML = String(n);
            } else if (n < step) {
                nav.classList.add('done', 'clickable');
                dot.innerHTML = '<i class="bi bi-check-lg"></i>';
            } else {
                if (n <= highestStep && (n !== 3 || chosenAddress)) {
                    nav.classList.add('clickable');
                }
                dot.innerHTML = String(n);
            }
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    [1, 2, 3].forEach(n => {
        stepNavs[n].addEventListener('click', () => {
            if (n < currentStep || (n <= highestStep && (n !== 3 || chosenAddress))) {
                goToStep(n);
            }
        });
    });

    // ---- Render Step 1 Product Summary ----
    let subtotal = 0;
    const totalQty = items.reduce((acc, it) => acc + it.qty, 0);
    document.getElementById('chkItemCountBadge').textContent = totalQty + (totalQty === 1 ? ' item' : ' items');
    document.getElementById('recapItemSummary').textContent  = 'Order Total (' + totalQty + (totalQty === 1 ? ' item)' : ' items)');

    const listEl = document.getElementById('chkItemsList');
    listEl.innerHTML = items.map(it => {
        const p = byId.get(it.id);
        const line = p.price * it.qty;
        subtotal += line;
        return `
            <div class="d-flex align-items-center gap-3 p-2 rounded-3" style="min-width:0;background:#FAFBFD;border:1px solid #EEF2F6;">
                <img src="${esc(p.image)}" alt="" style="width:60px;height:60px;border-radius:12px;object-fit:cover;border:1px solid #E2E8F0;flex-shrink:0;">
                <div class="flex-grow-1" style="min-width:0;overflow:hidden;">
                    <div class="fw-bold small text-truncate">${esc(p.name)}</div>
                    ${it.selected_options ? `<div class="text-truncate" style="font-size:0.72rem;color:var(--gv-blue);">${esc(it.selected_options)}</div>` : ''}
                    <div class="text-muted" style="font-size:0.76rem;">Qty: ${it.qty} × ${fmt(p.price)}</div>
                </div>
                <div class="fw-bold small text-nowrap flex-shrink-0 text-end">${fmt(line)}</div>
            </div>
        `;
    }).join('');
    document.getElementById('chkSubtotal').textContent   = fmt(subtotal);
    document.getElementById('chkGrandTotal').textContent = fmt(subtotal);
    document.getElementById('chkStep3Total').textContent = fmt(subtotal);

    // ---- Loyalty Points Redemption logic ----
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
        document.getElementById('chkStep3Total').textContent = fmt(activePayable);
        const upiLinkEl = document.getElementById('directUpiLink');
        const upiQrWrap = document.getElementById('directUpiQrWrap');
        const upiAmtEl  = document.getElementById('directUpiAmtLabel');
        if (upiAmtEl) upiAmtEl.textContent = fmt(activePayable);
        if (upiLinkEl) {
            const pa = upiLinkEl.dataset.upiId || '';
            const pn = upiLinkEl.dataset.upiName || window.KARTIORA_STORE_NAME || 'Store';
            if (pa) {
                const am = Number(activePayable).toFixed(2);
                const tn = (window.KARTIORA_STORE_NAME || 'Store') + ' Order';
                const upiUri = 'upi://pay?pa=' + encodeURIComponent(pa)
                    + '&pn=' + encodeURIComponent(pn)
                    + '&am=' + encodeURIComponent(am)
                    + '&cu=INR'
                    + '&tn=' + encodeURIComponent(tn);
                upiLinkEl.href = upiUri;
                if (upiQrWrap) {
                    if (typeof window.QRCode === 'function') {
                        upiQrWrap.innerHTML = '';
                        new window.QRCode(upiQrWrap, {
                            text: upiUri,
                            width: 112,
                            height: 112,
                            colorDark: '#0F172A',
                            colorLight: '#FFFFFF',
                            correctLevel: window.QRCode.CorrectLevel.M
                        });
                    } else {
                        upiQrWrap.innerHTML = '<img alt="Scan UPI QR" width="112" height="112" style="display:block;" src="https://quickchart.io/qr?size=160&margin=1&text=' + encodeURIComponent(upiUri) + '">';
                    }
                }
            }
        }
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

    document.getElementById('btnToAddressStep').addEventListener('click', () => goToStep(2));
    document.getElementById('btnBackToSummary').addEventListener('click', () => goToStep(1));
    document.getElementById('btnChangeAddress').addEventListener('click', () => goToStep(2));
    document.getElementById('btnReviewSummary').addEventListener('click', () => goToStep(1));

    // ---- Step 2: Amazon-Style Saved Addresses & Inline Form ----
    const savedListWrap    = document.getElementById('savedAddressListWrap');
    const savedListEl      = document.getElementById('savedAddressList');
    const addrCountSub     = document.getElementById('addrCountSubtitle');
    const btnShowMore      = document.getElementById('btnShowMoreAddresses');
    const addTriggerWrap   = document.getElementById('addNewAddressTriggerWrap');
    const addrFormWrap     = document.getElementById('addrFormWrap');
    const addrFormTitle    = document.getElementById('addrFormTitle');
    const btnCancelForm    = document.getElementById('btnCancelAddrForm');
    const addrFormError    = document.getElementById('addrFormError');

    function applyAddressAndProceed(addr) {
        chosenAddress = addr;
        const fullAddrLine = [addr.address_line, addr.state].filter(Boolean).join(', ');
        document.getElementById('hidBuyerName').value       = addr.full_name || '';
        document.getElementById('hidBuyerPhone').value      = addr.phone || '';
        document.getElementById('hidBuyerEmail').value      = addr.email || (activeBuyerData?.email || '');
        document.getElementById('hidShippingAddress').value = fullAddrLine || addr.address_line || '';
        document.getElementById('hidCity').value            = addr.city || '';
        document.getElementById('hidPincode').value         = addr.pincode || '';

        const cityStatePin = [addr.city, addr.state, addr.pincode].filter(Boolean).join(', ');
        document.getElementById('recapName').textContent    = addr.full_name || 'Customer';
        document.getElementById('recapAddress').textContent = [addr.address_line, cityStatePin].filter(Boolean).join(', ');
        document.getElementById('recapPhone').textContent   = addr.phone ? ('Phone: ' + addr.phone) : '';
        goToStep(3);
    }

    function openAddressForm(editAddr = null) {
        addrFormError.classList.add('d-none');
        document.getElementById('addrEditId').value = editAddr ? String(editAddr.id || '') : '';
        addrFormTitle.textContent = editAddr ? 'Edit delivery address' : 'Add a new delivery address';
        document.getElementById('addrFullName').value     = editAddr ? (editAddr.full_name || '') : (activeBuyerData?.name || '');
        document.getElementById('addrPhone').value        = editAddr ? (editAddr.phone || '') : (activeBuyerData?.phone || '');
        document.getElementById('addrEmail').value        = editAddr ? (editAddr.email || '') : (activeBuyerData?.email || '');
        document.getElementById('addrLine').value         = editAddr ? (editAddr.address_line || '') : '';
        document.getElementById('addrCity').value         = editAddr ? (editAddr.city || '') : '';
        document.getElementById('addrState').value        = editAddr ? (editAddr.state || '') : '';
        document.getElementById('addrPincode').value      = editAddr ? (editAddr.pincode || '') : '';
        document.getElementById('addrInstructions').value = editAddr ? (editAddr.delivery_instructions || '') : '';
        const defCb = document.getElementById('addrMakeDefault');
        if (defCb) defCb.checked = editAddr ? Boolean(editAddr.is_default) : (savedAddresses.length === 0);

        addrFormWrap.classList.remove('d-none');
        btnCancelForm.classList.toggle('d-none', savedAddresses.length === 0);
        addTriggerWrap.classList.add('d-none');
        addrFormWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function closeAddressForm() {
        if (!savedAddresses.length) return;
        addrFormWrap.classList.add('d-none');
        addTriggerWrap.classList.remove('d-none');
    }

    function renderSavedAddresses() {
        if (!savedAddresses.length) {
            addrCountSub.textContent = 'Enter where you would like your order delivered.';
            savedListWrap.classList.add('d-none');
            addTriggerWrap.classList.add('d-none');
            addrFormWrap.classList.remove('d-none');
            btnCancelForm.classList.add('d-none');
            addrFormTitle.textContent = 'Delivery address';
            return;
        }

        if (!selectedAddrId || !savedAddresses.some(a => Number(a.id) === Number(selectedAddrId))) {
            selectedAddrId = Number(savedAddresses[0].id);
        }

        addrCountSub.textContent = `All addresses (${savedAddresses.length})`;
        savedListWrap.classList.remove('d-none');
        if (addrFormWrap.classList.contains('d-none')) {
            addTriggerWrap.classList.remove('d-none');
        }

        const visible = showAllAddrs ? savedAddresses : savedAddresses.slice(0, 3);
        savedListEl.innerHTML = visible.map(addr => {
            const isSel = Number(addr.id) === Number(selectedAddrId);
            const line2 = [addr.city, addr.state, addr.pincode].filter(Boolean).join(', ');
            return `
                <div class="addr-card ${isSel ? 'selected' : ''}" data-addr-id="${addr.id}">
                    <div class="d-flex align-items-start gap-3">
                        <span class="addr-radio" aria-hidden="true"></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="fw-bold text-dark" style="font-size:0.95rem;">${esc(addr.full_name)}</span>
                                ${addr.is_default ? `<span class="badge rounded-pill" style="background:rgba(var(--gv-primary-rgb, 0, 59, 149), 0.1);color:var(--gv-blue);font-size:0.66rem;">Default</span>` : ''}
                            </div>
                            <div class="small text-dark mt-1">${esc(addr.address_line)}</div>
                            ${line2 ? `<div class="small text-dark">${esc(line2)}</div>` : ''}
                            ${addr.phone ? `<div class="small text-muted mt-1">Phone number: ${esc(addr.phone)}</div>` : ''}
                            ${addr.delivery_instructions ? `<div class="small text-muted fst-italic mt-1"><i class="bi bi-info-circle me-1"></i>${esc(addr.delivery_instructions)}</div>` : ''}
                        </div>
                    </div>
                    ${isSel ? `
                        <div class="addr-actions">
                            <button type="button" class="btn-addr-deliver js-deliver-here" data-addr-id="${addr.id}">
                                Deliver to this address
                            </button>
                            <button type="button" class="btn-addr-secondary js-edit-addr" data-addr-id="${addr.id}">
                                Edit address
                            </button>
                        </div>
                    ` : ''}
                </div>
            `;
        }).join('');

        if (savedAddresses.length > 3 && !showAllAddrs) {
            btnShowMore.classList.remove('d-none');
            btnShowMore.innerHTML = `Show more addresses (${savedAddresses.length - 3} more) <i class="bi bi-chevron-down ms-1"></i>`;
        } else {
            btnShowMore.classList.add('d-none');
        }

        savedListEl.querySelectorAll('.addr-card').forEach(card => {
            card.addEventListener('click', (e) => {
                if (e.target.closest('button')) return;
                selectedAddrId = Number(card.dataset.addrId);
                renderSavedAddresses();
            });
        });

        savedListEl.querySelectorAll('.js-deliver-here').forEach(btn => {
            btn.addEventListener('click', () => {
                const addr = savedAddresses.find(a => Number(a.id) === Number(btn.dataset.addrId));
                if (addr) applyAddressAndProceed(addr);
            });
        });

        savedListEl.querySelectorAll('.js-edit-addr').forEach(btn => {
            btn.addEventListener('click', () => {
                const addr = savedAddresses.find(a => Number(a.id) === Number(btn.dataset.addrId));
                if (addr) openAddressForm(addr);
            });
        });
    }

    btnShowMore.addEventListener('click', () => {
        showAllAddrs = true;
        renderSavedAddresses();
    });
    document.getElementById('btnOpenNewAddressForm').addEventListener('click', () => openAddressForm(null));
    btnCancelForm.addEventListener('click', closeAddressForm);

    document.getElementById('btnSaveAndDeliver').addEventListener('click', async () => {
        addrFormError.classList.add('d-none');
        const payload = {
            id: Number(document.getElementById('addrEditId').value || 0) || undefined,
            full_name: document.getElementById('addrFullName').value.trim(),
            phone: document.getElementById('addrPhone').value.trim(),
            email: document.getElementById('addrEmail').value.trim(),
            address_line: document.getElementById('addrLine').value.trim(),
            city: document.getElementById('addrCity').value.trim(),
            state: document.getElementById('addrState').value.trim(),
            pincode: document.getElementById('addrPincode').value.trim(),
            delivery_instructions: document.getElementById('addrInstructions').value.trim(),
            is_default: Boolean(document.getElementById('addrMakeDefault')?.checked),
        };

        if (!payload.full_name || !payload.phone || !payload.address_line || !payload.city || !payload.pincode) {
            addrFormError.textContent = 'Please fill in Full Name, Phone, Shipping Address, City, and Pincode.';
            addrFormError.classList.remove('d-none');
            return;
        }

        if (!isBuyerLoggedIn) {
            applyAddressAndProceed(payload);
            return;
        }

        const btn = document.getElementById('btnSaveAndDeliver');
        const origText = btn.textContent;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving address...';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const url = payload.id ? ('/buyer/addresses/' + payload.id) : '/buyer/addresses';
            const method = payload.id ? 'PUT' : 'POST';
            const resp = await fetch(url, {
                method,
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(payload),
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok || !data.address) {
                throw new Error(data.error || data.message || 'Could not save delivery address.');
            }
            const saved = data.address;
            if (saved.is_default) {
                savedAddresses.forEach(a => { a.is_default = false; });
            }
            const idx = savedAddresses.findIndex(a => Number(a.id) === Number(saved.id));
            if (idx >= 0) {
                savedAddresses[idx] = saved;
            } else {
                savedAddresses.unshift(saved);
            }
            selectedAddrId = Number(saved.id);
            addrFormWrap.classList.add('d-none');
            renderSavedAddresses();
            applyAddressAndProceed(saved);
        } catch (err) {
            addrFormError.textContent = err.message || 'Failed to save address. Please try again.';
            addrFormError.classList.remove('d-none');
        } finally {
            btn.disabled = false;
            btn.textContent = origText;
        }
    });

    renderSavedAddresses();

    // ---- Step 3: Payment Method Selection & Order Submission ----
    document.querySelectorAll('.chk-method').forEach(lbl => {
        lbl.addEventListener('click', () => {
            document.querySelectorAll('.chk-method').forEach(x => x.classList.remove('active'));
            lbl.classList.add('active');
            setTimeout(updateTotals, 0);
        });
    });
    updateTotals();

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
            const isManualUpi = (payMethod === 'upi');
            const upiUtr = String(fd.get('upi_utr') || '').replace(/\s+/g, '').trim();
            let paymentIntentId = '';
            let paymentSignature = '';

            if (isManualUpi && !/^\d{12}$/.test(upiUtr)) {
                throw new Error('Please enter a valid 12-digit UPI Transaction Number / UTR (numbers only) to place your order.');
            }

            if (isManualUpi && typeof Notification !== 'undefined' && Notification.permission === 'default') {
                try { Notification.requestPermission(); } catch (_) {}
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

            const submitBody = new FormData();
            submitBody.append('vendor_id', String(vendorId));
            submitBody.append('buyer_name', String(fd.get('buyer_name') || ''));
            submitBody.append('buyer_email', String(fd.get('buyer_email') || ''));
            submitBody.append('buyer_phone', String(fd.get('buyer_phone') || ''));
            submitBody.append('shipping_address', String(fd.get('shipping_address') || ''));
            submitBody.append('city', String(fd.get('city') || ''));
            submitBody.append('pincode', String(fd.get('pincode') || ''));
            submitBody.append('payment_method', payMethod);
            submitBody.append('upi_utr', upiUtr);
            submitBody.append('payment_intent_id', paymentIntentId);
            submitBody.append('payment_signature', paymentSignature);
            submitBody.append('redeem_points', String(activeRedeemPts));
            submitBody.append('items', JSON.stringify(items));

            const ssInput = document.getElementById('directUpiScreenshotInput');
            if (isManualUpi && ssInput && ssInput.files && ssInput.files[0]) {
                submitBody.append('upi_screenshot', ssInput.files[0]);
            }

            const resp = await fetch('/api/place_order', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: submitBody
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
            const invLink   = document.getElementById('chkInvoiceLink');
            const storeName = window.KARTIORA_STORE_NAME || 'our store';
            if (isManualUpi || data.upi_approval_status === 'pending') {
                if (iconWrap) iconWrap.innerHTML = '<div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:76px;height:76px;background:#FEF3C7;color:#B45309;font-size:2rem;border:3px solid #F59E0B;"><i class="bi bi-hourglass-split"></i></div>';
                if (titleEl) titleEl.textContent = 'Your Order Is Up for Approval';
                if (subEl) subEl.textContent = 'We received your 12-digit UPI Transaction Number (' + (data.upi_utr || upiUtr) + '). You will get a confirmation dialog and notification as soon as ' + storeName + ' approves your payment.';
                if (invLink) invLink.classList.add('d-none');
            } else {
                if (titleEl) titleEl.textContent = 'Order Confirmed!';
                if (subEl) subEl.textContent = 'Thank you for shopping with ' + storeName + '. Your order has been confirmed.';
                if (invLink && data.invoice_url) {
                    invLink.href = data.invoice_url;
                    invLink.classList.remove('d-none');
                }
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
                    if (titleEl) titleEl.textContent = 'Your Order Is Confirmed!';
                    if (subEl) subEl.textContent = 'Your payment has been verified and approved by ' + storeName + '. Your invoice is ready below!';
                    if (invLink && al.invoice_url) {
                        invLink.href = al.invoice_url;
                        invLink.classList.remove('d-none');
                    }
                } else if (al.upi_approval_status === 'flagged') {
                    if (iconWrap) iconWrap.innerHTML = '<div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:76px;height:76px;background:#FEE2E2;color:#B91C1C;font-size:2rem;border:3px solid #EF4444;"><i class="bi bi-exclamation-triangle-fill"></i></div>';
                    if (titleEl) titleEl.textContent = 'Re-submit Your Transaction ID';
                    if (subEl) subEl.textContent = (al.upi_flag_note || 'The seller could not verify your UPI payment. Please re-submit your 12-digit Transaction Number / UTR.');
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
