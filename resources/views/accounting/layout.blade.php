<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>@yield('title', 'Kartiora Books — Accounting')</title>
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
        .acc-sidebar-nav { flex: 1; overflow-y: auto; padding: 10px 12px; }
        .acc-content-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .acc-topbar {
            background: #fff; border-bottom: 1px solid #E2E8F0;
            padding: 10px 24px; position: sticky; top: 0; z-index: 1030;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .acc-main { flex: 1; padding: 22px 26px; max-width: 1440px; width: 100%; margin: 0 auto; }
        .acc-card {
            background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .acc-kpi {
            background: #fff; border: 1px solid #E2E8F0; border-radius: 16px;
            padding: 16px 18px; height: 100%;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .acc-kpi:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07); }
        .acc-kpi-icon {
            width: 36px; height: 36px; border-radius: 11px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1rem; font-weight: 700; flex-shrink: 0;
        }
        .zb-group-btn {
            width: 100%; background: transparent; border: 0; text-align: left;
            display: flex; align-items: center; justify-content: space-between;
            padding: 8px 12px; border-radius: 10px; font-size: 0.84rem; font-weight: 600;
            color: #334155; cursor: pointer;
        }
        .zb-group-btn:hover { background: #F1F5F9; color: #0F172A; }
        .zb-subnav { padding-left: 14px; margin-bottom: 4px; }
        .zb-sublink {
            display: flex; align-items: center; gap: 8px; padding: 6px 12px;
            border-radius: 8px; font-size: 0.81rem; color: #475569; text-decoration: none;
            font-weight: 500; margin-bottom: 1px;
        }
        .zb-sublink:hover { background: #F1F5F9; color: #003B95; }
        .zb-sublink.active { background: #EEF4FF; color: #003B95; font-weight: 700; }
        .acc-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
            z-index: 1035; backdrop-filter: blur(2px);
        }
        .acc-backdrop.show { display: block; }
        .acc-btn-orange {
            background: var(--acc-accent); color: #fff; border: 1px solid var(--acc-accent);
            border-radius: 999px; font-weight: 600; font-size: 0.82rem; padding: 0.44rem 0.95rem;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
        }
        .acc-btn-orange:hover { background: #E56A00; color: #fff; }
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
<div class="acc-backdrop" id="accBackdrop"></div>

<div class="acc-shell">
    <!-- ACCOUNTING SIDEBAR -->
    <aside class="acc-sidebar" id="accSidebar">
        <div class="px-3 py-3 border-bottom d-flex align-items-center justify-content-between gap-2">
            <a href="/accounting/dashboard" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:22px;width:auto;">
                <span class="fw-bold small text-dark" style="letter-spacing:-0.02em;">Books</span>
            </a>
            <div class="d-flex align-items-center gap-1">
                <span class="sa-role-badge text-uppercase" style="font-size:0.6rem;padding:0.18rem 0.5rem;">{{ str_replace('_', ' ', $actor['role']) }}</span>
                <button type="button" class="btn btn-sm btn-light border d-lg-none" id="accCloseSidebar"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>

        <nav class="acc-sidebar-nav">
            <!-- 1. Home -->
            <a href="/accounting/dashboard" class="sa-nav-link mb-1 {{ ($activeNav ?? '') === 'dashboard' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-house-door-fill"></i> Home</span>
            </a>

            <!-- 2. Sales (Customers, Invoices, Payments Received, Credit Notes) -->
            <button type="button" class="zb-group-btn" data-bs-toggle="collapse" data-bs-target="#zbSalesNav" aria-expanded="true">
                <span><i class="bi bi-cart-check-fill text-primary me-2"></i>Sales</span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <div class="collapse show zb-subnav" id="zbSalesNav">
                <a href="/accounting/clients" class="zb-sublink {{ ($activeNav ?? '') === 'clients' ? 'active' : '' }}"><i class="bi bi-people"></i> Customers (Clients)</a>
                <a href="/accounting/clients#invoices" class="zb-sublink"><i class="bi bi-receipt"></i> Invoices &amp; Aging</a>
                <a href="/accounting/clients#payments" class="zb-sublink"><i class="bi bi-check2-square"></i> Payments Received</a>
                <a href="/accounting/clients#credit-notes" class="zb-sublink"><i class="bi bi-file-earmark-minus"></i> Credit &amp; Debit Notes</a>
            </div>

            <!-- 3. Purchases & Payouts (Vendors/Channel Partners, Payouts, Expenses) -->
            <button type="button" class="zb-group-btn" data-bs-toggle="collapse" data-bs-target="#zbPurchNav" aria-expanded="true">
                <span><i class="bi bi-bag-fill text-warning me-2"></i>Purchases &amp; Payouts</span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <div class="collapse show zb-subnav" id="zbPurchNav">
                <a href="/accounting/resellers" class="zb-sublink {{ ($activeNav ?? '') === 'resellers' ? 'active' : '' }}"><i class="bi bi-diagram-3"></i> Vendors (Channel Partners)</a>
                <a href="/accounting/resellers#payouts" class="zb-sublink"><i class="bi bi-bank"></i> Payout Batches</a>
                <a href="/accounting/expenses" class="zb-sublink {{ ($activeNav ?? '') === 'expenses' ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Expenses</a>
                <a href="/accounting/resellers#adjustments" class="zb-sublink"><i class="bi bi-sliders"></i> Adjustments</a>
            </div>

            <!-- 4. Banking -->
            <a href="/accounting/reconciliation" class="sa-nav-link my-1 {{ ($activeNav ?? '') === 'reconciliation' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-bank2"></i> Banking &amp; Reconciliation</span>
            </a>

            <!-- 5. Accountant (Manual Journals, Chart of Accounts, Transaction Locking) -->
            <button type="button" class="zb-group-btn" data-bs-toggle="collapse" data-bs-target="#zbAccNav" aria-expanded="true">
                <span><i class="bi bi-journal-bookmark-fill text-success me-2"></i>Accountant</span>
                <i class="bi bi-chevron-down small text-muted"></i>
            </button>
            <div class="collapse show zb-subnav" id="zbAccNav">
                <a href="/accounting/ledger" class="zb-sublink {{ ($activeNav ?? '') === 'ledger' ? 'active' : '' }}"><i class="bi bi-journal-plus"></i> Manual Journals</a>
                <a href="/accounting/ledger#coa" class="zb-sublink"><i class="bi bi-list-columns-reverse"></i> Chart of Accounts</a>
                <a href="/accounting/reports#periods" class="zb-sublink"><i class="bi bi-lock-fill"></i> Transaction Locking</a>
            </div>

            <!-- 6. Reports & Tax -->
            <a href="/accounting/reports" class="sa-nav-link my-1 {{ ($activeNav ?? '') === 'reports' ? 'active' : '' }}">
                <span class="sa-nav-left"><i class="bi bi-file-earmark-bar-graph-fill"></i> Reports, GST &amp; TDS</span>
            </a>

            @if(session('superadmin_auth'))
                <div class="sa-nav-section-label mt-3">Platform</div>
                <a href="/superadmin/overview" class="sa-nav-link"><span class="sa-nav-left"><i class="bi bi-shield-lock-fill"></i> Super Admin</span></a>
                <a href="/superadmin/users" class="sa-nav-link"><span class="sa-nav-left"><i class="bi bi-people-fill"></i> Users &amp; Passwords</span></a>
            @endif
        </nav>

        <div class="p-3 border-top bg-light bg-opacity-50 d-flex align-items-center justify-content-between gap-2">
            <div class="min-w-0">
                <div class="fw-bold small text-truncate">{{ $actor['name'] }}</div>
                <div class="text-muted text-truncate" style="font-size:0.72rem;">{{ ucwords(str_replace('_', ' ', $actor['role'])) }}</div>
            </div>
            <a href="/accounting/logout" class="btn btn-sm btn-outline-danger rounded-circle d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;" title="Sign Out">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </aside>

    <!-- CONTENT AREA WITH TOP BAR -->
    <div class="acc-content-wrap">
        <header class="acc-topbar">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-light border d-lg-none" id="accOpenSidebar"><i class="bi bi-list fs-5"></i></button>
                <span class="fw-semibold small text-muted d-none d-sm-inline">Kartiora Books · FY {{ date('Y') }}–{{ date('y') + 1 }} (INR)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if(in_array($actor['role'], ['accountant', 'accounts_manager', 'superadmin'], true))
                <div class="dropdown">
                    <button class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-plus-lg me-1"></i>Quick Create
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 small">
                        <li><a class="dropdown-item py-2" href="/accounting/clients"><i class="bi bi-receipt me-2 text-primary"></i>New Customer Invoice</a></li>
                        <li><a class="dropdown-item py-2" href="/accounting/expenses"><i class="bi bi-cash-stack me-2 text-warning"></i>Record Expense</a></li>
                        <li><a class="dropdown-item py-2" href="/accounting/ledger#manual-journal"><i class="bi bi-journal-plus me-2 text-success"></i>New Manual Journal</a></li>
                        <li><a class="dropdown-item py-2" href="/accounting/resellers"><i class="bi bi-bank me-2 text-dark"></i>New Payout Batch</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2" href="/accounting/reconciliation"><i class="bi bi-upload me-2 text-info"></i>Import Bank Statement (CSV)</a></li>
                    </ul>
                </div>
                @endif
                <a href="/accounting/reports/export/gstr1" class="btn btn-sm btn-light border rounded-pill px-3 d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-download"></i> GSTR-1
                </a>
            </div>
        </header>

        <main class="acc-main">
            @if(!empty($flash))
                <div class="alert alert-{{ $flash['type'] ?? 'info' }} alert-dismissible fade show rounded-4 small fw-semibold border-0 shadow-sm mb-4">
                    <i class="bi bi-{{ ($flash['type'] ?? '') === 'danger' ? 'exclamation-triangle-fill' : 'check-circle-fill' }} me-1"></i>
                    {{ $flash['msg'] ?? '' }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<nav class="sa-mobile-bottom-nav" aria-label="Accounting Mobile Navigation">
    <a href="/accounting/dashboard" class="{{ ($activeNav ?? '') === 'dashboard' ? 'active' : '' }}"><i class="bi bi-house-door-fill"></i><span>Home</span></a>
    <a href="/accounting/clients" class="{{ ($activeNav ?? '') === 'clients' ? 'active' : '' }}"><i class="bi bi-people"></i><span>Clients</span></a>
    <a href="/accounting/resellers" class="{{ ($activeNav ?? '') === 'resellers' ? 'active' : '' }}"><i class="bi bi-diagram-3"></i><span>Partners</span></a>
    <a href="/accounting/reconciliation" class="{{ ($activeNav ?? '') === 'reconciliation' ? 'active' : '' }}"><i class="bi bi-bank2"></i><span>Banking</span></a>
    <a href="/accounting/reports" class="{{ ($activeNav ?? '') === 'reports' ? 'active' : '' }}"><i class="bi bi-file-earmark-bar-graph-fill"></i><span>Reports</span></a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
    const sb = document.getElementById('accSidebar');
    const bd = document.getElementById('accBackdrop');
    const openBtn = document.getElementById('accOpenSidebar');
    const closeBtn = document.getElementById('accCloseSidebar');
    function toggle(show){
        sb.classList.toggle('open', show);
        bd.classList.toggle('show', show);
    }
    if (openBtn) openBtn.addEventListener('click', () => toggle(true));
    if (closeBtn) closeBtn.addEventListener('click', () => toggle(false));
    if (bd) bd.addEventListener('click', () => toggle(false));
})();
</script>
@stack('scripts')
</body>
</html>
