<!DOCTYPE html>
<html lang="en">
<head>
    <base href="{{ !empty($isEditorPreview) ? '/' : appBasePath() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>@yield('title', ($vendor['name'] ?? 'Store') . ' — Kartiora Storefront')</title>
    <link rel="manifest" href="manifest.php?store={{ urlencode($vendor['subdomain'] ?? '') }}">
    <meta name="theme-color" content="{{ $vendor['theme_primary'] ?? '#003B95' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="assets/icons/icon-192.png">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Plus Jakarta Sans + Inter Fonts (Matching Login Page) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Storefront Theme -->
    <link href="assets/css/storefront.css?v=20261204d" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    {!! renderVendorThemeStyle($vendor) !!}
    <style>
        .sf-wish-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 4;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            border: 0;
            background: rgba(255, 255, 255, 0.92);
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.14);
            cursor: pointer;
            transition: transform 0.16s ease, color 0.16s ease, background 0.16s ease;
        }
        .sf-wish-btn:hover { transform: scale(1.08); color: #EF4444; background: #FFFFFF; }
        .sf-wish-btn.is-wished { color: #EF4444; background: #FFF1F2; }
    </style>
    @php
        $resolvedUiTheme = in_array(request('theme'), ['classic', 'editorial', 'boutique'], true)
            ? request('theme')
            : (in_array($vendor['ui_theme'] ?? 'classic', ['classic', 'editorial', 'boutique', 'harvest'], true) ? ($vendor['ui_theme'] ?? 'classic') : 'classic');
    @endphp
    @if($resolvedUiTheme === 'editorial')
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
        <style>
            body[data-ui-theme="editorial"] { background: #FFFFFF !important; }
            body[data-ui-theme="editorial"] nav.sticky-top {
                background: var(--gv-blue, #003B95) !important;
                border-bottom: 1px solid rgba(255,255,255,0.14) !important;
                color: #FFFFFF;
            }
            body[data-ui-theme="editorial"] nav.sticky-top a,
            body[data-ui-theme="editorial"] nav.sticky-top .text-muted,
            body[data-ui-theme="editorial"] nav.sticky-top [style*="color:var(--gv-indigo)"] {
                color: #FFFFFF !important;
            }
            body[data-ui-theme="editorial"] .store-nav-link {
                color: rgba(255,255,255,0.92) !important;
            }
            body[data-ui-theme="editorial"] .store-cart-btn {
                background: var(--gv-accent, #FF7A00) !important;
                color: #FFFFFF !important;
                border: 0 !important;
            }
            body[data-ui-theme="editorial"] .gv-eyebrow {
                color: var(--gv-blue, #003B95) !important;
            }
            body[data-ui-theme="editorial"] .cat-detail-card,
            body[data-ui-theme="editorial"] .gv-product-card,
            body[data-ui-theme="editorial"] .product-card {
                border-radius: 14px !important;
                border: 1px solid #E5E7EB !important;
                box-shadow: none !important;
            }
            body[data-ui-theme="editorial"] .gv-product-card .btn-gv-primary,
            body[data-ui-theme="editorial"] .gv-product-card .buy-now-btn {
                background: #FFFFFF !important;
                color: var(--gv-blue, #003B95) !important;
                border: 1.5px solid var(--gv-blue, #003B95) !important;
                border-radius: 8px !important;
                box-shadow: none !important;
            }
            body[data-ui-theme="editorial"] .gv-product-card .btn-gv-primary:hover,
            body[data-ui-theme="editorial"] .gv-product-card .buy-now-btn:hover {
                background: var(--gv-blue, #003B95) !important;
                color: #FFFFFF !important;
            }
        </style>
    @elseif($resolvedUiTheme === 'boutique')
        <style>
            body[data-ui-theme="boutique"] { background: #FFFFFF !important; }
            body[data-ui-theme="boutique"] nav.sticky-top {
                background: rgba(255,255,255,0.96) !important;
                border-bottom: 1px solid #E5E7EB !important;
            }
            body[data-ui-theme="boutique"] .store-cart-btn {
                background: var(--gv-lavender-soft, #EAF1FF) !important;
                color: var(--gv-blue, #003B95) !important;
                border: 0 !important;
            }
            body[data-ui-theme="boutique"] .cat-detail-card,
            body[data-ui-theme="boutique"] .gv-product-card,
            body[data-ui-theme="boutique"] .product-card {
                border-radius: 16px !important;
                border: 1px solid #E5E7EB !important;
                box-shadow: none !important;
            }
            body[data-ui-theme="boutique"] .gv-product-card .btn-gv-primary,
            body[data-ui-theme="boutique"] .gv-product-card .buy-now-btn {
                background: var(--gv-blue, #003B95) !important;
                color: #FFFFFF !important;
                border: 0 !important;
                border-radius: 12px !important;
                box-shadow: none !important;
            }
        </style>
    @endif
    @stack('head')
</head>
<body data-ui-theme="{{ $resolvedUiTheme }}">
    @yield('content')
    @if(!empty($vendor))
        @include('storefront.partials.footer')
    @endif

    <script>
        (function () {
            const origFetch = window.fetch;
            if (!origFetch) return;
            window.fetch = function (input, init) {
                init = init || {};
                const method = (init.method || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD') {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    if (token) {
                        const headers = new Headers(init.headers || {});
                        if (!headers.has('X-CSRF-TOKEN')) headers.set('X-CSRF-TOKEN', token);
                        init.headers = headers;
                    }
                }
                return origFetch(input, init);
            };
        })();
    </script>
    @stack('scripts_before_bootstrap')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @if(empty($isEditorPreview))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif
    <script src="assets/js/storefront.js?v=20261214f"></script>
    <script src="assets/js/pwa-install.js"></script>
    <script src="assets/js/store-notifications.js?v=3"></script>
    @stack('scripts')
    @if(empty($isEditorPreview) && !empty($vendor['subdomain']))
        <script src="/assets/js/live-sync.js?v=1" data-live-sync="storefront" data-live-slug="{{ $vendor['subdomain'] }}"></script>
    @endif
    @if(!empty($vendor['subdomain']))
        @php
            $ktSearchItems = [];
            if (!empty($productsJson) && is_array($productsJson)) {
                $ktSearchItems = $productsJson;
            } elseif (!empty($products) && is_array($products)) {
                foreach ($products as $sp) {
                    $ktSearchItems[] = [
                        'id'       => (int) ($sp['id'] ?? 0),
                        'name'     => (string) ($sp['name'] ?? ''),
                        'category' => (string) ($sp['category'] ?? ''),
                        'price'    => (float) ($sp['price'] ?? 0),
                        'image'    => !empty($sp['image_path']) ? assetUrl($sp['image_path']) : '',
                    ];
                }
            }
        @endphp
        <script>
        (function () {
            const slug = @json($vendor['subdomain']);
            const items = @json($ktSearchItems);
            if (!items || !items.length) return;

            const inputs = document.querySelectorAll('#hvSearchInput, #productSearch, #mobileProductSearch, input[type="search"]');
            if (!inputs.length) return;

            const esc = (s) => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

            inputs.forEach(input => {
                if (input.dataset.ktLiveSearchBound) return;
                input.dataset.ktLiveSearchBound = '1';

                const wrap = input.parentElement;
                if (wrap && getComputedStyle(wrap).position === 'static') {
                    wrap.style.position = 'relative';
                }

                const drop = document.createElement('div');
                drop.className = 'kt-live-search-dropdown';
                drop.style.cssText = 'display:none;position:absolute;top:calc(100% + 6px);left:0;right:0;min-width:280px;background:#fff;border:1px solid #E5E7EB;border-radius:14px;box-shadow:0 18px 42px rgba(15,23,42,.16);z-index:1060;max-height:380px;overflow-y:auto;';
                (wrap || document.body).appendChild(drop);

                const render = () => {
                    const q = input.value.trim().toLowerCase();
                    if (!q) { drop.style.display = 'none'; drop.innerHTML = ''; return; }

                    const matches = items.filter(p =>
                        (p.name || '').toLowerCase().includes(q) ||
                        (p.category || '').toLowerCase().includes(q) ||
                        (p.description || '').toLowerCase().includes(q)
                    ).slice(0, 8);

                    if (!matches.length) {
                        drop.innerHTML = '<div style="padding:16px;text-align:center;color:#6B7280;font-size:0.86rem;">No products found for "<strong>' + esc(input.value.trim()) + '</strong>"</div>';
                        drop.style.display = 'block';
                        return;
                    }

                    let html = matches.map(p => {
                        const url = '/store/' + encodeURIComponent(slug) + '/product/' + encodeURIComponent(p.id);
                        const img = p.image || 'https://placehold.co/80x80/F3F4F6/6B7280?text=Item';
                        const price = '₹' + Math.round(Number(p.price || 0)).toLocaleString('en-IN');
                        return '<a href="' + url + '" style="display:flex;align-items:center;gap:12px;padding:10px 14px;text-decoration:none;color:#111827;border-bottom:1px solid #F3F4F6;" onmouseover="this.style.background=\'#F9FAFB\'" onmouseout="this.style.background=\'#fff\'">'
                            + '<img src="' + esc(img) + '" alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover;flex-shrink:0;background:#F3F4F6;">'
                            + '<div style="min-width:0;flex:1;">'
                            + '<div style="font-weight:700;font-size:0.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(p.name) + '</div>'
                            + '<div style="font-size:0.75rem;color:#6B7280;">' + esc(p.category || 'Product') + '</div>'
                            + '</div>'
                            + '<div style="font-weight:800;font-size:0.9rem;color:var(--gv-blue,#003B95);flex-shrink:0;">' + price + '</div>'
                            + '</a>';
                    }).join('');

                    html += '<a href="/store/' + encodeURIComponent(slug) + '/search?q=' + encodeURIComponent(input.value.trim()) + '" style="display:block;padding:10px 14px;text-align:center;font-size:0.82rem;font-weight:700;color:var(--gv-blue,#003B95);text-decoration:none;background:#F8FAFC;">View all results for "' + esc(input.value.trim()) + '" →</a>';

                    drop.innerHTML = html;
                    drop.style.display = 'block';
                };

                input.addEventListener('input', render);
                input.addEventListener('focus', render);
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') { drop.style.display = 'none'; }
                    if (e.key === 'Enter' && input.value.trim()) {
                        e.preventDefault();
                        window.location.href = '/store/' + encodeURIComponent(slug) + '/search?q=' + encodeURIComponent(input.value.trim());
                    }
                });
                document.addEventListener('click', (e) => {
                    if (!wrap.contains(e.target)) drop.style.display = 'none';
                });
            });
        })();
        </script>
    @endif

    <!-- Live Buyer UPI Approval / Flagged Popup Dialog -->
    <div class="modal fade" id="buyerUpiStatusModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden;">
                <div class="modal-body p-4 text-center">
                    <div id="buIconWrap" class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                         style="width:58px;height:58px;border-radius:50%;font-size:1.7rem;"></div>
                    <h5 class="fw-bold mb-2" id="buTitle">Order Update</h5>
                    <p class="small text-muted mb-3" id="buBody"></p>
                    <div id="buResubmitWrap" class="d-none text-start mb-3">
                        <label class="form-label small fw-bold mb-1">Re-enter Correct UTR / Transaction ID <span class="text-danger">*</span></label>
                        <input type="text" id="buNewUtr" class="form-control form-control-sm mb-2" placeholder="Enter exact 12-digit UTR number">
                        <div id="buErr" class="text-danger small d-none mb-2"></div>
                        <button type="button" id="buResubmitBtn" class="btn btn-warning w-100 rounded-pill fw-bold py-2">Submit Updated UTR</button>
                    </div>
                    <a id="buInvoiceBtn" href="#" target="_blank" class="btn btn-outline-primary w-100 rounded-pill fw-semibold py-2 mb-2 d-none">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice
                    </a>
                    <button type="button" id="buCloseBtn" class="btn btn-primary w-100 rounded-pill fw-semibold py-2" data-bs-dismiss="modal">Got it</button>
                </div>
            </div>
        </div>
    </div>
    <script>
    (function () {
        const modalEl = document.getElementById('buyerUpiStatusModal');
        if (!modalEl || typeof bootstrap === 'undefined') return;
        let currentOrder = null;
        let busy = false;
        const modal = new bootstrap.Modal(modalEl);

        async function checkUpiAlerts() {
            if (busy || modalEl.classList.contains('show')) return;
            let codes = [];
            try { codes = JSON.parse(localStorage.getItem('kt_recent_orders') || '[]'); } catch (_) {}
            const qs = codes.length ? ('?order_codes=' + encodeURIComponent(codes.join(','))) : '';
            try {
                busy = true;
                const r = await fetch('/api/buyer-upi-alerts' + qs, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                const data = await r.json();
                const alert = (data.alerts || [])[0];
                if (!alert) return;
                currentOrder = alert;
                const icon = document.getElementById('buIconWrap');
                const title = document.getElementById('buTitle');
                const body = document.getElementById('buBody');
                const resub = document.getElementById('buResubmitWrap');
                const invBtn = document.getElementById('buInvoiceBtn');
                const closeBtn = document.getElementById('buCloseBtn');

                if (alert.upi_approval_status === 'approved') {
                    icon.style.background = '#ECFDF5'; icon.style.color = '#047857';
                    icon.innerHTML = '<i class="bi bi-check-circle-fill"></i>';
                    title.textContent = 'Your Order Is Confirmed!';
                    body.textContent = 'Order ' + alert.order_code + ' (₹' + Number(alert.total_amount).toLocaleString('en-IN') + ') payment has been verified and approved. Your order is now confirmed!';
                    resub.classList.add('d-none');
                    if (invBtn) {
                        if (alert.invoice_url) {
                            invBtn.href = alert.invoice_url;
                            invBtn.classList.remove('d-none');
                        } else {
                            invBtn.classList.add('d-none');
                        }
                    }
                    closeBtn.textContent = 'Awesome, Got it!';
                    closeBtn.className = 'btn btn-success w-100 rounded-pill fw-semibold py-2';
                    if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
                        try { new Notification('Your Order Is Confirmed!', { body: 'Order ' + alert.order_code + ' has been approved by the seller.' }); } catch (_) {}
                    }
                } else {
                    icon.style.background = '#FEF2F2'; icon.style.color = '#B91C1C';
                    icon.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i>';
                    title.textContent = 'Re-submit Your Transaction ID';
                    body.textContent = 'Order ' + alert.order_code + ' was flagged by the seller. ' + (alert.upi_flag_note || 'Please double-check and re-submit your 12-digit UPI Transaction Number / UTR.');
                    resub.classList.remove('d-none');
                    if (invBtn) invBtn.classList.add('d-none');
                    document.getElementById('buNewUtr').value = '';
                    document.getElementById('buErr').classList.add('d-none');
                    closeBtn.textContent = 'I\'ll do it later';
                    closeBtn.className = 'btn btn-light w-100 rounded-pill fw-semibold py-2 mt-2';
                    if (typeof Notification !== 'undefined' && Notification.permission === 'granted') {
                        try { new Notification('Re-submit Your Transaction ID', { body: 'Order ' + alert.order_code + ' needs a valid UPI UTR / Transaction ID.' }); } catch (_) {}
                    }
                }
                window.dispatchEvent(new CustomEvent('kt-upi-status-update', { detail: alert }));
                modal.show();
            } catch (_) {} finally {
                busy = false;
            }
        }

        document.getElementById('buCloseBtn')?.addEventListener('click', async () => {
            if (!currentOrder) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                await fetch('/api/buyer-upi-ack', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ order_code: currentOrder.order_code })
                });
            } catch (_) {}
            currentOrder = null;
        });

        document.getElementById('buResubmitBtn')?.addEventListener('click', async () => {
            if (!currentOrder) return;
            const utr = document.getElementById('buNewUtr').value.trim();
            const err = document.getElementById('buErr');
            if (utr.length < 6) {
                err.textContent = 'Please enter a valid UTR / Transaction ID (min 6 characters).';
                err.classList.remove('d-none');
                return;
            }
            err.classList.add('d-none');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                const r = await fetch('/api/buyer-upi-resubmit', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ order_code: currentOrder.order_code, upi_utr: utr })
                });
                const d = await r.json();
                if (!r.ok || !d.ok) {
                    err.textContent = d.error || 'Could not update UTR.';
                    err.classList.remove('d-none');
                    return;
                }
                modal.hide();
                currentOrder = null;
                alert(d.msg || 'Updated UTR submitted!');
            } catch (_) {
                err.textContent = 'Network error. Please try again.';
                err.classList.remove('d-none');
            }
        });

        checkUpiAlerts();
        setInterval(checkUpiAlerts, 8000);
    })();
    </script>
</body>
</html>
