<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title>Preview Your Store for Free â€” Kartiora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/storefront.css" rel="stylesheet">

    <style>
        .builder-topbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid #DCE5F4;
        }
        .smartb-logo {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #003B95;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .smartb-logo .b-accent { color: #FF7A00; }

        .builder-panel {
            background: #fff;
            border: 1px solid #DCE5F4;
            border-radius: 22px;
            padding: 1.4rem;
            box-shadow: 0 10px 28px rgba(0, 59, 149, 0.06);
        }
        .builder-panel .form-control {
            background: #F7FAFF;
            border: 1.5px solid #DCE5F4;
            border-radius: 12px;
            font-size: 0.9rem;
        }
        .builder-panel .form-control:focus {
            background: #fff;
            border-color: #003B95;
            box-shadow: 0 0 0 3px rgba(0, 59, 149, 0.1);
        }

        .preview-frame-shell {
            border: 2px solid #DCE5F4;
            border-radius: 26px;
            overflow: hidden;
            background: #FFFFFF;
            box-shadow: 0 20px 50px rgba(0, 59, 149, 0.1);
            position: relative;
        }
        /* Editorial Live Preview Styles */
        .edp-announce {
            background: #07193A;
            color: #FFFFFF;
            font-size: 0.68rem;
            font-weight: 600;
            text-align: center;
            padding: 0.38rem 0.75rem;
            letter-spacing: 0.01em;
        }
        .edp-header {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            padding: 0.65rem 1rem;
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 0.5rem;
        }
        .edp-brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-width: 0;
        }
        .edp-logo-box {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid rgba(255,255,255,0.38);
            background: rgba(255,255,255,0.12);
            color: #FFFFFF;
            font-size: 0.72rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .edp-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .edp-brand-name {
            font-weight: 800;
            font-size: 0.92rem;
            color: #FFFFFF;
            letter-spacing: -0.01em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 170px;
        }
        .edp-loyalty-pill {
            background: #10B981;
            color: #FFFFFF;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 0.22rem 0.55rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            white-space: nowrap;
        }
        .edp-icon-btn {
            color: #FFFFFF;
            font-size: 0.88rem;
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .edp-cart-count {
            position: absolute;
            top: -5px;
            right: -7px;
            min-width: 15px;
            height: 15px;
            border-radius: 999px;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.6rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 3px;
        }
        .edp-hero {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            height: 235px;
            background: #1E293B;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        }
        .edp-hero img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .edp-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.34) 0%, rgba(15, 23, 42, 0.56) 65%, rgba(15, 23, 42, 0.68) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1.25rem 1.5rem 2.4rem;
            color: #FFFFFF;
        }
        .edp-hero-kicker {
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            opacity: 0.92;
            margin-bottom: 0.35rem;
            color: var(--edp-hero-text, #FFFFFF) !important;
        }
        .edp-hero-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(1.35rem, 2.5vw, 1.95rem);
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            line-height: 1.12;
            margin: 0 0 0.45rem;
            color: var(--edp-hero-text, #FFFFFF) !important;
            text-shadow: 0 2px 12px rgba(0,0,0,0.32);
        }
        .edp-hero-sub {
            font-size: 0.72rem;
            font-weight: 500;
            max-width: 430px;
            opacity: 0.92;
            margin: 0;
            line-height: 1.4;
            color: var(--edp-hero-text, #FFFFFF) !important;
        }
        .edp-hero-dots {
            position: absolute;
            left: 1rem;
            bottom: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .edp-hero-dots span {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: rgba(255,255,255,0.45);
        }
        .edp-hero-dots span.active {
            width: 18px;
            background: #FFFFFF;
        }
        .edp-hero-cta {
            position: absolute;
            right: 1rem;
            bottom: 0.75rem;
            background: #FFFFFF;
            color: #0F172A;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.38rem 0.95rem;
            border-radius: 999px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.18);
            text-decoration: none;
        }
        .edp-tabs-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #E2E8F0;
            margin-top: 1.15rem;
            margin-bottom: 1rem;
            gap: 0.5rem;
        }
        .edp-tabs-left {
            display: flex;
            align-items: center;
            gap: 1.1rem;
        }
        .edp-tab {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748B;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid transparent;
        }
        .edp-tab.active {
            color: var(--gv-blue, #003B95);
            border-bottom-color: var(--gv-blue, #003B95);
        }
        .edp-prod-card {
            background: #FFFFFF;
            border: 1px solid #E5EAF2;
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }
        .edp-prod-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
        }
        .edp-prod-thumb {
            position: relative;
            aspect-ratio: 1 / 0.88;
            background: #F1F5F9;
            overflow: hidden;
        }
        .edp-prod-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .edp-save-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.64rem;
            font-weight: 800;
            padding: 0.18rem 0.5rem;
            border-radius: 999px;
        }
        .edp-wish-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #FFFFFF;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        .edp-rating-pill {
            position: absolute;
            bottom: 8px;
            left: 8px;
            background: rgba(255,255,255,0.95);
            color: #0F172A;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 0.15rem 0.45rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
        }
        .edp-choose-btn {
            border: 1.5px solid var(--gv-blue, #003B95);
            color: var(--gv-blue, #003B95);
            background: #FFFFFF;
            border-radius: 10px;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.38rem 0.6rem;
            width: 100%;
            transition: all 0.15s ease;
        }
        .edp-choose-btn:hover {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
        }
        .edp-chat-pill {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .preview-browser-bar {
            background: #EEF3FA;
            border-bottom: 1px solid #DCE5F4;
            padding: 0.65rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .browser-dots span {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 4px;
        }
        .preview-url-pill {
            background: #fff;
            border: 1px solid #DCE5F4;
            border-radius: 999px;
            padding: 0.22rem 0.9rem;
            font-size: 0.76rem;
            color: #51617E;
            font-weight: 600;
            flex: 1;
            max-width: 340px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .publish-gate-banner {
            background:
                radial-gradient(circle at 88% 18%, rgba(255, 122, 0, 0.22) 0%, transparent 45%),
                radial-gradient(circle at 12% 82%, rgba(0, 59, 149, 0.18) 0%, transparent 50%),
                #EEF4FF;
            border: 2px solid #CFDDF6;
            border-radius: 26px;
            padding: 2.25rem 1.75rem;
            text-align: center;
            box-shadow: 0 18px 42px rgba(0, 59, 149, 0.1);
        }

        .builder-nav-actions {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: nowrap;
        }
        .builder-nav-actions .btn,
        .builder-nav-actions .store-nav-link {
            white-space: nowrap;
        }
        @media (max-width: 767.98px) {
            .builder-topbar .container {
                gap: 0.5rem !important;
            }
            .builder-nav-actions {
                width: 100%;
                justify-content: space-between;
                gap: 0.35rem;
            }
            .builder-nav-actions .btn {
                font-size: 0.76rem;
                padding: 0.36rem 0.68rem !important;
                border-radius: 999px !important;
            }
            .builder-panel {
                padding: 1.05rem;
                border-radius: 18px;
            }
            .publish-gate-banner {
                padding: 1.5rem 1.1rem;
                border-radius: 20px;
            }
        }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>

    <!-- Top Builder Bar -->
    <nav class="builder-topbar sticky-top py-2 py-md-3" style="z-index:1030;">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <a href="/login" class="smartb-logo">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;">
                </a>
                <span class="badge rounded-pill px-3 py-1" style="background:#FFF0E0;color:#D95800;font-weight:700;font-size:0.72rem;">
                    Free Store Preview
                </span>
            </div>

            <div class="builder-nav-actions">
                <a href="/login" class="store-nav-link px-1 px-md-2 small fw-semibold text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i><span class="d-none d-sm-inline">Back</span>
                </a>
                <button type="button" class="btn btn-sm rounded-pill fw-bold px-3 launch-preview-btn" data-target="store" style="background:#003B95;color:#fff;">
                    <i class="bi bi-shop-window me-1"></i><span>Store</span><span class="d-none d-sm-inline"> Preview</span>
                </button>
                <button type="button" class="btn btn-sm rounded-pill fw-bold px-3 launch-preview-btn" data-target="admin" style="background:#EEF4FF;color:#003B95;border:1px solid #BFD4FF;">
                    <i class="bi bi-speedometer2 me-1"></i><span>Admin</span><span class="d-none d-sm-inline"> Preview</span>
                </button>
                <a href="#publishSection" class="btn btn-gv-primary btn-sm px-3">
                    Publish <i class="bi bi-arrow-down ms-1"></i>
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold mb-1" style="color:#07193A;">
                Build &amp; Preview Your Store <span style="color:#FF7A00;">for Free</span>
            </h1>
            <p class="text-muted small mb-0">
                Enter your business details, upload your logo to auto-match colors, and add sample productsâ€”no sign-up needed.
            </p>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left: Quick Free Store Builder Form -->
            <div class="col-lg-5">
                <div class="builder-panel mb-3">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-circle" style="background:#003B95;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;">1</span>
                        Your Business Details
                    </h2>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Business Name</label>
                        <input type="text" id="demoName" class="form-control form-control-sm" value="Aura Craft Bakery" placeholder="e.g. Aura Craft Bakery">
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">Category</label>
                            <input type="text" id="demoType" class="form-control form-control-sm" value="Artisan Bakery & Gifts" placeholder="e.g. Fashion, Tech">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1">City</label>
                            <input type="text" id="demoCity" class="form-control form-control-sm" value="Bengaluru" placeholder="e.g. Mumbai">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Tagline</label>
                        <input type="text" id="demoTagline" class="form-control form-control-sm" value="Freshly baked sourdough, pastries & curated gift hampers.">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">About Your Business</label>
                        <textarea id="demoBio" rows="2" class="form-control form-control-sm">Small-batch artisanal bakes handcrafted every morning using organic ingredients and delivered warm to your door.</textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1"><i class="bi bi-image me-1 text-primary"></i>Upload Logo</label>
                            <input type="file" id="demoLogoFile" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold mb-1"><i class="bi bi-card-image me-1 text-primary"></i>Cover Photo</label>
                            <input type="file" id="demoCoverFile" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
                        <span class="small fw-semibold text-muted">Theme Colors:</span>
                        <label class="d-flex align-items-center gap-1 border rounded-3 px-2 py-1 small mb-0" style="cursor:pointer;">
                            <input type="color" id="demoPrimary" value="#003B95" class="border-0 p-0 bg-transparent" style="width:22px;height:22px;">
                            <span>Primary</span>
                        </label>
                        <label class="d-flex align-items-center gap-1 border rounded-3 px-2 py-1 small mb-0" style="cursor:pointer;">
                            <input type="color" id="demoAccent" value="#FF7A00" class="border-0 p-0 bg-transparent" style="width:22px;height:22px;">
                            <span>Accent</span>
                        </label>
                        <label class="d-flex align-items-center gap-1 border rounded-3 px-2 py-1 small mb-0" style="cursor:pointer;" title="Change hero category & banner text color for contrast">
                            <input type="color" id="demoHeroText" value="#FFFFFF" class="border-0 p-0 bg-transparent" style="width:22px;height:22px;">
                            <span>Hero Text</span>
                        </label>
                        <small id="demoColorHint" class="text-muted w-100" style="font-size:0.72rem;">Upload your logo to auto-match colors!</small>
                    </div>
                </div>

                <!-- Step 2: Add Sample Product to Demo -->
                <div class="builder-panel">
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-circle" style="background:#FF7A00;width:24px;height:24px;display:inline-flex;align-items:center;justify-content:center;">2</span>
                        Add a Product to Your Preview
                    </h2>

                    <div class="mb-2">
                        <input type="text" id="prodName" class="form-control form-control-sm" placeholder="Product name (e.g. Belgian Chocolate Tart)">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <input type="number" id="prodReal" class="form-control form-control-sm" placeholder="Real Price / MRP (â‚¹)">
                        </div>
                        <div class="col-6">
                            <input type="number" id="prodOffer" class="form-control form-control-sm" placeholder="Offer Price (â‚¹)">
                        </div>
                    </div>
                    <div class="mb-2">
                        <input type="file" id="prodImg" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <button type="button" id="addDemoProdBtn" class="btn btn-sm w-100 rounded-pill fw-bold mb-2" style="background:#003B95;color:#fff;">
                        <i class="bi bi-plus-lg me-1"></i>Add Product to Preview
                    </button>
                    <button type="button" class="btn btn-gv-primary btn-sm w-100 py-2 mb-2 launch-preview-btn" data-target="store">
                        <i class="bi bi-eye-fill me-1"></i>Open Full Store Preview <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </button>
                    <button type="button" class="btn btn-sm w-100 py-2 rounded-pill fw-bold launch-preview-btn" data-target="admin" style="background:#EEF4FF;color:#003B95;border:1.5px solid #BFD4FF;">
                        <i class="bi bi-speedometer2 me-1"></i>Open Store Admin Dashboard <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </button>
                </div>
            </div>

            <!-- Right: Live Interactive Storefront Preview -->
            <div class="col-lg-7">
                <div class="preview-frame-shell" id="livePreviewShell">
                    <!-- Mock Browser Bar -->
                    <div class="preview-browser-bar">
                        <div class="browser-dots flex-shrink-0">
                            <span style="background:#FF5F56;"></span>
                            <span style="background:#FFBD2E;"></span>
                            <span style="background:#27C93F;"></span>
                        </div>
                        <div class="preview-url-pill" id="prevUrl">auracraftbakery.com</div>
                        <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fw-bold launch-preview-btn" style="background:#003B95;color:#fff;font-size:0.74rem;">
                            Live Preview <i class="bi bi-box-arrow-up-right ms-1"></i>
                        </button>
                    </div>

                    <!-- Editorial Announcement Bar -->
                    <div class="edp-announce">Fast nationwide shipping Â· 14-day hassle-free returns</div>

                    <!-- Editorial Brand-Colored Header -->
                    <div class="edp-header">
                        <div class="d-flex align-items-center">
                            <span class="edp-icon-btn"><i class="bi bi-list fs-5"></i></span>
                        </div>
                        <div class="edp-brand">
                            <span class="edp-logo-box" id="prevNavLogo">AC</span>
                            <span class="edp-brand-name" id="prevNavName">Aura Craft Bakery</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <span class="edp-loyalty-pill d-none d-sm-inline-flex"><i class="bi bi-coin"></i>Loyalty Points</span>
                            <span class="edp-icon-btn"><i class="bi bi-search"></i></span>
                            <span class="edp-icon-btn d-none d-sm-inline-flex"><i class="bi bi-heart"></i></span>
                            <span class="edp-icon-btn me-1">
                                <i class="bi bi-bag"></i>
                                <span class="edp-cart-count">0</span>
                            </span>
                        </div>
                    </div>

                    <!-- Editorial Storefront Body -->
                    <div class="p-3 p-md-4 bg-white">
                        <!-- Editorial Full-Bleed Hero Banner -->
                        <div class="edp-hero">
                            <img id="prevCoverImg" src="https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1200&q=80" alt="Cover">
                            <div class="edp-hero-overlay">
                                <div class="edp-hero-kicker" id="prevHeroKicker">AURA CRAFT BAKERY Â· BENGALURU</div>
                                <h2 class="edp-hero-title" id="prevType">Artisan Bakery &amp; Gifts</h2>
                                <p class="edp-hero-sub" id="prevTagline">Freshly baked sourdough, pastries &amp; curated gift hampers.</p>
                            </div>
                            <div class="edp-hero-dots" aria-hidden="true">
                                <span class="active"></span>
                                <span></span>
                            </div>
                            <a href="javascript:void(0)" class="edp-hero-cta">Shop Collection &rarr;</a>
                        </div>

                        <!-- Editorial Tabs Bar -->
                        <div class="edp-tabs-bar">
                            <div class="edp-tabs-left">
                                <span class="edp-tab active">Best Sellers</span>
                                <span class="edp-tab">New Arrivals</span>
                            </div>
                            <small class="fw-semibold" style="color:var(--gv-blue, #003B95);font-size:0.74rem;" id="prevProdCount">All Products (2) &rarr;</small>
                        </div>

                        <!-- Editorial Product Grid -->
                        <div class="row row-cols-2 g-3 mb-3" id="prevProductsGrid"></div>

                        <!-- Compact Brand Story & Floating Chat Bar -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                            <p class="small text-muted mb-0 flex-grow-1" style="font-size:0.74rem;max-width:400px;" id="prevBio">Small-batch artisanal bakes handcrafted every morning using organic ingredients and delivered warm to your door.</p>
                            <span class="edp-chat-pill flex-shrink-0"><i class="bi bi-chat-dots-fill"></i>Chat with us</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SCROLL DOWN TO PUBLISH -> REDIRECTS TO PRICING -->
        <section id="publishSection" class="mt-5 pt-3">
            <div class="publish-gate-banner">
                <span class="badge rounded-pill px-3 py-2 mb-3 fw-bold" style="background:#FFF0E0;color:#D95800;border:1px solid rgba(255,122,0,0.35);">
                    <i class="bi bi-rocket-takeoff-fill me-1"></i>Your Demo Store Looks Amazing!
                </span>
                <h2 class="h2 fw-bold mb-2" style="color:#07193A;">
                    Ready to publish <span id="publishStoreTitle" style="color:#003B95;">Aura Craft Bakery</span> live?
                </h2>
                <p class="text-muted mx-auto mb-4" style="max-width: 560px;">
                    Unlock your live custom domain (<strong id="publishSubdomain">auracraftbakery.com</strong>), unlimited product uploads, customer reviews, and direct orders by choosing a plan.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="/pricing" id="goToPricingBtn" class="btn btn-gv-primary px-5 py-2 fs-6">
                        Publish My Store Live <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="small text-muted mt-3">
                    <i class="bi bi-shield-check me-1 text-success"></i>Plans start at â‚¹999/month Â· Cancel anytime
                </div>
            </div>
        </section>
    </main>

    <script>
        const shell = document.getElementById('livePreviewShell');
        const nameInput = document.getElementById('demoName');
        const typeInput = document.getElementById('demoType');
        const tagInput  = document.getElementById('demoTagline');
        const bioInput  = document.getElementById('demoBio');
        const pColor    = document.getElementById('demoPrimary');
        const aColor    = document.getElementById('demoAccent');

        let demoProducts = [
            {
                name: 'Classic Country Sourdough Loaf',
                real: 450,
                offer: 349,
                img: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=600&q=80',
            },
            {
                name: 'Artisan Croissant & Pastry Box',
                real: 899,
                offer: 699,
                img: 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80',
            },
        ];

        function hexToRgb(hex) {
            const h = hex.replace('#', '');
            return [parseInt(h.slice(0,2),16), parseInt(h.slice(2,4),16), parseInt(h.slice(4,6),16)];
        }
        function blend(hex, amt) {
            let [r,g,b] = hexToRgb(hex);
            if (amt >= 0) {
                r = Math.round(r + (255 - r) * amt);
                g = Math.round(g + (255 - g) * amt);
                b = Math.round(b + (255 - b) * amt);
            } else {
                const f = 1 + amt;
                r = Math.round(r * f); g = Math.round(g * f); b = Math.round(b * f);
            }
            return '#' + [r,g,b].map(v => Math.max(0,Math.min(255,v)).toString(16).padStart(2,'0')).join('');
        }

        function applyPreviewTheme() {
            const p = pColor.value;
            const a = aColor.value;
            const h = document.getElementById('demoHeroText')?.value || '#FFFFFF';
            const [pr,pg,pb] = hexToRgb(p);
            const [ar,ag,ab] = hexToRgb(a);
            shell.style.setProperty('--gv-blue', p);
            shell.style.setProperty('--gv-blue-deep', blend(p, -0.22));
            shell.style.setProperty('--gv-indigo', blend(p, -0.45));
            shell.style.setProperty('--gv-accent', a);
            shell.style.setProperty('--gv-accent-deep', blend(a, -0.14));
            shell.style.setProperty('--gv-accent-text', blend(a, -0.22));
            shell.style.setProperty('--gv-bg', blend(p, 0.95));
            shell.style.setProperty('--gv-lavender-soft', blend(p, 0.89));
            shell.style.setProperty('--gv-pink', blend(a, 0.87));
            shell.style.setProperty('--gv-border-primary', blend(p, 0.72));
            shell.style.setProperty('--gv-primary-rgb', `${pr},${pg},${pb}`);
            shell.style.setProperty('--gv-accent-rgb', `${ar},${ag},${ab}`);
            shell.style.setProperty('--edp-hero-text', h);
        }

        function syncDetails() {
            const name = nameInput.value.trim() || 'Your Business';
            const city = document.getElementById('demoCity').value.trim();
            const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '').slice(0, 22) || 'yourstore';
            const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || 'SB';

            document.getElementById('prevNavName').textContent = name;
            document.getElementById('prevHeroKicker').textContent = (name + (city ? (' Â· ' + city) : '')).toUpperCase();
            document.getElementById('prevUrl').textContent = slug + '.com';
            document.getElementById('prevType').textContent = typeInput.value.trim() || 'Online Store';
            document.getElementById('prevTagline').textContent = tagInput.value.trim();
            document.getElementById('prevBio').textContent = bioInput.value.trim();
            document.getElementById('publishStoreTitle').textContent = name;
            document.getElementById('publishSubdomain').textContent = slug + '.com';

            if (!document.getElementById('prevNavLogo').querySelector('img')) {
                document.getElementById('prevNavLogo').textContent = initials;
            }

            const pricingUrl = `/pricing?store=${encodeURIComponent(name)}&slug=${encodeURIComponent(slug)}`;
            document.getElementById('goToPricingBtn').href = pricingUrl;
        }

        function renderProducts() {
            const grid = document.getElementById('prevProductsGrid');
            const catLabel = (typeInput.value.trim() || 'FEATURED').split('&')[0].trim().toUpperCase();
            document.getElementById('prevProdCount').innerHTML = `All Products (${demoProducts.length}) &rarr;`;
            grid.innerHTML = demoProducts.map((p) => {
                const hasOffer = p.offer && p.offer > 0 && p.offer < p.real;
                const activePrice = hasOffer ? p.offer : p.real;
                const pct = hasOffer ? Math.round(((p.real - p.offer) / p.real) * 100) : 0;
                return `
                    <div class="col">
                        <article class="edp-prod-card">
                            <div class="edp-prod-thumb">
                                <img src="${p.img}" alt="${p.name}" onerror="this.onerror=null;this.src='https://placehold.co/600x600/EEF4FF/003B95?text=Product';">
                                ${hasOffer ? `<span class="edp-save-badge">Save ${pct}%</span>` : ''}
                                <span class="edp-wish-btn"><i class="bi bi-heart"></i></span>
                                <span class="edp-rating-pill"><i class="bi bi-star-fill text-warning"></i> 4.9</span>
                            </div>
                            <div class="p-2 p-sm-3 d-flex flex-column flex-grow-1">
                                <div class="text-muted text-uppercase fw-semibold text-truncate" style="font-size:0.62rem;letter-spacing:0.05em;">${catLabel}</div>
                                <h4 class="fw-bold text-dark text-truncate mt-1 mb-1" style="font-size:0.82rem;">${p.name}</h4>
                                <div class="d-flex flex-wrap align-items-baseline gap-1 mb-2">
                                    <span class="fw-bold" style="color:var(--gv-blue, #003B95);font-size:0.88rem;">â‚¹${Number(activePrice).toLocaleString('en-IN')}</span>
                                    ${hasOffer ? `<span class="text-muted text-decoration-line-through" style="font-size:0.72rem;">â‚¹${Number(p.real).toLocaleString('en-IN')}</span>` : ''}
                                </div>
                                <button type="button" class="edp-choose-btn mt-auto">Choose options</button>
                            </div>
                        </article>
                    </div>`;
            }).join('');
        }

        [nameInput, typeInput, document.getElementById('demoCity'), tagInput, bioInput].forEach(el => el.addEventListener('input', syncDetails));
        [pColor, aColor, document.getElementById('demoHeroText')].forEach(el => el?.addEventListener('input', applyPreviewTheme));

        let uploadedLogoData = '';
        let uploadedCoverData = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1200&q=80';

        // Cover photo preview
        document.getElementById('demoCoverFile').addEventListener('change', (e) => {
            const f = e.target.files[0];
            if (!f) return;
            const r = new FileReader();
            r.onload = (ev) => {
                uploadedCoverData = ev.target.result;
                document.getElementById('prevCoverImg').src = uploadedCoverData;
            };
            r.readAsDataURL(f);
        });

        // Logo upload + auto color extraction
        document.getElementById('demoLogoFile').addEventListener('change', (e) => {
            const f = e.target.files[0];
            if (!f) return;
            const r = new FileReader();
            r.onload = (ev) => {
                const src = ev.target.result;
                uploadedLogoData = src;
                document.getElementById('prevNavLogo').innerHTML = `<img src="${src}" alt="Logo">`;

                const img = new Image();
                img.onload = () => {
                    const c = document.createElement('canvas');
                    c.width = 48; c.height = 48;
                    const cx = c.getContext('2d');
                    cx.drawImage(img, 0, 0, 48, 48);
                    const d = cx.getImageData(0, 0, 48, 48).data;
                    const buckets = new Map();
                    for (let i = 0; i < d.length; i += 4) {
                        if (d[i+3] < 140) continue;
                        const rr = d[i], gg = d[i+1], bb = d[i+2];
                        const max = Math.max(rr,gg,bb), min = Math.min(rr,gg,bb);
                        const lum = (max + min) / 510;
                        const sat = max === min ? 0 : (max - min) / (255 - Math.abs(max + min - 255));
                        if (lum > 0.9 || lum < 0.08 || sat < 0.16) continue;
                        const k = `${Math.round(rr/28)*28},${Math.round(gg/28)*28},${Math.round(bb/28)*28}`;
                        const b = buckets.get(k) || { r:0, g:0, b:0, w:0 };
                        const w = 1 + sat * 2;
                        b.r += rr*w; b.g += gg*w; b.b += bb*w; b.w += w;
                        buckets.set(k, b);
                    }
                    const list = Array.from(buckets.values()).sort((x,y) => y.w - x.w);
                    if (list.length > 0) {
                        const toH = (x) => '#' + [x.r/x.w, x.g/x.w, x.b/x.w].map(v => Math.round(v).toString(16).padStart(2,'0')).join('');
                        pColor.value = toH(list[0]);
                        if (list[1]) aColor.value = toH(list[1]);
                        applyPreviewTheme();
                        document.getElementById('demoColorHint').innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i>Colors auto-matched to your logo!`;
                    }
                };
                img.src = src;
            };
            r.readAsDataURL(f);
        });

        // Add custom product to live preview
        document.getElementById('addDemoProdBtn').addEventListener('click', () => {
            const pName = document.getElementById('prodName').value.trim();
            const pReal = parseFloat(document.getElementById('prodReal').value || '0');
            const pOffer = parseFloat(document.getElementById('prodOffer').value || '0');
            const pFile = document.getElementById('prodImg').files[0];

            if (!pName || pReal <= 0) {
                alert('Please enter a product name and Real Price (â‚¹).');
                return;
            }

            const pushProduct = (imgSrc) => {
                demoProducts.unshift({
                    name: pName,
                    real: pReal,
                    offer: pOffer > 0 && pOffer < pReal ? pOffer : null,
                    img: imgSrc,
                });
                renderProducts();
                document.getElementById('prodName').value = '';
                document.getElementById('prodReal').value = '';
                document.getElementById('prodOffer').value = '';
                document.getElementById('prodImg').value = '';
            };

            if (pFile) {
                const r = new FileReader();
                r.onload = (ev) => pushProduct(ev.target.result);
                r.readAsDataURL(pFile);
            } else {
                pushProduct('https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80');
            }
        });

        // Launch full-screen subdomain demo storefront
        const launchBtns = Array.from(document.querySelectorAll('.launch-preview-btn'));
        launchBtns.forEach((btn) => {
            btn.dataset.origHtml = btn.innerHTML;
            btn.addEventListener('click', async () => {
                const name = nameInput.value.trim() || 'Aura Craft Bakery';
                const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '').slice(0, 22) || 'mystore';
                const payload = {
                    name,
                    slug,
                    type: typeInput.value.trim() || 'Online Store',
                    city: document.getElementById('demoCity').value.trim(),
                    tagline: tagInput.value.trim(),
                    bio: bioInput.value.trim(),
                    primary: pColor.value,
                    accent: aColor.value,
                    logo: uploadedLogoData,
                    cover: uploadedCoverData,
                    products: demoProducts,
                    target: btn.dataset.target || 'store',
                };

                const origHtml = btn.dataset.origHtml || btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Opening...';
                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    const res = await fetch('/demo-builder?action=launch_preview', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });
                    const json = await res.json();
                    if (res.ok && json.ok && json.url) {
                        window.location.href = json.url;
                        return;
                    }
                    throw new Error(json.message || json.error || ('Request failed (' + res.status + ')'));
                } catch (err) {
                    console.error(err);
                }
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert('Could not open live preview. Try using smaller image files.');
            });
        });

        // Reset button state when returning via browser Back button (bfcache)
        window.addEventListener('pageshow', () => {
            launchBtns.forEach((btn) => {
                btn.disabled = false;
                if (btn.dataset.origHtml) {
                    btn.innerHTML = btn.dataset.origHtml;
                }
            });
        });

        applyPreviewTheme();
        syncDetails();
        renderProducts();
    </script>
</body>
</html>
