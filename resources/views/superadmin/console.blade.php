<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title>Super Admin Console — Kartiora Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/sadm.css?v=20261210" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>

<div class="sa-shell">
    <!-- Mobile Backdrop -->
    <div class="sa-sidebar-backdrop" id="saSidebarBackdrop"></div>

    <!-- DEDICATED SIDEBAR NAVIGATION -->
    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-header">
            <a href="/sadm012/overview" class="sa-brand">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:26px;width:auto;display:block;">
                <span class="sa-role-badge">Owner</span>
            </a>
            <button type="button" class="btn btn-sm btn-light border d-lg-none" id="closeSidebarBtn" aria-label="Close Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- WORKSPACE TOGGLE: Sellers ↔ Resellers -->
        <div class="sa-workspace-toggle" role="tablist" aria-label="Switch workspace">
            <a href="/sadm012/overview" role="tab" aria-selected="<?= $workspace === 'sellers' ? 'true' : 'false' ?>"
               class="sa-workspace-opt <?= $workspace === 'sellers' ? 'active' : '' ?>">
                <i class="bi bi-shop-window"></i> Sellers
                <?php if ($totalUnreadMsgs > 0 && $workspace !== 'sellers'): ?><span class="sa-workspace-dot"></span><?php endif; ?>
            </a>
            <a href="/sadm012/reseller-overview" role="tab" aria-selected="<?= $workspace === 'resellers' ? 'true' : 'false' ?>"
               class="sa-workspace-opt <?= $workspace === 'resellers' ? 'active' : '' ?>">
                <i class="bi bi-diagram-3-fill"></i> Channel Partners
                <?php if (($rsUnreadMsgs + $rsPendingCount) > 0 && $workspace !== 'resellers'): ?><span class="sa-workspace-dot"></span><?php endif; ?>
            </a>
        </div>

        <nav class="sa-sidebar-nav">
        <?php if ($workspace === 'resellers'): ?>
            <!-- ================= RESELLER WORKSPACE NAV ================= -->
            <div class="sa-nav-section-label">Channel Partner Network</div>
            <a href="/sadm012/reseller-overview" class="sa-nav-link <?= $section === 'reseller-overview' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Channel Partner Overview</span>
            </a>
            <a href="/sadm012/hierarchy" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-diagram-3"></i> Hierarchy Tree &amp; Tiers</span>
                <span class="sa-nav-badge">Tree</span>
            </a>
            <a href="/sadm012/performance" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-trophy-fill"></i> Performance</span>
            </a>
            <a href="/sadm012/resellers" class="sa-nav-link <?= $section === 'resellers' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-diagram-3-fill"></i> Channel Partners &amp; Hierarchy</span>
                <?php if ($rsPendingCount > 0): ?>
                    <span class="sa-nav-badge is-alert" title="Pending approval"><?= $rsPendingCount ?></span>
                <?php else: ?>
                    <span class="sa-nav-badge"><?= $resellerCountSA ?></span>
                <?php endif; ?>
            </a>

            <div class="sa-nav-section-label mt-2">Clients &amp; Billing</div>
            <a href="/sadm012/subscriptions" class="sa-nav-link <?= $section === 'subscriptions' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-arrow-repeat"></i> Client Subscriptions</span>
                <span class="sa-nav-badge"><?= $rsSubsCount ?></span>
            </a>
            <a href="/sadm012/subscriptions?status=expiring" class="sa-nav-link <?= $section === 'subscriptions' && $rsSubsFilterStatus === 'expiring' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-hourglass-split"></i> Renewals Due</span>
                <?php if ($rsExpiringCount > 0): ?>
                    <span class="sa-nav-badge is-alert"><?= $rsExpiringCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/sadm012/wallets" class="sa-nav-link <?= $section === 'wallets' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-cash-coin"></i> Wallets &amp; Rules</span>
            </a>

            <div class="sa-nav-section-label mt-2">Operations</div>
            <a href="/sadm012/reseller-messages" class="sa-nav-link <?= $section === 'reseller-messages' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-chat-left-text-fill"></i> Channel Partner Support</span>
                <?php if ($rsUnreadMsgs > 0): ?>
                    <span class="sa-nav-badge is-alert"><?= $rsUnreadMsgs ?></span>
                <?php endif; ?>
            </a>

            <div class="sa-nav-section-label mt-3">Quick Links</div>
            <a href="/cptr/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-box-arrow-up-right"></i> Channel Partner Login Page</span>
            </a>
            <a href="/cptr/login?mode=register" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-person-plus"></i> Channel Partner Sign-up Page</span>
            </a>
        <?php else: ?>
            <!-- ================= SELLER WORKSPACE NAV ================= -->
            <div class="sa-nav-section-label">Platform</div>
            <a href="/sadm012/overview" class="sa-nav-link <?= $section === 'overview' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Overview &amp; Analytics</span>
            </a>
            <a href="/sadm012/sellers" class="sa-nav-link <?= $section === 'sellers' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-shop-window"></i> All Sellers</span>
                <span class="sa-nav-badge"><?= $totalSellers ?></span>
            </a>
            <a href="/sadm012/onboard" class="sa-nav-link <?= $section === 'onboard' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-person-plus-fill"></i> Onboard Seller</span>
            </a>

            <div class="sa-nav-section-label mt-2">Monetization</div>
            <a href="/sadm012/payments" class="sa-nav-link <?= $section === 'payments' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-wallet2"></i> Payments &amp; Reviews</span>
                <span class="sa-nav-badge"><?= $platformPaymentsCount ?></span>
            </a>
            <a href="/sadm012/pricing" class="sa-nav-link <?= $section === 'pricing' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-tags-fill"></i> Pricing &amp; Offers</span>
            </a>

            <div class="sa-nav-section-label mt-2">Operations</div>
            <a href="/sadm012/tickets" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-life-preserver"></i> Support Tickets</span>
            </a>
            <a href="/sadm012/messages" class="sa-nav-link <?= $section === 'messages' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-chat-left-text-fill"></i> Support Messages</span>
                <?php if ($totalUnreadMsgs > 0): ?>
                    <span class="sa-nav-badge is-alert"><?= $totalUnreadMsgs ?></span>
                <?php endif; ?>
            </a>
            <a href="/sadm012/activity" class="sa-nav-link <?= $section === 'activity' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-clock-history"></i> Seller Activity</span>
            </a>
            <a href="/sadm012/users" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-people-fill"></i> Users &amp; Passwords</span>
            </a>
            <a href="/accounting/dashboard" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-calculator-fill"></i> Accounting Portal</span>
            </a>

            <div class="sa-nav-section-label mt-3">Quick Links</div>
            <a href="/pricing" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-box-arrow-up-right"></i> Public Pricing Page</span>
            </a>
            <a href="/cptr/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-diagram-3"></i> Channel Partner Portal</span>
            </a>
            <a href="/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-person-badge"></i> Seller Portal</span>
            </a>
        <?php endif; ?>
        </nav>

        <div class="sa-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="fw-bold small text-dark text-truncate">Super Admin</div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;"><?= h(session('superadmin_email') ?? 'connect@kartiora.com') ?></div>
                </div>
                <a href="/sadm012/logout" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="sa-content-wrap">
        <!-- Mobile Top Bar -->
        <div class="sa-mobile-bar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-sm btn-light border rounded-3 flex-shrink-0" id="openSidebarBtn" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:22px;width:auto;display:block;">
            </div>
            <div class="sa-mobile-ws-pill" role="tablist" aria-label="Switch workspace">
                <a href="/sadm012/overview" class="<?= $workspace === 'sellers' ? 'active' : '' ?>">Sellers</a>
                <a href="/sadm012/reseller-overview" class="<?= $workspace === 'resellers' ? 'active' : '' ?>">Channel Partners</a>
            </div>
        </div>

        <main class="sa-main px-3 px-lg-4">
            <div class="container-xl px-0">

                <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4 d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-<?= $flash['type'] === 'danger' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?>"></i>
                        <span><?= h($flash['msg']) ?></span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- =========================================================
                     SECTION 1: OVERVIEW & ANALYTICS
                     ========================================================= -->
                <?php if ($section === 'overview'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Overview &amp; Analytics</h1>
                            <p class="sa-page-sub">Real-time revenue, subdomain growth, and seller activity across Kartiora.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="/sadm012/onboard" class="sa-btn-primary">
                                <i class="bi bi-person-plus-fill"></i> Onboard Seller
                            </a>
                            <a href="/sadm012/pricing" class="sa-btn-ghost">
                                <i class="bi bi-tags"></i> Edit Pricing &amp; Offers
                            </a>
                        </div>
                    </div>

                    <!-- KPI Row (2x2 compact grid on mobile, 4-up on desktop) -->
                    <div class="row g-2 g-md-3 mb-3 mb-md-4">
                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Monthly Recurring Revenue</span>
                                    <span class="sa-kpi-icon" style="background: #EBF2FF; color: #003B95;"><i class="bi bi-currency-rupee"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= formatINR($mrr) ?></div>
                                <div class="sa-kpi-meta">
                                    <span class="sa-kpi-pill" style="background: #ECFDF5; color: #047857;"><?= formatINR($mrr * 12) ?>/yr ARR</span>
                                    <span><?= $activeSellers ?> active</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Sellers &amp; Subdomains</span>
                                    <span class="sa-kpi-icon" style="background: #FFF2E6; color: #FF7A00;"><i class="bi bi-shop-window"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= $totalSellers ?></div>
                                <div class="sa-kpi-meta">
                                    <span class="sa-kpi-pill" style="background: #EBF2FF; color: #003B95;">+<?= $newLast7Days ?> new (7d)</span>
                                    <span><?= $trialSellers ?> trial</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Analytics Unlocked</span>
                                    <span class="sa-kpi-icon" style="background: #ECFDF5; color: #047857;"><i class="bi bi-graph-up-arrow"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= $analyticsEnabled ?> <span class="fs-6 fw-semibold text-muted">/ <?= $totalSellers ?></span></div>
                                <div class="sa-kpi-meta">
                                    <span><?= $totalSellers > 0 ? round(($analyticsEnabled / $totalSellers) * 100) : 0 ?>% of stores enabled</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Open Support Messages</span>
                                    <span class="sa-kpi-icon" style="background: #FEF2F2; color: #DC2626;"><i class="bi bi-chat-dots-fill"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= $totalUnreadMsgs ?></div>
                                <div class="sa-kpi-meta">
                                    <a href="/sadm012/messages" class="text-decoration-none fw-semibold">Open Support Inbox →</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Daily / Weekly / Monthly / Yearly Platform Analytics -->
                    @include('partials.analytics-period-panel', [
                        'panelId'       => 'superAdminPlatformAnalytics',
                        'panelTitle'    => 'Platform Sales & Order Analytics',
                        'revenueLabel'  => 'Platform GMV',
                        'countLabel'    => 'Orders',
                        'accentColor'   => '#003B95',
                        'periodData'    => \App\Services\AnalyticsPeriodService::forOrders(null),
                    ])

                    <!-- Chart + Newest Subdomain Buyers -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-lg-7">
                            <div class="sa-card h-100">
                                <div class="sa-card-header">
                                    <h2 class="sa-card-title"><i class="bi bi-pie-chart-fill text-primary"></i> Revenue &amp; Sellers by Pricing Plan</h2>
                                    <a href="/sadm012/pricing" class="small fw-semibold text-decoration-none">Edit Plans →</a>
                                </div>
                                <div class="sa-card-body">
                                    <div class="row align-items-center g-4">
                                        <div class="col-12 col-sm-5 d-flex justify-content-center">
                                            <div style="width: 210px; height: 210px;">
                                                <canvas id="planRevenueChart"></canvas>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-7">
                                            <?php
                                            $tierColors = ['starter' => '#003B95', 'growth' => '#FF7A00', 'pro' => '#047857'];
                                            foreach ($plans as $tierKey => $planMeta):
                                                $tCount = $tierStats[$tierKey]['count'];
                                                $tRev   = $tierStats[$tierKey]['revenue'];
                                                $pct    = $mrr > 0 ? round(($tRev / $mrr) * 100) : 0;
                                            ?>
                                                <div class="sa-tier-row">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="sa-tier-dot" style="background: <?= $tierColors[$tierKey] ?>;"></span>
                                                        <div>
                                                            <div class="fw-bold small text-dark"><?= h($planMeta['label']) ?></div>
                                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                                <?= $tCount ?> <?= $tCount === 1 ? 'seller' : 'sellers' ?> · <?= formatINR($planMeta['monthly_price']) ?>/mo
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="fw-bold small text-dark"><?= formatINR($tRev) ?>/mo</div>
                                                        <div class="text-muted" style="font-size: 0.72rem;"><?= $pct ?>% of MRR</div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-5">
                            <div class="sa-card h-100">
                                <div class="sa-card-header">
                                    <h2 class="sa-card-title"><i class="bi bi-rocket-takeoff-fill" style="color: var(--sa-accent);"></i> Newest Subdomain Buyers</h2>
                                    <a href="/sadm012/sellers" class="small fw-semibold text-decoration-none">View All →</a>
                                </div>
                                <div class="sa-card-body">
                                    <?php foreach ($newestSellers as $ns):
                                        $nsTier  = isset($plans[$ns['plan_tier'] ?? 'starter']) ? $ns['plan_tier'] : 'starter';
                                        $nsPlan  = $plans[$nsTier];
                                        $nsPrice = (float)($ns['plan_price'] ?? getPlanPrice($nsTier, $ns['billing_cycle'] ?? 'monthly', $pdo));
                                        $nsDate  = !empty($ns['created_at']) ? date('d M Y', strtotime($ns['created_at'])) : 'Recently';
                                    ?>
                                        <div class="sa-new-seller">
                                            <div class="d-flex align-items-center gap-3 min-w-0">
                                                <div class="sa-avatar" style="background: <?= h($ns['theme_primary'] ?: '#003B95') ?>;">
                                                    <?php if (!empty($ns['logo_path'])): ?>
                                                        <img src="/<?= h($ns['logo_path']) ?>" alt="<?= h($ns['name']) ?>">
                                                    <?php else: ?>
                                                        <?= h($ns['logo_initials'] ?: makeInitials($ns['name'])) ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold small text-dark text-truncate"><?= h($ns['name']) ?></div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap mt-1">
                                                        <a href="/store/<?= urlencode($ns['subdomain']) ?>" target="_blank" class="sa-subdomain-link">
                                                            <?= h($ns['subdomain']) ?>.com
                                                        </a>
                                                        <span class="text-muted" style="font-size: 0.72rem;"><?= h($nsDate) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end flex-shrink-0">
                                                <span class="sa-plan-badge" style="background: <?= $nsPlan['badge_bg'] ?>; color: <?= $nsPlan['badge_color'] ?>;"><?= h($nsPlan['label']) ?></span>
                                                <div class="fw-bold mt-1" style="font-size: 0.78rem;"><?= formatINR($nsPrice) ?>/mo</div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Seller Activity Preview -->
                    <div class="sa-card">
                        <div class="sa-card-header">
                            <h2 class="sa-card-title"><i class="bi bi-clock-history text-primary"></i> Recent Seller Activity</h2>
                            <a href="/sadm012/activity" class="small fw-semibold text-decoration-none">Full History →</a>
                        </div>
                        <div class="table-responsive">
                            <table class="sa-table">
                                <tbody>
                                    <?php if (empty($activityLogs)): ?>
                                        <tr><td class="text-muted small py-4 text-center">No seller activity recorded yet.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($activityLogs as $log):
                                            $badge = $actionBadgeMap[$log['action_type']] ?? ['label' => $log['action_type'], 'bg' => '#F1F5F9', 'color' => '#475569', 'icon' => 'bi-activity'];
                                        ?>
                                            <tr>
                                                <td style="width: 210px;">
                                                    <div class="fw-bold small text-dark"><?= h($log['vendor_name']) ?></div>
                                                    <div class="text-muted" style="font-size: 0.74rem;"><?= h($log['vendor_subdomain']) ?>.com</div>
                                                </td>
                                                <td style="width: 150px;">
                                                    <span class="sa-act-pill" style="background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;">
                                                        <i class="bi <?= $badge['icon'] ?>"></i> <?= h($badge['label']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="small fw-semibold text-dark"><?= h($log['summary']) ?></div>
                                                    <?php if (!empty($log['details'])): ?>
                                                        <div class="text-muted" style="font-size: 0.76rem;"><?= h($log['details']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end text-muted small" style="white-space: nowrap;">
                                                    <?= !empty($log['created_at']) ? date('d M, h:i A', strtotime($log['created_at'])) : '' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION 2: ALL SELLERS & ACCESS MANAGEMENT
                     ========================================================= -->
                <?php elseif ($section === 'sellers'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">All Sellers &amp; Access Control</h1>
                            <p class="sa-page-sub">Manage every seller's subscription tier, billing rate, Analytics access, and permissions.</p>
                        </div>
                        <a href="/sadm012/onboard" class="sa-btn-primary">
                            <i class="bi bi-person-plus-fill"></i> Onboard New Seller
                        </a>
                    </div>

                    <div class="sa-card">
                        <div class="sa-filter-bar">
                            <div class="sa-search-wrap">
                                <i class="bi bi-search"></i>
                                <input type="text" class="sa-search-input" id="sellerSearchInput" placeholder="Search seller, subdomain, or email...">
                            </div>
                            <div class="sa-chip-group" id="sellerFilterChips">
                                <button type="button" class="sa-filter-chip active" data-filter="all">All (<?= $totalSellers ?>)</button>
                                <button type="button" class="sa-filter-chip" data-filter="starter">Starter (<?= $tierStats['starter']['count'] ?>)</button>
                                <button type="button" class="sa-filter-chip" data-filter="growth">Growth (<?= $tierStats['growth']['count'] ?>)</button>
                                <button type="button" class="sa-filter-chip" data-filter="pro">Pro Brand (<?= $tierStats['pro']['count'] ?>)</button>
                                <button type="button" class="sa-filter-chip" data-filter="analytics">Analytics On (<?= $analyticsEnabled ?>)</button>
                                <?php if ($suspendedSellers > 0): ?>
                                    <button type="button" class="sa-filter-chip" data-filter="suspended">Suspended (<?= $suspendedSellers ?>)</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="sa-table" id="sellersTable">
                                <thead>
                                    <tr>
                                        <th>Seller</th>
                                        <th>Subdomain</th>
                                        <th>Plan &amp; Billing</th>
                                        <th>Status</th>
                                        <th>Feature Access</th>
                                        <th>Catalog</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sellers as $s):
                                        $tier   = isset($plans[$s['plan_tier'] ?? 'starter']) ? $s['plan_tier'] : 'starter';
                                        $plan   = $plans[$tier];
                                        $cycle  = ($s['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
                                        $price  = (float)($s['plan_price'] ?? getPlanPrice($tier, $cycle, $pdo));
                                        $status = $s['status'] ?? 'active';
                                        $hasAnalytics = !empty($s['can_analytics']);
                                        $extraFeatCount = 0;
                                        foreach ($features as $fKey => $fMeta) {
                                            if ($fKey !== 'can_analytics' && !empty($s[$fKey])) {
                                                $extraFeatCount++;
                                            }
                                        }
                                        $payload = [
                                            'id'                     => (int)$s['id'],
                                            'name'                   => $s['name'],
                                            'subdomain'              => $s['subdomain'],
                                            'plan_tier'              => $tier,
                                            'billing_cycle'          => $cycle,
                                            'plan_price'             => $price,
                                            'status'                 => $status,
                                            'can_analytics'          => !empty($s['can_analytics']) ? 1 : 0,
                                            'can_video'              => !empty($s['can_video']) ? 1 : 0,
                                            'can_custom_domain'      => !empty($s['can_custom_domain']) ? 1 : 0,
                                            'can_unlimited_products' => !empty($s['can_unlimited_products']) ? 1 : 0,
                                            'can_multi_staff'        => !empty($s['can_multi_staff']) ? 1 : 0,
                                            'can_zero_fees'          => !empty($s['can_zero_fees']) ? 1 : 0,
                                        ];
                                    ?>
                                        <tr class="seller-row"
                                            data-search="<?= h(strtolower($s['name'] . ' ' . $s['subdomain'] . ' ' . ($s['owner_email'] ?: $s['contact_email']))) ?>"
                                            data-tier="<?= h($tier) ?>"
                                            data-status="<?= h($status) ?>"
                                            data-analytics="<?= $hasAnalytics ? '1' : '0' ?>">
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="sa-avatar" style="background: <?= h($s['theme_primary'] ?: '#003B95') ?>;">
                                                        <?php if (!empty($s['logo_path'])): ?>
                                                            <img src="/<?= h($s['logo_path']) ?>" alt="<?= h($s['name']) ?>">
                                                        <?php else: ?>
                                                            <?= h($s['logo_initials'] ?: makeInitials($s['name'])) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark"><?= h($s['name']) ?></div>
                                                        <div class="text-muted" style="font-size: 0.78rem;"><?= h($s['owner_email'] ?: $s['contact_email']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="/store/<?= urlencode($s['subdomain']) ?>" target="_blank" class="sa-subdomain-link">
                                                    <?= h($s['subdomain']) ?>.com <i class="bi bi-box-arrow-up-right" style="font-size:0.7rem;"></i>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column align-items-start gap-1">
                                                    <span class="sa-plan-badge" style="background: <?= $plan['badge_bg'] ?>; color: <?= $plan['badge_color'] ?>;"><?= h($plan['label']) ?></span>
                                                    <span class="small fw-semibold text-dark"><?= formatINR($price) ?>/mo <span class="text-muted fw-normal">(<?= h($cycle) ?>)</span></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="sa-status-badge sa-status-<?= h($status) ?>">
                                                    <span class="sa-status-dot"></span> <?= h($status) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="sa-feature-pills">
                                                    <form method="POST" action="/sadm012/sellers" class="d-inline">
                                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="toggle_feature">
                                                        <input type="hidden" name="return_section" value="sellers">
                                                        <input type="hidden" name="vendor_id" value="<?= (int)$s['id'] ?>">
                                                        <input type="hidden" name="feature_key" value="can_analytics">
                                                        <input type="hidden" name="new_value" value="<?= $hasAnalytics ? '0' : '1' ?>">
                                                        <button type="submit" class="sa-toggle-btn <?= $hasAnalytics ? 'is-on' : '' ?>">
                                                            <i class="bi bi-graph-up-arrow"></i> Analytics: <?= $hasAnalytics ? 'ON' : 'OFF' ?>
                                                        </button>
                                                    </form>
                                                    <?php if ($extraFeatCount > 0): ?>
                                                        <span class="sa-mini-pill">+<?= $extraFeatCount ?> more</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold small text-dark"><?= (int)$s['product_count'] ?> products</div>
                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                    <i class="bi bi-star-fill text-warning"></i> <?= number_format((float)$s['rating'], 1) ?>
                                                </div>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="index.php?impersonate_vendor=<?= (int)$s['id'] ?>&tab=products" class="sa-btn-cobalt py-1 px-2.5" style="font-size:0.78rem;" title="Open Seller Store Studio (Edit profile, products, orders)">
                                                        <i class="bi bi-pencil-square"></i> Edit Store
                                                    </a>
                                                    <a href="/sadm012/messages?vendor_id=<?= (int)$s['id'] ?>" class="sa-btn-ghost px-2.5" title="Message Seller">
                                                        <i class="bi bi-chat-dots"></i>
                                                    </a>
                                                    <a href="/sadm012/activity?vendor_id=<?= (int)$s['id'] ?>" class="sa-btn-ghost px-2.5" title="View Activity History">
                                                        <i class="bi bi-clock-history"></i>
                                                    </a>
                                                    <button type="button"
                                                            class="sa-btn-ghost manage-plan-btn"
                                                            data-bs-toggle="offcanvas"
                                                            data-bs-target="#managePlanDrawer"
                                                            data-seller='<?= h(json_encode($payload, JSON_UNESCAPED_SLASHES)) ?>'>
                                                        <i class="bi bi-sliders"></i> Plan
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION 3: DEDICATED ONBOARD SELLER PAGE
                     ========================================================= -->
                <?php elseif ($section === 'onboard'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Onboard New Seller</h1>
                            <p class="sa-page-sub">Provision a custom domain storefront, assign a pricing plan, and configure feature permissions in one step.</p>
                        </div>
                        <a href="/sadm012/sellers" class="sa-btn-ghost">
                            <i class="bi bi-arrow-left"></i> Back to All Sellers
                        </a>
                    </div>

                    <form method="POST" action="/sadm012/onboard" id="onboardPageForm">
                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="create_vendor">

                        <div class="row g-4">
                            <!-- Left Column: Business & Account Details -->
                            <div class="col-12 col-lg-7">
                                <div class="sa-card mb-4">
                                    <div class="sa-card-header">
                                        <h2 class="sa-card-title"><i class="bi bi-shop text-primary"></i> 1. Business &amp; Subdomain Details</h2>
                                    </div>
                                    <div class="sa-card-body">
                                        <div class="row g-3">
                                            <div class="col-12 col-md-7">
                                                <label class="form-label small fw-semibold" for="obName">Business / Store Name *</label>
                                                <input type="text" class="form-control rounded-3" id="obName" name="name" required placeholder="e.g. Terra Home Decor">
                                            </div>
                                            <div class="col-12 col-md-5">
                                                <label class="form-label small fw-semibold" for="obBizType">Business Category</label>
                                                <input type="text" class="form-control rounded-3" id="obBizType" name="business_type" placeholder="e.g. Home & Lifestyle" value="Online Store">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small fw-semibold" for="obSubdomain">Storefront Subdomain *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light text-muted small">https://</span>
                                                    <input type="text" class="form-control" id="obSubdomain" name="subdomain" required placeholder="terrahome">
                                                    <span class="input-group-text bg-light text-muted small">.com</span>
                                                </div>
                                                <div class="form-text">Lowercase letters, numbers, and hyphens only.</div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small fw-semibold" for="obLocation">City / Location</label>
                                                <input type="text" class="form-control rounded-3" id="obLocation" name="location" placeholder="e.g. Bengaluru, India">
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small fw-semibold" for="obPhone">Phone / WhatsApp</label>
                                                <input type="text" class="form-control rounded-3" id="obPhone" name="phone" placeholder="+91 98765 43210">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="sa-card">
                                    <div class="sa-card-header">
                                        <h2 class="sa-card-title"><i class="bi bi-person-lock text-primary"></i> 2. Seller Login Credentials</h2>
                                    </div>
                                    <div class="sa-card-body">
                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small fw-semibold" for="obEmail">Owner Email *</label>
                                                <input type="email" class="form-control rounded-3" id="obEmail" name="owner_email" required placeholder="owner@terrahome.in">
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label small fw-semibold" for="obPass">Initial Password *</label>
                                                <input type="password" class="form-control rounded-3" id="obPass" name="password" required minlength="6" placeholder="Min 6 characters">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column: Plan, Pricing & Feature Permissions -->
                            <div class="col-12 col-lg-5">
                                <div class="sa-card">
                                    <div class="sa-card-header">
                                        <h2 class="sa-card-title"><i class="bi bi-sliders text-primary"></i> 3. Plan &amp; Feature Access</h2>
                                    </div>
                                    <div class="sa-card-body">
                                        <div class="sa-plan-radio-grid mb-3">
                                            <?php foreach ($plans as $tierKey => $planMeta): ?>
                                                <div class="sa-plan-option">
                                                    <input type="radio" name="plan_tier" id="obTier_<?= h($tierKey) ?>" value="<?= h($tierKey) ?>"
                                                           class="ob-tier-radio" <?= $tierKey === 'growth' ? 'checked' : '' ?>>
                                                    <label for="obTier_<?= h($tierKey) ?>">
                                                        <span class="fw-bold small text-dark"><?= h($planMeta['label']) ?></span>
                                                        <span class="text-muted" style="font-size: 0.74rem;"><?= formatINR($planMeta['monthly_price']) ?>/mo</span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold" for="obCycle">Billing Cycle</label>
                                                <select class="form-select rounded-3" id="obCycle" name="billing_cycle">
                                                    <option value="monthly">Monthly</option>
                                                    <option value="yearly">Yearly</option>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold" for="obPrice">Agreed Rate (₹/mo)</label>
                                                <input type="number" step="1" min="0" class="form-control rounded-3" id="obPrice" name="plan_price"
                                                       value="<?= (int)$plans['growth']['monthly_price'] ?>">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold" for="obStatus">Initial Store Status</label>
                                            <select class="form-select rounded-3" id="obStatus" name="status">
                                                <option value="active">Active (Live &amp; Billed)</option>
                                                <option value="trial">Trial (Free Evaluation)</option>
                                            </select>
                                        </div>

                                        <label class="form-label small fw-bold text-uppercase text-muted mb-2">Feature Permissions</label>
                                        <div class="mb-4">
                                            <?php foreach ($features as $fKey => $fMeta):
                                                $checked = !empty($plans['growth']['defaults'][$fKey]);
                                            ?>
                                                <div class="sa-feature-switch-row">
                                                    <label for="obFeat_<?= h($fKey) ?>">
                                                        <i class="bi <?= h($fMeta['icon']) ?> text-primary"></i>
                                                        <?= h($fMeta['label']) ?>
                                                    </label>
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input" type="checkbox" role="switch"
                                                               name="<?= h($fKey) ?>" id="obFeat_<?= h($fKey) ?>" value="1" <?= $checked ? 'checked' : '' ?>>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <button type="submit" class="sa-btn-primary w-100 justify-content-center py-2.5">
                                            <i class="bi bi-rocket-takeoff-fill"></i> Provision Seller Storefront
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                <!-- =========================================================
                     SECTION R0: RESELLER NETWORK OVERVIEW & ANALYTICS
                     ========================================================= -->
                <?php elseif ($section === 'reseller-overview'):
                    $rsActive = 0; $rsPending = 0; $rsTotalWallet = 0.0; $rsKartioraTotal = 0.0; $rsEarnTotal = 0.0;
                    foreach ($saResellers as $r) {
                        if ($r['status'] === 'active') $rsActive++;
                        if ($r['status'] === 'pending') $rsPending++;
                        $rsTotalWallet   += (float)$r['wallet_balance'];
                        $rsKartioraTotal += (float)$r['kartiora_rev'];
                        $rsEarnTotal     += (float)$r['reseller_earn'];
                    }
                ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Channel Partner Network Overview</h1>
                            <p class="sa-page-sub">Live performance, client subscriptions, wallet pool, and partner support across all channel partners.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="/sadm012/resellers" class="sa-btn-primary">
                                <i class="bi bi-diagram-3-fill"></i> Manage Channel Partners
                            </a>
                            <a href="/sadm012/wallets" class="sa-btn-ghost">
                                <i class="bi bi-cash-coin"></i> Wallets &amp; Rules
                            </a>
                        </div>
                    </div>

                    <!-- KPI Row (2x2 compact grid on mobile, 4-up on desktop) -->
                    <div class="row g-2 g-md-3 mb-3 mb-md-4">
                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Channel Partner Partners</span>
                                    <span class="sa-kpi-icon" style="background: #EBF2FF; color: #003B95;"><i class="bi bi-diagram-3-fill"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= count($saResellers) ?></div>
                                <div class="sa-kpi-meta">
                                    <span class="sa-kpi-pill" style="background: #ECFDF5; color: #047857;"><?= $rsActive ?> active</span>
                                    <span><?= $rsPending ?> pending</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Client Subscriptions</span>
                                    <span class="sa-kpi-icon" style="background: #FFF2E6; color: #FF7A00;"><i class="bi bi-arrow-repeat"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= (int)$rsSubsTotals['active'] ?> <span class="fs-6 fw-semibold text-muted">/ <?= $rsSubsCount ?></span></div>
                                <div class="sa-kpi-meta">
                                    <span class="sa-kpi-pill" style="background: #EBF2FF; color: #003B95;"><?= formatINR($rsSubsTotals['mrr']) ?>/mo MRR</span>
                                    <span><?= $rsExpiringCount ?> due soon</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Kartiora Share / Wallet Pool</span>
                                    <span class="sa-kpi-icon" style="background: #ECFDF5; color: #047857;"><i class="bi bi-currency-rupee"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= formatINR($rsKartioraTotal) ?></div>
                                <div class="sa-kpi-meta">
                                    <span>Wallet pool: <strong><?= formatINR($rsTotalWallet) ?></strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-xl-3">
                            <div class="sa-kpi-card">
                                <div class="sa-kpi-top">
                                    <span class="sa-kpi-label">Channel Partner Support Inbox</span>
                                    <span class="sa-kpi-icon" style="background: #FEF2F2; color: #DC2626;"><i class="bi bi-chat-dots-fill"></i></span>
                                </div>
                                <div class="sa-kpi-value"><?= $rsUnreadMsgs ?></div>
                                <div class="sa-kpi-meta">
                                    <a href="/sadm012/reseller-messages" class="text-decoration-none fw-semibold">Open Channel Partner Inbox →</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Renewals Due Soon -->
                        <div class="col-lg-6">
                            <div class="sa-card overflow-hidden h-100">
                                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small"><i class="bi bi-hourglass-split text-warning me-1"></i>Renewals Due (Next 15 Days)</span>
                                    <a href="/sadm012/subscriptions?status=expiring" class="small fw-semibold text-decoration-none">View All →</a>
                                </div>
                                <?php if (empty($rsExpiringSubs)): ?>
                                    <div class="p-4 text-center text-muted small">No client subscriptions expiring in the next 15 days.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 small">
                                            <tbody>
                                                <?php foreach ($rsExpiringSubs as $sub): ?>
                                                    <tr>
                                                        <td class="ps-3 py-2.5">
                                                            <div class="fw-bold"><?= h($sub['business_name']) ?></div>
                                                            <div class="text-muted" style="font-size:0.73rem;">via <?= h($sub['reseller_biz'] ?? 'Partner') ?> · <?= h(ucfirst($sub['plan_key'])) ?> (<?= h($sub['billing_cycle']) ?>)</div>
                                                        </td>
                                                        <td class="text-end pe-3">
                                                            <div class="fw-semibold text-danger"><?= !empty($sub['expires_at']) ? date('d M Y', strtotime($sub['expires_at'])) : '—' ?></div>
                                                            <div class="text-muted" style="font-size:0.72rem;"><?= formatINR((float)$sub['selling_price']) ?></div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Recent Wallet Activity -->
                        <div class="col-lg-6">
                            <div class="sa-card overflow-hidden h-100">
                                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small"><i class="bi bi-cash-coin text-primary me-1"></i>Recent Wallet Activity</span>
                                    <a href="/sadm012/wallets" class="small fw-semibold text-decoration-none">Full Ledger →</a>
                                </div>
                                <?php if (empty($rsRecentTxns)): ?>
                                    <div class="p-4 text-center text-muted small">No wallet transactions recorded yet.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 small">
                                            <tbody>
                                                <?php foreach ($rsRecentTxns as $tx): ?>
                                                    <tr>
                                                        <td class="ps-3 py-2.5">
                                                            <div class="fw-semibold"><?= h($tx['reseller_biz'] ?? 'Reseller') ?></div>
                                                            <div class="text-muted text-truncate" style="max-width:260px;font-size:0.73rem;"><?= h($tx['description'] ?? '') ?></div>
                                                        </td>
                                                        <td class="text-end pe-3">
                                                            <div class="fw-bold <?= $tx['txn_type'] === 'debit' ? 'text-danger' : 'text-success' ?>">
                                                                <?= $tx['txn_type'] === 'debit' ? '-' : '+' ?><?= formatINR((float)$tx['amount']) ?>
                                                            </div>
                                                            <div class="text-muted" style="font-size:0.7rem;"><?= !empty($tx['created_at']) ? date('d M, h:i A', strtotime($tx['created_at'])) : '' ?></div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Recent Client Enrollments -->
                        <div class="col-12">
                            <div class="sa-card overflow-hidden">
                                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small"><i class="bi bi-people-fill text-primary me-1"></i>Newest Channel Partner Client Subscriptions</span>
                                    <a href="/sadm012/subscriptions" class="small fw-semibold text-decoration-none">Manage Subscriptions →</a>
                                </div>
                                <?php if (empty($rsRecentSubs)): ?>
                                    <div class="p-4 text-center text-muted small">No channel partner clients enrolled yet.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 small">
                                            <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                                <tr><th class="ps-3 py-2.5">Client Store</th><th>Channel Partner</th><th>Plan</th><th>Status</th><th class="text-end">Price</th><th class="pe-3 text-end">Expires</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rsRecentSubs as $sub): ?>
                                                    <tr>
                                                        <td class="ps-3 py-2.5">
                                                            <div class="fw-bold"><?= h($sub['business_name']) ?></div>
                                                            <div class="text-muted" style="font-size:0.73rem;"><?= h($sub['customer_name']) ?> · <?= h($sub['email']) ?></div>
                                                        </td>
                                                        <td><span class="fw-semibold"><?= h($sub['reseller_biz'] ?? '—') ?></span> <span class="text-muted font-monospace" style="font-size:0.7rem;"><?= h($sub['reseller_code'] ?? '') ?></span></td>
                                                        <td><span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst($sub['plan_key'])) ?> · <?= h(ucfirst($sub['billing_cycle'])) ?></span></td>
                                                        <td><span class="badge rounded-pill <?= $sub['status'] === 'active' ? 'bg-success-subtle text-success' : ($sub['status'] === 'trial' ? 'bg-info-subtle text-info' : 'bg-danger-subtle text-danger') ?>"><?= h(ucfirst($sub['status'])) ?></span></td>
                                                        <td class="text-end fw-semibold"><?= formatINR((float)$sub['selling_price']) ?></td>
                                                        <td class="pe-3 text-end text-muted"><?= !empty($sub['expires_at']) ? date('d M Y', strtotime($sub['expires_at'])) : '—' ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION R-SUBS: RESELLER CLIENT SUBSCRIPTIONS & RENEWALS
                     ========================================================= -->
                <?php elseif ($section === 'subscriptions'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Channel Partner Client Subscriptions</h1>
                            <p class="sa-page-sub">Track active plans, upcoming renewals, trials, and suspensions across all channel partner-managed storefronts.</p>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a href="/sadm012/resellers" class="sa-btn-ghost"><i class="bi bi-diagram-3-fill"></i> All Channel Partners</a>
                            <a href="/sadm012/wallets" class="sa-btn-ghost"><i class="bi bi-cash-coin"></i> Wallets &amp; Rules</a>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Active Subscriptions</div><div class="h4 fw-bold mb-0 text-success"><?= (int)$rsSubsTotals['active'] ?></div><div class="text-muted" style="font-size:0.74rem;"><?= (int)$rsSubsTotals['trial'] ?> on trial · <?= (int)$rsSubsTotals['suspended'] ?> suspended</div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Renewals Due (15d)</div><div class="h4 fw-bold mb-0 text-warning"><?= $rsExpiringCount ?></div><div class="text-muted" style="font-size:0.74rem;"><?= (int)$rsSubsTotals['expired'] ?> already expired</div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Kartiora Share (Active)</div><div class="h4 fw-bold mb-0 text-primary"><?= formatINR($rsSubsTotals['kartiora']) ?></div><div class="text-muted" style="font-size:0.74rem;">Normalized MRR: <?= formatINR($rsSubsTotals['mrr']) ?></div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Channel Partner Earnings</div><div class="h4 fw-bold mb-0" style="color:#D95800;"><?= formatINR($rsSubsTotals['earning']) ?></div><div class="text-muted" style="font-size:0.74rem;">40% base + channel partner markup</div></div></div>
                    </div>

                    <div class="sa-card overflow-hidden">
                        <form method="GET" action="/sadm012/subscriptions" class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light">
                            <div class="d-flex flex-wrap gap-1">
                                <?php
                                    $statusTabs = [
                                        ''          => 'All (' . $rsSubsCount . ')',
                                        'active'    => 'Active (' . (int)$rsSubsTotals['active'] . ')',
                                        'trial'     => 'Trial (' . (int)$rsSubsTotals['trial'] . ')',
                                        'expiring'  => 'Due Soon (' . $rsExpiringCount . ')',
                                        'expired'   => 'Expired (' . (int)$rsSubsTotals['expired'] . ')',
                                        'suspended' => 'Suspended (' . (int)$rsSubsTotals['suspended'] . ')',
                                    ];
                                    foreach ($statusTabs as $stKey => $stLbl):
                                        $qs = array_filter(['status' => $stKey ?: null, 'reseller_id' => $rsSubsFilterReseller ?: null]);
                                        $isAct = ($rsSubsFilterStatus === $stKey);
                                ?>
                                    <a href="/sadm012/subscriptions<?= $qs ? '?' . http_build_query($qs) : '' ?>"
                                       class="btn btn-sm rounded-pill px-3 fw-semibold <?= $isAct ? 'btn-primary' : 'btn-white border bg-white text-dark' ?>" style="font-size:0.76rem;">
                                        <?= h($stLbl) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <input type="hidden" name="status" value="<?= h($rsSubsFilterStatus) ?>">
                                <select name="reseller_id" class="form-select form-select-sm rounded-pill" style="min-width:190px;" onchange="this.form.submit()">
                                    <option value="0">All Channel Partners</option>
                                    <?php foreach ($saResellers as $r): ?>
                                        <option value="<?= (int)$r['id'] ?>" <?= $rsSubsFilterReseller === (int)$r['id'] ? 'selected' : '' ?>>
                                            <?= h($r['business_name']) ?> (<?= h($r['reseller_code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>

                        <?php if (empty($saResellerCusts)): ?>
                            <div class="p-5 text-center text-muted small">No client subscriptions match this filter.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                        <tr>
                                            <th class="ps-3 py-3">Client / Store</th>
                                            <th>Channel Partner</th>
                                            <th>Plan &amp; Cycle</th>
                                            <th class="text-end">Price / Split</th>
                                            <th>Status &amp; Expiry</th>
                                            <th class="pe-3 text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($saResellerCusts as $sub): ?>
                                            <tr>
                                                <td class="ps-3 py-2.5">
                                                    <div class="fw-bold"><?= h($sub['business_name']) ?></div>
                                                    <div class="text-muted" style="font-size:0.73rem;"><?= h($sub['customer_name']) ?> · <?= h($sub['email']) ?></div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold"><?= h($sub['reseller_biz'] ?? '—') ?></div>
                                                    <div class="font-monospace text-primary" style="font-size:0.7rem;"><?= h($sub['reseller_code'] ?? '') ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst($sub['plan_key'])) ?></span>
                                                    <span class="text-muted ms-1"><?= h(ucfirst($sub['billing_cycle'])) ?></span>
                                                </td>
                                                <td class="text-end">
                                                    <div class="fw-bold"><?= formatINR((float)$sub['selling_price']) ?></div>
                                                    <div class="text-muted" style="font-size:0.71rem;">K: <?= formatINR((float)$sub['kartiora_share']) ?> · R: <?= formatINR((float)$sub['reseller_total_earning']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge rounded-pill <?= $sub['status'] === 'active' ? 'bg-success-subtle text-success' : ($sub['status'] === 'trial' ? 'bg-info-subtle text-info' : 'bg-danger-subtle text-danger') ?>"><?= h(ucfirst($sub['status'])) ?></span>
                                                    <div class="text-muted mt-1" style="font-size:0.72rem;">Exp: <?= !empty($sub['expires_at']) ? date('d M Y', strtotime($sub['expires_at'])) : '—' ?></div>
                                                </td>
                                                <td class="pe-3 text-end">
                                                    <form method="POST" action="/sadm012/subscriptions" class="d-inline-flex gap-1">
                                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="sa_subscription_action">
                                                        <input type="hidden" name="customer_id" value="<?= (int)$sub['id'] ?>">
                                                        <input type="hidden" name="f_status" value="<?= h($rsSubsFilterStatus) ?>">
                                                        <input type="hidden" name="f_reseller" value="<?= (int)$rsSubsFilterReseller ?>">
                                                        <button type="submit" name="op" value="renew" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" style="font-size:0.72rem;" title="Extend by 1 billing cycle">Renew</button>
                                                        <?php if ($sub['status'] !== 'active'): ?>
                                                            <button type="submit" name="op" value="activate" class="btn btn-sm btn-outline-success rounded-pill px-2.5" style="font-size:0.72rem;">Activate</button>
                                                        <?php else: ?>
                                                            <button type="submit" name="op" value="suspend" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" style="font-size:0.72rem;">Suspend</button>
                                                        <?php endif; ?>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <!-- =========================================================
                     SECTION R-MSG: RESELLER SUPPORT MESSAGES (HELPDESK)
                     ========================================================= -->
                <?php elseif ($section === 'reseller-messages'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Channel Partner Support Messages</h1>
                            <p class="sa-page-sub">Direct support channel between Channel Partner Partners and Kartiora Super Admin for billing, domains, and escalations.</p>
                        </div>
                    </div>

                    <div class="sa-card">
                        <div class="sa-chat-layout">
                            <!-- Left: Reseller Threads -->
                            <div class="sa-chat-list">
                                <?php if (empty($rsChatThreads)): ?>
                                    <div class="p-4 text-center text-muted small">No channel partners registered yet.</div>
                                <?php else: ?>
                                    <?php foreach ($rsChatThreads as $th):
                                        $rItem = $th['reseller'];
                                        $isSel = ((int)$rItem['id'] === $rsActiveChatId);
                                    ?>
                                        <a href="/sadm012/reseller-messages?reseller_id=<?= (int)$rItem['id'] ?>"
                                           class="sa-chat-thread-item <?= $isSel ? 'active' : '' ?>">
                                            <div class="sa-avatar" style="width:38px;height:38px;font-size:0.8rem;background: <?= h($rItem['theme_primary'] ?: '#003B95') ?>;">
                                                <?= h(makeInitials($rItem['business_name'])) ?>
                                            </div>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center gap-1">
                                                    <span class="fw-bold small text-truncate"><?= h($rItem['business_name']) ?></span>
                                                    <?php if ($th['unread'] > 0 && !$isSel): ?>
                                                        <span class="sa-nav-badge is-alert"><?= $th['unread'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted text-truncate" style="font-size: 0.76rem;">
                                                    <?= $th['last_role'] === 'superadmin' ? 'You: ' : '' ?><?= h($th['last_msg']) ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Right: Active Reseller Conversation -->
                            <div class="sa-chat-pane">
                                <?php if ($rsActiveChatId > 0 && isset($rsResellersById[$rsActiveChatId])):
                                    $chatRs = $rsResellersById[$rsActiveChatId];
                                ?>
                                    <div class="sa-chat-head">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <div class="fw-bold text-dark"><?= h($chatRs['business_name']) ?></div>
                                            <span class="badge rounded-pill bg-light text-dark border font-monospace" style="font-size:0.7rem;"><?= h($chatRs['reseller_code']) ?></span>
                                            <span class="small text-muted">Wallet: <strong><?= formatINR((float)$chatRs['wallet_balance']) ?></strong></span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="/sadm012/subscriptions?reseller_id=<?= (int)$chatRs['id'] ?>" class="sa-btn-ghost py-1 px-2.5" style="font-size:0.78rem;">
                                                <i class="bi bi-arrow-repeat"></i> Subscriptions
                                            </a>
                                            <a href="/sadm012/resellers?impersonate_reseller=<?= (int)$chatRs['id'] ?>" class="sa-btn-ghost py-1 px-2.5" style="font-size:0.78rem;">
                                                <i class="bi bi-speedometer2"></i> Open Console
                                            </a>
                                        </div>
                                    </div>

                                    <div class="sa-chat-messages" id="saRsChatScroll">
                                        <?php if (empty($rsChatMessages)): ?>
                                            <div class="text-center text-muted small my-auto py-5">
                                                <i class="bi bi-chat-square-dots fs-2 d-block mb-2 opacity-50"></i>
                                                No messages with <?= h($chatRs['business_name']) ?> yet. Send a message below to start the conversation.
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($rsChatMessages as $msg):
                                                $isAdmin = ($msg['sender_role'] === 'superadmin');
                                            ?>
                                                <div class="sa-msg-bubble <?= $isAdmin ? 'from-superadmin' : 'from-vendor' ?>">
                                                    <div><?= nl2br(h($msg['message'])) ?></div>
                                                    <div class="sa-msg-meta">
                                                        <?= $isAdmin ? 'Super Admin' : h($chatRs['business_name']) ?> ·
                                                        <?= !empty($msg['created_at']) ? date('d M, h:i A', strtotime($msg['created_at'])) : '' ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST" action="/sadm012/reseller-messages?reseller_id=<?= $rsActiveChatId ?>" class="sa-chat-composer">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="sa_rs_reply">
                                        <input type="hidden" name="reseller_id" value="<?= $rsActiveChatId ?>">
                                        <input type="text" name="message" class="form-control rounded-pill px-3" required
                                               placeholder="Type your reply to <?= h($chatRs['business_name']) ?>...">
                                        <button type="submit" class="sa-btn-cobalt px-3.5">
                                            <i class="bi bi-send-fill"></i> Send
                                        </button>
                                    </form>
                                    <script>
                                        const rsSc = document.getElementById('saRsChatScroll');
                                        if (rsSc) rsSc.scrollTop = rsSc.scrollHeight;
                                    </script>
                                <?php else: ?>
                                    <div class="p-5 text-center text-muted small my-auto">Select a channel partner thread on the left.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION R1: RESELLER NETWORK & HIERARCHY MANAGEMENT
                     ========================================================= -->
                <?php elseif ($section === 'resellers'):
                    $rsActive = 0; $rsPending = 0; $rsTotalWallet = 0.0; $rsKartioraTotal = 0.0; $rsEarnTotal = 0.0;
                    foreach ($saResellers as $r) {
                        if ($r['status'] === 'active') $rsActive++;
                        if ($r['status'] === 'pending') $rsPending++;
                        $rsTotalWallet   += (float)$r['wallet_balance'];
                        $rsKartioraTotal += (float)$r['kartiora_rev'];
                        $rsEarnTotal     += (float)$r['reseller_earn'];
                    }
                ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Channel Partner Network &amp; Hierarchy</h1>
                            <p class="sa-page-sub">Approve free channel partner applications, manage Master/Sub-Channel Partner hierarchy, inspect channel partner-wise customers, and impersonate accounts for support.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="/sadm012/wallets" class="sa-btn-ghost"><i class="bi bi-cash-coin"></i> Wallets &amp; Rules</a>
                            <a href="/cptr/login" target="_blank" class="sa-btn-primary"><i class="bi bi-box-arrow-up-right"></i> Open Channel Partner Portal</a>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Registered Channel Partners</div><div class="h4 fw-bold mb-0 text-primary"><?= count($saResellers) ?></div><div class="text-muted" style="font-size:0.74rem;"><?= $rsActive ?> active · <?= $rsPending ?> pending approval</div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Kartiora 60% Share</div><div class="h4 fw-bold mb-0 text-success"><?= formatINR($rsKartioraTotal) ?></div><div class="text-muted" style="font-size:0.74rem;">Auto-deducted from wallets</div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Total Channel Partner Earnings</div><div class="h4 fw-bold mb-0" style="color:#D95800;"><?= formatINR($rsEarnTotal) ?></div><div class="text-muted" style="font-size:0.74rem;">40% base + channel partner markup</div></div></div>
                        <div class="col-6 col-lg-3"><div class="sa-card p-3"><div class="small text-muted">Total Wallet Pool</div><div class="h4 fw-bold mb-0"><?= formatINR($rsTotalWallet) ?></div><div class="text-muted" style="font-size:0.74rem;">Across all channel partner wallets</div></div></div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-lg-8">
                            <div class="sa-card overflow-hidden">
                                <div class="p-3 border-bottom fw-bold small">All Channel Partners (<?= count($saResellers) ?>)</div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                            <tr><th class="ps-3 py-3">Channel Partner / ID</th><th>Level &amp; Status</th><th>KYC</th><th class="text-center">Customers</th><th class="pe-3 text-end">Actions</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($saResellers as $r): ?>
                                                <?php
                                                    $__rHasKyc = !empty($r['pan_number']) || !empty($r['id_proof_number']) || !empty($r['bank_account_number']) || !empty($r['passport_photo_path']);
                                                    $__rKycPayload = json_encode([
                                                        'id'                  => (int) ($r['id'] ?? 0),
                                                        'business_name'       => (string) ($r['business_name'] ?? ''),
                                                        'name'                => (string) ($r['name'] ?? ''),
                                                        'email'               => (string) ($r['email'] ?? ''),
                                                        'phone'               => (string) ($r['phone'] ?? ''),
                                                        'reseller_code'       => (string) ($r['reseller_code'] ?? ''),
                                                        'pan_number'          => (string) ($r['pan_number'] ?? ''),
                                                        'id_proof_type'       => strtoupper(str_replace('_', ' ', (string) ($r['id_proof_type'] ?? ''))),
                                                        'id_proof_number'     => (string) ($r['id_proof_number'] ?? ''),
                                                        'passport_photo_url'  => !empty($r['passport_photo_path']) ? assetUrl($r['passport_photo_path']) : '',
                                                        'bank_account_holder' => (string) ($r['bank_account_holder'] ?? ''),
                                                        'bank_name'           => (string) ($r['bank_name'] ?? ''),
                                                        'bank_account_number' => (string) ($r['bank_account_number'] ?? ''),
                                                        'bank_ifsc'           => (string) ($r['bank_ifsc'] ?? ''),
                                                        'has_kyc'             => $__rHasKyc,
                                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                                ?>
                                                <tr>
                                                    <td class="ps-3 py-3">
                                                        <div class="fw-bold small"><?= h($r['business_name']) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= h($r['name']) ?> · <?= h($r['email']) ?></div>
                                                        <div class="font-monospace text-primary" style="font-size:0.7rem;"><?= h($r['reseller_code']) ?></div>
                                                    </td>
                                                    <td class="small">
                                                        <span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst(str_replace('_', ' ', $r['level_type']))) ?></span>
                                                        <span class="badge rounded-pill ms-1 <?= $r['status'] === 'active' ? 'bg-success-subtle text-success' : ($r['status'] === 'pending' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') ?>"><?= h(ucfirst($r['status'])) ?></span>
                                                    </td>
                                                    <td class="small">
                                                        <?php if ($__rHasKyc): ?>
                                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Submitted</span>
                                                        <?php else: ?>
                                                            <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center small fw-semibold"><?= (int)$r['cust_count'] ?></td>
                                                    <td class="pe-3 text-end">
                                                        <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                                            <button type="button"
                                                                    class="btn btn-sm btn-outline-primary rounded-pill px-2.5 js-sa-view-kyc"
                                                                    style="font-size:0.72rem;"
                                                                    data-kyc='<?= $__rKycPayload ?>'
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#saPartnerKycModal"
                                                                    title="View Channel Partner KYC &amp; Bank Details">
                                                                <i class="bi bi-person-vcard"></i> KYC
                                                            </button>
                                                            <a href="/sadm012/hierarchy/reseller/<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5" style="font-size:0.72rem;" title="Full Profile &amp; Hierarchy"><i class="bi bi-person-lines-fill"></i> Profile</a>
                                                            <a href="/sadm012/resellers?impersonate_reseller=<?= (int)$r['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-2.5" style="font-size:0.72rem;" title="Impersonate Channel Partner"><i class="bi bi-speedometer2"></i> Open</a>
                                                            <form method="POST" action="/sadm012/resellers" class="d-inline">
                                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                                <input type="hidden" name="action" value="sa_reseller_status">
                                                                <input type="hidden" name="reseller_id" value="<?= (int)$r['id'] ?>">
                                                                <?php if ($r['status'] !== 'active'): ?>
                                                                    <button type="submit" name="new_status" value="active" class="btn btn-sm btn-outline-success rounded-pill px-2" style="font-size:0.72rem;">Approve</button>
                                                                <?php else: ?>
                                                                    <button type="submit" name="new_status" value="suspended" class="btn btn-sm btn-outline-danger rounded-pill px-2" style="font-size:0.72rem;">Suspend</button>
                                                                <?php endif; ?>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Super Admin Channel Partner KYC Details Modal -->
                            <div class="modal fade" id="saPartnerKycModal" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content rounded-4 border-0 shadow-lg">
                                        <div class="modal-header border-0 pb-1">
                                            <div>
                                                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-person-vcard-fill text-primary me-2"></i>Channel Partner KYC &amp; Bank Details</h5>
                                                <div class="small text-muted" id="saKycModalSub">Loading…</div>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body pt-3" id="saKycModalBody"></div>
                                        <div class="modal-footer border-0 pt-0">
                                            <a href="#" id="saKycFullProfileLink" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">Open Full Partner Profile</a>
                                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <script>
                            document.querySelectorAll('.js-sa-view-kyc').forEach(function (btn) {
                                btn.addEventListener('click', function () {
                                    var d = {};
                                    try { d = JSON.parse(btn.getAttribute('data-kyc') || '{}'); } catch (e) {}
                                    var esc = function (s) { return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); };
                                    document.getElementById('saKycModalSub').textContent = (d.business_name || d.name || 'Partner') + ' (' + (d.reseller_code || '') + ') · ' + (d.email || '');
                                    document.getElementById('saKycFullProfileLink').href = '/sadm012/hierarchy/reseller/' + (d.id || 0);
                                    var photoHtml = d.passport_photo_url
                                        ? '<a href="' + esc(d.passport_photo_url) + '" target="_blank" title="Open full photo"><img src="' + esc(d.passport_photo_url) + '" alt="Passport Photo" class="rounded-3 border shadow-sm" style="width:96px;height:116px;object-fit:cover;"></a>'
                                        : '<div class="rounded-3 border bg-light d-flex align-items-center justify-content-center text-muted small" style="width:96px;height:116px;">No Photo</div>';
                                    var statusBadge = d.has_kyc
                                        ? '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle mb-3"><i class="bi bi-check-circle-fill me-1"></i>KYC Details Submitted</span>'
                                        : '<span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle mb-3"><i class="bi bi-hourglass-split me-1"></i>KYC Pending — Not Yet Submitted</span>';
                                    document.getElementById('saKycModalBody').innerHTML =
                                        statusBadge +
                                        '<div class="row g-3 align-items-start small">' +
                                            '<div class="col-auto">' + photoHtml + '</div>' +
                                            '<div class="col-md-5">' +
                                                '<div class="p-3 rounded-3 bg-light border h-100">' +
                                                    '<div class="fw-bold text-dark mb-2">Identity Verification</div>' +
                                                    '<div class="text-muted">PAN Card Number</div><div class="fw-bold font-monospace mb-2">' + esc(d.pan_number || '—') + '</div>' +
                                                    '<div class="text-muted">Personal ID (' + esc(d.id_proof_type || 'ID') + ')</div><div class="fw-bold font-monospace mb-2">' + esc(d.id_proof_number || '—') + '</div>' +
                                                    '<div class="text-muted">Phone</div><div class="fw-semibold">' + esc(d.phone || '—') + '</div>' +
                                                '</div>' +
                                            '</div>' +
                                            '<div class="col-md-5">' +
                                                '<div class="p-3 rounded-3 bg-light border h-100">' +
                                                    '<div class="fw-bold text-dark mb-2">Bank Payout Details</div>' +
                                                    '<div class="text-muted">Account Holder</div><div class="fw-bold mb-2">' + esc(d.bank_account_holder || '—') + '</div>' +
                                                    '<div class="text-muted">Bank Name</div><div class="fw-semibold mb-2">' + esc(d.bank_name || '—') + '</div>' +
                                                    '<div class="text-muted">Account Number</div><div class="fw-bold font-monospace mb-2">' + esc(d.bank_account_number || '—') + '</div>' +
                                                    '<div class="text-muted">IFSC Code</div><div class="fw-bold font-monospace">' + esc(d.bank_ifsc || '—') + '</div>' +
                                                '</div>' +
                                            '</div>' +
                                        '</div>';
                                });
                            });
                            </script>
                        </div>

                        <div class="col-lg-4">
                            <div class="sa-card p-4">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-plus-fill text-primary me-1"></i>Add Channel Partner Manually</h2>
                                <form method="POST" action="/sadm012/resellers">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="sa_add_reseller">
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Owner Name *</label><input type="text" name="name" class="form-control form-control-sm rounded-3" required></div>
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Agency / Brand Name *</label><input type="text" name="business_name" class="form-control form-control-sm rounded-3" required></div>
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Email *</label><input type="email" name="email" class="form-control form-control-sm rounded-3" required></div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Phone</label><input type="text" name="phone" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Password *</label><input type="password" name="password" class="form-control form-control-sm rounded-3" minlength="6" required></div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">Hierarchy Level</label>
                                            <select name="level_type" class="form-select form-select-sm rounded-3">
                                                <option value="master">Master Channel Partner</option>
                                                <option value="sub">Sub-Channel Partner</option>
                                                <option value="sales_team">Sales Team</option>
                                                <option value="individual" selected>Individual</option>
                                            </select>
                                        </div>
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Opening Credit (₹)</label><input type="number" step="100" min="0" name="opening_credit" value="2500" class="form-control form-control-sm rounded-3"></div>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Kartiora Share (%)</label><input type="number" step="1" name="kartiora_share_pct" value="<?= h($saPlatformSettings['kartiora_share_pct']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Min Wallet (₹)</label><input type="number" step="100" name="min_wallet_balance" value="<?= h($saPlatformSettings['min_wallet_balance']) ?>" class="form-control form-control-sm rounded-3"></div>
                                    </div>
                                    <button type="submit" class="sa-btn-primary w-100 justify-content-center py-2">Create Channel Partner Account</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Reseller Customers Network Directory -->
                    <div class="sa-card overflow-hidden">
                        <div class="p-3 border-bottom fw-bold small">All Customers Across Channel Partners (<?= count($saResellerCusts) ?>)</div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                    <tr><th class="ps-3 py-3">Customer / Store</th><th>Channel Partner</th><th>Plan</th><th class="text-end">Sold Price</th><th class="text-end">Kartiora Share</th><th class="pe-3 text-end">Channel Partner Earned</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($saResellerCusts as $rc): ?>
                                        <tr>
                                            <td class="ps-3 py-3"><div class="fw-bold small"><?= h($rc['business_name']) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= h($rc['customer_name']) ?> · <?= h($rc['domain_name'] ?: $rc['email']) ?></div></td>
                                            <td class="small"><div><?= h($rc['reseller_biz'] ?? '') ?></div><div class="font-monospace text-muted" style="font-size:0.7rem;"><?= h($rc['reseller_code'] ?? '') ?></div></td>
                                            <td><span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst($rc['plan_key'])) ?> · <?= h(ucfirst($rc['billing_cycle'])) ?></span></td>
                                            <td class="text-end small fw-semibold"><?= formatINR((float)$rc['selling_price']) ?></td>
                                            <td class="text-end small fw-bold text-primary"><?= formatINR((float)$rc['kartiora_share']) ?></td>
                                            <td class="pe-3 text-end small fw-bold text-success"><?= formatINR((float)$rc['reseller_total_earning']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION R2: RESELLER WALLETS & COMMERCIAL RULES
                     ========================================================= -->
                <?php elseif ($section === 'wallets'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Channel Partner Wallets &amp; Commercial Rules</h1>
                            <p class="sa-page-sub">Credit or adjust channel partner wallets, monitor automated Kartiora 60% deductions, and configure base plan prices and revenue splits.</p>
                        </div>
                        <a href="/sadm012/resellers" class="sa-btn-ghost"><i class="bi bi-arrow-left"></i> Back to Channel Partners</a>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-lg-5">
                            <div class="sa-card p-4 h-100">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-plus-circle-fill text-success me-1"></i>Credit / Adjust Channel Partner Wallet</h2>
                                <form method="POST" action="/sadm012/wallets">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="sa_wallet_credit">
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Select Channel Partner *</label>
                                        <select name="reseller_id" class="form-select form-select-sm rounded-3" required>
                                            <?php foreach ($saResellers as $r): ?>
                                                <option value="<?= (int)$r['id'] ?>"><?= h($r['business_name']) ?> (<?= h($r['reseller_code']) ?>) — Bal: <?= formatINR((float)$r['wallet_balance']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold mb-1">Transaction Type</label>
                                            <select name="txn_type" class="form-select form-select-sm rounded-3">
                                                <option value="credit">Credit (+ Add Funds)</option>
                                                <option value="adjustment">Authorized Adjustment (+)</option>
                                                <option value="debit">Authorized Debit (-)</option>
                                            </select>
                                        </div>
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1">Amount (₹) *</label><input type="number" step="0.01" min="1" name="amount" class="form-control form-control-sm rounded-3" required placeholder="5000"></div>
                                    </div>
                                    <div class="mb-3"><label class="form-label small fw-semibold mb-1">Reference / Note</label><input type="text" name="description" class="form-control form-control-sm rounded-3" placeholder="e.g. NEFT / UPI wallet recharge UTR #..."></div>
                                    <button type="submit" class="sa-btn-primary w-100 justify-content-center py-2">Record Wallet Transaction</button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="sa-card p-4 h-100">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-sliders text-primary me-1"></i>Global Commission, Plan &amp; Wallet Settings</h2>
                                <form method="POST" action="/sadm012/wallets">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="sa_save_reseller_settings">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6 col-md-3"><label class="form-label small fw-semibold mb-1">Kartiora Share (%)</label><input type="number" step="0.5" name="kartiora_share_pct" value="<?= h($saPlatformSettings['kartiora_share_pct']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-6 col-md-3"><label class="form-label small fw-semibold mb-1">Min Wallet (₹)</label><input type="number" step="100" name="min_wallet_balance" value="<?= h($saPlatformSettings['min_wallet_balance']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-6 col-md-3"><label class="form-label small fw-semibold mb-1">GST (%)</label><input type="number" step="0.5" name="gst_pct" value="<?= h($saPlatformSettings['gst_pct']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-6 col-md-3"><label class="form-label small fw-semibold mb-1">Annual Months</label><input type="number" min="1" max="12" name="annual_months_charged" value="<?= h($saPlatformSettings['annual_months_charged']) ?>" class="form-control form-control-sm rounded-3"></div>
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-4"><label class="form-label small fw-semibold mb-1">Explorer Base (₹)</label><input type="number" name="explorer_base_price" value="<?= h($saPlatformSettings['explorer_base_price']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-4"><label class="form-label small fw-semibold mb-1">Essential Base (₹)</label><input type="number" name="essential_base_price" value="<?= h($saPlatformSettings['essential_base_price']) ?>" class="form-control form-control-sm rounded-3"></div>
                                        <div class="col-4"><label class="form-label small fw-semibold mb-1">Ultimate Base (₹)</label><input type="number" name="ultimate_base_price" value="<?= h($saPlatformSettings['ultimate_base_price']) ?>" class="form-control form-control-sm rounded-3"></div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-3 mb-3 small">
                                        <label class="form-check-label"><input type="checkbox" name="hierarchy_enabled" value="1" <?= !empty($saPlatformSettings['hierarchy_enabled']) ? 'checked' : '' ?>> Enable Master/Sub-Channel Partner Hierarchy</label>
                                        <label class="form-check-label"><input type="checkbox" name="auto_approve_resellers" value="1" <?= !empty($saPlatformSettings['auto_approve_resellers']) ? 'checked' : '' ?>> Auto-Approve Free Registrations</label>
                                    </div>
                                    <button type="submit" class="sa-btn-primary px-4 py-2">Save Platform Rules</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="sa-card overflow-hidden">
                        <div class="p-3 border-bottom fw-bold small">Platform Wallet Transaction Ledger (<?= count($saWalletTxns) ?>)</div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                    <tr><th class="ps-3 py-3">Txn ID &amp; Date</th><th>Channel Partner</th><th>Type</th><th>Description</th><th class="text-end">Amount</th><th class="pe-3 text-end">Balance After</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($saWalletTxns as $wt): ?>
                                        <tr>
                                            <td class="ps-3 py-3"><div class="fw-bold font-monospace small text-primary"><?= h($wt['txn_code']) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= h($wt['created_at']) ?></div></td>
                                            <td class="small"><div><?= h($wt['reseller_biz'] ?? '') ?></div><div class="font-monospace text-muted" style="font-size:0.7rem;"><?= h($wt['reseller_code'] ?? '') ?></div></td>
                                            <td><span class="badge rounded-pill <?= $wt['txn_type'] === 'debit' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>"><?= h(strtoupper($wt['txn_type'])) ?></span></td>
                                            <td class="small"><?= h($wt['description']) ?></td>
                                            <td class="text-end fw-bold small <?= $wt['txn_type'] === 'debit' ? 'text-danger' : 'text-success' ?>"><?= $wt['txn_type'] === 'debit' ? '-' : '+' ?><?= formatINR((float)$wt['amount']) ?></td>
                                            <td class="pe-3 text-end fw-semibold small"><?= formatINR((float)$wt['balance_after']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION 3B: PAYMENTS, DASHBOARDS & STORE/USER REVIEW
                     ========================================================= -->
                <?php elseif ($section === 'payments'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Payments, Dashboards &amp; Store Review</h1>
                            <p class="sa-page-sub">Review all subscription payments done on Kartiora, every store dashboard created, full seller/user details, and buyer order payments.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="sa-btn-ghost" id="saExportPaymentsCsv">
                                <i class="bi bi-download"></i> Export Payments CSV
                            </button>
                            <a href="/sadm012/onboard" class="sa-btn-primary">
                                <i class="bi bi-plus-lg"></i> Onboard Seller
                            </a>
                        </div>
                    </div>

                    <!-- Razorpay Subscription Payment Gateway Settings -->
                    <?php $rzp = $razorpayConfig ?? ['enabled' => false, 'mode' => 'test', 'key_id' => '', 'has_secret' => false, 'secret_mask' => '', 'is_configured' => false]; ?>
                    <div class="sa-card p-4 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="bi bi-credit-card-2-front-fill" style="color:#003B95;font-size:1.15rem;"></i>
                                    <h2 class="h6 fw-bold mb-0">Razorpay Subscription Gateway</h2>
                                    <?php if (!empty($rzp['is_configured'])): ?>
                                        <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;font-size:0.7rem;">
                                            <i class="bi bi-check-circle-fill me-1"></i>Connected · <?= strtoupper(h($rzp['mode'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill" style="background:#FEF3C7;color:#92400E;font-size:0.7rem;">
                                            <i class="bi bi-exclamation-circle-fill me-1"></i>Not Configured
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="small text-muted mb-0">Add your Razorpay API Key ID and Secret Key to collect seller subscription upgrade payments. Secrets are encrypted at rest and never exposed in browser code.</p>
                            </div>
                            <?php if (!empty($rzp['key_id']) && !empty($rzp['has_secret'])): ?>
                                <form method="POST" action="/sadm012/payments" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="sa_test_razorpay">
                                    <button type="submit" class="sa-btn-ghost">
                                        <i class="bi bi-plug-fill me-1"></i>Test Connection
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="/sadm012/payments" class="row g-3 align-items-end">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="sa_save_razorpay">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold mb-1">Razorpay Key ID</label>
                                <input type="text" name="razorpay_key_id" class="form-control form-control-sm"
                                       value="<?= h($rzp['key_id']) ?>"
                                       placeholder="rzp_test_xxxxxxxxxxxxx" autocomplete="off">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold mb-1">
                                    Razorpay Key Secret
                                    <?php if (!empty($rzp['has_secret'])): ?>
                                        <span class="text-success fw-normal">(Saved: <?= h($rzp['secret_mask']) ?>)</span>
                                    <?php endif; ?>
                                </label>
                                <input type="password" name="razorpay_key_secret" class="form-control form-control-sm"
                                       placeholder="<?= !empty($rzp['has_secret']) ? 'Leave blank to keep existing secret' : 'Enter Razorpay Key Secret' ?>"
                                       autocomplete="new-password">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-semibold mb-1">Mode</label>
                                <select name="razorpay_mode" class="form-select form-select-sm">
                                    <option value="test" <?= ($rzp['mode'] ?? 'test') === 'test' ? 'selected' : '' ?>>Test Mode</option>
                                    <option value="live" <?= ($rzp['mode'] ?? 'test') === 'live' ? 'selected' : '' ?>>Live Mode</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2 d-flex flex-column gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="rzpEnabled" name="razorpay_enabled" value="1" <?= !empty($rzp['enabled']) ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="rzpEnabled">Enable</label>
                                </div>
                                <button type="submit" class="sa-btn-primary w-100 justify-content-center py-1">
                                    <i class="bi bi-save me-1"></i>Save Keys
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Platform Payments KPI Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted fw-semibold">Subscription Payments</span>
                                    <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;"><i class="bi bi-check-circle-fill"></i></span>
                                </div>
                                <div class="h4 fw-bold mb-0" style="color:#047857;"><?= formatINR($saTotalSubPaid) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= count($platformPayments) ?> seller payment<?= count($platformPayments) === 1 ? '' : 's' ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted fw-semibold">Dashboards Created</span>
                                    <span class="badge rounded-pill" style="background:#EBF2FF;color:#003B95;"><i class="bi bi-shop-window"></i></span>
                                </div>
                                <div class="h4 fw-bold mb-0" style="color:#003B95;"><?= $totalSellers ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= $activeSellers ?> active · <?= $trialSellers ?> trial · <?= $suspendedSellers ?> suspended</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted fw-semibold">Buyer Order Payments</span>
                                    <span class="badge rounded-pill" style="background:#FFF2E6;color:#D95800;"><i class="bi bi-bag-check-fill"></i></span>
                                </div>
                                <div class="h4 fw-bold mb-0" style="color:#D95800;"><?= formatINR($saTotalBuyerPaid) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= $saBuyerPaidCount ?> customer order<?= $saBuyerPaidCount === 1 ? '' : 's' ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small text-muted fw-semibold">GST Collected (18%)</span>
                                    <span class="badge rounded-pill" style="background:#F3E8FF;color:#7C3AED;"><i class="bi bi-receipt"></i></span>
                                </div>
                                <div class="h4 fw-bold mb-0" style="color:#7C3AED;"><?= formatINR($saTotalGstPaid) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;">Across platform plan bills</div>
                            </div>
                        </div>
                    </div>

                    <!-- Sub-Navigation Tabs -->
                    <ul class="nav nav-pills gap-2 mb-3" id="saPaymentsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill px-3 fw-semibold" id="tab-sub-pay" data-bs-toggle="pill" data-bs-target="#paneSubPayments" type="button" role="tab">
                                <i class="bi bi-credit-card-2-front-fill me-1"></i>Seller Plan Payments (<?= count($platformPayments) ?>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 fw-semibold" id="tab-dashboards" data-bs-toggle="pill" data-bs-target="#paneDashboards" type="button" role="tab">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboards, Stores &amp; Users (<?= $totalSellers ?>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 fw-semibold" id="tab-buyer-pay" data-bs-toggle="pill" data-bs-target="#paneBuyerPayments" type="button" role="tab">
                                <i class="bi bi-bag-check-fill me-1"></i>Customer Order Payments (<?= count($allBuyerOrders) ?>)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- TAB 1: SELLER SUBSCRIPTION / ONBOARDING PAYMENTS -->
                        <div class="tab-pane fade show active" id="paneSubPayments" role="tabpanel">
                            <div class="sa-card p-3 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="d-flex flex-wrap gap-2">
                                        <select id="saPayPlanFilter" class="form-select form-select-sm rounded-pill" style="width:auto;">
                                            <option value="">All Plans</option>
                                            <option value="starter">Starter</option>
                                            <option value="growth">Growth</option>
                                            <option value="pro">Pro Brand</option>
                                        </select>
                                        <select id="saPayMethodFilter" class="form-select form-select-sm rounded-pill" style="width:auto;">
                                            <option value="">All Methods</option>
                                            <option value="upi">UPI</option>
                                            <option value="card">Card</option>
                                            <option value="netbanking">NetBanking</option>
                                        </select>
                                    </div>
                                    <div style="min-width:220px;flex:1;max-width:320px;">
                                        <input type="search" id="saPaySearch" class="form-control form-control-sm rounded-pill px-3" placeholder="Search PAY ref, store, seller, email...">
                                    </div>
                                </div>
                            </div>

                            <div class="sa-card overflow-hidden">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0" id="saSubPaymentsTable">
                                        <thead style="background:#F8FAFC;font-size:0.73rem;text-transform:uppercase;letter-spacing:0.04em;color:#64748B;">
                                            <tr>
                                                <th class="ps-3 py-3">Payment Ref &amp; Date</th>
                                                <th class="py-3">Store &amp; Dashboard</th>
                                                <th class="py-3">User / Seller</th>
                                                <th class="py-3">Plan &amp; Method</th>
                                                <th class="py-3 text-end">Subtotal + GST</th>
                                                <th class="py-3 text-end">Total Paid</th>
                                                <th class="pe-3 py-3 text-end">Review</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($platformPayments as $pp):
                                                $vid      = (int)($pp['vendor_id'] ?? 0);
                                                $pTier    = $pp['plan_tier'] ?? 'starter';
                                                $pMeta    = $plans[$pTier] ?? $plans['starter'];
                                                $oStats   = $vendorOrderStats[$vid] ?? ['orders' => 0, 'revenue' => 0.0];
                                                $sellerNm = trim((string)($pp['seller_name'] ?: ($pp['v_owner_name'] ?? ''))) ?: $pp['store_name'];
                                                $sellerEm = trim((string)($pp['owner_email'] ?: ($pp['v_owner_email'] ?? '')));
                                                $ppStatus = strtolower((string)($pp['status'] ?? 'paid'));
                                                $reviewPayload = [
                                                    'payment_ref'        => $pp['payment_ref'],
                                                    'payment_status'     => strtoupper($ppStatus),
                                                    'payment_method'     => strtoupper((string)$pp['payment_method']),
                                                    'plan_label'         => $pMeta['label'] . ' (' . ucfirst($pp['billing_cycle'] ?? 'monthly') . ')',
                                                    'subtotal'           => formatINR((float)$pp['subtotal']),
                                                    'discount'           => (float)$pp['discount_amount'] > 0 ? ('-' . formatINR((float)$pp['discount_amount']) . (!empty($pp['coupon_code']) ? ' (' . $pp['coupon_code'] . ')' : '')) : '₹0',
                                                    'gst'                => formatINR((float)$pp['gst_amount']),
                                                    'total_paid'         => formatINR((float)$pp['total_paid']),
                                                    'paid_at'            => !empty($pp['created_at']) ? date('d M Y, h:i A', strtotime($pp['created_at'])) : '—',
                                                    'seller_name'        => $sellerNm,
                                                    'owner_email'        => $sellerEm ?: '—',
                                                    'phone'              => ($pp['phone'] ?? '') ?: '—',
                                                    'whatsapp'           => ($pp['whatsapp'] ?? '') ?: '—',
                                                    'registered_address' => ($pp['registered_address'] ?? '') ?: 'Not provided',
                                                    'gst_number'         => ($pp['gst_number'] ?? '') ?: 'Not provided',
                                                    'vendor_id'          => $vid,
                                                    'store_name'         => $pp['store_name'],
                                                    'subdomain'          => $pp['subdomain'],
                                                    'business_type'      => ($pp['business_type'] ?? '') ?: 'Online Store',
                                                    'location'           => ($pp['location'] ?? '') ?: '—',
                                                    'address'            => ($pp['address'] ?? '') ?: '—',
                                                    'vendor_status'      => strtoupper((string)($pp['vendor_status'] ?? 'active')),
                                                    'product_count'      => (int)($pp['product_count'] ?? 0),
                                                    'order_count'        => (int)$oStats['orders'],
                                                    'order_revenue'      => formatINR((float)$oStats['revenue']),
                                                ];
                                            ?>
                                                <tr class="sa-pay-row"
                                                    data-plan="<?= h(strtolower($pTier)) ?>"
                                                    data-method="<?= h(strtolower((string)$pp['payment_method'])) ?>"
                                                    data-search="<?= h(strtolower($pp['payment_ref'] . ' ' . $pp['store_name'] . ' ' . $pp['subdomain'] . ' ' . $sellerNm . ' ' . $sellerEm)) ?>"
                                                    data-review='<?= h(json_encode($reviewPayload, JSON_UNESCAPED_SLASHES)) ?>'>
                                                    <td class="ps-3 py-3">
                                                        <div class="fw-bold font-monospace small" style="color:#003B95;"><?= h($pp['payment_ref']) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= !empty($pp['created_at']) ? date('d M Y, h:i A', strtotime($pp['created_at'])) : '' ?></div>
                                                    </td>
                                                    <td class="py-3">
                                                        <div class="fw-semibold small text-dark"><?= h($pp['store_name']) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;">
                                                            <?= h($pp['subdomain']) ?>.com · <?= (int)($pp['product_count'] ?? 0) ?> products
                                                        </div>
                                                    </td>
                                                    <td class="py-3">
                                                        <div class="fw-semibold small text-dark"><?= h($sellerNm) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= h($sellerEm) ?></div>
                                                    </td>
                                                    <td class="py-3">
                                                        <span class="badge rounded-pill" style="background:<?= h($pMeta['badge_bg']) ?>;color:<?= h($pMeta['badge_color']) ?>;font-size:0.72rem;">
                                                            <?= h($pMeta['label']) ?> · <?= h(ucfirst($pp['billing_cycle'] ?? 'monthly')) ?>
                                                        </span>
                                                        <div class="mt-1">
                                                            <span class="badge rounded-pill bg-light text-dark border" style="font-size:0.7rem;">
                                                                <?= h(strtoupper((string)$pp['payment_method'])) ?>
                                                            </span>
                                                            <?php if ($ppStatus === 'paid'): ?>
                                                                <span class="badge rounded-pill ms-1" style="background:#ECFDF5;color:#047857;font-size:0.7rem;">Paid</span>
                                                            <?php else: ?>
                                                                <span class="badge rounded-pill ms-1" style="background:#FFF2E6;color:#D95800;font-size:0.7rem;"><?= h(ucfirst($ppStatus)) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 text-end small text-muted">
                                                        <div><?= formatINR((float)$pp['subtotal']) ?></div>
                                                        <div style="font-size:0.72rem;">GST: <?= formatINR((float)$pp['gst_amount']) ?></div>
                                                    </td>
                                                    <td class="py-3 text-end fw-bold" style="color:#07193A;">
                                                        <?= formatINR((float)$pp['total_paid']) ?>
                                                    </td>
                                                    <td class="pe-3 py-3 text-end">
                                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 sa-open-review-btn" style="font-size:0.74rem;">
                                                            <i class="bi bi-eye me-1"></i>Review
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: DASHBOARDS CREATED, STORE & USER DETAILS -->
                        <div class="tab-pane fade" id="paneDashboards" role="tabpanel">
                            <div class="sa-card overflow-hidden">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead style="background:#F8FAFC;font-size:0.73rem;text-transform:uppercase;letter-spacing:0.04em;color:#64748B;">
                                            <tr>
                                                <th class="ps-3 py-3">Store &amp; Dashboard</th>
                                                <th class="py-3">User / Owner Details</th>
                                                <th class="py-3">Business &amp; GST</th>
                                                <th class="py-3">Plan &amp; Status</th>
                                                <th class="py-3 text-center">Catalog / Orders</th>
                                                <th class="pe-3 py-3 text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sellers as $s):
                                                $vid    = (int)$s['id'];
                                                $sTier  = isset($plans[$s['plan_tier'] ?? 'starter']) ? $s['plan_tier'] : 'starter';
                                                $sMeta  = $plans[$sTier];
                                                $oStats = $vendorOrderStats[$vid] ?? ['orders' => 0, 'revenue' => 0.0];
                                                $sOwner = trim((string)($s['owner_name'] ?? '')) ?: $s['name'];
                                                $sCycle = ($s['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
                                                $sSub   = $sCycle === 'yearly' ? round((float)$s['plan_price'] * 12, 2) : (float)$s['plan_price'];
                                                $sGst   = round($sSub * 0.18, 2);
                                                $dashPayload = [
                                                    'payment_ref'        => 'SUB-' . str_pad((string)$vid, 4, '0', STR_PAD_LEFT),
                                                    'payment_status'     => strtoupper((string)($s['status'] ?? 'active')),
                                                    'payment_method'     => 'PLATFORM PLAN',
                                                    'plan_label'         => $sMeta['label'] . ' (' . ucfirst($sCycle) . ')',
                                                    'subtotal'           => formatINR($sSub),
                                                    'discount'           => '₹0',
                                                    'gst'                => formatINR($sGst),
                                                    'total_paid'         => formatINR($sSub + $sGst),
                                                    'paid_at'            => !empty($s['created_at']) ? date('d M Y, h:i A', strtotime($s['created_at'])) : '—',
                                                    'seller_name'        => $sOwner,
                                                    'owner_email'        => ($s['owner_email'] ?? $s['contact_email'] ?? '') ?: '—',
                                                    'phone'              => ($s['phone'] ?? '') ?: '—',
                                                    'whatsapp'           => ($s['whatsapp'] ?? '') ?: '—',
                                                    'registered_address' => ($s['registered_address'] ?? '') ?: 'Not provided',
                                                    'gst_number'         => ($s['gst_number'] ?? '') ?: 'Not provided',
                                                    'vendor_id'          => $vid,
                                                    'store_name'         => $s['name'],
                                                    'subdomain'          => $s['subdomain'],
                                                    'business_type'      => ($s['business_type'] ?? '') ?: 'Online Store',
                                                    'location'           => ($s['location'] ?? '') ?: '—',
                                                    'address'            => ($s['address'] ?? '') ?: '—',
                                                    'vendor_status'      => strtoupper((string)($s['status'] ?? 'active')),
                                                    'product_count'      => (int)($s['product_count'] ?? 0),
                                                    'order_count'        => (int)$oStats['orders'],
                                                    'order_revenue'      => formatINR((float)$oStats['revenue']),
                                                ];
                                            ?>
                                                <tr data-review='<?= h(json_encode($dashPayload, JSON_UNESCAPED_SLASHES)) ?>'>
                                                    <td class="ps-3 py-3">
                                                        <div class="fw-bold small text-dark"><?= h($s['name']) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= h($s['subdomain']) ?>.com · <?= h($s['business_type'] ?: 'Online Store') ?></div>
                                                    </td>
                                                    <td class="py-3">
                                                        <div class="fw-semibold small text-dark"><?= h($sOwner) ?></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= h($s['owner_email'] ?? '') ?></div>
                                                        <?php if (!empty($s['phone'])): ?>
                                                            <div class="text-muted" style="font-size:0.72rem;"><?= h($s['phone']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="py-3 small">
                                                        <div class="text-dark"><?= h($s['location'] ?: '—') ?></div>
                                                        <div class="text-muted" style="font-size:0.72rem;">GST: <?= h($s['gst_number'] ?: 'Not provided') ?></div>
                                                    </td>
                                                    <td class="py-3">
                                                        <span class="badge rounded-pill" style="background:<?= h($sMeta['badge_bg']) ?>;color:<?= h($sMeta['badge_color']) ?>;font-size:0.72rem;">
                                                            <?= h($sMeta['label']) ?> · <?= formatINR((float)$s['plan_price']) ?>/mo
                                                        </span>
                                                        <div class="mt-1">
                                                            <span class="badge rounded-pill <?= ($s['status'] ?? 'active') === 'active' ? 'bg-success-subtle text-success' : (($s['status'] ?? '') === 'trial' ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') ?>" style="font-size:0.7rem;">
                                                                <?= h(ucfirst($s['status'] ?? 'active')) ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 text-center small">
                                                        <div class="fw-semibold"><?= (int)($s['product_count'] ?? 0) ?> products</div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= (int)$oStats['orders'] ?> orders (<?= formatINR((float)$oStats['revenue']) ?>)</div>
                                                    </td>
                                                    <td class="pe-3 py-3 text-end">
                                                        <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 sa-open-review-btn" style="font-size:0.72rem;">
                                                                <i class="bi bi-eye"></i> Details
                                                            </button>
                                                            <a href="index.php?impersonate_vendor=<?= $vid ?>" class="btn btn-sm btn-primary rounded-pill px-2.5" style="font-size:0.72rem;" title="Open Seller Dashboard">
                                                                <i class="bi bi-speedometer2"></i> Dashboard
                                                            </a>
                                                            <a href="/store/<?= urlencode($s['subdomain']) ?>" target="_blank" class="btn btn-sm btn-light border rounded-pill px-2" style="font-size:0.72rem;" title="Live Storefront">
                                                                <i class="bi bi-box-arrow-up-right"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: CUSTOMER ORDER PAYMENTS ACROSS ALL STORES -->
                        <div class="tab-pane fade" id="paneBuyerPayments" role="tabpanel">
                            <?php if (empty($allBuyerOrders)): ?>
                                <div class="sa-card p-5 text-center text-muted">
                                    <i class="bi bi-bag-x fs-1 d-block mb-2"></i>
                                    No customer order payments have been placed across Kartiora stores yet.
                                </div>
                            <?php else: ?>
                                <div class="sa-card overflow-hidden">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead style="background:#F8FAFC;font-size:0.73rem;text-transform:uppercase;letter-spacing:0.04em;color:#64748B;">
                                                <tr>
                                                    <th class="ps-3 py-3">Order / Pay Ref</th>
                                                    <th class="py-3">Storefront</th>
                                                    <th class="py-3">Buyer Details</th>
                                                    <th class="py-3">Method &amp; Status</th>
                                                    <th class="pe-3 py-3 text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($allBuyerOrders as $bo):
                                                    $bMethod = strtoupper(trim((string)($bo['payment_method'] ?: 'COD')));
                                                    $isCod   = ($bMethod === 'COD');
                                                    $bStatus = (string)($bo['status'] ?? 'placed');
                                                    $payTag  = $bStatus === 'cancelled'
                                                        ? ['Cancelled / Refunded', '#FEF2F2', '#DC2626']
                                                        : (($isCod && $bStatus !== 'delivered')
                                                            ? ['Pending COD', '#FFF2E6', '#D95800']
                                                            : ['Paid', '#ECFDF5', '#047857']);
                                                ?>
                                                    <tr>
                                                        <td class="ps-3 py-3">
                                                            <div class="fw-bold font-monospace small" style="color:#003B95;"><?= h($bo['order_code']) ?></div>
                                                            <div class="text-muted" style="font-size:0.74rem;"><?= !empty($bo['created_at']) ? date('d M Y, h:i A', strtotime($bo['created_at'])) : '' ?></div>
                                                        </td>
                                                        <td class="py-3">
                                                            <div class="fw-semibold small text-dark"><?= h($bo['store_name'] ?? 'Store') ?></div>
                                                            <div class="text-muted" style="font-size:0.74rem;"><?= h($bo['store_subdomain'] ?? '') ?>.com</div>
                                                        </td>
                                                        <td class="py-3">
                                                            <div class="fw-semibold small text-dark"><?= h($bo['buyer_name']) ?></div>
                                                            <div class="text-muted" style="font-size:0.74rem;"><?= h($bo['buyer_phone']) ?><?= !empty($bo['buyer_email']) ? ' · ' . h($bo['buyer_email']) : '' ?></div>
                                                        </td>
                                                        <td class="py-3">
                                                            <span class="badge rounded-pill bg-light text-dark border" style="font-size:0.72rem;"><?= h($bMethod) ?></span>
                                                            <span class="badge rounded-pill ms-1" style="background:<?= $payTag[1] ?>;color:<?= $payTag[2] ?>;font-size:0.72rem;"><?= $payTag[0] ?></span>
                                                        </td>
                                                        <td class="pe-3 py-3 text-end fw-bold" style="color:#07193A;">
                                                            <?= formatINR((float)$bo['total_amount']) ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- FULL STORE, USER & PAYMENT REVIEW MODAL -->
                    <div class="modal fade" id="saReviewModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                <div class="modal-header border-bottom">
                                    <div>
                                        <h5 class="modal-title fw-bold mb-0"><i class="bi bi-shield-check me-2 text-primary"></i>Payment, Store &amp; User Review</h5>
                                        <div class="small text-muted font-monospace" id="revHeaderRef"></div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <!-- 1. Payment Summary -->
                                    <div class="p-3 rounded-3 mb-3" style="background:#F8FAFF;border:1px solid #DCE5F4;">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                            <div class="fw-bold small text-uppercase" style="color:#003B95;letter-spacing:0.04em;"><i class="bi bi-credit-card-2-front me-1"></i>Payment Details</div>
                                            <span class="badge rounded-pill px-3 py-1" id="revPayStatus" style="background:#ECFDF5;color:#047857;"></span>
                                        </div>
                                        <div class="row g-2 small">
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Plan</span><strong id="revPlan"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Method</span><strong id="revMethod"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Paid On</span><strong id="revDate"></strong></div>
                                            <div class="col-6 col-md-3"><span class="text-muted d-block">Subtotal</span><strong id="revSub"></strong></div>
                                            <div class="col-6 col-md-3"><span class="text-muted d-block">Discount</span><strong id="revDisc"></strong></div>
                                            <div class="col-6 col-md-3"><span class="text-muted d-block">GST (18%)</span><strong id="revGst"></strong></div>
                                            <div class="col-6 col-md-3"><span class="text-muted d-block">Total Paid</span><strong class="text-success" id="revTotal"></strong></div>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <!-- 2. User / Seller Details -->
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 h-100" style="background:#FAFBFD;border:1px solid #E2E8F0;">
                                                <div class="fw-bold small text-uppercase mb-2" style="color:#07193A;letter-spacing:0.04em;"><i class="bi bi-person-badge me-1 text-primary"></i>User / Seller Details</div>
                                                <div class="small mb-2"><span class="text-muted d-block">Full Name</span><strong id="revSellerName"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Login Email</span><strong id="revEmail"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Phone / WhatsApp</span><strong id="revPhone"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">GST Number</span><strong id="revGstNum"></strong></div>
                                                <div class="small mb-0"><span class="text-muted d-block">Registered Business Address</span><span id="revRegAddr"></span></div>
                                            </div>
                                        </div>
                                        <!-- 3. Store & Dashboard Details -->
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 h-100" style="background:#FAFBFD;border:1px solid #E2E8F0;">
                                                <div class="fw-bold small text-uppercase mb-2" style="color:#07193A;letter-spacing:0.04em;"><i class="bi bi-shop-window me-1 text-warning"></i>Store &amp; Dashboard Details</div>
                                                <div class="small mb-2"><span class="text-muted d-block">Store Name</span><strong id="revStoreName"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Subdomain</span><strong class="font-monospace text-primary" id="revSubdomain"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Business Category &amp; Status</span><strong id="revBizType"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Store Location / Address</span><span id="revLocation"></span></div>
                                                <div class="small mb-0"><span class="text-muted d-block">Dashboard Metrics</span><strong id="revMetrics"></strong></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-top d-flex justify-content-between flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                                    <div class="d-flex gap-2">
                                        <a href="#" target="_blank" id="revStorefrontLink" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i>Live Storefront
                                        </a>
                                        <a href="#" id="revDashboardLink" class="btn btn-sm btn-primary rounded-pill px-3">
                                            <i class="bi bi-speedometer2 me-1"></i>Open Seller Dashboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            const payRows = Array.from(document.querySelectorAll('.sa-pay-row'));
                            const planSel = document.getElementById('saPayPlanFilter');
                            const methSel = document.getElementById('saPayMethodFilter');
                            const searchIn = document.getElementById('saPaySearch');

                            function filterSaPayments() {
                                const pl = (planSel?.value || '').toLowerCase();
                                const me = (methSel?.value || '').toLowerCase();
                                const q  = (searchIn?.value || '').trim().toLowerCase();
                                payRows.forEach((tr) => {
                                    const ok = (!pl || tr.dataset.plan === pl)
                                        && (!me || tr.dataset.method === me)
                                        && (!q || (tr.dataset.search || '').includes(q));
                                    tr.classList.toggle('d-none', !ok);
                                });
                            }
                            planSel?.addEventListener('change', filterSaPayments);
                            methSel?.addEventListener('change', filterSaPayments);
                            searchIn?.addEventListener('input', filterSaPayments);

                            // Open Store, User & Payment Review Modal
                            const revModalEl = document.getElementById('saReviewModal');
                            const revModal   = revModalEl ? new bootstrap.Modal(revModalEl) : null;
                            document.querySelectorAll('.sa-open-review-btn').forEach((btn) => {
                                btn.addEventListener('click', () => {
                                    const tr = btn.closest('tr[data-review]');
                                    if (!tr) return;
                                    const d = JSON.parse(tr.dataset.review || '{}');
                                    document.getElementById('revHeaderRef').textContent = `${d.payment_ref || ''} · ${d.store_name || ''}`;
                                    document.getElementById('revPayStatus').textContent = d.payment_status || 'PAID';
                                    document.getElementById('revPlan').textContent = d.plan_label || '—';
                                    document.getElementById('revMethod').textContent = d.payment_method || '—';
                                    document.getElementById('revDate').textContent = d.paid_at || '—';
                                    document.getElementById('revSub').textContent = d.subtotal || '—';
                                    document.getElementById('revDisc').textContent = d.discount || '₹0';
                                    document.getElementById('revGst').textContent = d.gst || '—';
                                    document.getElementById('revTotal').textContent = d.total_paid || '—';
                                    document.getElementById('revSellerName').textContent = d.seller_name || '—';
                                    document.getElementById('revEmail').textContent = d.owner_email || '—';
                                    document.getElementById('revPhone').textContent = [d.phone, d.whatsapp && d.whatsapp !== d.phone ? ('WA: ' + d.whatsapp) : ''].filter(Boolean).join(' · ');
                                    document.getElementById('revGstNum').textContent = d.gst_number || 'Not provided';
                                    document.getElementById('revRegAddr').textContent = d.registered_address || 'Not provided';
                                    document.getElementById('revStoreName').textContent = d.store_name || '—';
                                    document.getElementById('revSubdomain').textContent = (d.subdomain || '') + '.com';
                                    document.getElementById('revBizType').textContent = `${d.business_type || 'Online Store'} · ${d.vendor_status || 'ACTIVE'}`;
                                    document.getElementById('revLocation').textContent = [d.location, d.address !== '—' ? d.address : ''].filter(Boolean).join(' — ');
                                    document.getElementById('revMetrics').textContent = `${d.product_count ?? 0} products · ${d.order_count ?? 0} orders (${d.order_revenue || '₹0'})`;

                                    const dashLink = document.getElementById('revDashboardLink');
                                    const storeLink = document.getElementById('revStorefrontLink');
                                    if (dashLink) dashLink.href = 'index.php?impersonate_vendor=' + encodeURIComponent(d.vendor_id || 0);
                                    if (storeLink) storeLink.href = '../store/' + encodeURIComponent(d.subdomain || '');
                                    revModal?.show();
                                });
                            });

                            // Export CSV
                            document.getElementById('saExportPaymentsCsv')?.addEventListener('click', () => {
                                const header = ['Payment Ref', 'Date', 'Store', 'Subdomain', 'Seller', 'Email', 'Plan', 'Method', 'Subtotal', 'GST', 'Total Paid', 'Status'];
                                const lines = [header.join(',')];
                                payRows.forEach((tr) => {
                                    if (tr.classList.contains('d-none')) return;
                                    const d = JSON.parse(tr.dataset.review || '{}');
                                    lines.push([d.payment_ref, d.paid_at, d.store_name, d.subdomain, d.seller_name, d.owner_email, d.plan_label, d.payment_method, d.subtotal, d.gst, d.total_paid, d.payment_status]
                                        .map((v) => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(','));
                                });
                                const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                                const a = document.createElement('a');
                                a.href = URL.createObjectURL(blob);
                                a.download = 'smartb-platform-payments.csv';
                                a.click();
                                URL.revokeObjectURL(a.href);
                            });
                        });
                    </script>

                <!-- =========================================================
                     SECTION 4: PRICING & PROMOTIONAL OFFERS
                     ========================================================= -->
                <?php elseif ($section === 'pricing'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Pricing Plans &amp; Promotional Offers</h1>
                            <p class="sa-page-sub">Edit subscription prices shown on the public Pricing page and launch discount codes or promo banners.</p>
                        </div>
                        <a href="/pricing" target="_blank" class="sa-btn-ghost">
                            <i class="bi bi-box-arrow-up-right"></i> Preview Live Pricing Page
                        </a>
                    </div>

                    <!-- Editable Pricing Plans -->
                    <div class="row g-3 mb-4">
                        <?php foreach ($plans as $tierKey => $planMeta): ?>
                            <div class="col-12 col-lg-4">
                                <div class="sa-card h-100">
                                    <div class="sa-card-header">
                                        <span class="sa-plan-badge" style="background: <?= $planMeta['badge_bg'] ?>; color: <?= $planMeta['badge_color'] ?>;">
                                            <?= h(strtoupper($tierKey)) ?> TIER
                                        </span>
                                        <?php if (!empty($planMeta['is_popular'])): ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Most Popular</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="sa-card-body">
                                        <form method="POST" action="/sadm012/pricing">
                                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="action" value="update_platform_plan">
                                            <input type="hidden" name="tier_key" value="<?= h($tierKey) ?>">

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Plan Name</label>
                                                <input type="text" class="form-control rounded-3" name="label" value="<?= h($planMeta['label']) ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Short Tagline</label>
                                                <input type="text" class="form-control rounded-3" name="subtitle" value="<?= h($planMeta['subtitle']) ?>">
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold">Monthly (₹)</label>
                                                    <input type="number" step="1" min="0" class="form-control rounded-3" name="monthly_price" value="<?= (int)$planMeta['monthly_price'] ?>" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold">Yearly (₹/mo)</label>
                                                    <input type="number" step="1" min="0" class="form-control rounded-3" name="yearly_price" value="<?= (int)$planMeta['yearly_price'] ?>" required>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" role="switch" id="pop_<?= h($tierKey) ?>" name="is_popular" value="1" <?= !empty($planMeta['is_popular']) ? 'checked' : '' ?>>
                                                <label class="form-check-label small fw-semibold" for="pop_<?= h($tierKey) ?>">Highlight as "Most Popular"</label>
                                            </div>
                                            <button type="submit" class="sa-btn-cobalt w-100 justify-content-center">
                                                <i class="bi bi-check2-circle"></i> Save <?= h($planMeta['label']) ?> Pricing
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Promotional Offers & Coupons -->
                    <div class="row g-4">
                        <div class="col-12 col-lg-5">
                            <div class="sa-card">
                                <div class="sa-card-header">
                                    <h2 class="sa-card-title"><i class="bi bi-gift-fill" style="color: var(--sa-accent);"></i> Create Promotional Offer</h2>
                                </div>
                                <div class="sa-card-body">
                                    <form method="POST" action="/sadm012/pricing">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="create_offer">

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Offer / Coupon Code *</label>
                                            <input type="text" class="form-control rounded-3 text-uppercase" name="code" required placeholder="e.g. DIWALI25">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Offer Headline *</label>
                                            <input type="text" class="form-control rounded-3" name="title" required placeholder="e.g. 25% Off for New Sellers">
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold">Discount Type</label>
                                                <select class="form-select rounded-3" name="discount_type">
                                                    <option value="percent">Percentage (%)</option>
                                                    <option value="flat">Flat Amount (₹)</option>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold">Discount Value *</label>
                                                <input type="number" step="1" min="1" class="form-control rounded-3" name="discount_value" required value="20">
                                            </div>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold">Applies To</label>
                                                <select class="form-select rounded-3" name="applicable_tier">
                                                    <option value="all">All Plans</option>
                                                    <option value="starter">Starter Only</option>
                                                    <option value="growth">Growth Only</option>
                                                    <option value="pro">Pro Brand Only</option>
                                                </select>
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold">Valid Until</label>
                                                <input type="date" class="form-control rounded-3" name="expires_at" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                                            </div>
                                        </div>
                                        <div class="form-check form-switch mb-4">
                                            <input class="form-check-input" type="checkbox" role="switch" id="offerBannerSwitch" name="show_banner" value="1" checked>
                                            <label class="form-check-label small fw-semibold" for="offerBannerSwitch">Display as live promo banner on Pricing page</label>
                                        </div>
                                        <button type="submit" class="sa-btn-primary w-100 justify-content-center">
                                            <i class="bi bi-plus-circle-fill"></i> Launch Offer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-7">
                            <div class="sa-card">
                                <div class="sa-card-header">
                                    <h2 class="sa-card-title"><i class="bi bi-ticket-perforated-fill text-primary"></i> Active &amp; Past Offers (<?= count($offers) ?>)</h2>
                                </div>
                                <div class="table-responsive">
                                    <table class="sa-table">
                                        <thead>
                                            <tr>
                                                <th>Code &amp; Title</th>
                                                <th>Discount</th>
                                                <th>Banner</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($offers)): ?>
                                                <tr><td colspan="5" class="text-center text-muted small py-4">No offers created yet.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($offers as $of): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="mb-1"><span class="sa-coupon-code"><?= h($of['code']) ?></span></div>
                                                            <div class="small fw-semibold text-dark"><?= h($of['title']) ?></div>
                                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                                Plan: <?= h(ucfirst($of['applicable_tier'])) ?>
                                                                <?= !empty($of['expires_at']) ? ' · Exp: ' . h(date('d M Y', strtotime($of['expires_at']))) : '' ?>
                                                            </div>
                                                        </td>
                                                        <td class="fw-bold text-dark">
                                                            <?= $of['discount_type'] === 'flat' ? formatINR((float)$of['discount_value']) . ' OFF' : (int)$of['discount_value'] . '% OFF' ?>
                                                        </td>
                                                        <td>
                                                            <form method="POST" action="/sadm012/pricing">
                                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                                <input type="hidden" name="action" value="toggle_offer">
                                                                <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
                                                                <input type="hidden" name="field" value="show_banner">
                                                                <input type="hidden" name="new_value" value="<?= !empty($of['show_banner']) ? '0' : '1' ?>">
                                                                <button type="submit" class="sa-toggle-btn <?= !empty($of['show_banner']) ? 'is-on' : '' ?>">
                                                                    <i class="bi bi-megaphone"></i> <?= !empty($of['show_banner']) ? 'Live' : 'Off' ?>
                                                                </button>
                                                            </form>
                                                        </td>
                                                        <td>
                                                            <form method="POST" action="/sadm012/pricing">
                                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                                <input type="hidden" name="action" value="toggle_offer">
                                                                <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
                                                                <input type="hidden" name="field" value="is_active">
                                                                <input type="hidden" name="new_value" value="<?= !empty($of['is_active']) ? '0' : '1' ?>">
                                                                <button type="submit" class="sa-toggle-btn <?= !empty($of['is_active']) ? 'is-on' : '' ?>">
                                                                    <?= !empty($of['is_active']) ? 'Active' : 'Paused' ?>
                                                                </button>
                                                            </form>
                                                        </td>
                                                        <td class="text-end">
                                                            <form method="POST" action="/sadm012/pricing" onsubmit="return confirm('Delete this offer?');">
                                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                                <input type="hidden" name="action" value="delete_offer">
                                                                <input type="hidden" name="offer_id" value="<?= (int)$of['id'] ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" style="width:32px;height:32px;">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION 5: SUPPORT MESSAGING PLATFORM
                     ========================================================= -->
                <?php elseif ($section === 'messages'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Seller Support Messages</h1>
                            <p class="sa-page-sub">Direct messaging between Seller Admins and Super Admin to resolve issues quickly.</p>
                        </div>
                    </div>

                    <div class="sa-card">
                        <div class="sa-chat-layout">
                            <!-- Left: Seller Threads -->
                            <div class="sa-chat-list">
                                <?php foreach ($chatThreads as $th):
                                    $v = $th['vendor'];
                                    $isSel = ((int)$v['id'] === $activeChatVendorId);
                                ?>
                                    <a href="/sadm012/messages?vendor_id=<?= (int)$v['id'] ?>"
                                       class="sa-chat-thread-item <?= $isSel ? 'active' : '' ?>">
                                        <div class="sa-avatar" style="width:38px;height:38px;font-size:0.8rem;background: <?= h($v['theme_primary'] ?: '#003B95') ?>;">
                                            <?php if (!empty($v['logo_path'])): ?>
                                                <img src="/<?= h($v['logo_path']) ?>" alt="<?= h($v['name']) ?>">
                                            <?php else: ?>
                                                <?= h($v['logo_initials'] ?: makeInitials($v['name'])) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center gap-1">
                                                <span class="fw-bold small text-truncate"><?= h($v['name']) ?></span>
                                                <?php if ($th['unread'] > 0 && !$isSel): ?>
                                                    <span class="sa-nav-badge is-alert"><?= $th['unread'] ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size: 0.76rem;">
                                                <?= $th['last_role'] === 'superadmin' ? 'You: ' : '' ?><?= h($th['last_msg']) ?>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <!-- Right: Active Conversation -->
                            <div class="sa-chat-pane">
                                <?php if ($activeChatVendorId > 0 && isset($sellersById[$activeChatVendorId])):
                                    $chatVendor = $sellersById[$activeChatVendorId];
                                    $cvTier = isset($plans[$chatVendor['plan_tier'] ?? 'starter']) ? $chatVendor['plan_tier'] : 'starter';
                                ?>
                                    <div class="sa-chat-head">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="fw-bold text-dark"><?= h($chatVendor['name']) ?></div>
                                            <span class="sa-plan-badge" style="background: <?= $plans[$cvTier]['badge_bg'] ?>; color: <?= $plans[$cvTier]['badge_color'] ?>;">
                                                <?= h($plans[$cvTier]['label']) ?>
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="/sadm012/activity?vendor_id=<?= $activeChatVendorId ?>" class="sa-btn-ghost py-1 px-2.5" style="font-size:0.78rem;">
                                                <i class="bi bi-clock-history"></i> Activity
                                            </a>
                                            <a href="/store/<?= urlencode($chatVendor['subdomain']) ?>" target="_blank" class="sa-btn-ghost py-1 px-2.5" style="font-size:0.78rem;">
                                                <i class="bi bi-box-arrow-up-right"></i> Store
                                            </a>
                                        </div>
                                    </div>

                                    <div class="sa-chat-messages" id="saChatScroll">
                                        <?php if (empty($chatMessages)): ?>
                                            <div class="text-center text-muted small my-auto py-5">
                                                <i class="bi bi-chat-square-dots fs-2 d-block mb-2 opacity-50"></i>
                                                No messages with <?= h($chatVendor['name']) ?> yet. Send a message below to start the conversation.
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($chatMessages as $msg):
                                                $isAdmin = ($msg['sender_role'] === 'superadmin');
                                            ?>
                                                <div class="sa-msg-bubble <?= $isAdmin ? 'from-superadmin' : 'from-vendor' ?>">
                                                    <div><?= nl2br(h($msg['message'])) ?></div>
                                                    <div class="sa-msg-meta">
                                                        <?= $isAdmin ? 'Super Admin' : h($chatVendor['name']) ?> ·
                                                        <?= !empty($msg['created_at']) ? date('d M, h:i A', strtotime($msg['created_at'])) : '' ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <form method="POST" action="messages?vendor_id=<?= $activeChatVendorId ?>" class="sa-chat-composer">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="send_support_reply">
                                        <input type="hidden" name="vendor_id" value="<?= $activeChatVendorId ?>">
                                        <input type="text" name="message" class="form-control rounded-pill px-3" required
                                               placeholder="Type your reply to <?= h($chatVendor['name']) ?>...">
                                        <button type="submit" class="sa-btn-cobalt px-3.5">
                                            <i class="bi bi-send-fill"></i> Send
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="p-5 text-center text-muted small my-auto">Select a seller thread on the left.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <!-- =========================================================
                     SECTION 6: SELLER ACTIVITY HISTORY
                     ========================================================= -->
                <?php elseif ($section === 'activity'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Seller Activity History</h1>
                            <p class="sa-page-sub">Complete audit log of logins, store profile edits, product updates, and support requests across all seller accounts.</p>
                        </div>
                    </div>

                    <div class="sa-card">
                        <form method="GET" action="index.php" class="sa-filter-bar">
                            <input type="hidden" name="section" value="activity">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select name="vendor_id" class="form-select form-select-sm rounded-pill" style="width: auto; min-width: 190px;" onchange="this.form.submit()">
                                    <option value="0">All Sellers</option>
                                    <?php foreach ($sellers as $s): ?>
                                        <option value="<?= (int)$s['id'] ?>" <?= $filterActVendor === (int)$s['id'] ? 'selected' : '' ?>>
                                            <?= h($s['name']) ?> (<?= h($s['subdomain']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="action_type" class="form-select form-select-sm rounded-pill" style="width: auto; min-width: 170px;" onchange="this.form.submit()">
                                    <option value="">All Action Types</option>
                                    <?php foreach ($actionBadgeMap as $ak => $am): ?>
                                        <option value="<?= h($ak) ?>" <?= $filterActType === $ak ? 'selected' : '' ?>><?= h($am['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($filterActVendor > 0 || $filterActType !== ''): ?>
                                    <a href="/sadm012/activity" class="sa-btn-ghost py-1 px-3" style="font-size:0.78rem;">Clear Filters</a>
                                <?php endif; ?>
                            </div>
                            <span class="small text-muted fw-semibold"><?= count($activityLogs) ?> events shown</span>
                        </form>

                        <div class="table-responsive">
                            <table class="sa-table">
                                <thead>
                                    <tr>
                                        <th>Seller Account</th>
                                        <th>Action</th>
                                        <th>Activity Details</th>
                                        <th>Timestamp</th>
                                        <th class="text-end">Super Admin Control</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($activityLogs)): ?>
                                        <tr><td colspan="5" class="text-center text-muted small py-5">No matching activity records found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($activityLogs as $log):
                                            $badge = $actionBadgeMap[$log['action_type']] ?? ['label' => $log['action_type'], 'bg' => '#F1F5F9', 'color' => '#475569', 'icon' => 'bi-activity'];
                                            $jumpTab = match ($log['action_type']) {
                                                'product_create', 'product_update', 'product_delete' => 'products',
                                                'order_update' => 'orders',
                                                'support_message' => 'support',
                                                default => 'store',
                                            };
                                            $logPayload = [
                                                'id'          => (int)$log['id'],
                                                'action_type' => $log['action_type'],
                                                'summary'     => $log['summary'],
                                                'details'     => $log['details'] ?? '',
                                            ];
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="sa-avatar" style="width:34px;height:34px;font-size:0.74rem;background: <?= h($log['theme_primary'] ?: '#003B95') ?>;">
                                                            <?= h($log['logo_initials'] ?: makeInitials($log['vendor_name'])) ?>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold small text-dark"><?= h($log['vendor_name']) ?></div>
                                                            <div class="text-muted" style="font-size: 0.72rem;"><?= h($log['vendor_subdomain']) ?>.com</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="sa-act-pill" style="background: <?= $badge['bg'] ?>; color: <?= $badge['color'] ?>;">
                                                        <i class="bi <?= $badge['icon'] ?>"></i> <?= h($badge['label']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold small text-dark"><?= h($log['summary']) ?></div>
                                                    <?php if (!empty($log['details'])): ?>
                                                        <div class="text-muted" style="font-size: 0.78rem;"><?= h($log['details']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted small" style="white-space: nowrap;">
                                                    <?= !empty($log['created_at']) ? date('d M Y, h:i A', strtotime($log['created_at'])) : '' ?>
                                                </td>
                                                <td class="text-end" style="white-space: nowrap;">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="index.php?impersonate_vendor=<?= (int)$log['vendor_id'] ?>&tab=<?= h($jumpTab) ?>"
                                                           class="sa-btn-ghost py-1 px-2.5" style="font-size:0.75rem;" title="Open seller studio to edit this item">
                                                            <i class="bi bi-box-arrow-up-right"></i> Edit in Store
                                                        </a>
                                                        <button type="button"
                                                                class="sa-btn-ghost py-1 px-2 edit-activity-btn"
                                                                style="font-size:0.75rem;"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editActivityModal"
                                                                data-log='<?= h(json_encode($logPayload, JSON_UNESCAPED_SLASHES)) ?>'
                                                                title="Edit Log Entry">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <form method="POST" action="/sadm012/activity" class="d-inline" onsubmit="return confirm('Delete this activity log entry?');">
                                                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                            <input type="hidden" name="action" value="delete_activity_log">
                                                            <input type="hidden" name="log_id" value="<?= (int)$log['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" style="width:28px;height:28px;padding:0;" title="Delete Log">
                                                                <i class="bi bi-trash" style="font-size:0.75rem;"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>
</div>

<!-- Slide-Over Drawer: Manage Seller Plan & Feature Access (used in All Sellers) -->
<div class="offcanvas offcanvas-end sa-offcanvas" tabindex="-1" id="managePlanDrawer" aria-labelledby="managePlanLabel">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" id="managePlanLabel">Manage Plan &amp; Access</h5>
            <div class="small text-muted" id="mpSellerMeta">Seller details</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST" action="/sadm012/sellers" id="managePlanForm">
            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="update_vendor_plan">
            <input type="hidden" name="vendor_id" id="mpVendorId" value="">

            <label class="form-label small fw-bold text-uppercase text-muted mb-2">Pricing Plan</label>
            <div class="sa-plan-radio-grid mb-3">
                <?php foreach ($plans as $tierKey => $planMeta): ?>
                    <div class="sa-plan-option">
                        <input type="radio" name="plan_tier" id="mpTier_<?= h($tierKey) ?>" value="<?= h($tierKey) ?>" class="mp-tier-radio">
                        <label for="mpTier_<?= h($tierKey) ?>">
                            <span class="fw-bold small text-dark"><?= h($planMeta['label']) ?></span>
                            <span class="text-muted" style="font-size: 0.74rem;"><?= formatINR($planMeta['monthly_price']) ?>/mo</span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold" for="mpBillingCycle">Billing Cycle</label>
                    <select class="form-select rounded-3" name="billing_cycle" id="mpBillingCycle">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold" for="mpPlanPrice">Monthly Rate (₹)</label>
                    <input type="number" step="1" min="0" class="form-control rounded-3" name="plan_price" id="mpPlanPrice" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold" for="mpStatus">Store Status</label>
                <select class="form-select rounded-3" name="status" id="mpStatus">
                    <option value="active">Active (Live &amp; Billed)</option>
                    <option value="trial">Trial (Free Evaluation)</option>
                    <option value="suspended">Suspended (Paused)</option>
                </select>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label small fw-bold text-uppercase text-muted mb-0">Feature Permissions</label>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" id="applyPlanDefaultsBtn">Apply plan defaults</button>
            </div>

            <div class="mb-4">
                <?php foreach ($features as $fKey => $fMeta): ?>
                    <div class="sa-feature-switch-row">
                        <label for="mpFeat_<?= h($fKey) ?>">
                            <i class="bi <?= h($fMeta['icon']) ?> text-primary"></i>
                            <?= h($fMeta['label']) ?>
                        </label>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="<?= h($fKey) ?>" id="mpFeat_<?= h($fKey) ?>" value="1">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="sa-btn-cobalt w-100 justify-content-center py-2.5">
                <i class="bi bi-check2-circle"></i> Save Plan &amp; Permissions
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const PLAN_CATALOG = <?= json_encode($plans, JSON_UNESCAPED_SLASHES) ?>;
    const FEATURE_KEYS = <?= json_encode(array_keys($features)) ?>;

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

    // Overview Revenue Chart
    const ctx = document.getElementById('planRevenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: [PLAN_CATALOG.starter.label, PLAN_CATALOG.growth.label, PLAN_CATALOG.pro.label],
                datasets: [{
                    data: [
                        <?= (float)$tierStats['starter']['revenue'] ?>,
                        <?= (float)$tierStats['growth']['revenue'] ?>,
                        <?= (float)$tierStats['pro']['revenue'] ?>
                    ],
                    backgroundColor: ['#003B95', '#FF7A00', '#047857'],
                    borderWidth: 3,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                cutout: '66%',
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => ' ₹' + Number(c.raw || 0).toLocaleString('en-IN') + '/mo'
                        }
                    }
                }
            }
        });
    }

    // Sellers Search & Filter Chips
    const searchInput = document.getElementById('sellerSearchInput');
    const filterChips = document.querySelectorAll('#sellerFilterChips .sa-filter-chip');
    const sellerRows  = document.querySelectorAll('#sellersTable .seller-row');
    let activeFilter  = 'all';

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        sellerRows.forEach(row => {
            const matchText = !q || row.dataset.search.includes(q);
            let matchChip = true;
            if (activeFilter === 'starter' || activeFilter === 'growth' || activeFilter === 'pro') {
                matchChip = row.dataset.tier === activeFilter;
            } else if (activeFilter === 'analytics') {
                matchChip = row.dataset.analytics === '1';
            } else if (activeFilter === 'suspended') {
                matchChip = row.dataset.status === 'suspended';
            }
            row.style.display = (matchText && matchChip) ? '' : 'none';
        });
    }
    searchInput?.addEventListener('input', applyFilters);
    filterChips.forEach(chip => {
        chip.addEventListener('click', () => {
            filterChips.forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            activeFilter = chip.dataset.filter;
            applyFilters();
        });
    });

    // Manage Plan Drawer Sync
    function getSelectedMPTier() {
        const checked = document.querySelector('#managePlanForm input[name="plan_tier"]:checked');
        return checked ? checked.value : 'starter';
    }
    function syncMP(applyFeatures) {
        const tier  = getSelectedMPTier();
        const cycle = document.getElementById('mpBillingCycle').value;
        const plan  = PLAN_CATALOG[tier] || PLAN_CATALOG.starter;
        document.getElementById('mpPlanPrice').value = Math.round(cycle === 'yearly' ? plan.yearly_price : plan.monthly_price);
        if (applyFeatures) {
            FEATURE_KEYS.forEach(k => {
                const cb = document.getElementById('mpFeat_' + k);
                if (cb) cb.checked = Boolean(plan.defaults[k]);
            });
        }
    }
    document.querySelectorAll('.manage-plan-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const seller = JSON.parse(btn.dataset.seller);
            document.getElementById('mpVendorId').value = seller.id;
            document.getElementById('mpSellerMeta').textContent = seller.name + ' · ' + seller.subdomain + '.com';
            const r = document.getElementById('mpTier_' + seller.plan_tier);
            if (r) r.checked = true;
            document.getElementById('mpBillingCycle').value = seller.billing_cycle;
            document.getElementById('mpPlanPrice').value    = Math.round(seller.plan_price);
            document.getElementById('mpStatus').value       = seller.status;
            FEATURE_KEYS.forEach(k => {
                const cb = document.getElementById('mpFeat_' + k);
                if (cb) cb.checked = Boolean(seller[k]);
            });
        });
    });
    document.querySelectorAll('.mp-tier-radio').forEach(r => r.addEventListener('change', () => syncMP(true)));
    document.getElementById('mpBillingCycle')?.addEventListener('change', () => syncMP(false));
    document.getElementById('applyPlanDefaultsBtn')?.addEventListener('click', () => syncMP(true));

    // Dedicated Onboard Page Sync
    function syncOnboardPage(applyFeatures) {
        const checked = document.querySelector('#onboardPageForm input[name="plan_tier"]:checked');
        const tier    = checked ? checked.value : 'growth';
        const cycle   = document.getElementById('obCycle')?.value || 'monthly';
        const plan    = PLAN_CATALOG[tier] || PLAN_CATALOG.growth;
        const priceEl = document.getElementById('obPrice');
        if (priceEl) priceEl.value = Math.round(cycle === 'yearly' ? plan.yearly_price : plan.monthly_price);
        if (applyFeatures) {
            FEATURE_KEYS.forEach(k => {
                const cb = document.getElementById('obFeat_' + k);
                if (cb) cb.checked = Boolean(plan.defaults[k]);
            });
        }
    }
    document.querySelectorAll('.ob-tier-radio').forEach(r => r.addEventListener('change', () => syncOnboardPage(true)));
    document.getElementById('obCycle')?.addEventListener('change', () => syncOnboardPage(false));

    const obName = document.getElementById('obName');
    const obSub  = document.getElementById('obSubdomain');
    let subEdited = false;
    obSub?.addEventListener('input', () => { subEdited = true; });
    obName?.addEventListener('input', () => {
        if (!subEdited && obSub) {
            obSub.value = obName.value.toLowerCase().replace(/[^a-z0-9]+/g, '').slice(0, 24);
        }
    });

    // Auto-scroll chat pane to bottom
    const chatScroll = document.getElementById('saChatScroll');
    if (chatScroll) {
        chatScroll.scrollTop = chatScroll.scrollHeight;
    }

    // Edit Activity Log Modal
    document.querySelectorAll('.edit-activity-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const log = JSON.parse(btn.dataset.log);
            document.getElementById('editActLogId').value   = log.id;
            document.getElementById('editActType').value    = log.action_type;
            document.getElementById('editActSummary').value = log.summary;
            document.getElementById('editActDetails').value = log.details || '';
        });
    });
</script>

<!-- Modal: Edit Seller Activity Log Entry -->
<div class="modal fade" id="editActivityModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Activity Log Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="/sadm012/activity">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="edit_activity_log">
                    <input type="hidden" name="log_id" id="editActLogId" value="">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Action Type</label>
                        <select name="action_type" id="editActType" class="form-select rounded-3">
                            <?php foreach ($actionBadgeMap as $ak => $am): ?>
                                <option value="<?= h($ak) ?>"><?= h($am['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Summary *</label>
                        <input type="text" name="summary" id="editActSummary" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Details / Admin Notes</label>
                        <textarea name="details" id="editActDetails" rows="3" class="form-control rounded-3"></textarea>
                    </div>
                    <button type="submit" class="sa-btn-cobalt w-100 justify-content-center py-2">
                        <i class="bi bi-check2-circle"></i> Save Activity Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Mobile Bottom Navigation Bar (workspace-aware, thumb-accessible) -->
<nav class="sa-mobile-bottom-nav" aria-label="Mobile navigation">
    <?php if ($workspace === 'resellers'): ?>
        <a href="/sadm012/reseller-overview" class="<?= $section === 'reseller-overview' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Overview</span>
        </a>
        <a href="/sadm012/resellers" class="<?= $section === 'resellers' ? 'active' : '' ?>">
            <i class="bi bi-diagram-3-fill"></i>
            <span>Channel Partners</span>
            <?php if ($rsPendingCount > 0): ?><span class="sa-mbn-dot"></span><?php endif; ?>
        </a>
        <a href="/sadm012/subscriptions" class="<?= $section === 'subscriptions' ? 'active' : '' ?>">
            <i class="bi bi-arrow-repeat"></i>
            <span>Subs</span>
            <?php if ($rsExpiringCount > 0): ?><span class="sa-mbn-dot"></span><?php endif; ?>
        </a>
        <a href="/sadm012/wallets" class="<?= $section === 'wallets' ? 'active' : '' ?>">
            <i class="bi bi-cash-coin"></i>
            <span>Wallets</span>
        </a>
        <a href="/sadm012/reseller-messages" class="<?= $section === 'reseller-messages' ? 'active' : '' ?>">
            <i class="bi bi-chat-left-text-fill"></i>
            <span>Support</span>
            <?php if ($rsUnreadMsgs > 0): ?><span class="sa-mbn-dot"></span><?php endif; ?>
        </a>
    <?php else: ?>
        <a href="/sadm012/overview" class="<?= $section === 'overview' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Overview</span>
        </a>
        <a href="/sadm012/sellers" class="<?= $section === 'sellers' ? 'active' : '' ?>">
            <i class="bi bi-shop-window"></i>
            <span>Sellers</span>
        </a>
        <a href="/sadm012/payments" class="<?= $section === 'payments' ? 'active' : '' ?>">
            <i class="bi bi-wallet2"></i>
            <span>Payments</span>
        </a>
        <a href="/sadm012/pricing" class="<?= $section === 'pricing' ? 'active' : '' ?>">
            <i class="bi bi-tags-fill"></i>
            <span>Pricing</span>
        </a>
        <a href="/sadm012/messages" class="<?= $section === 'messages' ? 'active' : '' ?>">
            <i class="bi bi-chat-left-text-fill"></i>
            <span>Inbox</span>
            <?php if ($totalUnreadMsgs > 0): ?><span class="sa-mbn-dot"></span><?php endif; ?>
        </a>
    <?php endif; ?>
</nav>
    <script src="/assets/js/live-sync.js?v=1" data-live-sync="superadmin"></script>
</body>
</html>
