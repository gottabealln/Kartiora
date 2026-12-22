<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" id="resellerFaviconLink" type="image/png" href="/favicon.png">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= h($reseller['business_name']) ?> — Channel Partner Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/superadmin/assets/superadmin.css?v=20261207b" rel="stylesheet">
    <style id="resellerDynamicPalette">
        :root {
            --sa-primary: <?= h($rsPrimary) ?>;
            --sa-primary-dark: <?= h($rsPrimaryDark) ?>;
            --sa-primary-soft: <?= h($rsPrimarySoft) ?>;
            --sa-accent: <?= h($rsAccent) ?>;
            --sa-accent-hover: <?= h($rsAccentHover) ?>;
            --sa-accent-soft: <?= h($rsAccentSoft) ?>;
            --sa-ink: <?= h($rsInk) ?>;
            --sa-bg: <?= h($rsCanvasBg) ?>;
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
</head>
<body>
    <?php
        $__rExpRaw = $reseller['subscription_expires_at'] ?? null;
        $__rDaysLeft = $__rExpRaw ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($__rExpRaw)->startOfDay(), false) : null;
    ?>
    @include('partials.subscription-renewal-alert', [
        'subDaysLeft'   => $__rDaysLeft,
        'subExpiresAt'  => $__rExpRaw ? \Carbon\Carbon::parse($__rExpRaw)->format('M j, Y') : null,
        'subPlanLabel'  => 'Channel Partner Subscription',
        'subRenewUrl'   => '/reseller/payment-gateway?recharge=1',
        'subStorageKey' => 'krt_renewal_reseller_' . ($reseller['id'] ?? 0),
    ])
    <?php if (!empty($isImpersonatingReseller)): ?>
        <div class="py-2 px-3" style="background:var(--sa-ink);color:#fff;position:relative;z-index:1060;">
            <div class="container-xl d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                    <span class="badge rounded-pill me-2" style="background:var(--sa-accent);color:#fff;">Super Admin Support Mode</span>
                    Impersonating Channel Partner: <strong><?= h($reseller['business_name']) ?></strong> (<?= h($reseller['reseller_code']) ?>)
                </div>
                <a href="/superadmin/resellers?exit_impersonate_reseller=1" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Super Admin
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="sa-sidebar-backdrop" id="saSidebarBackdrop"></div>

    <div class="sa-shell">
    <!-- LEFT SIDEBAR NAVIGATION (Identical Architecture to Super Admin Panel) -->
    <aside class="sa-sidebar" id="saSidebar">
        <div class="sa-sidebar-header gap-2">
            <a href="/reseller/overview" class="sa-brand text-decoration-none flex-grow-1" style="min-width:0;overflow:hidden;">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:24px;width:auto;display:block;flex-shrink:0;">
            </a>
            <span class="sa-role-badge flex-shrink-0" style="font-size:0.65rem;padding:0.2rem 0.5rem;">Channel Partner</span>
            <button type="button" class="btn btn-sm btn-light border d-lg-none flex-shrink-0" id="closeSidebarBtn" aria-label="Close Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <nav class="sa-sidebar-nav">
            <div class="sa-nav-section-label">Workspace</div>
            <a href="/reseller/overview" class="sa-nav-link <?= $tab === 'overview' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-grid-1x2-fill"></i> Overview &amp; Earnings</span>
            </a>
            <?php if (!empty($reseller['tier_id'])): ?>
            <a href="/reseller/network" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-diagram-3-fill"></i> My Network &amp; Invites</span>
            </a>
            <?php endif; ?>
            <a href="/reseller/customers" class="sa-nav-link <?= in_array($tab, ['customers', 'enroll'], true) ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-people-fill"></i> My Customers</span>
                <span class="sa-nav-badge"><?= $totalCustomers ?></span>
            </a>
            <a href="/reseller/support" class="sa-nav-link <?= $tab === 'support' ? 'active' : '' ?>">
                <span class="sa-nav-left"><i class="bi bi-chat-left-text-fill"></i> Support Messages</span>
                <?php $totalRsUnread = $unreadClientTotal + ($unreadPlatformMsgs ?? 0); if ($totalRsUnread > 0): ?>
                    <span class="sa-nav-badge is-alert"><?= $totalRsUnread ?></span>
                <?php endif; ?>
            </a>

            <div class="sa-nav-section-label mt-2">Subscription</div>
            <a href="/reseller/payment-gateway?recharge=1" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-arrow-repeat"></i> Plan &amp; Renewal</span>
            </a>

            <?php if (!$isStaff): ?>
                <div class="sa-nav-section-label mt-2">Team</div>
                <a href="/reseller/staff" class="sa-nav-link <?= $tab === 'staff' ? 'active' : '' ?>">
                    <span class="sa-nav-left"><i class="bi bi-person-badge-fill"></i> Staff &amp; Permissions</span>
                    <span class="sa-nav-badge"><?= count($staffList) ?></span>
                </a>
            <?php endif; ?>

            <div class="sa-nav-section-label mt-3">Quick Links</div>
            <a href="/login" target="_blank" class="sa-nav-link">
                <span class="sa-nav-left"><i class="bi bi-box-arrow-up-right"></i> Main Portal</span>
            </a>
        </nav>

        <div class="sa-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <div class="fw-bold small text-dark text-truncate"><?= h($reseller['business_name']) ?></div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">
                        <?= h($reseller['reseller_code']) ?> · <?= h($isStaff ? ($staffPerms['name'] ?? 'Staff') : $reseller['name']) ?>
                    </div>
                </div>
                <a href="/reseller/logout" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="Sign Out">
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
                <?php if ($currLogoUrl): ?>
                    <img src="<?= h($currLogoUrl) ?>" alt="" style="height:24px;max-width:110px;object-fit:contain;">
                <?php else: ?>
                    <span class="fw-bold small text-truncate" style="color:var(--sa-primary);"><?= h($reseller['business_name']) ?></span>
                <?php endif; ?>
            </div>
            <a href="/reseller/customers" class="sa-btn-primary py-1 px-3" style="font-size:0.78rem;">
                <i class="bi bi-plus-lg"></i> Enroll
            </a>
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

                <?php if ($isLowBalance): ?>
                    <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Low Wallet Balance (<?= formatINR($walletBalance) ?>):</strong> Minimum required balance is <strong><?= formatINR($minWallet) ?></strong>. New paid customer enrolments are paused until recharged by Super Admin.
                        </div>
                        <a href="/reseller/payment-gateway?recharge=1" class="btn btn-sm btn-dark rounded-pill px-3">Recharge Wallet Now</a>
                    </div>
                <?php endif; ?>

                <?php if ($tab === 'overview'): ?>
                    <?php
                        $planBuckets = [
                            'explorer'  => ['label' => 'Explorer',  'color' => '#0F4C97', 'count' => 0, 'rev' => 0.0],
                            'essential' => ['label' => 'Essential', 'color' => '#F97316', 'count' => 0, 'rev' => 0.0],
                            'ultimate'  => ['label' => 'Ultimate',  'color' => '#0F766E', 'count' => 0, 'rev' => 0.0],
                        ];
                        foreach ($customers as $c) {
                            $pk = strtolower((string) ($c['plan_key'] ?? 'explorer'));
                            if (!isset($planBuckets[$pk])) $pk = 'explorer';
                            $planBuckets[$pk]['count']++;
                            $planBuckets[$pk]['rev'] += (float) ($c['selling_price'] ?? 0);
                        }
                        $totalBucketRev = max(1.0, array_sum(array_column($planBuckets, 'rev')));
                        $totalRsUnreadOverview = ($unreadClientTotal ?? 0) + ($unreadPlatformMsgs ?? 0);
                        $rsModelForInvite = \App\Models\Reseller::find((int) ($reseller['id'] ?? 0));
                        $permInviteOverview = $rsModelForInvite ? \App\Services\InviteCodeService::getOrCreatePermanentInvite($rsModelForInvite, false) : null;
                    ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Overview &amp; Analytics</h1>
                            <p class="sa-page-sub">Real-time revenue, subdomain growth, and seller activity for <strong><?= h($reseller['business_name']) ?></strong>.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="/reseller/enroll" class="sa-btn-primary" style="background:#F97316;border-color:#F97316;"><i class="bi bi-person-plus-fill"></i> Onboard Seller</a>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-semibold">Net Earnings</span>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:32px;height:32px;background:#EEF4FF;color:#1D4ED8;font-weight:700;">₹</span>
                                </div>
                                <div class="h3 fw-bold mb-1" style="color:var(--sa-ink);"><?= formatINR($totalEarnings) ?></div>
                                <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:0.74rem;">
                                    <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;">Sales <?= formatINR($totalSales) ?></span>
                                    <span class="text-muted"><?= $activeCustomers ?> active</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-semibold">Sellers &amp; Subdomains</span>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:32px;height:32px;background:#FFF7ED;color:#EA580C;"><i class="bi bi-shop"></i></span>
                                </div>
                                <div class="h3 fw-bold mb-1" style="color:var(--sa-ink);"><?= $totalCustomers ?></div>
                                <div class="d-flex align-items-center gap-2 flex-wrap" style="font-size:0.74rem;">
                                    <span class="badge rounded-pill" style="background:#EEF4FF;color:#1D4ED8;"><?= $monthlySubs ?> mo</span>
                                    <span class="text-muted"><?= $annualSubs ?> annual</span>
                                </div>
                            </div>
                        </div>
                        <?php
                            $rsGraceEval = \App\Services\SubscriptionGraceService::evaluate(
                                !empty($reseller['subscription_expires_at']) ? (string) $reseller['subscription_expires_at'] : null,
                                (string) ($reseller['status'] ?? 'active')
                            );
                        ?>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-semibold">Subscription Plan</span>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:32px;height:32px;background:#ECFDF5;color:#059669;"><i class="bi bi-calendar2-check-fill"></i></span>
                                </div>
                                <div class="h5 fw-bold mb-1 <?= $rsGraceEval['is_in_grace'] || $rsGraceEval['is_suspended'] ? 'text-danger' : 'text-success' ?>">
                                    <?= $rsGraceEval['is_suspended'] ? 'Suspended' : ($rsGraceEval['is_in_grace'] ? 'Grace Period' : 'Active') ?>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap" style="font-size:0.74rem;">
                                    <span class="text-muted"><?= !empty($rsGraceEval['expires_label']) ? ('Exp: ' . h($rsGraceEval['expires_label'])) : 'Monthly / Annual' ?></span>
                                    <a href="/reseller/payment-gateway?recharge=1" class="fw-semibold text-decoration-none" style="color:#1D4ED8;">Renew &rarr;</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="sa-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted fw-semibold">Open Support Messages</span>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:32px;height:32px;background:#FEF2F2;color:#DC2626;"><i class="bi bi-chat-dots-fill"></i></span>
                                </div>
                                <div class="h3 fw-bold mb-1" style="color:var(--sa-ink);"><?= $totalRsUnreadOverview ?></div>
                                <a href="/reseller/support" class="small fw-semibold text-decoration-none" style="font-size:0.76rem;color:#1D4ED8;">Open Support Inbox →</a>
                            </div>
                        </div>
                    </div>

                    @include('partials.analytics-period-panel', [
                        'panelId'       => 'resellerOverviewAnalytics',
                        'panelTitle'    => 'Channel Partner Performance Analytics',
                        'revenueLabel'  => 'Partner Volume',
                        'countLabel'    => 'Transactions',
                        'accentColor'   => $rsPrimary ?? '#003B95',
                        'periodData'    => \App\Services\AnalyticsPeriodService::forResellerOverview((int) ($reseller['id'] ?? 0)),
                    ])

                    <?php if (!empty($permInviteOverview)): ?>
                    <div class="sa-card p-3 mb-4" style="border-left:4px solid var(--sa-primary);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <div class="fw-bold small"><i class="bi bi-link-45deg me-1 text-primary"></i>Your Permanent <?= h($permInviteOverview['tier_name']) ?> Invite Link</div>
                                <div class="text-muted" style="font-size:0.74rem;">Auto-fills and locks your invite code on the Kartiora Channel Partner Signup page.</div>
                            </div>
                            <span class="badge rounded-pill bg-light text-primary border px-2 py-1" style="font-size:0.72rem;">Used <?= (int) $permInviteOverview['uses'] ?> times · Permanent</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <input type="text" id="ovPermInviteInput" class="form-control form-control-sm font-monospace bg-light flex-grow-1" style="min-width:220px;" value="<?= h($permInviteOverview['url']) ?>" readonly>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" onclick="navigator.clipboard.writeText(document.getElementById('ovPermInviteInput').value);this.innerHTML='<i class=\'bi bi-check2 me-1\'></i>Copied!';setTimeout(()=>this.innerHTML='<i class=\'bi bi-clipboard me-1\'></i>Copy Link',1800);">
                                <i class="bi bi-clipboard me-1"></i>Copy Link
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#ovRegenInviteModal">
                                <i class="bi bi-arrow-clockwise me-1"></i>Regenerate
                            </button>
                        </div>
                    </div>

                    <!-- Confirm Regenerate Permanent Invite Modal -->
                    <div class="modal fade" id="ovRegenInviteModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <form method="POST" action="/reseller/network/permanent-invite/regenerate" class="modal-content rounded-4 border-0 shadow">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <div class="modal-header border-0 pb-1">
                                    <h5 class="modal-title h6 fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Regenerate Permanent Invite Link?</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body pt-1">
                                    <p class="small text-muted mb-3">
                                        Your current permanent invite link will be <strong>revoked immediately</strong> and anyone using the old link will no longer be able to join under your hierarchy.
                                    </p>
                                    <label class="form-label small fw-semibold">Type <code class="text-danger">regenerate code</code> below to confirm:</label>
                                    <input type="text"
                                           name="confirm_phrase"
                                           id="ovRegenPhraseInput"
                                           class="form-control form-control-sm font-monospace"
                                           placeholder="regenerate code"
                                           autocomplete="off"
                                           oninput="document.getElementById('ovRegenSubmitBtn').disabled = (this.value.trim().toLowerCase() !== 'regenerate code');">
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" id="ovRegenSubmitBtn" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" disabled>
                                        <i class="bi bi-arrow-clockwise me-1"></i>Confirm Regenerate
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="sa-card p-4 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Revenue &amp; Sellers by Pricing Plan</h2>
                                </div>
                                <div class="row align-items-center g-4">
                                    <div class="col-md-5 text-center">
                                        <div style="max-width:210px;margin:0 auto;">
                                            <canvas id="rsPlanDoughnutChart" height="210"></canvas>
                                        </div>
                                    </div>
                                    <div class="col-md-7 d-flex flex-column gap-2">
                                        <?php foreach ($planBuckets as $pk => $pb): ?>
                                            <?php $pct = $totalCustomers > 0 ? round(($pb['rev'] / $totalBucketRev) * 100) : 0; ?>
                                            <div class="d-flex justify-content-between align-items-center p-3 rounded-4 border" style="background:#FAFBFD;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span style="width:10px;height:10px;border-radius:50%;background:<?= $pb['color'] ?>;display:inline-block;flex-shrink:0;"></span>
                                                    <div>
                                                        <div class="fw-bold small"><?= $pb['label'] ?></div>
                                                        <div class="text-muted" style="font-size:0.72rem;"><?= $pb['count'] ?> sellers</div>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fw-bold small"><?= formatINR($pb['rev']) ?></div>
                                                    <div class="text-muted" style="font-size:0.72rem;"><?= $pct ?>% of revenue</div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="sa-card p-4 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-rocket-takeoff-fill text-warning me-2"></i>Newest Subdomain Buyers</h2>
                                    <a href="/reseller/customers" class="small fw-semibold text-decoration-none" style="color:#1D4ED8;">View All →</a>
                                </div>
                                <?php if (empty($customers)): ?>
                                    <div class="text-center text-muted small py-5">
                                        <i class="bi bi-shop fs-2 d-block mb-2 opacity-50"></i>
                                        No subdomain buyers enrolled yet.<br>
                                        <a href="/reseller/customers" class="btn btn-sm btn-primary rounded-pill mt-2 px-3">Onboard First Seller</a>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach (array_slice($customers, 0, 5) as $idx => $c): ?>
                                            <?php
                                                $avatarColors = ['#0F4C97', '#1D4ED8', '#0F172A', '#334155', '#0F766E'];
                                                $avBg = $avatarColors[$idx % count($avatarColors)];
                                                $init = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($c['business_name'] ?? 'S')), 0, 2) ?: 'S');
                                            ?>
                                            <div class="d-flex align-items-center justify-content-between gap-2 pb-2 border-bottom">
                                                <div class="d-flex align-items-center gap-3 min-w-0">
                                                    <div class="rounded-3 text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width:40px;height:40px;background:<?= $avBg ?>;font-size:0.82rem;"><?= h($init) ?></div>
                                                    <div class="min-w-0">
                                                        <div class="fw-bold small text-truncate"><?= h($c['business_name']) ?></div>
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="badge bg-light text-primary border font-monospace" style="font-size:0.68rem;"><?= h($c['domain_name'] ?: $c['email']) ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-end flex-shrink-0">
                                                    <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;font-size:0.68rem;"><?= h(ucfirst($c['plan_key'])) ?></span>
                                                    <div class="fw-bold small mt-1"><?= formatINR((float) $c['selling_price']) ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
                    <script>
                    (function(){
                        const ctx = document.getElementById('rsPlanDoughnutChart');
                        if (!ctx || typeof Chart === 'undefined') return;
                        const vals = [<?= (float) $planBuckets['explorer']['rev'] ?>, <?= (float) $planBuckets['essential']['rev'] ?>, <?= (float) $planBuckets['ultimate']['rev'] ?>];
                        const hasData = vals.some(v => v > 0);
                        new Chart(ctx, {
                            type: 'doughnut',
                            data: {
                                labels: ['Explorer', 'Essential', 'Ultimate'],
                                datasets: [{
                                    data: hasData ? vals : [1, 1, 1],
                                    backgroundColor: ['#0F4C97', '#F97316', '#0F766E'],
                                    borderWidth: 3,
                                    borderColor: '#FFFFFF'
                                }]
                            },
                            options: {
                                responsive: true,
                                cutout: '68%',
                                plugins: { legend: { display: false } }
                            }
                        });
                    })();
                    </script>

                <?php elseif ($tab === 'enroll'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Enroll New Customer</h1>
                            <p class="sa-page-sub">Launch a new eCommerce store under your brand. Plan activation is auto-deducted from your channel partner wallet.</p>
                        </div>
                        <a href="/reseller/customers" class="sa-btn-ghost"><i class="bi bi-arrow-left"></i> Back to My Customers</a>
                    </div>

                    <div class="row justify-content-center">
                        <div class="col-lg-7">
                            <div class="sa-card p-4">
                                <form method="POST" action="/reseller/customers" id="enrollCustForm">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="enroll_customer">

                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Customer Full Name *</label>
                                            <input type="text" name="customer_name" class="form-control rounded-3" required placeholder="e.g. Ananya Iyer">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Store / Business Name *</label>
                                            <input type="text" name="business_name" class="form-control rounded-3" required placeholder="e.g. Malabar Crafts">
                                        </div>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Email *</label>
                                            <input type="email" name="email" class="form-control rounded-3" required placeholder="owner@store.in">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Phone</label>
                                            <input type="text" name="phone" class="form-control rounded-3" placeholder="+91 98...">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold mb-1">Customer Domain / Subdomain</label>
                                        <input type="text" name="domain_name" class="form-control rounded-3" placeholder="malabarcrafts.in">
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Subscription Plan</label>
                                            <select name="plan_key" id="enPlanKey" class="form-select rounded-3">
                                                <?php foreach ($basePlans as $k => $bp): ?>
                                                    <option value="<?= h($k) ?>"><?= h($bp['label']) ?> (Base ₹<?= (int)$bp['base_monthly'] ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Billing Cycle</label>
                                            <select name="billing_cycle" id="enCycle" class="form-select rounded-3">
                                                <option value="monthly">Monthly</option>
                                                <option value="yearly">Annual (12 for 10)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Your Selling Price (₹)</label>
                                            <input type="number" step="0.01" name="selling_price" id="enSellPrice" class="form-control rounded-3" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold mb-1">Account Mode</label>
                                            <select name="status" class="form-select rounded-3">
                                                <option value="active">Paid Active</option>
                                                <option value="trial">14-Day Free Trial</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="p-3 rounded-3 mb-4 small" style="background:var(--sa-primary-soft);border:1px dashed var(--sa-primary);">
                                        <div class="d-flex justify-content-between"><span>Base Plan Rate:</span><strong id="spBase">₹599</strong></div>
                                        <div class="d-flex justify-content-between text-danger"><span>Wallet Deduction:</span><strong id="spKartiora">₹359.40</strong></div>
                                        <div class="d-flex justify-content-between text-success"><span>Your Net Earning:</span><strong id="spReseller">₹439.60</strong></div>
                                        <div class="d-flex justify-content-between text-muted border-top mt-1 pt-1"><span>GST (<?= $gstPct ?>%) + Total Bill:</span><strong id="spTotal">₹942.82</strong></div>
                                    </div>

                                    <button type="submit" class="sa-btn-cobalt w-100 justify-content-center py-2">
                                        <i class="bi bi-check2-circle"></i> Enroll Customer &amp; Activate Store
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tab === 'customers'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">My Customers</h1>
                            <p class="sa-page-sub">Click any customer to view their store analytics, revenue trends, and subscription details.</p>
                        </div>
                        <a href="/reseller/enroll" class="sa-btn-primary" style="background:#F97316;border-color:#F97316;">
                            <i class="bi bi-person-plus-fill"></i> Enroll New Customer
                        </a>
                    </div>

                    <div class="row g-4">
                        <div class="col-12">
                            <div class="sa-card overflow-hidden">
                                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <h2 class="h6 fw-bold mb-0">My Customers (<?= $totalCustomers ?>)</h2>
                                    <input type="search" id="rsCustSearch" class="form-control form-control-sm rounded-pill px-3" style="max-width:240px;" placeholder="Search customer, domain...">
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0" id="rsCustTable">
                                        <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                            <tr>
                                                <th class="ps-3 py-3">Customer / Business</th>
                                                <th class="py-3">Plan &amp; Expiry</th>
                                                <th class="py-3 text-end">Price / Earning</th>
                                                <th class="pe-3 py-3 text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($customers as $c):
                                                $storeSlug = ensureResellerCustomerStore($pdo, $c, $reseller);
                                                $storeUrl  = '../store/' . urlencode($storeSlug);
                                                $sellerProfPayload = [
                                                    'id'            => (int)$c['id'],
                                                    'customer_name' => $c['customer_name'],
                                                    'business_name' => $c['business_name'],
                                                    'email'         => $c['email'],
                                                    'phone'         => ($c['phone'] ?? '') ?: 'Not provided',
                                                    'domain_name'   => ($c['domain_name'] ?? '') ?: ($storeSlug . '.com'),
                                                    'plan_label'    => ucfirst($c['plan_key']) . ' · ' . ucfirst($c['billing_cycle']),
                                                    'status'        => strtoupper((string)$c['status']),
                                                    'starts_at'     => !empty($c['starts_at']) ? date('d M Y', strtotime($c['starts_at'])) : '—',
                                                    'expires_at'    => !empty($c['expires_at']) ? date('d M Y', strtotime($c['expires_at'])) : '—',
                                                    'created_at'    => !empty($c['created_at']) ? date('d M Y, h:i A', strtotime($c['created_at'])) : '—',
                                                    'base_price'    => formatINR((float)$c['base_price']),
                                                    'selling_price' => formatINR((float)$c['selling_price']),
                                                    'kartiora_share'=> formatINR((float)$c['kartiora_share']),
                                                    'base_share'    => formatINR((float)$c['reseller_base_share']),
                                                    'markup'        => formatINR((float)$c['reseller_markup']),
                                                    'total_earning' => formatINR((float)$c['reseller_total_earning']),
                                                    'gst_amount'    => formatINR((float)$c['gst_amount']),
                                                    'total_charged' => formatINR((float)$c['total_charged']),
                                                    'support_url'   => 'support?client_id=' . (int)$c['id'],
                                                    'chat_link'     => 'client-support?code=' . urlencode($reseller['reseller_code']) . '&email=' . urlencode($c['email']),
                                                    'store_url'     => $storeUrl,
                                                ];
                                            ?>
                                                <tr class="rs-cust-row"
                                                    data-search="<?= h(strtolower($c['customer_name'] . ' ' . $c['business_name'] . ' ' . $c['email'] . ' ' . $c['domain_name'])) ?>"
                                                    data-profile='<?= h(json_encode($sellerProfPayload, JSON_UNESCAPED_SLASHES)) ?>'>
                                                    <td class="ps-3 py-3" style="cursor:pointer;" onclick="window.location='/reseller/customer/<?= (int)$c['id'] ?>'">
                                                        <div class="fw-bold small text-primary"><?= h($c['business_name']) ?> <i class="bi bi-bar-chart-line ms-1" style="font-size:0.72rem;"></i></div>
                                                        <div class="text-muted" style="font-size:0.74rem;"><?= h($c['customer_name']) ?> · <?= h($c['email']) ?></div>
                                                        <?php if (!empty($c['domain_name'])): ?>
                                                            <div class="font-monospace text-primary" style="font-size:0.7rem;"><?= h($c['domain_name']) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="py-3 small">
                                                        <span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst($c['plan_key'])) ?> · <?= h(ucfirst($c['billing_cycle'])) ?></span>
                                                        <span class="badge rounded-pill ms-1 <?= $c['status'] === 'active' ? 'bg-success-subtle text-success' : ($c['status'] === 'trial' ? 'bg-info-subtle text-info' : 'bg-danger-subtle text-danger') ?>"><?= h(ucfirst($c['status'])) ?></span>
                                                        <div class="text-muted mt-1" style="font-size:0.72rem;">Expires: <?= !empty($c['expires_at']) ? date('d M Y', strtotime($c['expires_at'])) : '—' ?></div>
                                                    </td>
                                                    <td class="py-3 text-end small">
                                                        <div class="fw-bold"><?= formatINR((float)$c['selling_price']) ?> <span class="text-muted fw-normal">+ GST</span></div>
                                                        <div class="text-success fw-semibold" style="font-size:0.74rem;">Earned: <?= formatINR((float)$c['reseller_total_earning']) ?></div>
                                                    </td>
                                                    <td class="pe-3 py-3 text-end">
                                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                            <a href="<?= h($storeUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" style="font-size:0.72rem;" title="Open Live Storefront">
                                                                <i class="bi bi-shop-window me-1"></i>View Store
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 view-seller-profile-btn" style="font-size:0.72rem;">
                                                                <i class="bi bi-person-vcard me-1"></i>Profile
                                                            </button>
                                                            <form method="POST" action="/reseller/customers" class="d-inline-flex gap-1">
                                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                                <input type="hidden" name="action" value="customer_action">
                                                                <input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>">
                                                                <button type="submit" name="op" value="renew" class="btn btn-sm btn-outline-primary rounded-pill px-2" style="font-size:0.72rem;">Renew</button>
                                                                <?php if ($c['status'] === 'suspended'): ?>
                                                                    <button type="submit" name="op" value="activate" class="btn btn-sm btn-outline-success rounded-pill px-2" style="font-size:0.72rem;">Activate</button>
                                                                <?php else: ?>
                                                                    <button type="submit" name="op" value="suspend" class="btn btn-sm btn-outline-danger rounded-pill px-2" style="font-size:0.72rem;">Suspend</button>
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
                        </div>
                    </div>

                    <!-- Seller Profile Modal -->
                    <div class="modal fade" id="rsSellerProfileModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                <div class="modal-header border-bottom">
                                    <div>
                                        <h5 class="modal-title fw-bold mb-0"><i class="bi bi-person-vcard me-2 text-primary"></i><span id="spModalBizName">Seller Profile</span></h5>
                                        <div class="small text-muted" id="spModalSubline"></div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border h-100" style="background:var(--sa-bg);">
                                                <div class="fw-bold small text-uppercase mb-2" style="color:var(--sa-primary);letter-spacing:0.04em;"><i class="bi bi-person-badge me-1"></i>Seller Contact Details</div>
                                                <div class="small mb-2"><span class="text-muted d-block">Owner Name</span><strong id="spModalOwner"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Email</span><strong id="spModalEmail"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Phone</span><strong id="spModalPhone"></strong></div>
                                                <div class="small mb-0"><span class="text-muted d-block">Enrolled On</span><strong id="spModalEnrolled"></strong></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border h-100" style="background:var(--sa-bg);">
                                                <div class="fw-bold small text-uppercase mb-2" style="color:var(--sa-primary);letter-spacing:0.04em;"><i class="bi bi-shop-window me-1"></i>Store &amp; Subscription</div>
                                                <div class="small mb-2"><span class="text-muted d-block">Domain / Store URL</span><strong class="font-monospace text-primary" id="spModalDomain"></strong></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Plan &amp; Status</span><strong id="spModalPlan"></strong> <span class="badge rounded-pill ms-1" id="spModalStatus" style="background:#ECFDF5;color:#047857;"></span></div>
                                                <div class="small mb-2"><span class="text-muted d-block">Start Date</span><strong id="spModalStart"></strong></div>
                                                <div class="small mb-0"><span class="text-muted d-block">Renewal / Expiry Date</span><strong id="spModalExpiry"></strong></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-3 rounded-3 border" style="background:#fff;">
                                        <div class="fw-bold small text-uppercase mb-2" style="color:var(--sa-ink);letter-spacing:0.04em;"><i class="bi bi-receipt me-1 text-primary"></i>Commercial &amp; Revenue Breakdown</div>
                                        <div class="row g-2 small">
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Base Plan Price</span><strong id="spModalBase"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Your Selling Price</span><strong id="spModalSell"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Kartiora Share</span><strong class="text-danger" id="spModalKShare"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Your Base Share + Markup</span><strong id="spModalBaseMarkup"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Your Total Earning</span><strong class="text-success" id="spModalEarn"></strong></div>
                                            <div class="col-6 col-md-4"><span class="text-muted d-block">Total Charged (+GST)</span><strong id="spModalTotal"></strong></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-top d-flex justify-content-between flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                                    <div class="d-flex gap-2">
                                        <a href="#" target="_blank" id="spModalStoreBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="bi bi-shop-window me-1"></i>View Store
                                        </a>
                                        <a href="#" target="_blank" id="spModalChatPortal" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i>Client Chat Link
                                        </a>
                                        <a href="#" id="spModalMsgBtn" class="sa-btn-cobalt py-1 px-3" style="font-size:0.82rem;">
                                            <i class="bi bi-chat-left-text-fill"></i> Message Client
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        const BASE_PLANS = <?= json_encode($basePlans) ?>;
                        const SELL_MAP   = <?= json_encode($pricingMap) ?>;
                        const SHARE_PCT  = <?= json_encode($sharePct) ?>;
                        const GST_PCT    = <?= json_encode($gstPct) ?>;
                        const pkEl = document.getElementById('enPlanKey');
                        const cyEl = document.getElementById('enCycle');
                        const spEl = document.getElementById('enSellPrice');

                        function syncDefaultSell() {
                            const k = pkEl.value, cy = cyEl.value;
                            spEl.value = cy === 'yearly' ? SELL_MAP[k].selling_yearly : SELL_MAP[k].selling_monthly;
                            calcSplit();
                        }
                        function calcSplit() {
                            const k = pkEl.value, cy = cyEl.value;
                            const base = cy === 'yearly' ? Number(BASE_PLANS[k].base_yearly) : Number(BASE_PLANS[k].base_monthly);
                            const sell = Math.max(base, Number(spEl.value || base));
                            const kShare = Math.round(base * (SHARE_PCT / 100) * 100) / 100;
                            const rBase  = Math.round((base - kShare) * 100) / 100;
                            const markup = Math.max(0, Math.round((sell - base) * 100) / 100);
                            const rEarn  = Math.round((rBase + markup) * 100) / 100;
                            const gst    = Math.round(sell * (GST_PCT / 100) * 100) / 100;
                            document.getElementById('spBase').textContent     = '₹' + base.toLocaleString('en-IN');
                            document.getElementById('spKartiora').textContent = '₹' + kShare.toLocaleString('en-IN');
                            document.getElementById('spReseller').textContent = '₹' + rEarn.toLocaleString('en-IN');
                            document.getElementById('spTotal').textContent    = '₹' + (sell + gst).toLocaleString('en-IN');
                        }
                        pkEl?.addEventListener('change', syncDefaultSell);
                        cyEl?.addEventListener('change', syncDefaultSell);
                        spEl?.addEventListener('input', calcSplit);
                        syncDefaultSell();

                        document.getElementById('rsCustSearch')?.addEventListener('input', (e) => {
                            const q = e.target.value.trim().toLowerCase();
                            document.querySelectorAll('.rs-cust-row').forEach((r) => r.classList.toggle('d-none', q && !(r.dataset.search || '').includes(q)));
                        });

                        // View Seller Profile Modal
                        document.addEventListener('DOMContentLoaded', () => {
                            const profModalEl = document.getElementById('rsSellerProfileModal');
                            const profModal   = profModalEl ? new bootstrap.Modal(profModalEl) : null;
                            document.querySelectorAll('.view-seller-profile-btn').forEach((btn) => {
                                btn.addEventListener('click', () => {
                                    const tr = btn.closest('.rs-cust-row');
                                    if (!tr) return;
                                    const p = JSON.parse(tr.dataset.profile || '{}');
                                    document.getElementById('spModalBizName').textContent    = p.business_name || 'Seller Profile';
                                    document.getElementById('spModalSubline').textContent    = `${p.customer_name || ''} · ${p.domain_name || ''}`;
                                    document.getElementById('spModalOwner').textContent      = p.customer_name || '—';
                                    document.getElementById('spModalEmail').textContent      = p.email || '—';
                                    document.getElementById('spModalPhone').textContent      = p.phone || 'Not provided';
                                    document.getElementById('spModalEnrolled').textContent   = p.created_at || '—';
                                    document.getElementById('spModalDomain').textContent     = p.domain_name || 'Not configured';
                                    document.getElementById('spModalPlan').textContent       = p.plan_label || '—';
                                    document.getElementById('spModalStatus').textContent     = p.status || 'ACTIVE';
                                    document.getElementById('spModalStart').textContent      = p.starts_at || '—';
                                    document.getElementById('spModalExpiry').textContent     = p.expires_at || '—';
                                    document.getElementById('spModalBase').textContent       = p.base_price || '—';
                                    document.getElementById('spModalSell').textContent       = p.selling_price || '—';
                                    document.getElementById('spModalKShare').textContent     = p.kartiora_share || '—';
                                    document.getElementById('spModalBaseMarkup').textContent = `${p.base_share || '₹0'} + ${p.markup || '₹0'}`;
                                    document.getElementById('spModalEarn').textContent       = p.total_earning || '—';
                                    document.getElementById('spModalTotal').textContent      = `${p.total_charged || '—'} (GST ${p.gst_amount || '₹0'})`;
                                    document.getElementById('spModalStoreBtn').href          = p.store_url || '#';
                                    document.getElementById('spModalMsgBtn').href            = p.support_url || 'support';
                                    document.getElementById('spModalChatPortal').href        = p.chat_link || '#';
                                    profModal?.show();
                                });
                            });
                        });
                    </script>

                <?php elseif ($tab === 'pricing'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Custom Customer-Facing Pricing</h1>
                            <p class="sa-page-sub">Set your selling prices above Kartiora's base plan rates. You earn <?= (float)(100 - $sharePct) ?>% of base + 100% of markup.</p>
                        </div>
                    </div>
                    <div class="sa-card p-4">
                        <form method="POST" action="/reseller/pricing">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="save_pricing">
                            <div class="row g-3 mb-4">
                                <?php foreach ($basePlans as $k => $bp):
                                    $sellM = $pricingMap[$k]['selling_monthly'];
                                    $sellY = $pricingMap[$k]['selling_yearly'];
                                    $exMath = calculateResellerCommercials($bp['base_monthly'], $sellM, $sharePct, $gstPct);
                                ?>
                                    <div class="col-md-4">
                                        <div class="p-3 rounded-4 border h-100" style="background:var(--sa-bg);">
                                            <span class="badge rounded-pill mb-2" style="background:<?= h($bp['badge_bg']) ?>;color:<?= h($bp['badge_color']) ?>;"><?= h($bp['label']) ?> Plan</span>
                                            <div class="small text-muted mb-3"><?= h($bp['limits']) ?></div>
                                            <div class="mb-2">
                                                <label class="form-label small fw-semibold mb-1">Monthly Selling Price (Min ₹<?= (int)$bp['base_monthly'] ?>)</label>
                                                <input type="number" step="1" min="<?= (int)$bp['base_monthly'] ?>" name="sell_monthly[<?= h($k) ?>]" value="<?= h((string)$sellM) ?>" class="form-control rounded-3">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold mb-1">Annual Selling Price (Min ₹<?= (int)$bp['base_yearly'] ?>)</label>
                                                <input type="number" step="1" min="<?= (int)$bp['base_yearly'] ?>" name="sell_yearly[<?= h($k) ?>]" value="<?= h((string)$sellY) ?>" class="form-control rounded-3">
                                            </div>
                                            <div class="p-2 rounded-3 bg-white border small">
                                                <div class="d-flex justify-content-between"><span>Kartiora <?= $sharePct ?>%:</span><strong><?= formatINR($exMath['kartiora_share']) ?></strong></div>
                                                <div class="d-flex justify-content-between text-success"><span>Your Monthly Profit:</span><strong><?= formatINR($exMath['reseller_total_earning']) ?></strong></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!$isStaff): ?>
                                <button type="submit" class="sa-btn-cobalt px-4 py-2"><i class="bi bi-check2-circle"></i> Save Selling Prices</button>
                            <?php endif; ?>
                        </form>
                    </div>

                <?php elseif ($tab === 'wallet'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Wallet &amp; Transaction Ledger</h1>
                            <p class="sa-page-sub">Immutable record of Super Admin wallet credits and automatic Kartiora <?= $sharePct ?>% enrolment deductions.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="/reseller/payment-gateway?recharge=1" class="sa-btn-primary"><i class="bi bi-plus-circle-fill"></i> Recharge Wallet</a>
                            <button type="button" class="sa-btn-ghost" id="dlWalletCsvBtn"><i class="bi bi-download"></i> Download CSV Statement</button>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><div class="sa-card p-3"><div class="small text-muted fw-semibold">Available Wallet Balance</div><div class="h3 fw-bold mb-0 <?= $isLowBalance ? 'text-danger' : 'text-success' ?>"><?= formatINR($walletBalance) ?></div><div class="text-muted" style="font-size:0.74rem;">Min required balance: <?= formatINR($minWallet) ?></div></div></div>
                        <div class="col-md-4"><div class="sa-card p-3"><div class="small text-muted fw-semibold">Total Credits Added</div><div class="h3 fw-bold mb-0 text-primary"><?= formatINR($totalCredits) ?></div><div class="text-muted" style="font-size:0.74rem;">Authorized by Super Admin</div></div></div>
                        <div class="col-md-4"><div class="sa-card p-3"><div class="small text-muted fw-semibold">Total Kartiora Deductions</div><div class="h3 fw-bold mb-0" style="color:var(--sa-accent);"><?= formatINR($totalDebits) ?></div><div class="text-muted" style="font-size:0.74rem;">Auto-deducted on enrolments &amp; renewals</div></div></div>
                    </div>

                    <div class="sa-card overflow-hidden">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                    <tr><th class="ps-3 py-3">Txn ID &amp; Date</th><th>Type</th><th>Description</th><th class="text-end">Amount</th><th class="pe-3 text-end">Balance After</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($walletTxns as $wt): ?>
                                        <tr>
                                            <td class="ps-3 py-3"><div class="fw-bold font-monospace small text-primary"><?= h($wt['txn_code']) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= h($wt['created_at']) ?></div></td>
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
                    <script>
                        document.getElementById('dlWalletCsvBtn')?.addEventListener('click', () => {
                            const rows = [['Txn ID','Date','Type','Description','Amount','Balance After']];
                            <?php foreach ($walletTxns as $wt): ?>
                            rows.push(<?= json_encode([$wt['txn_code'], $wt['created_at'], $wt['txn_type'], $wt['description'], $wt['amount'], $wt['balance_after']]) ?>);
                            <?php endforeach; ?>
                            const csv = rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
                            const a = document.createElement('a');
                            a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
                            a.download = 'wallet-statement-<?= h($reseller['reseller_code']) ?>.csv';
                            a.click();
                        });
                    </script>

                <?php elseif ($tab === 'support'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Support Messages</h1>
                            <p class="sa-page-sub">Chat directly with your enrolled clients or reach Kartiora Super Admin for partner billing &amp; technical support.</p>
                        </div>
                        <div class="d-inline-flex gap-1 p-1 bg-white border rounded-pill">
                            <a href="/reseller/support?channel=client"
                               class="btn btn-sm rounded-pill px-3 fw-semibold <?= ($supportChannel ?? 'client') === 'client' ? 'btn-primary' : 'btn-light border-0 text-dark' ?>" style="font-size:0.78rem;">
                                <i class="bi bi-people me-1"></i>My Clients
                                <?php if ($unreadClientTotal > 0): ?><span class="badge rounded-pill bg-danger ms-1"><?= $unreadClientTotal ?></span><?php endif; ?>
                            </a>
                            <a href="/reseller/support?channel=platform"
                               class="btn btn-sm rounded-pill px-3 fw-semibold <?= ($supportChannel ?? 'client') === 'platform' ? 'btn-primary' : 'btn-light border-0 text-dark' ?>" style="font-size:0.78rem;">
                                <i class="bi bi-headset me-1"></i>Kartiora Helpdesk
                                <?php if (($unreadPlatformMsgs ?? 0) > 0): ?><span class="badge rounded-pill bg-danger ms-1"><?= $unreadPlatformMsgs ?></span><?php endif; ?>
                            </a>
                        </div>
                    </div>

                    <?php if (($supportChannel ?? 'client') === 'platform'): ?>
                        <div class="sa-card overflow-hidden d-flex flex-column" style="height: 580px;">
                            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                                <div>
                                    <div class="fw-bold"><i class="bi bi-shield-check text-primary me-1"></i>Kartiora Partner Support</div>
                                    <div class="text-muted" style="font-size:0.75rem;">Direct line to Kartiora Super Admin · Partner ID <span class="font-monospace"><?= h($reseller['reseller_code']) ?></span></div>
                                </div>
                                <span class="badge rounded-pill bg-success-subtle text-success">Priority Partner Channel</span>
                            </div>

                            <div class="p-3 flex-grow-1 overflow-auto d-flex flex-column gap-3" id="rsPlatformChatScroll" style="background:var(--sa-bg);">
                                <?php if (empty($platformMsgs)): ?>
                                    <div class="text-center text-muted small my-auto">
                                        <i class="bi bi-headset fs-2 d-block mb-2 opacity-50"></i>
                                        Need help with wallet top-ups, custom domains, or client escalations? Send a message to Kartiora Super Admin below.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($platformMsgs as $pm):
                                        $isMine = ($pm['sender_role'] === 'reseller');
                                    ?>
                                        <div class="d-flex flex-column <?= $isMine ? 'align-items-end' : 'align-items-start' ?>">
                                            <div class="px-3 py-2 rounded-4 small shadow-sm"
                                                 style="max-width:78%;<?= $isMine ? 'background:var(--sa-primary);color:#fff;border-bottom-right-radius:6px;' : 'background:#fff;color:var(--sa-ink);border:1px solid var(--sa-border);border-bottom-left-radius:6px;' ?>">
                                                <?= nl2br(h($pm['message'])) ?>
                                            </div>
                                            <div class="text-muted mt-1 px-1" style="font-size:0.69rem;">
                                                <?= $isMine ? 'You' : 'Kartiora Super Admin' ?> · <?= !empty($pm['created_at']) ? date('d M, h:i A', strtotime($pm['created_at'])) : '' ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="/reseller/support?channel=platform" class="p-3 border-top bg-white d-flex gap-2 align-items-center">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="send_platform_message">
                                <input type="text" name="message" class="form-control rounded-pill px-3" required
                                       placeholder="Message Kartiora Super Admin...">
                                <button type="submit" class="sa-btn-cobalt px-4 flex-shrink-0">
                                    <i class="bi bi-send-fill"></i> Send
                                </button>
                            </form>
                        </div>
                        <script>
                            const pSc = document.getElementById('rsPlatformChatScroll');
                            if (pSc) pSc.scrollTop = pSc.scrollHeight;
                        </script>
                    <?php elseif (empty($customers)): ?>
                        <div class="sa-card p-5 text-center">
                            <i class="bi bi-chat-dots display-5 text-muted"></i>
                            <h2 class="h5 fw-bold mt-3">No client conversations yet</h2>
                            <p class="text-muted small mb-3">Enroll your first customer in My Customers to start sending and receiving support messages.</p>
                            <a href="/reseller/customers" class="sa-btn-primary">Enroll First Customer</a>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <!-- Left: Client Inbox Threads -->
                            <div class="col-lg-4">
                                <div class="sa-card overflow-hidden h-100 d-flex flex-column" style="min-height: 520px;">
                                    <div class="p-3 border-bottom">
                                        <input type="search" id="rsMsgThreadSearch" class="form-control form-control-sm rounded-pill px-3" placeholder="Search clients...">
                                    </div>
                                    <div class="list-group list-group-flush flex-grow-1 overflow-auto" style="max-height: 540px;">
                                        <?php foreach ($customers as $cItem):
                                            $cidItem  = (int)$cItem['id'];
                                            $isActive = ($cidItem === $activeClientId);
                                            $uCnt     = $unreadByClient[$cidItem] ?? 0;
                                            $lastM    = $lastMsgByClient[$cidItem] ?? null;
                                        ?>
                                            <a href="/reseller/support?client_id=<?= $cidItem ?>"
                                               class="list-group-item list-group-item-action px-3 py-3 border-bottom rs-thread-item <?= $isActive ? 'active' : '' ?>"
                                               data-search="<?= h(strtolower($cItem['business_name'] . ' ' . $cItem['customer_name'] . ' ' . $cItem['email'])) ?>"
                                               style="<?= $isActive ? 'background:var(--sa-primary-soft);color:var(--sa-ink);border-color:var(--sa-border);border-left:3px solid var(--sa-primary);' : '' ?>">
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div class="min-w-0">
                                                        <div class="fw-bold small text-truncate"><?= h($cItem['business_name']) ?></div>
                                                        <div class="text-muted text-truncate" style="font-size:0.73rem;"><?= h($cItem['customer_name']) ?></div>
                                                    </div>
                                                    <?php if ($uCnt > 0): ?>
                                                        <span class="badge rounded-pill flex-shrink-0" style="background:var(--sa-accent);color:#fff;font-size:0.68rem;"><?= $uCnt ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($lastM): ?>
                                                    <div class="text-muted text-truncate mt-1" style="font-size:0.74rem;">
                                                        <?= $lastM['sender_role'] === 'reseller' ? 'You: ' : '' ?><?= h($lastM['message']) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-muted fst-italic mt-1" style="font-size:0.72rem;">No messages yet</div>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Active Client Chat Thread -->
                            <div class="col-lg-8">
                                <?php if ($activeClientRow):
                                    $clientPortalLink = 'client-support?code=' . urlencode($reseller['reseller_code']) . '&email=' . urlencode($activeClientRow['email']);
                                ?>
                                    <div class="sa-card overflow-hidden d-flex flex-column" style="height: 600px;">
                                        <!-- Chat Header -->
                                        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                                            <div>
                                                <div class="fw-bold"><?= h($activeClientRow['business_name']) ?></div>
                                                <div class="text-muted" style="font-size:0.75rem;">
                                                    <?= h($activeClientRow['customer_name']) ?> · <?= h($activeClientRow['email']) ?>
                                                    <?php if (!empty($activeClientRow['phone'])): ?> · <?= h($activeClientRow['phone']) ?><?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge rounded-pill bg-light text-dark border"><?= h(ucfirst($activeClientRow['plan_key'])) ?></span>
                                                <a href="<?= h($clientPortalLink) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3" style="font-size:0.74rem;" title="Open client-side chat portal">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i>Client Chat Link
                                                </a>
                                            </div>
                                        </div>

                                        <!-- Chat Messages Scroll Area -->
                                        <div class="p-3 flex-grow-1 overflow-auto d-flex flex-column gap-3" id="rsChatScroll" style="background:var(--sa-bg);">
                                            <?php if (empty($activeClientMsgs)): ?>
                                                <div class="text-center text-muted small my-auto">
                                                    <i class="bi bi-chat-square-text fs-2 d-block mb-2 opacity-50"></i>
                                                    Start a conversation with <strong><?= h($activeClientRow['business_name']) ?></strong> below, or share the Client Chat Link so they can message you directly.
                                                </div>
                                            <?php else: ?>
                                                <?php foreach ($activeClientMsgs as $cm):
                                                    $isMine = ($cm['sender_role'] === 'reseller');
                                                ?>
                                                    <div class="d-flex flex-column <?= $isMine ? 'align-items-end' : 'align-items-start' ?>">
                                                        <div class="px-3 py-2 rounded-4 small shadow-sm"
                                                             style="max-width:78%;<?= $isMine ? 'background:var(--sa-primary);color:#fff;border-bottom-right-radius:6px;' : 'background:#fff;color:var(--sa-ink);border:1px solid var(--sa-border);border-bottom-left-radius:6px;' ?>">
                                                            <?= nl2br(h($cm['message'])) ?>
                                                        </div>
                                                        <div class="text-muted mt-1 px-1" style="font-size:0.69rem;">
                                                            <?= $isMine ? 'You' : h($activeClientRow['customer_name']) ?> · <?= !empty($cm['created_at']) ? date('d M, h:i A', strtotime($cm['created_at'])) : '' ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Reply Composer -->
                                        <form method="POST" action="support?client_id=<?= (int)$activeClientRow['id'] ?>" class="p-3 border-top bg-white d-flex gap-2 align-items-center">
                                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="action" value="send_client_message">
                                            <input type="hidden" name="customer_id" value="<?= (int)$activeClientRow['id'] ?>">
                                            <input type="text" name="message" class="form-control rounded-pill px-3" required
                                                   placeholder="Type a reply to <?= h($activeClientRow['customer_name']) ?>...">
                                            <button type="submit" class="sa-btn-cobalt px-4 flex-shrink-0">
                                                <i class="bi bi-send-fill"></i> Send
                                            </button>
                                        </form>
                                    </div>
                                    <script>
                                        const sc = document.getElementById('rsChatScroll');
                                        if (sc) sc.scrollTop = sc.scrollHeight;
                                        document.getElementById('rsMsgThreadSearch')?.addEventListener('input', (e) => {
                                            const q = e.target.value.trim().toLowerCase();
                                            document.querySelectorAll('.rs-thread-item').forEach((el) => {
                                                el.classList.toggle('d-none', q && !(el.dataset.search || '').includes(q));
                                            });
                                        });
                                    </script>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <!-- /support -->

                <?php elseif ($tab === 'brand'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Brand, Logo &amp; Custom Domain</h1>
                            <p class="sa-page-sub">Upload your agency logo — your entire dashboard UI automatically adapts its primary &amp; accent colors to match your logo.</p>
                        </div>
                    </div>

                    <div class="sa-card p-4">
                        <form method="POST" action="/reseller/brand" enctype="multipart/form-data">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="save_brand">
                            <input type="hidden" name="remove_logo" id="rsRemoveLogoFlag" value="">
                            <input type="hidden" name="remove_favicon" id="rsRemoveFaviconFlag" value="">

                            <!-- Logo Upload + Auto Color Extraction -->
                            <div class="row g-4 mb-4 align-items-center">
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold">Agency Logo (Auto-Themes Dashboard UI)</label>
                                    <div class="rs-logo-dropzone" id="rsLogoDropzone">
                                        <img id="rsLogoPreview"
                                             src="<?= h($currLogoUrl ?: '') ?>"
                                             alt="Agency Logo"
                                             crossorigin="anonymous"
                                             class="<?= $currLogoUrl ? '' : 'd-none' ?> mb-2"
                                             style="max-height:72px;max-width:100%;object-fit:contain;border-radius:10px;">
                                        <div id="rsLogoPlaceholder" class="<?= $currLogoUrl ? 'd-none' : '' ?>">
                                            <i class="bi bi-cloud-arrow-up fs-2 text-primary"></i>
                                            <div class="fw-semibold small mt-1">Click to upload your logo</div>
                                            <div class="text-muted" style="font-size:0.72rem;">PNG, JPG, WebP, SVG · UI colors auto-match!</div>
                                        </div>
                                        <input type="file" name="logo_file" id="rsLogoFileInput" class="d-none" accept="image/*">
                                    </div>
                                    <div class="d-flex gap-2 mt-2">
                                        <input type="url" name="logo_url" id="rsLogoUrlInput" class="form-control form-control-sm rounded-3" placeholder="Or paste logo image URL..." value="<?= preg_match('/^https?:\/\//i', (string)$reseller['logo_path']) ? h($reseller['logo_path']) : '' ?>">
                                        <?php if ($currLogoUrl): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-3 flex-shrink-0" id="rsRemoveLogoBtn" title="Remove Logo"><i class="bi bi-trash"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-md-7">
                                    <div class="p-3 rounded-4 border" style="background:var(--sa-bg);">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                            <span class="fw-bold small"><i class="bi bi-palette-fill text-primary me-1"></i>Adaptive Dashboard Theme Colors</span>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="rsExtractColorsBtn" style="font-size:0.74rem;">
                                                <i class="bi bi-eyedropper me-1"></i>Match from Logo
                                            </button>
                                        </div>
                                        <div class="row g-2 mb-2">
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold mb-1">Primary UI Color</label>
                                                <input type="color" name="theme_primary" id="rsPrimaryColor" class="form-control form-control-color w-100 rounded-3" value="<?= h($rsPrimary) ?>">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label small fw-semibold mb-1">Accent UI Color</label>
                                                <input type="color" name="theme_accent" id="rsAccentColor" class="form-control form-control-color w-100 rounded-3" value="<?= h($rsAccent) ?>">
                                            </div>
                                        </div>
                                        <div id="rsColorHint" class="text-muted" style="font-size:0.75rem;">
                                            Upload any logo above and watch the sidebar, buttons, and accents immediately adapt to your brand palette.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Browser Tab Favicon -->
                            <div class="p-3 rounded-4 border mb-4" style="background:var(--sa-bg);">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-5">
                                        <label class="form-label small fw-bold mb-1"><i class="bi bi-window-sidebar text-primary me-1"></i>Browser Tab Favicon</label>
                                        <div class="rs-logo-dropzone py-3" id="rsFaviconDropzone">
                                            <img id="rsFaviconPreview"
                                                 src="<?= h($currFaviconUrl ?: '/favicon.png') ?>"
                                                 alt="Favicon Preview"
                                                 class="mb-2"
                                                 style="width:40px;height:40px;object-fit:contain;border-radius:8px;background:#fff;padding:4px;border:1px solid #E2E8F0;">
                                            <div class="fw-semibold small">Click to upload custom favicon</div>
                                            <div class="text-muted" style="font-size:0.72rem;">ICO, PNG, SVG, WebP · Best at 64×64 or 180×180</div>
                                            <input type="file" name="favicon_file" id="rsFaviconFileInput" class="d-none" accept=".ico,.png,.svg,.webp,.jpg,.jpeg,.gif,image/x-icon,image/vnd.microsoft.icon,image/png,image/svg+xml,image/webp">
                                        </div>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="small fw-semibold mb-2">Live Browser Tab Preview</div>
                                        <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-white border rounded-top-3 shadow-sm mb-3" style="max-width:100%;">
                                            <img id="rsFaviconTabPreview" src="<?= h($currFaviconUrl ?: '/favicon.png') ?>" alt="" style="width:16px;height:16px;object-fit:contain;flex-shrink:0;">
                                            <span class="small fw-semibold text-truncate" style="max-width:220px;"><?= h($reseller['business_name']) ?> — Portal</span>
                                            <i class="bi bi-x text-muted small"></i>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <input type="url" name="favicon_url" id="rsFaviconUrlInput" class="form-control form-control-sm rounded-3" placeholder="Or paste favicon URL (https://...)..." value="<?= preg_match('/^https?:\/\//i', (string)($reseller['favicon_path'] ?? '')) ? h($reseller['favicon_path']) : '' ?>">
                                            <?php if (!empty($currFaviconUrl)): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger rounded-3 flex-shrink-0" id="rsRemoveFaviconBtn" title="Reset to Default Favicon"><i class="bi bi-trash"></i></button>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:0.74rem;">Shown on your Channel Partner Console, Partner Portal, and Client Support pages.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6"><label class="form-label small fw-semibold">Agency / Brand Name</label><input type="text" name="business_name" class="form-control rounded-3" value="<?= h($reseller['business_name']) ?>" required></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Phone / WhatsApp</label><input type="text" name="phone" class="form-control rounded-3" value="<?= h($reseller['phone']) ?>"></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Website URL</label><input type="url" name="website_url" class="form-control rounded-3" value="<?= h($reseller['website_url']) ?>" placeholder="https://youragency.in"></div>
                                <div class="col-md-6"><label class="form-label small fw-semibold">Custom Domain</label><input type="text" name="custom_domain" class="form-control rounded-3" value="<?= h($reseller['custom_domain']) ?>" placeholder="stores.youragency.in"></div>
                                <div class="col-12"><label class="form-label small fw-semibold">Business Address</label><input type="text" name="address" class="form-control rounded-3" value="<?= h($reseller['address']) ?>"></div>
                            </div>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="white_label_enabled" id="wlSwitch" value="1" <?= !empty($reseller['white_label_enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="wlSwitch">Enable White-Label Mode (replace Kartiora branding with your own logo)</label>
                            </div>

                            <div class="p-3 rounded-3 border small mb-3" style="background:var(--sa-bg);">
                                <div class="fw-bold mb-1"><i class="bi bi-hdd-network me-1 text-primary"></i>Custom Domain DNS Setup</div>
                                <div>Point a <code>CNAME</code> record for <code><?= h($reseller['custom_domain'] ?: 'stores.youragency.in') ?></code> to <code>cname.kartiora.in</code>. Status: <span class="badge rounded-pill bg-primary-subtle text-primary"><?= h(strtoupper($reseller['domain_status'] ?? 'pending')) ?></span></div>
                            </div>

                            <?php if (!$isStaff): ?>
                                <button type="submit" class="sa-btn-cobalt px-4 py-2"><i class="bi bi-check2-circle"></i> Save Brand, Logo &amp; UI Colors</button>
                            <?php endif; ?>
                        </form>
                    </div>

                    <script>
                        (function() {
                            const dropzone    = document.getElementById('rsLogoDropzone');
                            const fileInput   = document.getElementById('rsLogoFileInput');
                            const previewImg  = document.getElementById('rsLogoPreview');
                            const placeholder = document.getElementById('rsLogoPlaceholder');
                            const pInput      = document.getElementById('rsPrimaryColor');
                            const aInput      = document.getElementById('rsAccentColor');
                            const hintEl      = document.getElementById('rsColorHint');

                            function hexToRgb(hex) {
                                hex = hex.replace('#', '');
                                return [parseInt(hex.slice(0,2),16), parseInt(hex.slice(2,4),16), parseInt(hex.slice(4,6),16)];
                            }
                            function rgbToHex(r, g, b) {
                                return '#' + [r, g, b].map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
                            }
                            function blendHex(hex, amount) {
                                let [r, g, b] = hexToRgb(hex);
                                if (amount >= 0) {
                                    r = r + (255 - r) * amount;
                                    g = g + (255 - g) * amount;
                                    b = b + (255 - b) * amount;
                                } else {
                                    const f = 1 + amount;
                                    r *= f; g *= f; b *= f;
                                }
                                return rgbToHex(r, g, b);
                            }
                            function rgbToHsl(r, g, b) {
                                r /= 255; g /= 255; b /= 255;
                                const max = Math.max(r, g, b), min = Math.min(r, g, b);
                                let h = 0, s = 0, l = (max + min) / 2;
                                if (max !== min) {
                                    const d = max - min;
                                    s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                                    if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
                                    else if (max === g) h = ((b - r) / d + 2) / 6;
                                    else h = ((r - g) / d + 4) / 6;
                                }
                                return [h * 360, s, l];
                            }
                            function applyLivePalette(primary, accent) {
                                const root = document.documentElement.style;
                                root.setProperty('--sa-primary', primary);
                                root.setProperty('--sa-primary-dark', blendHex(primary, -0.25));
                                root.setProperty('--sa-primary-soft', blendHex(primary, 0.90));
                                root.setProperty('--sa-accent', accent);
                                root.setProperty('--sa-accent-hover', blendHex(accent, -0.14));
                                root.setProperty('--sa-accent-soft', blendHex(accent, 0.89));
                                root.setProperty('--sa-ink', blendHex(primary, -0.52));
                                root.setProperty('--sa-bg', blendHex(primary, 0.96));
                            }
                            // Keep brand colors readable: cap lightness (pale logo colors make text/buttons wash out on white)
function brandSafe(hex, maxL) {
    const m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
    if (!m) return hex;
    const n = parseInt(m[1], 16);
    let r = (n >> 16) / 255, g = ((n >> 8) & 255) / 255, b = (n & 255) / 255;
    const mx = Math.max(r, g, b), mn = Math.min(r, g, b);
    let h = 0, s = 0, l = (mx + mn) / 2;
    if (mx !== mn) {
        const d = mx - mn;
        s = l > 0.5 ? d / (2 - mx - mn) : d / (mx + mn);
        if (mx === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
        else if (mx === g) h = ((b - r) / d + 2) / 6;
        else h = ((r - g) / d + 4) / 6;
    }
    if (l <= maxL) return '#' + m[1].toUpperCase();
    l = maxL; s = s > 0.05 ? Math.max(s, 0.45) : 0;
    const q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
    const f = (t) => { t = (t + 1) % 1; if (t < 1/6) return p + (q - p) * 6 * t; if (t < 1/2) return q; if (t < 2/3) return p + (q - p) * (2/3 - t) * 6; return p; };
    const hx = (v) => Math.round(v * 255).toString(16).padStart(2, '0');
    return ('#' + hx(f(h + 1/3)) + hx(f(h)) + hx(f(h - 1/3))).toUpperCase();
}
function extractColorsFromLogo(imgEl) {
                                if (!imgEl || !imgEl.naturalWidth) return;
                                try {
                                    const canvas = document.createElement('canvas');
                                    const size = 64;
                                    canvas.width = size; canvas.height = size;
                                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                                    ctx.drawImage(imgEl, 0, 0, size, size);
                                    const data = ctx.getImageData(0, 0, size, size).data;
                                    const buckets = new Map();
                                    for (let i = 0; i < data.length; i += 4) {
                                        const r = data[i], g = data[i+1], b = data[i+2], a = data[i+3];
                                        if (a < 140) continue;
                                        const [h, s, l] = rgbToHsl(r, g, b);
                                        if (l > 0.90 || l < 0.08 || s < 0.16) continue;
                                        const key = `${Math.round(r/24)*24},${Math.round(g/24)*24},${Math.round(b/24)*24}`;
                                        const e = buckets.get(key) || { r: 0, g: 0, b: 0, w: 0 };
                                        const w = 1 + s * 2.2;
                                        e.r += r * w; e.g += g * w; e.b += b * w; e.w += w;
                                        buckets.set(key, e);
                                    }
                                    const sorted = Array.from(buckets.values()).map((e) => {
                                        const r = e.r / e.w, g = e.g / e.w, b = e.b / e.w;
                                        const [h] = rgbToHsl(r, g, b);
                                        return { r, g, b, h, w: e.w, hex: rgbToHex(r, g, b) };
                                    }).sort((a, b) => b.w - a.w);
                                    if (!sorted.length) return;
                                    const primary = sorted[0];
                                    let accent = sorted.find((c) => {
                                        const diff = Math.abs(c.h - primary.h);
                                        return Math.min(diff, 360 - diff) >= 35;
                                    }) || sorted[1] || {
                                        hex: rgbToHex(Math.min(255, primary.r * 0.7 + 75), Math.min(255, primary.g * 0.7 + 45), Math.min(255, primary.b * 0.7 + 20))
                                    };
                                    primary.hex = brandSafe(primary.hex, 0.40);
 pInput.value = primary.hex;
                                    accent.hex = brandSafe(accent.hex, 0.58);
 aInput.value = accent.hex;
                                    applyLivePalette(primary.hex, accent.hex);
                                    if (hintEl) {
                                        hintEl.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i>Dashboard UI matched to your logo: <strong>${primary.hex}</strong> &amp; <strong>${accent.hex}</strong> — click Save to keep!`;
                                    }
                                } catch (err) {
                                    console.warn('Logo color extraction skipped:', err);
                                }
                            }

                            dropzone?.addEventListener('click', () => fileInput?.click());
                            fileInput?.addEventListener('change', (e) => {
                                const file = e.target.files?.[0];
                                if (!file) return;
                                const reader = new FileReader();
                                reader.onload = (ev) => {
                                    previewImg.src = ev.target.result;
                                    previewImg.classList.remove('d-none');
                                    placeholder?.classList.add('d-none');
                                    const sideLogo = document.getElementById('sidebarBrandLogo');
                                    if (sideLogo) sideLogo.src = ev.target.result;
                                    document.getElementById('rsRemoveLogoFlag').value = '';
                                    if (previewImg.complete && previewImg.naturalWidth > 0) extractColorsFromLogo(previewImg);
                                    else previewImg.addEventListener('load', () => extractColorsFromLogo(previewImg), { once: true });
                                };
                                reader.readAsDataURL(file);
                            });

                            document.getElementById('rsExtractColorsBtn')?.addEventListener('click', () => extractColorsFromLogo(previewImg));
                            document.getElementById('rsRemoveLogoBtn')?.addEventListener('click', () => {
                                document.getElementById('rsRemoveLogoFlag').value = '1';
                                previewImg.src = '';
                                previewImg.classList.add('d-none');
                                placeholder?.classList.remove('d-none');
                            });
                            pInput?.addEventListener('input', () => applyLivePalette(pInput.value, aInput.value));
                            aInput?.addEventListener('input', () => applyLivePalette(pInput.value, aInput.value));

                            // Favicon upload / URL / reset live preview
                            const favDropzone   = document.getElementById('rsFaviconDropzone');
                            const favFileInput  = document.getElementById('rsFaviconFileInput');
                            const favPreview    = document.getElementById('rsFaviconPreview');
                            const favTabPreview = document.getElementById('rsFaviconTabPreview');
                            const favUrlInput   = document.getElementById('rsFaviconUrlInput');
                            const favRemoveFlag = document.getElementById('rsRemoveFaviconFlag');
                            const favHeadLink   = document.getElementById('resellerFaviconLink');

                            function setFaviconPreview(src) {
                                const url = src || '/favicon.png';
                                if (favPreview) favPreview.src = url;
                                if (favTabPreview) favTabPreview.src = url;
                                if (favHeadLink) favHeadLink.href = url;
                            }

                            favDropzone?.addEventListener('click', () => favFileInput?.click());
                            favFileInput?.addEventListener('change', (e) => {
                                const file = e.target.files?.[0];
                                if (!file) return;
                                const reader = new FileReader();
                                reader.onload = (ev) => {
                                    if (favRemoveFlag) favRemoveFlag.value = '';
                                    setFaviconPreview(ev.target.result);
                                };
                                reader.readAsDataURL(file);
                            });
                            favUrlInput?.addEventListener('input', () => {
                                const v = favUrlInput.value.trim();
                                if (/^https?:\/\//i.test(v)) {
                                    if (favRemoveFlag) favRemoveFlag.value = '';
                                    setFaviconPreview(v);
                                }
                            });
                            document.getElementById('rsRemoveFaviconBtn')?.addEventListener('click', () => {
                                if (favRemoveFlag) favRemoveFlag.value = '1';
                                if (favFileInput) favFileInput.value = '';
                                if (favUrlInput) favUrlInput.value = '';
                                setFaviconPreview('/favicon.png');
                            });
                        })();
                    </script>

                <?php elseif ($tab === 'marketing'): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Marketing Tools &amp; Referrals</h1>
                            <p class="sa-page-sub">Ready-to-share promotional templates and your Sub-Channel Partner referral link.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="sa-card p-4 h-100">
                                <h2 class="h6 fw-bold mb-2"><i class="bi bi-whatsapp text-success me-1"></i>WhatsApp Promo Template</h2>
                                <textarea class="form-control small rounded-3 mb-2" rows="5" readonly id="waTpl">Launch your own branded online store in 5 minutes with <?= h($reseller['business_name']) ?>!&#10;Plans starting at ₹<?= (int)$pricingMap['explorer']['selling_monthly'] ?>/month + GST (12 months for the price of 10 on annual!).&#10;Reply YES for a live demo store.</textarea>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="navigator.clipboard?.writeText(document.getElementById('waTpl').value);this.textContent='Copied!';">Copy Message</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sa-card p-4 h-100">
                                <h2 class="h6 fw-bold mb-2"><i class="bi bi-link-45deg text-primary me-1"></i>Your Sub-Channel Partner Referral Link</h2>
                                <p class="small text-muted">Share your referral code <code><?= h($reseller['reseller_code']) ?></code> to onboard Sub-Channel Partners under your network.</p>
                                <input type="text" class="form-control form-control-sm rounded-3 mb-2 font-monospace" readonly id="refLinkBox" value="reseller/login.php?mode=register&ref=<?= h($reseller['reseller_code']) ?>">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="navigator.clipboard?.writeText(window.location.origin + '/' + document.getElementById('refLinkBox').value);this.textContent='Copied!';">Copy Referral Link</button>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tab === 'staff' && !$isStaff): ?>
                    <div class="sa-page-head">
                        <div>
                            <h1 class="sa-page-title">Staff &amp; Permissions</h1>
                            <p class="sa-page-sub">Create separate login credentials for your sales and operations team.</p>
                        </div>
                    </div>
                    <div class="row g-4">
                        <div class="col-lg-5">
                            <div class="sa-card p-4">
                                <h2 class="h6 fw-bold mb-3">Add Channel Partner Staff Account</h2>
                                <form method="POST" action="/reseller/staff">
                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="add_staff">
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Full Name *</label><input type="text" name="staff_name" class="form-control form-control-sm rounded-3" required></div>
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Email *</label><input type="email" name="staff_email" class="form-control form-control-sm rounded-3" required></div>
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Password (6+ chars) *</label><input type="password" name="staff_password" class="form-control form-control-sm rounded-3" minlength="6" required></div>
                                    <div class="mb-2"><label class="form-label small fw-semibold mb-1">Role Label</label><input type="text" name="role_label" class="form-control form-control-sm rounded-3" value="Sales Executive"></div>
                                    <div class="small fw-semibold mb-1">Permissions:</div>
                                    <div class="d-flex flex-wrap gap-2 mb-3 small">
                                        <label><input type="checkbox" name="perm_customers" value="1" checked> Customers</label>
                                        <label><input type="checkbox" name="perm_sales" value="1" checked> Sales</label>
                                        <label><input type="checkbox" name="perm_marketing" value="1" checked> Marketing</label>
                                        <label><input type="checkbox" name="perm_wallet" value="1"> View Wallet</label>
                                        <label><input type="checkbox" name="perm_reports" value="1"> Reports</label>
                                    </div>
                                    <button type="submit" class="sa-btn-cobalt w-100 justify-content-center py-2">Create Staff Login</button>
                                </form>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="sa-card p-4">
                                <h2 class="h6 fw-bold mb-3">Team Members (<?= count($staffList) ?>)</h2>
                                <?php if (empty($staffList)): ?>
                                    <p class="text-muted small mb-0">No staff accounts created yet.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($staffList as $st): ?>
                                            <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center gap-2">
                                                <div>
                                                    <div class="fw-bold small"><?= h($st['name']) ?> <span class="badge bg-light text-dark border ms-1"><?= h($st['role_label']) ?></span></div>
                                                    <div class="text-muted" style="font-size:0.74rem;"><?= h($st['email']) ?></div>
                                                </div>
                                                <form method="POST" action="/reseller/staff">
                                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="action" value="toggle_staff">
                                                    <input type="hidden" name="staff_id" value="<?= (int)$st['id'] ?>">
                                                    <input type="hidden" name="new_status" value="<?= $st['status'] === 'active' ? 'inactive' : 'active' ?>">
                                                    <button type="submit" class="btn btn-sm rounded-pill <?= $st['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" style="font-size:0.72rem;">
                                                        <?= $st['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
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
    <script src="/assets/js/live-sync.js?v=1" data-live-sync="reseller"></script>
</body>
</html>
