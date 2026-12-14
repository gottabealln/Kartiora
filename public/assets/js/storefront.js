(() => {
    const products = window.KARTIORA_PRODUCTS || [];
    let activeCategory = 'All';
    let searchQuery = '';
    let sortBy = 'featured';
    const cart = new Map();

    const grid = document.getElementById('productGrid');
    const countEl = document.getElementById('productCount');
    const emptyState = document.getElementById('emptyState');
    const searchInput = document.getElementById('storeSearch');
    const searchInputMobile = document.getElementById('storeSearchMobile');
    const sortSelect = document.getElementById('sortSelect');
    const cartBadge = document.getElementById('cartBadge');
    const cartItemsEl = document.getElementById('cartItems');
    const cartSubtotalEl = document.getElementById('cartSubtotal');
    const checkoutBtn = document.getElementById('checkoutBtn');

    function formatPrice(val) {
        const num = Number(val);
        const isWhole = Math.abs(num - Math.round(num)) < 0.005;
        return '₹' + num.toLocaleString('en-IN', {
            minimumFractionDigits: isWhole ? 0 : 2,
            maximumFractionDigits: 2,
        });
    }

    function applyFilters() {
        const cards = Array.from(grid.querySelectorAll('.product-col'));
        let visible = [];

        cards.forEach((col) => {
            const cat = col.dataset.category;
            const name = col.dataset.name.toLowerCase();
            const matchCat = activeCategory === 'All' || cat === activeCategory;
            const matchSearch = !searchQuery || name.includes(searchQuery) || cat.toLowerCase().includes(searchQuery);

            if (matchCat && matchSearch) {
                col.classList.remove('d-none');
                visible.push(col);
            } else {
                col.classList.add('d-none');
            }
        });

        visible.sort((a, b) => {
            if (sortBy === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
            if (sortBy === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
            if (sortBy === 'rating') return Number(b.dataset.rating) - Number(a.dataset.rating);
            return Number(a.dataset.id) - Number(b.dataset.id);
        });

        visible.forEach((col) => grid.appendChild(col));
        countEl.textContent = `${visible.length} ${visible.length === 1 ? 'product' : 'products'} available`;
        emptyState.classList.toggle('d-none', visible.length > 0);
    }

    document.querySelectorAll('.category-tile').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.category-tile').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.dataset.category;
            applyFilters();
        });
    });

    function bindSearch(inputEl, mirrorEl) {
        if (!inputEl) return;
        inputEl.addEventListener('input', (e) => {
            searchQuery = e.target.value.trim().toLowerCase();
            if (mirrorEl && mirrorEl.value !== e.target.value) {
                mirrorEl.value = e.target.value;
            }
            applyFilters();
        });
    }
    bindSearch(searchInput, searchInputMobile);
    bindSearch(searchInputMobile, searchInput);

    if (sortSelect) {
        sortSelect.addEventListener('change', (e) => {
            sortBy = e.target.value;
            applyFilters();
        });
    }

    function renderCart() {
        let totalQty = 0;
        let subtotal = 0;

        if (cart.size === 0) {
            cartItemsEl.innerHTML = `
                <div class="text-center py-5 text-gv-muted">
                    <i class="bi bi-bag fs-1 text-gv-blue opacity-50 d-block mb-2"></i>
                    <p class="mb-0 fw-semibold">Your cart is empty</p>
                    <small>Tap the bag icon on any product to add it.</small>
                </div>`;
            cartBadge.textContent = '0';
            cartSubtotalEl.textContent = '₹0';
            checkoutBtn.disabled = true;
            return;
        }

        let html = '<div class="d-flex flex-column gap-3">';
        cart.forEach((qty, id) => {
            const p = products.find((item) => item.id === id);
            if (!p) return;
            totalQty += qty;
            subtotal += p.price * qty;

            html += `
                <div class="gv-cart-item d-flex gap-3 align-items-center">
                    <img src="${p.image}" alt="${p.name}" class="rounded-3 object-fit-cover" style="width:62px;height:62px;">
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate small">${p.name}</div>
                        <div class="text-gv-blue fw-bold small">${formatPrice(p.price)}</div>
                    </div>
                    <div class="gv-qty-pill">
                        <button type="button" class="cart-dec" data-id="${p.id}">−</button>
                        <span class="px-1 small fw-semibold">${qty}</span>
                        <button type="button" class="cart-inc" data-id="${p.id}">+</button>
                    </div>
                </div>`;
        });
        html += '</div>';

        cartItemsEl.innerHTML = html;
        cartBadge.textContent = String(totalQty);
        cartSubtotalEl.textContent = formatPrice(subtotal);
        checkoutBtn.disabled = false;

        cartItemsEl.querySelectorAll('.cart-inc').forEach((btn) => {
            btn.addEventListener('click', () => addToCart(Number(btn.dataset.id), 1));
        });
        cartItemsEl.querySelectorAll('.cart-dec').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.dataset.id);
                const next = (cart.get(id) || 0) - 1;
                if (next <= 0) cart.delete(id);
                else cart.set(id, next);
                renderCart();
            });
        });
    }

    function addToCart(id, qty = 1) {
        cart.set(id, (cart.get(id) || 0) + qty);
        renderCart();
    }

    document.querySelectorAll('.add-to-cart-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            addToCart(Number(btn.dataset.id), 1);
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2"></i><span>Added</span>';
            btn.classList.add('added');
            setTimeout(() => {
                btn.innerHTML = original;
                btn.classList.remove('added');
            }, 900);
        });
    });

    // Express Buy Now & Cart Checkout Modal
    const bnModalEl    = document.getElementById('buyNowModal');
    const bnModal      = bnModalEl ? new bootstrap.Modal(bnModalEl) : null;
    const bnForm       = document.getElementById('buyNowForm');
    const bnSuccessBox = document.getElementById('bnSuccessBox');
    const bnErrorBox   = document.getElementById('bnErrorBox');
    let checkoutMode   = 'single'; // 'single' | 'cart'
    let bnProduct      = null;

    function resetCheckoutModalUI() {
        bnForm?.classList.remove('d-none');
        bnSuccessBox?.classList.add('d-none');
        bnErrorBox?.classList.add('d-none');
    }

    document.querySelectorAll('.buy-now-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = products.find((item) => item.id === Number(btn.dataset.id));
            if (!p) return;
            const slug = window.KARTIORA_STORE_SLUG || '';
            if (slug) {
                window.location.href = '/store/' + encodeURIComponent(slug) + '/checkout?product=' + encodeURIComponent(p.id) + '&qty=1';
                return;
            }
            if (!bnModal) return;
            checkoutMode = 'single';
            bnProduct = p;
            resetCheckoutModalUI();
            document.getElementById('bnImage').src = p.image;
            document.getElementById('bnTitle').textContent = p.name;
            document.getElementById('bnPrice').textContent = formatPrice(p.price);
            bnModal.show();
        });
    });

    document.getElementById('checkoutBtn')?.addEventListener('click', () => {
        if (cart.size === 0) return;
        const slug = window.KARTIORA_STORE_SLUG || '';
        if (slug) {
            const cartItems = [];
            cart.forEach((qty, id) => cartItems.push({ id, qty }));
            try { localStorage.setItem('kartiora_cart_' + slug, JSON.stringify(cartItems)); } catch (e) {}
            window.location.href = '/store/' + encodeURIComponent(slug) + '/checkout?mode=cart';
            return;
        }
        if (!bnModal) return;
        checkoutMode = 'cart';
        bnProduct = null;
        resetCheckoutModalUI();
        let totalQty = 0;
        let subtotal = 0;
        let firstImg = '';
        cart.forEach((qty, id) => {
            const p = products.find((item) => item.id === id);
            if (!p) return;
            if (!firstImg) firstImg = p.image;
            totalQty += qty;
            subtotal += p.price * qty;
        });
        document.getElementById('bnImage').src = firstImg;
        document.getElementById('bnTitle').textContent = `Cart Checkout (${totalQty} ${totalQty === 1 ? 'item' : 'items'})`;
        document.getElementById('bnPrice').textContent = formatPrice(subtotal);
        bootstrap.Offcanvas.getInstance(document.getElementById('cartDrawer'))?.hide();
        bnModal.show();
    });

    bnForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const vendorId = Number(window.KARTIORA_VENDOR_ID || 0);
        const items = [];
        if (checkoutMode === 'cart') {
            cart.forEach((qty, id) => items.push({ id, qty }));
        } else if (bnProduct) {
            items.push({ id: bnProduct.id, qty: 1 });
        }

        if (vendorId <= 0 || items.length === 0) {
            bnModal?.hide();
            alert('Demo preview checkout! Publish your store to accept live buyer orders.');
            return;
        }

        const fd = new FormData(bnForm);
        const submitBtn = document.getElementById('bnSubmitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Placing Order...';
        }
        bnErrorBox?.classList.add('d-none');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const payMethod = String(fd.get('payment_method') || 'cod').toLowerCase();
            let paymentIntentId = '';
            let paymentSignature = '';

            // Secure 2-step payment prompt for all prepaid methods (UPI / Card / NetBanking)
            if (payMethod !== 'cod' && payMethod !== 'cash on delivery') {
                const initResp = await fetch('/api/order-payment/init', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ vendor_id: vendorId, payment_method: payMethod, items })
                });
                const initData = await initResp.json();
                if (!initResp.ok || !initData.ok) {
                    throw new Error(initData.error || 'Could not initialize payment.');
                }

                const verified = (initData.driver === 'razorpay' && initData.razorpay_order_id)
                    ? await openRazorpayCheckout({
                        keyId: initData.razorpay_key_id,
                        orderId: initData.razorpay_order_id,
                        amountPaise: initData.amount_paise,
                        intentId: initData.intent_id,
                        buyerName: fd.get('buyer_name') || '',
                        buyerEmail: fd.get('buyer_email') || '',
                        buyerPhone: fd.get('buyer_phone') || '',
                        csrfToken
                    })
                    : await openDemoPaymentPrompt({
                        amount: initData.amount,
                        method: payMethod,
                        intentId: initData.intent_id,
                        csrfToken
                    });
                paymentIntentId = verified.intent_id;
                paymentSignature = verified.payment_signature;
            }

            const resp = await fetch('/api/place_order', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    vendor_id: vendorId,
                    buyer_name: fd.get('buyer_name') || '',
                    buyer_email: fd.get('buyer_email') || '',
                    buyer_phone: fd.get('buyer_phone') || '',
                    shipping_address: fd.get('shipping_address') || '',
                    city: fd.get('city') || '',
                    pincode: fd.get('pincode') || '',
                    payment_method: payMethod,
                    payment_intent_id: paymentIntentId,
                    payment_signature: paymentSignature,
                    items
                })
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                throw new Error(data.error || 'Could not place order.');
            }

            if (checkoutMode === 'cart') {
                cart.clear();
                renderCart();
            }

            const codeEl = document.getElementById('bnOrderCode');
            const linkEl = document.getElementById('bnTrackLink');
            if (codeEl) codeEl.textContent = data.order_code;
            if (linkEl) linkEl.href = data.track_url;
            bnForm.classList.add('d-none');
            bnSuccessBox?.classList.remove('d-none');
        } catch (err) {
            if (bnErrorBox) {
                bnErrorBox.textContent = err.message || 'Order failed. Please try again.';
                bnErrorBox.classList.remove('d-none');
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Confirm Order <i class="bi bi-check2-circle ms-1"></i>';
            }
        }
    });

    window.kartioraRunOrderPayment = async function ({ vendorId, payMethod, items, redeemPoints, buyerName, buyerEmail, buyerPhone, csrfToken }) {
        if (payMethod === 'cod' || payMethod === 'cash on delivery') {
            return { intent_id: '', payment_signature: '' };
        }
        const initResp = await fetch('/api/order-payment/init', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ vendor_id: vendorId, payment_method: payMethod, items, redeem_points: redeemPoints || 0 })
        });
        const initData = await initResp.json();
        if (!initResp.ok || !initData.ok) {
            throw new Error(initData.error || 'Could not initialize payment.');
        }
        return (initData.driver === 'razorpay' && initData.razorpay_order_id)
            ? await openRazorpayCheckout({
                keyId: initData.razorpay_key_id,
                orderId: initData.razorpay_order_id,
                amountPaise: initData.amount_paise,
                intentId: initData.intent_id,
                buyerName, buyerEmail, buyerPhone, csrfToken
            })
            : await openDemoPaymentPrompt({
                amount: initData.amount,
                method: payMethod,
                intentId: initData.intent_id,
                csrfToken
            });
    };

    function openRazorpayCheckout({ keyId, orderId, amountPaise, intentId, buyerName, buyerEmail, buyerPhone, csrfToken }) {
        return new Promise((resolve, reject) => {
            if (typeof window.Razorpay === 'undefined') {
                reject(new Error('Razorpay Checkout failed to load. Please refresh and try again.'));
                return;
            }
            const rzp = new window.Razorpay({
                key: keyId,
                amount: amountPaise,
                currency: 'INR',
                name: window.KARTIORA_STORE_NAME || 'Kartiora Store',
                description: 'Storefront Order Payment',
                order_id: orderId,
                prefill: {
                    name: buyerName || '',
                    email: buyerEmail || '',
                    contact: buyerPhone || ''
                },
                theme: { color: getComputedStyle(document.documentElement).getPropertyValue('--gv-blue').trim() || '#003B95' },
                modal: {
                    ondismiss: () => reject(new Error('Payment cancelled. Order was not placed.'))
                },
                handler: async (response) => {
                    try {
                        const vResp = await fetch('/api/order-payment/verify', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({
                                intent_id: intentId,
                                razorpay_order_id: response.razorpay_order_id,
                                razorpay_payment_id: response.razorpay_payment_id,
                                razorpay_signature: response.razorpay_signature
                            })
                        });
                        const vData = await vResp.json();
                        if (!vResp.ok || !vData.ok) {
                            reject(new Error(vData.error || 'Payment verification failed.'));
                            return;
                        }
                        resolve(vData);
                    } catch (err) {
                        reject(new Error('Could not verify Razorpay payment.'));
                    }
                }
            });
            rzp.on('payment.failed', (resp) => {
                reject(new Error(resp?.error?.description || 'Razorpay payment failed.'));
            });
            rzp.open();
        });
    }

    function openDemoPaymentPrompt({ amount, method, intentId, csrfToken }) {
        return new Promise((resolve, reject) => {
            const existing = document.getElementById('kartioraDemoPayOverlay');
            if (existing) existing.remove();

            const overlay = document.createElement('div');
            overlay.id = 'kartioraDemoPayOverlay';
            overlay.style.cssText = 'position:fixed;inset:0;z-index:2050;background:rgba(15,23,42,.68);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:16px;';

            const isCard = method === 'card';
            const amtFormatted = '₹' + Number(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

            overlay.innerHTML = `
                <div style="background:#fff;border-radius:20px;max-width:400px;width:100%;padding:22px;box-shadow:0 24px 60px rgba(15,23,42,.28);font-family:inherit;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold" style="font-size:1rem;color:#0F172A;"><i class="bi bi-shield-lock-fill text-success me-1"></i>Secure Payment</span>
                        <span class="badge rounded-pill" style="background:#FFF2E6;color:#C2410C;font-size:0.68rem;">Demo · Razorpay Ready</span>
                    </div>
                    <div class="p-3 rounded-3 mb-3 text-center" style="background:#F4F7FC;border:1px solid #DCE5F4;">
                        <div class="text-muted" style="font-size:0.74rem;">Total Payable (Server Verified)</div>
                        <div class="fw-bold fs-4" style="color:var(--gv-blue,#003B95);">${amtFormatted}</div>
                    </div>
                    <div id="demoPayErr" class="alert alert-danger py-2 px-3 small d-none mb-2"></div>
                    ${isCard ? `
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">Test Card Number</label>
                            <input type="text" id="demoPayCard" class="form-control form-control-sm font-monospace" value="4242 4242 4242 4242" placeholder="4242 4242 4242 4242">
                            <div class="form-text" style="font-size:0.7rem;">Use 4000 0000 0000 0002 to test a declined payment.</div>
                        </div>
                    ` : `
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">UPI ID (${method.toUpperCase()})</label>
                            <input type="text" id="demoPayUpi" class="form-control form-control-sm" value="buyer@upi" placeholder="yourname@okaxis">
                        </div>
                    `}
                    <button type="button" id="demoPayConfirmBtn" class="btn btn-primary w-100 rounded-pill fw-bold mb-2" style="background:var(--gv-blue,#003B95);border:0;">
                        Pay ${amtFormatted} Now
                    </button>
                    <button type="button" id="demoPayCancelBtn" class="btn btn-sm btn-light w-100 rounded-pill text-muted">
                        Cancel Payment
                    </button>
                </div>
            `;
            document.body.appendChild(overlay);

            const errEl = overlay.querySelector('#demoPayErr');
            const payBtn = overlay.querySelector('#demoPayConfirmBtn');
            const cancelBtn = overlay.querySelector('#demoPayCancelBtn');

            cancelBtn.addEventListener('click', () => {
                showCancelledState(overlay, 'Order Cancelled', 'Payment was cancelled. Your order was not placed.', () => {
                    overlay.remove();
                    reject(new Error('Payment cancelled. Order was not placed.'));
                });
            });

            payBtn.addEventListener('click', async () => {
                payBtn.disabled = true;
                payBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying Payment...';
                errEl.classList.add('d-none');
                try {
                    const vResp = await fetch('/api/order-payment/verify', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({
                            intent_id: intentId,
                            card_number: overlay.querySelector('#demoPayCard')?.value || '',
                            upi_id: overlay.querySelector('#demoPayUpi')?.value || ''
                        })
                    });
                    const vData = await vResp.json();
                    if (!vResp.ok || !vData.ok) {
                        throw new Error(vData.error || 'Payment declined.');
                    }
                    overlay.remove();
                    resolve(vData);
                } catch (err) {
                    errEl.textContent = err.message || 'Payment failed.';
                    errEl.classList.remove('d-none');
                    payBtn.disabled = false;
                    payBtn.textContent = 'Pay ' + amtFormatted + ' Now';
                }
            });
        });
    }

    function showCancelledState(overlay, title, subtitle, onDone) {
        const card = overlay.firstElementChild;
        if (!card) { onDone(); return; }
        card.innerHTML = `
            <div class="text-center py-2">
                <div class="kf-cancel-shake d-inline-flex align-items-center justify-content-center mb-2">
                    <svg width="68" height="68" viewBox="0 0 56 56" fill="none" aria-hidden="true">
                        <circle cx="28" cy="28" r="25" fill="#FEF2F2"/>
                        <circle class="kf-circle-err" cx="28" cy="28" r="25" stroke="#EF4444" stroke-width="3" stroke-linecap="round"/>
                        <path class="kf-x-err" d="M20 20L36 36M36 20L20 36" stroke="#DC2626" stroke-width="3.5" stroke-linecap="round"/>
                    </svg>
                </div>
                <h6 class="fw-bold mb-1" style="color:#991B1B;">${title}</h6>
                <p class="small text-muted mb-3">${subtitle}</p>
                <button type="button" id="kfCancelCloseBtn" class="btn btn-sm btn-outline-danger rounded-pill px-4 fw-semibold">
                    Back to Checkout
                </button>
            </div>
        `;
        card.querySelector('#kfCancelCloseBtn')?.addEventListener('click', onDone);
    }

    // Quick View Modal
    const qvModalEl = document.getElementById('quickViewModal');
    const qvModal = qvModalEl ? new bootstrap.Modal(qvModalEl) : null;
    let qvProductId = null;

    document.querySelectorAll('.quick-view-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = products.find((item) => item.id === Number(btn.dataset.id));
            if (!p || !qvModal) return;
            qvProductId = p.id;
            document.getElementById('qvImage').src = p.image;
            document.getElementById('qvCategory').textContent = p.category;
            document.getElementById('qvTitle').textContent = p.name;
            document.getElementById('qvPrice').textContent = formatPrice(p.price);
            const qvOrig = document.getElementById('qvOriginalPrice');
            const qvBadge = document.getElementById('qvDiscountBadge');
            if (qvOrig && qvBadge) {
                if (p.original_price && p.original_price > p.price) {
                    const pct = Math.round(((p.original_price - p.price) / p.original_price) * 100);
                    qvOrig.textContent = formatPrice(p.original_price);
                    qvOrig.classList.remove('d-none');
                    qvBadge.textContent = `${pct}% OFF`;
                    qvBadge.classList.remove('d-none');
                } else {
                    qvOrig.classList.add('d-none');
                    qvBadge.classList.add('d-none');
                }
            }
            document.getElementById('qvRating').textContent = `${p.rating} (${p.reviews} reviews)`;
            document.getElementById('qvDesc').textContent = p.description;
            document.getElementById('qvStock').textContent = `${p.stock} in stock — ships from seller`;
            qvModal.show();
        });
    });

    const qvAddBtn = document.getElementById('qvAddBtn');
    if (qvAddBtn) {
        qvAddBtn.addEventListener('click', () => {
            if (qvProductId) {
                addToCart(qvProductId, 1);
                qvModal.hide();
                const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('cartDrawer'));
                offcanvas.show();
            }
        });
    }

    // Share store button
    const shareBtn = document.getElementById('shareStoreBtn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(window.location.href);
                shareBtn.innerHTML = '<i class="bi bi-check2 me-1 text-success"></i>Copied!';
                setTimeout(() => {
                    shareBtn.innerHTML = '<i class="bi bi-share me-1 text-gv-blue"></i>Share Store';
                }, 1500);
            } catch {
                alert('Store link: ' + window.location.href);
            }
        });
    }

    renderCart();
})();

