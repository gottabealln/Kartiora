    <!-- Quick View Modal -->
    <div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 overflow-hidden" style="border-radius: 24px;">
                <div class="row g-0">
                    <div class="col-md-6" style="background: var(--gv-bg);">
                        <img id="qvImage" src="" alt="" class="w-100 h-100 object-fit-cover" style="min-height: 300px;">
                    </div>
                    <div class="col-md-6 p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span id="qvCategory" class="gv-eyebrow"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <h4 id="qvTitle" class="fw-bold mb-2"></h4>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span id="qvPrice" class="h4 fw-bold text-gv-blue mb-0"></span>
                            <span id="qvOriginalPrice" class="text-muted text-decoration-line-through small d-none"></span>
                            <span id="qvDiscountBadge" class="save-tag d-none"></span>
                            <span class="small text-gv-muted ms-auto"><i class="bi bi-star-fill text-warning me-1"></i><span id="qvRating"></span></span>
                        </div>
                        <p id="qvDesc" class="text-gv-muted small mb-3"></p>
                        <div class="small text-success fw-semibold mb-4">
                            <i class="bi bi-check-circle-fill me-1"></i><span id="qvStock"></span>
                        </div>
                        <button id="qvAddBtn" type="button" class="btn btn-gv-primary mt-auto w-100 py-2">
                            <i class="bi bi-bag-plus me-1"></i>Add to Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Express Buy Now Modal -->
    <div class="modal fade" id="buyNowModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0" style="border-radius: 22px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-lightning-charge-fill me-1" style="color:#FF7A00;"></i>Express Checkout
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 p-2 rounded-3 mb-3" style="background:#F4F7FC;border:1px solid var(--gv-border);">
                        <img id="bnImage" src="" alt="" class="rounded-3 object-fit-cover" style="width:62px;height:62px;">
                        <div class="flex-grow-1 min-w-0">
                            <div id="bnTitle" class="fw-bold small text-truncate"></div>
                            <div id="bnPrice" class="fw-bold text-gv-blue"></div>
                        </div>
                    </div>
                    <form id="buyNowForm">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Full Name *</label>
                                <input type="text" name="buyer_name" class="form-control form-control-sm rounded-3" required
                                       placeholder="Your name" value="{{ $activeBuyer['name'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Phone Number *</label>
                                <input type="tel" name="buyer_phone" class="form-control form-control-sm rounded-3" required
                                       placeholder="+91 98765 43210" value="{{ $activeBuyer['phone'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Email (for order history &amp; tracking)</label>
                            <input type="email" name="buyer_email" class="form-control form-control-sm rounded-3"
                                   placeholder="you@example.com" value="{{ $activeBuyer['email'] ?? '' }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Delivery Address *</label>
                            <textarea name="shipping_address" class="form-control form-control-sm rounded-3" rows="2" required
                                      placeholder="House/Flat, Street, Area">{{ $activeBuyer['address_line'] ?? '' }}</textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">City</label>
                                <input type="text" name="city" class="form-control form-control-sm rounded-3"
                                       placeholder="Bengaluru" value="{{ $activeBuyer['city'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Pincode</label>
                                <input type="text" name="pincode" class="form-control form-control-sm rounded-3"
                                       placeholder="560038" value="{{ $activeBuyer['pincode'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">Payment Method</label>
                            <select name="payment_method" class="form-select form-select-sm rounded-3">
                                <option value="upi" selected>UPI / GPay / PhonePe (Instant Pay)</option>
                                <option value="card">Credit / Debit Card</option>
                                <option value="cod">Cash on Delivery (COD)</option>
                            </select>
                        </div>
                        <div id="bnErrorBox" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-2"></div>
                        <button type="submit" id="bnSubmitBtn" class="btn btn-gv-primary w-100 py-2">
                            Confirm Order <i class="bi bi-check2-circle ms-1"></i>
                        </button>
                    </form>
                    <div id="bnSuccessBox" class="text-center py-3 d-none">
                        <style>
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
                        <div class="kf-anim-wrap d-inline-flex align-items-center justify-content-center mb-2">
                            <svg width="68" height="68" viewBox="0 0 56 56" fill="none" aria-hidden="true">
                                <circle cx="28" cy="28" r="25" fill="#ECFDF5"/>
                                <circle class="kf-circle-ok" cx="28" cy="28" r="25" stroke="#10B981" stroke-width="3" stroke-linecap="round"/>
                                <path class="kf-check-ok" d="M17.5 28.5L24.5 35.5L39 21" stroke="#059669" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h5 class="fw-bold mb-1">Order Placed Successfully!</h5>
                        <p class="small text-muted mb-2">Save your Order ID to track delivery status anytime:</p>
                        <div class="fw-bold font-monospace fs-5 text-primary py-2 px-3 rounded-3 d-inline-block mb-3"
                             style="background:#EBF2FF;" id="bnOrderCode">SB-2026-0000</div>
                        <div class="d-flex flex-column gap-2">
                            <a href="#" id="bnTrackLink" class="btn btn-gv-primary w-100 py-2">
                                <i class="bi bi-truck me-1"></i>Track My Order Now
                            </a>
                            <button type="button" class="btn btn-light border rounded-pill btn-sm" data-bs-dismiss="modal">Continue Shopping</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cart Offcanvas Drawer -->
    <div class="offcanvas offcanvas-end gv-offcanvas" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerLabel">
        <div class="offcanvas-header bg-white border-bottom">
            <h5 class="offcanvas-title fw-bold" id="cartDrawerLabel">
                <i class="bi bi-bag-fill text-gv-blue me-2"></i>Your Cart
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <div id="cartItems" class="flex-grow-1 overflow-auto"></div>
            <div class="bg-white rounded-4 p-3 mt-3 shadow-sm border">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-gv-muted fw-medium">Subtotal</span>
                    <span id="cartSubtotal" class="h5 fw-bold text-gv-blue mb-0">₹0</span>
                </div>
                <button id="checkoutBtn" class="btn btn-gv-primary w-100 py-2" disabled>
                    Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Store Menu Drawer (for Editorial & Boutique headers) -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="storeNavDrawer" style="max-width:300px;">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold" style="color:var(--gv-blue);">{{ $vendor['name'] }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-2">
            <a href="store/{{ urlencode($vendor['subdomain']) }}" class="btn btn-light text-start fw-semibold rounded-3"><i class="bi bi-house-door me-2"></i>Home</a>
            <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="btn btn-light text-start fw-semibold rounded-3"><i class="bi bi-grid me-2"></i>All Categories</a>
            <a href="store/{{ urlencode($vendor['subdomain']) }}/products" class="btn btn-light text-start fw-semibold rounded-3"><i class="bi bi-box-seam me-2"></i>All Products</a>
            <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}&view=rewards" class="btn btn-light text-start fw-semibold rounded-3 text-success"><i class="bi bi-coin me-2"></i>Loyalty Points @if(!empty($buyerLoyaltyPoints))({{ $buyerLoyaltyPoints }} pts)@endif</a>
            <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}" class="btn btn-light text-start fw-semibold rounded-3"><i class="bi bi-person-circle me-2"></i>My Profile &amp; Orders</a>
            <a href="store/{{ urlencode($vendor['subdomain']) }}/track" class="btn btn-light text-start fw-semibold rounded-3"><i class="bi bi-truck me-2"></i>Track Order</a>
            @if(!empty($storeWaClean))
                <a href="https://wa.me/{{ $storeWaClean }}?text={{ urlencode('Hi ' . $vendor['name'] . ', I have a question about your store.') }}" target="_blank" rel="noopener" class="btn btn-success rounded-3 fw-semibold mt-auto">
                    <i class="bi bi-whatsapp me-2"></i>Chat on WhatsApp
                </a>
            @endif
        </div>
    </div>
