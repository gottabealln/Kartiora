<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Super Admin Console â€” Kartiora Platform</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/superadmin/assets/superadmin.css" rel="stylesheet">
    @stack('head')
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>

<div class="sa-shell">
    <!-- Mobile Backdrop -->
    <div class="sa-sidebar-backdrop" id="saSidebarBackdrop"></div>

    <!-- DEDICATED SIDEBAR NAVIGATION -->
    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-header">
            <a href="/superadmin/overview" class="sa-brand">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:26px;width:auto;display:block;">
                <span class="sa-role-badge">Owner</span>
            </a>
            <button type="button" class="btn btn-sm btn-light border d-lg-none" id="closeSidebarBtn" aria-label="Close Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sa-sidebar-nav">
            <div class="sa-nav-section-label">Platform</div>
            <a href="/superadmin/overview" class="sa-nav-link {{ $section === 'overview' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Overview &amp; Analytics</span>
            </a>
            <a href="/superadmin/sellers" class="sa-nav-link {{ $section === 'sellers' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-shop-window"></i> All Sellers</span>
                <span class="sa-nav-badge">{{ $totalSellers }}</span>
            </a>
            <a href="/superadmin/onboard" class="sa-nav-link {{ $section === 'onboard' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-person-plus-fill"></i> Onboard Seller</span>
            </a>

            <div class="sa-nav-section-label mt-2">Channel Partner Network</div>
            <a href="/superadmin/resellers" class="sa-nav-link {{ $section === 'resellers' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-diagram-3-fill"></i> Channel Partners &amp; Hierarchy</span>
                <span class="sa-nav-badge">{{ $resellerCountSA }}</span>
            </a>
            <a href="/superadmin/wallets" class="sa-nav-link {{ $section === 'wallets' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-cash-coin"></i> Wallets &amp; Rules</span>
            </a>

            <div class="sa-nav-section-label mt-2">Monetization</div>
            <a href="/superadmin/payments" class="sa-nav-link {{ $section === 'payments' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-wallet2"></i> Payments &amp; Reviews</span>
                <span class="sa-nav-badge">{{ $platformPaymentsCount }}</span>
            </a>
            <a href="/superadmin/pricing" class="sa-nav-link {{ $section === 'pricing' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-tags-fill"></i> Pricing &amp; Offers</span>
            </a>

            <div class="sa-nav-section-label mt-2">Operations</div>
            <a href="/superadmin/messages" class="sa-nav-link {{ $section === 'messages' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-chat-left-text-fill"></i> Support Messages</span>
                @if($totalUnreadMsgs > 0)
                    <span class="sa-nav-badge is-alert">{{ $totalUnreadMsgs }}</span>
                @endif
            </a>
            <a href="/superadmin/activity" class="sa-nav-link {{ $section === 'activity' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-clock-history"></i> Seller Activity</span>
            </a>

            <div class="sa-nav-section-label mt-3">Quick Links</div>
            <a href="/pricing" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-box-arrow-up-right"></i> Public Pricing Page</span>
            </a>
            <a href="/reseller/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-diagram-3"></i> Channel Partner Portal</span>
            </a>
            <a href="/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-person-badge"></i> Seller Portal</span>
            </a>
        </nav>

        <div class="sa-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="fw-bold small text-dark text-truncate">Super Admin</div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">{{ $superAdminEmail }}</div>
                </div>
                <a href="/superadmin/logout" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="sa-content-wrap">
        <!-- Mobile Top Bar -->
        <div class="sa-mobile-bar">
            <button type="button" class="btn btn-sm btn-light border rounded-3" id="openSidebarBtn">
                <i class="bi bi-list fs-5"></i>
            </button>
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:26px;width:auto;display:block;">
            <a href="/superadmin/onboard" class="sa-btn-primary py-1 px-3" style="font-size:0.78rem;">
                <i class="bi bi-plus-lg"></i> Onboard
            </a>
        </div>

        <main class="sa-main px-3 px-lg-4">
            <div class="container-xl px-0">
                @if($flash)
                    <div class="alert alert-{{ $flash['type'] === 'danger' ? 'danger' : 'success' }} alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4 d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-{{ $flash['type'] === 'danger' ? 'exclamation-triangle-fill' : 'check-circle-fill' }}"></i>
                        <span>{{ $flash['msg'] }}</span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    // Mobile Sidebar Drawer Toggle
    const saSidebar  = document.getElementById('saSidebar');
    const saBackdrop = document.getElementById('saSidebarBackdrop');
    document.getElementById('openSidebarBtn')?.addEventListener('click', () => {
        saSidebar.classList.add('is-open');
        saBackdrop.classList.add('is-open');
    });
    function closeSidebar() {
        saSidebar.classList.remove('is-open');
        saBackdrop.classList.remove('is-open');
    }
    document.getElementById('closeSidebarBtn')?.addEventListener('click', closeSidebar);
    saBackdrop?.addEventListener('click', closeSidebar);
</script>
@stack('scripts')
</body>
</html>
