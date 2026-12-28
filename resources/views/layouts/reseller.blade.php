<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php $resellerFavicon = !empty($reseller['favicon_path']) ? assetUrl($reseller['favicon_path'], '/') : null; @endphp
    @if ($resellerFavicon)
    <link rel="icon" href="{{ $resellerFavicon }}">
    @else
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    @endif
    <title>{{ $reseller['business_name'] }} — Channel Partner Console</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/sadm.css?v=20261207b" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style id="resellerDynamicPalette">
        :root {
            --sa-primary: {{ $palette['primary'] }};
            --sa-primary-dark: {{ $palette['primary_dark'] }};
            --sa-primary-soft: {{ $palette['primary_soft'] }};
            --sa-accent: {{ $palette['accent'] }};
            --sa-accent-hover: {{ $palette['accent_hover'] }};
            --sa-accent-soft: {{ $palette['accent_soft'] }};
            --sa-ink: {{ $palette['ink'] }};
            --sa-bg: {{ $palette['canvas_bg'] }};
        }
        .sa-shell { display: flex !important; flex-direction: row !important; min-height: 100vh; width: 100%; }
        .sa-sidebar { width: 264px; flex: 0 0 264px; overflow: hidden; }
        .sa-sidebar-header { overflow: hidden; max-width: 100%; }
        .sa-content-wrap { flex: 1 1 auto !important; min-width: 0 !important; display: flex; flex-direction: column; }
        .text-primary { color: var(--sa-primary) !important; }
        .btn-outline-primary { color: var(--sa-primary) !important; border-color: var(--sa-primary) !important; }
        .btn-outline-primary:hover { background: var(--sa-primary) !important; color: #fff !important; }
        .rs-logo-dropzone {
            border: 2px dashed var(--sa-border);
            border-radius: 16px;
            background: var(--sa-bg);
            padding: 1.25rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.18s ease, background 0.18s ease;
        }
        .rs-logo-dropzone:hover { border-color: var(--sa-primary); background: var(--sa-primary-soft); }
    </style>
    @stack('head')
</head>
<body>
    @if(!empty($isImpersonatingReseller))
        <div class="py-2 px-3" style="background:var(--sa-ink);color:#fff;position:relative;z-index:1060;">
            <div class="container-xl d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                    <span class="badge rounded-pill me-2" style="background:var(--sa-accent);color:#fff;">Super Admin Support Mode</span>
                    Impersonating Channel Partner: <strong>{{ $reseller['business_name'] }}</strong> ({{ $reseller['reseller_code'] }})
                </div>
                <a href="/sadm012/resellers?exit_impersonate_reseller=1" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Super Admin
                </a>
            </div>
        </div>
    @endif

    <div class="sa-sidebar-backdrop" id="saSidebarBackdrop"></div>

    <div class="sa-shell">
    <!-- LEFT SIDEBAR NAVIGATION (Identical Architecture to Super Admin Panel) -->
    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-header gap-2 justify-content-between">
            <a href="/cptr/overview" class="sa-brand text-decoration-none flex-shrink-0" style="overflow:visible;">
                @if($currLogoUrl)
                    <img src="{{ $currLogoUrl }}" alt="{{ $reseller['business_name'] }}" id="sidebarBrandLogo" style="height:26px;max-width:128px;object-fit:contain;display:block;">
                @else
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:26px;width:auto;max-width:128px;object-fit:contain;display:block;">
                @endif
            </a>
            <span class="sa-role-badge flex-shrink-0 font-monospace" style="font-size:0.7rem;padding:0.22rem 0.6rem;letter-spacing:0.03em;">{{ $reseller['reseller_code'] ?: 'PARTNER' }}</span>
            <button type="button" class="btn btn-sm btn-light border d-lg-none flex-shrink-0" id="closeSidebarBtn" aria-label="Close Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sa-sidebar-nav">
            <div class="sa-nav-section-label">Workspace</div>
            <a href="/cptr/overview" class="sa-nav-link {{ $tab === 'overview' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Overview &amp; Earnings</span>
            </a>
            <a href="/cptr/targets" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-bullseye"></i> Targets &amp; Analytics</span>
            </a>
            <a href="/cptr/set-targets" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-sliders2-vertical"></i> Set Targets</span>
            </a>
            <a href="/cptr/performance" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-trophy-fill"></i> Performance</span>
            </a>
            <a href="/cptr/network" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-diagram-3-fill"></i> My Network &amp; Invites</span>
            </a>
            <a href="/cptr/customers" class="sa-nav-link {{ $tab === 'customers' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-people-fill"></i> My Customers</span>
                <span class="sa-nav-badge">{{ $totalCustomers }}</span>
            </a>
            <a href="/cptr/accounting" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-journal-bookmark-fill"></i> Accounting Portal</span>
            </a>
            <a href="/cptr/kyc" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-person-vcard-fill"></i> KYC &amp; Bank Details</span>
            </a>
            <a href="#" class="sa-nav-link" data-bs-toggle="modal" data-bs-target="#partnerChangePwdModal">
                <span class="sa-nav-left"><i class="bi bi-key-fill"></i> Change Password (OTP)</span>
            </a>
            <a href="/cptr/pricing" class="sa-nav-link {{ $tab === 'pricing' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-tags-fill"></i> Pricing Plans</span>
            </a>
            <a href="/cptr/support" class="sa-nav-link {{ $tab === 'support' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-chat-left-text-fill"></i> Support Messages</span>
                @if($unreadClientTotal > 0)
                    <span class="sa-nav-badge is-alert">{{ $unreadClientTotal }}</span>
                @endif
            </a>

            <div class="sa-nav-section-label mt-2">Brand &amp; Growth</div>
            <a href="/cptr/brand" class="sa-nav-link {{ $tab === 'brand' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-palette-fill"></i> Brand, Logo &amp; Domain</span>
            </a>
            <a href="/cptr/marketing" class="sa-nav-link {{ $tab === 'marketing' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-megaphone-fill"></i> Marketing Tools</span>
            </a>
            @if(!$isStaff)
                <a href="/cptr/staff" class="sa-nav-link {{ $tab === 'staff' ? 'active' : '' }}">
                    <span class="sa-nav-left"><i class="bi bi-person-badge-fill"></i> Staff &amp; Permissions</span>
                    <span class="sa-nav-badge">{{ count($staffList) }}</span>
                </a>
            @endif

            <div class="sa-nav-section-label mt-3">Quick Links</div>
            <a href="/partner/{{ $resellerSlug }}" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-window-desktop"></i> My Branded Login Page</span>
            </a>
            <a href="/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-box-arrow-up-right"></i> Main Portal</span>
            </a>
            <a href="/pricing" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-tag"></i> Public Pricing</span>
            </a>
        </nav>

        <div class="sa-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="fw-bold small text-dark text-truncate">{{ $reseller['business_name'] }}</div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">
                        {{ $reseller['reseller_code'] }} · {{ $isStaff ? ($staffPerms['name'] ?? 'Staff') : $reseller['name'] }}
                    </div>
                </div>
                <a href="/cptr/logout" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAP -->
    <div class="sa-content-wrap">
        <!-- Mobile Top Bar -->
        <div class="sa-mobile-bar">
            <button type="button" class="btn btn-sm btn-light border rounded-3" id="openSidebarBtn" aria-label="Open Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="d-flex align-items-center gap-2 min-w-0">
                @if($currLogoUrl)
                    <img src="{{ $currLogoUrl }}" alt="" style="height:24px;max-width:110px;object-fit:contain;">
                @else
                    <span class="fw-bold small text-truncate" style="color:var(--sa-primary);">{{ $reseller['business_name'] }}</span>
                @endif
            </div>
            <a href="/cptr/customers" class="sa-btn-primary py-1 px-3" style="font-size:0.78rem;">
                <i class="bi bi-plus-lg"></i> Enroll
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
    <script>
        // Mobile Sidebar Toggle (matches Super Admin Panel)
        const sidebar  = document.getElementById('saSidebar');
        const backdrop = document.getElementById('saSidebarBackdrop');
        const openBtn  = document.getElementById('openSidebarBtn');
        const closeBtn = document.getElementById('closeSidebarBtn');
        function closeSidebar() {
            sidebar?.classList.remove('is-open');
            backdrop?.classList.remove('is-open');
        }
        openBtn?.addEventListener('click', () => {
            sidebar?.classList.add('is-open');
            backdrop?.classList.add('is-open');
        });
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
    </script>
    @include('partials.change-password-otp-modal', [
        'modalId'      => 'partnerChangePwdModal',
        'sendUrl'      => '/cptr/security/password-otp/send',
        'verifyUrl'    => '/cptr/security/password-otp/verify-change',
        'accountEmail' => $reseller['email'] ?? '',
    ])
    @stack('scripts')
</body>
</html>
