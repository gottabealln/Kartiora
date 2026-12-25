<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>@yield('title', 'Accounting Portal — ' . $partner->reseller_code)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/superadmin/assets/superadmin.css?v=20261207b" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        :root {
            --acc-primary: #003B95;
            --acc-accent: #FF7A00;
            --acc-ink: #0F172A;
            --acc-bg: #F4F7FC;
        }
        body { background: var(--acc-bg); color: var(--acc-ink); font-family: 'Inter', system-ui, sans-serif; }
        .acc-shell { display: flex; min-height: 100vh; width: 100%; }
        .acc-sidebar {
            width: 268px; flex: 0 0 268px; background: #fff;
            border-right: 1px solid #E2E8F0; display: flex; flex-direction: column;
            position: sticky; top: 0; height: 100vh; z-index: 1040;
            transition: transform 0.22s ease;
        }
        .acc-sidebar-nav { flex: 1; overflow-y: auto; padding: 12px; }
        .acc-content-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .acc-topbar {
            background: #fff; border-bottom: 1px solid #E2E8F0;
            padding: 10px 24px; position: sticky; top: 0; z-index: 1030;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .acc-main { flex: 1; padding: 22px 26px; max-width: 1400px; width: 100%; margin: 0 auto; }
        .acc-card {
            background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .acc-btn-orange {
            background: var(--acc-accent); color: #fff; border: 1px solid var(--acc-accent);
            border-radius: 999px; font-weight: 600; font-size: 0.82rem; padding: 0.44rem 0.95rem;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
        }
        .acc-btn-orange:hover { background: #E56A00; color: #fff; }
        .acc-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
            z-index: 1035; backdrop-filter: blur(2px);
        }
        .acc-backdrop.show { display: block; }
        @media (max-width: 991.98px) {
            .acc-sidebar {
                position: fixed; top: 0; left: 0; bottom: 0; height: 100vh;
                transform: translateX(-100%); box-shadow: 0 12px 36px rgba(15, 23, 42, 0.18);
            }
            .acc-sidebar.open { transform: translateX(0); }
            .acc-topbar { padding: 10px 14px; }
            .acc-main { padding: 14px 12px 5.25rem; }
        }
    </style>
</head>
<body>
@if(session('superadmin_auth') && session('superadmin_impersonating_reseller_id'))
<div class="text-white py-2 px-3" style="background:linear-gradient(90deg,#0F172A,#1E3A8A);">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>
            <strong>Super Admin View:</strong> Viewing Accounting Portal for <strong>{{ $partner->name }}</strong> ({{ $partner->reseller_code }})
        </div>
        <div class="d-flex gap-2">
            <a href="/reseller/overview" class="btn btn-sm btn-outline-light rounded-pill py-0 px-3">Partner Console</a>
            <a href="/superadmin/hierarchy/stop-impersonate" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill py-0 px-3">← Back to Super Admin</a>
        </div>
    </div>
</div>
@endif

<div class="acc-backdrop" id="paccBackdrop"></div>

<div class="acc-shell">
    <aside class="acc-sidebar" id="paccSidebar">
        <div class="px-3 py-3 border-bottom d-flex align-items-center justify-content-between gap-2">
            <a href="{{ $base_path }}" class="d-flex align-items-center gap-2 text-decoration-none flex-shrink-0">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:24px;width:auto;max-width:124px;object-fit:contain;display:block;">
                <span class="fw-bold small text-dark">Books</span>
            </a>
            <div class="d-flex align-items-center gap-1">
                <span class="sa-role-badge font-monospace" style="font-size:0.68rem;padding:0.2rem 0.55rem;">{{ $partner->reseller_code ?: 'PARTNER' }}</span>
                <button type="button" class="btn btn-sm btn-light border d-lg-none" id="paccCloseBtn"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>

        <nav class="acc-sidebar-nav">
            <div class="sa-nav-section-label">Accounting</div>
            <a href="{{ $base_path }}" class="sa-nav-link {{ ($activeNav ?? '') === 'dashboard' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Financial Overview</span>
            </a>
            <a href="{{ $base_path }}/commissions" class="sa-nav-link {{ ($activeNav ?? '') === 'commissions' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-graph-up-arrow"></i> Sales &amp; Commissions</span>
            </a>
            <a href="{{ $base_path }}/payouts" class="sa-nav-link {{ ($activeNav ?? '') === 'payouts' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-bank2"></i> Payouts &amp; Settlements</span>
            </a>
            <a href="{{ $base_path }}/expenses" class="sa-nav-link {{ ($activeNav ?? '') === 'expenses' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-cash-stack"></i> My Expenses</span>
            </a>
            <a href="{{ $base_path }}/statement" class="sa-nav-link {{ ($activeNav ?? '') === 'statement' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Statement &amp; Tax</span>
            </a>

            <div class="sa-nav-section-label mt-3">Partner Workspace</div>
            <a href="/reseller/overview" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-arrow-left-circle"></i> Back to Partner Console</span>
            </a>
            <a href="/reseller/targets" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-bullseye"></i> Targets &amp; Analytics</span>
            </a>
        </nav>

        <div class="p-3 border-top bg-light bg-opacity-50 d-flex align-items-center justify-content-between gap-2">
            <div class="min-w-0">
                <div class="fw-bold small text-truncate">{{ $partner->business_name ?: $partner->name }}</div>
                <div class="text-muted text-truncate font-monospace" style="font-size:0.72rem;">{{ $partner->reseller_code }} · {{ $share_pct }}% Share</div>
            </div>
            <a href="/reseller/logout" class="btn btn-sm btn-outline-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;" title="Sign Out">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </aside>

    <div class="acc-content-wrap">
        <header class="acc-topbar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-light border d-lg-none" id="paccOpenBtn"><i class="bi bi-list fs-5"></i></button>
                <span class="fw-semibold small text-muted">{{ $partner->business_name ?: $partner->name }} · FY {{ date('Y') }}–{{ date('y') + 1 }} (INR)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ $base_path }}/expenses" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                    <i class="bi bi-plus-lg me-1"></i>Record Expense
                </a>
                <a href="{{ $base_path }}/statement?format=csv" class="btn btn-sm btn-light border rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-download"></i> Statement CSV
                </a>
            </div>
        </header>

        <main class="acc-main">
            @if(session('pacc_flash'))
                <div class="alert alert-{{ session('pacc_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('pacc_flash.msg') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<nav class="sa-mobile-bottom-nav" aria-label="Accounting Mobile Navigation">
    <a href="{{ $base_path }}" class="{{ ($activeNav ?? '') === 'dashboard' ? 'active' : '' }}"><i class="bi bi-grid-1x2-fill"></i><span>Overview</span></a>
    <a href="{{ $base_path }}/commissions" class="{{ ($activeNav ?? '') === 'commissions' ? 'active' : '' }}"><i class="bi bi-graph-up-arrow"></i><span>Sales</span></a>
    <a href="{{ $base_path }}/payouts" class="{{ ($activeNav ?? '') === 'payouts' ? 'active' : '' }}"><i class="bi bi-bank2"></i><span>Payouts</span></a>
    <a href="{{ $base_path }}/expenses" class="{{ ($activeNav ?? '') === 'expenses' ? 'active' : '' }}"><i class="bi bi-cash-stack"></i><span>Expenses</span></a>
    <a href="{{ $base_path }}/statement" class="{{ ($activeNav ?? '') === 'statement' ? 'active' : '' }}"><i class="bi bi-file-earmark-spreadsheet-fill"></i><span>Statement</span></a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sb = document.getElementById('paccSidebar');
    const bd = document.getElementById('paccBackdrop');
    document.getElementById('paccOpenBtn')?.addEventListener('click', () => { sb.classList.add('open'); bd.classList.add('show'); });
    const closeSb = () => { sb.classList.remove('open'); bd.classList.remove('show'); };
    document.getElementById('paccCloseBtn')?.addEventListener('click', closeSb);
    bd?.addEventListener('click', closeSb);
</script>
@stack('scripts')
</body>
</html>
