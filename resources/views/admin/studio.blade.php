<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title>Store Studio — <?= h($vendor['name'] ?? 'Kartiora') ?></title>
    <link rel="manifest" href="/manifest.php">
    <meta name="theme-color" content="#003B95">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/admin/assets/admin.css?v=20261207b" rel="stylesheet">
    <style>
        /* Responsive Left Sidebar (Desktop) + Bottom Navbar (Mobile) */
        .studio-layout-shell {
            display: flex;
            align-items: flex-start;
            gap: 1.5rem;
            max-width: 1380px;
            margin: 0 auto;
            padding: 1.25rem 1rem 2.5rem;
        }
        .studio-sidebar {
            width: 248px;
            flex: 0 0 248px;
            position: sticky;
            top: 84px;
            max-height: calc(100vh - 100px);
            overflow-y: auto;
            background: #FFFFFF;
            border: 1px solid #DCE5F4;
            border-radius: 20px;
            padding: 0.9rem 0.75rem;
            box-shadow: 0 10px 28px rgba(0, 59, 149, 0.05);
        }
        .studio-sidebar::-webkit-scrollbar { width: 5px; }
        .studio-sidebar::-webkit-scrollbar-thumb { background: #DCE5F4; border-radius: 999px; }
        .studio-side-group {
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94A3B8;
            padding: 0.65rem 0.75rem 0.3rem;
        }
        .studio-side-group:first-child { padding-top: 0.15rem; }
        .studio-side-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            width: 100%;
            text-align: left;
            padding: 0.56rem 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            text-decoration: none;
            background: transparent;
            border: 0;
            transition: background 0.14s ease, color 0.14s ease;
            margin-bottom: 2px;
        }
        .studio-side-link:hover {
            background: #F1F5FF;
            color: #003B95;
        }
        .studio-side-link.active {
            background: #003B95;
            color: #FFFFFF;
            box-shadow: 0 6px 14px rgba(0, 59, 149, 0.22);
        }
        .studio-side-link-left {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            min-width: 0;
        }
        .studio-side-link-left i {
            font-size: 0.98rem;
            flex-shrink: 0;
        }
        .studio-side-link .badge {
            font-size: 0.68rem;
            font-weight: 700;
        }
        .studio-main-content {
            flex: 1 1 auto;
            min-width: 0;
        }

        /* Mobile Fixed Bottom Navigation Bar */
        .studio-mobile-bottom-nav {
            display: none;
        }
        @media (max-width: 991.98px) {
            .studio-layout-shell {
                display: block;
                padding: 1rem 0.85rem 5.5rem;
            }
            .studio-sidebar {
                display: none !important;
            }
            .studio-mobile-bottom-nav {
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                align-items: center;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 1045;
                background: rgba(255, 255, 255, 0.97);
                backdrop-filter: blur(14px);
                border-top: 1px solid #DCE5F4;
                box-shadow: 0 -8px 24px rgba(15, 23, 42, 0.08);
                padding: 0.42rem 0.25rem calc(0.45rem + env(safe-area-inset-bottom, 0px));
            }
            .studio-mob-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 0.16rem;
                text-decoration: none;
                background: transparent;
                border: 0;
                color: #64748B;
                font-size: 0.66rem;
                font-weight: 600;
                padding: 0.25rem 0.15rem;
                position: relative;
            }
            .studio-mob-item i {
                font-size: 1.18rem;
                line-height: 1;
            }
            .studio-mob-item.active {
                color: #003B95;
                font-weight: 700;
            }
            .studio-mob-dot {
                position: absolute;
                top: 0;
                right: calc(50% - 16px);
                min-width: 16px;
                height: 16px;
                border-radius: 999px;
                background: #FF7A00;
                color: #FFFFFF;
                font-size: 0.58rem;
                font-weight: 800;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0 4px;
            }
        }
        .studio-more-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.65rem;
        }
        .studio-more-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 0.35rem;
            padding: 0.8rem 0.5rem;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            background: #FAFBFD;
            color: #1E293B;
            text-decoration: none;
            font-size: 0.74rem;
            font-weight: 600;
            position: relative;
        }
        .studio-more-tile.active {
            border-color: #003B95;
            background: #EEF4FF;
            color: #003B95;
        }
        .studio-more-tile i {
            font-size: 1.25rem;
            color: #003B95;
        }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <?php
        $__vExpRaw = $vendor['subscription_expires_at'] ?? null;
        if (!$__vExpRaw && !empty($vendor['owner_email'])) {
            $__vExpRaw = \App\Models\ResellerCustomer::whereRaw('LOWER(email) = ?', [strtolower($vendor['owner_email'])])->value('expires_at');
        }
        $__vDaysLeft = $__vExpRaw ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($__vExpRaw)->startOfDay(), false) : null;
    ?>
    @include('partials.subscription-renewal-alert', [
        'subDaysLeft'   => $__vDaysLeft,
        'subExpiresAt'  => $__vExpRaw ? \Carbon\Carbon::parse($__vExpRaw)->format('M j, Y') : null,
        'subPlanLabel'  => ucfirst((string) ($vendor['plan_tier'] ?? 'Starter')) . ' · ' . ucfirst((string) ($vendor['billing_cycle'] ?? 'Monthly')),
        'subRenewUrl'   => '/seller-onboarding',
        'subStorageKey' => 'krt_renewal_vendor_' . ($vendor['id'] ?? 0),
    ])

    <?php if ($isAdminDemo): ?>
        <!-- Free Admin Dashboard Demo Preview Action Bar -->
        <div class="py-2 px-3" style="background: linear-gradient(90deg, #07193A 0%, #003B95 100%); color: #fff;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;">Admin Demo Preview</span>
                    <span>Exploring Store Studio for <strong><?= h($vendor['name']) ?></strong> — all tabs unlocked</span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <a href="/store/<?= urlencode($vendor['subdomain']) ?>?preview=demo" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-shop-window me-1"></i>Store Preview
                    </a>
                    <a href="/demo-builder" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-pencil me-1"></i>Edit Demo
                    </a>
                    <a href="/pricing?store=<?= urlencode($vendor['name']) ?>&slug=<?= urlencode($vendor['subdomain']) ?>" class="btn btn-sm rounded-pill px-3 fw-bold" style="background:#FF7A00;color:#fff;">
                        Publish Store Live <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($isSuperAdminImpersonating)): ?>
        <div class="py-2 px-3" style="background: linear-gradient(90deg, #003B95 0%, #07193A 100%); color: #fff;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                    <span class="badge rounded-pill me-2" style="background:#FF7A00;color:#fff;">Super Admin Mode</span>
                    <span>Editing seller store: <strong><?= h($vendor['name']) ?></strong> (<?= h($vendor['subdomain']) ?>.com)</span>
                </div>
                <a href="/sadm012/overview?exit_impersonate=1" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Super Admin
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Slim Top Studio Header -->
    <header class="studio-topbar py-2 py-md-3">
        <div class="container-fluid px-3 px-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="max-width:1380px;">
            <!-- Brand & Store Pill -->
            <div class="studio-brand-block">
                <div class="d-flex align-items-center gap-2">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora" class="studio-brand-logo flex-shrink-0">
                    <span class="badge rounded-pill flex-shrink-0" style="background:<?= h($vendorPlan['badge_bg']) ?>;color:<?= h($vendorPlan['badge_color']) ?>;font-size:0.68rem;">
                        <?= h($vendorPlan['label']) ?>
                    </span>
                    <?php if (!empty($isSellerStaff) && !empty($sellerStaff)): ?>
                        <span class="badge rounded-pill flex-shrink-0" style="background:#EEF4FF;color:#003B95;border:1px solid #BFD4FF;font-size:0.66rem;">
                            <i class="bi bi-person-badge me-1"></i><?= h($sellerStaff->role_label ?: 'Staff') ?>
                        </span>
                    <?php elseif (($vendorTier ?? 'starter') !== 'pro'): ?>
                        <a href="/admin/upgrade<?= $adminDemoParam ?>" class="badge rounded-pill text-decoration-none flex-shrink-0" style="background:#FF7A00;color:#fff;font-size:0.66rem;">
                            <i class="bi bi-arrow-up-circle-fill me-1"></i>Upgrade
                        </a>
                    <?php else: ?>
                        <a href="/admin/upgrade<?= $adminDemoParam ?>" class="badge rounded-pill text-decoration-none flex-shrink-0 border" style="background:#F8FAFC;color:#475569;font-size:0.66rem;">
                            Manage Plan
                        </a>
                    <?php endif; ?>
                </div>
                <?php
                    $__topCustomDom = trim((string) ($vendor['custom_domain'] ?? ''));
                    $__topCustomSt  = trim((string) ($vendor['custom_domain_status'] ?? 'none'));
                    $__topHasCustom = !$isAdminDemo && $__topCustomDom !== '' && in_array($__topCustomSt, ['ssl_active', 'dns_verified'], true);
                    $__topLiveHref  = $liveStoreUrl ?? ('/store/' . urlencode($vendor['subdomain'] ?? '') . ($isAdminDemo ? '?preview=demo' : ''));
                ?>
                <div class="small text-muted studio-subdomain-text text-truncate" title="<?= h($__topHasCustom ? $__topCustomDom : (($vendor['subdomain'] ?? '') . '.kartiora.com')) ?>">
                    <?php if ($__topHasCustom): ?>
                        <i class="bi <?= $__topCustomSt === 'ssl_active' ? 'bi-lock-fill text-success' : 'bi-globe2 text-primary' ?> me-1"></i><?= h($__topCustomDom) ?>
                    <?php else: ?>
                        <?= h($vendor['subdomain'] ?? '') ?>.kartiora.com
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Quick Actions (icon-only on mobile) -->
            <div class="studio-actions">
                <?php if (!empty($productLimitHit)): ?>
                    <button type="button" class="studio-action-btn is-primary js-locked-feature" data-feature="product_limit" title="Upgrade to add more products">
                        <i class="bi bi-lock-fill"></i><span>Add Product</span>
                    </button>
                <?php else: ?>
                    <button type="button" class="studio-action-btn is-primary" id="openAddProductBtn" title="Add Product">
                        <i class="bi bi-plus-lg"></i><span>Add Product</span>
                    </button>
                <?php endif; ?>
                <button type="button" class="studio-action-btn" data-bs-toggle="modal" data-bs-target="#storeQrModal" title="Share Store QR Code">
                    <i class="bi bi-qr-code"></i><span>Store QR</span>
                </button>
                <?php if (!$isAdminDemo): ?>
                <button type="button" class="studio-action-btn" data-bs-toggle="modal" data-bs-target="#sellerChangePwdModal" title="Change Password via OTP">
                    <i class="bi bi-key-fill"></i><span>Password</span>
                </button>
                <a href="/admin/support/new?type=bug" class="studio-action-btn d-none d-md-inline-flex" id="studioReportBugBtn" title="Report a Bug" onclick="this.href='/admin/support/new?type=bug&from='+encodeURIComponent(window.location.href)">
                    <i class="bi bi-bug"></i><span>Report Bug</span>
                </a>
                <?php endif; ?>
                <a href="<?= h($__topLiveHref) ?>"
                   target="_blank" class="studio-action-btn" title="<?= $isAdminDemo ? 'Store Preview' : 'Live Store' ?>">
                    <i class="bi bi-box-arrow-up-right"></i><span><?= $isAdminDemo ? 'Store Preview' : 'Live Store' ?></span>
                </a>
                <button type="button" class="studio-action-btn d-none d-md-inline-flex" data-pwa-install title="Install Seller App">
                    <i class="bi bi-download"></i><span>Install App</span>
                </button>
                <?php if ($isAdminDemo): ?>
                    <a href="/login" class="studio-action-btn is-danger" title="Exit Preview">
                        <i class="bi bi-x-lg"></i><span class="d-none d-lg-inline">Exit</span>
                    </a>
                <?php else: ?>
                    <a href="/logout" class="studio-action-btn is-danger" title="Log out">
                        <i class="bi bi-box-arrow-right"></i><span class="d-none d-lg-inline">Log out</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php
        $__lowStockNavCnt = 0;
        foreach ($products as $__ip) {
            $__st = (int) ($__ip['stock'] ?? 0);
            $__th = (int) ($__ip['low_stock_threshold'] ?? 5);
            if ($__st <= $__th) $__lowStockNavCnt++;
        }
        $__canTab = static function (string $t) use ($isSellerStaff, $staffAllowedTabs): bool {
            if (empty($isSellerStaff)) return true;
            return is_array($staffAllowedTabs) && in_array($t, $staffAllowedTabs, true);
        };
    ?>

    <div class="studio-layout-shell">
        <!-- Desktop Left Sidebar Navigation -->
        <aside class="studio-sidebar" aria-label="Store Studio Navigation">
            <?php if ($__canTab('store')): ?>
            <div class="studio-side-group">Storefront</div>
            <a href="store<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'store' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-shop-window"></i>Business Profile</span>
            </a>
            <a href="/admin/editor<?= $adminDemoParam ?>" class="studio-side-link">
                <span class="studio-side-link-left"><i class="bi bi-palette2"></i>Storefront Editor</span>
            </a>
            <a href="/admin/themes" class="studio-side-link">
                <span class="studio-side-link-left"><i class="bi bi-brush-fill"></i>Themes</span>
            </a>
            <?php endif; ?>

            <?php if ($__canTab('products') || $__canTab('inventory') || $__canTab('categories') || $__canTab('orders') || $__canTab('returns')): ?>
            <div class="studio-side-group">Catalog &amp; Orders</div>
            <?php if ($__canTab('products')): ?>
            <a href="products<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'products' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-grid-fill"></i>Products</span>
                <span class="badge rounded-pill <?= $tab === 'products' ? 'bg-white text-dark' : 'bg-light text-dark' ?>"><?= count($products) ?></span>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('inventory')): ?>
            <a href="inventory<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'inventory' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-boxes"></i>Inventory</span>
                <?php if ($__lowStockNavCnt > 0): ?>
                    <span class="badge rounded-pill bg-danger text-white"><?= $__lowStockNavCnt ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('categories')): ?>
            <a href="categories<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'categories' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-folder-fill"></i>Categories</span>
                <span class="badge rounded-pill <?= $tab === 'categories' ? 'bg-white text-dark' : 'bg-light text-dark' ?>"><?= count($managedCategories) ?></span>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('orders')): ?>
            <a href="orders<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'orders' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-bag-check-fill"></i>Orders</span>
                <?php if ($pendingOrdersCount > 0): ?>
                    <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;"><?= $pendingOrdersCount ?></span>
                <?php else: ?>
                    <span class="badge rounded-pill <?= $tab === 'orders' ? 'bg-white text-dark' : 'bg-light text-dark' ?>"><?= count($vendorOrders) ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('returns')): ?>
            <a href="returns<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'returns' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-arrow-return-left"></i>Returns</span>
                <?php if (!empty($pendingReturnsCount)): ?>
                    <span class="badge rounded-pill" style="background:#EF4444;color:#fff;"><?= (int) $pendingReturnsCount ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('orders')): ?>
            <a href="/admin/invoices" class="studio-side-link">
                <span class="studio-side-link-left"><i class="bi bi-receipt"></i>Invoices</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <div class="studio-side-group">Finance &amp; Growth</div>
            <?php if ($__canTab('payments')): ?>
            <a href="payments<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'payments' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-wallet2"></i>Payments</span>
            </a>
            <?php endif; ?>
            <?php if ($__canTab('payment-approvals')): ?>
            <?php if (!empty($sellerRazorpayEnabled)): ?>
                <span class="studio-side-link" title="Auto-verified via Razorpay — manual UPI approval not required" style="opacity:0.42;pointer-events:none;cursor:not-allowed;">
                    <span class="studio-side-link-left"><i class="bi bi-patch-check"></i>Payment Approvals</span>
                </span>
            <?php else: ?>
                <a href="payment-approvals<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'payment-approvals' ? 'active' : '' ?>">
                    <span class="studio-side-link-left"><i class="bi bi-patch-check-fill"></i>Payment Approvals</span>
                    <?php if (!empty($pendingUpiApprovalsCnt)): ?>
                        <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;"><?= (int) $pendingUpiApprovalsCnt ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($__canTab('loyalty')): ?>
            <?php if (!empty($canLoyalty)): ?>
                <a href="loyalty<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'loyalty' ? 'active' : '' ?>">
                    <span class="studio-side-link-left"><i class="bi bi-award-fill"></i>Loyalty</span>
                </a>
            <?php else: ?>
                <button type="button" class="studio-side-link js-locked-feature" data-feature="loyalty" style="opacity:0.78;">
                    <span class="studio-side-link-left"><i class="bi bi-lock-fill text-warning"></i>Loyalty</span>
                </button>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($showAnalyticsTab && $__canTab('analytics')): ?>
                <a href="analytics<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'analytics' ? 'active' : '' ?>">
                    <span class="studio-side-link-left"><i class="bi bi-graph-up-arrow"></i>Analytics</span>
                </a>
            <?php endif; ?>
            <?php if ($__canTab('notifications')): ?>
            <?php if (!empty($canMarketing)): ?>
                <a href="notifications<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'notifications' ? 'active' : '' ?>">
                    <span class="studio-side-link-left"><i class="bi bi-bell-fill"></i>Alerts</span>
                    <span class="badge rounded-pill <?= $tab === 'notifications' ? 'bg-white text-dark' : 'bg-light text-dark' ?>"><?= count($storeNotifications) ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="studio-side-link js-locked-feature" data-feature="marketing" style="opacity:0.78;">
                    <span class="studio-side-link-left"><i class="bi bi-lock-fill text-warning"></i>Alerts</span>
                </button>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($__canTab('support')): ?>
            <a href="support<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'support' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-chat-dots-fill"></i>Support</span>
                <?php if ($unreadSupportCount > 0): ?>
                    <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;"><?= $unreadSupportCount ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>

            <?php if (empty($isSellerStaff)): ?>
            <div class="studio-side-group">Team &amp; Access</div>
            <a href="staff<?= $adminDemoParam ?>" class="studio-side-link <?= $tab === 'staff' ? 'active' : '' ?>">
                <span class="studio-side-link-left"><i class="bi bi-people-fill"></i>Staff Accounts</span>
                <span class="badge rounded-pill <?= $tab === 'staff' ? 'bg-white text-dark' : 'bg-light text-dark' ?>"><?= count($staffMembers ?? []) ?>/<?= (int) ($staffLimit ?? 1) ?></span>
            </a>
            <?php endif; ?>
        </aside>

        <main class="studio-main-content">
        <!-- Friendly Flash Toast/Banner -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> fs-5 me-2"></i>
                <div><?= h($flash['msg']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'store'): ?>
            <!-- VISUAL BUSINESS PROFILE EDITOR -->
            <form method="POST" enctype="multipart/form-data" id="storeEditorForm">
                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="update_store">
                <input type="hidden" name="vendor_id" value="<?= $activeVendorId ?>">
                <input type="hidden" name="remove_logo" id="removeLogoFlag" value="">
                <input type="hidden" name="remove_banner" id="removeBannerFlag" value="">

                <!-- Hidden real file inputs triggered by clicking visual photos -->
                <input type="file" name="banner_file" id="bannerFileInput" class="d-none" accept="image/*">
                <input type="file" name="logo_file" id="logoFileInput" class="d-none" accept="image/*">

                <div class="studio-card overflow-hidden mb-4">
                    <!-- Clickable Cover Photo Banner -->
                    <div class="visual-cover-editor" id="coverDropzone" title="Click to change business cover photo">
                        <img id="bannerPreview"
                             src="<?= h($currCover ?: '') ?>"
                             class="<?= $currCover ? '' : 'd-none' ?>"
                             alt="Business cover photo">
                        <div id="bannerEmptyPrompt" class="cover-empty-prompt <?= $currCover ? 'd-none' : '' ?>">
                            <i class="bi bi-image fs-2 mb-1 opacity-75"></i>
                            <div class="fw-semibold">Click to Upload Business Cover Photo</div>
                            <div class="small opacity-75">Recommended 1200 × 400px (JPG, PNG, WebP)</div>
                        </div>
                        <div class="cover-edit-overlay">
                            <button type="button" class="btn btn-light btn-sm rounded-pill fw-semibold shadow-sm" id="changeBannerBtn">
                                <i class="bi bi-camera-fill me-1 text-primary"></i>Change Cover Photo
                            </button>
                            <?php if ($currCover): ?>
                                <button type="button" class="btn btn-dark btn-sm rounded-pill opacity-75" id="removeBannerBtn" title="Remove cover photo">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Overlapping Visual Header -->
                    <div class="p-4 pt-3">
                        <div class="d-flex flex-column flex-md-row align-items-start gap-3 gap-md-4 mb-4">
                            <!-- Clickable Business Logo -->
                            <div class="visual-logo-editor" id="logoDropzone" title="Click to change business logo">
                                <img id="logoPreview"
                                     src="<?= h($currLogo ?: 'https://placehold.co/200x200/5B63FF/FFFFFF?text=' . urlencode($vendor['logo_initials'])) ?>"
                                     alt="Business logo">
                                <div class="logo-camera-badge">
                                    <i class="bi bi-camera-fill fs-5 mb-1"></i>
                                    <span>Change Logo</span>
                                </div>
                            </div>

                            <div class="flex-grow-1 w-100">
                                <div class="small text-muted mb-1">
                                    <i class="bi bi-pencil-fill me-1" style="color:var(--gv-blue);"></i>Click your name or photos above to edit directly
                                </div>
                                <input type="text" name="name" class="form-control inline-title-input mb-2" required
                                       value="<?= h($vendor['name']) ?>" placeholder="Your Business Name">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <input type="text" name="tagline" class="form-control form-control-sm"
                                               value="<?= h($vendor['tagline']) ?>" placeholder="Short tagline (e.g. Handmade home decor & gifts)">
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="business_type" class="form-control form-control-sm"
                                               value="<?= h($vendor['business_type'] ?? '') ?>" placeholder="Business category (e.g. Lifestyle Store)">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Clean 2-Column Grouped Sections -->
                        <div class="row g-4">
                            <!-- About & Address -->
                            <div class="col-lg-7">
                                <div class="mb-3">
                                    <label class="studio-label"><i class="bi bi-card-text"></i>About Your Business</label>
                                    <textarea name="bio" rows="4" class="form-control" placeholder="Tell shoppers what makes your business special..."><?= h($vendor['bio']) ?></textarea>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="studio-label"><i class="bi bi-geo-alt-fill"></i>Full Business Address</label>
                                        <input type="text" name="address" class="form-control" value="<?= h($vendor['address'] ?? '') ?>" placeholder="Shop no., street, area, city">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="studio-label"><i class="bi bi-pin-map-fill"></i>City / Short Location</label>
                                        <input type="text" name="location" class="form-control" value="<?= h($vendor['location']) ?>" placeholder="e.g. Bengaluru, India">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="studio-label"><i class="bi bi-clock-fill"></i>Business Hours</label>
                                        <input type="text" name="business_hours" class="form-control" value="<?= h($vendor['business_hours'] ?? '') ?>" placeholder="Mon - Sat, 10 AM - 8 PM">
                                    </div>
                                </div>
                            </div>

                            <!-- Contact, Subdomain & Policies -->
                            <div class="col-lg-5">
                                <div class="p-3 rounded-4" style="background:var(--gv-bg);border:1px solid var(--gv-border);">
                                    <div class="fw-bold small mb-3">Contact, Subdomain &amp; Policies</div>

                                    <div class="mb-3">
                                        <label class="studio-label"><i class="bi bi-layout-text-window-reverse"></i>Storefront UI Design</label>
                                        <?php $rawUiTheme = $vendor['ui_theme'] ?? 'editorial'; $currUiTheme = in_array($rawUiTheme, ['editorial', 'boutique', 'harvest'], true) ? $rawUiTheme : 'editorial'; ?>
                                        <div class="d-flex flex-column gap-3">
                                            <?php
                                                $uiChoices = [
                                                    'editorial' => ['name' => 'Editorial Story',  'desc' => 'Solid brand header, tall editorial hero, category stories & clean grid'],
                                                    'boutique'  => ['name' => 'Boutique Promo',   'desc' => 'Announcement bar, 50/50 split hero, circular categories & deal spotlight'],
                                                    'harvest'   => ['name' => 'Artisan Market',   'desc' => 'Warm linen ranked bestseller carousel, social proof badges, ratings & quick-add pills'],
                                                ];
                                                $activeDynThemes = \App\Models\Theme::where('status', 'active')->orderBy('name')->get();
                                                $currDynThemeId  = (int) ($vendor['theme_id'] ?? 0);
                                                foreach ($uiChoices as $tk => $tMeta):
                                                    $isSel = ($currDynThemeId === 0 && $currUiTheme === $tk);
                                            ?>
                                                <label class="d-flex align-items-start justify-content-between gap-3 bg-white border rounded-4 p-3 mb-0"
                                                       style="cursor:pointer;transition:all 0.15s ease;<?= $isSel ? 'border-color:var(--gv-blue)!important;background:#F8FAFF!important;box-shadow:0 0 0 3px rgba(0,59,149,0.1);' : '' ?>">
                                                    <div class="d-flex align-items-start gap-2 min-w-0">
                                                        <input type="radio" name="ui_theme" value="<?= h($tk) ?>" class="form-check-input mt-1 flex-shrink-0" <?= $isSel ? 'checked' : '' ?>>
                                                        <div class="min-w-0">
                                                            <div class="fw-bold small text-dark mb-1"><?= h($tMeta['name']) ?></div>
                                                            <div class="text-muted" style="font-size:0.75rem;line-height:1.45;"><?= h($tMeta['desc']) ?></div>
                                                        </div>
                                                    </div>
                                                    <a href="/store/<?= urlencode($vendor['subdomain']) ?>?theme=<?= h($tk) ?>" target="_blank"
                                                       class="btn btn-sm btn-light border rounded-pill px-3 py-1 flex-shrink-0 fw-semibold"
                                                       style="font-size:0.74rem;" onclick="event.stopPropagation();">
                                                        Preview <i class="bi bi-box-arrow-up-right ms-1"></i>
                                                    </a>
                                                </label>
                                            <?php endforeach; ?>

                                            <?php foreach ($activeDynThemes as $dt): $isDynSel = ($currDynThemeId === (int) $dt->id); ?>
                                                <div class="d-flex align-items-start justify-content-between gap-3 bg-white border rounded-4 p-3 mb-0"
                                                     style="<?= $isDynSel ? 'border-color:var(--gv-blue)!important;background:#F8FAFF!important;box-shadow:0 0 0 3px rgba(0,59,149,0.1);' : '' ?>">
                                                    <div class="min-w-0">
                                                        <div class="fw-bold small text-dark mb-1">
                                                            <?= h($dt->name) ?>
                                                            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary ms-1" style="font-size:0.65rem;">Theme Package v<?= h($dt->version) ?></span>
                                                            <?php if ($isDynSel): ?><span class="badge rounded-pill bg-success ms-1" style="font-size:0.65rem;">Active</span><?php endif; ?>
                                                        </div>
                                                        <div class="text-muted" style="font-size:0.75rem;">Custom uploaded storefront theme (<?= h($dt->slug) ?>)</div>
                                                    </div>
                                                    <div class="d-flex gap-1 flex-shrink-0">
                                                        <a href="/admin/themes/<?= (int) $dt->id ?>/preview" target="_blank" class="btn btn-sm btn-light border rounded-pill px-2 py-1 fw-semibold" style="font-size:0.72rem;">Preview</a>
                                                        <?php if ($isDynSel): ?>
                                                            <a href="/admin/themes/<?= (int) $dt->id ?>/customize" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold" style="font-size:0.72rem;">Customize</a>
                                                        <?php else: ?>
                                                            <a href="/admin/themes" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold" style="font-size:0.72rem;">Select</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="studio-label"><i class="bi bi-palette-fill"></i>Store Theme Colors (Auto-Matched to Logo)</label>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <label class="d-flex align-items-center gap-2 bg-white border rounded-3 px-2 py-1 small fw-semibold mb-0" style="cursor:pointer;">
                                                <input type="color" name="theme_primary" id="themePrimaryInput" value="<?= h($vendor['theme_primary'] ?? '#003B95') ?>" class="border-0 p-0 bg-transparent" style="width:26px;height:26px;cursor:pointer;">
                                                <span>Primary</span>
                                            </label>
                                            <label class="d-flex align-items-center gap-2 bg-white border rounded-3 px-2 py-1 small fw-semibold mb-0" style="cursor:pointer;">
                                                <input type="color" name="theme_accent" id="themeAccentInput" value="<?= h($vendor['theme_accent'] ?? '#FF7A00') ?>" class="border-0 p-0 bg-transparent" style="width:26px;height:26px;cursor:pointer;">
                                                <span>Accent</span>
                                            </label>
                                            <button type="button" id="extractLogoColorsBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Detect colors from your logo">
                                                <i class="bi bi-eyedropper me-1"></i>Match Logo
                                            </button>
                                        </div>
                                        <div id="themeExtractHint" class="text-muted mt-1" style="font-size:0.72rem;">Uploading a logo automatically updates your storefront colors!</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="studio-label"><i class="bi bi-globe2"></i>Store Subdomain</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="subdomain" class="form-control" required value="<?= h($vendor['subdomain']) ?>">
                                            <span class="input-group-text bg-white text-muted">.com</span>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-telephone-fill"></i>Phone</label>
                                            <input type="text" name="phone" class="form-control form-control-sm" value="<?= h($vendor['phone']) ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-whatsapp"></i>WhatsApp</label>
                                            <input type="text" name="whatsapp" class="form-control form-control-sm" value="<?= h($vendor['whatsapp'] ?? '') ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-envelope-fill"></i>Email</label>
                                            <input type="email" name="contact_email" class="form-control form-control-sm" value="<?= h($vendor['contact_email']) ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-instagram"></i>Instagram</label>
                                            <input type="text" name="instagram" class="form-control form-control-sm" value="<?= h($vendor['instagram'] ?? '') ?>" placeholder="@yourhandle">
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <label class="studio-label"><i class="bi bi-truck"></i>Shipping Note</label>
                                        <input type="text" name="shipping_note" class="form-control form-control-sm" value="<?= h($vendor['shipping_note']) ?>">
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-arrow-repeat"></i>Returns</label>
                                            <input type="text" name="return_policy" class="form-control form-control-sm" value="<?= h($vendor['return_policy']) ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="studio-label"><i class="bi bi-lightning-charge-fill"></i>Response</label>
                                            <input type="text" name="response_time" class="form-control form-control-sm" value="<?= h($vendor['response_time']) ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Drag & Drop Storefront Page Layout Builder (Place Offers Banner Anywhere) -->
                        <?php
                        $layoutCatalog = [
                            'offers_banner' => ['label' => 'Sales & Offers Promo Banner',        'desc' => 'Deals Live badge, max % OFF & Shop Best Sellers CTA', 'icon' => 'bi-fire',             'highlight' => true],
                            'products'      => ['label' => 'Best Selling Products Grid',         'desc' => 'Main filterable product catalog & sort bar',          'icon' => 'bi-grid-fill',        'highlight' => false],
                            'highlights'    => ['label' => 'Store Highlights (Featured & New)',  'desc' => 'Tabbed Featured Items & New Arrivals showcase',       'icon' => 'bi-star-fill',        'highlight' => false],
                            'policies'      => ['label' => 'Store Trust & Policies Panel',       'desc' => 'Rating card, fast dispatch, returns & support info',  'icon' => 'bi-shield-check',     'highlight' => false],
                            'reviews'       => ['label' => 'Customer Store Reviews',             'desc' => 'Buyer reviews list & review submission form',         'icon' => 'bi-chat-quote-fill',  'highlight' => false],
                        ];
                        $savedOrder = array_filter(array_map('trim', explode(',', (string)($vendor['layout_order'] ?? 'products,offers_banner,highlights,policies,reviews'))));
                        $orderedKeys = array_values(array_unique(array_intersect($savedOrder, array_keys($layoutCatalog))));
                        foreach (array_keys($layoutCatalog) as $k) {
                            if (!in_array($k, $orderedKeys, true)) $orderedKeys[] = $k;
                        }
                        ?>
                        <div class="mt-4 p-3 p-md-4 rounded-4 border" style="background:#FAFBFD;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <div class="fw-bold small d-flex align-items-center gap-2">
                                        <i class="bi bi-arrows-move text-primary"></i>
                                        Storefront Page Layout — Drag to Place Offers Banner
                                    </div>
                                    <div class="text-muted" style="font-size:0.75rem;">Drag and drop sections (or use ↑ / ↓ on mobile) to choose exactly where your Offers Banner appears on your live page.</div>
                                </div>
                                <span class="badge rounded-pill" style="background:#FFF2E6;color:#C2410C;">Live Layout</span>
                            </div>

                            <input type="hidden" name="layout_order" id="layoutOrderInput" value="<?= h(implode(',', $orderedKeys)) ?>">

                            <div id="layoutSortableList" class="d-flex flex-column gap-2">
                                <?php foreach ($orderedKeys as $bKey):
                                    $bMeta = $layoutCatalog[$bKey];
                                ?>
                                    <div class="layout-drag-item d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3 rounded-3 border bg-white"
                                         draggable="true"
                                         data-block="<?= h($bKey) ?>"
                                         style="cursor:grab;max-width:100%;overflow:hidden;<?= $bMeta['highlight'] ? 'border-color:#FDBA74 !important;background:linear-gradient(90deg,#FFF7ED 0%,#FFFFFF 65%);' : '' ?>">
                                        <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0" style="min-width:0;">
                                            <i class="bi bi-grip-vertical text-muted fs-5 flex-shrink-0"></i>
                                            <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                                  style="width:34px;height:34px;<?= $bMeta['highlight'] ? 'background:#FF7A00;color:#fff;' : 'background:#EBF2FF;color:#003B95;' ?>">
                                                <i class="bi <?= h($bMeta['icon']) ?>"></i>
                                            </span>
                                            <div class="flex-grow-1 min-w-0" style="min-width:0;">
                                                <div class="fw-bold small text-dark d-flex flex-wrap align-items-center gap-1" style="line-height:1.3;overflow-wrap:anywhere;">
                                                    <span><?= h($bMeta['label']) ?></span>
                                                    <?php if ($bMeta['highlight']): ?>
                                                        <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;font-size:0.64rem;">Draggable Offer</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted" style="font-size:0.73rem;line-height:1.35;overflow-wrap:anywhere;"><?= h($bMeta['desc']) ?></div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-light border rounded-circle move-block-up" style="width:28px;height:28px;padding:0;" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                                            <button type="button" class="btn btn-sm btn-light border rounded-circle move-block-down" style="width:28px;height:28px;padding:0;" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="small text-muted">Tip: Every edit updates your live storefront instantly after saving.</span>
                            <button type="submit" class="btn btn-gv-primary px-4">
                                <i class="bi bi-check2-circle me-1"></i>Save Business Profile
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Floating Save Pill Dock (appears automatically when anything is modified) -->
                <div class="save-dock" id="saveDock">
                    <span class="small fw-medium"><i class="bi bi-dot text-warning fs-4 align-middle"></i>You have unsaved changes</span>
                    <button type="submit" class="btn btn-gv-primary btn-sm px-3">Save Now</button>
                </div>
            </form>

            <!-- Custom Domain & Free SSL Connection Card -->
            <?php
                $__cdDomain = trim((string) ($vendor['custom_domain'] ?? ''));
                $__cdStatus = trim((string) ($vendor['custom_domain_status'] ?? 'none'));
                $__cdError  = trim((string) ($vendor['custom_domain_error'] ?? ''));
                $__cdIp     = $serverPublicIp ?? '13.201.187.136';
                $__cdMeta   = match ($__cdStatus) {
                    'ssl_active'   => ['label' => 'SSL Active & Live', 'bg' => '#DCFCE7', 'fg' => '#166534', 'border' => '#86EFAC', 'icon' => 'bi-lock-fill'],
                    'dns_verified' => ['label' => 'DNS Verified',      'bg' => '#DBEAFE', 'fg' => '#1E40AF', 'border' => '#93C5FD', 'icon' => 'bi-check-circle-fill'],
                    'pending_dns'  => ['label' => 'Waiting for DNS',   'bg' => '#FEF3C7', 'fg' => '#92400E', 'border' => '#FCD34D', 'icon' => 'bi-hourglass-split'],
                    'failed'       => ['label' => 'Action Required',   'bg' => '#FEE2E2', 'fg' => '#991B1B', 'border' => '#FCA5A5', 'icon' => 'bi-exclamation-triangle-fill'],
                    default        => ['label' => 'Not Connected',     'bg' => '#F1F5F9', 'fg' => '#475569', 'border' => '#CBD5E1', 'icon' => 'bi-globe2'],
                };
            ?>
            <div class="studio-card p-4 p-lg-5 mt-4" id="customDomainCard" style="border: 1.5px solid #D8E4F8;">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h3 class="h5 fw-bold mb-0"><i class="bi bi-globe2 me-2" style="color:var(--gv-blue);"></i>Custom Domain &amp; Free HTTPS SSL</h3>
                            <span class="badge rounded-pill px-3 py-1" style="background:<?= h($__cdMeta['bg']) ?>;color:<?= h($__cdMeta['fg']) ?>;border:1px solid <?= h($__cdMeta['border']) ?>;font-size:0.74rem;">
                                <i class="bi <?= h($__cdMeta['icon']) ?> me-1"></i><?= h($__cdMeta['label']) ?>
                            </span>
                        </div>
                        <p class="text-muted small mb-0">
                            Connect your own registered domain (e.g. <strong>yourbrand.com</strong>) so customers shop directly on your brand URL with automatic Let&rsquo;s Encrypt SSL.
                        </p>
                    </div>
                    <?php if ($__cdDomain !== '' && in_array($__cdStatus, ['ssl_active', 'dns_verified'], true)): ?>
                        <a href="<?= $__cdStatus === 'ssl_active' ? 'https://' : 'http://' ?><?= h($__cdDomain) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Visit <?= h($__cdDomain) ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($__cdStatus === 'ssl_active' && $__cdDomain !== ''): ?>
                    <div class="p-3 rounded-3 mb-4 d-flex align-items-start gap-2" style="background:#F0FDF4;border:1px solid #BBF7D0;color:#14532D;">
                        <i class="bi bi-shield-lock-fill fs-5 mt-1 text-success"></i>
                        <div class="small">
                            <div class="fw-bold">Your custom domain is live with HTTPS!</div>
                            <div>Customers visiting <a href="https://<?= h($__cdDomain) ?>" target="_blank" rel="noopener" class="fw-semibold text-success">https://<?= h($__cdDomain) ?></a> or <strong>www.<?= h($__cdDomain) ?></strong> now see your storefront directly, and SSL renews automatically every 60 days.</div>
                        </div>
                    </div>
                <?php elseif ($__cdError !== ''): ?>
                    <div class="p-3 rounded-3 mb-4 d-flex align-items-start gap-2" style="background:#FFFBEB;border:1px solid #FDE68A;color:#78350F;">
                        <i class="bi bi-info-circle-fill fs-5 mt-1 text-warning"></i>
                        <div class="small">
                            <div class="fw-bold">DNS / SSL Check Details</div>
                            <div><?= h($__cdError) ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" action="/admin/store<?= $adminDemoParam ?>" class="mb-4">
                    <input type="hidden" name="_token" value="<?= h($token) ?>">
                    <label class="form-label small fw-semibold text-secondary">Your Custom Domain Name</label>
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-lg-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted small fw-semibold">https://</span>
                                <input type="text"
                                       name="custom_domain"
                                       class="form-control"
                                       placeholder="yourbrand.com"
                                       value="<?= h($__cdDomain) ?>"
                                       autocomplete="off"
                                       spellcheck="false">
                            </div>
                        </div>
                        <div class="col-12 col-lg-6 d-flex flex-wrap gap-2">
                            <button type="submit" name="action" value="save_custom_domain" class="btn btn-outline-primary rounded-pill px-3 fw-semibold">
                                <i class="bi bi-floppy me-1"></i>Save Domain
                            </button>
                            <button type="submit" name="action" value="verify_custom_domain" class="btn btn-gv-primary rounded-pill px-3 fw-semibold">
                                <i class="bi bi-shield-check me-1"></i>Verify DNS &amp; Activate SSL
                            </button>
                        </div>
                    </div>
                    <div class="form-text small mt-1">Enter your root domain without <code>http://</code> or paths (for example: <code>aurelialiving.com</code> or <code>shop.yourbrand.in</code>).</div>
                </form>

                <!-- Step-by-step DNS Instructions -->
                <div class="p-3 p-md-4 rounded-4" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="fw-bold small text-dark">
                            <i class="bi bi-hdd-network me-1" style="color:var(--gv-blue);"></i>Step-by-Step DNS Records (GoDaddy, Hostinger, Namecheap, Cloudflare, BigRock)
                        </div>
                        <button type="button"
                                class="btn btn-sm btn-white border rounded-pill px-3 py-1 small fw-semibold"
                                style="background:#fff;"
                                onclick="navigator.clipboard.writeText('<?= h($__cdIp) ?>').then(()=>{this.innerHTML='<i class=\'bi bi-check2 text-success me-1\'></i>Copied <?= h($__cdIp) ?>';setTimeout(()=>{this.innerHTML='<i class=\'bi bi-clipboard me-1\'></i>Copy Server IP';},2200);})">
                            <i class="bi bi-clipboard me-1"></i>Copy Server IP
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2 bg-white rounded-3 overflow-hidden" style="border:1px solid #E2E8F0;">
                            <thead style="background:#EEF4FF;">
                                <tr class="small text-secondary">
                                    <th class="ps-3 py-2">Type</th>
                                    <th class="py-2">Host / Name</th>
                                    <th class="py-2">Points To / Value</th>
                                    <th class="pe-3 py-2">TTL</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <tr>
                                    <td class="ps-3 py-2"><span class="badge bg-primary-subtle text-primary border border-primary-subtle">A</span></td>
                                    <td class="py-2"><code>@</code> <span class="text-muted">(root domain)</span></td>
                                    <td class="py-2"><code class="fw-bold text-dark"><?= h($__cdIp) ?></code></td>
                                    <td class="pe-3 py-2 text-muted">Auto / 600s</td>
                                </tr>
                                <tr>
                                    <td class="ps-3 py-2"><span class="badge bg-primary-subtle text-primary border border-primary-subtle">A</span></td>
                                    <td class="py-2"><code>www</code></td>
                                    <td class="py-2"><code class="fw-bold text-dark"><?= h($__cdIp) ?></code></td>
                                    <td class="pe-3 py-2 text-muted">Auto / 600s</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <ol class="small text-muted mb-0 ps-3" style="line-height:1.65;">
                        <li>Log in to your domain provider&rsquo;s <strong>DNS Management</strong> page and remove any old parked <code>A</code> records for <code>@</code> and <code>www</code>.</li>
                        <li>Add the two <code>A</code> records above pointing to <strong><?= h($__cdIp) ?></strong>. (If you use Cloudflare, set Proxy Status to <strong>DNS Only / Grey Cloud</strong> during verification.)</li>
                        <li>Wait 2&ndash;10 minutes for DNS propagation, then click <strong>Verify DNS &amp; Activate SSL</strong> above.</li>
                    </ol>
                </div>

                <?php if ($__cdDomain !== ''): ?>
                    <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="small text-muted">Default store link: <a href="/store/<?= urlencode($vendor['subdomain'] ?? '') ?>" target="_blank" class="text-decoration-none">/store/<?= h($vendor['subdomain'] ?? '') ?></a> (always stays active as backup)</span>
                        <form method="post" action="/admin/store<?= $adminDemoParam ?>" onsubmit="return confirm('Disconnect <?= h($__cdDomain) ?> from your store?');">
                            <input type="hidden" name="_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="remove_custom_domain">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="bi bi-trash3 me-1"></i>Disconnect Domain
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($tab === 'products'): ?>
            <!-- VISUAL PRODUCTS STUDIO -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Your <span style="color:var(--gv-blue);">Products</span></h2>
                    <p class="text-muted small mb-0">Click any product card to edit its photo, price, or description in a slide-over drawer.</p>
                </div>

                <!-- Search Products -->
                <div class="position-relative" style="min-width: 260px;">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="search" id="adminProductSearch" class="form-control rounded-pill ps-5 bg-white" placeholder="Find a product...">
                </div>
            </div>

            <!-- Category Filter Chips -->
            <?php if (count($productCategories) > 1): ?>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach ($productCategories as $idx => $cat): ?>
                        <button type="button" class="filter-chip <?= $idx === 0 ? 'active' : '' ?>" data-cat="<?= h($cat) ?>">
                            <?= h($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Visual Product Cards Grid -->
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="studioProductGrid">
                <!-- Big Friendly "+ Add New Product" Card -->
                <div class="col">
                    <div class="add-product-tile" id="addProductTile">
                        <span class="plus-circle"><i class="bi bi-plus-lg"></i></span>
                        <div class="fw-bold mb-1">Add New Product</div>
                        <div class="small text-muted">Upload a photo, set a price &amp; publish instantly</div>
                    </div>
                </div>

                <?php foreach ($products as $p): ?>
                    <?php
                    $thumb = assetUrl($p['image_path'], '/') ?: 'https://placehold.co/600x450/F5F4FF/5B63FF?text=No+Photo';
                    $payload = [
                        'id'             => (int)$p['id'],
                        'name'           => $p['name'],
                        'category'       => $p['category'],
                        'price'          => $p['price'],
                        'original_price' => $p['original_price'],
                        'stock'          => (int)$p['stock'],
                        'badge'          => $p['badge'] ?? '',
                        'badge_type'     => $p['badge_type'] ?? 'accent',
                        'image_path'     => $p['image_path'] ?? '',
                        'preview_url'    => $thumb,
                        'description'    => $p['description'] ?? '',
                        'options'        => !empty($p['options_json']) ? (json_decode($p['options_json'], true) ?: []) : [],
                        'media'          => $mediaByProduct[(int)$p['id']] ?? [],
                        'is_featured'    => !empty($p['is_featured']) ? 1 : 0,
                        'is_new_arrival' => !empty($p['is_new_arrival']) ? 1 : 0,
                    ];
                    ?>
                    <div class="col admin-prod-col"
                         data-cat="<?= h($p['category']) ?>"
                         data-name="<?= h(strtolower($p['name'])) ?>">
                        <article class="studio-product-card">
                            <div class="studio-product-img">
                                <img src="<?= h($thumb) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
                                <div class="position-absolute top-0 start-0 m-2 d-flex flex-wrap gap-1">
                                    <?php if (!empty($p['badge'])): ?>
                                        <span class="badge rounded-pill" style="background:var(--gv-indigo);"><?= h($p['badge']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['is_featured'])): ?>
                                        <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;">Featured</span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['is_new_arrival'])): ?>
                                        <span class="badge rounded-pill" style="background:#047857;color:#fff;">New Arrival</span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge rounded-pill position-absolute bottom-0 end-0 m-2 <?= (int)$p['stock'] <= 5 ? 'text-bg-warning' : 'bg-white text-dark shadow-sm' ?>">
                                    <?= (int)$p['stock'] ?> in stock
                                </span>
                            </div>

                            <div class="px-1 d-flex flex-column flex-grow-1">
                                <div class="small text-muted mb-1"><?= h($p['category']) ?></div>
                                <div class="fw-semibold mb-1"><?= h($p['name']) ?></div>
                                <div class="d-flex flex-wrap align-items-baseline gap-2 mb-3">
                                    <span class="studio-price"><?= formatINR((float)$p['price']) ?></span>
                                    <?php if ($p['original_price'] !== null && (float)$p['original_price'] > (float)$p['price']): ?>
                                        <?php $discPct = (int)round((((float)$p['original_price'] - (float)$p['price']) / (float)$p['original_price']) * 100); ?>
                                        <small class="text-muted text-decoration-line-through"><?= formatINR((float)$p['original_price']) ?></small>
                                        <span class="badge rounded-pill" style="background:#FFF0E0;color:#D95800;font-size:0.68rem;"><?= $discPct ?>% OFF</span>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-auto d-flex gap-2">
                                    <button type="button"
                                            class="btn btn-gv-soft btn-sm flex-grow-1 edit-product-trigger"
                                            data-product='<?= h(json_encode($payload)) ?>'>
                                        <i class="bi bi-pencil-square me-1 text-primary"></i>Edit
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Remove this product from your store?');">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="vendor_id" value="<?= $activeVendorId ?>">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" style="width:34px;height:34px;" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($tab === 'inventory'): ?>
            <?php
                $invTotalUnits = 0;
                $invLowCount   = 0;
                $invOutCount   = 0;
                $invTotalVal   = 0.0;
                foreach ($products as $ip) {
                    $st = (int) ($ip['stock'] ?? 0);
                    $th = (int) ($ip['low_stock_threshold'] ?? 5);
                    $invTotalUnits += $st;
                    $invTotalVal   += ($st * (float) ($ip['price'] ?? 0));
                    if ($st <= 0) $invOutCount++;
                    elseif ($st <= $th) $invLowCount++;
                }
                $invLogs = \Illuminate\Support\Facades\DB::table('inventory_logs as l')
                    ->leftJoin('products as p', 'p.id', '=', 'l.product_id')
                    ->where('l.vendor_id', $activeVendorId)
                    ->select('l.*', 'p.name as product_name')
                    ->orderByDesc('l.id')
                    ->limit(30)
                    ->get();
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Inventory <span class="text-primary">Management</span></h2>
                    <p class="small text-muted mb-0">Track stock levels, SKUs, low-stock alerts, and every stock movement in real time.</p>
                </div>
                <button type="button" class="btn btn-gv-primary rounded-pill px-4" data-bs-toggle="offcanvas" data-bs-target="#productDrawer" onclick="openAddProductDrawer()">
                    <i class="bi bi-plus-lg me-1"></i>Add New Product
                </button>
            </div>

            <!-- Inventory KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="small text-muted fw-semibold">Total SKUs</div>
                        <div class="h4 fw-bold text-primary mb-0"><?= count($products) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;">Value: ₹<?= number_format($invTotalVal, 0) ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="small text-muted fw-semibold">Total Units in Stock</div>
                        <div class="h4 fw-bold text-dark mb-0"><?= number_format($invTotalUnits) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;">Across all active items</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="small text-muted fw-semibold">Low Stock Alerts</div>
                        <div class="h4 fw-bold text-warning mb-0"><?= $invLowCount ?></div>
                        <div class="text-muted" style="font-size:0.74rem;">At or below threshold</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-white border rounded-4 p-3 h-100">
                        <div class="small text-muted fw-semibold">Out of Stock</div>
                        <div class="h4 fw-bold text-danger mb-0"><?= $invOutCount ?></div>
                        <div class="text-muted" style="font-size:0.74rem;">Needs immediate restock</div>
                    </div>
                </div>
            </div>

            <!-- Live Stock Table -->
            <div class="bg-white border rounded-4 p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 inv-filter-btn" data-inv-filt="all">All (<?= count($products) ?>)</button>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 inv-filter-btn" data-inv-filt="in">In Stock</button>
                        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 inv-filter-btn" data-inv-filt="low">Low Stock (<?= $invLowCount ?>)</button>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 inv-filter-btn" data-inv-filt="out">Out of Stock (<?= $invOutCount ?>)</button>
                    </div>
                    <input type="search" id="invSearchInput" class="form-control form-control-sm rounded-pill px-3" style="max-width:240px;" placeholder="Search product or SKU…">
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Status</th>
                                <th class="text-center">In Stock</th>
                                <th>Quick Stock Adjustment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $ip):
                                $st = (int) ($ip['stock'] ?? 0);
                                $th = (int) ($ip['low_stock_threshold'] ?? 5);
                                $stKey = $st <= 0 ? 'out' : ($st <= $th ? 'low' : 'in');
                                $stBadge = $stKey === 'out' ? 'bg-danger' : ($stKey === 'low' ? 'bg-warning text-dark' : 'bg-success');
                                $stLabel = $stKey === 'out' ? 'Out of Stock' : ($stKey === 'low' ? 'Low Stock' : 'In Stock');
                                $skuVal  = $ip['sku'] ?: ('SKU-' . str_pad((string) $ip['id'], 4, '0', STR_PAD_LEFT));
                            ?>
                            <tr class="inv-row" data-status="<?= $stKey ?>" data-search="<?= h(strtolower($ip['name'] . ' ' . $skuVal . ' ' . ($ip['category'] ?? ''))) ?>">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= h(assetUrl($ip['image_path'] ?? '')) ?>" alt="" style="width:38px;height:38px;object-fit:cover;border-radius:8px;background:#f1f5f9;">
                                        <div>
                                            <div class="fw-bold"><?= h($ip['name']) ?></div>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= h($ip['category'] ?? 'General') ?> · ₹<?= number_format((float)$ip['price'], 0) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="font-monospace text-muted"><?= h($skuVal) ?></td>
                                <td><span class="badge rounded-pill <?= $stBadge ?>"><?= $stLabel ?></span></td>
                                <td class="text-center fw-bold fs-6"><?= $st ?></td>
                                <td>
                                    <form method="POST" action="/admin/inventory" class="d-flex flex-wrap gap-1 align-items-center">
                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="adjust_inventory">
                                        <input type="hidden" name="product_id" value="<?= (int) $ip['id'] ?>">
                                        <input type="hidden" name="sku" value="<?= h($skuVal) ?>">
                                        <input type="hidden" name="low_stock_threshold" value="<?= $th ?>">
                                        <select name="adjust_mode" class="form-select form-select-sm" style="width:88px;">
                                            <option value="add">+ Add</option>
                                            <option value="deduct">- Deduct</option>
                                            <option value="set">= Set</option>
                                        </select>
                                        <input type="number" name="adjust_qty" min="0" value="10" class="form-control form-control-sm" style="width:72px;" required>
                                        <select name="reason" class="form-select form-select-sm" style="width:125px;">
                                            <option value="restock">Restock</option>
                                            <option value="manual_adjustment">Adjustment</option>
                                            <option value="damage">Damaged</option>
                                            <option value="return">Customer Return</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">Update</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Stock Movement History Ledger -->
            <div class="bg-white border rounded-4 p-4">
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Recent Stock Movements</h3>
                <div class="table-responsive">
                    <table class="table table-sm small align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Product</th><th>Reason</th><th class="text-end">Change</th><th class="text-end">Before → After</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($invLogs->isEmpty()): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No stock adjustments recorded yet. Use the table above to restock or adjust inventory.</td></tr>
                            <?php else: ?>
                                <?php foreach ($invLogs as $il): ?>
                                    <tr>
                                        <td class="text-muted"><?= h($il->created_at) ?></td>
                                        <td class="fw-semibold"><?= h($il->product_name ?: ('Product #' . $il->product_id)) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= h(ucwords(str_replace('_', ' ', (string) $il->reason))) ?></span></td>
                                        <td class="text-end fw-bold <?= $il->change_qty >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= $il->change_qty >= 0 ? '+' : '' ?><?= (int) $il->change_qty ?>
                                        </td>
                                        <td class="text-end font-monospace"><?= (int) $il->previous_stock ?> → <strong><?= (int) $il->new_stock ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
            document.querySelectorAll('.inv-filter-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const f = btn.dataset.invFilt;
                    document.querySelectorAll('.inv-row').forEach(r => {
                        r.style.display = (f === 'all' || r.dataset.status === f) ? '' : 'none';
                    });
                });
            });
            document.getElementById('invSearchInput')?.addEventListener('input', (e) => {
                const q = e.target.value.trim().toLowerCase();
                document.querySelectorAll('.inv-row').forEach(r => {
                    r.style.display = (!q || r.dataset.search.includes(q)) ? '' : 'none';
                });
            });
            </script>

        <?php elseif ($tab === 'categories'): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">Store <span style="color:var(--gv-blue);">Categories</span></h1>
                    <p class="text-muted small mb-0">Edit category titles, upload custom category cover photos, and add short descriptions shown on your storefront.</p>
                </div>
                <button type="button" class="btn btn-gv-primary btn-sm px-3" id="openAddCategoryBtn">
                    <i class="bi bi-plus-lg me-1"></i>New Category
                </button>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                <?php foreach ($managedCategories as $mc):
                    $catThumb = $mc['preview_url'] ?: ($mc['fallback_img'] ?: 'https://placehold.co/600x380/EBF2FF/003B95?text=' . urlencode($mc['name']));
                    $mcPayload = [
                        'id'          => $mc['id'],
                        'name'        => $mc['name'],
                        'image_path'  => $mc['image_path'],
                        'preview_url' => $catThumb,
                        'has_custom'  => $mc['preview_url'] !== '',
                        'description' => $mc['description'],
                    ];
                ?>
                    <div class="col">
                        <div class="studio-product-card h-100">
                            <div class="studio-product-img" style="aspect-ratio: 16/10;">
                                <img src="<?= h($catThumb) ?>" alt="<?= h($mc['name']) ?>" loading="lazy">
                                <span class="badge rounded-pill position-absolute top-0 start-0 m-2" style="background:rgba(7,25,58,0.78);color:#fff;">
                                    <?= (int)$mc['product_count'] ?> <?= (int)$mc['product_count'] === 1 ? 'product' : 'products' ?>
                                </span>
                                <?php if ($mc['preview_url'] !== ''): ?>
                                    <span class="badge rounded-pill position-absolute top-0 end-0 m-2" style="background:#047857;color:#fff;">Custom Photo</span>
                                <?php endif; ?>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h2 class="h6 fw-bold mb-1"><?= h($mc['name']) ?></h2>
                                <p class="small text-muted mb-3">
                                    <?= $mc['description'] !== '' ? h($mc['description']) : 'No custom description yet — click Edit to add a title photo or description.' ?>
                                </p>
                                <div class="mt-auto d-flex flex-wrap gap-2">
                                    <button type="button"
                                            class="btn btn-gv-primary btn-sm flex-grow-1 assign-cat-products-btn"
                                            data-cat-name="<?= h($mc['name']) ?>">
                                        <i class="bi bi-plus-circle me-1"></i>Add Products
                                    </button>
                                    <button type="button"
                                            class="btn btn-gv-soft btn-sm edit-category-btn"
                                            data-cat='<?= h(json_encode($mcPayload, JSON_UNESCAPED_SLASHES)) ?>'
                                            title="Edit Title & Photo">
                                        <i class="bi bi-pencil-square text-primary"></i> Edit
                                    </button>
                                    <?php if (strtolower($mc['name']) !== 'general'): ?>
                                        <form method="POST" action="categories<?= $adminDemoParam ?>" onsubmit="return confirm('Delete this category? Products in it will move to General.');">
                                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                            <input type="hidden" name="action" value="delete_category">
                                            <input type="hidden" name="category_id" value="<?= (int)$mc['id'] ?>">
                                            <input type="hidden" name="category_name" value="<?= h($mc['name']) ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" style="width:34px;height:34px;" title="Delete Category">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Modal: Add / Edit Category Title, Photo & Description -->
            <div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 22px;">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" id="catModalTitle">Edit Category</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form method="POST" action="categories<?= $adminDemoParam ?>" enctype="multipart/form-data" id="categoryModalForm">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="save_category">
                                <input type="hidden" name="category_id" id="catModalId" value="0">
                                <input type="hidden" name="original_name" id="catModalOrigName" value="">

                                <div class="mb-3 text-center">
                                    <img id="catModalPreview" src="" alt="Category Preview" class="rounded-4 border w-100 object-fit-cover mb-2 d-none" style="max-height: 170px;">
                                    <label class="studio-label text-start"><i class="bi bi-image-fill"></i>Category Cover Photo</label>
                                    <input type="file" name="category_image_file" id="catModalFile" class="form-control form-control-sm mb-2" accept="image/*">
                                    <input type="url" name="category_image_url" id="catModalImgUrl" class="form-control form-control-sm" placeholder="Or paste a cover photo URL">
                                    <div class="form-check text-start mt-2 d-none" id="catRemoveImgWrap">
                                        <input class="form-check-input" type="checkbox" name="remove_category_image" id="catRemoveImgCheck" value="1">
                                        <label class="form-check-label small text-danger" for="catRemoveImgCheck">Remove custom cover photo</label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="studio-label"><i class="bi bi-tag-fill"></i>Category Title *</label>
                                    <input type="text" name="category_name" id="catModalName" class="form-control rounded-3" required placeholder="e.g. Oversized Hoodies">
                                    <div class="form-text" style="font-size:0.72rem;">Renaming updates all products in this category automatically.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="studio-label"><i class="bi bi-card-text"></i>Short Description (Optional)</label>
                                    <textarea name="category_description" id="catModalDesc" rows="2" class="form-control rounded-3" placeholder="Shown on your store's Categories page..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-gv-primary w-100 py-2">
                                    <i class="bi bi-check2-circle me-1"></i>Save Category
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal: Add / Assign Products to Category -->
            <div class="modal fade" id="assignCategoryProductsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 22px;">
                        <div class="modal-header border-0 pb-0">
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="assignCatModalTitle">Add Products to Category</h5>
                                <div class="small text-muted">Select existing products or create a new one in this category</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex gap-2 mb-3">
                                <input type="search" id="assignProdSearch" class="form-control form-control-sm rounded-pill px-3" placeholder="Filter products...">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 text-nowrap fw-semibold" id="createNewProdInCatBtn">
                                    <i class="bi bi-plus-lg me-1"></i>New Product
                                </button>
                            </div>

                            <form method="POST" action="categories<?= $adminDemoParam ?>" id="assignCatProductsForm">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="assign_category_products">
                                <input type="hidden" name="category_name" id="assignCatNameInput" value="">

                                <?php if (empty($products)): ?>
                                    <div class="text-center py-4 small text-muted">
                                        No products in your store yet. Click <strong>+ New Product</strong> above to create your first product in this category!
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-2 mb-3" id="assignProdList" style="max-height: 330px; overflow-y: auto;">
                                        <?php foreach ($products as $ap):
                                            $apThumb = assetUrl($ap['image_path'], '../') ?: 'https://placehold.co/100x100/EBF2FF/003B95?text=IMG';
                                        ?>
                                            <label class="assign-prod-row d-flex align-items-center gap-2 p-2 rounded-3 border bg-white"
                                                   data-name="<?= h(strtolower($ap['name'])) ?>"
                                                   data-current-cat="<?= h(strtolower(trim((string)$ap['category']))) ?>"
                                                   style="cursor:pointer;">
                                                <input class="form-check-input m-0 flex-shrink-0 assign-prod-cb" type="checkbox"
                                                       name="product_ids[]" value="<?= (int)$ap['id'] ?>">
                                                <img src="<?= h($apThumb) ?>" alt="" class="rounded-2 object-fit-cover flex-shrink-0" style="width:40px;height:40px;">
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="fw-semibold small text-truncate"><?= h($ap['name']) ?></div>
                                                    <div class="text-muted" style="font-size:0.72rem;">
                                                        <?= formatINR((float)$ap['price']) ?> · Currently: <strong><?= h($ap['category']) ?></strong>
                                                    </div>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-gv-primary w-100 py-2">
                                    <i class="bi bi-check2-circle me-1"></i>Save Products to Category
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                window.addEventListener('DOMContentLoaded', function () {
                    const modalEl = document.getElementById('categoryModal');
                    const catModal = modalEl ? new bootstrap.Modal(modalEl) : null;
                    const assignEl = document.getElementById('assignCategoryProductsModal');
                    const assignModal = assignEl ? new bootstrap.Modal(assignEl) : null;
                    const preview  = document.getElementById('catModalPreview');
                    const fileIn   = document.getElementById('catModalFile');
                    const rmWrap   = document.getElementById('catRemoveImgWrap');
                    const rmCheck  = document.getElementById('catRemoveImgCheck');
                    let currentAssignCat = '';

                    document.querySelectorAll('.assign-cat-products-btn').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            currentAssignCat = btn.dataset.catName || '';
                            document.getElementById('assignCatModalTitle').textContent = 'Products in "' + currentAssignCat + '"';
                            document.getElementById('assignCatNameInput').value = currentAssignCat;
                            const targetLower = currentAssignCat.toLowerCase();
                            document.querySelectorAll('.assign-prod-row').forEach((row) => {
                                row.classList.remove('d-none');
                                const cb = row.querySelector('.assign-prod-cb');
                                if (cb) cb.checked = (row.dataset.currentCat === targetLower);
                            });
                            const sIn = document.getElementById('assignProdSearch');
                            if (sIn) sIn.value = '';
                            assignModal?.show();
                        });
                    });

                    document.getElementById('assignProdSearch')?.addEventListener('input', (e) => {
                        const q = e.target.value.trim().toLowerCase();
                        document.querySelectorAll('.assign-prod-row').forEach((row) => {
                            row.classList.toggle('d-none', q !== '' && !row.dataset.name.includes(q));
                        });
                    });

                    document.getElementById('createNewProdInCatBtn')?.addEventListener('click', () => {
                        assignModal?.hide();
                        document.getElementById('openAddProductBtn')?.click();
                        const catInput = document.getElementById('drawerCategory');
                        if (catInput && currentAssignCat) catInput.value = currentAssignCat;
                    });

                    document.getElementById('openAddCategoryBtn')?.addEventListener('click', () => {
                        document.getElementById('catModalTitle').textContent = 'Add New Category';
                        document.getElementById('categoryModalForm').reset();
                        document.getElementById('catModalId').value = '0';
                        document.getElementById('catModalOrigName').value = '';
                        preview.src = '';
                        preview.classList.add('d-none');
                        rmWrap.classList.add('d-none');
                        catModal?.show();
                    });

                    document.querySelectorAll('.edit-category-btn').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const c = JSON.parse(btn.dataset.cat);
                            document.getElementById('catModalTitle').textContent = 'Edit Category';
                            document.getElementById('categoryModalForm').reset();
                            document.getElementById('catModalId').value = c.id;
                            document.getElementById('catModalOrigName').value = c.name;
                            document.getElementById('catModalName').value = c.name;
                            document.getElementById('catModalDesc').value = c.description || '';
                            document.getElementById('catModalImgUrl').value = /^https?:\/\//i.test(c.image_path || '') ? c.image_path : '';
                            if (c.preview_url) {
                                preview.src = c.preview_url;
                                preview.classList.remove('d-none');
                            } else {
                                preview.classList.add('d-none');
                            }
                            rmWrap.classList.toggle('d-none', !c.has_custom);
                            if (rmCheck) rmCheck.checked = false;
                            catModal?.show();
                        });
                    });

                    fileIn?.addEventListener('change', () => {
                        const f = fileIn.files[0];
                        if (!f) return;
                        const reader = new FileReader();
                        reader.onload = (ev) => {
                            preview.src = ev.target.result;
                            preview.classList.remove('d-none');
                        };
                        reader.readAsDataURL(f);
                    });
                });
            </script>
        <?php elseif ($tab === 'orders'):
            $orderStatuses  = getOrderStatuses();
            $unopenedCount  = 0;
            $unshippedCount = 0;
            $shippedCount   = 0;
            $deliveredCount = 0;
            foreach ($vendorOrders as $vo) {
                if (empty($vo['is_opened']) && $vo['status'] !== 'cancelled') $unopenedCount++;
                if (in_array($vo['status'], ['placed', 'confirmed', 'packed'], true)) $unshippedCount++;
                if (in_array($vo['status'], ['shipped', 'out_for_delivery'], true)) $shippedCount++;
                if ($vo['status'] === 'delivered') $deliveredCount++;
            }
        ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">Buyer Orders &amp; Fulfillment</h1>
                    <p class="text-muted small mb-0">Click any order row to inspect full details, mark as opened, and update shipping or tracking.</p>
                </div>
                <span class="badge rounded-pill px-3 py-2" style="background:#FFF2E6;color:#C2410C;">
                    <i class="bi bi-broadcast me-1"></i>Courier Tracking API (Demo Mode)
                </span>
            </div>

            <!-- Orders KPI Strip -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold mb-1">New / Unopened</div>
                        <div class="h4 fw-bold mb-0" style="color:#DC2626;" id="kpiUnopenedCount"><?= $unopenedCount ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold mb-1">Unshipped (To Ship)</div>
                        <div class="h4 fw-bold mb-0" style="color:#FF7A00;"><?= $unshippedCount ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold mb-1">Shipped / In Transit</div>
                        <div class="h4 fw-bold mb-0" style="color:#003B95;"><?= $shippedCount ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold mb-1">Order Revenue</div>
                        <div class="h4 fw-bold mb-0 text-success"><?= formatINR($totalOrderRevenue) ?></div>
                    </div>
                </div>
            </div>

            <?php if (empty($vendorOrders)): ?>
                <div class="studio-card p-5 text-center">
                    <i class="bi bi-bag-check fs-1 text-muted opacity-50 d-block mb-2"></i>
                    <h2 class="h5 fw-bold mb-1">No Orders Yet</h2>
                    <p class="text-muted small mb-0">When buyers place orders on your storefront, they will appear here as Unopened orders ready for fulfillment.</p>
                </div>
            <?php else: ?>
                <div class="studio-card overflow-hidden">
                    <!-- Filter Chips + Search Bar -->
                    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background:#FAFBFD;">
                        <div class="d-flex flex-wrap gap-1" id="orderFilterChips">
                            <button type="button" class="filter-chip active" data-ofilter="all">All (<?= count($vendorOrders) ?>)</button>
                            <button type="button" class="filter-chip" data-ofilter="unopened">
                                <span class="d-inline-block rounded-circle me-1" style="width:7px;height:7px;background:#FF7A00;"></span>Unopened (<span id="chipUnopenedCount"><?= $unopenedCount ?></span>)
                            </button>
                            <button type="button" class="filter-chip" data-ofilter="unshipped">Unshipped (<?= $unshippedCount ?>)</button>
                            <button type="button" class="filter-chip" data-ofilter="shipped">Shipped (<?= $shippedCount ?>)</button>
                            <button type="button" class="filter-chip" data-ofilter="delivered">Delivered (<?= $deliveredCount ?>)</button>
                        </div>
                        <div class="position-relative" style="min-width: 220px; flex: 1 1 220px; max-width: 300px;">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted small"></i>
                            <input type="search" id="orderListSearch" class="form-control form-control-sm rounded-pill ps-5 bg-white" placeholder="Search Order ID, buyer, item...">
                        </div>
                    </div>

                    <!-- Compact Scalable List View -->
                    <div class="list-group list-group-flush" id="ordersListContainer">
                        <?php foreach ($vendorOrders as $ord):
                            $stMeta      = getOrderStatusMeta($ord['status']);
                            $isUnopened  = empty($ord['is_opened']) && $ord['status'] !== 'cancelled';
                            $isUnshipped = in_array($ord['status'], ['placed', 'confirmed', 'packed'], true);
                            $isShipped   = in_array($ord['status'], ['shipped', 'out_for_delivery'], true);
                            $itemNames   = array_map(fn($it) => (int)$it['quantity'] . '× ' . $it['product_name'], $ord['items']);
                            $itemSummary = implode(', ', $itemNames);
                            $ordPayload  = [
                                'id'               => (int)$ord['id'],
                                'order_code'       => $ord['order_code'],
                                'status'           => $ord['status'],
                                'status_label'     => $stMeta['label'],
                                'status_bg'        => $stMeta['bg'],
                                'status_color'     => $stMeta['color'],
                                'is_opened'        => !empty($ord['is_opened']) ? 1 : 0,
                                'buyer_name'       => $ord['buyer_name'],
                                'buyer_phone'      => $ord['buyer_phone'],
                                'buyer_email'      => $ord['buyer_email'] ?? '',
                                'full_address'     => trim($ord['shipping_address'] . (!empty($ord['city']) ? ', ' . $ord['city'] : '') . (!empty($ord['state']) ? ', ' . $ord['state'] : '') . (!empty($ord['pincode']) ? ' - ' . $ord['pincode'] : '')),
                                'payment_method'   => strtoupper($ord['payment_method'] ?: 'COD'),
                                'total_formatted'  => formatINR((float)$ord['total_amount']),
                                'courier_name'     => $ord['courier_name'] ?? '',
                                'tracking_number'  => $ord['tracking_number'] ?? '',
                                'tracking_note'    => $ord['tracking_note'] ?? '',
                                'created_at'       => !empty($ord['created_at']) ? date('d M Y, h:i A', strtotime($ord['created_at'])) : '',
                                'track_url'        => '../track.php?order=' . urlencode($ord['order_code']) . '&store=' . urlencode($vendor['subdomain']),
                                'items'            => array_map(fn($it) => [
                                    'name'    => $it['product_name'],
                                    'qty'     => (int)$it['quantity'],
                                    'options' => $it['selected_options'] ?? '',
                                    'total'   => formatINR((float)$it['unit_price'] * (int)$it['quantity']),
                                ], $ord['items']),
                            ];
                        ?>
                            <div class="list-group-item list-group-item-action px-3 py-3 order-list-row"
                                 style="cursor:pointer;<?= $isUnopened ? 'background:#FFFBF5;border-left:4px solid #FF7A00;' : '' ?>"
                                 data-order-id="<?= (int)$ord['id'] ?>"
                                 data-unopened="<?= $isUnopened ? '1' : '0' ?>"
                                 data-unshipped="<?= $isUnshipped ? '1' : '0' ?>"
                                 data-shipped="<?= $isShipped ? '1' : '0' ?>"
                                 data-delivered="<?= $ord['status'] === 'delivered' ? '1' : '0' ?>"
                                 data-search="<?= h(strtolower($ord['order_code'] . ' ' . $ord['buyer_name'] . ' ' . $ord['buyer_phone'] . ' ' . $itemSummary)) ?>"
                                 data-order='<?= h(json_encode($ordPayload, JSON_UNESCAPED_SLASHES)) ?>'>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <span class="fw-bold font-monospace small text-primary"><?= h($ord['order_code']) ?></span>
                                                <?php if ($isUnopened): ?>
                                                    <span class="badge rounded-pill unopened-pill" style="background:#FF7A00;color:#fff;font-size:0.65rem;">UNOPENED</span>
                                                <?php endif; ?>
                                                <span class="badge rounded-pill" style="background:<?= $stMeta['bg'] ?>;color:<?= $stMeta['color'] ?>;font-size:0.7rem;">
                                                    <i class="bi <?= $stMeta['icon'] ?> me-1"></i><?= h($stMeta['label']) ?>
                                                </span>
                                                <span class="text-muted" style="font-size:0.72rem;"><?= !empty($ord['created_at']) ? date('d M, h:i A', strtotime($ord['created_at'])) : '' ?></span>
                                            </div>
                                            <div class="small text-dark fw-semibold text-truncate">
                                                <?= h($ord['buyer_name']) ?>
                                                <?php if (!empty($ord['city'])): ?>
                                                    <span class="text-muted fw-normal">· <?= h($ord['city']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size:0.76rem;max-width:520px;">
                                                <?= h($itemSummary) ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto flex-wrap justify-content-end">
                                        <div class="text-end me-1">
                                            <div class="fw-bold small text-dark"><?= formatINR((float)$ord['total_amount']) ?></div>
                                            <div class="text-muted text-uppercase" style="font-size:0.68rem;"><?= h($ord['payment_method']) ?></div>
                                        </div>
                                        <a href="/admin/orders/<?= (int)$ord['id'] ?>/invoice"
                                           target="_blank"
                                           onclick="event.stopPropagation();"
                                           class="btn btn-sm btn-outline-primary rounded-pill px-2.5 fw-semibold"
                                           title="Download 18% GST Tax Invoice PDF"
                                           style="font-size:0.74rem;">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>Invoice
                                        </a>
                                        <a href="/admin/orders/<?= (int)$ord['id'] ?>/shipping-label"
                                           target="_blank"
                                           onclick="event.stopPropagation();"
                                           class="btn btn-sm btn-outline-dark rounded-pill px-2.5 fw-semibold"
                                           title="Download 4x6 Shipping Label Sticker PDF"
                                           style="font-size:0.74rem;">
                                            <i class="bi bi-upc-scan me-1"></i>Shipping Label
                                        </a>
                                        <button type="button" class="btn btn-gv-soft btn-sm px-3 open-order-btn">
                                            Manage <i class="bi bi-chevron-right ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="ordersEmptyFilter" class="text-center py-5 small text-muted d-none">
                        No orders match this filter.
                    </div>
                </div>

                <!-- Slide-Over Order Details & Shipping Drawer -->
                <div class="offcanvas offcanvas-end studio-drawer" tabindex="-1" id="orderDetailDrawer" aria-labelledby="orderDrawerCode">
                    <div class="offcanvas-header border-bottom" style="background:#FAFBFD;">
                        <div>
                            <h5 class="offcanvas-title fw-bold font-monospace text-primary mb-0" id="orderDrawerCode">SB-2026-0000</h5>
                            <div class="small text-muted" id="orderDrawerDate"></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span id="orderDrawerStatusBadge" class="badge rounded-pill px-3 py-2"></span>
                            <a href="#" target="_blank" id="orderDrawerTrackLink" class="btn btn-gv-soft btn-sm">
                                <i class="bi bi-truck me-1"></i>Buyer Track View
                            </a>
                        </div>

                        <div class="p-3 rounded-4 border mb-3" style="background:#FAFBFD;">
                            <div class="small fw-bold text-uppercase text-muted mb-1">Buyer &amp; Shipping Address</div>
                            <div class="fw-bold small" id="orderDrawerBuyer"></div>
                            <div class="small text-muted" id="orderDrawerContact"></div>
                            <div class="small text-muted mt-1" id="orderDrawerAddr"></div>
                        </div>

                        <div class="mb-3">
                            <div class="small fw-bold text-uppercase text-muted mb-2">Ordered Items</div>
                            <div id="orderDrawerItems" class="d-flex flex-column gap-2 mb-2"></div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                <span class="text-muted">Total (<span id="orderDrawerPay"></span>)</span>
                                <span class="fw-bold fs-6 text-primary" id="orderDrawerTotal"></span>
                            </div>
                        </div>

                        <form method="POST" action="orders<?= $adminDemoParam ?>" class="p-3 rounded-4 border" style="background:#F8FAFF;">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="update_order_status">
                            <input type="hidden" name="order_id" id="odOrderId" value="">

                            <div class="fw-bold small mb-2"><i class="bi bi-truck text-primary me-1"></i>Update Order &amp; Tracking</div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Order Status</label>
                                <select name="status" id="odStatus" class="form-select form-select-sm rounded-3">
                                    <?php foreach ($orderStatuses as $sk => $sm): ?>
                                        <option value="<?= h($sk) ?>"><?= h($sm['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Courier Partner (Demo API)</label>
                                <select name="courier_name" id="odCourier" class="form-select form-select-sm rounded-3">
                                    <option value="">-- Select Courier --</option>
                                    <option value="Delhivery Express (Demo API)">Delhivery Express (Demo API)</option>
                                    <option value="BlueDart Air (Demo API)">BlueDart Air (Demo API)</option>
                                    <option value="Shiprocket Surface (Demo API)">Shiprocket Surface (Demo API)</option>
                                    <option value="Xpressbees Priority (Demo API)">Xpressbees Priority (Demo API)</option>
                                    <option value="DTDC Standard (Demo API)">DTDC Standard (Demo API)</option>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Tracking / AWB Number</label>
                                <input type="text" name="tracking_number" id="odTracking" class="form-control form-control-sm rounded-3 font-monospace" placeholder="Auto-generated when Shipped">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Shipment Note for Buyer</label>
                                <input type="text" name="tracking_note" id="odNote" class="form-control form-control-sm rounded-3" placeholder="e.g. Dispatched from warehouse">
                            </div>

                            <button type="submit" class="btn btn-gv-primary w-100 py-2">
                                <i class="bi bi-check2-circle me-1"></i>Save Order &amp; Tracking
                            </button>
                        </form>
                    </div>
                </div>

                <script>
                    window.addEventListener('DOMContentLoaded', function () {
                        const drawerEl = document.getElementById('orderDetailDrawer');
                        const odDrawer = drawerEl ? new bootstrap.Offcanvas(drawerEl) : null;
                        const csrfTok  = <?= json_encode($token) ?>;
                        const rows     = document.querySelectorAll('.order-list-row');
                        const emptyEl  = document.getElementById('ordersEmptyFilter');
                        let activeOrderFilter = 'all';

                        function applyOrderFilters() {
                            const q = (document.getElementById('orderListSearch')?.value || '').trim().toLowerCase();
                            let shown = 0;
                            rows.forEach((row) => {
                                const matchText = !q || row.dataset.search.includes(q);
                                let matchChip = true;
                                if (activeOrderFilter === 'unopened')  matchChip = row.dataset.unopened === '1';
                                if (activeOrderFilter === 'unshipped') matchChip = row.dataset.unshipped === '1';
                                if (activeOrderFilter === 'shipped')   matchChip = row.dataset.shipped === '1';
                                if (activeOrderFilter === 'delivered') matchChip = row.dataset.delivered === '1';
                                const vis = matchText && matchChip;
                                row.classList.toggle('d-none', !vis);
                                if (vis) shown++;
                            });
                            emptyEl?.classList.toggle('d-none', shown > 0);
                        }

                        document.querySelectorAll('#orderFilterChips .filter-chip').forEach((chip) => {
                            chip.addEventListener('click', () => {
                                document.querySelectorAll('#orderFilterChips .filter-chip').forEach((c) => c.classList.remove('active'));
                                chip.classList.add('active');
                                activeOrderFilter = chip.dataset.ofilter;
                                applyOrderFilters();
                            });
                        });
                        document.getElementById('orderListSearch')?.addEventListener('input', applyOrderFilters);

                        rows.forEach((row) => {
                            row.addEventListener('click', () => {
                                const ord = JSON.parse(row.dataset.order);
                                document.getElementById('orderDrawerCode').textContent = ord.order_code;
                                document.getElementById('orderDrawerDate').textContent = ord.created_at;
                                const stEl = document.getElementById('orderDrawerStatusBadge');
                                stEl.textContent = ord.status_label;
                                stEl.style.background = ord.status_bg;
                                stEl.style.color = ord.status_color;
                                document.getElementById('orderDrawerTrackLink').href = ord.track_url;
                                document.getElementById('orderDrawerBuyer').textContent = ord.buyer_name;
                                document.getElementById('orderDrawerContact').textContent = ord.buyer_phone + (ord.buyer_email ? ' · ' + ord.buyer_email : '');
                                document.getElementById('orderDrawerAddr').textContent = ord.full_address;
                                document.getElementById('orderDrawerPay').textContent = ord.payment_method;
                                document.getElementById('orderDrawerTotal').textContent = ord.total_formatted;

                                const itemsEl = document.getElementById('orderDrawerItems');
                                itemsEl.innerHTML = '';
                                (ord.items || []).forEach((it) => {
                                    const d = document.createElement('div');
                                    d.className = 'small d-flex justify-content-between bg-light rounded-3 px-2.5 py-2';
                                    d.innerHTML = `<div><strong>${it.qty}&times;</strong> ${it.name}${it.options ? `<div class="text-primary" style="font-size:0.72rem;">${it.options}</div>` : ''}</div><span class="fw-semibold">${it.total}</span>`;
                                    itemsEl.appendChild(d);
                                });

                                document.getElementById('odOrderId').value  = ord.id;
                                document.getElementById('odStatus').value   = ord.status;
                                document.getElementById('odCourier').value  = ord.courier_name || '';
                                document.getElementById('odTracking').value = ord.tracking_number || '';
                                document.getElementById('odNote').value     = ord.tracking_note || '';
                                odDrawer?.show();

                                // Automatically mark unopened order as opened in DB + UI
                                if (row.dataset.unopened === '1') {
                                    row.dataset.unopened = '0';
                                    row.style.background = '';
                                    row.style.borderLeft = '';
                                    row.querySelector('.unopened-pill')?.remove();

                                    ['kpiUnopenedCount', 'chipUnopenedCount'].forEach((elId) => {
                                        const el = document.getElementById(elId);
                                        if (el) el.textContent = String(Math.max(0, Number(el.textContent || 0) - 1));
                                    });

                                    const fd = new FormData();
                                    fd.append('csrf_token', csrfTok);
                                    fd.append('action', 'mark_order_opened');
                                    fd.append('order_id', String(ord.id));
                                    fetch('orders<?= $adminDemoParam ?>', { method: 'POST', body: fd }).catch(() => {});
                                }
                            });
                        });
                    });
                </script>
            <?php endif; ?>
        <?php elseif ($tab === 'returns'): ?>
            <!-- RETURNS & REPLACEMENTS TAB -->
            <div class="studio-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-0"><i class="bi bi-arrow-return-left me-2 text-primary"></i>Return &amp; Replace Settings</h2>
                        <div class="small text-muted">Turn buyer return/replacement requests ON or OFF and set the return window.</div>
                    </div>
                </div>
                <form method="POST" action="/admin/returns" class="row g-3 align-items-end">
                    <input type="hidden" name="_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="save_return_settings">
                    <div class="col-12 col-md-5">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="returnsEnabledSwitch" name="returns_enabled" value="1" <?= !isset($vendor['returns_enabled']) || !empty($vendor['returns_enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold small" for="returnsEnabledSwitch">Enable Return / Replace Item option for buyers</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold mb-1">Return Window (Days)</label>
                        <input type="number" name="return_window_days" class="form-control form-control-sm" min="1" max="60" value="<?= (int) ($vendor['return_window_days'] ?? 7) ?>">
                    </div>
                    <div class="col-6 col-md-4">
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">Save Return Settings</button>
                    </div>
                </form>
            </div>

            <div class="studio-card p-4">
                <h2 class="h5 fw-bold mb-3">Return &amp; Replacement Requests (<?= count($returnRequests ?? []) ?>)</h2>
                <?php if (empty($returnRequests)): ?>
                    <div class="text-center py-5 text-muted small">
                        <i class="bi bi-box-seam fs-2 d-block mb-2"></i>
                        No return or replacement requests yet.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($returnRequests as $rr): ?>
                            <div class="border rounded-4 p-3 bg-white">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div>
                                        <span class="badge rounded-pill <?= $rr['request_type'] === 'replace' ? 'bg-info text-dark' : 'bg-warning text-dark' ?> me-1">
                                            <?= strtoupper(h($rr['request_type'])) ?>
                                        </span>
                                        <span class="font-monospace fw-bold"><?= h($rr['order_code']) ?></span>
                                        <span class="small text-muted ms-2"><?= h($rr['buyer_name']) ?> · <?= h($rr['buyer_phone']) ?></span>
                                    </div>
                                    <span class="badge rounded-pill bg-primary">
                                        <?= h($returnStatusLabels[$rr['status']] ?? $rr['status']) ?>
                                    </span>
                                </div>
                                <div class="small mb-1"><strong>Reason:</strong> <?= h($rr['reason']) ?></div>
                                <?php if (!empty($rr['details'])): ?>
                                    <div class="small text-muted mb-2"><?= h($rr['details']) ?></div>
                                <?php endif; ?>

                                <div class="row g-2 mb-3">
                                    <?php if (!empty($rr['photo_path'])): ?>
                                        <div class="col-12 col-sm-4">
                                            <div class="small fw-semibold mb-1">Buyer Photo</div>
                                            <a href="<?= h(assetUrl($rr['photo_path'])) ?>" target="_blank">
                                                <img src="<?= h(assetUrl($rr['photo_path'])) ?>" alt="Return photo" class="img-fluid rounded-3 border" style="max-height:170px;object-fit:cover;">
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($rr['video_path'])): ?>
                                        <div class="col-12 col-sm-8">
                                            <div class="small fw-semibold mb-1">Buyer Product Video</div>
                                            <video src="<?= h(assetUrl($rr['video_path'])) ?>" controls class="w-100 rounded-3 border" style="max-height:200px;"></video>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form method="POST" action="/admin/returns" class="row g-2 align-items-end pt-2 border-top">
                                    <input type="hidden" name="_token" value="<?= h($token) ?>">
                                    <input type="hidden" name="action" value="update_return_status">
                                    <input type="hidden" name="return_id" value="<?= (int) $rr['id'] ?>">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Update Status (Notifies Buyer)</label>
                                        <select name="status" class="form-select form-select-sm">
                                            <?php foreach ($returnStatusLabels as $sk => $sl): ?>
                                                <option value="<?= h($sk) ?>" <?= $rr['status'] === $sk ? 'selected' : '' ?>><?= h($sl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label class="form-label small fw-semibold mb-1">Note to Buyer (SMS / Email / In-App)</label>
                                        <input type="text" name="seller_note" class="form-control form-control-sm" value="<?= h($rr['seller_note'] ?? '') ?>" placeholder="e.g. Delivery partner picked up; replacement shipped!">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <button type="submit" class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold">Update &amp; Notify</button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif ($tab === 'payments'):
            $payCollectedTotal  = 0.0;
            $payCollectedCount  = 0;
            $payOnlineTotal     = 0.0;
            $payOnlineCount     = 0;
            $payPendingCodTotal = 0.0;
            $payPendingCodCount = 0;
            $payRefundedTotal   = 0.0;
            $payRefundedCount   = 0;
            $paymentRows        = [];

            foreach ($vendorOrders as $ord) {
                $amt         = (float)$ord['total_amount'];
                $rawMethod   = strtolower(trim((string)($ord['payment_method'] ?: 'cod')));
                $isCod       = ($rawMethod === 'cod' || str_contains($rawMethod, 'cash'));
                $isCancelled = ($ord['status'] === 'cancelled');
                $isDelivered = ($ord['status'] === 'delivered');

                if ($isCancelled) {
                    $payState = 'refunded';
                    $payLabel = 'Refunded / Cancelled';
                    $payBg    = '#FEF2F2';
                    $payColor = '#DC2626';
                    $payIcon  = 'bi-arrow-counterclockwise';
                    $payRefundedTotal += $amt;
                    $payRefundedCount++;
                } elseif ($isCod && !$isDelivered) {
                    $payState = 'pending_cod';
                    $payLabel = 'Pending COD';
                    $payBg    = '#FFF2E6';
                    $payColor = '#D95800';
                    $payIcon  = 'bi-hourglass-split';
                    $payPendingCodTotal += $amt;
                    $payPendingCodCount++;
                } else {
                    $payState = 'paid';
                    $payLabel = $isCod ? 'Paid (COD)' : 'Paid';
                    $payBg    = '#ECFDF5';
                    $payColor = '#047857';
                    $payIcon  = 'bi-check-circle-fill';
                    $payCollectedTotal += $amt;
                    $payCollectedCount++;
                    if (!$isCod) {
                        $payOnlineTotal += $amt;
                        $payOnlineCount++;
                    }
                }

                $methodLabel = strtoupper($rawMethod ?: 'COD');
                $methodIcon  = 'bi-cash-coin';
                if (str_contains($rawMethod, 'upi')) {
                    $methodLabel = 'UPI';
                    $methodIcon  = 'bi-phone-fill';
                } elseif (str_contains($rawMethod, 'card')) {
                    $methodLabel = 'Card';
                    $methodIcon  = 'bi-credit-card-2-front-fill';
                } elseif (str_contains($rawMethod, 'net')) {
                    $methodLabel = 'NetBanking';
                    $methodIcon  = 'bi-bank2';
                } elseif ($isCod) {
                    $methodLabel = 'COD';
                    $methodIcon  = 'bi-cash-stack';
                }

                $payRef = 'PAY-' . preg_replace('/^SB-/i', '', (string)$ord['order_code']);
                $stMeta = getOrderStatusMeta($ord['status']);

                $paymentRows[] = [
                    'id'              => (int)$ord['id'],
                    'pay_ref'         => $payRef,
                    'order_code'      => $ord['order_code'],
                    'buyer_name'      => $ord['buyer_name'],
                    'buyer_phone'     => $ord['buyer_phone'],
                    'buyer_email'     => $ord['buyer_email'] ?? '',
                    'method_label'    => $methodLabel,
                    'method_icon'     => $methodIcon,
                    'is_cod'          => $isCod,
                    'pay_state'       => $payState,
                    'pay_label'       => $payLabel,
                    'pay_bg'          => $payBg,
                    'pay_color'       => $payColor,
                    'pay_icon'        => $payIcon,
                    'order_status'    => $stMeta['label'],
                    'order_bg'        => $stMeta['bg'],
                    'order_color'     => $stMeta['color'],
                    'amount'          => $amt,
                    'amount_fmt'      => formatINR($amt),
                    'created_at_fmt'  => !empty($ord['created_at']) ? date('d M Y, h:i A', strtotime($ord['created_at'])) : '',
                    'items'           => array_map(fn($it) => [
                        'name'    => $it['product_name'],
                        'qty'     => (int)$it['quantity'],
                        'options' => $it['selected_options'] ?? '',
                        'total'   => formatINR((float)$it['unit_price'] * (int)$it['quantity']),
                    ], $ord['items']),
                ];
            }
        ?>
            <!-- CUSTOMER PAYMENTS & TRANSACTIONS SECTION -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">Customer Payments</h1>
                    <p class="text-muted small mb-0">Connect your own UPI account to receive payments directly, and track all UPI, Card &amp; COD transactions.</p>
                </div>
                <?php if (!empty($paymentRows)): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="exportPaymentsCsvBtn">
                        <i class="bi bi-download me-1"></i>Export CSV
                    </button>
                <?php endif; ?>
            </div>

            <!-- Direct Seller UPI Account Setup Card -->
            <?php
                $sellerUpiId    = trim((string) ($vendor['upi_id'] ?? ''));
                $sellerUpiName  = trim((string) ($vendor['upi_payee_name'] ?? '')) ?: (string) ($vendor['name'] ?? '');
                $sellerUpiOn    = !array_key_exists('upi_enabled', $vendor) || (bool) $vendor['upi_enabled'];
                $upiDeepLink    = $sellerUpiId !== '' ? ('upi://pay?pa=' . rawurlencode($sellerUpiId) . '&pn=' . rawurlencode($sellerUpiName) . '&cu=INR') : '';
            ?>
            <!-- Seller Razorpay Payment Gateway Settings -->
            <?php $sellerRzp = \App\Services\RazorpayService::getVendorPublicConfig($vendor); ?>
            <div class="studio-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1 d-flex align-items-center gap-2">
                            <i class="bi bi-credit-card-2-front-fill" style="color:#003B95;"></i>
                            Razorpay Payment Gateway (Cards, UPI, NetBanking &amp; Wallets)
                        </h2>
                        <p class="text-muted small mb-0">Connect your own Razorpay account so customer online payments go directly to you. Both Razorpay and Direct UPI stay available at checkout.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?php if (!empty($sellerRzp['is_configured'])): ?>
                            <span class="badge rounded-pill px-3 py-2" style="background:#ECFDF5;color:#047857;">
                                <i class="bi bi-check-circle-fill me-1"></i>Connected · <?= strtoupper(h($sellerRzp['mode'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill px-3 py-2" style="background:#FEF3C7;color:#92400E;">Not Configured</span>
                        <?php endif; ?>
                        <?php if (!empty($sellerRzp['key_id']) && !empty($sellerRzp['has_secret'])): ?>
                            <form method="POST" action="/admin/payments" class="m-0">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="test_razorpay_settings">
                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-plug-fill me-1"></i>Test Connection
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <form method="POST" action="/admin/payments" class="row g-3 align-items-end">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="save_razorpay_settings">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Razorpay Key ID</label>
                        <input type="text" name="razorpay_key_id" class="form-control form-control-sm"
                               placeholder="rzp_test_xxxxxxxxxxxxx"
                               value="<?= h($sellerRzp['key_id']) ?>" autocomplete="off">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">
                            Razorpay Key Secret
                            <?php if (!empty($sellerRzp['has_secret'])): ?>
                                <span class="text-success fw-normal">(Saved: <?= h($sellerRzp['secret_mask']) ?>)</span>
                            <?php endif; ?>
                        </label>
                        <input type="password" name="razorpay_key_secret" class="form-control form-control-sm"
                               placeholder="<?= !empty($sellerRzp['has_secret']) ? 'Leave blank to keep existing secret' : 'Enter Razorpay Key Secret' ?>"
                               autocomplete="new-password">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Mode</label>
                        <select name="razorpay_mode" class="form-select form-select-sm">
                            <option value="test" <?= ($sellerRzp['mode'] ?? 'test') === 'test' ? 'selected' : '' ?>>Test Mode</option>
                            <option value="live" <?= ($sellerRzp['mode'] ?? 'test') === 'live' ? 'selected' : '' ?>>Live Mode</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 d-flex flex-column gap-2">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="sellerRzpEnabled" name="razorpay_enabled" value="1" <?= !empty($sellerRzp['enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="sellerRzpEnabled">Enable</label>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill fw-semibold w-100">
                            <i class="bi bi-save me-1"></i>Save Keys
                        </button>
                    </div>
                </form>
            </div>

            <div class="studio-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-1 d-flex align-items-center gap-2">
                            <i class="bi bi-qr-code-scan text-primary"></i>
                            Direct UPI Account (Google Pay / PhonePe / Paytm / BHIM)
                        </h2>
                        <p class="text-muted small mb-0">Add your own UPI ID (VPA) so customer UPI payments on checkout go directly into your bank account with 0% gateway hold.</p>
                    </div>
                    <?php if ($sellerUpiId !== '' && $sellerUpiOn): ?>
                        <span class="badge rounded-pill px-3 py-2" style="background:#ECFDF5;color:#047857;"><i class="bi bi-check-circle-fill me-1"></i>Direct UPI Active</span>
                    <?php else: ?>
                        <span class="badge rounded-pill px-3 py-2" style="background:#FEF3C7;color:#92400E;">Not Connected</span>
                    <?php endif; ?>
                </div>
                <form method="POST" action="/admin/payments" class="row g-3 align-items-end">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="save_upi_settings">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Your UPI ID (VPA) *</label>
                        <input type="text" name="upi_id" class="form-control form-control-sm" required
                               placeholder="e.g. yourstore@okicici or 9876543210@ybl"
                               value="<?= h($sellerUpiId) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Payee / Account Name</label>
                        <input type="text" name="upi_payee_name" class="form-control form-control-sm"
                               placeholder="e.g. <?= h($vendor['name'] ?? 'Your Store') ?>"
                               value="<?= h($sellerUpiName) ?>">
                    </div>
                    <div class="col-md-2">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="upi_enabled" id="upiEnabledToggle" value="1" <?= $sellerUpiOn ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="upiEnabledToggle">Active</label>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-gv-primary btn-sm w-100 rounded-pill fw-bold">
                            <i class="bi bi-check2-circle me-1"></i>Save UPI
                        </button>
                    </div>
                </form>
                <?php if ($sellerUpiId !== ''): ?>
                    <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center gap-3 small">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=96x96&data=<?= urlencode($upiDeepLink) ?>" alt="Store UPI QR" class="rounded-3 border p-1 bg-white" width="76" height="76">
                        <div>
                            <div class="fw-bold text-dark">Connected UPI: <span class="text-primary"><?= h($sellerUpiId) ?></span></div>
                            <div class="text-muted">Payee: <?= h($sellerUpiName) ?> · Buyers at checkout will see your dynamic QR code &amp; one-tap GPay / PhonePe / Paytm buttons.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Payment KPI Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-semibold">Total Collected</span>
                            <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;"><i class="bi bi-check-circle-fill"></i></span>
                        </div>
                        <div class="h4 fw-bold mb-0" style="color:#047857;"><?= formatINR($payCollectedTotal) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= $payCollectedCount ?> paid transaction<?= $payCollectedCount === 1 ? '' : 's' ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-semibold">Online (UPI / Card)</span>
                            <span class="badge rounded-pill" style="background:#EBF2FF;color:#003B95;"><i class="bi bi-credit-card-2-front-fill"></i></span>
                        </div>
                        <div class="h4 fw-bold mb-0" style="color:#003B95;"><?= formatINR($payOnlineTotal) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= $payOnlineCount ?> prepaid order<?= $payOnlineCount === 1 ? '' : 's' ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-semibold">Pending COD</span>
                            <span class="badge rounded-pill" style="background:#FFF2E6;color:#D95800;"><i class="bi bi-cash-stack"></i></span>
                        </div>
                        <div class="h4 fw-bold mb-0" style="color:#D95800;"><?= formatINR($payPendingCodTotal) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= $payPendingCodCount ?> awaiting delivery</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-muted fw-semibold">Cancelled / Refunded</span>
                            <span class="badge rounded-pill" style="background:#FEF2F2;color:#DC2626;"><i class="bi bi-arrow-counterclockwise"></i></span>
                        </div>
                        <div class="h4 fw-bold mb-0 text-danger"><?= formatINR($payRefundedTotal) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;"><?= $payRefundedCount ?> cancelled order<?= $payRefundedCount === 1 ? '' : 's' ?></div>
                    </div>
                </div>
            </div>

            <?php if (empty($paymentRows)): ?>
                <div class="studio-card p-5 text-center">
                    <i class="bi bi-wallet2 display-4 text-muted"></i>
                    <h2 class="h5 fw-bold mt-3">No customer payments recorded yet</h2>
                    <p class="text-muted small mb-3">Once buyers place orders via UPI, Card, or Cash on Delivery on your storefront, every transaction and receipt will appear here.</p>
                    <a href="/store/<?= urlencode($vendor['subdomain'] ?? '') ?><?= $isAdminDemo ? '?preview=demo' : '' ?>" target="_blank" class="btn btn-gv-primary rounded-pill px-4">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Open Storefront
                    </a>
                </div>
            <?php else: ?>
                <!-- Filter Chips & Search Bar -->
                <div class="studio-card p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap gap-2" id="paymentFilterBar">
                            <button type="button" class="btn btn-sm rounded-pill fw-semibold px-3 pay-filter-btn active" data-filter="all" style="background:#003B95;color:#fff;">
                                All (<?= count($paymentRows) ?>)
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill fw-semibold px-3 pay-filter-btn" data-filter="paid" style="background:#ECFDF5;color:#047857;border:1px solid #A7F3D0;">
                                Paid (<?= $payCollectedCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill fw-semibold px-3 pay-filter-btn" data-filter="online" style="background:#EBF2FF;color:#003B95;border:1px solid #BFD4FF;">
                                Online (<?= $payOnlineCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill fw-semibold px-3 pay-filter-btn" data-filter="pending_cod" style="background:#FFF2E6;color:#D95800;border:1px solid #FDBA74;">
                                Pending COD (<?= $payPendingCodCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm rounded-pill fw-semibold px-3 pay-filter-btn" data-filter="refunded" style="background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;">
                                Refunded / Cancelled (<?= $payRefundedCount ?>)
                            </button>
                        </div>
                        <div style="min-width: 220px; flex: 1; max-width: 300px;">
                            <input type="search" id="paymentSearchInput" class="form-control form-control-sm rounded-pill px-3" placeholder="Search PAY ref, order, buyer, UPI...">
                        </div>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="studio-card overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="paymentsTable">
                            <thead style="background:#F8FAFC;font-size:0.74rem;text-transform:uppercase;letter-spacing:0.04em;color:#64748B;">
                                <tr>
                                    <th class="ps-3 py-3">Payment Ref / Order</th>
                                    <th class="py-3">Customer</th>
                                    <th class="py-3">Method</th>
                                    <th class="py-3">Payment Status</th>
                                    <th class="py-3">Order Status</th>
                                    <th class="py-3 text-end">Amount</th>
                                    <th class="pe-3 py-3 text-end">Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paymentRows as $pr): ?>
                                    <tr class="payment-row"
                                        data-state="<?= h($pr['pay_state']) ?>"
                                        data-online="<?= !$pr['is_cod'] && $pr['pay_state'] === 'paid' ? '1' : '0' ?>"
                                        data-search="<?= h(strtolower($pr['pay_ref'] . ' ' . $pr['order_code'] . ' ' . $pr['buyer_name'] . ' ' . $pr['buyer_phone'] . ' ' . $pr['method_label'])) ?>"
                                        data-payment='<?= h(json_encode($pr, JSON_UNESCAPED_SLASHES)) ?>'>
                                        <td class="ps-3 py-3">
                                            <div class="fw-bold font-monospace small" style="color:#003B95;"><?= h($pr['pay_ref']) ?></div>
                                            <div class="text-muted" style="font-size:0.74rem;">
                                                Order <span class="font-monospace fw-semibold"><?= h($pr['order_code']) ?></span> · <?= h($pr['created_at_fmt']) ?>
                                            </div>
                                        </td>
                                        <td class="py-3">
                                            <div class="fw-semibold small text-dark"><?= h($pr['buyer_name']) ?></div>
                                            <div class="text-muted" style="font-size:0.74rem;"><?= h($pr['buyer_phone']) ?></div>
                                        </td>
                                        <td class="py-3">
                                            <span class="badge rounded-pill bg-light text-dark border px-2 py-1" style="font-size:0.74rem;">
                                                <i class="bi <?= h($pr['method_icon']) ?> me-1 text-primary"></i><?= h($pr['method_label']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3">
                                            <span class="badge rounded-pill px-2 py-1" style="background:<?= h($pr['pay_bg']) ?>;color:<?= h($pr['pay_color']) ?>;font-size:0.74rem;">
                                                <i class="bi <?= h($pr['pay_icon']) ?> me-1"></i><?= h($pr['pay_label']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3">
                                            <span class="badge rounded-pill px-2 py-1" style="background:<?= h($pr['order_bg']) ?>;color:<?= h($pr['order_color']) ?>;font-size:0.72rem;">
                                                <?= h($pr['order_status']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3 text-end fw-bold" style="color:#07193A;">
                                            <?= h($pr['amount_fmt']) ?>
                                        </td>
                                        <td class="pe-3 py-3 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 view-receipt-btn" style="font-size:0.74rem;">
                                                <i class="bi bi-receipt me-1"></i>View
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="paymentsEmptyFilter" class="p-4 text-center text-muted small d-none">
                        No payment transactions match the current filter or search query.
                    </div>
                </div>

                <!-- Payment Receipt Modal -->
                <div class="modal fade" id="paymentReceiptModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4 border-0 shadow-lg">
                            <div class="modal-header border-bottom">
                                <div>
                                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Payment Receipt</h5>
                                    <div class="small text-muted font-monospace" id="rcptRefLine"></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body" id="rcptPrintableArea">
                                <div class="d-flex justify-content-between align-items-center p-3 rounded-3 mb-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                                    <div>
                                        <div class="text-muted" style="font-size:0.72rem;">AMOUNT</div>
                                        <div class="h4 fw-bold mb-0" id="rcptAmount" style="color:#07193A;"></div>
                                    </div>
                                    <span id="rcptStatusBadge" class="badge rounded-pill px-3 py-2"></span>
                                </div>

                                <div class="row g-2 small mb-3">
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size:0.72rem;">CUSTOMER</div>
                                        <div class="fw-semibold" id="rcptBuyer"></div>
                                        <div class="text-muted" id="rcptContact" style="font-size:0.76rem;"></div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-muted" style="font-size:0.72rem;">PAYMENT METHOD</div>
                                        <div class="fw-semibold" id="rcptMethod"></div>
                                        <div class="text-muted" id="rcptDate" style="font-size:0.76rem;"></div>
                                    </div>
                                </div>

                                <div class="border-top pt-3">
                                    <div class="text-muted fw-bold mb-2" style="font-size:0.72rem;letter-spacing:0.04em;">ITEMS PAID FOR</div>
                                    <div id="rcptItemsList" class="d-flex flex-column gap-2"></div>
                                </div>
                            </div>
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-sm btn-gv-primary rounded-pill px-3" id="printReceiptBtn">
                                    <i class="bi bi-printer me-1"></i>Print Receipt
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const rows = Array.from(document.querySelectorAll('.payment-row'));
                        const filterBtns = document.querySelectorAll('.pay-filter-btn');
                        const searchInput = document.getElementById('paymentSearchInput');
                        const emptyEl = document.getElementById('paymentsEmptyFilter');
                        let activeFilter = 'all';
                        let searchQ = '';

                        function applyPaymentFilters() {
                            let visible = 0;
                            rows.forEach((tr) => {
                                const st = tr.dataset.state || '';
                                const isOnline = tr.dataset.online === '1';
                                const matchFilter = activeFilter === 'all'
                                    || (activeFilter === 'online' ? isOnline : st === activeFilter);
                                const matchSearch = !searchQ || (tr.dataset.search || '').includes(searchQ);
                                const show = matchFilter && matchSearch;
                                tr.classList.toggle('d-none', !show);
                                if (show) visible++;
                            });
                            emptyEl?.classList.toggle('d-none', visible > 0);
                        }

                        filterBtns.forEach((btn) => {
                            btn.addEventListener('click', () => {
                                filterBtns.forEach((b) => {
                                    b.classList.remove('active');
                                    b.style.boxShadow = '';
                                });
                                btn.classList.add('active');
                                btn.style.boxShadow = '0 0 0 2px #003B95';
                                activeFilter = btn.dataset.filter || 'all';
                                applyPaymentFilters();
                            });
                        });

                        searchInput?.addEventListener('input', (e) => {
                            searchQ = e.target.value.trim().toLowerCase();
                            applyPaymentFilters();
                        });

                        // Receipt Modal
                        const rcptModalEl = document.getElementById('paymentReceiptModal');
                        const rcptModal = rcptModalEl ? new bootstrap.Modal(rcptModalEl) : null;
                        document.querySelectorAll('.view-receipt-btn').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const tr = btn.closest('.payment-row');
                                if (!tr) return;
                                const p = JSON.parse(tr.dataset.payment || '{}');
                                document.getElementById('rcptRefLine').textContent = `${p.pay_ref} · Order ${p.order_code}`;
                                document.getElementById('rcptAmount').textContent = p.amount_fmt || '';
                                const stBadge = document.getElementById('rcptStatusBadge');
                                stBadge.textContent = p.pay_label || '';
                                stBadge.style.background = p.pay_bg || '#EEF4FF';
                                stBadge.style.color = p.pay_color || '#003B95';
                                document.getElementById('rcptBuyer').textContent = p.buyer_name || '';
                                document.getElementById('rcptContact').textContent = [p.buyer_phone, p.buyer_email].filter(Boolean).join(' · ');
                                document.getElementById('rcptMethod').textContent = p.method_label || '';
                                document.getElementById('rcptDate').textContent = p.created_at_fmt || '';
                                const itemsEl = document.getElementById('rcptItemsList');
                                itemsEl.innerHTML = '';
                                (p.items || []).forEach((it) => {
                                    const line = document.createElement('div');
                                    line.className = 'd-flex justify-content-between align-items-center small py-1 border-bottom';
                                    line.innerHTML = `<span><strong>${it.qty}×</strong> ${String(it.name).replace(/</g, '&lt;')}${it.options ? ` <span class="text-muted">(${String(it.options).replace(/</g, '&lt;')})</span>` : ''}</span><span class="fw-semibold">${it.total}</span>`;
                                    itemsEl.appendChild(line);
                                });
                                rcptModal?.show();
                            });
                        });

                        document.getElementById('printReceiptBtn')?.addEventListener('click', () => window.print());

                        // CSV Export
                        document.getElementById('exportPaymentsCsvBtn')?.addEventListener('click', () => {
                            const header = ['Payment Ref', 'Order Code', 'Date', 'Customer', 'Phone', 'Method', 'Payment Status', 'Order Status', 'Amount (INR)'];
                            const csvLines = [header.join(',')];
                            rows.forEach((tr) => {
                                if (tr.classList.contains('d-none')) return;
                                const p = JSON.parse(tr.dataset.payment || '{}');
                                const cols = [p.pay_ref, p.order_code, p.created_at_fmt, p.buyer_name, p.buyer_phone, p.method_label, p.pay_label, p.order_status, p.amount]
                                    .map((v) => '"' + String(v ?? '').replace(/"/g, '""') + '"');
                                csvLines.push(cols.join(','));
                            });
                            const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                            const a = document.createElement('a');
                            a.href = URL.createObjectURL(blob);
                            a.download = 'payments-<?= h($vendor['subdomain'] ?? 'store') ?>.csv';
                            a.click();
                            URL.revokeObjectURL(a.href);
                        });
                    });
                </script>
            <?php endif; ?>
        <?php elseif ($tab === 'payment-approvals'): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">UPI Payment Approvals</h1>
                    <p class="small text-muted mb-0">Cross-check each buyer's Transaction ID / UTR and amount against your bank statement before approving the order.</p>
                </div>
                <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background:#FFF7ED;color:#C2410C;border:1px solid #FED7AA;">
                    <?= (int) ($pendingUpiApprovalsCnt ?? 0) ?> Pending Approval
                </span>
            </div>

            <?php if (!empty($sellerRazorpayEnabled)): ?>
                <div class="alert alert-info rounded-4 border-0 small">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Razorpay is enabled for your store, so online payments are verified automatically without manual approval.
                </div>
            <?php endif; ?>

            <div class="studio-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Order</th>
                                <th>Buyer</th>
                                <th>Transaction ID / UTR</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($upiApprovalOrders)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted small">
                                        <i class="bi bi-patch-check fs-2 d-block mb-2 opacity-50"></i>
                                        No UPI payments waiting for verification yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($upiApprovalOrders as $uo):
                                    $uStatus = (string) ($uo['upi_approval_status'] ?? 'pending');
                                    $uUtr    = (string) ($uo['upi_utr'] ?: $uo['payment_ref'] ?: '—');
                                    $uItems  = $upiOrderItemsByOrder[(int) $uo['id']] ?? [];
                                ?>
                                    <tr style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#upiDetailModal<?= (int) $uo['id'] ?>">
                                        <td class="ps-4">
                                            <div class="fw-bold small text-primary"><?= h($uo['order_code'] ?? '') ?> <i class="bi bi-box-arrow-up-right ms-1" style="font-size:0.65rem;"></i></div>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= h(date('d M Y, h:i A', strtotime((string) ($uo['created_at'] ?? 'now')))) ?></div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= h($uo['buyer_name'] ?? '') ?></div>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= h($uo['buyer_phone'] ?? '') ?></div>
                                        </td>
                                        <td>
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <code class="px-2 py-1 rounded bg-light border text-dark fw-semibold small"><?= h($uUtr) ?></code>
                                                <?php if ($uUtr !== '—'): ?>
                                                    <button type="button" class="btn btn-sm btn-link p-0 text-secondary" title="Copy UTR"
                                                            data-copy-utr="<?= h($uUtr) ?>"
                                                            onclick="navigator.clipboard && navigator.clipboard.writeText(this.dataset.copyUtr); this.innerHTML='<i class=\'bi bi-check2 text-success\'></i>';">
                                                        <i class="bi bi-clipboard"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($uo['upi_screenshot_path'])): ?>
                                                <div class="mt-1">
                                                    <a href="<?= h(assetUrl($uo['upi_screenshot_path'])) ?>" target="_blank" class="badge rounded-pill text-decoration-none bg-primary-subtle text-primary fw-semibold">
                                                        <i class="bi bi-image me-1"></i>View Payment Screenshot
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($uo['upi_flag_note'])): ?>
                                                <div class="text-danger mt-1" style="font-size:0.7rem;">Note: <?= h($uo['upi_flag_note']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold" style="color:#003B95;font-size:0.95rem;">₹<?= number_format((float) ($uo['total_amount'] ?? 0), 0) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($uStatus === 'approved'): ?>
                                                <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;"><i class="bi bi-check-circle-fill me-1"></i>Approved</span>
                                            <?php elseif ($uStatus === 'flagged'): ?>
                                                <span class="badge rounded-pill" style="background:#FEE2E2;color:#B91C1C;"><i class="bi bi-flag-fill me-1"></i>Flagged · Re-submit Requested</span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill" style="background:#FEF3C7;color:#92400E;"><i class="bi bi-hourglass-split me-1"></i>Pending Approval</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4" onclick="event.stopPropagation();">
                                            <?php if ($uStatus !== 'approved'): ?>
                                                <div class="d-inline-flex gap-1 align-items-center">
                                                    <form method="POST" action="/admin/payment-approvals" class="m-0">
                                                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="action" value="approve_upi_payment">
                                                        <input type="hidden" name="order_id" value="<?= (int) $uo['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                                                            <i class="bi bi-check2-circle me-1"></i>Approve
                                                        </button>
                                                    </form>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold"
                                                            data-bs-toggle="modal" data-bs-target="#flagUpiModal<?= (int) $uo['id'] ?>">
                                                        <i class="bi bi-flag me-1"></i>Flag
                                                    </button>
                                                </div>

                                                <!-- Flag / Re-submit Modal -->
                                                <div class="modal fade text-start" id="flagUpiModal<?= (int) $uo['id'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <form method="POST" action="/admin/payment-approvals" class="modal-content border-0 rounded-4 shadow">
                                                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                            <input type="hidden" name="action" value="flag_upi_payment">
                                                            <input type="hidden" name="order_id" value="<?= (int) $uo['id'] ?>">
                                                            <div class="modal-header border-0 pb-0">
                                                                <h5 class="modal-title fw-bold fs-6">Flag Payment · <?= h($uo['order_code'] ?? '') ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p class="small text-muted mb-2">This will prompt the buyer to re-submit their correct Transaction ID / UTR number.</p>
                                                                <label class="form-label small fw-semibold">Reason (shown to buyer)</label>
                                                                <textarea name="flag_note" class="form-control form-control-sm" rows="3" placeholder="e.g. UTR not found on our bank statement or amount mismatch. Please re-check and submit again."></textarea>
                                                            </div>
                                                            <div class="modal-footer border-0 pt-0">
                                                                <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold">Flag &amp; Request Re-submit</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="small text-muted">Verified</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php foreach ($upiApprovalOrders as $uo):
                $uStatus = (string) ($uo['upi_approval_status'] ?? 'pending');
                $uUtr    = (string) ($uo['upi_utr'] ?: $uo['payment_ref'] ?: '—');
                $uItems  = $upiOrderItemsByOrder[(int) $uo['id']] ?? [];
            ?>
                <div class="modal fade" id="upiDetailModal<?= (int) $uo['id'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
                            <div class="modal-header border-bottom bg-light py-3">
                                <div>
                                    <h5 class="modal-title fw-bold mb-0">Order <?= h($uo['order_code'] ?? '') ?></h5>
                                    <div class="small text-muted">Placed <?= h(date('d M Y, h:i A', strtotime((string) ($uo['created_at'] ?? 'now')))) ?></div>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 border bg-light h-100">
                                            <div class="text-uppercase small fw-bold text-muted mb-2" style="font-size:0.68rem;">Buyer &amp; Shipping</div>
                                            <div class="fw-bold small"><?= h($uo['buyer_name'] ?? '') ?></div>
                                            <div class="small text-muted"><?= h($uo['buyer_phone'] ?? '') ?><?= !empty($uo['buyer_email']) ? ' · ' . h($uo['buyer_email']) : '' ?></div>
                                            <div class="small text-muted mt-1">
                                                <?= h($uo['shipping_address'] ?? '') ?><?= !empty($uo['city']) ? ', ' . h($uo['city']) : '' ?><?= !empty($uo['pincode']) ? ' - ' . h($uo['pincode']) : '' ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 border h-100" style="background:#EEF4FF;border-color:#BFDBFE!important;">
                                            <div class="text-uppercase small fw-bold mb-2" style="font-size:0.68rem;color:#1E40AF;">Payment Cross-Check</div>
                                            <div class="d-flex justify-content-between align-items-baseline mb-2">
                                                <span class="small text-muted">Order Amount</span>
                                                <span class="h4 fw-bold mb-0" style="color:#003B95;">₹<?= number_format((float) ($uo['total_amount'] ?? 0), 0) ?></span>
                                            </div>
                                            <div class="small text-muted mb-1">Transaction ID / UTR</div>
                                            <div class="d-flex align-items-center gap-2">
                                                <code class="px-2 py-1 rounded bg-white border text-dark fw-bold small flex-grow-1"><?= h($uUtr) ?></code>
                                                <?php if ($uUtr !== '—'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0"
                                                            data-copy-utr="<?= h($uUtr) ?>"
                                                            onclick="navigator.clipboard && navigator.clipboard.writeText(this.dataset.copyUtr); this.textContent='Copied!';">
                                                        Copy
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($uo['upi_flag_note'])): ?>
                                                <div class="small text-danger mt-2"><i class="bi bi-flag-fill me-1"></i><?= h($uo['upi_flag_note']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold small text-uppercase text-muted mb-2" style="font-size:0.72rem;">Ordered Items</h6>
                                <div class="table-responsive border rounded-3 mb-4">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-light small">
                                            <tr>
                                                <th class="ps-3">Item</th>
                                                <th class="text-center">Qty</th>
                                                <th class="text-end pe-3">Price</th>
                                            </tr>
                                        </thead>
                                        <tbody class="small">
                                            <?php if (empty($uItems)): ?>
                                                <tr><td colspan="3" class="text-center text-muted py-2">No line items found.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($uItems as $it): ?>
                                                    <tr>
                                                        <td class="ps-3 fw-semibold"><?= h($it['product_name'] ?? 'Item') ?></td>
                                                        <td class="text-center"><?= (int) ($it['qty'] ?? 1) ?></td>
                                                        <td class="text-end pe-3">₹<?= number_format((float) ($it['price'] ?? 0) * (int) ($it['qty'] ?? 1), 0) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <?php if ($uStatus !== 'approved'): ?>
                                    <div class="row g-3 pt-2 border-top">
                                        <div class="col-md-5">
                                            <form method="POST" action="/admin/payment-approvals">
                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="approve_upi_payment">
                                                <input type="hidden" name="order_id" value="<?= (int) $uo['id'] ?>">
                                                <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold">
                                                    <i class="bi bi-check2-circle me-1"></i>Approve Payment &amp; Confirm Order
                                                </button>
                                            </form>
                                        </div>
                                        <div class="col-md-7">
                                            <form method="POST" action="/admin/payment-approvals" class="d-flex gap-2">
                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="flag_upi_payment">
                                                <input type="hidden" name="order_id" value="<?= (int) $uo['id'] ?>">
                                                <input type="text" name="flag_note" class="form-control form-control-sm rounded-pill px-3" placeholder="Flag reason (e.g. UTR mismatch)">
                                                <button type="submit" class="btn btn-outline-danger rounded-pill px-3 fw-semibold text-nowrap">
                                                    <i class="bi bi-flag me-1"></i>Flag
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success rounded-3 small mb-0">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        Payment verified and approved<?= !empty($uo['upi_approved_at']) ? ' on ' . h(date('d M Y, h:i A', strtotime((string) $uo['upi_approved_at']))) : '' ?>.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php elseif ($tab === 'loyalty'):
            $lTotalIssued   = 0;
            $lTotalRedeemed = 0;
            $lActiveBalance = 0;
            foreach ($loyaltyMembers as $lm) {
                $lTotalIssued   += (int)$lm['lifetime_earned'];
                $lTotalRedeemed += (int)$lm['lifetime_redeemed'];
                $lActiveBalance += (int)$lm['points_balance'];
            }
            $ptValInr = (float)($loyaltySettings['point_value_inr'] ?? 1.0);
        ?>
            <!-- SELLER LOYALTY POINTS PROGRAM -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">Loyalty Points &amp; Customer Rewards</h1>
                    <p class="text-muted small mb-0">Reward repeat buyers automatically on every order, grant bonus points, and track point redemptions.</p>
                </div>
                <span class="badge rounded-pill px-3 py-2 <?= !empty($loyaltySettings['is_enabled']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>" style="font-size:0.78rem;">
                    <i class="bi bi-<?= !empty($loyaltySettings['is_enabled']) ? 'check-circle-fill' : 'pause-circle-fill' ?> me-1"></i>
                    <?= !empty($loyaltySettings['is_enabled']) ? 'Program Active on Storefront' : 'Program Paused' ?>
                </span>
            </div>

            <!-- Loyalty KPI Row -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold">Loyalty Members</div>
                        <div class="h4 fw-bold mb-0 text-primary"><?= count($loyaltyMembers) ?></div>
                        <div class="text-muted" style="font-size:0.74rem;">Active buyer wallets</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold">Points Issued</div>
                        <div class="h4 fw-bold mb-0 text-success"><?= number_format($lTotalIssued) ?> pts</div>
                        <div class="text-muted" style="font-size:0.74rem;">Worth <?= formatINR($lTotalIssued * $ptValInr) ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold">Available Balance</div>
                        <div class="h4 fw-bold mb-0" style="color:#07193A;"><?= number_format($lActiveBalance) ?> pts</div>
                        <div class="text-muted" style="font-size:0.74rem;">Redeemable value <?= formatINR($lActiveBalance * $ptValInr) ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="studio-card p-3 h-100">
                        <div class="small text-muted fw-semibold">Points Redeemed</div>
                        <div class="h4 fw-bold mb-0" style="color:#D95800;"><?= number_format($lTotalRedeemed) ?> pts</div>
                        <div class="text-muted" style="font-size:0.74rem;">Saved <?= formatINR($lTotalRedeemed * $ptValInr) ?> for buyers</div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <!-- Loyalty Rules Configuration -->
                <div class="col-lg-7">
                    <div class="studio-card p-4 h-100">
                        <h2 class="h6 fw-bold mb-1"><i class="bi bi-sliders text-primary me-1"></i>Loyalty Program Settings</h2>
                        <p class="text-muted small mb-3">Configure how customers earn and redeem points on <strong><?= h($vendor['name']) ?></strong>.</p>
                        <form method="POST" action="loyalty<?= $adminDemoParam ?>">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="save_loyalty_settings">

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_enabled" id="loyaltyEnabledSwitch" value="1" <?= !empty($loyaltySettings['is_enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold small" for="loyaltyEnabledSwitch">Enable Loyalty Points &amp; show rewards badge on my storefront</label>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="studio-label mb-1">Program Name</label>
                                    <input type="text" name="program_name" class="form-control form-control-sm rounded-3" value="<?= h($loyaltySettings['program_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="studio-label mb-1">Points Earned per ₹100 Spent</label>
                                    <input type="number" min="1" max="500" name="points_per_100" id="lPtsPer100" class="form-control form-control-sm rounded-3" value="<?= (int)$loyaltySettings['points_per_100'] ?>" required>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="studio-label mb-1">Value per Point (₹)</label>
                                    <input type="number" step="0.1" min="0.1" max="100" name="point_value_inr" id="lPtVal" class="form-control form-control-sm rounded-3" value="<?= h((string)$loyaltySettings['point_value_inr']) ?>" required>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="studio-label mb-1">Min Points to Redeem</label>
                                    <input type="number" min="1" max="10000" name="min_redeem_points" id="lMinRed" class="form-control form-control-sm rounded-3" value="<?= (int)$loyaltySettings['min_redeem_points'] ?>" required>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="studio-label mb-1">Max Redeem % of Order</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" min="1" max="50" name="max_redeem_percent" id="lMaxPct" class="form-control rounded-start-3" value="<?= (int)($loyaltySettings['max_redeem_percent'] ?? 20) ?>" required>
                                        <span class="input-group-text rounded-end-3">%</span>
                                    </div>
                                    <div class="form-text" style="font-size:0.68rem;">Max 50% (no free orders)</div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="studio-label mb-1">Welcome Bonus (pts)</label>
                                    <input type="number" min="0" max="5000" name="welcome_bonus_points" id="lBonus" class="form-control form-control-sm rounded-3" value="<?= (int)$loyaltySettings['welcome_bonus_points'] ?>" required>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 small mb-3" style="background:#FFF7ED;border:1px dashed #FDBA74;color:#9A3412;">
                                <i class="bi bi-award-fill me-1"></i>
                                Buyers earn <strong><?= (int)$loyaltySettings['points_per_100'] ?> pts</strong> per ₹100 spent (1 pt = <strong>₹<?= h((string)$loyaltySettings['point_value_inr']) ?></strong>) · Redeem up to <strong><?= (int)($loyaltySettings['max_redeem_percent'] ?? 20) ?>%</strong> of order value (hard cap 50% so no product can be free) · Min <strong><?= (int)$loyaltySettings['min_redeem_points'] ?> pts</strong> · <strong>+<?= (int)$loyaltySettings['welcome_bonus_points'] ?> pts</strong> first-order bonus.
                            </div>

                            <button type="submit" class="btn btn-gv-primary rounded-pill px-4">
                                <i class="bi bi-check2-circle me-1"></i>Save Loyalty Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Manual Bonus / Redeem Points -->
                <div class="col-lg-5">
                    <div class="studio-card p-4 h-100">
                        <h2 class="h6 fw-bold mb-1"><i class="bi bi-gift-fill text-warning me-1"></i>Award or Redeem Customer Points</h2>
                        <p class="text-muted small mb-3">Grant bonus loyalty points or mark points redeemed for an in-store / repeat customer.</p>
                        <form method="POST" action="loyalty<?= $adminDemoParam ?>">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="adjust_loyalty_points">

                            <div class="mb-2">
                                <label class="studio-label mb-1">Customer Name *</label>
                                <input type="text" name="buyer_name" class="form-control form-control-sm rounded-3" required placeholder="e.g. Meera Nair">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="studio-label mb-1">Customer Phone *</label>
                                    <input type="text" name="buyer_phone" class="form-control form-control-sm rounded-3" required placeholder="+91 98...">
                                </div>
                                <div class="col-6">
                                    <label class="studio-label mb-1">Email (Optional)</label>
                                    <input type="email" name="buyer_email" class="form-control form-control-sm rounded-3" placeholder="buyer@email.com">
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="studio-label mb-1">Action</label>
                                    <select name="txn_type" class="form-select form-select-sm rounded-3">
                                        <option value="bonus">Award Bonus (+)</option>
                                        <option value="earn">Add Order Points (+)</option>
                                        <option value="redeem">Redeem Points (-)</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="studio-label mb-1">Points *</label>
                                    <input type="number" min="1" name="points" class="form-control form-control-sm rounded-3" required placeholder="50">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="studio-label mb-1">Note / Reason</label>
                                <input type="text" name="note" class="form-control form-control-sm rounded-3" placeholder="e.g. Festive bonus or discount redemption">
                            </div>
                            <button type="submit" class="btn btn-outline-primary rounded-pill w-100 fw-semibold">
                                <i class="bi bi-check2-all me-1"></i>Apply Points Update
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Customer Balances & Recent Ledger -->
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="studio-card overflow-hidden">
                        <div class="p-3 border-bottom fw-bold small">Customer Loyalty Balances (<?= count($loyaltyMembers) ?>)</div>
                        <?php if (empty($loyaltyMembers)): ?>
                            <div class="p-4 text-center text-muted small">No loyalty members yet. Points are automatically awarded when buyers place orders!</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead style="background:#F8FAFC;font-size:0.72rem;text-transform:uppercase;color:#64748B;">
                                        <tr><th class="ps-3 py-2">Customer</th><th class="text-end">Balance</th><th class="text-end">Earned</th><th class="pe-3 text-end">Redeemed</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($loyaltyMembers as $lm): ?>
                                            <tr>
                                                <td class="ps-3 py-2">
                                                    <div class="fw-semibold small"><?= h($lm['buyer_name']) ?></div>
                                                    <div class="text-muted" style="font-size:0.72rem;"><?= h($lm['buyer_phone']) ?></div>
                                                </td>
                                                <td class="text-end fw-bold small text-primary"><?= number_format((int)$lm['points_balance']) ?> pts</td>
                                                <td class="text-end small text-success">+<?= number_format((int)$lm['lifetime_earned']) ?></td>
                                                <td class="pe-3 text-end small text-muted"><?= number_format((int)$lm['lifetime_redeemed']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="studio-card overflow-hidden">
                        <div class="p-3 border-bottom fw-bold small">Recent Points Activity</div>
                        <?php if (empty($loyaltyTxns)): ?>
                            <div class="p-4 text-center text-muted small">No points transactions recorded yet.</div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($loyaltyTxns, 0, 10) as $lt):
                                    $isRed = ($lt['txn_type'] === 'redeem');
                                ?>
                                    <div class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-semibold small text-truncate"><?= h($lt['buyer_name']) ?></div>
                                            <div class="text-muted text-truncate" style="font-size:0.72rem;"><?= h($lt['note']) ?></div>
                                        </div>
                                        <span class="badge rounded-pill flex-shrink-0 <?= $isRed ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?>">
                                            <?= $isRed ? '-' : '+' ?><?= (int)$lt['points'] ?> pts
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php elseif ($tab === 'analytics'): ?>
            <?php if (!$canAnalytics): ?>
                <div class="studio-card p-5 text-center mx-auto" style="max-width: 620px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                         style="width:64px;height:64px;background:#FFF0E0;color:#FF7A00;font-size:1.6rem;">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                    <h2 class="h4 fw-bold mb-2">Store Analytics is Locked on <?= h($vendorPlan['label']) ?></h2>
                    <p class="text-muted mb-4">
                        Unlock real-time catalog valuation, discount performance, category breakdowns, and low-stock alerts by upgrading to <strong>Growth</strong> or <strong>Pro Brand</strong> — or ask the Kartiora platform team to enable Analytics for your store.
                    </p>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <a href="/pricing" target="_blank" class="btn btn-gv-primary px-4">
                            <i class="bi bi-arrow-up-right-circle me-1"></i>View Upgrade Plans
                        </a>
                        <a href="products<?= $adminDemoParam ?>" class="btn btn-gv-soft px-4">
                            Back to Products
                        </a>
                    </div>
                </div>
            <?php else:
                $totalInvValue  = 0.0;
                $totalStockQty  = 0;
                $activeDeals    = 0;
                $discountSum    = 0.0;
                $catBreakdown   = [];
                $lowStockItems  = [];

                foreach ($products as $p) {
                    $qty   = max(0, (int)$p['stock']);
                    $price = (float)$p['price'];
                    $orig  = $p['original_price'] !== null ? (float)$p['original_price'] : 0.0;
                    $totalInvValue += ($price * $qty);
                    $totalStockQty += $qty;
                    if ($orig > $price && $orig > 0) {
                        $activeDeals++;
                        $discountSum += (($orig - $price) / $orig) * 100;
                    }
                    $cat = $p['category'] ?: 'General';
                    $catBreakdown[$cat] = ($catBreakdown[$cat] ?? 0) + 1;
                    if ($qty <= 10) {
                        $lowStockItems[] = $p;
                    }
                }
                arsort($catBreakdown);
                $avgDiscount = $activeDeals > 0 ? round($discountSum / $activeDeals) : 0;
                $prodCount   = count($products);
            ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h1 class="h4 fw-bold mb-1">Store Analytics</h1>
                        <p class="text-muted small mb-0">Live catalog &amp; performance metrics unlocked on your <strong><?= h($vendorPlan['label']) ?></strong> plan.</p>
                    </div>
                    <span class="badge rounded-pill px-3 py-2" style="background:#ECFDF5;color:#047857;">
                        <i class="bi bi-check-circle-fill me-1"></i>Analytics Active
                    </span>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="studio-card p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Catalog Value</div>
                            <div class="h4 fw-bold mb-1" style="color:#003B95;"><?= formatINR($totalInvValue) ?></div>
                            <div class="small text-muted"><?= number_format($totalStockQty) ?> units in stock</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="studio-card p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Listed Products</div>
                            <div class="h4 fw-bold mb-1"><?= $prodCount ?></div>
                            <div class="small text-muted">Across <?= count($catBreakdown) ?> categories</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="studio-card p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Active Deals</div>
                            <div class="h4 fw-bold mb-1" style="color:#FF7A00;"><?= $activeDeals ?></div>
                            <div class="small text-muted"><?= $avgDiscount ?>% avg discount</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="studio-card p-3 h-100">
                            <div class="small text-muted fw-semibold mb-1">Store Rating</div>
                            <div class="h4 fw-bold mb-1">
                                <i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float)$vendor['rating'], 1) ?>
                            </div>
                            <div class="small text-muted"><?= (int)$vendor['reviews_count'] ?> customer reviews</div>
                        </div>
                    </div>
                </div>

                @include('partials.analytics-period-panel', [
                    'panelId'       => 'sellerStoreAnalytics',
                    'panelTitle'    => 'Store Sales & Order Analytics',
                    'revenueLabel'  => 'Store Revenue',
                    'countLabel'    => 'Orders',
                    'accentColor'   => $vendor['theme_primary'] ?? '#003B95',
                    'periodData'    => \App\Services\AnalyticsPeriodService::forOrders((int) ($vendor['id'] ?? 0)),
                ])

                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <div class="studio-card p-4 h-100">
                            <h2 class="h6 fw-bold mb-3"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Category Distribution</h2>
                            <?php if (empty($catBreakdown)): ?>
                                <p class="text-muted small mb-0">Add products to see category analytics.</p>
                            <?php else: ?>
                                <?php foreach ($catBreakdown as $catName => $catCount):
                                    $pct = $prodCount > 0 ? round(($catCount / $prodCount) * 100) : 0;
                                ?>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                                            <span><?= h($catName) ?></span>
                                            <span class="text-muted"><?= $catCount ?> (<?= $pct ?>%)</span>
                                        </div>
                                        <div class="progress" style="height: 8px; border-radius: 999px; background: #EEF2F8;">
                                            <div class="progress-bar" style="width: <?= $pct ?>%; background: #003B95; border-radius: 999px;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12 col-lg-6">
                        <div class="studio-card p-4 h-100">
                            <h2 class="h6 fw-bold mb-3"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Low Stock Alerts (≤ 10 units)</h2>
                            <?php if (empty($lowStockItems)): ?>
                                <p class="text-muted small mb-0">All products are well-stocked!</p>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($lowStockItems as $ls): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 rounded-3 border">
                                            <div>
                                                <div class="fw-semibold small"><?= h($ls['name']) ?></div>
                                                <div class="text-muted" style="font-size:0.75rem;"><?= h($ls['category']) ?> · <?= formatINR((float)$ls['price']) ?></div>
                                            </div>
                                            <span class="badge rounded-pill <?= (int)$ls['stock'] <= 5 ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                                <?= (int)$ls['stock'] ?> left
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($tab === 'notifications'):
            $nTypeBadges = [
                'new_product'  => ['label' => 'New Product',  'bg' => '#EBF2FF', 'color' => '#003B95'],
                'stock_update' => ['label' => 'Stock Update', 'bg' => '#ECFDF5', 'color' => '#047857'],
                'new_category' => ['label' => 'New Category', 'bg' => '#FFF2E6', 'color' => '#C2410C'],
                'custom'       => ['label' => 'Broadcast',    'bg' => '#F3E8FF', 'color' => '#7C3AED'],
            ];
        ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1">Buyer Push Notifications</h1>
                    <p class="text-muted small mb-0">Send instant device alerts for new products, stock restocks, and new categories — or modify any existing notification.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2" style="background:#ECFDF5;color:#047857;">
                        <i class="bi bi-phone-vibrate-fill me-1"></i><?= $subscriberCount ?> Subscribed <?= $subscriberCount === 1 ? 'Device' : 'Devices' ?>
                    </span>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left: Send New Push Notification -->
                <div class="col-12 col-lg-5">
                    <div class="studio-card p-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-send-fill text-primary me-2"></i>Send Push Notification</h2>
                        <form method="POST" action="notifications<?= $adminDemoParam ?>">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="send_custom_notification">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alert Type</label>
                                <select name="notif_type" class="form-select rounded-3">
                                    <option value="new_product">New Product Drop</option>
                                    <option value="stock_update">Stock Restock Update</option>
                                    <option value="new_category">New Category Added</option>
                                    <option value="custom">Custom Offer / Announcement</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Notification Title *</label>
                                <input type="text" name="title" class="form-control rounded-3" required placeholder="e.g. Back in Stock: Oversized Hoodie!">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Message Body *</label>
                                <textarea name="body" rows="3" class="form-control rounded-3" required placeholder="Tell buyers what just arrived or was restocked..."></textarea>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Link URL (Optional)</label>
                                <input type="text" name="target_url" class="form-control rounded-3" placeholder="products.php?store=<?= h($vendor['subdomain']) ?>">
                            </div>
                            <button type="submit" class="btn btn-gv-primary w-100 py-2">
                                <i class="bi bi-bell-fill me-1"></i>Send to Subscribed Devices
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right: Modify / Manage Sent Notifications -->
                <div class="col-12 col-lg-7">
                    <div class="studio-card p-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Sent &amp; Active Notifications (<?= count($storeNotifications) ?>)</h2>
                        <?php if (empty($storeNotifications)): ?>
                            <p class="text-muted small mb-0">No notifications sent yet. Add a product or send a custom alert on the left.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($storeNotifications as $sn):
                                    $tb = $nTypeBadges[$sn['notif_type']] ?? $nTypeBadges['custom'];
                                    $nPayload = [
                                        'id'         => (int)$sn['id'],
                                        'notif_type' => $sn['notif_type'],
                                        'title'      => $sn['title'],
                                        'body'       => $sn['body'],
                                        'target_url' => $sn['target_url'],
                                        'is_active'  => !empty($sn['is_active']) ? 1 : 0,
                                    ];
                                ?>
                                    <div class="p-3 rounded-4 border" style="background:#FAFBFD;">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="badge rounded-pill" style="background:<?= $tb['bg'] ?>;color:<?= $tb['color'] ?>;"><?= h($tb['label']) ?></span>
                                                <?php if (empty($sn['is_active'])): ?>
                                                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">Paused</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="text-muted" style="font-size:0.72rem;"><?= !empty($sn['created_at']) ? date('d M Y, h:i A', strtotime($sn['created_at'])) : '' ?></span>
                                        </div>
                                        <div class="fw-bold small text-dark mb-1"><?= h($sn['title']) ?></div>
                                        <div class="small text-muted mb-2"><?= h($sn['body']) ?></div>
                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button"
                                                    class="btn btn-gv-soft btn-sm py-1 px-3 edit-notif-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editNotifModal"
                                                    data-notif='<?= h(json_encode($nPayload, JSON_UNESCAPED_SLASHES)) ?>'>
                                                <i class="bi bi-pencil-square me-1"></i>Modify
                                            </button>
                                            <form method="POST" action="notifications<?= $adminDemoParam ?>" onsubmit="return confirm('Delete this notification?');">
                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="delete_notification">
                                                <input type="hidden" name="notif_id" value="<?= (int)$sn['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2.5">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Modal: Modify Notification -->
            <div class="modal fade" id="editNotifModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold">Modify Notification</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form method="POST" action="notifications<?= $adminDemoParam ?>">
                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="edit_notification">
                                <input type="hidden" name="notif_id" id="editNotifId" value="">

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Alert Type</label>
                                    <select name="notif_type" id="editNotifType" class="form-select rounded-3">
                                        <option value="new_product">New Product Drop</option>
                                        <option value="stock_update">Stock Restock Update</option>
                                        <option value="new_category">New Category Added</option>
                                        <option value="custom">Custom Offer / Announcement</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Title *</label>
                                    <input type="text" name="title" id="editNotifTitle" class="form-control rounded-3" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Message *</label>
                                    <textarea name="body" id="editNotifBody" rows="3" class="form-control rounded-3" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Target URL</label>
                                    <input type="text" name="target_url" id="editNotifUrl" class="form-control rounded-3">
                                </div>
                                <div class="form-check form-switch mb-4">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="editNotifActive" value="1">
                                    <label class="form-check-label small fw-semibold" for="editNotifActive">Active (Deliver to buyers)</label>
                                </div>
                                <button type="submit" class="btn btn-gv-primary w-100 py-2">Save Notification Changes</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                document.querySelectorAll('.edit-notif-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const n = JSON.parse(btn.dataset.notif);
                        document.getElementById('editNotifId').value       = n.id;
                        document.getElementById('editNotifType').value     = n.notif_type;
                        document.getElementById('editNotifTitle').value    = n.title;
                        document.getElementById('editNotifBody').value     = n.body;
                        document.getElementById('editNotifUrl').value      = n.target_url || '';
                        document.getElementById('editNotifActive').checked = Boolean(n.is_active);
                    });
                });
            </script>
        <?php elseif ($tab === 'support'): ?>
            <div class="studio-card overflow-hidden mx-auto" style="max-width: 820px;">
                <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#FAFBFD;">
                    <div>
                        <h1 class="h5 fw-bold mb-1"><i class="bi bi-headset text-primary me-2"></i>Direct Super Admin Support</h1>
                        <p class="text-muted small mb-0">Have an issue with your domain, plan upgrade, or products? Message the Kartiora platform team directly.</p>
                    </div>
                    <span class="badge rounded-pill px-3 py-2" style="background:#EBF2FF;color:#003B95;">
                        <?= h($vendorPlan['label']) ?> Support
                    </span>
                </div>

                <div class="p-3 p-md-4 d-flex flex-column gap-3" id="sellerSupportScroll" style="min-height: 360px; max-height: 55vh; overflow-y: auto; background: #F8FAFC;">
                    <?php if (empty($supportMessages)): ?>
                        <div class="text-center text-muted small my-auto py-5">
                            <i class="bi bi-chat-square-heart fs-2 d-block mb-2 opacity-50"></i>
                            Need help with anything on Kartiora? Send us a message below and a Super Admin will reply right here.
                        </div>
                    <?php else: ?>
                        <?php foreach ($supportMessages as $sm):
                            $isMine = ($sm['sender_role'] === 'vendor');
                        ?>
                            <div class="p-3 rounded-4 shadow-sm"
                                 style="max-width: 78%; <?= $isMine ? 'align-self:flex-end;background:#003B95;color:#fff;border-bottom-right-radius:4px;' : 'align-self:flex-start;background:#fff;border:1px solid #E2E8F0;color:#07193A;border-bottom-left-radius:4px;' ?>">
                                <div class="small" style="line-height:1.5;"><?= nl2br(h($sm['message'])) ?></div>
                                <div class="mt-1" style="font-size:0.7rem;opacity:0.75;">
                                    <?= $isMine ? 'You' : 'Kartiora Super Admin' ?> ·
                                    <?= !empty($sm['created_at']) ? date('d M, h:i A', strtotime($sm['created_at'])) : '' ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form method="POST" action="support<?= $adminDemoParam ?>" class="p-3 border-top bg-white d-flex gap-2 align-items-center">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="send_support_message">
                    <input type="text" name="message" class="form-control rounded-pill px-3" required
                           placeholder="Describe your question or issue for the Super Admin team...">
                    <button type="submit" class="btn btn-gv-primary rounded-pill px-4 flex-shrink-0">
                        <i class="bi bi-send-fill me-1"></i>Send
                    </button>
                </form>
            </div>
            <script>
                const ss = document.getElementById('sellerSupportScroll');
                if (ss) ss.scrollTop = ss.scrollHeight;
            </script>
        <?php elseif ($tab === 'staff'): ?>
            <?php
                $curStaffCnt = count($staffMembers ?? []);
                $maxStaff    = max(1, (int) ($staffLimit ?? 1));
                $atLimit     = $curStaffCnt >= $maxStaff;
                $staffPct    = min(100, (int) round(($curStaffCnt / $maxStaff) * 100));
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h1 class="h4 fw-bold mb-1"><i class="bi bi-people-fill text-primary me-2"></i>Staff &amp; Team Accounts</h1>
                    <p class="text-muted small mb-0">Create separate logins for Inventory, Sales, Marketing, and Support with role-based permissions.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2" style="background:#EEF4FF;color:#003B95;font-size:0.78rem;">
                        <?= $curStaffCnt ?> / <?= $maxStaff ?> Staff Used (<?= h($vendorPlan['label']) ?>)
                    </span>
                    <?php if ($atLimit && ($vendorTier ?? 'starter') !== 'pro'): ?>
                        <a href="/admin/upgrade" class="btn btn-sm rounded-pill fw-bold px-3 text-white" style="background:#FF7A00;">
                            <i class="bi bi-arrow-up-circle me-1"></i>Upgrade Plan
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Plan Staff Limit Bar -->
            <div class="studio-card p-3 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mb-2">
                    <span class="fw-semibold text-dark">Plan Staff Allowance</span>
                    <span class="text-muted">Explorer: <strong>1</strong> · Essential: <strong>3</strong> · Ultimate: <strong>10</strong></span>
                </div>
                <div class="progress rounded-pill" style="height:8px;background:#EEF2F6;">
                    <div class="progress-bar rounded-pill" style="width:<?= $staffPct ?>%;background:<?= $atLimit ? '#FF7A00' : '#003B95' ?>;"></div>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <!-- Left: Create Staff Account -->
                <div class="col-12 col-lg-5">
                    <div class="studio-card p-4">
                        <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-plus-fill text-primary me-2"></i>Add Team Member</h2>
                        <?php if ($atLimit): ?>
                            <div class="alert alert-warning rounded-3 small mb-3">
                                <i class="bi bi-lock-fill me-1"></i>
                                You have reached the <strong><?= $maxStaff ?> staff account</strong> limit on your <strong><?= h($vendorPlan['label']) ?></strong> plan.
                                <?php if (($vendorTier ?? 'starter') !== 'pro'): ?>
                                    <a href="/admin/upgrade" class="fw-bold text-dark">Upgrade your plan &rarr;</a> to unlock up to 10 staff accounts.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="/admin/staff" id="createStaffForm">
                            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="create_staff">

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Full Name *</label>
                                <input type="text" name="staff_name" class="form-control form-control-sm rounded-3" placeholder="e.g. Priya Sharma" required <?= $atLimit ? 'disabled' : '' ?>>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Email (Login ID) *</label>
                                <input type="email" name="staff_email" class="form-control form-control-sm rounded-3" placeholder="priya@yourstore.com" required <?= $atLimit ? 'disabled' : '' ?>>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Password (min 6 chars) *</label>
                                <input type="password" name="staff_password" class="form-control form-control-sm rounded-3" minlength="6" placeholder="Create login password" required <?= $atLimit ? 'disabled' : '' ?>>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Role Label *</label>
                                <input type="text" name="role_label" id="staffRoleInput" class="form-control form-control-sm rounded-3" value="Inventory Manager" required <?= $atLimit ? 'disabled' : '' ?>>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <?php foreach (($staffRolePresets ?? []) as $presetName => $presetPerms): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-light border rounded-pill px-2 py-0 js-staff-preset"
                                                style="font-size:0.7rem;"
                                                data-role="<?= h($presetName) ?>"
                                                data-perms='<?= h(json_encode($presetPerms)) ?>'
                                                <?= $atLimit ? 'disabled' : '' ?>>
                                            <?= h($presetName) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-2">Allowed Sections *</label>
                                <div class="row g-2">
                                    <?php foreach (($staffAllTabs ?? []) as $tKey => $tLabel): ?>
                                        <div class="col-6">
                                            <label class="d-flex align-items-center gap-2 small p-2 rounded-3 border bg-light" style="cursor:pointer;font-size:0.74rem;">
                                                <input type="checkbox" class="form-check-input m-0 js-staff-perm-cb" name="permissions[]" value="<?= h($tKey) ?>"
                                                       <?= in_array($tKey, ['products', 'inventory', 'categories'], true) ? 'checked' : '' ?>
                                                       <?= $atLimit ? 'disabled' : '' ?>>
                                                <span class="text-truncate"><?= h($tLabel) ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-gv-primary w-100 rounded-pill fw-bold py-2" <?= $atLimit ? 'disabled' : '' ?>>
                                <i class="bi bi-person-plus me-1"></i>Create Staff Account
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right: Existing Staff Accounts -->
                <div class="col-12 col-lg-7">
                    <div class="studio-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 fw-bold mb-0">Team Members (<?= $curStaffCnt ?>)</h2>
                            <span class="text-muted" style="font-size:0.74rem;">Staff sign in at <code>/login</code></span>
                        </div>
                        <?php if (empty($staffMembers)): ?>
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                                No staff accounts created yet. Create your first Inventory, Sales, or Marketing staff login on the left.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($staffMembers as $sm):
                                    $smPerms = is_array($sm['permissions'] ?? null) ? $sm['permissions'] : [];
                                    $isActiveStaff = ($sm['status'] ?? 'active') === 'active';
                                ?>
                                    <div class="p-3 rounded-4 border bg-white">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <span class="fw-bold text-dark"><?= h($sm['name']) ?></span>
                                                    <span class="badge rounded-pill" style="background:#EEF4FF;color:#003B95;font-size:0.68rem;"><?= h($sm['role_label']) ?></span>
                                                    <span class="badge rounded-pill <?= $isActiveStaff ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>" style="font-size:0.66rem;">
                                                        <?= $isActiveStaff ? 'Active' : 'Inactive' ?>
                                                    </span>
                                                </div>
                                                <div class="small text-muted mt-1">
                                                    <?= h($sm['email']) ?>
                                                    <?php if (!empty($sm['last_login_at'])): ?>
                                                        · Last login: <?= date('d M, h:i A', strtotime($sm['last_login_at'])) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5" style="font-size:0.72rem;"
                                                        data-bs-toggle="modal" data-bs-target="#editStaffModal<?= (int) $sm['id'] ?>">
                                                    Edit
                                                </button>
                                                <form method="POST" action="/admin/staff" class="m-0">
                                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="action" value="toggle_staff">
                                                    <input type="hidden" name="staff_id" value="<?= (int) $sm['id'] ?>">
                                                    <button type="submit" class="btn btn-sm rounded-pill px-2.5 <?= $isActiveStaff ? 'btn-outline-warning' : 'btn-outline-success' ?>" style="font-size:0.72rem;">
                                                        <?= $isActiveStaff ? 'Pause' : 'Activate' ?>
                                                    </button>
                                                </form>
                                                <form method="POST" action="/admin/staff" class="m-0" onsubmit="return confirm('Delete staff account for <?= h($sm['name']) ?>?');">
                                                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                    <input type="hidden" name="action" value="delete_staff">
                                                    <input type="hidden" name="staff_id" value="<?= (int) $sm['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" style="font-size:0.72rem;" title="Delete Staff">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <?php foreach ($smPerms as $pk): ?>
                                                <span class="badge rounded-pill bg-light text-dark border fw-normal" style="font-size:0.68rem;">
                                                    <?= h($staffAllTabs[$pk] ?? ucfirst($pk)) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Edit Permissions Modal -->
                                    <div class="modal fade" id="editStaffModal<?= (int) $sm['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form method="POST" action="/admin/staff" class="modal-content rounded-4 border-0 shadow">
                                                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="update_staff_perms">
                                                <input type="hidden" name="staff_id" value="<?= (int) $sm['id'] ?>">
                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title h6 fw-bold">Edit Access — <?= h($sm['name']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold mb-1">Role Label</label>
                                                        <input type="text" name="role_label" class="form-control form-control-sm rounded-3" value="<?= h($sm['role_label']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold mb-1">Reset Password <span class="text-muted fw-normal">(leave blank to keep current)</span></label>
                                                        <input type="password" name="new_password" class="form-control form-control-sm rounded-3" minlength="6" placeholder="Optional new password">
                                                    </div>
                                                    <label class="form-label small fw-semibold mb-2">Allowed Sections</label>
                                                    <div class="row g-2">
                                                        <?php foreach (($staffAllTabs ?? []) as $tKey => $tLabel): ?>
                                                            <div class="col-6">
                                                                <label class="d-flex align-items-center gap-2 small p-2 rounded-3 border bg-light" style="cursor:pointer;font-size:0.74rem;">
                                                                    <input type="checkbox" class="form-check-input m-0" name="permissions[]" value="<?= h($tKey) ?>" <?= in_array($tKey, $smPerms, true) ? 'checked' : '' ?>>
                                                                    <span class="text-truncate"><?= h($tLabel) ?></span>
                                                                </label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-sm btn-gv-primary rounded-pill px-4">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <script>
                document.querySelectorAll('.js-staff-preset').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const roleInp = document.getElementById('staffRoleInput');
                        if (roleInp) roleInp.value = btn.dataset.role || 'Staff';
                        let perms = [];
                        try { perms = JSON.parse(btn.dataset.perms || '[]'); } catch (_) {}
                        document.querySelectorAll('.js-staff-perm-cb').forEach((cb) => {
                            cb.checked = perms.includes(cb.value);
                        });
                    });
                });
            </script>
        <?php endif; ?>
        </main>
    </div>

    <!-- Mobile Fixed Bottom Navigation Bar (< 992px) -->
    <nav class="studio-mobile-bottom-nav" aria-label="Mobile Store Navigation">
        <a href="store<?= $adminDemoParam ?>" class="studio-mob-item <?= $tab === 'store' ? 'active' : '' ?>">
            <i class="bi bi-shop-window"></i>
            <span>Profile</span>
        </a>
        <a href="products<?= $adminDemoParam ?>" class="studio-mob-item <?= $tab === 'products' ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i>
            <span>Products</span>
        </a>
        <a href="orders<?= $adminDemoParam ?>" class="studio-mob-item <?= $tab === 'orders' ? 'active' : '' ?>">
            <i class="bi bi-bag-check-fill"></i>
            <?php if ($pendingOrdersCount > 0): ?>
                <span class="studio-mob-dot"><?= $pendingOrdersCount ?></span>
            <?php endif; ?>
            <span>Orders</span>
        </a>
        <?php if ($showAnalyticsTab): ?>
            <a href="analytics<?= $adminDemoParam ?>" class="studio-mob-item <?= $tab === 'analytics' ? 'active' : '' ?>">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Analytics</span>
            </a>
        <?php else: ?>
            <a href="payments<?= $adminDemoParam ?>" class="studio-mob-item <?= $tab === 'payments' ? 'active' : '' ?>">
                <i class="bi bi-wallet2"></i>
                <span>Payments</span>
            </a>
        <?php endif; ?>
        <button type="button" class="studio-mob-item <?= !in_array($tab, ['store', 'products', 'orders', 'analytics'], true) ? 'active' : '' ?>"
                data-bs-toggle="offcanvas" data-bs-target="#studioMobileMoreSheet" aria-controls="studioMobileMoreSheet">
            <i class="bi bi-list-ul"></i>
            <?php $mobMoreAlert = (int) ($unreadSupportCount ?? 0) + (int) ($pendingReturnsCount ?? 0) + (int) ($pendingUpiApprovalsCnt ?? 0); if ($mobMoreAlert > 0): ?>
                <span class="studio-mob-dot"><?= $mobMoreAlert ?></span>
            <?php endif; ?>
            <span>More</span>
        </button>
    </nav>

    <!-- Mobile Bottom Sheet ("More" Menu) -->
    <div class="offcanvas offcanvas-bottom rounded-top-4" tabindex="-1" id="studioMobileMoreSheet" aria-labelledby="studioMobileMoreLabel" style="height:auto;max-height:78vh;">
        <div class="offcanvas-header border-bottom py-3">
            <h5 class="offcanvas-title fw-bold h6 mb-0" id="studioMobileMoreLabel">Store Studio Menu</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body pb-4">
            <div class="studio-more-grid">
                <a href="/admin/editor<?= $adminDemoParam ?>" class="studio-more-tile">
                    <i class="bi bi-palette2"></i><span>Editor</span>
                </a>
                <a href="/admin/themes" class="studio-more-tile">
                    <i class="bi bi-brush-fill"></i><span>Themes</span>
                </a>
                <a href="inventory<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'inventory' ? 'active' : '' ?>">
                    <i class="bi bi-boxes"></i><span>Inventory</span>
                </a>
                <a href="categories<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'categories' ? 'active' : '' ?>">
                    <i class="bi bi-folder-fill"></i><span>Categories</span>
                </a>
                <a href="returns<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'returns' ? 'active' : '' ?>">
                    <i class="bi bi-arrow-return-left"></i><span>Returns</span>
                </a>
                <a href="/admin/invoices" class="studio-more-tile">
                    <i class="bi bi-receipt"></i><span>Invoices</span>
                </a>
                <a href="payments<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'payments' ? 'active' : '' ?>">
                    <i class="bi bi-wallet2"></i><span>Payments</span>
                </a>
                <?php if (empty($sellerRazorpayEnabled)): ?>
                    <a href="payment-approvals<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'payment-approvals' ? 'active' : '' ?>">
                        <i class="bi bi-patch-check-fill"></i><span>Approvals</span>
                    </a>
                <?php endif; ?>
                <?php if (!empty($canLoyalty)): ?>
                    <a href="loyalty<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'loyalty' ? 'active' : '' ?>">
                        <i class="bi bi-award-fill"></i><span>Loyalty</span>
                    </a>
                <?php else: ?>
                    <button type="button" class="studio-more-tile js-locked-feature" data-feature="loyalty" data-bs-dismiss="offcanvas">
                        <i class="bi bi-lock-fill text-warning"></i><span>Loyalty</span>
                    </button>
                <?php endif; ?>
                <?php if (!empty($canMarketing)): ?>
                    <a href="notifications<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'notifications' ? 'active' : '' ?>">
                        <i class="bi bi-bell-fill"></i><span>Alerts</span>
                    </a>
                <?php else: ?>
                    <button type="button" class="studio-more-tile js-locked-feature" data-feature="marketing" data-bs-dismiss="offcanvas">
                        <i class="bi bi-lock-fill text-warning"></i><span>Alerts</span>
                    </button>
                <?php endif; ?>
                <a href="support<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'support' ? 'active' : '' ?>">
                    <i class="bi bi-chat-dots-fill"></i><span>Support</span>
                </a>
                <?php if (empty($isSellerStaff)): ?>
                <a href="staff<?= $adminDemoParam ?>" class="studio-more-tile <?= $tab === 'staff' ? 'active' : '' ?>">
                    <i class="bi bi-people-fill"></i><span>Staff (<?= count($staffMembers ?? []) ?>/<?= (int) ($staffLimit ?? 1) ?>)</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Category Suggestions -->
    <datalist id="categoryList">
        <?php foreach ($existingCategories as $cat): ?>
            <option value="<?= h($cat) ?>">
        <?php endforeach; ?>
    </datalist>

    <!-- FULLSCREEN PRODUCT EDITOR WIZARD (Add & Edit) -->
    <div class="offcanvas offcanvas-end studio-drawer" tabindex="-1" id="productDrawer" aria-labelledby="productDrawerTitle" style="width:100vw!important;max-width:100vw!important;background:#F4F7FC;">
        <div class="offcanvas-header bg-white border-bottom px-4 py-3">
            <div class="container d-flex align-items-center justify-content-between" style="max-width:860px;">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="offcanvas"><i class="bi bi-arrow-left me-1"></i>Back</button>
                    <h5 class="offcanvas-title fw-bold mb-0 ms-2" id="productDrawerTitle">Add New Product</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
        </div>
        <div class="offcanvas-body py-4 px-3">
            <div class="container bg-white rounded-4 border shadow-sm p-4 p-md-5" style="max-width:860px;">
            <form method="POST" enctype="multipart/form-data" id="productDrawerForm">
                <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="vendor_id" value="<?= $activeVendorId ?>">
                <input type="hidden" name="product_id" id="drawerProductId" value="0">

                <!-- Linear Step-by-Step Progress Timeline (Flipkart Seller Hub Style) -->
                <div class="mb-4 pb-2 border-bottom" id="prodWizardTimeline">
                    <div class="d-flex align-items-center justify-content-between position-relative px-2">
                        <div style="position:absolute;top:13px;left:28px;right:28px;height:2px;background:#CBD5E1;z-index:0;">
                            <div id="pwProgressFill" style="height:100%;width:0%;background:#003B95;transition:width .25s ease;"></div>
                        </div>
                        <?php foreach ([1 => 'Photos', 2 => 'Pricing', 3 => 'Description', 4 => 'A+ & FAQs'] as $sn => $sl): ?>
                            <button type="button" class="btn p-0 border-0 bg-transparent text-center position-relative pw-step-dot" data-pw-goto="<?= $sn ?>" style="z-index:1;min-width:62px;">
                                <span class="pw-circle d-inline-flex align-items-center justify-content-center rounded-circle fw-bold"
                                      style="width:26px;height:26px;font-size:0.75rem;background:#fff;border:2px solid <?= $sn === 1 ? '#003B95' : '#CBD5E1' ?>;color:<?= $sn === 1 ? '#003B95' : '#64748B' ?>;"><?= $sn ?></span>
                                <div class="pw-label mt-1" style="font-size:0.68rem;font-weight:<?= $sn === 1 ? '700' : '500' ?>;color:<?= $sn === 1 ? '#003B95' : '#64748B' ?>;"><?= $sl ?></div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- STEP 1: Product Photos & Videos -->
                <div class="pw-step-panel" data-pw-step="1">
                <!-- Unified Multi-Photo & Multi-Video Picker + Reorderable Gallery (First Section) -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="studio-label mb-0"><i class="bi bi-images"></i>Product Photos &amp; Videos</label>
                        <span class="text-muted" style="font-size:0.72rem;">Drag or use arrows to reorder · 1st photo = Cover</span>
                    </div>
                    <div class="photo-dropzone py-3" id="productDropzone">
                        <div id="drawerImgPlaceholder">
                            <i class="bi bi-cloud-arrow-up fs-2" style="color:var(--gv-blue);"></i>
                            <div class="fw-semibold small mt-1">Click or drop multiple photos &amp; videos here</div>
                            <div class="text-muted" style="font-size:0.74rem;">JPG, PNG, WebP (up to 5 MB) · MP4, WebM (up to 25 MB)</div>
                        </div>
                        <input type="file" name="media_files[]" id="drawerMediaFilesInput" class="d-none" accept="image/*,video/mp4,video/webm,video/ogg" multiple>
                    </div>

                    <!-- Paste Photo or Video URL directly into the gallery -->
                    <div class="input-group input-group-sm mt-2">
                        <input type="url" id="drawerAddMediaUrlInput" class="form-control" placeholder="Or paste photo / YouTube / MP4 link (https://...)">
                        <button type="button" class="btn btn-outline-primary fw-semibold" id="drawerAddMediaUrlBtn">
                            <i class="bi bi-plus-lg"></i> Add
                        </button>
                    </div>

                    <!-- Reorderable Media Thumbnails -->
                    <div id="unifiedMediaList" class="d-flex flex-wrap gap-2 mt-2"></div>
                    <input type="hidden" name="media_order" id="drawerMediaOrderInput" value="[]">
                    <div id="drawerDeleteMediaInputs"></div>
                </div>
                </div><!-- /STEP 1 -->

                <!-- STEP 2: Basics, Pricing, Stock & Variants -->
                <div class="pw-step-panel d-none" data-pw-step="2">
                <div class="mb-3">
                    <label class="studio-label"><i class="bi bi-tag-fill"></i>Product Name *</label>
                    <input type="text" name="name" id="drawerName" class="form-control" required placeholder="e.g. Minimalist Desk Lamp">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-folder-fill"></i>Category *</label>
                        <input type="text" name="category" id="drawerCategory" list="categoryList" class="form-control" required placeholder="Accessories">
                    </div>
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-box-seam-fill"></i>Stock Qty</label>
                        <input type="number" min="0" name="stock" id="drawerStock" class="form-control" value="15">
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-currency-rupee"></i>Real Price / MRP (₹) *</label>
                        <input type="number" step="0.01" min="0" name="real_price" id="drawerRealPrice" class="form-control" required placeholder="1999">
                    </div>
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-tag-fill"></i>Offer Price (₹)</label>
                        <input type="number" step="0.01" min="0" name="offer_price" id="drawerOfferPrice" class="form-control" placeholder="1499 (Optional)">
                    </div>
                </div>
                <div id="priceOfferPreview" class="small rounded-3 px-3 py-2 mb-3 d-none" style="background:#FFF6EC;border:1px dashed #FF7A00;color:#07193A;"></div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-stars"></i>Badge Label</label>
                        <input type="text" name="badge" id="drawerBadge" class="form-control" placeholder="New, Bestseller, -20%">
                    </div>
                    <div class="col-6">
                        <label class="studio-label"><i class="bi bi-palette-fill"></i>Badge Style</label>
                        <select name="badge_type" id="drawerBadgeType" class="form-select">
                            <option value="accent">Blue</option>
                            <option value="dark">Deep Indigo</option>
                            <option value="sale">Soft Pink</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3 p-3 rounded-3 border" style="background:#F8FAFF;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="studio-label mb-0"><i class="bi bi-sliders"></i>Product Options &amp; Variants</label>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2" id="optionPresetBar">
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Size" data-vals="S, M, L, XL">+ Size</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Color" data-vals="Black, White, Blue">+ Color</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Weight" data-vals="250g, 500g, 1kg">+ Weight</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Material" data-vals="Cotton, Linen, Leather">+ Material</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Storage" data-vals="64GB, 128GB, 256GB">+ Storage</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Pack Size" data-vals="Single, Pack of 2, Pack of 4">+ Pack</button>
                        <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0 small opt-preset-btn" data-name="Finish" data-vals="Matte, Glossy, Wood">+ Finish</button>
                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 small opt-preset-btn" data-name="" data-vals="">+ Custom</button>
                    </div>
                    <div id="drawerOptionsList" class="d-flex flex-column gap-2"></div>
                    <div class="form-text" style="font-size:0.71rem;">Separate choices with commas (e.g. <code>S, M, L, XL</code>). Works for any product type.</div>
                </div>

                <div class="mb-3 p-3 rounded-3 border" style="background:#FAFBFD;">
                    <label class="studio-label mb-2"><i class="bi bi-layout-wtf"></i>Storefront Showcase Placement</label>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_featured" id="drawerIsFeatured" value="1">
                        <label class="form-check-label small fw-semibold" for="drawerIsFeatured">Add to Featured Items section</label>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_new_arrival" id="drawerIsNewArrival" value="1">
                        <label class="form-check-label small fw-semibold" for="drawerIsNewArrival">Add to New Arrivals tab</label>
                    </div>
                </div>

                <div class="mb-3 p-3 rounded-3 border" style="background:#FFF9F2;border-color:#FED7AA !important;">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="send_push_notif" id="drawerSendPush" value="1" checked>
                        <label class="form-check-label small fw-bold" for="drawerSendPush">
                            <i class="bi bi-bell-fill me-1" style="color:#FF7A00;"></i>Push Notification to Subscribed Buyers
                        </label>
                    </div>
                    <input type="text" name="notif_title" id="drawerNotifTitle" class="form-control form-control-sm rounded-3 mb-2"
                           placeholder="Custom alert title (leave blank for auto title)">
                    <input type="text" name="notif_body" id="drawerNotifBody" class="form-control form-control-sm rounded-3"
                           placeholder="Custom alert message (leave blank for auto message)">
                    <div class="form-text" style="font-size:0.71rem;">New categories &amp; back-in-stock updates also trigger automatic buyer alerts.</div>
                </div>
                </div><!-- /STEP 2 -->

                <!-- STEP 3: Product Description -->
                <div class="pw-step-panel d-none" data-pw-step="3">
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <label class="studio-label mb-0"><i class="bi bi-card-text"></i>Description</label>
                        <div class="d-flex align-items-center gap-1">
                            <select id="descToneSelect" class="form-select form-select-sm rounded-pill" style="width:auto;font-size:0.75rem;padding-top:3px;padding-bottom:3px;" aria-label="Description style">
                                <option value="balanced">Balanced</option>
                                <option value="short">Short &amp; Crisp</option>
                                <option value="bullets">Key Highlights</option>
                                <option value="friendly">Warm &amp; Friendly</option>
                            </select>
                            <button type="button" id="autoGenDescBtn" class="btn btn-sm rounded-pill fw-semibold d-inline-flex align-items-center gap-1" style="background:#EEF4FF;color:#003B95;border:1px solid #BFD4FF;font-size:0.75rem;">
                                <i class="bi bi-pencil-square"></i><span>Auto-Generate</span>
                            </button>
                        </div>
                    </div>
                    <textarea name="description" id="drawerDescription" rows="5" class="form-control" placeholder="Tell buyers about materials, size, or what's included — or click Auto-Generate above!"></textarea>
                    <div id="descGenFeedback" class="form-text mt-1" style="font-size:0.73rem;">Tip: Enter a Product Name &amp; Category first, then click Auto-Generate. Click again for another variation.</div>
                </div>
                </div><!-- /STEP 3 -->

                <!-- STEP 4: Brochure Photos, Dynamic Sections & FAQs -->
                <div class="pw-step-panel d-none" data-pw-step="4">
                <!-- A+ Rich Product Content: Brochure Photos, Dynamic Accordion Sections & FAQs -->
                <input type="hidden" name="has_rich_content_fields" value="1">
                <div class="p-3 rounded-4 mb-3 border" style="background:#FAFBFD;">
                    <div class="fw-bold small mb-2"><i class="bi bi-images text-primary me-1"></i>Brochure / Infographic Photos (Below Description)</div>
                    <div id="drawerExistingBrochures" class="d-flex flex-wrap gap-2 mb-2"></div>
                    <input type="file" name="brochure_files[]" class="form-control form-control-sm" accept="image/*" multiple>
                    <div class="form-text" style="font-size:0.72rem;">Upload multiple brochure / A+ story images to display full-width below the product description.</div>

                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small"><i class="bi bi-list-nested text-primary me-1"></i>Expandable Detail Sections</span>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" onclick="addRichDetailSection()">+ Add Section</button>
                    </div>
                    <div id="drawerDetailSectionsWrap" class="d-flex flex-column gap-2"></div>

                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small"><i class="bi bi-question-circle text-primary me-1"></i>Frequently Asked Questions (FAQs)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" onclick="addRichFaqRow()">+ Add FAQ</button>
                    </div>
                    <div id="drawerFaqsWrap" class="d-flex flex-column gap-2"></div>
                </div>

                <script>
                function addRichDetailSection(title = '', content = '') {
                    const wrap = document.getElementById('drawerDetailSectionsWrap');
                    const div = document.createElement('div');
                    div.className = 'p-2 bg-white border rounded-3';
                    div.innerHTML = `<div class="d-flex gap-1 mb-1">
                        <input type="text" name="detail_section_titles[]" class="form-control form-control-sm" placeholder="Section Title (e.g. Specifications, Care, Ingredients)" value="${String(title).replace(/"/g,'&quot;')}">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.p-2').remove()">×</button>
                    </div>
                    <textarea name="detail_section_contents[]" rows="2" class="form-control form-control-sm" placeholder="Section details...">${String(content).replace(/</g,'&lt;')}</textarea>`;
                    wrap.appendChild(div);
                }
                function addRichFaqRow(q = '', a = '') {
                    const wrap = document.getElementById('drawerFaqsWrap');
                    const div = document.createElement('div');
                    div.className = 'p-2 bg-white border rounded-3';
                    div.innerHTML = `<div class="d-flex gap-1 mb-1">
                        <input type="text" name="faq_questions[]" class="form-control form-control-sm" placeholder="Question (e.g. How do I care for this item?)" value="${String(q).replace(/"/g,'&quot;')}">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.p-2').remove()">×</button>
                    </div>
                    <textarea name="faq_answers[]" rows="2" class="form-control form-control-sm" placeholder="Answer...">${String(a).replace(/</g,'&lt;')}</textarea>`;
                    wrap.appendChild(div);
                }
                </script>
                </div><!-- /STEP 4 -->

                <!-- Linear Wizard Navigation Footer -->
                <div class="d-flex justify-content-between align-items-center gap-2 pt-3 border-top mt-3">
                    <button type="button" class="btn btn-light border rounded-pill px-3 fw-semibold d-none" id="pwBackBtn">
                        <i class="bi bi-arrow-left me-1"></i>Back
                    </button>
                    <div class="ms-auto d-flex gap-2">
                        <button type="button" class="btn btn-gv-primary rounded-pill px-4 fw-semibold" id="pwNextBtn">
                            Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                        <button type="submit" class="btn btn-gv-primary rounded-pill px-4 fw-semibold d-none" id="drawerSubmitBtn">
                            <i class="bi bi-check2-circle me-1"></i>Publish Product
                        </button>
                    </div>
                </div>

                <script>
                (function () {
                    let currentStep = 1;
                    const totalSteps = 4;

                    function setWizardStep(step) {
                        currentStep = Math.max(1, Math.min(totalSteps, step));
                        document.querySelectorAll('.pw-step-panel').forEach(p => {
                            p.classList.toggle('d-none', Number(p.dataset.pwStep) !== currentStep);
                        });
                        const pct = ((currentStep - 1) / (totalSteps - 1)) * 100;
                        const fill = document.getElementById('pwProgressFill');
                        if (fill) fill.style.width = pct + '%';

                        document.querySelectorAll('.pw-step-dot').forEach(dot => {
                            const s = Number(dot.dataset.pwGoto);
                            const c = dot.querySelector('.pw-circle');
                            const l = dot.querySelector('.pw-label');
                            if (s < currentStep) {
                                c.innerHTML = '<i class="bi bi-check-lg"></i>';
                                c.style.background = '#16A34A';
                                c.style.borderColor = '#16A34A';
                                c.style.color = '#fff';
                                l.style.color = '#16A34A';
                                l.style.fontWeight = '600';
                            } else if (s === currentStep) {
                                c.textContent = String(s);
                                c.style.background = '#fff';
                                c.style.borderColor = '#003B95';
                                c.style.color = '#003B95';
                                l.style.color = '#003B95';
                                l.style.fontWeight = '700';
                            } else {
                                c.textContent = String(s);
                                c.style.background = '#fff';
                                c.style.borderColor = '#CBD5E1';
                                c.style.color = '#64748B';
                                l.style.color = '#64748B';
                                l.style.fontWeight = '500';
                            }
                        });

                        document.getElementById('pwBackBtn').classList.toggle('d-none', currentStep === 1);
                        document.getElementById('pwNextBtn').classList.toggle('d-none', currentStep === totalSteps);
                        document.getElementById('drawerSubmitBtn').classList.toggle('d-none', currentStep !== totalSteps);
                    }

                    document.getElementById('pwBackBtn')?.addEventListener('click', () => setWizardStep(currentStep - 1));
                    document.getElementById('pwNextBtn')?.addEventListener('click', () => {
                        if (currentStep === 2) {
                            const nameEl = document.getElementById('drawerName');
                            const catEl  = document.getElementById('drawerCategory');
                            if (nameEl && !nameEl.value.trim()) { nameEl.focus(); return; }
                            if (catEl && !catEl.value.trim()) { catEl.focus(); return; }
                        }
                        setWizardStep(currentStep + 1);
                    });
                    document.querySelectorAll('.pw-step-dot').forEach(dot => {
                        dot.addEventListener('click', () => setWizardStep(Number(dot.dataset.pwGoto)));
                    });
                    document.getElementById('productDrawer')?.addEventListener('show.bs.offcanvas', () => setWizardStep(1));
                })();
                </script>
            </form>
            </div>
        </div>
    </div>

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
    <script>
        // 1. Visual Business Profile Photo Pickers + Unsaved Changes Dock
        const storeForm = document.getElementById('storeEditorForm');
        const saveDock = document.getElementById('saveDock');
        const showSaveDock = () => saveDock && saveDock.classList.add('visible');

        if (storeForm) {
            storeForm.addEventListener('input', showSaveDock);
            storeForm.addEventListener('change', showSaveDock);
        }

        const bannerInput = document.getElementById('bannerFileInput');
        const bannerPreview = document.getElementById('bannerPreview');
        const logoInput = document.getElementById('logoFileInput');
        const logoPreview = document.getElementById('logoPreview');

        document.getElementById('changeBannerBtn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            bannerInput?.click();
        });
        document.getElementById('coverDropzone')?.addEventListener('click', () => bannerInput?.click());
        document.getElementById('logoDropzone')?.addEventListener('click', () => logoInput?.click());

        const bannerEmptyPrompt = document.getElementById('bannerEmptyPrompt');
        document.getElementById('removeBannerBtn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('removeBannerFlag').value = '1';
            bannerPreview.src = '';
            bannerPreview.classList.add('d-none');
            bannerEmptyPrompt?.classList.remove('d-none');
            showSaveDock();
        });

        function previewFile(input, imgEl, onDone) {
            input?.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    imgEl.src = ev.target.result;
                    if (onDone) onDone();
                };
                reader.readAsDataURL(file);
            });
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
// Automatic Dominant + Accent Color Extractor from Seller's Logo (HTML5 Canvas)
        function rgbToHex(r, g, b) {
            return '#' + [r, g, b].map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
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

        function extractColorsFromImage(imgEl) {
            const pInput = document.getElementById('themePrimaryInput');
            const aInput = document.getElementById('themeAccentInput');
            const hint   = document.getElementById('themeExtractHint');
            if (!imgEl || !pInput || !aInput) return;

            try {
                const canvas = document.createElement('canvas');
                const size = 64;
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(imgEl, 0, 0, size, size);
                const data = ctx.getImageData(0, 0, size, size).data;

                // Bucket vibrant pixels (skip transparent, near-white, near-black)
                const buckets = new Map();
                for (let i = 0; i < data.length; i += 4) {
                    const r = data[i], g = data[i + 1], b = data[i + 2], a = data[i + 3];
                    if (a < 140) continue;
                    const [h, s, l] = rgbToHsl(r, g, b);
                    if (l > 0.90 || l < 0.08 || s < 0.16) continue;

                    const key = `${Math.round(r / 24) * 24},${Math.round(g / 24) * 24},${Math.round(b / 24) * 24}`;
                    const entry = buckets.get(key) || { r: 0, g: 0, b: 0, w: 0, h, s, l };
                    const weight = 1 + s * 2.2;
                    entry.r += r * weight;
                    entry.g += g * weight;
                    entry.b += b * weight;
                    entry.w += weight;
                    buckets.set(key, entry);
                }

                const sorted = Array.from(buckets.values())
                    .map((e) => {
                        const r = e.r / e.w, g = e.g / e.w, b = e.b / e.w;
                        const [h, s, l] = rgbToHsl(r, g, b);
                        return { r, g, b, h, s, l, w: e.w, hex: rgbToHex(r, g, b) };
                    })
                    .sort((a, b) => b.w - a.w);

                if (sorted.length === 0) return;

                const primary = sorted[0];
                // Pick the highest-weight color with a distinct hue (>= 35 deg apart) as Accent
                let accent = sorted.find((c) => {
                    const diff = Math.abs(c.h - primary.h);
                    return Math.min(diff, 360 - diff) >= 35;
                });

                if (!accent) {
                    // Derive a complementary vibrant accent if the logo is monochrome
                    accent = sorted[1] || {
                        hex: rgbToHex(
                            Math.min(255, primary.r * 0.7 + 75),
                            Math.min(255, primary.g * 0.7 + 45),
                            Math.min(255, primary.b * 0.7 + 20)
                        )
                    };
                }

                primary.hex = brandSafe(primary.hex, 0.40);
 pInput.value = primary.hex;
                accent.hex = brandSafe(accent.hex, 0.58);
 aInput.value = accent.hex;
                if (hint) {
                    hint.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i>Auto-matched from logo: <strong>${primary.hex}</strong> &amp; <strong>${accent.hex}</strong> — click Save to apply!`;
                }
                showSaveDock();
            } catch (err) {
                console.warn('Logo color extraction skipped:', err);
            }
        }

        previewFile(bannerInput, bannerPreview, () => {
            document.getElementById('removeBannerFlag').value = '';
            bannerPreview.classList.remove('d-none');
            bannerEmptyPrompt?.classList.add('d-none');
            showSaveDock();
        });
        previewFile(logoInput, logoPreview, () => {
            document.getElementById('removeLogoFlag').value = '';
            const runExtract = () => extractColorsFromImage(logoPreview);
            if (logoPreview.complete && logoPreview.naturalWidth > 0) runExtract();
            else logoPreview.addEventListener('load', runExtract, { once: true });
            showSaveDock();
        });

        document.getElementById('extractLogoColorsBtn')?.addEventListener('click', () => {
            if (logoPreview && logoPreview.naturalWidth > 0) {
                extractColorsFromImage(logoPreview);
            }
        });

        // 2. Slide-Over Product Drawer (Add & Edit)
        const drawerEl = document.getElementById('productDrawer');
        const drawer = drawerEl ? new bootstrap.Offcanvas(drawerEl) : null;
        const dropzone = document.getElementById('productDropzone');
        const mediaFilesInput = document.getElementById('drawerMediaFilesInput');
        const unifiedMediaList = document.getElementById('unifiedMediaList');
        const mediaOrderInput = document.getElementById('drawerMediaOrderInput');
        const deleteMediaInputs = document.getElementById('drawerDeleteMediaInputs');
        const addMediaUrlInput = document.getElementById('drawerAddMediaUrlInput');
        const addMediaUrlBtn = document.getElementById('drawerAddMediaUrlBtn');

        // Unified state: array of { kind: 'existing'|'cover'|'upload'|'url', id?, path?, file?, previewUrl, media_type: 'image'|'video' }
        let unifiedMedia = [];
        let deletedMediaIds = [];
        let dragSrcIdx = null;

        function isVideoUrl(url) {
            return /(youtube\.com|youtu\.be|vimeo\.com|\.(mp4|webm|ogg)(\?|$))/i.test(url || '');
        }

        function syncMediaFormInputs() {
            const dt = new DataTransfer();
            let uploadCounter = 0;
            const manifest = unifiedMedia.map((item) => {
                if (item.kind === 'existing') {
                    return { kind: 'existing', id: item.id };
                }
                if (item.kind === 'cover') {
                    return { kind: 'cover', path: item.path };
                }
                if (item.kind === 'upload' && item.file) {
                    dt.items.add(item.file);
                    return { kind: 'upload', index: uploadCounter++ };
                }
                if (item.kind === 'url') {
                    return { kind: 'url', url: item.path, media_type: item.media_type };
                }
                return null;
            }).filter(Boolean);

            if (mediaFilesInput) mediaFilesInput.files = dt.files;
            if (mediaOrderInput) mediaOrderInput.value = JSON.stringify(manifest);

            if (deleteMediaInputs) {
                deleteMediaInputs.innerHTML = '';
                deletedMediaIds.forEach((id) => {
                    const hid = document.createElement('input');
                    hid.type = 'hidden';
                    hid.name = 'delete_media_ids[]';
                    hid.value = id;
                    deleteMediaInputs.appendChild(hid);
                });
            }
        }

        function renderUnifiedMedia() {
            if (!unifiedMediaList) return;
            unifiedMediaList.innerHTML = '';
            let coverAssigned = false;

            unifiedMedia.forEach((item, idx) => {
                const isCover = !coverAssigned && item.media_type === 'image';
                if (isCover) coverAssigned = true;

                const card = document.createElement('div');
                card.className = 'position-relative rounded-3 overflow-hidden border bg-dark';
                card.style.cssText = 'width:82px;height:96px;cursor:grab;user-select:none;';
                card.draggable = true;
                card.dataset.idx = idx;

                const thumb = document.createElement('div');
                thumb.style.cssText = 'width:100%;height:70px;position:relative;overflow:hidden;background:#0F172A;';
                if (item.media_type === 'video') {
                    thumb.innerHTML = '<div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-white" style="font-size:0.62rem;"><i class="bi bi-play-circle-fill fs-5 text-warning"></i><span>VIDEO</span></div>';
                } else {
                    thumb.innerHTML = `<img src="${item.previewUrl}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;pointer-events:none;">`;
                }

                if (isCover) {
                    const badge = document.createElement('span');
                    badge.className = 'badge position-absolute top-0 start-0';
                    badge.style.cssText = 'background:#003B95;color:#fff;font-size:0.58rem;border-radius:0 0 6px 0;padding:2px 5px;';
                    badge.textContent = 'Cover';
                    thumb.appendChild(badge);
                }

                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.className = 'btn btn-danger position-absolute top-0 end-0 p-0 d-flex align-items-center justify-content-center';
                rmBtn.style.cssText = 'width:20px;height:20px;font-size:0.72rem;border-radius:0 0 0 6px;';
                rmBtn.innerHTML = '&times;';
                rmBtn.title = 'Remove';
                rmBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (item.kind === 'existing' && item.id) {
                        deletedMediaIds.push(item.id);
                    }
                    unifiedMedia.splice(idx, 1);
                    renderUnifiedMedia();
                });
                thumb.appendChild(rmBtn);
                card.appendChild(thumb);

                const bar = document.createElement('div');
                bar.className = 'd-flex align-items-center justify-content-between bg-white px-1';
                bar.style.cssText = 'height:26px;border-top:1px solid #E2E8F0;';

                const leftBtn = document.createElement('button');
                leftBtn.type = 'button';
                leftBtn.className = 'btn btn-link p-0 text-dark text-decoration-none';
                leftBtn.style.cssText = 'font-size:0.78rem;line-height:1;';
                leftBtn.innerHTML = '<i class="bi bi-arrow-left-short"></i>';
                leftBtn.disabled = idx === 0;
                leftBtn.title = 'Move left';
                leftBtn.addEventListener('click', () => {
                    if (idx > 0) {
                        [unifiedMedia[idx - 1], unifiedMedia[idx]] = [unifiedMedia[idx], unifiedMedia[idx - 1]];
                        renderUnifiedMedia();
                    }
                });

                const posLbl = document.createElement('span');
                posLbl.className = 'text-muted fw-semibold';
                posLbl.style.fontSize = '0.64rem';
                posLbl.textContent = `#${idx + 1}`;

                const rightBtn = document.createElement('button');
                rightBtn.type = 'button';
                rightBtn.className = 'btn btn-link p-0 text-dark text-decoration-none';
                rightBtn.style.cssText = 'font-size:0.78rem;line-height:1;';
                rightBtn.innerHTML = '<i class="bi bi-arrow-right-short"></i>';
                rightBtn.disabled = idx === unifiedMedia.length - 1;
                rightBtn.title = 'Move right';
                rightBtn.addEventListener('click', () => {
                    if (idx < unifiedMedia.length - 1) {
                        [unifiedMedia[idx + 1], unifiedMedia[idx]] = [unifiedMedia[idx], unifiedMedia[idx + 1]];
                        renderUnifiedMedia();
                    }
                });

                bar.appendChild(leftBtn);
                bar.appendChild(posLbl);
                bar.appendChild(rightBtn);
                card.appendChild(bar);

                card.addEventListener('dragstart', (e) => {
                    dragSrcIdx = idx;
                    card.style.opacity = '0.45';
                    e.dataTransfer.effectAllowed = 'move';
                });
                card.addEventListener('dragend', () => {
                    card.style.opacity = '1';
                    dragSrcIdx = null;
                });
                card.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                });
                card.addEventListener('drop', (e) => {
                    e.preventDefault();
                    if (dragSrcIdx === null || dragSrcIdx === idx) return;
                    const [moved] = unifiedMedia.splice(dragSrcIdx, 1);
                    unifiedMedia.splice(idx, 0, moved);
                    renderUnifiedMedia();
                });

                unifiedMediaList.appendChild(card);
            });

            syncMediaFormInputs();
        }

        function appendPickedFiles(fileList) {
            Array.from(fileList || []).forEach((file) => {
                const isVid = file.type.startsWith('video/') || /\.(mp4|webm|ogg)$/i.test(file.name);
                if (isVid) {
                    unifiedMedia.push({ kind: 'upload', file, previewUrl: '', media_type: 'video' });
                    renderUnifiedMedia();
                } else {
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        unifiedMedia.push({ kind: 'upload', file, previewUrl: ev.target.result, media_type: 'image' });
                        renderUnifiedMedia();
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        function resetDrawerMediaUI(mediaArr, coverPath = '', coverPreviewUrl = '') {
            unifiedMedia = [];
            deletedMediaIds = [];
            if (addMediaUrlInput) addMediaUrlInput.value = '';
            const seenPaths = new Set();

            if (Array.isArray(mediaArr) && mediaArr.length > 0) {
                mediaArr.forEach((m) => {
                    seenPaths.add(m.media_path);
                    unifiedMedia.push({
                        kind: 'existing',
                        id: m.id,
                        path: m.media_path,
                        previewUrl: m.preview_url,
                        media_type: m.media_type === 'video' ? 'video' : 'image',
                    });
                });
            }

            if (coverPath && !seenPaths.has(coverPath)) {
                unifiedMedia.unshift({
                    kind: 'cover',
                    path: coverPath,
                    previewUrl: coverPreviewUrl || coverPath,
                    media_type: 'image',
                });
            }

            renderUnifiedMedia();
        }

        dropzone?.addEventListener('click', () => mediaFilesInput?.click());
        dropzone?.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone?.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files.length) {
                appendPickedFiles(e.dataTransfer.files);
            }
        });
        mediaFilesInput?.addEventListener('change', (e) => {
            if (e.target.files && e.target.files.length) {
                const picked = Array.from(e.target.files);
                appendPickedFiles(picked);
            }
        });
        addMediaUrlBtn?.addEventListener('click', () => {
            const url = (addMediaUrlInput?.value || '').trim();
            if (!/^https?:\/\//i.test(url)) return;
            unifiedMedia.push({
                kind: 'url',
                path: url,
                previewUrl: url,
                media_type: isVideoUrl(url) ? 'video' : 'image',
            });
            addMediaUrlInput.value = '';
            renderUnifiedMedia();
        });
        document.getElementById('productDrawerForm')?.addEventListener('submit', () => {
            syncMediaFormInputs();
        });

        const realPriceInput  = document.getElementById('drawerRealPrice');
        const offerPriceInput = document.getElementById('drawerOfferPrice');
        const pricePreviewEl  = document.getElementById('priceOfferPreview');

        function updatePricePreview() {
            const real = parseFloat(realPriceInput?.value || '');
            const offer = parseFloat(offerPriceInput?.value || '');
            if (!pricePreviewEl) return;
            if (!isNaN(real) && real > 0 && !isNaN(offer) && offer > 0 && offer < real) {
                const save = real - offer;
                const pct = Math.round((save / real) * 100);
                pricePreviewEl.innerHTML = `<strong>Storefront Preview:</strong> <span style="color:#003B95;font-weight:700;">₹${offer.toLocaleString('en-IN')}</span> <span class="text-muted text-decoration-line-through ms-1">₹${real.toLocaleString('en-IN')}</span> <span class="badge rounded-pill ms-1" style="background:#FF7A00;color:#fff;">${pct}% OFF · Save ₹${save.toLocaleString('en-IN')}</span>`;
                pricePreviewEl.classList.remove('d-none');
            } else {
                pricePreviewEl.classList.add('d-none');
            }
        }
        realPriceInput?.addEventListener('input', updatePricePreview);
        offerPriceInput?.addEventListener('input', updatePricePreview);

        const drawerOptionsList = document.getElementById('drawerOptionsList');
        function addOptionRow(name = '', values = '') {
            if (!drawerOptionsList) return;
            const row = document.createElement('div');
            row.className = 'd-flex gap-1 align-items-center option-row';
            row.innerHTML = `
                <input type="text" name="option_names[]" class="form-control form-control-sm rounded-3" style="max-width: 112px;" placeholder="e.g. Size" value="${String(name).replace(/"/g, '&quot;')}">
                <input type="text" name="option_values[]" class="form-control form-control-sm rounded-3 flex-grow-1" placeholder="S, M, L, XL" value="${String(values).replace(/"/g, '&quot;')}">
                <button type="button" class="btn btn-sm btn-outline-danger rounded-circle flex-shrink-0" style="width:28px;height:28px;padding:0;" title="Remove">&times;</button>
            `;
            row.querySelector('button').addEventListener('click', () => row.remove());
            drawerOptionsList.appendChild(row);
        }
        document.querySelectorAll('.opt-preset-btn').forEach((btn) => {
            btn.addEventListener('click', () => addOptionRow(btn.dataset.name || '', btn.dataset.vals || ''));
        });

        function openAddDrawer() {
            document.getElementById('productDrawerTitle').textContent = 'Add New Product';
            document.getElementById('drawerSubmitBtn').innerHTML = '<i class="bi bi-plus-lg me-1"></i>Publish Product';
            document.getElementById('productDrawerForm').reset();
            document.getElementById('drawerProductId').value = '0';
            document.getElementById('drawerIsFeatured').checked = false;
            document.getElementById('drawerIsNewArrival').checked = true;
            if (drawerOptionsList) drawerOptionsList.innerHTML = '';
            resetDrawerMediaUI([], '', '');
            updatePricePreview();
            resetDescGenUI();
            drawer?.show();
        }

        document.getElementById('openAddProductBtn')?.addEventListener('click', openAddDrawer);
        document.getElementById('addProductTile')?.addEventListener('click', openAddDrawer);

        document.querySelectorAll('.edit-product-trigger').forEach((btn) => {
            btn.addEventListener('click', () => {
                const p = JSON.parse(btn.dataset.product);
                document.getElementById('productDrawerTitle').textContent = 'Edit Product';
                document.getElementById('drawerSubmitBtn').innerHTML = '<i class="bi bi-check2-circle me-1"></i>Save Product Changes';
                document.getElementById('drawerProductId').value = p.id;
                document.getElementById('drawerName').value = p.name;
                document.getElementById('drawerCategory').value = p.category;
                const hasOffer = p.original_price !== null && Number(p.original_price) > Number(p.price);
                realPriceInput.value = hasOffer ? p.original_price : p.price;
                offerPriceInput.value = hasOffer ? p.price : '';
                document.getElementById('drawerStock').value = p.stock;
                document.getElementById('drawerIsFeatured').checked = Boolean(p.is_featured);
                document.getElementById('drawerIsNewArrival').checked = Boolean(p.is_new_arrival);
                if (drawerOptionsList) {
                    drawerOptionsList.innerHTML = '';
                    if (Array.isArray(p.options)) {
                        p.options.forEach((o) => {
                            if (o && o.name && Array.isArray(o.values)) {
                                addOptionRow(o.name, o.values.join(', '));
                            }
                        });
                    }
                }
                document.getElementById('drawerBadge').value = p.badge ?? '';
                document.getElementById('drawerBadgeType').value = p.badge_type || 'accent';
                document.getElementById('drawerDescription').value = p.description ?? '';
                resetDrawerMediaUI(Array.isArray(p.media) ? p.media : [], p.image_path || '', p.preview_url || '');
                updatePricePreview();
                resetDescGenUI();
                drawer?.show();
            });
        });

        // 2b. Smart Category-Aware Auto-Generate Product Description
        const STORE_DESC_CTX = {
            name: <?= json_encode($vendor['name'] ?? 'our store') ?>,
            shipping: <?= json_encode(trim((string)($vendor['shipping_note'] ?? ''))) ?>,
            returns: <?= json_encode(trim((string)($vendor['return_policy'] ?? ''))) ?>
        };
        const autoGenDescBtn   = document.getElementById('autoGenDescBtn');
        const descToneSelect   = document.getElementById('descToneSelect');
        const drawerDescEl     = document.getElementById('drawerDescription');
        const descGenFeedback  = document.getElementById('descGenFeedback');
        const DEFAULT_DESC_TIP = 'Tip: Enter a Product Name & Category first, then click Auto-Generate. Click again for another variation.';
        let descGenVariantIdx  = 0;

        function resetDescGenUI() {
            descGenVariantIdx = 0;
            if (autoGenDescBtn) {
                autoGenDescBtn.innerHTML = '<i class="bi bi-pencil-square"></i><span>Auto-Generate</span>';
            }
            if (descGenFeedback) {
                descGenFeedback.textContent = DEFAULT_DESC_TIP;
                descGenFeedback.style.color = '';
            }
        }

        function detectProductFamily(name, category) {
            const hay = `${name} ${category}`.toLowerCase();
            if (/\b(hoodie|tee|t-shirt|shirt|jacket|dress|kurta|saree|jeans|pant|trouser|denim|sweater|wear|clothing|apparel|fashion|fleece|sweatshirt|cap|beanie)\b/.test(hay)) return 'apparel';
            if (/\b(shoe|sneaker|boot|sandal|loafer|slipper|heel|footwear|runner|slide)\b/.test(hay)) return 'footwear';
            if (/\b(coffee|tea|roast|bean|spice|honey|snack|cake|bakery|chocolate|cookie|jam|pickle|food|drink|beverage|organic|matcha|brew)\b/.test(hay)) return 'food';
            if (/\b(headphone|earbud|speaker|charger|cable|watch|laptop|phone|gadget|tech|lamp|mouse|keyboard|camera|audio|powerbank|electronic)\b/.test(hay)) return 'electronics';
            if (/\b(desk|chair|table|mug|cup|ceramic|vase|cushion|pillow|bedsheet|towel|decor|kitchen|home|workspace|candle|organizer|planter|rug)\b/.test(hay)) return 'home';
            if (/\b(serum|cream|oil|soap|perfume|fragrance|lipstick|skincare|hair|beauty|wellness|lotion|balm|cleanser)\b/.test(hay)) return 'beauty';
            if (/\b(bag|backpack|tote|wallet|purse|pouch|belt|jewelry|ring|necklace|bracelet|sunglasses|accessor)\b/.test(hay)) return 'bags';
            return 'general';
        }

        function collectDrawerOptions() {
            if (!drawerOptionsList) return [];
            const opts = [];
            drawerOptionsList.querySelectorAll('.option-row').forEach((row) => {
                const n = row.querySelector('input[name="option_names[]"]')?.value.trim() || '';
                const v = row.querySelector('input[name="option_values[]"]')?.value.trim() || '';
                if (n && v) {
                    const cleanVals = v.split(',').map((s) => s.trim()).filter(Boolean);
                    if (cleanVals.length) opts.push({ name: n, values: cleanVals });
                }
            });
            return opts;
        }

        function formatOptionPhrase(opts) {
            if (!opts.length) return '';
            const parts = opts.map((o) => `${o.name} (${o.values.join(', ')})`);
            if (parts.length === 1) return parts[0];
            return `${parts.slice(0, -1).join(', ')} and ${parts[parts.length - 1]}`;
        }

        function buildProductDescription(variantIdx) {
            const nameEl = document.getElementById('drawerName');
            const name = (nameEl?.value || '').trim();
            const category = (document.getElementById('drawerCategory')?.value || '').trim();
            const badge = (document.getElementById('drawerBadge')?.value || '').trim();
            const stockRaw = document.getElementById('drawerStock')?.value || '';
            const stock = parseInt(stockRaw, 10);
            const realPrice = parseFloat(realPriceInput?.value || '');
            const offerPrice = parseFloat(offerPriceInput?.value || '');
            const tone = descToneSelect?.value || 'balanced';
            const opts = collectDrawerOptions();
            const optPhrase = formatOptionPhrase(opts);
            const storeName = STORE_DESC_CTX.name || 'our store';
            const family = detectProductFamily(name, category);

            const hasOffer = !isNaN(realPrice) && realPrice > 0 && !isNaN(offerPrice) && offerPrice > 0 && offerPrice < realPrice;
            const saveAmt = hasOffer ? Math.round(realPrice - offerPrice) : 0;
            const savePct = hasOffer ? Math.round(((realPrice - offerPrice) / realPrice) * 100) : 0;
            const cleanBadge = badge && !/^-\d+%$/i.test(badge) ? badge : '';

            const familyCopy = {
                apparel: {
                    hooks: [
                        `Designed for all-day comfort and effortless layering, ${name} brings together breathable feel and clean everyday styling.`,
                        `Upgrade your rotation with ${name} — crafted for a relaxed, flattering drape that transitions smoothly from casual days to evenings out.`,
                        `Thoughtfully tailored for daily wear, ${name} pairs soft-touch fabric with durable stitching that holds its shape wash after wash.`
                    ],
                    details: [
                        `Finished with neat seams and a comfortable fit that pairs effortlessly with your wardrobe staples.`,
                        `Lightweight yet structured enough for year-round wear without sacrificing comfort.`,
                        `Made to stay soft, colorfast, and easy to care for in your everyday routine.`
                    ],
                    bulletPerks: [
                        `Soft, breathable fabric engineered for comfortable all-day wear`,
                        `Reinforced stitching and neat finishing built to last`
                    ]
                },
                footwear: {
                    hooks: [
                        `Step into reliable cushioning and versatile style with ${name}, built to keep your feet comfortable from morning to night.`,
                        `Made for movement and clean everyday outfits, ${name} balances supportive soles with a sleek, modern silhouette.`,
                        `${name} combines steady traction, cushioned support, and lightweight construction for effortless daily miles.`
                    ],
                    details: [
                        `Features a supportive footbed and grippy outsole designed for confident indoor and outdoor traction.`,
                        `Breathable upper lining helps reduce fatigue during long commutes or weekend outings.`,
                        `Easy to pair with casual wear, denim, or travel outfits.`
                    ],
                    bulletPerks: [
                        `Cushioned insole and supportive arch for all-day comfort`,
                        `Durable, high-traction outsole suited for everyday surfaces`
                    ]
                },
                food: {
                    hooks: [
                        `Freshly packed for rich aroma and authentic flavor, ${name} brings small-batch quality straight to your kitchen.`,
                        `Sourced with care and sealed for freshness, ${name} delivers balanced taste in every serving.`,
                        `Treat your pantry to ${name} — crafted in clean batches to preserve natural flavor, aroma, and texture.`
                    ],
                    details: [
                        `Hygienically packed to lock in freshness from our kitchen to yours, with no unnecessary fillers.`,
                        `Ideal for daily enjoyment, sharing with family, or gifting to fellow flavor lovers.`,
                        `Easy to prepare and store in a cool, dry place for lasting freshness.`
                    ],
                    bulletPerks: [
                        `Carefully sourced ingredients packed fresh for rich aroma and taste`,
                        `Sealed, food-safe packaging to preserve freshness until the last serving`
                    ]
                },
                electronics: {
                    hooks: [
                        `Built for dependable everyday performance, ${name} combines practical features with a clean, compact form factor.`,
                        `Simplify your daily setup with ${name} — engineered for smooth operation, sturdy build quality, and clutter-free convenience.`,
                        `${name} delivers reliable performance right out of the box, making it a smart pick for work, home, or travel.`
                    ],
                    details: [
                        `Tested for consistent performance and designed with user-friendly controls that anyone can set up in minutes.`,
                        `Durable outer casing protects internal components during daily commutes and desk use.`,
                        `A practical upgrade backed by attentive support from ${storeName}.`
                    ],
                    bulletPerks: [
                        `Plug-and-play simplicity paired with dependable everyday performance`,
                        `Sturdy, compact build made for home desks and travel kits alike`
                    ]
                },
                home: {
                    hooks: [
                        `Bring warmth and everyday function into your space with ${name}, crafted to blend seamlessly into modern interiors.`,
                        `Designed to make your daily space feel more organized and inviting, ${name} pairs clean aesthetics with durable utility.`,
                        `${name} adds a refined, practical touch to any room or desk while standing up to regular everyday use.`
                    ],
                    details: [
                        `Crafted with attention to finish and proportion so it looks great on display and works hard every day.`,
                        `Easy to wipe clean and maintain, making it suitable for busy homes and workspaces.`,
                        `A thoughtful choice for refreshing your own space or gifting for housewarmings.`
                    ],
                    bulletPerks: [
                        `Clean, versatile aesthetic that complements modern home and desk setups`,
                        `Durable materials designed for long-lasting daily utility`
                    ]
                },
                beauty: {
                    hooks: [
                        `Crafted for gentle, effective daily care, ${name} helps keep your routine simple, refreshing, and dependable.`,
                        `Elevate your self-care ritual with ${name}, formulated for a smooth application and pleasant everyday finish.`,
                        `Made with mindful care, ${name} offers a lightweight, non-fussy addition to your daily grooming or skincare lineup.`
                    ],
                    details: [
                        `Designed for comfortable everyday application without feeling heavy or sticky.`,
                        `Packed in travel-friendly packaging that fits neatly on your vanity or in your daily carry bag.`,
                        `Suitable for gifting or upgrading your personal care essentials.`
                    ],
                    bulletPerks: [
                        `Gentle, easy-to-apply formula suited for regular daily routines`,
                        `Leak-resistant, travel-ready packaging for home or on-the-go use`
                    ]
                },
                bags: {
                    hooks: [
                        `Built to carry your daily essentials with ease, ${name} blends organized storage with a clean, timeless look.`,
                        `Whether heading to work, campus, or a weekend trip, ${name} keeps everything neatly within reach without bulk.`,
                        `${name} pairs sturdy hardware and thoughtful finishing with everyday versatility you can count on.`
                    ],
                    details: [
                        `Crafted with durable stitching and smooth closures for reliable day-in, day-out carry.`,
                        `Lightweight profile makes it comfortable to carry while still holding your everyday must-haves.`,
                        `Pairs effortlessly with both casual and smart outfits.`
                    ],
                    bulletPerks: [
                        `Smart, everyday organization with sturdy stitching and smooth hardware`,
                        `Lightweight yet durable construction for daily commutes or weekend carry`
                    ]
                },
                general: {
                    hooks: [
                        `Meet ${name} — thoughtfully put together by ${storeName} for reliable everyday quality and great value.`,
                        `Designed for practical daily use, ${name} delivers clean finishing, dependable durability, and a fuss-free experience.`,
                        `${name}${category ? ` from our ${category} collection` : ''} brings dependable craftsmanship and everyday convenience together in one essential pick.`
                    ],
                    details: [
                        `Carefully inspected before dispatch so it arrives ready to use or gift right out of the box.`,
                        `Made with quality materials chosen to hold up well under regular use.`,
                        `A versatile, reliable choice backed by responsive customer support from ${storeName}.`
                    ],
                    bulletPerks: [
                        `Reliable build and clean finishing checked prior to dispatch`,
                        `Practical everyday design suited for personal use or gifting`
                    ]
                }
            };

            const bank = familyCopy[family] || familyCopy.general;
            const hook = bank.hooks[variantIdx % bank.hooks.length];
            const detail = bank.details[(variantIdx + 1) % bank.details.length];
            const badgeLine = cleanBadge ? `Highlighted as a ${cleanBadge} pick at ${storeName}. ` : '';
            const optSentence = optPhrase ? `Available options: ${optPhrase}. ` : '';
            const offerSentence = hasOffer
                ? `Special offer: get it now for ₹${offerPrice.toLocaleString('en-IN')} instead of ₹${realPrice.toLocaleString('en-IN')} (${savePct}% off — save ₹${saveAmt.toLocaleString('en-IN')}). `
                : '';
            const stockSentence = !isNaN(stock) && stock > 0 && stock <= 8
                ? `Limited stock available (${stock} left). `
                : '';
            const assuranceParts = [STORE_DESC_CTX.shipping, STORE_DESC_CTX.returns].filter(Boolean);
            const assuranceLine = assuranceParts.length
                ? assuranceParts.join(' · ') + '.'
                : `Dispatched with care by ${storeName}.`;

            if (tone === 'short') {
                const shortCore = [hook, optSentence.trim(), offerSentence.trim() || detail].filter(Boolean).join(' ');
                return shortCore.trim();
            }

            if (tone === 'bullets') {
                const bullets = [
                    `• ${bank.bulletPerks[0]}`,
                    `• ${bank.bulletPerks[1]}`
                ];
                if (category) bullets.push(`• Category: ${category}${cleanBadge ? ` (${cleanBadge})` : ''}`);
                if (optPhrase) bullets.push(`• Available choices: ${optPhrase}`);
                if (hasOffer) {
                    bullets.push(`• Offer price: ₹${offerPrice.toLocaleString('en-IN')} (MRP ₹${realPrice.toLocaleString('en-IN')} — Save ${savePct}%)`);
                }
                bullets.push(`• ${assuranceLine}`);
                return `${hook}\n\n${bullets.join('\n')}`;
            }

            if (tone === 'friendly') {
                const opener = [
                    `Looking for a dependable ${category ? category.toLowerCase() + ' find' : 'everyday essential'}? You'll love ${name} from ${storeName}!`,
                    `Say hello to ${name} — one of our favorite${category ? ' ' + category.toLowerCase() : ''} picks designed to make your day easier.`,
                    `We picked ${name} for shoppers who appreciate quality that feels great from day one.`
                ][variantIdx % 3];
                const body = `${detail} ${optSentence}${stockSentence}`.trim();
                const closer = `${offerSentence}${assuranceLine}`.trim();
                return [opener, body, closer].filter(Boolean).join('\n\n');
            }

            // Default: 'balanced'
            const para1 = `${badgeLine}${hook}`.trim();
            const para2 = [detail, optSentence.trim(), offerSentence.trim(), stockSentence.trim(), assuranceLine].filter(Boolean).join(' ');
            return `${para1}\n\n${para2}`.trim();
        }

        autoGenDescBtn?.addEventListener('click', () => {
            const nameEl = document.getElementById('drawerName');
            const name = (nameEl?.value || '').trim();
            if (!name) {
                nameEl?.focus();
                if (descGenFeedback) {
                    descGenFeedback.textContent = 'Please enter a Product Name first so we can write a matching description.';
                    descGenFeedback.style.color = '#D97706';
                }
                return;
            }
            const generated = buildProductDescription(descGenVariantIdx);
            if (drawerDescEl) {
                drawerDescEl.value = generated;
                drawerDescEl.focus();
            }
            descGenVariantIdx += 1;
            autoGenDescBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i><span>Try Another</span>';
            if (descGenFeedback) {
                descGenFeedback.textContent = 'Description generated — feel free to tweak any details before saving.';
                descGenFeedback.style.color = '#0F766E';
            }
        });

        descToneSelect?.addEventListener('change', () => {
            const name = (document.getElementById('drawerName')?.value || '').trim();
            if (name && descGenVariantIdx > 0 && drawerDescEl) {
                drawerDescEl.value = buildProductDescription(descGenVariantIdx - 1);
            }
        });

        // 3. Products Grid Search & Category Filter
        let activeCat = 'All';
        let query = '';
        function filterAdminProducts() {
            document.querySelectorAll('.admin-prod-col').forEach((col) => {
                const matchCat = activeCat === 'All' || col.dataset.cat === activeCat;
                const matchQ = !query || col.dataset.name.includes(query);
                col.classList.toggle('d-none', !(matchCat && matchQ));
            });
        }
        document.querySelectorAll('.filter-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                document.querySelectorAll('.filter-chip').forEach((c) => c.classList.remove('active'));
                chip.classList.add('active');
                activeCat = chip.dataset.cat;
                filterAdminProducts();
            });
        });
        document.getElementById('adminProductSearch')?.addEventListener('input', (e) => {
            query = e.target.value.trim().toLowerCase();
            filterAdminProducts();
        });

        // 4. Drag & Drop Storefront Layout Builder (Offers Banner Placement)
        const sortableList = document.getElementById('layoutSortableList');
        const layoutOrderInput = document.getElementById('layoutOrderInput');
        let draggedBlock = null;

        function syncLayoutOrderInput() {
            if (!sortableList || !layoutOrderInput) return;
            const keys = Array.from(sortableList.querySelectorAll('.layout-drag-item')).map((el) => el.dataset.block);
            layoutOrderInput.value = keys.join(',');
            showSaveDock();
        }

        if (sortableList) {
            sortableList.querySelectorAll('.layout-drag-item').forEach((item) => {
                item.addEventListener('dragstart', () => {
                    draggedBlock = item;
                    item.style.opacity = '0.5';
                });
                item.addEventListener('dragend', () => {
                    item.style.opacity = '1';
                    draggedBlock = null;
                    syncLayoutOrderInput();
                });
                item.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    if (!draggedBlock || draggedBlock === item) return;
                    const rect = item.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > (rect.height / 2);
                    if (after) {
                        item.parentNode.insertBefore(draggedBlock, item.nextSibling);
                    } else {
                        item.parentNode.insertBefore(draggedBlock, item);
                    }
                });
                item.querySelector('.move-block-up')?.addEventListener('click', () => {
                    if (item.previousElementSibling) {
                        sortableList.insertBefore(item, item.previousElementSibling);
                        syncLayoutOrderInput();
                    }
                });
                item.querySelector('.move-block-down')?.addEventListener('click', () => {
                    if (item.nextElementSibling) {
                        sortableList.insertBefore(item.nextElementSibling, item);
                        syncLayoutOrderInput();
                    }
                });
            });
        }
    </script>

    <!-- SHAREABLE MARKETING QR CODE MODAL (Unique Per Seller) -->
    <div class="modal fade" id="storeQrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold mb-0"><i class="bi bi-qr-code-scan text-primary me-2"></i>Your Store Marketing QR</h5>
                        <div class="small text-muted">Scan to open <?= h($vendor['name']) ?> directly</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center pt-3">
                    <div class="p-4 rounded-4 border d-inline-block mb-3 bg-white shadow-sm">
                        <div id="sellerQrCodeBox" class="d-flex justify-content-center"></div>
                        <div class="fw-bold small mt-3 text-dark"><?= h($vendor['name']) ?></div>
                        <div class="font-monospace text-primary" style="font-size:0.75rem;"><?= h($vendor['subdomain']) ?>.com</div>
                    </div>

                    <div class="input-group input-group-sm mb-3">
                        <input type="text" id="shareStoreUrlInput" class="form-control rounded-start-pill px-3 bg-light font-monospace" readonly value="<?= h($shareStoreUrl) ?>">
                        <button type="button" id="copyStoreUrlBtn" class="btn btn-outline-primary rounded-end-pill px-3 fw-semibold">
                            <i class="bi bi-clipboard me-1"></i>Copy
                        </button>
                    </div>

                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <button type="button" id="downloadQrPosterBtn" class="btn btn-gv-primary px-4">
                            <i class="bi bi-download me-1"></i>Download Printable QR Poster (PNG)
                        </button>
                        <a href="https://wa.me/?text=<?= urlencode('Shop online at ' . $vendor['name'] . ': ' . $shareStoreUrl) ?>"
                           target="_blank" rel="noopener" class="btn btn-success rounded-pill px-3 fw-semibold">
                            <i class="bi bi-whatsapp me-1"></i>Share on WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const storeUrl   = <?= json_encode($shareStoreUrl, JSON_UNESCAPED_SLASHES) ?>;
            const storeName  = <?= json_encode($vendor['name'] ?? 'My Store') ?>;
            const storeSub   = <?= json_encode(($vendor['subdomain'] ?? 'store') . '.com') ?>;
            const brandColor = <?= json_encode($vendor['theme_primary'] ?: '#003B95') ?>;
            const qrBox      = document.getElementById('sellerQrCodeBox');
            let qrGenerated  = false;

            document.getElementById('storeQrModal')?.addEventListener('shown.bs.modal', () => {
                if (qrGenerated || !qrBox || typeof QRCode === 'undefined') return;
                qrBox.innerHTML = '';
                new QRCode(qrBox, {
                    text: storeUrl,
                    width: 210,
                    height: 210,
                    colorDark: '#07193A',
                    colorLight: '#FFFFFF',
                    correctLevel: QRCode.CorrectLevel.H,
                });
                qrGenerated = true;
            });

            document.getElementById('copyStoreUrlBtn')?.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(storeUrl);
                    this.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
                    setTimeout(() => { this.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy'; }, 1600);
                } catch {
                    document.getElementById('shareStoreUrlInput')?.select();
                    document.execCommand('copy');
                }
            });

            document.getElementById('downloadQrPosterBtn')?.addEventListener('click', () => {
                const qrCanvas = qrBox?.querySelector('canvas');
                const qrImg    = qrBox?.querySelector('img');
                const srcEl    = qrCanvas || qrImg;
                if (!srcEl) return;

                const poster = document.createElement('canvas');
                poster.width = 760;
                poster.height = 960;
                const ctx = poster.getContext('2d');

                // Crisp printable marketing poster background
                ctx.fillStyle = '#F4F7FC';
                ctx.fillRect(0, 0, poster.width, poster.height);

                // Top brand header band
                ctx.fillStyle = brandColor;
                ctx.fillRect(0, 0, poster.width, 190);

                ctx.fillStyle = '#FFFFFF';
                ctx.font = 'bold 42px "Plus Jakarta Sans", Arial, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(storeName, poster.width / 2, 100);

                ctx.font = '600 22px Inter, Arial, sans-serif';
                ctx.fillStyle = 'rgba(255,255,255,0.88)';
                ctx.fillText('SCAN TO SHOP OUR ONLINE STORE', poster.width / 2, 148);

                // White QR frame card
                ctx.fillStyle = '#FFFFFF';
                ctx.beginPath();
                ctx.roundRect(130, 235, 500, 500, 32);
                ctx.fill();
                ctx.strokeStyle = '#DCE5F4';
                ctx.lineWidth = 4;
                ctx.stroke();

                ctx.drawImage(srcEl, 180, 285, 400, 400);

                // Footer store link & Kartiora badge
                ctx.fillStyle = '#07193A';
                ctx.font = 'bold 28px monospace';
                ctx.fillText(storeSub, poster.width / 2, 815);

                ctx.fillStyle = '#64748B';
                ctx.font = '500 20px Inter, Arial, sans-serif';
                ctx.fillText('Powered by Kartiora Multi-Vendor Platform', poster.width / 2, 875);

                const link = document.createElement('a');
                link.download = (<?= json_encode($vendor['subdomain'] ?? 'store') ?>) + '-qr-poster.png';
                link.href = poster.toDataURL('image/png');
                link.click();
            });
        })();
    </script>
    <!-- Plan Feature Upgrade Modal -->
    <?php
        $__upgradePromptsMap = [
            'loyalty'       => \App\Services\PlanCatalogService::buildUpgradePrompt('loyalty', $vendorTier ?? 'starter'),
            'marketing'     => \App\Services\PlanCatalogService::buildUpgradePrompt('marketing', $vendorTier ?? 'starter'),
            'product_limit' => \App\Services\PlanCatalogService::buildUpgradePrompt('product_limit', $vendorTier ?? 'starter'),
            'staff_limit'   => \App\Services\PlanCatalogService::buildUpgradePrompt('staff_limit', $vendorTier ?? 'starter'),
            'analytics'     => \App\Services\PlanCatalogService::buildUpgradePrompt('analytics', $vendorTier ?? 'starter'),
        ];
    ?>
    <div class="modal fade" id="upgradeFeatureModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius:22px;overflow:hidden;">
                <div class="modal-body p-4 text-center">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                         style="width:58px;height:58px;border-radius:16px;background:#FFF7ED;color:#EA580C;font-size:1.6rem;">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2" id="ufmTitle">Upgrade Required</h5>
                    <p class="small text-muted mb-3" id="ufmDesc">This feature requires a higher subscription plan.</p>
                    <div class="d-flex justify-content-center align-items-center gap-2 mb-4 small">
                        <span class="badge rounded-pill bg-light text-secondary border px-3 py-2" id="ufmCurrent"><?= h($vendorPlan['label'] ?? 'Explorer') ?></span>
                        <i class="bi bi-arrow-right text-muted"></i>
                        <span class="badge rounded-pill px-3 py-2 fw-bold" style="background:#133984;color:#fff;" id="ufmRequired">Ultimate · ₹2,999/mo</span>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="/admin/upgrade" id="ufmUpgradeBtn" class="btn rounded-pill py-2 fw-bold text-white" style="background:linear-gradient(135deg,#FF9142,#E0600C);border:0;">
                            Upgrade Plan <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <button type="button" class="btn btn-light rounded-pill py-2 small fw-semibold text-secondary" data-bs-dismiss="modal">Maybe Later</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        (function () {
            const prompts = <?= json_encode($__upgradePromptsMap) ?>;
            const autoPrompt = <?= json_encode($upgradePrompt ?? null) ?>;
            const modalEl = document.getElementById('upgradeFeatureModal');
            if (!modalEl || typeof bootstrap === 'undefined') return;
            const modal = new bootstrap.Modal(modalEl);

            function showUpgradePrompt(p) {
                if (!p) return;
                document.getElementById('ufmTitle').textContent = p.title;
                document.getElementById('ufmDesc').textContent = p.description;
                document.getElementById('ufmCurrent').textContent = p.current_label;
                document.getElementById('ufmRequired').textContent = p.required_label + ' · ₹' + p.required_price + '/mo';
                const btn = document.getElementById('ufmUpgradeBtn');
                btn.href = p.upgrade_url;
                btn.innerHTML = 'Upgrade to ' + p.required_label + ' <i class="bi bi-arrow-right ms-1"></i>';
                modal.show();
            }

            document.querySelectorAll('.js-locked-feature').forEach(el => {
                el.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const key = el.dataset.feature;
                    showUpgradePrompt(prompts[key] || prompts.loyalty);
                });
            });

            if (autoPrompt && autoPrompt.title) {
                showUpgradePrompt(autoPrompt);
            }
        })();
    </script>

    <?php if (empty($isAdminDemo)): ?>
        @include('partials.change-password-otp-modal', [
            'modalId'      => 'sellerChangePwdModal',
            'sendUrl'      => '/admin/security/password-otp/send',
            'verifyUrl'    => '/admin/security/password-otp/verify-change',
            'accountEmail' => (!empty($isSellerStaff) && !empty($sellerStaff->email)) ? $sellerStaff->email : ($vendor['owner_email'] ?? $vendor['contact_email'] ?? ''),
        ])
        <script src="/assets/js/live-sync.js?v=1" data-live-sync="seller"></script>
    <?php endif; ?>
</body>
</html>