// WISHLIST (Per-Store Heart Toggle in localStorage)
(() => {
    const wishSlug = window.KARTIORA_STORE_SLUG || 'default';
    const wishKey  = 'kartiora_wishlist_' + wishSlug;
    const wishSet  = new Set();
    try {
        const saved = JSON.parse(localStorage.getItem(wishKey) || '[]');
        if (Array.isArray(saved)) saved.forEach(id => wishSet.add(Number(id)));
    } catch (e) {}

    function syncWishlistUI() {
        document.querySelectorAll('[data-wish-id]').forEach(btn => {
            const id = Number(btn.dataset.wishId);
            const on = wishSet.has(id);
            btn.classList.toggle('is-wished', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            const ic = btn.querySelector('i');
            if (ic) {
                ic.classList.toggle('bi-heart-fill', on);
                ic.classList.toggle('bi-heart', !on);
            }
        });
        document.querySelectorAll('[data-wish-count]').forEach(el => {
            el.textContent = String(wishSet.size);
            el.classList.toggle('d-none', wishSet.size === 0);
        });
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-wish-id]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        const id = Number(btn.dataset.wishId);
        if (!id) return;
        if (wishSet.has(id)) wishSet.delete(id);
        else wishSet.add(id);
        try { localStorage.setItem(wishKey, JSON.stringify(Array.from(wishSet))); } catch (err) {}
        syncWishlistUI();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncWishlistUI);
    } else {
        syncWishlistUI();
    }
})();
