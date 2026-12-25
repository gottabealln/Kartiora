<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Frequently Asked Questions â€” Kartiora</title>
    <link rel="manifest" href="/manifest.php">
    <meta name="theme-color" content="#003B95">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/auth.css?v=20261204g" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body style="background: radial-gradient(circle at 14% 0%, rgba(0,59,149,0.08) 0%, transparent 40%), radial-gradient(circle at 86% 6%, rgba(255,122,0,0.09) 0%, transparent 38%), #F4F7FC;">

    <!-- Floating White Pill Navbar -->
    <div class="container pt-3 pt-md-4">
        <nav class="smartb-pill-nav mx-auto d-flex justify-content-between align-items-center gap-2">
            <a href="/login" class="smartb-logo flex-shrink-0">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;">
            </a>
            <div class="d-none d-lg-flex align-items-center gap-2">
                <a href="/how-it-works" class="smartb-nav-link">How It Works</a>
                <a href="/features" class="smartb-nav-link">Features</a>
                <a href="/faq" class="smartb-nav-link fw-bold" style="color:var(--smartb-navy);">FAQ</a>
                <a href="/pricing" class="smartb-nav-link">Pricing</a>
                <a href="/store/crimsonwear" class="smartb-nav-link">Demo Store</a>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="/login" class="smartb-nav-link fw-semibold">Log In</a>
                <a href="/login?mode=signup" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2">Sign Up</a>
            </div>
        </nav>
    </div>

    <main class="container py-5" style="max-width: 860px;">
        <div class="text-center mb-5">
            <div class="section-eyebrow-light mb-2">HELP &amp; ANSWERS</div>
            <h1 class="section-heading mb-2">Frequently Asked Questions</h1>
            <p class="text-muted mx-auto" style="max-width: 560px;">
                Everything you need to know about launching your Kartiora store, pricing plans, orders, tracking, and support.
            </p>
        </div>

        <?php
        $faqs = [
            [
                'Can I try Kartiora before paying for a plan?',
                'Yes! Use our <strong>Free Demo Store Builder</strong> (no signup needed) to enter your store name, upload your logo, add sample products, and preview your live branded storefront immediately before choosing a plan.'
            ],
            [
                'What details are required to activate my subdomain?',
                'During onboarding you provide your Business Name, desired custom domain (e.g. <code>yourstore.com</code>), Seller Name, Phone Number, Seller Address, and Registered Business Address. <strong>GST Number is completely optional</strong> â€” you can leave it blank if you are not GST-registered yet.'
            ],
            [
                'What is the difference between Starter, Growth, and Pro Brand plans?',
                'Every plan â€” including <strong>Starter</strong> â€” includes your own custom domain, Store Studio, and the full <strong>Orders &amp; Shipment Tracking</strong> tab. Upgrading to <strong>Growth</strong> or <strong>Pro Brand</strong> unlocks the <strong>Store Analytics Dashboard</strong>, unlimited products, product video galleries, multi-staff access, and zero transaction fees.'
            ],
            [
                'How do buyers place orders and track deliveries?',
                'Buyers can check out via <strong>Buy Now</strong> or the <strong>Cart Drawer</strong> (with saved Buyer Profile autofill). Every order receives a unique <strong>Order ID</strong> (like <code>SB-2026-1001</code>). Sellers update order status (Confirmed, Packed, Shipped, Out for Delivery, Delivered) and share a courier tracking number from Store Studio, which updates the buyerâ€™s live tracking timeline.'
            ],
            [
                'Can I highlight Featured Items and New Arrivals on my storefront?',
                'Yes! Inside the Product Editor in Store Studio, simply toggle <strong>Add to Featured Items</strong> or <strong>Add to New Arrivals</strong> on any product. Your storefront automatically displays a tabbed Store Highlights showcase for shoppers.'
            ],
            [
                'Can my customers and I install the store as a mobile app?',
                'Yes! Kartiora is a full <strong>Progressive Web App (PWA)</strong>. Both sellers and buyers can tap <strong>Install App</strong> to add the store directly to their Android, iOS, or Desktop home screen.'
            ],
            [
                'How do I get help if I have an issue with my store or domain?',
                'Open the <strong>Support</strong> tab inside your Seller Store Studio to message the Kartiora Super Admin team directly. Youâ€™ll see live replies and unread notifications right inside your dashboard.'
            ],
        ];
        ?>

        <div class="accordion faq-accordion mb-5" id="smartbFaqAccordion">
            <?php foreach ($faqs as $idx => $item): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem<?= $idx ?>">
                            <?= h($item[0]) ?>
                        </button>
                    </h2>
                    <div id="faqItem<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#smartbFaqAccordion">
                        <div class="accordion-body text-muted small" style="line-height:1.65;">
                            <?= $item[1] ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white rounded-4 p-4 border shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Still have questions?</h2>
                <p class="text-muted small mb-0">Try the free preview builder or sign in to chat directly with Kartiora Support.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="/demo-builder" class="btn btn-smartb-navy btn-sm px-4 py-2">Preview Store Free</a>
                <a href="/pricing" class="btn btn-outline-primary rounded-pill btn-sm px-4 py-2 fw-semibold">View Pricing</a>
            </div>
        </div>
    </main>

    <footer class="landing-footer py-4 mt-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3" style="max-width: 860px;">
            <div class="d-flex align-items-center gap-2">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:22px;width:auto;vertical-align:middle;">
                <span class="opacity-50">â€¢</span>
                <span>Multi-Vendor E-Commerce Platform</span>
            </div>
            <div class="d-flex gap-3 flex-wrap">
                <a href="/how-it-works" class="text-decoration-none text-muted">How It Works</a>
                <a href="/features" class="text-decoration-none text-muted">Features</a>
                <a href="/faq" class="text-decoration-none text-dark fw-semibold">FAQ</a>
                <a href="/pricing" class="text-decoration-none text-muted">Pricing</a>
                <a href="/login" class="text-decoration-none text-muted">Seller Portal</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
