<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <base href="{{ appBasePath() }}">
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
    @stack('head')
</head>
<body>
    @yield('content')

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
    <script src="assets/js/storefront.js"></script>
    <script src="assets/js/pwa-install.js"></script>
    <script src="assets/js/store-notifications.js?v=3"></script>
    @stack('scripts')
</body>
</html>
