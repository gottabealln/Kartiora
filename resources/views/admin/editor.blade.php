@php
    $csrfToken = csrf_token();
    $storeUrl  = '/store/' . urlencode($vendor['subdomain'] ?? '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ $csrfToken }}">
    <title>Storefront Editor â€” {{ $vendor['name'] ?? 'Kartiora Studio' }}</title>
    <link rel="icon" type="image/png" href="/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --sf-bg: #F3F6FB;
            --sf-card: #FFFFFF;
            --sf-soft: #EEF3FF;
            --sf-border: #E2E8F0;
            --sf-ink: #0F172A;
            --sf-muted: #64748B;
            --sf-primary: #2563EB;
            --sf-primary-hover: #1D4ED8;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--sf-bg);
            color: var(--sf-ink);
            overflow-x: hidden;
        }
        /* Top Bar */
        .sfe-topbar {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: #FFFFFF;
            border-bottom: 1px solid var(--sf-border);
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .sfe-brand { display: flex; align-items: center; gap: 10px; }
        .sfe-back-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 10px;
            background: var(--sf-soft); color: var(--sf-primary);
            text-decoration: none; font-weight: 600; font-size: 0.84rem;
        }
        .sfe-back-btn:hover { background: #DCE7FF; color: var(--sf-primary-hover); }
        .sfe-title { font-weight: 800; font-size: 1rem; line-height: 1.1; }
        .sfe-sub { font-size: 0.74rem; color: var(--sf-muted); }

        .sfe-pill-group {
            display: inline-flex; align-items: center; gap: 4px;
            background: var(--sf-bg); padding: 4px; border-radius: 12px;
            border: 1px solid var(--sf-border);
        }
        .sfe-pill-btn {
            border: 0; background: transparent; color: var(--sf-muted);
            font-size: 0.78rem; font-weight: 600; padding: 5px 11px;
            border-radius: 8px; cursor: pointer; transition: all .15s;
        }
        .sfe-pill-btn.active {
            background: #FFFFFF; color: var(--sf-ink);
            box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
        }
        .sfe-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .sfe-status-dot {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.76rem; color: var(--sf-muted); font-weight: 500;
            padding: 4px 10px; border-radius: 999px; background: var(--sf-bg);
        }
        .sfe-status-dot .dot { width: 8px; height: 8px; border-radius: 50%; background: #10B981; }
        .sfe-status-dot.is-dirty .dot { background: #F59E0B; }

        /* Workspace Split View */
        .sfe-workspace {
            display: grid;
            grid-template-columns: 440px 1fr;
            height: calc(100vh - 61px);
            overflow: hidden;
        }
        .sfe-sidebar {
            background: var(--sf-bg);
            border-right: 1px solid var(--sf-border);
            overflow-y: auto;
            padding: 14px;
        }
        .sfe-preview-pane {
            background: #E8EEF7;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 16px;
            overflow: auto;
            position: relative;
        }
        .sfe-preview-shell {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 14px 40px rgba(15, 23, 42, .12);
            border: 1px solid rgba(15, 23, 42, .08);
            width: 100%;
            height: 100%;
            overflow: hidden;
            transition: width .22s ease;
            position: relative;
        }
        .sfe-preview-shell.is-mobile { width: 390px; max-width: 100%; border-radius: 28px; border: 6px solid #1E293B; }
        .sfe-preview-shell.is-tablet { width: 768px; max-width: 100%; border-radius: 20px; border: 4px solid #334155; }
        .sfe-preview-shell.is-desktop { width: 100%; }
        .sfe-preview-shell iframe { width: 100%; height: 100%; border: 0; background: #fff; }
        .sfe-preview-loader {
            position: absolute; inset: 0; background: rgba(255,255,255,.72);
            display: none; align-items: center; justify-content: center; z-index: 5;
            backdrop-filter: blur(2px);
        }
        .sfe-preview-loader.show { display: flex; }

        /* Accordion Cards */
        .sfe-acc-item {
            background: var(--sf-card);
            border: 1px solid var(--sf-border);
            border-radius: 14px;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .sfe-acc-btn {
            width: 100%; background: transparent; border: 0;
            padding: 12px 14px; display: flex; align-items: center; justify-content: space-between;
            font-weight: 700; font-size: 0.88rem; color: var(--sf-ink); cursor: pointer;
            text-align: left;
        }
        .sfe-acc-btn:hover { background: #F8FAFC; }
        .sfe-acc-btn .bi-chevron-down { transition: transform .18s; color: var(--sf-muted); }
        .sfe-acc-item.open .sfe-acc-btn .bi-chevron-down { transform: rotate(180deg); }
        .sfe-acc-body {
            display: none;
            padding: 0 14px 14px;
            border-top: 1px solid #F1F5F9;
        }
        .sfe-acc-item.open .sfe-acc-body { display: block; padding-top: 12px; }

        .sfe-label { font-size: 0.76rem; font-weight: 600; color: #334155; margin-bottom: 4px; display: block; }
        .sfe-subcard {
            background: #F8FAFC;
            border: 1px solid var(--sf-border);
            border-radius: 12px;
            padding: 10px;
            margin-bottom: 10px;
        }
        .sfe-img-thumb {
            width: 56px; height: 56px; border-radius: 10px; object-fit: cover;
            background: #E2E8F0; border: 1px solid var(--sf-border); flex-shrink: 0;
        }
        .sfe-dropzone {
            border: 2px dashed #CBD5E1; border-radius: 12px; padding: 18px;
            text-align: center; background: #F8FAFC; cursor: pointer; transition: all .15s;
        }
        .sfe-dropzone.dragover { border-color: var(--sf-primary); background: var(--sf-soft); }
        .sfe-media-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 8px;
            max-height: 240px; overflow-y: auto;
        }
        .sfe-media-tile {
            border: 2px solid transparent; border-radius: 10px; overflow: hidden;
            cursor: pointer; aspect-ratio: 1; background: #F1F5F9; padding: 0;
        }
        .sfe-media-tile:hover { border-color: var(--sf-primary); }
        .sfe-media-tile img { width: 100%; height: 100%; object-fit: cover; display: block; }

        /* Mobile responsive */
        .sfe-mobile-preview-fab { display: none; }
        @media (max-width: 991.98px) {
            html, body { max-width: 100vw; overflow-x: hidden; }
            .sfe-workspace { grid-template-columns: 1fr; height: auto; min-height: calc(100vh - 61px); overflow: visible; max-width: 100vw; }
            .sfe-sidebar { border-right: 0; padding-bottom: 88px; max-width: 100%; overflow-x: hidden; }
            .sfe-preview-pane {
                display: none; position: fixed; inset: 0; z-index: 1050;
                background: rgba(15, 23, 42, .75); padding: 12px;
            }
            .sfe-preview-pane.mobile-open { display: flex; }
            .sfe-mobile-preview-fab {
                display: inline-flex; align-items: center; justify-content: center;
                position: fixed; bottom: 16px; left: 50%; right: auto; transform: translateX(-50%);
                z-index: 1040; max-width: calc(100vw - 32px); white-space: nowrap;
                box-shadow: 0 10px 25px rgba(37, 99, 235, .35);
            }
        }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>

@if($isAdminDemo)
<div class="bg-warning-subtle text-dark text-center py-1 px-3 small fw-semibold border-bottom">
    <i class="bi bi-eye me-1"></i>Demo Preview Mode â€” You can test the live editor &amp; preview, but saving/publishing is disabled.
</div>
@endif

<!-- Top Action Bar -->
<header class="sfe-topbar">
    <div class="sfe-brand">
        <a href="/admin/store{{ $adminDemoParam }}" class="sfe-back-btn">
            <i class="bi bi-arrow-left"></i><span>Studio</span>
        </a>
        <div>
            <div class="sfe-title">Storefront Editor</div>
            <div class="sfe-sub">{{ $vendor['name'] }} Â· {{ $vendor['subdomain'] }}.com</div>
        </div>
    </div>

    <!-- Layout Switcher (Built-in + Dynamic Zip Themes, all per-theme scoped) -->
    <div class="sfe-pill-group" id="sfeThemeTabs" role="group" aria-label="Storefront layout switcher">
        @foreach(($availableThemes ?? []) as $tItem)
            <button type="button"
                    class="sfe-pill-btn {{ ($activeThemeKey ?? $uiTheme) === $tItem['key'] ? 'active' : '' }}"
                    data-theme="{{ $tItem['key'] }}"
                    data-theme-type="{{ $tItem['type'] ?? 'builtin' }}">
                {{ $tItem['name'] ?? $tItem['label'] ?? $tItem['key'] }}
            </button>
        @endforeach
    </div>

    <!-- Device Switcher (Desktop) -->
    <div class="sfe-pill-group d-none d-lg-inline-flex" role="group" aria-label="Preview device size">
        <button type="button" class="sfe-pill-btn" data-device="mobile" title="Mobile (390px)"><i class="bi bi-phone"></i></button>
        <button type="button" class="sfe-pill-btn" data-device="tablet" title="Tablet (768px)"><i class="bi bi-tablet"></i></button>
        <button type="button" class="sfe-pill-btn active" data-device="desktop" title="Desktop"><i class="bi bi-laptop"></i></button>
    </div>

    <!-- Actions -->
    <div class="sfe-actions">
        <span id="sfeStatusDot" class="sfe-status-dot">
            <span class="dot"></span>
            <span id="sfeStatusText">{{ $publishedVersion > 0 ? 'Published v' . $publishedVersion : 'Using defaults' }}</span>
        </span>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-toggle="modal" data-bs-target="#sfeHistoryModal" title="Version History">
            <i class="bi bi-clock-history"></i><span class="d-none d-xl-inline ms-1">History</span>
        </button>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary rounded-3 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-three-dots"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><button class="dropdown-item small" type="button" id="btnCopyFromTheme" data-bs-toggle="modal" data-bs-target="#sfeCopyThemeModal"><i class="bi bi-files me-2"></i>Copy Settings from Another Themeâ€¦</button></li>
                <li><button class="dropdown-item small" type="button" id="btnDiscardDraft"><i class="bi bi-arrow-counterclockwise me-2"></i>Discard Draft Changes</button></li>
                <li><button class="dropdown-item small text-danger" type="button" id="btnRevertDefault"><i class="bi bi-trash3 me-2"></i>Reset This Theme to Defaults</button></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item small" href="{{ $storeUrl }}" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Open Live Storefront</a></li>
            </ul>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" id="btnSaveDraft" {{ $isAdminDemo ? 'disabled' : '' }}>
            Save Draft
        </button>
        <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold px-3" id="btnPublish" {{ $isAdminDemo ? 'disabled' : '' }}>
            <i class="bi bi-rocket-takeoff me-1"></i>Publish
        </button>
    </div>
</header>

<!-- Main Split Workspace -->
<main class="sfe-workspace">
    <!-- Left Panel: Editor Form -->
    <aside class="sfe-sidebar" id="sfeEditorForm" aria-label="Storefront content controls">

        <!-- Categorised Section Toggle Bar -->
        <div class="d-flex flex-wrap gap-1 mb-3 p-2 rounded-3 border bg-white sticky-top" style="top:0;z-index:5;" id="sfeCatToggleBar" role="tablist" aria-label="Editor section categories">
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-2 py-1 sfe-cat-pill" data-cat="all" style="font-size:.73rem;font-weight:700;">All</button>
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 sfe-cat-pill" data-cat="header" style="font-size:.73rem;font-weight:600;">Header &amp; Hero</button>
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 sfe-cat-pill" data-cat="catalog" style="font-size:.73rem;font-weight:600;">Catalog</button>
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 sfe-cat-pill" data-cat="promos" style="font-size:.73rem;font-weight:600;">Promos</button>
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 sfe-cat-pill" data-cat="footer" style="font-size:.73rem;font-weight:600;">Footer</button>
        </div>

        <!-- Theme Switch Loading / Error Banner -->
        <div id="sfeSwitchAlert" class="alert alert-warning py-2 px-3 small d-none align-items-center justify-content-between mb-3" role="alert">
            <span id="sfeSwitchAlertText">Loading theme settingsâ€¦</span>
            <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 d-none" id="sfeSwitchRetryBtn">Retry</button>
        </div>

        <!-- Dynamic Theme Schema Panel (shown for uploaded zip themes) -->
        <section class="sfe-acc-item open d-none" id="sfeDynamicSchemaSection" data-section="theme_customizer">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-palette2 me-2 text-primary"></i><span id="sfeDynamicSchemaTitle">Theme Settings</span></span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body" id="sfeDynamicSchemaFields"></div>
        </section>

        <!-- 1. Announcement Bar -->
        <section class="sfe-acc-item open" data-section="announcement">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-megaphone me-2 text-primary"></i>Announcement Bar</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="annEnabled">
                    <label class="form-check-label small fw-semibold" for="annEnabled">Show announcement bar</label>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="annText">Announcement Text</label>
                    <input type="text" class="form-control form-control-sm" id="annText" maxlength="180" placeholder="Free shipping over â‚¹999 Â· 14-day hassle-free returns">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="annLink">Optional Link URL</label>
                    <input type="text" class="form-control form-control-sm" id="annLink" placeholder="#store-products-anchor or https://...">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="sfe-label" for="annBg">Background Override</label>
                        <input type="text" class="form-control form-control-sm" id="annBg" placeholder="#0F172A (auto if empty)">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="annColor">Text Color Override</label>
                        <input type="text" class="form-control form-control-sm" id="annColor" placeholder="#FFFFFF (auto if empty)">
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Header & Logo -->
        <section class="sfe-acc-item" data-section="header">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-window-dock me-2 text-primary"></i>Header &amp; Logo</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="d-flex flex-wrap gap-3 mb-2 pb-2 border-bottom">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="hdrShowLogo">
                        <label class="form-check-label small fw-semibold" for="hdrShowLogo">Show Logo</label>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="hdrShowStoreName">
                        <label class="form-check-label small fw-semibold" for="hdrShowStoreName">Show Store Name</label>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="hdrStoreName">Store Name Display</label>
                    <input type="text" class="form-control form-control-sm" id="hdrStoreName" maxlength="80">
                </div>
                <div class="mb-2">
                    <label class="sfe-label">Store Logo <span class="text-muted fw-normal">(256Ã—256 recommended)</span></label>
                    <div class="d-flex align-items-center gap-2">
                        <img id="hdrLogoPreview" class="sfe-img-thumb" src="" alt="Logo preview">
                        <div class="flex-grow-1">
                            <button type="button" class="btn btn-sm btn-outline-primary w-100 mb-1" id="btnPickHeaderLogo">
                                <i class="bi bi-image me-1"></i>Choose / Upload Logo
                            </button>
                            <input type="text" class="form-control form-control-sm" id="hdrLogoAlt" placeholder="Logo alt text">
                        </div>
                    </div>
                </div>
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" id="hdrShowSearch">
                    <label class="form-check-label small" for="hdrShowSearch">Show search bar / icon</label>
                </div>
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" id="hdrShowLoyalty">
                    <label class="form-check-label small" for="hdrShowLoyalty">Show wallet / loyalty points badge</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="hdrSticky">
                    <label class="form-check-label small" for="hdrSticky">Sticky header on scroll</label>
                </div>
            </div>
        </section>

        <!-- 3. Hero / Banners -->
        <section class="sfe-acc-item" data-section="hero">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-images me-2 text-primary"></i>Hero &amp; Banners</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="sfe-label" for="heroAlign">Text Alignment</label>
                        <select class="form-select form-select-sm" id="heroAlign">
                            <option value="left">Left</option>
                            <option value="center">Center</option>
                            <option value="right">Right</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="heroTextColor">Text Color</label>
                        <select class="form-select form-select-sm" id="heroTextColor">
                            <option value="auto">Auto Contrast</option>
                            <option value="light">Light (White)</option>
                            <option value="dark">Dark (Ink)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between">
                        <label class="sfe-label" for="heroOverlay">Overlay Darkness</label>
                        <span class="small text-muted" id="heroOverlayVal">45%</span>
                    </div>
                    <input type="range" class="form-range" min="0" max="85" step="5" id="heroOverlay">
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="heroAutoplay">
                    <label class="form-check-label small" for="heroAutoplay">Autoplay hero slider (when 2+ slides)</label>
                </div>

                <div id="heroSlidesList"></div>
                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btnAddHeroSlide">
                    <i class="bi bi-plus-lg me-1"></i>Add Hero Slide (max 5)
                </button>
            </div>
        </section>

        <!-- 4. Categories Section -->
        <section class="sfe-acc-item" data-section="categories">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-grid me-2 text-primary"></i>Categories Section</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="catEnabled">
                    <label class="form-check-label small fw-semibold" for="catEnabled">Show categories section</label>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="sfe-label" for="catTitle">Section Title</label>
                        <input type="text" class="form-control form-control-sm" id="catTitle" maxlength="80">
                    </div>
                    <div class="col-5">
                        <label class="sfe-label" for="catViewAll">"View all" Label</label>
                        <input type="text" class="form-control form-control-sm" id="catViewAll" maxlength="40">
                    </div>
                </div>
                <div id="categoriesList"></div>
            </div>
        </section>

        <!-- 5. Product Sections -->
        <section class="sfe-acc-item" data-section="products">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-box-seam me-2 text-primary"></i>Product Sections</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div id="productSectionsList"></div>
                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btnAddProductSection">
                    <i class="bi bi-plus-lg me-1"></i>Add Product Section
                </button>
            </div>
        </section>

        <!-- 6. Promo / Deal Block -->
        <section class="sfe-acc-item" data-section="promo">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-lightning-charge me-2 text-primary"></i>Promo / Deal Block</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="promoEnabled">
                    <label class="form-check-label small fw-semibold" for="promoEnabled">Show promo / deal spotlight</label>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="promoEyebrow">Eyebrow / Badge</label>
                    <input type="text" class="form-control form-control-sm" id="promoEyebrow" maxlength="60">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="promoHeadline">Headline</label>
                    <input type="text" class="form-control form-control-sm" id="promoHeadline" maxlength="120">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="promoText">Description</label>
                    <textarea class="form-control form-control-sm" id="promoText" rows="2" maxlength="280"></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="sfe-label" for="promoCtaLabel">CTA Label</label>
                        <input type="text" class="form-control form-control-sm" id="promoCtaLabel" maxlength="40">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="promoCtaLink">CTA Link</label>
                        <input type="text" class="form-control form-control-sm" id="promoCtaLink">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="promoCountdown">Optional Countdown End Date</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="promoCountdown">
                </div>
                <div>
                    <label class="sfe-label">Promo Image <span class="text-muted fw-normal">(900Ã—900 recommended)</span></label>
                    <div class="d-flex align-items-center gap-2">
                        <img id="promoImgPreview" class="sfe-img-thumb" src="" alt="Promo preview">
                        <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" id="btnPickPromoImg">
                            <i class="bi bi-image me-1"></i>Choose / Upload Image
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6b. Custom Dynamic Banners -->
        <section class="sfe-acc-item" data-section="custom_banners">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-megaphone-fill me-2 text-primary"></i>Custom Offer Banners</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <p class="small text-muted mb-2">Add custom offer or promo banners and choose exactly where each banner appears on your storefront.</p>
                <div id="customBannersList"></div>
                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="btnAddCustomBanner">
                    <i class="bi bi-plus-lg me-1"></i>Add Offer Banner (max 6)
                </button>
            </div>
        </section>

        <!-- 7. Footer -->
        <section class="sfe-acc-item" data-section="footer">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-layout-text-window-reverse me-2 text-primary"></i>Footer &amp; Policies</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="ftrEnabled">
                    <label class="form-check-label small fw-semibold" for="ftrEnabled">Show storefront footer</label>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrAbout">About Text</label>
                    <textarea class="form-control form-control-sm" id="ftrAbout" rows="2" maxlength="300"></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="sfe-label" for="ftrEmail">Contact Email</label>
                        <input type="email" class="form-control form-control-sm" id="ftrEmail">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="ftrPhone">Phone / WhatsApp</label>
                        <input type="text" class="form-control form-control-sm" id="ftrPhone">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrAddress">Address</label>
                    <input type="text" class="form-control form-control-sm" id="ftrAddress">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="sfe-label" for="ftrShipping">Shipping Policy</label>
                        <input type="text" class="form-control form-control-sm" id="ftrShipping">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="ftrReturn">Return Policy</label>
                        <input type="text" class="form-control form-control-sm" id="ftrReturn">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrInstagram">Instagram URL</label>
                    <input type="url" class="form-control form-control-sm" id="ftrInstagram" placeholder="https://instagram.com/...">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrFacebook">Facebook URL</label>
                    <input type="url" class="form-control form-control-sm" id="ftrFacebook" placeholder="https://facebook.com/...">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrTwitter">X / Twitter URL</label>
                    <input type="url" class="form-control form-control-sm" id="ftrTwitter" placeholder="https://x.com/...">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="ftrYoutube">YouTube URL</label>
                    <input type="url" class="form-control form-control-sm" id="ftrYoutube" placeholder="https://youtube.com/...">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="sfe-label" for="ftrCol1">Col 1 Title</label>
                        <input type="text" class="form-control form-control-sm" id="ftrCol1" placeholder="Account">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="ftrCol2">Col 2 Title</label>
                        <input type="text" class="form-control form-control-sm" id="ftrCol2" placeholder="Quick Links">
                    </div>
                </div>
                <div>
                    <label class="sfe-label" for="ftrCopyright">Copyright Bar Text</label>
                    <input type="text" class="form-control form-control-sm" id="ftrCopyright" placeholder="Â© 2026, YOUR STORE. All rights reserved">
                </div>
            </div>
        </section>

        <!-- 8. Floating Widgets -->
        <section class="sfe-acc-item" data-section="widgets">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-chat-dots me-2 text-primary"></i>Floating Widgets</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="wdgChatEnabled">
                    <label class="form-check-label small fw-semibold" for="wdgChatEnabled">Show floating chat button</label>
                </div>
                <div class="mb-3">
                    <label class="sfe-label" for="wdgChatLabel">Chat Button Label</label>
                    <input type="text" class="form-control form-control-sm" id="wdgChatLabel" maxlength="40">
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="wdgNotifEnabled">
                    <label class="form-check-label small fw-semibold" for="wdgNotifEnabled">Show notification opt-in prompt</label>
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="wdgNotifTitle">Prompt Title</label>
                    <input type="text" class="form-control form-control-sm" id="wdgNotifTitle" maxlength="80">
                </div>
                <div class="mb-2">
                    <label class="sfe-label" for="wdgNotifMsg">Prompt Message</label>
                    <input type="text" class="form-control form-control-sm" id="wdgNotifMsg" maxlength="200">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="sfe-label" for="wdgNotifAccept">Accept Label</label>
                        <input type="text" class="form-control form-control-sm" id="wdgNotifAccept" maxlength="30">
                    </div>
                    <div class="col-6">
                        <label class="sfe-label" for="wdgNotifDismiss">Dismiss Label</label>
                        <input type="text" class="form-control form-control-sm" id="wdgNotifDismiss" maxlength="30">
                    </div>
                </div>
            </div>
        </section>

        <!-- 9. Section Order -->
        <section class="sfe-acc-item" data-section="order">
            <button type="button" class="sfe-acc-btn">
                <span><i class="bi bi-list-ol me-2 text-primary"></i>Section Order &amp; Visibility</span>
                <i class="bi bi-chevron-down"></i>
            </button>
            <div class="sfe-acc-body">
                <p class="small text-muted mb-2">Reorder homepage sections or toggle any section on/off.</p>
                <div id="sectionOrderList"></div>
            </div>
        </section>

    </aside>

    <!-- Right Panel: Real Storefront Live Preview -->
    <section class="sfe-preview-pane" id="sfePreviewPane" aria-label="Live storefront preview">
        <div class="d-flex d-lg-none justify-content-between align-items-center w-100 mb-2 text-white">
            <span class="fw-bold small"><i class="bi bi-eye me-1"></i>Live Preview</span>
            <button type="button" class="btn btn-sm btn-light rounded-pill" id="btnCloseMobilePreview">
                <i class="bi bi-x-lg me-1"></i>Close
            </button>
        </div>
        <div class="sfe-preview-shell is-desktop" id="sfePreviewShell">
            <div class="sfe-preview-loader" id="sfePreviewLoader">
                <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Updating preview...</span></div>
            </div>
            <iframe id="sfePreviewFrame" title="Live Storefront Preview" sandbox="allow-scripts allow-same-origin"></iframe>
        </div>
    </section>
</main>

<!-- Mobile Preview FAB -->
<button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold sfe-mobile-preview-fab" id="btnOpenMobilePreview">
    <i class="bi bi-eye me-2"></i>Preview
</button>

<!-- Image Picker & Media Library Modal -->
<div class="modal fade" id="sfeImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h6 class="modal-title fw-bold mb-0">Select or Upload Image</h6>
                    <div class="small text-muted" id="sfeImageRecHint">Recommended: 1200Ã—1600 Â· Max 5 MB (auto-optimized to WebP)</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="sfe-dropzone mb-3" id="sfeDropzone">
                    <i class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
                    <div class="fw-semibold small mt-1">Drag &amp; drop an image here, or click to browse</div>
                    <div class="text-muted" style="font-size:0.74rem;">JPG, PNG, WebP, GIF up to 5 MB</div>
                    <input type="file" id="sfeFileInput" accept="image/*" class="d-none">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-7">
                        <label class="sfe-label" for="sfeModalImgUrl">Image URL</label>
                        <input type="text" class="form-control form-control-sm" id="sfeModalImgUrl" placeholder="https://... or /uploads/...">
                    </div>
                    <div class="col-md-5">
                        <label class="sfe-label" for="sfeModalFocal">Focal Point</label>
                        <select class="form-select form-select-sm" id="sfeModalFocal">
                            <option value="50% 50%">Center (50% 50%)</option>
                            <option value="50% 20%">Top (50% 20%)</option>
                            <option value="50% 80%">Bottom (50% 80%)</option>
                            <option value="20% 50%">Left (20% 50%)</option>
                            <option value="80% 50%">Right (80% 50%)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="sfe-label" for="sfeModalImgAlt">Alt Text (accessibility)</label>
                    <input type="text" class="form-control form-control-sm" id="sfeModalImgAlt" maxlength="140" placeholder="Describe this image for screen readers">
                </div>

                <div class="fw-bold small mb-2">Store Media Library</div>
                <div class="sfe-media-grid" id="sfeMediaGrid"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary rounded-3 px-3" id="btnApplyModalImage">Apply Image</button>
            </div>
        </div>
    </div>
</div>

<!-- Version History Modal -->
<div class="modal fade" id="sfeHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Published Version History</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-0" id="sfeVersionsList"></div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="position-fixed bottom-0 start-50 translate-middle-x p-3" style="z-index:1080;">
    <div id="sfeToast" class="toast align-items-center text-bg-dark border-0 rounded-3" role="alert">
        <div class="d-flex">
            <div class="toast-body small fw-semibold" id="sfeToastMsg">Saved!</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<!-- Copy Settings from Another Theme Modal -->
<div class="modal fade" id="sfeCopyThemeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold"><i class="bi bi-files me-2 text-primary"></i>Copy Settings into <span id="sfeCopyTargetName">current theme</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="small text-muted mb-3">Only compatible settings that exist in both themes with matching types will be copied into your current theme's draft. Your live storefront will not change until you click <strong>Publish</strong>.</p>
                <label class="sfe-label" for="sfeCopySourceSelect">Copy from theme</label>
                <select class="form-select form-select-sm" id="sfeCopySourceSelect"></select>
            </div>
            <div class="modal-footer border-0 pt-1">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary fw-semibold" id="btnConfirmCopyTheme" {{ $isAdminDemo ? 'disabled' : '' }}>Copy Compatible Settings</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const IS_DEMO = @json($isAdminDemo);
    const ALL_PRODUCTS = @json($products);
    const AVAILABLE_THEMES = Object.values(@json($availableThemes ?? []));
    let state = @json($draft);
    let currentTheme = @json($activeThemeKey ?? $uiTheme);
    let currentEtag = @json($etag ?? null);
    let currentSchema = @json($themeSchema ?? ['type' => 'builtin', 'sections' => []]);
    let mediaLibrary = @json($mediaLibrary);
    let versions = @json($versions);
    let isDirty = false;
    let isSwitching = false;
    let lastFailedTheme = null;
    let previewTimer = null;
    let autosaveAbort = null;
    let imageCallback = null;

    const $ = (id) => document.getElementById(id);
    const toastEl = $('sfeToast');
    const toast = new bootstrap.Toast(toastEl, { delay: 2800 });
    const imgModal = new bootstrap.Modal($('sfeImageModal'));

    function notify(msg) {
        $('sfeToastMsg').textContent = msg;
        toast.show();
    }

    function markDirty(dirty = true) {
        isDirty = dirty;
        const dot = $('sfeStatusDot');
        if (dirty) {
            dot.classList.add('is-dirty');
            $('sfeStatusText').textContent = 'Unsaved draft';
        } else {
            dot.classList.remove('is-dirty');
        }
        schedulePreview();
    }

    window.addEventListener('beforeunload', (e) => {
        if (isDirty && !IS_DEMO) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Accordion toggle
    document.querySelectorAll('.sfe-acc-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.sfe-acc-item').classList.toggle('open');
        });
    });

    // Apply schema-driven section visibility & dynamic theme customizer fields
    function applySchemaPanels() {
        const isDynamic = currentSchema && currentSchema.type === 'dynamic';
        const dynSec = $('sfeDynamicSchemaSection');
        const dynFields = $('sfeDynamicSchemaFields');
        const dynTitle = $('sfeDynamicSchemaTitle');
        const allowedSections = (currentSchema && Array.isArray(currentSchema.sections))
            ? currentSchema.sections.map(s => (typeof s === 'string' ? s : (s && s.key ? s.key : ''))).filter(Boolean)
            : null;

        // Show/hide built-in accordion sections based on theme schema
        document.querySelectorAll('#sfeEditorForm > section.sfe-acc-item[data-section]').forEach(sec => {
            const key = sec.dataset.section;
            if (key === 'theme_customizer') return;
            if (isDynamic) {
                const sharedAllowed = ['announcement', 'header', 'footer'];
                sec.classList.toggle('d-none', !sharedAllowed.includes(key));
            } else if (allowedSections && allowedSections.length > 0) {
                sec.classList.toggle('d-none', !allowedSections.includes(key));
            } else {
                sec.classList.remove('d-none');
            }
        });

        if (isDynamic && dynSec && dynFields) {
            dynSec.classList.remove('d-none');
            if (dynTitle) dynTitle.textContent = (currentSchema.name || currentTheme) + ' Settings';
            const schemaDefs = Array.isArray(currentSchema.settings) ? currentSchema.settings : [];
            const customValues = (state && typeof state.theme_customizer === 'object' && state.theme_customizer) ? state.theme_customizer : {};
            if (!schemaDefs.length) {
                dynFields.innerHTML = '<div class="text-muted small">This theme has no customizer settings defined in theme.json.</div>';
            } else {
                dynFields.innerHTML = schemaDefs.map(def => {
                    const k = String(def.key || '');
                    const label = esc(def.label || k);
                    const type = String(def.type || 'text');
                    const val = (k in customValues) ? customValues[k] : (def.default ?? '');
                    if (type === 'boolean') {
                        return `<div class="form-check form-switch mb-2">
                            <input class="form-check-input sfe-dyn-input" type="checkbox" data-dyn-key="${esc(k)}" data-dyn-type="boolean" ${val ? 'checked' : ''}>
                            <label class="form-check-label small fw-semibold">${label}</label>
                        </div>`;
                    }
                    if (type === 'color') {
                        return `<div class="mb-2">
                            <label class="sfe-label">${label}</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" class="form-control form-control-color form-control-sm sfe-dyn-input" data-dyn-key="${esc(k)}" data-dyn-type="color" value="${esc(String(val || '#111111'))}" style="width:42px;height:30px;">
                                <input type="text" class="form-control form-control-sm sfe-dyn-text" data-dyn-key="${esc(k)}" value="${esc(String(val || ''))}">
                            </div>
                        </div>`;
                    }
                    if (type === 'textarea') {
                        return `<div class="mb-2">
                            <label class="sfe-label">${label}</label>
                            <textarea class="form-control form-control-sm sfe-dyn-input" rows="2" data-dyn-key="${esc(k)}" data-dyn-type="textarea">${esc(String(val || ''))}</textarea>
                        </div>`;
                    }
                    if (type === 'select' && Array.isArray(def.options)) {
                        const opts = def.options.map(o => {
                            const ov = typeof o === 'object' ? (o.value ?? '') : o;
                            const ol = typeof o === 'object' ? (o.label ?? ov) : o;
                            return `<option value="${esc(String(ov))}" ${String(val) === String(ov) ? 'selected' : ''}>${esc(String(ol))}</option>`;
                        }).join('');
                        return `<div class="mb-2">
                            <label class="sfe-label">${label}</label>
                            <select class="form-select form-select-sm sfe-dyn-input" data-dyn-key="${esc(k)}" data-dyn-type="select">${opts}</select>
                        </div>`;
                    }
                    const inputType = type === 'number' ? 'number' : 'text';
                    return `<div class="mb-2">
                        <label class="sfe-label">${label}</label>
                        <input type="${inputType}" class="form-control form-control-sm sfe-dyn-input" data-dyn-key="${esc(k)}" data-dyn-type="${esc(type)}" value="${esc(String(val ?? ''))}">
                    </div>`;
                }).join('');

                dynFields.querySelectorAll('.sfe-dyn-input').forEach(inp => {
                    const evt = (inp.type === 'checkbox' || inp.tagName === 'SELECT') ? 'change' : 'input';
                    inp.addEventListener(evt, () => {
                        if (!state.theme_customizer || typeof state.theme_customizer !== 'object') {
                            state.theme_customizer = {};
                        }
                        const k = inp.dataset.dynKey;
                        const t = inp.dataset.dynType;
                        state.theme_customizer[k] = t === 'boolean' ? inp.checked : (t === 'number' ? Number(inp.value) : inp.value);
                        if (t === 'color') {
                            const txt = dynFields.querySelector(`.sfe-dyn-text[data-dyn-key="${k}"]`);
                            if (txt) txt.value = inp.value;
                        }
                        markDirty(true);
                    });
                });
                dynFields.querySelectorAll('.sfe-dyn-text').forEach(txt => {
                    txt.addEventListener('input', () => {
                        if (!state.theme_customizer || typeof state.theme_customizer !== 'object') {
                            state.theme_customizer = {};
                        }
                        const k = txt.dataset.dynKey;
                        state.theme_customizer[k] = txt.value;
                        markDirty(true);
                    });
                });
            }
        } else if (dynSec) {
            dynSec.classList.add('d-none');
        }
    }

    function setSwitchAlert(msg, isError = false, showRetry = false) {
        const box = $('sfeSwitchAlert');
        const txt = $('sfeSwitchAlertText');
        const btn = $('sfeSwitchRetryBtn');
        if (!box || !txt) return;
        if (!msg) {
            box.classList.add('d-none');
            box.classList.remove('d-flex');
            return;
        }
        box.classList.remove('d-none', 'alert-warning', 'alert-danger');
        box.classList.add('d-flex', isError ? 'alert-danger' : 'alert-warning');
        txt.textContent = msg;
        if (btn) btn.classList.toggle('d-none', !showRetry);
    }

    // Safe per-theme switcher: cancels in-flight autosave, flushes dirty draft to outgoing theme, fetches incoming theme state
    async function switchTheme(newTheme) {
        if (!newTheme || newTheme === currentTheme || isSwitching) return;
        isSwitching = true;
        lastFailedTheme = null;

        if (previewTimer) { clearTimeout(previewTimer); previewTimer = null; }
        if (autosaveAbort) { autosaveAbort.abort(); autosaveAbort = null; }

        setSwitchAlert('Switching themeâ€¦', false, false);

        try {
            if (isDirty && !IS_DEMO) {
                await saveDraft(true, currentTheme);
            }

            const res = await fetch('/admin/editor/state?theme=' + encodeURIComponent(newTheme) + (IS_DEMO ? '&preview=demo' : ''), {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || ('HTTP ' + res.status));
            }

            currentTheme = data.theme_key || newTheme;
            currentEtag = data.etag || null;
            currentSchema = data.schema || { type: 'builtin', sections: [] };
            state = data.draft || {};
            versions = data.versions || [];
            isDirty = false;

            document.querySelectorAll('#sfeThemeTabs [data-theme]').forEach(b => {
                b.classList.toggle('active', b.dataset.theme === currentTheme);
            });
            $('sfeStatusDot').classList.remove('is-dirty');
            $('sfeStatusText').textContent = data.published_version > 0
                ? ('Published v' + data.published_version)
                : (data.has_draft ? 'Draft loaded' : 'Using defaults');

            applySchemaPanels();
            hydrateForm();
            renderVersions();
            setSwitchAlert(null);
            refreshPreview();
        } catch (err) {
            console.error('Theme switch error', err);
            lastFailedTheme = newTheme;
            setSwitchAlert('Failed to load theme "' + newTheme + '": ' + (err.message || 'Network error'), true, true);
        } finally {
            isSwitching = false;
        }
    }

    if ($('sfeSwitchRetryBtn')) {
        $('sfeSwitchRetryBtn').addEventListener('click', () => {
            if (lastFailedTheme) switchTheme(lastFailedTheme);
        });
    }

    // Layout switcher
    document.querySelectorAll('#sfeThemeTabs [data-theme]').forEach(btn => {
        btn.addEventListener('click', () => {
            switchTheme(btn.dataset.theme);
        });
    });

    // Device switcher
    document.querySelectorAll('[data-device]').forEach(btn => {
        btn.addEventListener('click', () => {
            const dev = btn.dataset.device;
            document.querySelectorAll('[data-device]').forEach(b => b.classList.toggle('active', b === btn));
            const shell = $('sfePreviewShell');
            shell.classList.remove('is-mobile', 'is-tablet', 'is-desktop');
            shell.classList.add('is-' + dev);
        });
    });

    // Mobile preview sheet
    $('btnOpenMobilePreview').addEventListener('click', () => $('sfePreviewPane').classList.add('mobile-open'));
    $('btnCloseMobilePreview').addEventListener('click', () => $('sfePreviewPane').classList.remove('mobile-open'));

    // Populate static form fields from state
    function hydrateForm() {
        const a = state.announcement || {};
        $('annEnabled').checked = !!a.enabled;
        $('annText').value = a.text || '';
        $('annLink').value = a.link || '';
        $('annBg').value = a.bg_color || '';
        $('annColor').value = a.text_color || '';

        const h = state.header || {};
        $('hdrShowLogo').checked = h.show_logo !== false;
        $('hdrShowStoreName').checked = h.show_store_name !== false;
        $('hdrStoreName').value = h.store_name || '';
        $('hdrLogoPreview').src = h.logo || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Logo';
        $('hdrLogoAlt').value = h.logo_alt || '';
        $('hdrShowSearch').checked = !!h.show_search;
        $('hdrShowLoyalty').checked = !!h.show_loyalty;
        $('hdrSticky').checked = !!h.sticky;

        const hr = state.hero || {};
        $('heroAlign').value = hr.text_alignment || 'center';
        $('heroTextColor').value = hr.text_color || 'auto';
        $('heroOverlay').value = hr.overlay_darkness ?? 45;
        $('heroOverlayVal').textContent = (hr.overlay_darkness ?? 45) + '%';
        $('heroAutoplay').checked = !!hr.autoplay;
        renderHeroSlides();

        const c = state.categories || {};
        $('catEnabled').checked = !!c.enabled;
        $('catTitle').value = c.title || '';
        $('catViewAll').value = c.view_all_label || '';
        renderCategories();

        renderProductSections();

        const p = state.promo || {};
        $('promoEnabled').checked = !!p.enabled;
        $('promoEyebrow').value = p.eyebrow || '';
        $('promoHeadline').value = p.headline || '';
        $('promoText').value = p.text || '';
        $('promoCtaLabel').value = p.cta_label || '';
        $('promoCtaLink').value = p.cta_link || '';
        $('promoCountdown').value = p.countdown_end || '';
        $('promoImgPreview').src = p.image || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Promo';

        const f = state.footer || {};
        $('ftrEnabled').checked = !!f.enabled;
        $('ftrAbout').value = f.about_text || '';
        $('ftrEmail').value = f.contact_email || '';
        $('ftrPhone').value = f.contact_phone || '';
        $('ftrAddress').value = f.address || '';
        $('ftrShipping').value = f.shipping_text || '';
        $('ftrReturn').value = f.return_text || '';
        $('ftrInstagram').value = f.instagram || '';
        $('ftrFacebook').value = f.facebook || '';
        $('ftrTwitter').value = f.twitter || '';
        $('ftrYoutube').value = f.youtube || '';
        $('ftrCol1').value = f.col1_title || 'Account';
        $('ftrCol2').value = f.col2_title || 'Quick Links';
        $('ftrCopyright').value = f.copyright || '';

        const w = state.widgets || {};
        $('wdgChatEnabled').checked = !!w.chat_enabled;
        $('wdgChatLabel').value = w.chat_label || '';
        $('wdgNotifEnabled').checked = !!w.notif_enabled;
        $('wdgNotifTitle').value = w.notif_title || '';
        $('wdgNotifMsg').value = w.notif_message || '';
        $('wdgNotifAccept').value = w.notif_accept_label || '';
        $('wdgNotifDismiss').value = w.notif_dismiss_label || '';

        renderSectionOrder();
        renderCustomBanners();
        renderVersions();
    }

    function bindInput(id, setter) {
        const el = $(id);
        const evt = (el.type === 'checkbox' || el.tagName === 'SELECT') ? 'change' : 'input';
        el.addEventListener(evt, () => {
            setter(el.type === 'checkbox' ? el.checked : el.value);
            markDirty(true);
        });
    }

    bindInput('annEnabled', v => state.announcement.enabled = v);
    bindInput('annText', v => state.announcement.text = v);
    bindInput('annLink', v => state.announcement.link = v);
    bindInput('annBg', v => state.announcement.bg_color = v);
    bindInput('annColor', v => state.announcement.text_color = v);

    bindInput('hdrStoreName', v => state.header.store_name = v);
    $('hdrShowLogo').addEventListener('change', (e) => {
        if (!e.target.checked && !$('hdrShowStoreName').checked) {
            e.target.checked = true;
            notify('At least one of Logo or Store Name must stay enabled.');
            return;
        }
        state.header.show_logo = e.target.checked;
        markDirty(true);
    });
    $('hdrShowStoreName').addEventListener('change', (e) => {
        if (!e.target.checked && !$('hdrShowLogo').checked) {
            e.target.checked = true;
            notify('At least one of Logo or Store Name must stay enabled.');
            return;
        }
        state.header.show_store_name = e.target.checked;
        markDirty(true);
    });
    bindInput('hdrLogoAlt', v => state.header.logo_alt = v);
    bindInput('hdrShowSearch', v => state.header.show_search = v);
    bindInput('hdrShowLoyalty', v => state.header.show_loyalty = v);
    bindInput('hdrSticky', v => state.header.sticky = v);

    bindInput('heroAlign', v => state.hero.text_alignment = v);
    bindInput('heroTextColor', v => state.hero.text_color = v);
    bindInput('heroOverlay', v => { state.hero.overlay_darkness = parseInt(v, 10); $('heroOverlayVal').textContent = v + '%'; });
    bindInput('heroAutoplay', v => state.hero.autoplay = v);

    bindInput('catEnabled', v => state.categories.enabled = v);
    bindInput('catTitle', v => state.categories.title = v);
    bindInput('catViewAll', v => state.categories.view_all_label = v);

    bindInput('promoEnabled', v => state.promo.enabled = v);
    bindInput('promoEyebrow', v => state.promo.eyebrow = v);
    bindInput('promoHeadline', v => state.promo.headline = v);
    bindInput('promoText', v => state.promo.text = v);
    bindInput('promoCtaLabel', v => state.promo.cta_label = v);
    bindInput('promoCtaLink', v => state.promo.cta_link = v);
    bindInput('promoCountdown', v => state.promo.countdown_end = v);

    bindInput('ftrEnabled', v => state.footer.enabled = v);
    bindInput('ftrAbout', v => state.footer.about_text = v);
    bindInput('ftrEmail', v => state.footer.contact_email = v);
    bindInput('ftrPhone', v => state.footer.contact_phone = v);
    bindInput('ftrAddress', v => state.footer.address = v);
    bindInput('ftrShipping', v => state.footer.shipping_text = v);
    bindInput('ftrReturn', v => state.footer.return_text = v);
    bindInput('ftrInstagram', v => state.footer.instagram = v);
    bindInput('ftrFacebook', v => state.footer.facebook = v);
    bindInput('ftrTwitter', v => state.footer.twitter = v);
    bindInput('ftrYoutube', v => state.footer.youtube = v);
    bindInput('ftrCol1', v => state.footer.col1_title = v);
    bindInput('ftrCol2', v => state.footer.col2_title = v);
    bindInput('ftrCopyright', v => state.footer.copyright = v);

    // Categorised Section Toggle Bar â€” filters & expands matching section editors
    (function () {
        const catMap = {
            header:  ['announcement', 'header', 'hero'],
            catalog: ['categories', 'products'],
            promos:  ['promo', 'banners'],
            footer:  ['footer', 'widgets'],
        };
        document.querySelectorAll('.sfe-cat-pill').forEach(btn => {
            btn.addEventListener('click', () => {
                const cat = btn.dataset.cat || 'all';
                document.querySelectorAll('.sfe-cat-pill').forEach(b => {
                    const active = b === btn;
                    b.classList.toggle('btn-primary', active);
                    b.classList.toggle('btn-light', !active);
                    b.classList.toggle('border', !active);
                });
                const allowed = catMap[cat] || null;
                document.querySelectorAll('#sfeEditorForm .sfe-acc-item').forEach(sec => {
                    const key = sec.dataset.section || '';
                    if (!allowed) {
                        sec.style.display = '';
                    } else if (allowed.includes(key)) {
                        sec.style.display = '';
                        sec.classList.add('open');
                    } else {
                        sec.style.display = 'none';
                        sec.classList.remove('open');
                    }
                });
            });
        });
    })();

    bindInput('wdgChatEnabled', v => state.widgets.chat_enabled = v);
    bindInput('wdgChatLabel', v => state.widgets.chat_label = v);
    bindInput('wdgNotifEnabled', v => state.widgets.notif_enabled = v);
    bindInput('wdgNotifTitle', v => state.widgets.notif_title = v);
    bindInput('wdgNotifMsg', v => state.widgets.notif_message = v);
    bindInput('wdgNotifAccept', v => state.widgets.notif_accept_label = v);
    bindInput('wdgNotifDismiss', v => state.widgets.notif_dismiss_label = v);

    // Render Hero Slides
    function renderHeroSlides() {
        const wrap = $('heroSlidesList');
        wrap.innerHTML = '';
        const slides = state.hero.slides || [];
        slides.forEach((s, idx) => {
            const card = document.createElement('div');
            card.className = 'sfe-subcard';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small">Slide ${idx + 1}</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-up="${idx}" ${idx === 0 ? 'disabled' : ''} aria-label="Move slide up"><i class="bi bi-arrow-up"></i></button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-down="${idx}" ${idx === slides.length - 1 ? 'disabled' : ''} aria-label="Move slide down"><i class="bi bi-arrow-down"></i></button>
                        <button type="button" class="btn btn-outline-danger py-0 px-1" data-del="${idx}" ${slides.length <= 1 ? 'disabled' : ''} aria-label="Delete slide"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img class="sfe-img-thumb" src="${s.image || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Hero'}" alt="">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-pick-slide="${idx}">
                        <i class="bi bi-image me-1"></i>Hero Image (1200Ã—1600)
                    </button>
                </div>
                <input type="text" class="form-control form-control-sm mb-1" data-field="eyebrow" value="${esc(s.eyebrow)}" placeholder="Eyebrow / Badge (e.g. NEW DROP)">
                <input type="text" class="form-control form-control-sm mb-1" data-field="headline" value="${esc(s.headline)}" placeholder="Headline">
                <input type="text" class="form-control form-control-sm mb-1" data-field="subheadline" value="${esc(s.subheadline)}" placeholder="Subheadline">
                <div class="row g-1 mb-1">
                    <div class="col-5"><input type="text" class="form-control form-control-sm" data-field="cta_label" value="${esc(s.cta_label)}" placeholder="Button Label"></div>
                    <div class="col-7"><input type="text" class="form-control form-control-sm" data-field="cta_link" value="${esc(s.cta_link)}" placeholder="Redirect URL or #anchor"></div>
                </div>
                <select class="form-select form-select-sm" data-quick-link="${idx}" aria-label="Quick redirect target">
                    <option value="">Quick pick redirect targetâ€¦</option>
                    <option value="#store-products-anchor">Products Section (#store-products-anchor)</option>
                    <option value="/store/{{ urlencode($vendor['subdomain'] ?? '') }}/categories">All Categories Page</option>
                    <option value="/store/{{ urlencode($vendor['subdomain'] ?? '') }}/products">All Products Page</option>
                    ${ALL_PRODUCTS.map(pr => {
                        const orig = parseFloat(pr.original_price || 0);
                        const prc = parseFloat(pr.price || 0);
                        const pct = (orig > prc && orig > 0) ? Math.round(((orig - prc) / orig) * 100) : 0;
                        const tag = pct > 0 ? ` (${pct}% OFF)` : '';
                        return `<option value="/store/{{ urlencode($vendor['subdomain'] ?? '') }}/product/${pr.id}">Product: ${esc(pr.name)}${tag}</option>`;
                    }).join('')}
                </select>
            `;
            card.querySelectorAll('[data-field]').forEach(inp => {
                inp.addEventListener('input', () => {
                    state.hero.slides[idx][inp.dataset.field] = inp.value;
                    markDirty(true);
                });
            });
            card.querySelector('[data-quick-link]')?.addEventListener('change', (e) => {
                if (!e.target.value) return;
                state.hero.slides[idx].cta_link = e.target.value;
                card.querySelector('[data-field="cta_link"]').value = e.target.value;
                e.target.value = '';
                markDirty(true);
            });
            card.querySelector('[data-up]')?.addEventListener('click', () => {
                if (idx > 0) { [slides[idx - 1], slides[idx]] = [slides[idx], slides[idx - 1]]; renderHeroSlides(); markDirty(true); }
            });
            card.querySelector('[data-down]')?.addEventListener('click', () => {
                if (idx < slides.length - 1) { [slides[idx + 1], slides[idx]] = [slides[idx], slides[idx + 1]]; renderHeroSlides(); markDirty(true); }
            });
            card.querySelector('[data-del]')?.addEventListener('click', () => {
                if (slides.length > 1) { slides.splice(idx, 1); renderHeroSlides(); markDirty(true); }
            });
            card.querySelector('[data-pick-slide]')?.addEventListener('click', () => {
                openImageModal({
                    url: s.image || '', alt: s.image_alt || '', focal: s.focal_point || '50% 50%',
                    hint: 'Hero Slide: 1200Ã—1600 (Editorial) or 1400Ã—700 (Classic/Boutique) recommended'
                }, (res) => {
                    s.image = res.url; s.image_alt = res.alt; s.focal_point = res.focal;
                    renderHeroSlides(); markDirty(true);
                });
            });
            wrap.appendChild(card);
        });
        $('btnAddHeroSlide').disabled = slides.length >= 5;
    }

    $('btnAddHeroSlide').addEventListener('click', () => {
        if (state.hero.slides.length >= 5) return;
        state.hero.slides.push({
            id: 'slide-' + Date.now(),
            eyebrow: 'FEATURED',
            headline: 'New Season Collection',
            subheadline: 'Explore our latest arrivals crafted for everyday living.',
            cta_label: 'Shop Now â†’',
            cta_link: '#store-products-anchor',
            image: state.hero.slides[0]?.image || '',
            image_alt: 'Hero slide',
            focal_point: '50% 50%'
        });
        renderHeroSlides();
        markDirty(true);
    });

    // Render Categories
    function renderCategories() {
        const wrap = $('categoriesList');
        wrap.innerHTML = '';
        const items = state.categories.items || [];
        if (!items.length) {
            wrap.innerHTML = '<div class="small text-muted">Add products with categories to customize category tiles.</div>';
            return;
        }
        items.forEach((cat, idx) => {
            const row = document.createElement('div');
            row.className = 'sfe-subcard d-flex align-items-center gap-2';
            row.innerHTML = `
                <input class="form-check-input mt-0" type="checkbox" ${cat.enabled ? 'checked' : ''} aria-label="Show ${esc(cat.name)}">
                <img class="sfe-img-thumb" style="width:40px;height:40px;" src="${cat.image || 'https://placehold.co/80x80/EEF3FF/2563EB?text=Cat'}" alt="">
                <div class="flex-grow-1 small fw-semibold text-truncate">${esc(cat.name)}</div>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-pick="${idx}" title="Change image"><i class="bi bi-image"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-up="${idx}" ${idx === 0 ? 'disabled' : ''}><i class="bi bi-arrow-up"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-down="${idx}" ${idx === items.length - 1 ? 'disabled' : ''}><i class="bi bi-arrow-down"></i></button>
            `;
            row.querySelector('input[type="checkbox"]').addEventListener('change', (e) => { cat.enabled = e.target.checked; markDirty(true); });
            row.querySelector('[data-up]').addEventListener('click', () => {
                if (idx > 0) { [items[idx - 1], items[idx]] = [items[idx], items[idx - 1]]; renderCategories(); markDirty(true); }
            });
            row.querySelector('[data-down]').addEventListener('click', () => {
                if (idx < items.length - 1) { [items[idx + 1], items[idx]] = [items[idx], items[idx + 1]]; renderCategories(); markDirty(true); }
            });
            row.querySelector('[data-pick]').addEventListener('click', () => {
                openImageModal({ url: cat.image || '', alt: cat.alt || cat.name, focal: '50% 50%', hint: 'Category Tile: 600Ã—600 square recommended' }, (res) => {
                    cat.image = res.url; cat.alt = res.alt; renderCategories(); markDirty(true);
                });
            });
            wrap.appendChild(row);
        });
    }

    // Render Product Sections
    function renderProductSections() {
        const wrap = $('productSectionsList');
        wrap.innerHTML = '';
        const list = state.product_sections || [];
        list.forEach((sec, idx) => {
            const card = document.createElement('div');
            card.className = 'sfe-subcard';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" ${sec.enabled ? 'checked' : ''} data-toggle="${idx}">
                        <label class="form-check-label small fw-bold">${esc(sec.title || 'Section ' + (idx + 1))}</label>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-up="${idx}" ${idx === 0 ? 'disabled' : ''}><i class="bi bi-arrow-up"></i></button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-down="${idx}" ${idx === list.length - 1 ? 'disabled' : ''}><i class="bi bi-arrow-down"></i></button>
                        <button type="button" class="btn btn-outline-danger py-0 px-1" data-del="${idx}" ${list.length <= 1 ? 'disabled' : ''}><i class="bi bi-trash"></i></button>
                    </div>
                </div>
                <div class="row g-1 mb-1">
                    <div class="col-7"><input type="text" class="form-control form-control-sm" data-f="title" value="${esc(sec.title)}" placeholder="Section title"></div>
                    <div class="col-5"><input type="text" class="form-control form-control-sm" data-f="swipe_label" value="${esc(sec.swipe_label)}" placeholder="Swipe â†’"></div>
                </div>
                <div class="row g-1">
                    <div class="col-8">
                        <select class="form-select form-select-sm" data-f="source">
                            <option value="featured" ${sec.source === 'featured' ? 'selected' : ''}>Best Sellers / Featured</option>
                            <option value="newest" ${sec.source === 'newest' ? 'selected' : ''}>New Arrivals</option>
                            <option value="all" ${sec.source === 'all' ? 'selected' : ''}>All Products</option>
                            <option value="category" ${sec.source === 'category' ? 'selected' : ''}>Specific Category</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <input type="number" class="form-control form-control-sm" min="2" max="24" data-f="limit" value="${sec.limit || 8}" title="Items count">
                    </div>
                </div>
                ${sec.source === 'category' ? `<input type="text" class="form-control form-control-sm mt-1" data-f="category" value="${esc(sec.category)}" placeholder="Category name (e.g. Home)">` : ''}
            `;
            card.querySelector('[data-toggle]').addEventListener('change', (e) => { sec.enabled = e.target.checked; markDirty(true); });
            card.querySelectorAll('[data-f]').forEach(el => {
                el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', () => {
                    sec[el.dataset.f] = el.dataset.f === 'limit' ? parseInt(el.value || '8', 10) : el.value;
                    if (el.dataset.f === 'source') renderProductSections();
                    markDirty(true);
                });
            });
            card.querySelector('[data-up]').addEventListener('click', () => {
                if (idx > 0) { [list[idx - 1], list[idx]] = [list[idx], list[idx - 1]]; renderProductSections(); markDirty(true); }
            });
            card.querySelector('[data-down]').addEventListener('click', () => {
                if (idx < list.length - 1) { [list[idx + 1], list[idx]] = [list[idx], list[idx + 1]]; renderProductSections(); markDirty(true); }
            });
            card.querySelector('[data-del]').addEventListener('click', () => {
                if (list.length > 1) { list.splice(idx, 1); renderProductSections(); markDirty(true); }
            });
            wrap.appendChild(card);
        });
    }

    $('btnAddProductSection').addEventListener('click', () => {
        if (state.product_sections.length >= 6) return;
        state.product_sections.push({
            id: 'sec-' + Date.now(), title: 'Curated Picks', enabled: true,
            source: 'all', category: '', product_ids: [], limit: 8, swipe_label: 'Swipe â†’'
        });
        renderProductSections();
        markDirty(true);
    });

    // Render Custom Dynamic Banners
    function renderCustomBanners() {
        const wrap = $('customBannersList');
        if (!wrap) return;
        wrap.innerHTML = '';
        if (!Array.isArray(state.custom_banners)) state.custom_banners = [];
        const list = state.custom_banners;
        if (!list.length) {
            wrap.innerHTML = '<div class="small text-muted mb-2">No custom banners yet. Click below to add an offer banner anywhere on your page.</div>';
        }
        list.forEach((b, idx) => {
            const card = document.createElement('div');
            card.className = 'sfe-subcard';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" ${b.enabled ? 'checked' : ''} data-btoggle="${idx}">
                        <label class="form-check-label small fw-bold">Banner ${idx + 1}</label>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-bup="${idx}" ${idx === 0 ? 'disabled' : ''} aria-label="Move banner up"><i class="bi bi-arrow-up"></i></button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-1" data-bdown="${idx}" ${idx === list.length - 1 ? 'disabled' : ''} aria-label="Move banner down"><i class="bi bi-arrow-down"></i></button>
                        <button type="button" class="btn btn-outline-danger py-0 px-1" data-bdel="${idx}" aria-label="Delete banner"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="sfe-label">Place Under</label>
                    <select class="form-select form-select-sm" data-bf="placement">
                        <option value="after_hero" ${b.placement === 'after_hero' ? 'selected' : ''}>Under Hero Banner</option>
                        <option value="after_categories" ${b.placement === 'after_categories' ? 'selected' : ''}>Under Categories</option>
                        <option value="after_products" ${b.placement === 'after_products' ? 'selected' : ''}>Under Products Grid</option>
                        <option value="after_promo" ${b.placement === 'after_promo' ? 'selected' : ''}>Under Offers / Deal Block</option>
                        <option value="after_reviews" ${b.placement === 'after_reviews' ? 'selected' : ''}>Under Customer Reviews</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img class="sfe-img-thumb" style="width:44px;height:44px;" src="${b.image || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Banner'}" alt="">
                    <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-bpick="${idx}">
                        <i class="bi bi-image me-1"></i>Banner Image (optional)
                    </button>
                </div>
                <input type="text" class="form-control form-control-sm mb-1" data-bf="eyebrow" value="${esc(b.eyebrow)}" placeholder="Badge (e.g. FLASH SALE Â· 30% OFF)">
                <input type="text" class="form-control form-control-sm mb-1" data-bf="headline" value="${esc(b.headline)}" placeholder="Banner Headline">
                <input type="text" class="form-control form-control-sm mb-1" data-bf="subtext" value="${esc(b.subtext)}" placeholder="Short offer details">
                <div class="row g-1 mb-1">
                    <div class="col-5"><input type="text" class="form-control form-control-sm" data-bf="cta_label" value="${esc(b.cta_label)}" placeholder="Button Label"></div>
                    <div class="col-7"><input type="text" class="form-control form-control-sm" data-bf="cta_link" value="${esc(b.cta_link)}" placeholder="Redirect URL"></div>
                </div>
                <div class="row g-1">
                    <div class="col-7">
                        <select class="form-select form-select-sm" data-bqlink="${idx}">
                            <option value="">Quick pick redirectâ€¦</option>
                            <option value="#store-products-anchor">Products Section</option>
                            <option value="/store/{{ urlencode($vendor['subdomain'] ?? '') }}/categories">All Categories</option>
                            ${ALL_PRODUCTS.map(pr => `<option value="/store/{{ urlencode($vendor['subdomain'] ?? '') }}/product/${pr.id}">Product: ${esc(pr.name)}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-5">
                        <input type="text" class="form-control form-control-sm" data-bf="bg_color" value="${esc(b.bg_color)}" placeholder="Bg #003B95">
                    </div>
                </div>
            `;
            card.querySelector('[data-btoggle]').addEventListener('change', (e) => { b.enabled = e.target.checked; markDirty(true); });
            card.querySelectorAll('[data-bf]').forEach(el => {
                el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', () => { b[el.dataset.bf] = el.value; markDirty(true); });
            });
            card.querySelector('[data-bqlink]').addEventListener('change', (e) => {
                if (!e.target.value) return;
                b.cta_link = e.target.value;
                card.querySelector('[data-bf="cta_link"]').value = e.target.value;
                e.target.value = '';
                markDirty(true);
            });
            card.querySelector('[data-bup]').addEventListener('click', () => {
                if (idx > 0) { [list[idx - 1], list[idx]] = [list[idx], list[idx - 1]]; renderCustomBanners(); markDirty(true); }
            });
            card.querySelector('[data-bdown]').addEventListener('click', () => {
                if (idx < list.length - 1) { [list[idx + 1], list[idx]] = [list[idx], list[idx + 1]]; renderCustomBanners(); markDirty(true); }
            });
            card.querySelector('[data-bdel]').addEventListener('click', () => {
                list.splice(idx, 1); renderCustomBanners(); markDirty(true);
            });
            card.querySelector('[data-bpick]').addEventListener('click', () => {
                openImageModal({ url: b.image || '', alt: b.image_alt || '', focal: b.focal_point || '50% 50%', hint: 'Offer Banner: 1200Ã—400 wide recommended' }, (res) => {
                    b.image = res.url; b.image_alt = res.alt; b.focal_point = res.focal; renderCustomBanners(); markDirty(true);
                });
            });
            wrap.appendChild(card);
        });
        $('btnAddCustomBanner').disabled = list.length >= 6;
    }

    $('btnAddCustomBanner')?.addEventListener('click', () => {
        if (!Array.isArray(state.custom_banners)) state.custom_banners = [];
        if (state.custom_banners.length >= 6) return;
        state.custom_banners.push({
            id: 'banner-' + Date.now(),
            enabled: true,
            placement: 'after_categories',
            eyebrow: 'FLASH OFFER',
            headline: 'Flat 20% Off This Weekend',
            subtext: 'Limited-time savings on our most popular picks.',
            cta_label: 'Shop Offer â†’',
            cta_link: '#store-products-anchor',
            image: '',
            image_alt: 'Offer banner',
            focal_point: '50% 50%',
            bg_color: ''
        });
        renderCustomBanners();
        markDirty(true);
    });

    // Render Section Order
    const SECTION_LABELS = {
        hero: 'Hero & Banners', categories: 'Categories', products: 'Product Sections',
        promo: 'Promo / Deal Block', trust: 'Trust Highlights', reviews: 'Customer Reviews', footer: 'Footer'
    };
    function renderSectionOrder() {
        const wrap = $('sectionOrderList');
        wrap.innerHTML = '';
        const order = state.section_order || Object.keys(SECTION_LABELS);
        const vis = state.section_visibility || {};
        order.forEach((key, idx) => {
            const row = document.createElement('div');
            row.className = 'sfe-subcard d-flex align-items-center justify-content-between py-2';
            row.innerHTML = `
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" ${vis[key] !== false ? 'checked' : ''} id="secVis_${key}">
                    <label class="form-check-label small fw-semibold" for="secVis_${key}">${SECTION_LABELS[key] || key}</label>
                </div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary py-0 px-1" data-up="${idx}" ${idx === 0 ? 'disabled' : ''}><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="btn btn-outline-secondary py-0 px-1" data-down="${idx}" ${idx === order.length - 1 ? 'disabled' : ''}><i class="bi bi-arrow-down"></i></button>
                </div>
            `;
            row.querySelector('input').addEventListener('change', (e) => { state.section_visibility[key] = e.target.checked; markDirty(true); });
            row.querySelector('[data-up]').addEventListener('click', () => {
                if (idx > 0) { [order[idx - 1], order[idx]] = [order[idx], order[idx - 1]]; renderSectionOrder(); markDirty(true); }
            });
            row.querySelector('[data-down]').addEventListener('click', () => {
                if (idx < order.length - 1) { [order[idx + 1], order[idx]] = [order[idx], order[idx + 1]]; renderSectionOrder(); markDirty(true); }
            });
            wrap.appendChild(row);
        });
    }

    // Image Picker Modal
    function openImageModal(opts, cb) {
        imageCallback = cb;
        $('sfeModalImgUrl').value = opts.url || '';
        $('sfeModalImgAlt').value = opts.alt || '';
        $('sfeModalFocal').value = opts.focal || '50% 50%';
        $('sfeImageRecHint').textContent = opts.hint || 'Max 5 MB Â· Automatically optimized to WebP';
        renderMediaLibrary();
        imgModal.show();
    }

    function renderMediaLibrary() {
        const grid = $('sfeMediaGrid');
        grid.innerHTML = '';
        mediaLibrary.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sfe-media-tile';
            btn.title = item.label || '';
            btn.innerHTML = `<img src="${esc(item.url)}" alt="${esc(item.label || '')}" loading="lazy">`;
            btn.addEventListener('click', () => { $('sfeModalImgUrl').value = item.url; });
            grid.appendChild(btn);
        });
    }

    $('btnPickHeaderLogo').addEventListener('click', () => {
        openImageModal({ url: state.header.logo || '', alt: state.header.logo_alt || '', focal: '50% 50%', hint: 'Store Logo: 256Ã—256 PNG or WebP recommended' }, (res) => {
            state.header.logo = res.url; state.header.logo_alt = res.alt;
            $('hdrLogoPreview').src = res.url || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Logo';
            $('hdrLogoAlt').value = res.alt;
            markDirty(true);
        });
    });
    $('btnPickPromoImg').addEventListener('click', () => {
        openImageModal({ url: state.promo.image || '', alt: state.promo.image_alt || '', focal: state.promo.focal_point || '50% 50%', hint: 'Promo Image: 900Ã—900 recommended' }, (res) => {
            state.promo.image = res.url; state.promo.image_alt = res.alt; state.promo.focal_point = res.focal;
            $('promoImgPreview').src = res.url || 'https://placehold.co/100x100/EEF3FF/2563EB?text=Promo';
            markDirty(true);
        });
    });

    $('btnApplyModalImage').addEventListener('click', () => {
        if (imageCallback) {
            imageCallback({
                url: $('sfeModalImgUrl').value.trim(),
                alt: $('sfeModalImgAlt').value.trim(),
                focal: $('sfeModalFocal').value
            });
        }
        imgModal.hide();
    });

    // Drag & Drop Upload
    const dz = $('sfeDropzone');
    const fi = $('sfeFileInput');
    dz.addEventListener('click', () => fi.click());
    dz.addEventListener('dragover', (e) => { e.preventDefault(); dz.classList.add('dragover'); });
    dz.addEventListener('dragleave', () => dz.classList.remove('dragover'));
    dz.addEventListener('drop', (e) => {
        e.preventDefault(); dz.classList.remove('dragover');
        if (e.dataTransfer.files[0]) uploadImageFile(e.dataTransfer.files[0]);
    });
    fi.addEventListener('change', () => { if (fi.files[0]) uploadImageFile(fi.files[0]); fi.value = ''; });

    async function uploadImageFile(file) {
        if (IS_DEMO) { notify('Uploads are disabled in demo mode.'); return; }
        if (file.size > 5 * 1024 * 1024) { notify('Image must be 5 MB or smaller.'); return; }
        const fd = new FormData();
        fd.append('image', file);
        try {
            const res = await fetch('/admin/editor/upload', {
                method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: fd
            });
            const data = await res.json();
            if (!res.ok || !data.ok) { notify(data.error || 'Upload failed.'); return; }
            $('sfeModalImgUrl').value = data.url;
            if (Array.isArray(data.media)) { mediaLibrary = data.media; renderMediaLibrary(); }
            notify('Image uploaded & optimized!');
        } catch (err) {
            notify('Upload error. Please try again.');
        }
    }

    // Live Preview (debounced POST to real storefront renderer, preserves scroll position)
    let previewAbort = null;
    function schedulePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(refreshPreview, 150);
    }

    async function refreshPreview() {
        if (previewAbort) previewAbort.abort();
        previewAbort = new AbortController();
        $('sfePreviewLoader').classList.add('show');
        try {
            const frame = $('sfePreviewFrame');
            let prevScrollY = 0;
            try { prevScrollY = frame.contentWindow ? frame.contentWindow.scrollY : 0; } catch (e) {}

            const res = await fetch('/admin/editor/preview' + (IS_DEMO ? '?preview=demo' : ''), {
                method: 'POST',
                credentials: 'same-origin',
                signal: previewAbort.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/html',
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ content: state, theme_key: currentTheme, ui_theme: currentTheme })
            });

            if (res.redirected && res.url && res.url.includes('/login')) {
                notify('Your session expired. Redirecting to loginâ€¦');
                window.location.href = '/login';
                return;
            }

            if (res.ok) {
                const html = await res.text();
                frame.onload = function () {
                    try { if (prevScrollY > 0) frame.contentWindow.scrollTo(0, prevScrollY); } catch (e) {}
                };
                frame.srcdoc = html;
            } else {
                notify('Preview failed (HTTP ' + res.status + '). Please refresh the page.');
            }
        } catch (e) {
            if (e.name !== 'AbortError') {
                console.error('Preview error', e);
                notify('Could not refresh live preview.');
            }
        } finally {
            $('sfePreviewLoader').classList.remove('show');
        }
    }

    // Save Draft (explicitly scoped to themeKey + etag)
    async function saveDraft(silent = false, explicitTheme = null) {
        if (IS_DEMO) return;
        const targetTheme = explicitTheme || currentTheme;
        if (autosaveAbort) autosaveAbort.abort();
        autosaveAbort = new AbortController();
        try {
            const res = await fetch('/admin/editor/draft', {
                method: 'POST',
                signal: autosaveAbort.signal,
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ content: state, theme_key: targetTheme, etag: currentEtag })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                if (targetTheme === currentTheme) {
                    currentEtag = data.etag || currentEtag;
                    isDirty = false;
                    $('sfeStatusDot').classList.remove('is-dirty');
                    $('sfeStatusText').textContent = 'Draft saved Â· ' + data.saved_at;
                }
                if (!silent) notify('Draft saved for ' + targetTheme + '!');
            } else if (res.status === 409) {
                notify(data.error || 'This theme was updated elsewhere. Reloading latest stateâ€¦');
                if (data.etag) currentEtag = data.etag;
            } else if (!silent) {
                notify(data.error || 'Failed to save draft.');
            }
        } catch (e) {
            if (e.name !== 'AbortError' && !silent) notify('Network error while saving draft.');
        } finally {
            autosaveAbort = null;
        }
    }

    $('btnSaveDraft').addEventListener('click', () => saveDraft(false));

    // Autosave every 30s when dirty and not switching themes
    setInterval(() => { if (isDirty && !IS_DEMO && !isSwitching) saveDraft(true); }, 30000);

    // Publish (publishes currentTheme + activates it in one transaction)
    $('btnPublish').addEventListener('click', async () => {
        if (IS_DEMO) return;
        const btn = $('btnPublish');
        btn.disabled = true;
        try {
            const res = await fetch('/admin/editor/publish', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ content: state, theme_key: currentTheme, ui_theme: currentTheme, etag: currentEtag })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                state = data.draft;
                currentEtag = data.etag || currentEtag;
                versions = data.versions || versions;
                isDirty = false;
                $('sfeStatusDot').classList.remove('is-dirty');
                $('sfeStatusText').textContent = 'Published v' + data.published_version;
                renderVersions();
                notify('Storefront published (' + currentTheme + ' v' + data.published_version + ')!');
            } else {
                notify(data.error || 'Publish failed.');
            }
        } catch (e) {
            notify('Network error while publishing.');
        } finally {
            btn.disabled = false;
        }
    });

    // Discard Draft (for currentTheme only)
    $('btnDiscardDraft').addEventListener('click', async () => {
        if (IS_DEMO || !confirm('Discard all unsaved draft changes for this theme and restore its published version?')) return;
        const res = await fetch('/admin/editor/discard', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ theme_key: currentTheme })
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            state = data.draft; currentEtag = data.etag || null;
            applySchemaPanels(); hydrateForm(); markDirty(false);
            $('sfeStatusText').textContent = 'Draft discarded';
            notify('Reverted to published version for ' + currentTheme + '.');
        }
    });

    // Reset This Theme to Defaults
    $('btnRevertDefault').addEventListener('click', async () => {
        if (IS_DEMO || !confirm('Reset this theme\'s draft to factory defaults? Shared store content is preserved and your live storefront will not change until you click Publish.')) return;
        const res = await fetch('/admin/editor/revert', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ theme_key: currentTheme })
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            state = data.draft; currentEtag = data.etag || null;
            applySchemaPanels(); hydrateForm(); markDirty(true);
            notify('Theme reset to defaults. Click Publish to apply live.');
        }
    });

    // Copy Settings from Another Theme
    if ($('sfeCopyThemeModal')) {
        $('sfeCopyThemeModal').addEventListener('show.bs.modal', () => {
            const sel = $('sfeCopySourceSelect');
            if (!sel) return;
            sel.innerHTML = AVAILABLE_THEMES
                .filter(t => t.key !== currentTheme)
                .map(t => `<option value="${esc(t.key)}">${esc(t.name)}</option>`)
                .join('');
            if ($('sfeCopyTargetName')) $('sfeCopyTargetName').textContent = currentTheme;
        });
    }
    if ($('btnConfirmCopyTheme')) {
        $('btnConfirmCopyTheme').addEventListener('click', async () => {
            if (IS_DEMO) return;
            const src = $('sfeCopySourceSelect')?.value;
            if (!src) return;
            const res = await fetch('/admin/editor/copy-theme', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({ source_theme: src, target_theme: currentTheme })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                state = data.draft;
                currentEtag = data.etag || currentEtag;
                applySchemaPanels(); hydrateForm(); markDirty(true);
                bootstrap.Modal.getInstance($('sfeCopyThemeModal'))?.hide();
                notify('Copied ' + (data.copied_keys || []).length + ' compatible setting(s) from ' + src + ' into draft.');
            } else {
                notify(data.error || 'Could not copy settings.');
            }
        });
    }

    // Version History (per theme)
    function renderVersions() {
        const wrap = $('sfeVersionsList');
        if (!versions.length) {
            wrap.innerHTML = '<div class="text-muted small py-3 text-center">No published versions yet for <strong>' + esc(currentTheme) + '</strong>. Click <strong>Publish</strong> to create version 1.</div>';
            return;
        }
        wrap.innerHTML = versions.map(v => `
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                <div>
                    <div class="fw-bold small">v${v.version_number} Â· ${esc(v.label)}</div>
                    <div class="text-muted" style="font-size:0.74rem;">${esc(v.created_at)} Â· Theme: ${esc(v.theme_key || v.ui_theme || currentTheme)}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-restore="${v.id}" ${IS_DEMO ? 'disabled' : ''}>Restore</button>
            </div>
        `).join('');
        wrap.querySelectorAll('[data-restore]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const vid = btn.dataset.restore;
                const res = await fetch('/admin/editor/restore/' + vid, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ theme_key: currentTheme })
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    state = data.draft;
                    currentEtag = data.etag || currentEtag;
                    applySchemaPanels(); hydrateForm(); markDirty(true);
                    bootstrap.Modal.getInstance($('sfeHistoryModal'))?.hide();
                    notify('Restored v' + data.version_number + ' into ' + currentTheme + ' draft. Click Publish to go live.');
                }
            });
        });
    }

    // Apply initial schema panels on load
    applySchemaPanels();

    function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[m]));
    }

    hydrateForm();
    refreshPreview();
})();
</script>
</body>
</html>
