<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Pricing Plans — Kartiora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/auth.css" rel="stylesheet">

    <style>
        .pricing-card {
            background: #fff;
            border: 1.5px solid #DCE5F4;
            border-radius: 26px;
            padding: 2rem 1.75rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 28px rgba(0, 59, 149, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 44px rgba(0, 59, 149, 0.12);
        }
        .pricing-card.featured {
            border: 2px solid #FF7A00;
            background:
                radial-gradient(circle at 90% 8%, rgba(255, 122, 0, 0.10) 0%, transparent 45%),
                #FFFFFF;
            box-shadow: 0 22px 50px rgba(255, 122, 0, 0.14);
        }
        .plan-price {
            font-size: 2.4rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: #003B95;
            line-height: 1;
        }
        .billing-toggle {
            background: #fff;
            border: 1px solid #DCE5F4;
            border-radius: 999px;
            padding: 0.28rem;
            display: inline-flex;
            gap: 0.25rem;
            box-shadow: 0 6px 18px rgba(0, 59, 149, 0.06);
        }
        .billing-btn {
            border: none;
            background: transparent;
            color: #51617E;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.45rem 1.15rem;
            border-radius: 999px;
        }
        .billing-btn.active {
            background: #003B95;
            color: #fff;
        }
    </style>
</head>
<body style="background: radial-gradient(circle at 18% 0%, rgba(0,59,149,0.09) 0%, transparent 42%), radial-gradient(circle at 86% 6%, rgba(255,122,0,0.11) 0%, transparent 40%), #F4F7FC;">

    <!-- Floating Pill Navbar -->
    <div class="container pt-3 pt-md-4">
        <nav class="smartb-pill-nav mx-auto d-flex justify-content-between align-items-center gap-2">
            <a href="/login" class="smartb-logo">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;">
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="/demo-builder" class="smartb-nav-link">Free Preview</a>
                <a href="/login" class="btn btn-smartb-navy btn-sm px-4 py-2">Seller Login</a>
            </div>
        </nav>
    </div>

    <main class="container py-5" style="max-width: 1120px;">
        <?php if ($bannerOffer): ?>
            <div class="rounded-4 px-4 py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm"
                 style="background: linear-gradient(90deg, #003B95 0%, #0A53BE 60%, #FF7A00 100%); color: #FFFFFF;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-gift-fill fs-5"></i>
                    <span class="fw-bold"><?= h($bannerOffer['title']) ?></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="small opacity-75">Use code:</span>
                    <span class="badge rounded-pill bg-white text-dark fw-bold px-3 py-1" style="letter-spacing:0.05em;">
                        <?= h($bannerOffer['code']) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <div class="text-center mb-4">
            <div class="section-eyebrow-light mb-2">YOUR STORE · YOUR BRAND · YOUR CUSTOMERS</div>
            <h1 class="section-heading mb-2">
                <?php if ($demoStore !== ''): ?>
                    Publish <span style="color:#003B95;"><?= h($demoStore) ?></span> &amp; start selling today
                <?php else: ?>
                    Build Your Own Online Store
                <?php endif; ?>
            </h1>
            <p class="text-muted mx-auto mb-3" style="max-width: 580px;">
                Zero sales commission on every plan. Keep 100% of your sales with your own branded store and custom domain.
            </p>

            <!-- Just ₹14 · 14-Days Trial Offer Banner -->
            <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-3 px-4 py-2 rounded-pill mb-3 shadow-sm"
                 style="background: linear-gradient(90deg, #FEF08A 0%, #FDE047 100%); border: 1.5px solid #EAB308; color: #07193A;">
                <span class="fw-extrabold fs-5" style="color:#003B95;">Just ₹14</span>
                <span class="vr opacity-25"></span>
                <span class="fw-bold small"><i class="bi bi-calendar2-check-fill me-1 text-primary"></i>14-Days Trial Offer</span>
                <span class="badge rounded-pill px-3 py-1" style="background:#003B95;color:#fff;font-size:0.72rem;">0% Sales Commission</span>
            </div>

            <div class="mt-2">
                <!-- Monthly / Yearly Switch -->
                <div class="billing-toggle">
                    <button type="button" class="billing-btn active" data-billing="monthly">Monthly</button>
                    <button type="button" class="billing-btn" data-billing="yearly">
                        Yearly <span class="badge rounded-pill ms-1" style="background:#FF7A00;color:#fff;font-size:0.68rem;">2 Months Free</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-stretch mb-5">
            <?php $st = $plans['starter']; $gr = $plans['growth']; $pr = $plans['pro']; ?>

            <!-- Explorer Plan (₹999/mo | ₹9,990/yr) -->
            <div class="col-lg-4">
                <div class="pricing-card <?= !empty($st['is_popular']) ? 'featured' : '' ?>">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase small" style="color:#003B95;"><?= h($st['label']) ?></span>
                        <span class="badge rounded-pill px-2.5 py-1" style="background:#E8F0FE;color:#003B95;font-size:0.7rem;">2 Months Free Yearly</span>
                    </div>
                    <p class="small text-muted mb-3"><?= h($st['subtitle']) ?></p>
                    <div class="d-flex align-items-baseline gap-1 mb-1">
                        <span class="plan-price" style="color:#003B95;" data-monthly="<?= h(formatINR($st['monthly_price'])) ?>" data-yearly="<?= h(formatINR($st['yearly_total'])) ?>"><?= h(formatINR($st['monthly_price'])) ?></span>
                        <span class="text-muted small plan-cycle-label">/ month</span>
                    </div>
                    <div class="small text-muted mb-4">Or <strong><?= h(formatINR($st['yearly_total'])) ?>/year</strong> · 2 Months Free</div>

                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-4">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Own branded store</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Custom domain connection</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product listing: <strong>25</strong></li>
                        <li><i class="bi bi-dash-circle-fill text-secondary me-2"></i>Monthly order limit: <strong>Unlimited</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Sales commission: <strong>0%</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product, Inventory &amp; Order management</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Payment &amp; Shipping integration</li>
                        <li class="text-muted"><i class="bi bi-dash-circle text-secondary me-2"></i>Discount &amp; coupons: —</li>
                        <li class="text-muted"><i class="bi bi-dash-circle text-secondary me-2"></i>Marketing tools &amp; CRM integration: —</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Staff accounts: <strong>1</strong></li>
                        <li><i class="bi bi-headset text-primary me-2"></i>Support: <strong>Standard</strong></li>
                    </ul>

                    <a href="<?= h($signupBase . '&plan=starter') ?>" class="btn btn-outline-primary rounded-pill fw-bold mt-auto py-2" style="border-color:#003B95;color:#003B95;">
                        Get Started <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Essential Plan (Most Popular · ₹1,499/mo | ₹14,990/yr) -->
            <div class="col-lg-4">
                <div class="pricing-card featured" style="border-color:#16A34A;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase small" style="color:#15803D;"><?= h($gr['label']) ?></span>
                        <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#16A34A;color:#fff;">★ Most Popular</span>
                    </div>
                    <p class="small text-muted mb-3"><?= h($gr['subtitle']) ?></p>
                    <div class="d-flex align-items-baseline gap-1 mb-1">
                        <span class="plan-price" style="color:#15803D;" data-monthly="<?= h(formatINR($gr['monthly_price'])) ?>" data-yearly="<?= h(formatINR($gr['yearly_total'])) ?>"><?= h(formatINR($gr['monthly_price'])) ?></span>
                        <span class="text-muted small plan-cycle-label">/ month</span>
                    </div>
                    <div class="small text-muted mb-4">Or <strong><?= h(formatINR($gr['yearly_total'])) ?>/year</strong> · 2 Months Free</div>

                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-4">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Own branded store</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Custom domain connection</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product listing: <strong>50</strong></li>
                        <li><i class="bi bi-dash-circle-fill text-secondary me-2"></i>Monthly order limit: <strong>Unlimited</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Sales commission: <strong>0%</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product, Inventory &amp; Order management</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Payment &amp; Shipping integration</li>
                        <li class="text-muted"><i class="bi bi-dash-circle text-secondary me-2"></i>Discount &amp; coupons: —</li>
                        <li class="text-muted"><i class="bi bi-dash-circle text-secondary me-2"></i>Marketing tools &amp; CRM integration: —</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Staff accounts: <strong>3</strong></li>
                        <li><i class="bi bi-headset text-success me-2"></i>Support: <strong>Advanced</strong></li>
                    </ul>

                    <a href="<?= h($signupBase . '&plan=growth') ?>" class="btn rounded-pill fw-bold mt-auto py-2 text-white" style="background:#16A34A;">
                        Get Started <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Ultimate Plan (₹2,999/mo | ₹29,990/yr) -->
            <div class="col-lg-4">
                <div class="pricing-card <?= !empty($pr['is_popular']) ? 'featured' : '' ?>" style="border-color:#7C3AED;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-uppercase small" style="color:#6D28D9;"><i class="bi bi-award-fill me-1"></i><?= h($pr['label']) ?></span>
                        <span class="badge rounded-pill px-2.5 py-1" style="background:#F3E8FF;color:#6D28D9;font-size:0.7rem;">Full Suite</span>
                    </div>
                    <p class="small text-muted mb-3"><?= h($pr['subtitle']) ?></p>
                    <div class="d-flex align-items-baseline gap-1 mb-1">
                        <span class="plan-price" style="color:#6D28D9;" data-monthly="<?= h(formatINR($pr['monthly_price'])) ?>" data-yearly="<?= h(formatINR($pr['yearly_total'])) ?>"><?= h(formatINR($pr['monthly_price'])) ?></span>
                        <span class="text-muted small plan-cycle-label">/ month</span>
                    </div>
                    <div class="small text-muted mb-4">Or <strong><?= h(formatINR($pr['yearly_total'])) ?>/year</strong> · 2 Months Free</div>

                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-4">
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Own branded store</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Custom domain connection</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product listing: <strong>Unlimited</strong></li>
                        <li><i class="bi bi-dash-circle-fill text-secondary me-2"></i>Monthly order limit: <strong>Unlimited</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Sales commission: <strong>0%</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Product, Inventory &amp; Order management</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Payment &amp; Shipping integration</li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Discount &amp; coupons: <strong>Included</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Marketing tools &amp; CRM integration: <strong>Included</strong></li>
                        <li><i class="bi bi-check-circle-fill text-success me-2"></i>Staff accounts: <strong>10</strong></li>
                        <li><i class="bi bi-headset me-2" style="color:#6D28D9;"></i>Support: <strong>Priority</strong></li>
                    </ul>

                    <a href="<?= h($signupBase . '&plan=pro') ?>" class="btn rounded-pill fw-bold mt-auto py-2 text-white" style="background:#7C3AED;">
                        Get Started <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Three Benefits That Come With Every Plan + ₹14 Trial CTA -->
        <div class="row g-3 align-items-center bg-white rounded-4 border p-4 shadow-sm">
            <div class="col-lg-8">
                <div class="fw-bold small text-uppercase text-primary mb-3">Three Benefits That Come With Every Plan</div>
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <div class="fw-bold text-dark"><i class="bi bi-shop-window text-primary me-1"></i>Own Branded Store</div>
                        <div class="text-muted">Build your brand with your own dedicated store.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-bold text-dark"><i class="bi bi-globe2 text-warning me-1"></i>Custom Domain</div>
                        <div class="text-muted">Connect your own custom domain seamlessly.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-bold text-dark"><i class="bi bi-shield-check text-success me-1"></i>Zero Sales Commission</div>
                        <div class="text-muted">Keep 100% of your sales with 0% commission.</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= h($signupBase . '&plan=starter&trial=14') ?>" class="btn btn-lg rounded-pill fw-bold px-4 text-white shadow" style="background:linear-gradient(135deg,#16A34A,#15803D);">
                    Start for Just ₹14 <i class="bi bi-arrow-right ms-1"></i>
                </a>
                <div class="text-muted mt-1" style="font-size:0.74rem;">14-Day Trial · Your Store. Your Brand. Your Business.</div>
            </div>
        </div>
    </main>

    <script>
        document.querySelectorAll('.billing-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.billing-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                const mode = btn.dataset.billing;
                document.querySelectorAll('.plan-price').forEach((el) => {
                    el.textContent = el.dataset[mode];
                });
                document.querySelectorAll('.plan-cycle-label').forEach((el) => {
                    el.textContent = mode === 'yearly' ? '/ year' : '/ month';
                });
            });
        });
    </script>
</body>
</html>
