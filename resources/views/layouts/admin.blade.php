<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Store Studio — {{ $vendor['name'] ?? 'Kartiora' }}</title>
    <link rel="manifest" href="/manifest.php">
    <meta name="theme-color" content="#003B95">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/admin/assets/admin.css?v=20261207b" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    @stack('head')
</head>
<body>

    @if($isAdminDemo)
        <!-- Free Admin Dashboard Demo Preview Action Bar -->
        <div class="py-2 px-3" style="background: linear-gradient(90deg, #07193A 0%, #003B95 100%); color: #fff;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;">Admin Demo Preview</span>
                    <span>Exploring Store Studio for <strong>{{ $vendor['name'] }}</strong> — all tabs unlocked</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <a href="/store/{{ urlencode($vendor['subdomain']) }}?preview=demo" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-shop-window me-1"></i>Store Preview
                    </a>
                    <a href="/demo-builder" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-pencil me-1"></i>Edit Demo
                    </a>
                    <a href="/pricing?store={{ urlencode($vendor['name']) }}&slug={{ urlencode($vendor['subdomain']) }}" class="btn btn-sm rounded-pill px-3 fw-bold" style="background:#FF7A00;color:#fff;">
                        Publish Store Live <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    @elseif(!empty($isSuperAdminImpersonating))
        <div class="py-2 px-3" style="background: linear-gradient(90deg, #003B95 0%, #07193A 100%); color: #fff;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                    <span class="badge rounded-pill me-2" style="background:#FF7A00;color:#fff;">Super Admin Mode</span>
                    <span>Editing seller store: <strong>{{ $vendor['name'] }}</strong> ({{ $vendor['subdomain'] }}.com)</span>
                </div>
                <a href="/superadmin/overview?exit_impersonate=1" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Super Admin
                </a>
            </div>
        </div>
    @endif

    <!-- Modern Top Studio Bar (Replaces Traditional Sidebar) -->
    <header class="studio-topbar py-3">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <!-- Brand & Store Pill -->
            <div class="studio-brand-block">
                <div class="d-flex align-items-center gap-2">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora" class="studio-brand-logo flex-shrink-0">
                    <span class="badge rounded-pill flex-shrink-0" style="background:{{ $vendorPlan['badge_bg'] }};color:{{ $vendorPlan['badge_color'] }};font-size:0.68rem;">
                        {{ $vendorPlan['label'] }}
                    </span>
                </div>
                <div class="small text-muted studio-subdomain-text text-truncate" title="{{ $vendor['subdomain'] ?? '' }}.com">
                    {{ $vendor['subdomain'] ?? '' }}.com
                </div>
            </div>

            <!-- Center Pill Switcher -->
            <div class="studio-switcher">
                <a href="/admin/store{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'store' ? 'active' : '' }}">
                    <i class="bi bi-shop-window"></i>Business Profile
                </a>
                <a href="/admin/products{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'products' ? 'active' : '' }}">
                    <i class="bi bi-grid-fill"></i>Products
                    <span class="badge rounded-pill {{ $tab === 'products' ? 'bg-white text-dark' : 'bg-light text-dark' }}">{{ $productsCount }}</span>
                </a>
                <a href="/admin/categories{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'categories' ? 'active' : '' }}">
                    <i class="bi bi-folder-fill"></i>Categories
                    <span class="badge rounded-pill {{ $tab === 'categories' ? 'bg-white text-dark' : 'bg-light text-dark' }}">{{ $categoriesCount }}</span>
                </a>
                <a href="/admin/orders{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'orders' ? 'active' : '' }}">
                    <i class="bi bi-bag-check-fill"></i>Orders
                    @if($pendingOrdersCount > 0)
                        <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;">{{ $pendingOrdersCount }}</span>
                    @else
                        <span class="badge rounded-pill {{ $tab === 'orders' ? 'bg-white text-dark' : 'bg-light text-dark' }}">{{ $ordersCount }}</span>
                    @endif
                </a>
                <a href="/admin/payments{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'payments' ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i>Payments
                </a>
                <a href="/admin/loyalty{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'loyalty' ? 'active' : '' }}">
                    <i class="bi bi-award-fill"></i>Loyalty
                </a>
                @if($showAnalyticsTab)
                    <a href="/admin/analytics{{ $adminDemoParam }}"
                       class="studio-tab-btn {{ $tab === 'analytics' ? 'active' : '' }}">
                        <i class="bi bi-graph-up-arrow"></i>Analytics
                    </a>
                @endif
                <a href="/admin/notifications{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'notifications' ? 'active' : '' }}">
                    <i class="bi bi-bell-fill"></i>Alerts
                    <span class="badge rounded-pill {{ $tab === 'notifications' ? 'bg-white text-dark' : 'bg-light text-dark' }}">{{ $notificationsCount }}</span>
                </a>
                <a href="/admin/support{{ $adminDemoParam }}"
                   class="studio-tab-btn {{ $tab === 'support' ? 'active' : '' }}">
                    <i class="bi bi-chat-dots-fill"></i>Support
                    @if($unreadSupportCount > 0)
                        <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;">{{ $unreadSupportCount }}</span>
                    @endif
                </a>
            </div>

            <!-- Right Quick Actions (icon-only on mobile) -->
            <div class="studio-actions">
                <button type="button" class="studio-action-btn is-primary" id="openAddProductBtn" title="Add Product">
                    <i class="bi bi-plus-lg"></i><span>Add Product</span>
                </button>
                <button type="button" class="studio-action-btn" data-bs-toggle="modal" data-bs-target="#storeQrModal" title="Share Store QR Code">
                    <i class="bi bi-qr-code"></i><span>Store QR</span>
                </button>
                <a href="/store/{{ urlencode($vendor['subdomain'] ?? '') }}{{ $isAdminDemo ? '?preview=demo' : '' }}"
                   target="_blank" class="studio-action-btn" title="{{ $isAdminDemo ? 'Store Preview' : 'Live Store' }}">
                    <i class="bi bi-box-arrow-up-right"></i><span>{{ $isAdminDemo ? 'Store Preview' : 'Live Store' }}</span>
                </a>
                <button type="button" class="studio-action-btn d-none d-md-inline-flex" data-pwa-install title="Install Seller App">
                    <i class="bi bi-download"></i><span>Install App</span>
                </button>
                @if($isAdminDemo)
                    <a href="/login" class="studio-action-btn is-danger" title="Exit Preview">
                        <i class="bi bi-x-lg"></i><span class="d-none d-lg-inline">Exit</span>
                    </a>
                @else
                    <a href="/logout" class="studio-action-btn is-danger" title="Log out">
                        <i class="bi bi-box-arrow-right"></i><span class="d-none d-lg-inline">Log out</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="container py-4" style="max-width: 1120px;">
        <!-- Friendly Flash Toast/Banner -->
        @if($flash)
            <div class="alert alert-{{ $flash['type'] }} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                <i class="bi {{ $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} fs-5 me-2"></i>
                <div>{{ $flash['msg'] }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>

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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/pwa-install.js" data-sw="/sw.js"></script>
    @stack('scripts')
</body>
</html>
