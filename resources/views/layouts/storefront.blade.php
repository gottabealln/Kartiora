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
            : (in_array($vendor['ui_theme'] ?? 'classic', ['classic', 'editorial', 'boutique'], true) ? $vendor['ui_theme'] : 'classic');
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
</body>
</html>
