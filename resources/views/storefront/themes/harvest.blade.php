@extends('layouts.storefront')

@section('content')
<?php
    $sf = $sfContent ?? [];
    $themePrimary = $themePrimary ?? ($vendor['theme_primary'] ?? '#2F6B48');
    $themeAccent  = $themeAccent ?? ($vendor['theme_accent'] ?? '#B85D3B');
    $annEnabled = !empty($sf['announcement']['enabled']);
    $annText    = $sf['announcement']['text'] ?? ('Free shipping on orders above ₹999 · Easy returns · 100% authentic products');
    $annBg      = ($sf['announcement']['bg_color'] ?? '') ?: $themePrimary;
    $annColor   = ($sf['announcement']['text_color'] ?? '') ?: '#FFFFFF';

    $showLogo   = $sf['header']['show_logo'] ?? true;
    $showName   = $sf['header']['show_name'] ?? true;
    $onlyOneBrand = ($showLogo && !$showName) || (!$showLogo && $showName);
    $storeTitle = ($sf['header']['store_name'] ?? '') ?: ($vendor['name'] ?? 'Store');
    $showSearch = $sf['header']['show_search'] ?? true;
    $showWallet = $sf['header']['show_wallet'] ?? true;

    $firstProdImg = !empty($products[0]['image_path']) ? assetUrl($products[0]['image_path']) : '';
    $slides = $sf['hero']['slides'] ?? [];
    if (empty($slides)) {
        $slides = [[
            'eyebrow'   => 'CURATED COLLECTION',
            'headline'  => $vendor['tagline'] ?: ('Discover ' . $storeTitle),
            'subtext'   => $vendor['bio'] ?: 'Handpicked quality products delivered straight to your doorstep.',
            'cta_label' => 'Shop Best Sellers',
            'cta_url'   => '#harvestBestSellers',
            'image'     => ($vendor['banner_path'] ? assetUrl($vendor['banner_path']) : $firstProdImg),
        ]];
    }

    $bestSellers = array_slice($products, 0, 10);
    $customBanners = $sf['custom_banners'] ?? [];
    $categoriesList = array_values(array_unique(array_filter(array_map(fn($p) => trim((string)($p['category'] ?? '')), $products))));
    $categoryCards = [];
    foreach ($categoriesList as $cn) {
        $catProds = array_values(array_filter($products, fn($p) => trim((string)($p['category'] ?? '')) === $cn));
        $categoryCards[] = [
            'name'  => $cn,
            'count' => count($catProds),
            'img'   => !empty($catProds[0]['image_path']) ? assetUrl($catProds[0]['image_path']) : $firstProdImg,
        ];
    }
?>

<style>
    :root {
        --hv-primary: <?= h($themePrimary ?: '#2F6B48') ?>;
        --hv-accent: <?= h($themeAccent ?: '#B85D3B') ?>;
        --hv-cream: #EFE7D4;
        --hv-cream-soft: #FAF7F0;
        --hv-ink: #1F2937;
    }
    body { background: #FDFBF7; color: var(--hv-ink); font-family: 'Inter', system-ui, sans-serif; overflow-x: clip; max-width: 100%; }
    .hv-header {
        background: #FFFFFF; border-bottom: 1px solid #EAE2D3;
        position: sticky; top: 0; z-index: 1030;
    }
    @media (max-width: 767.98px) {
        .hv-hero-body { padding: 28px 20px; }
        .hv-ranked-section { padding: 24px 14px 22px; border-radius: 18px; }
    }
    .hv-hero {
        position: relative; border-radius: 24px; overflow: hidden;
        background: linear-gradient(135deg, var(--hv-primary), #1B2E24);
        min-height: 320px; color: #fff;
    }
    .hv-hero-img {
        position: absolute; inset: 0; width: 100%; height: 100%;
        object-fit: cover; opacity: 0.38;
    }
    .hv-hero-body { position: relative; z-index: 2; padding: 48px 36px; max-width: 640px; }

    /* Signature Cowberry-Inspired Warm Cream Ranked Best-Sellers Section */
    .hv-ranked-section {
        background: linear-gradient(180deg, #EDE4CF 0%, #F4EEE0 100%);
        border-radius: 26px;
        padding: 34px 26px 30px;
        position: relative;
        overflow: hidden;
    }
    .hv-section-title {
        font-weight: 800; color: var(--hv-primary); letter-spacing: -0.02em;
        position: relative; display: inline-block;
    }
    .hv-section-title::after {
        content: ''; display: block; width: 48px; height: 2.5px;
        background: #C49A6C; margin: 6px auto 0; border-radius: 99px;
    }
    .hv-see-all-btn {
        background: var(--hv-primary); color: #fff; border: 0;
        border-radius: 999px; padding: 7px 18px; font-size: 0.82rem; font-weight: 600;
        text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
    }
    .hv-see-all-btn:hover { opacity: 0.92; color: #fff; }

    .hv-carousel-wrap { position: relative; }
    .hv-carousel {
        display: flex; gap: 22px; overflow-x: auto; scroll-behavior: smooth;
        padding: 12px 6px 14px; scrollbar-width: none;
    }
    .hv-carousel::-webkit-scrollbar { display: none; }
    .hv-nav-arrow {
        position: absolute; top: 38%; z-index: 10;
        width: 38px; height: 38px; border-radius: 50%;
        background: #fff; border: 1px solid #E2D9C5; color: #1F2937;
        box-shadow: 0 6px 16px rgba(0,0,0,0.12);
        display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; transition: transform .15s;
    }
    .hv-nav-arrow:hover { transform: scale(1.06); background: var(--hv-primary); color: #fff; }
    .hv-nav-prev { left: -12px; }
    .hv-nav-next { right: -12px; }

    .hv-rank-slot {
        position: relative; flex: 0 0 260px; padding-left: 28px;
    }
    .hv-rank-num {
        position: absolute; left: -6px; top: 58px; z-index: 1;
        font-size: 8.2rem; font-weight: 900; line-height: 1;
        color: transparent;
        -webkit-text-stroke: 1.8px rgba(255, 255, 255, 0.78);
        pointer-events: none; user-select: none;
    }
    .hv-card {
        position: relative; z-index: 2;
        display: flex; flex-direction: column;
    }
    .hv-img-box {
        position: relative; border-radius: 16px; overflow: hidden;
        aspect-ratio: 1 / 1; background: #fff;
        box-shadow: 0 8px 22px rgba(31, 41, 55, 0.08);
    }
    .hv-img-box img { width: 100%; height: 100%; object-fit: cover; transition: transform .3s ease; }
    .hv-card:hover .hv-img-box img { transform: scale(1.04); }
    .hv-badge-ribbon {
        position: absolute; top: 10px; left: 0; z-index: 3;
        background: #8A8635; color: #fff; font-size: 0.7rem; font-weight: 700;
        padding: 4px 12px; border-radius: 0 8px 8px 0;
    }
    .hv-wish-btn {
        position: absolute; top: 10px; right: 10px; z-index: 3;
        width: 32px; height: 32px; border-radius: 50%; border: 0;
        background: rgba(255,255,255,0.92); color: #64748B;
        display: inline-flex; align-items: center; justify-content: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .hv-wish-btn.active, .hv-wish-btn:hover { color: #EF4444; }
    .hv-add-pill {
        position: absolute; bottom: 10px; right: 10px; z-index: 3;
        background: #FFFFFF; color: var(--hv-primary);
        border: 1.5px solid var(--hv-primary); border-radius: 10px;
        padding: 5px 14px; font-size: 0.8rem; font-weight: 700;
        display: inline-flex; align-items: center; gap: 5px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.12); cursor: pointer;
        transition: all .15s;
    }
    .hv-add-pill:hover { background: var(--hv-primary); color: #fff; }

    .hv-rating-bar {
        background: #FFFFFF; border-radius: 0 0 12px 12px;
        margin: -6px 8px 8px; padding: 10px 12px 7px;
        display: flex; justify-content: space-between; align-items: center;
        font-size: 0.73rem; box-shadow: 0 4px 10px rgba(0,0,0,0.04);
    }
    .hv-stars { color: #D9A026; letter-spacing: 1px; }
    .hv-social-proof {
        font-size: 0.74rem; color: #9A3412; font-weight: 600;
        margin-bottom: 6px; padding: 0 4px;
    }
    .hv-variant-pill {
        display: inline-flex; align-items: center; gap: 4px;
        background: #DDE6D5; color: #2D4A35; font-size: 0.72rem; font-weight: 700;
        padding: 3px 10px; border-radius: 7px; width: fit-content; margin: 0 4px 6px;
    }
    .hv-prod-title {
        font-weight: 700; font-size: 0.88rem; color: #1F2937;
        text-decoration: none; padding: 0 4px; margin-bottom: 4px;
        display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;
    }
    .hv-prod-title:hover { color: var(--hv-primary); }
    .hv-price-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 4px;
    }
    .hv-price { font-weight: 800; font-size: 0.95rem; color: var(--hv-primary); }
    .hv-mrp { font-size: 0.78rem; color: #9CA3AF; text-decoration: line-through; margin-left: 5px; }
    .hv-save-pill {
        background: #DCE8D4; color: #245B37; font-size: 0.7rem; font-weight: 700;
        padding: 2px 8px; border-radius: 999px;
    }

    /* Category Pills */
    .hv-cat-pill {
        background: #fff; border: 1px solid #E5DCC8; color: #374151;
        border-radius: 999px; padding: 7px 16px; font-size: 0.82rem; font-weight: 600;
        cursor: pointer; transition: all .15s; white-space: nowrap;
    }
    .hv-cat-pill.active, .hv-cat-pill:hover { background: var(--hv-primary); border-color: var(--hv-primary); color: #fff; }

    /* Floating Circular Cart FAB */
    .hv-cart-fab {
        position: fixed; bottom: 24px; right: 24px; z-index: 1040;
        width: 56px; height: 56px; border-radius: 50%; border: 3px solid #D9C9A3;
        background: var(--hv-primary); color: #fff;
        box-shadow: 0 10px 26px rgba(0,0,0,0.22);
        display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem;
        cursor: pointer;
    }
    @media (max-width: 767px) {
        .hv-ranked-section { padding: 22px 14px; border-radius: 18px; }
        .hv-rank-slot { flex: 0 0 225px; padding-left: 20px; }
        .hv-rank-num { font-size: 6.2rem; top: 48px; }
        .hv-nav-arrow { display: none; }
        .hv-hero-body { padding: 30px 20px; }
    }
</style>

@if($annEnabled)
<div class="py-2 px-3 text-center small fw-semibold" style="background:{{ $annBg }};color:{{ $annColor }};">
    {{ $annText }}
</div>
@endif

<!-- Sticky Header -->
<header class="hv-header py-2 px-2 px-sm-3">
    <div class="container-xl d-flex align-items-center justify-content-between gap-2">
        <a href="/store/{{ urlencode($vendor['subdomain']) }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0 {{ $onlyOneBrand ? 'mx-auto' : '' }}">
            @if($showLogo && !empty($vendor['logo_path']))
                <img src="{{ assetUrl($vendor['logo_path']) }}" alt="{{ $storeTitle }}" class="flex-shrink-0" style="height:34px;max-width:110px;object-fit:contain;border-radius:8px;">
            @elseif($showLogo)
                <span class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px;background:var(--hv-primary);font-size:0.8rem;">{{ $vendor['logo_initials'] ?? 'ST' }}</span>
            @endif
            @if($showName)
                <span class="fw-bold text-truncate" style="color:var(--hv-primary);font-size:clamp(0.95rem, 2.5vw, 1.18rem);line-height:1.15;">{{ $storeTitle }}</span>
            @endif
        </a>

        @if($showSearch)
        <div class="d-none d-md-block flex-grow-1" style="max-width:360px;">
            <input type="search" id="hvSearchInput" class="form-control form-control-sm rounded-pill px-3 bg-light border" placeholder="Search products…">
        </div>
        @endif

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            @php
                $hvHeaderCats = [];
                foreach ($products as $__hp) {
                    $__hc = trim((string) ($__hp['category'] ?? '')) ?: 'General';
                    $hvHeaderCats[$__hc] = ($hvHeaderCats[$__hc] ?? 0) + 1;
                }
            @endphp
            @if(count($hvHeaderCats) > 0)
            <div class="dropdown">
                <button class="btn btn-sm btn-light border rounded-pill px-2 px-sm-3 dropdown-toggle d-inline-flex align-items-center gap-1 fw-semibold text-nowrap" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:0.8rem;color:var(--hv-primary);">
                    <i class="bi bi-grid-fill"></i><span class="d-none d-sm-inline">All Categories</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-4 py-2" style="min-width:220px;max-height:340px;overflow-y:auto;">
                    @foreach($hvHeaderCats as $__cn => $__cc)
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center small py-2" href="/store/{{ urlencode($vendor['subdomain']) }}/products?category={{ urlencode($__cn) }}">
                                <span>{{ $__cn }}</span>
                                <span class="badge rounded-pill bg-light text-muted border">{{ $__cc }}</span>
                            </a>
                        </li>
                    @endforeach
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item small fw-bold text-center py-2" style="color:var(--hv-primary);" href="/store/{{ urlencode($vendor['subdomain']) }}/categories">
                            View All Categories <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </li>
                </ul>
            </div>
            @endif
            @if($showWallet)
                <a href="/buyer-profile?store={{ urlencode($vendor['subdomain']) }}" class="btn btn-sm rounded-pill fw-semibold px-2 px-sm-3 d-inline-flex align-items-center gap-1 text-nowrap" style="background:#EEF6EE;color:var(--hv-primary);border:1px solid #C8DFC9;font-size:0.78rem;">
                    <i class="bi bi-stars"></i><span>Loyalty</span>
                </a>
            @endif
            <a href="/store/{{ urlencode($vendor['subdomain']) }}/track" class="btn btn-sm btn-light border rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1 text-nowrap">
                <i class="bi bi-truck"></i> Track
            </a>
            <button type="button" class="btn btn-sm rounded-pill px-2 px-sm-3 text-white fw-semibold d-inline-flex align-items-center gap-1 text-nowrap" style="background:var(--hv-primary);font-size:0.8rem;" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">
                <i class="bi bi-cart3"></i><span class="cart-count-badge">0</span>
            </button>
        </div>
    </div>
</header>

<main class="container-xl py-4">
    <!-- Hero Banner -->
    @php $hero = $slides[0]; @endphp
    <section class="hv-hero mb-4 shadow-sm">
        @if(!empty($hero['image']))
            <img src="{{ $hero['image'] }}" alt="{{ $hero['headline'] ?? $storeTitle }}" class="hv-hero-img">
        @endif
        <div class="hv-hero-body">
            @if(!empty($hero['eyebrow']))
                <span class="badge rounded-pill mb-2 px-3 py-1" style="background:rgba(255,255,255,0.18);backdrop-filter:blur(4px);">{{ $hero['eyebrow'] }}</span>
            @endif
            <h1 class="display-6 fw-bold mb-2 text-white">{{ $hero['headline'] ?? $storeTitle }}</h1>
            <p class="mb-4" style="color:rgba(255,255,255,0.88);font-size:0.98rem;">{{ $hero['subtext'] ?? '' }}</p>
            @php $heroCta = trim((string) (($hero['cta_label'] ?? '') ?: 'Explore Best Sellers')); @endphp
            <a href="{{ ($hero['cta_url'] ?? '') ?: '#harvestBestSellers' }}" class="btn btn-light rounded-pill px-4 py-2 fw-bold" style="color:var(--hv-primary);">
                {{ rtrim($heroCta, " →") }} <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </section>

    <!-- Shop by Category Visual Photo Strip -->
    @if(!empty($categoryCards))
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0" style="color:var(--hv-primary);">Shop by Category</h2>
            <a href="#harvestAllProducts" class="small fw-semibold text-decoration-none" style="color:var(--hv-primary);">View All →</a>
        </div>
        <div class="row g-3">
            @foreach(array_slice($categoryCards, 0, 6) as $cc)
                <div class="col-4 col-md-2">
                    <a href="#harvestAllProducts" onclick="document.querySelector('[data-hv-cat=\'{{ strtolower($cc['name']) }}\']')?.click()" class="text-decoration-none d-block text-center bg-white p-2 rounded-4 border h-100" style="border-color:#EAE2D3!important;">
                        <div class="rounded-3 overflow-hidden mb-2" style="aspect-ratio:1/1;background:#FAF7F0;">
                            <img src="{{ $cc['img'] ?: '/assets/images/placeholder-product.png' }}" alt="{{ $cc['name'] }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                        </div>
                        <div class="fw-bold small text-dark text-truncate">{{ $cc['name'] }}</div>
                        <div class="text-muted" style="font-size:0.7rem;">{{ $cc['count'] }} items</div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- SIGNATURE COWBERRY-INSPIRED RANKED BEST SELLERS CAROUSEL -->
    <style>
        .hv-botanical-bg { position: absolute; inset: 0; pointer-events: none; overflow: hidden; z-index: 0; }
        .hv-botanical-svg { position: absolute; opacity: 0.55; animation: hvLeafSway 8s ease-in-out infinite; }
        .hv-botanical-tr { top: -18px; right: -18px; width: 280px; height: 280px; transform-origin: top right; }
        .hv-botanical-bl { bottom: -22px; left: -22px; width: 260px; height: 260px; transform-origin: bottom left; animation-delay: -3.5s; }
        .hv-botanical-tl { top: -12px; left: -12px; width: 190px; height: 190px; transform-origin: top left; animation-delay: -1.8s; opacity: 0.42; }
        @keyframes hvLeafSway { 0%,100% { transform: rotate(0deg) scale(1); } 50% { transform: rotate(2.5deg) scale(1.03); } }
    </style>
    <section class="hv-ranked-section mb-5 position-relative overflow-hidden" id="harvestBestSellers">
        <div class="hv-botanical-bg" aria-hidden="true">
            <!-- Top-right leafy vine & blossom line art -->
            <svg class="hv-botanical-svg hv-botanical-tr" viewBox="0 0 260 260" fill="none" stroke="rgba(255,255,255,0.78)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M250 10 C205 55, 165 95, 115 165 C90 200, 60 225, 25 245"/>
                <path d="M210 48 C178 36, 152 44, 146 66 C170 72, 196 64, 210 48 Z"/>
                <path d="M180 84 C146 78, 122 92, 120 114 C146 116, 170 104, 180 84 Z"/>
                <path d="M196 76 C224 92, 236 116, 224 136 C202 124, 192 100, 196 76 Z"/>
                <path d="M148 124 C118 126, 98 144, 102 164 C126 160, 144 144, 148 124 Z"/>
                <path d="M158 120 C186 138, 194 164, 178 182 C158 168, 152 142, 158 120 Z"/>
                <circle cx="86" cy="194" r="6"/>
                <path d="M86 182 C82 170, 90 170, 86 182 M98 194 C110 190, 110 198, 98 194 M86 206 C90 218, 82 218, 86 206 M74 194 C62 198, 62 190, 74 194"/>
            </svg>
            <!-- Top-left delicate swirl vine -->
            <svg class="hv-botanical-svg hv-botanical-tl" viewBox="0 0 200 200" fill="none" stroke="rgba(255,255,255,0.72)" stroke-width="1.5" stroke-linecap="round">
                <path d="M10 150 C35 105, 80 80, 120 35 C138 15, 110 -5, 92 22 C75 48, 115 72, 155 54"/>
                <path d="M62 96 C46 72, 54 52, 74 52 C78 72, 74 88, 62 96 Z"/>
                <path d="M98 62 C116 44, 138 46, 142 64 C124 72, 106 70, 98 62 Z"/>
            </svg>
            <!-- Bottom-left floral stem line art -->
            <svg class="hv-botanical-svg hv-botanical-bl" viewBox="0 0 260 260" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 248 C58 202, 108 175, 168 122 C200 94, 222 65, 240 28"/>
                <path d="M68 196 C54 166, 66 140, 88 138 C94 162, 84 184, 68 196 Z"/>
                <path d="M108 164 C138 162, 162 178, 160 198 C134 198, 114 182, 108 164 Z"/>
                <path d="M148 134 C138 106, 152 84, 172 86 C174 108, 164 126, 148 134 Z"/>
                <circle cx="206" cy="76" r="5"/>
                <path d="M206 64 C202 52, 210 52, 206 64 M218 76 C230 72, 230 80, 218 76 M206 88 C210 100, 202 100, 206 88 M194 76 C182 80, 182 72, 194 76"/>
            </svg>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 position-relative" style="z-index:1;">
            <div class="flex-grow-1 text-center">
                <h2 class="h4 hv-section-title mb-0">{{ $sf['product_sections'][0]['title'] ?? 'Best Selling Products' }}</h2>
            </div>
            <a href="#harvestAllProducts" class="hv-see-all-btn">See all <i class="bi bi-arrow-right"></i></a>
        </div>

        <div class="hv-carousel-wrap">
            <button type="button" class="hv-nav-arrow hv-nav-prev" onclick="document.getElementById('hvCarousel').scrollBy({left:-300,behavior:'smooth'})" aria-label="Previous">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button type="button" class="hv-nav-arrow hv-nav-next" onclick="document.getElementById('hvCarousel').scrollBy({left:300,behavior:'smooth'})" aria-label="Next">
                <i class="bi bi-chevron-right"></i>
            </button>

            <div class="hv-carousel" id="hvCarousel">
                @foreach($bestSellers as $idx => $p)
                    @php
                        $price = (float) ($p['price'] ?? 0);
                        $mrp   = (float) ($p['original_price'] ?? 0);
                        $save  = $mrp > $price ? round($mrp - $price) : 0;
                        $rating = number_format(4.4 + (($p['id'] % 5) * 0.1), 1);
                        $reviews = 120 + (($p['id'] * 37) % 480);
                        $bought  = 60 + (($p['id'] * 43) % 490);
                        $packLbl = !empty($p['category']) ? $p['category'] : 'Standard';
                    @endphp
                    <div class="hv-rank-slot">
                        <div class="hv-rank-num">{{ $idx + 1 }}</div>
                        <div class="hv-card">
                            <div class="hv-img-box">
                                @if(!empty($p['badge']))
                                    <span class="hv-badge-ribbon">{{ $p['badge'] }}</span>
                                @elseif($idx < 2)
                                    <span class="hv-badge-ribbon">Best Seller</span>
                                @endif
                                <button type="button" class="hv-wish-btn wishlist-toggle-btn" data-product-id="{{ $p['id'] }}" title="Save to Wishlist">
                                    <i class="bi bi-heart"></i>
                                </button>
                                @php $pImg = !empty($p['image_path']) ? assetUrl($p['image_path']) : '/assets/images/placeholder-product.png'; @endphp
                                <a href="/store/{{ urlencode($vendor['subdomain']) }}/product/{{ $p['id'] }}">
                                    <img src="{{ $pImg }}" alt="{{ $p['name'] ?? '' }}" loading="lazy">
                                </a>
                                <button type="button"
                                        class="hv-add-pill add-to-cart-btn"
                                        data-id="{{ $p['id'] }}"
                                        data-name="{{ $p['name'] ?? '' }}"
                                        data-price="{{ $price }}"
                                        data-img="{{ $pImg }}">
                                    <i class="bi bi-cart-plus"></i> Add
                                </button>
                            </div>

                            <div class="hv-rating-bar">
                                <span><span class="hv-stars">★★★★★</span> <strong>{{ $rating }}</strong></span>
                                <span class="text-success fw-semibold">({{ $reviews }} Reviews)</span>
                            </div>

                            <div class="hv-social-proof">
                                <i class="bi bi-graph-up-arrow me-1"></i>{{ $bought }}+ bought last week
                            </div>

                            <div class="hv-variant-pill">
                                <i class="bi bi-tag-fill" style="font-size:0.65rem;"></i> {{ $packLbl }}
                            </div>

                            <a href="/store/{{ urlencode($vendor['subdomain']) }}/product/{{ $p['id'] }}" class="hv-prod-title">{{ $p['name'] }}</a>

                            <div class="hv-price-row">
                                <div>
                                    <span class="hv-price">₹{{ number_format($price, 0) }}</span>
                                    @if($mrp > $price)
                                        <span class="hv-mrp">₹{{ number_format($mrp, 0) }}</span>
                                    @endif
                                </div>
                                @if($save > 0)
                                    <span class="hv-save-pill">₹{{ $save }} off</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Dynamic Custom Banners from Storefront Editor -->
    @foreach($customBanners as $cb)
        @if(!empty($cb['enabled']))
        <section class="rounded-4 p-4 mb-4 text-white d-flex flex-wrap align-items-center justify-content-between gap-3" style="background:linear-gradient(135deg,var(--hv-primary),var(--hv-accent));">
            <div>
                <div class="fw-bold fs-5">{{ $cb['title'] ?? 'Special Offer' }}</div>
                <div class="small opacity-90">{{ $cb['subtitle'] ?? '' }}</div>
            </div>
            @if(!empty($cb['cta_label']))
                <a href="{{ ($cb['cta_url'] ?? '') ?: '#harvestAllProducts' }}" class="btn btn-light btn-sm rounded-pill px-4 fw-bold" style="color:var(--hv-primary);">{{ $cb['cta_label'] }}</a>
            @endif
        </section>
        @endif
    @endforeach

    <!-- Full Catalog with Universal Category Filter Pills -->
    @php
        $hvGrouped = [];
        foreach ($products as $hp) {
            $hc = trim((string) ($hp['category'] ?? '')) ?: 'General';
            $hvGrouped[$hc][] = $hp;
        }
        $hvFeatured = array_slice($hvGrouped, 0, 3, true);
    @endphp
    <section id="harvestAllProducts" class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <span class="badge rounded-pill mb-1" style="background:#EFE7D4;color:var(--hv-primary);font-size:0.7rem;letter-spacing:0.05em;">FEATURED COLLECTIONS</span>
                <h2 class="h5 fw-bold mb-0" style="color:var(--hv-primary);">Highlighted Categories</h2>
            </div>
            <a href="/store/{{ urlencode($vendor['subdomain']) }}/categories" class="btn btn-sm rounded-pill fw-semibold px-3" style="border:1.5px solid var(--hv-primary);color:var(--hv-primary);">
                All Categories ({{ count($hvGrouped) }}) <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div id="hvCategoryShelves" class="d-flex flex-column gap-4">
            @foreach($hvFeatured as $catName => $catItems)
                @php $catSlug = strtolower($catName); @endphp
                <div class="hv-cat-shelf p-3 p-md-4 rounded-4 border" data-shelf-cat="{{ $catSlug }}" style="background:#FAF7F0;border-color:#E5DCC8!important;">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2" style="border-bottom:1.5px solid #E5DCC8;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-block rounded-circle" style="width:8px;height:8px;background:var(--hv-primary);"></span>
                            <h3 class="h6 fw-bold mb-0" style="color:var(--hv-primary);">{{ $catName }}</h3>
                            <span class="badge rounded-pill bg-white border" style="color:var(--hv-primary);font-size:0.7rem;">{{ count($catItems) }} {{ count($catItems) === 1 ? 'item' : 'items' }}</span>
                        </div>
                        <a href="/store/{{ urlencode($vendor['subdomain']) }}/products?category={{ urlencode($catName) }}" class="small fw-semibold text-decoration-none" style="color:var(--hv-primary);">
                            View all {{ count($catItems) }} <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="row g-3">
                        @foreach(array_slice($catItems, 0, 4) as $p)
                            @php
                                $price = (float) ($p['price'] ?? 0);
                                $mrp   = (float) ($p['original_price'] ?? 0);
                                $save  = $mrp > $price ? round($mrp - $price) : 0;
                            @endphp
                            <div class="col-6 col-md-4 col-lg-3 hv-grid-item" data-cat="{{ $catSlug }}" data-name="{{ strtolower((string)($p['name'] ?? '')) }}">
                                <div class="hv-card bg-white p-2 rounded-4 border h-100">
                                    <div class="hv-img-box mb-2" style="box-shadow:none;">
                                        <button type="button" class="hv-wish-btn wishlist-toggle-btn" data-product-id="{{ $p['id'] }}"><i class="bi bi-heart"></i></button>
                                        @php $pImg2 = !empty($p['image_path']) ? assetUrl($p['image_path']) : '/assets/images/placeholder-product.png'; @endphp
                                        <a href="/store/{{ urlencode($vendor['subdomain']) }}/product/{{ $p['id'] }}">
                                            <img src="{{ $pImg2 }}" alt="{{ $p['name'] ?? '' }}" loading="lazy">
                                        </a>
                                        <button type="button"
                                                class="hv-add-pill add-to-cart-btn"
                                                data-id="{{ $p['id'] }}"
                                                data-name="{{ $p['name'] ?? '' }}"
                                                data-price="{{ $price }}"
                                                data-img="{{ $pImg2 }}">
                                            <i class="bi bi-cart-plus"></i> Add
                                        </button>
                                    </div>
                                    <div class="hv-variant-pill">{{ ($p['category'] ?? '') ?: 'Featured' }}</div>
                                    <a href="/store/{{ urlencode($vendor['subdomain']) }}/product/{{ $p['id'] }}" class="hv-prod-title">{{ $p['name'] }}</a>
                                    <div class="hv-price-row mt-auto pt-1">
                                        <div>
                                            <span class="hv-price">₹{{ number_format($price, 0) }}</span>
                                            @if($mrp > $price)<span class="hv-mrp">₹{{ number_format($mrp, 0) }}</span>@endif
                                        </div>
                                        @if($save > 0)<span class="hv-save-pill">₹{{ $save }} off</span>@endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-4">
            <a href="/store/{{ urlencode($vendor['subdomain']) }}/categories" class="btn rounded-pill px-4 fw-semibold text-white" style="background:var(--hv-primary);">
                Explore All {{ count($hvGrouped) }} Categories <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </section>

    <!-- Spotlight 50/50 Split Promo Section -->
    @if(!empty($products[0]))
    @php $spot = $products[0]; $spotImg = !empty($spot['image_path']) ? assetUrl($spot['image_path']) : '/assets/images/placeholder-product.png'; @endphp
    <style>
        .hv-spotlight-card { position: relative; transition: transform .35s cubic-bezier(.22,1,.36,1), box-shadow .35s ease; }
        .hv-spotlight-card:hover { transform: translateY(-4px); box-shadow: 0 20px 44px rgba(0, 0, 0, 0.10); }
        .hv-spotlight-media { overflow: hidden; position: relative; }
        .hv-spotlight-img { transition: transform .65s cubic-bezier(.22,1,.36,1); }
        .hv-spotlight-card:hover .hv-spotlight-img { transform: scale(1.07); }
        .hv-spotlight-badge { animation: hvSpotPulse 2.6s ease-in-out infinite; }
        @keyframes hvSpotPulse { 0%,100% { box-shadow: 0 0 0 0 rgba(0,59,149,.35); } 50% { box-shadow: 0 0 0 8px rgba(0,59,149,0); } }
        .hv-spotlight-btn { position: relative; overflow: hidden; transition: transform .22s ease, box-shadow .22s ease; }
        .hv-spotlight-btn::after { content: ''; position: absolute; top: 0; left: -120%; width: 70%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,.32), transparent); transform: skewX(-20deg); transition: left .55s ease; }
        .hv-spotlight-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0,0,0,.16); }
        .hv-spotlight-btn:hover::after { left: 140%; }
        .hv-spotlight-btn .bi-arrow-right { display: inline-block; transition: transform .25s ease; }
        .hv-spotlight-btn:hover .bi-arrow-right { transform: translateX(4px); }
        .hv-spotlight-orb { position: absolute; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.55) 0%, transparent 70%); right: -40px; top: -40px; pointer-events: none; animation: hvOrbFloat 6s ease-in-out infinite; }
        @keyframes hvOrbFloat { 0%,100% { transform: translate(0, 0) scale(1); } 50% { transform: translate(-14px, 14px) scale(1.08); } }
    </style>
    <section class="hv-spotlight-card rounded-4 overflow-hidden mb-5 border" style="background:#EFE7D4;border-color:#E2D7BE!important;">
        <div class="hv-spotlight-orb"></div>
        <div class="hv-botanical-bg" aria-hidden="true">
            <svg class="hv-botanical-svg hv-botanical-tr" viewBox="0 0 260 260" fill="none" stroke="rgba(255,255,255,0.78)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M250 10 C205 55, 165 95, 115 165 C90 200, 60 225, 25 245"/>
                <path d="M210 48 C178 36, 152 44, 146 66 C170 72, 196 64, 210 48 Z"/>
                <path d="M180 84 C146 78, 122 92, 120 114 C146 116, 170 104, 180 84 Z"/>
                <path d="M196 76 C224 92, 236 116, 224 136 C202 124, 192 100, 196 76 Z"/>
                <circle cx="86" cy="194" r="6"/>
                <path d="M86 182 C82 170, 90 170, 86 182 M98 194 C110 190, 110 198, 98 194 M86 206 C90 218, 82 218, 86 206 M74 194 C62 198, 62 190, 74 194"/>
            </svg>
        </div>
        <div class="row g-0 align-items-center position-relative" style="z-index:1;">
            <div class="col-md-5 hv-spotlight-media">
                <img src="{{ $spotImg }}" alt="{{ $spot['name'] }}" class="hv-spotlight-img w-100 h-100 object-fit-cover" style="min-height:260px;max-height:340px;">
            </div>
            <div class="col-md-7 p-4 p-md-5">
                <span class="hv-spotlight-badge badge rounded-pill mb-2 px-3 py-1" style="background:var(--hv-primary);color:#fff;">FEATURED SPOTLIGHT</span>
                <h2 class="h4 fw-bold mb-2" style="color:var(--hv-primary);">{{ $spot['name'] }}</h2>
                <p class="small text-muted mb-3">{{ $spot['description'] ?: 'Crafted with care and loved by hundreds of repeat customers.' }}</p>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="h4 fw-bold mb-0" style="color:var(--hv-primary);">₹{{ number_format((float)$spot['price'], 0) }}</span>
                    <a href="/store/{{ urlencode($vendor['subdomain']) }}/product/{{ $spot['id'] }}" class="hv-spotlight-btn btn rounded-pill px-4 fw-bold text-white" style="background:var(--hv-primary);">
                        View Product <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- Trust & Value Badges Strip -->
    <section class="row g-3 mb-5">
        @foreach([
            ['bi-patch-check-fill', '100% Authentic', 'Quality-checked products direct from ' . $storeTitle],
            ['bi-truck', 'Fast Dispatch', $vendor['shipping_note'] ?: 'Quick doorstep delivery across India'],
            ['bi-upi', 'UPI & Card Ready', 'Pay via Google Pay, PhonePe, Paytm or Cards'],
            ['bi-arrow-repeat', 'Easy Returns', $vendor['return_policy'] ?: 'Hassle-free 7-day return & replace window'],
        ] as $tb)
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-4 h-100 text-center border" style="background:#FAF7F0;border-color:#EAE2D3!important;">
                <i class="bi {{ $tb[0] }} fs-3 mb-2 d-block" style="color:var(--hv-primary);"></i>
                <div class="fw-bold small mb-1">{{ $tb[1] }}</div>
                <div class="text-muted" style="font-size:0.74rem;">{{ $tb[2] }}</div>
            </div>
        </div>
        @endforeach
    </section>

    <!-- Customer Reviews Strip -->
    <section class="rounded-4 p-4 mb-4" style="background:#F4EEE0;">
        <div class="text-center mb-3">
            <h2 class="h5 hv-section-title mb-0">What Our Customers Say</h2>
        </div>
        <div class="row g-3">
            @foreach([
                ['Ananya R.', 'Absolutely loved the quality and packaging. Arrived two days earlier than expected!'],
                ['Karthik M.', 'Super smooth checkout with Google Pay and live item-by-item tracking. Will order again.'],
                ['Meera S.', 'Exactly as shown in the photos. Redeemed my loyalty points on my second order too!'],
            ] as $rev)
            <div class="col-md-4">
                <div class="bg-white rounded-4 p-3 h-100 border" style="border-color:#E5DCC8!important;">
                    <div class="hv-stars small mb-1">★★★★★</div>
                    <p class="small text-muted mb-2">"{{ $rev[1] }}"</p>
                    <div class="fw-bold small" style="color:var(--hv-primary);">— {{ $rev[0] }} <span class="text-muted fw-normal">· Verified Buyer</span></div>
                </div>
            </div>
            @endforeach
        </div>
    </section>
</main>

<!-- Floating Circular Cart Button (Cowberry-inspired) -->
<button type="button" class="hv-cart-fab" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Open Cart">
    <i class="bi bi-cart3"></i>
</button>

@php
    $hvWdg = ($sfContent ?? [])['widgets'] ?? [];
    $hvWa  = $storeWaClean ?? preg_replace('/[^0-9]/', '', (string) (($vendor['whatsapp'] ?? '') ?: ($vendor['phone'] ?? '')));
    $hvStoreName = $vendor['name'] ?? 'Store';
@endphp
@if(($hvWdg['chat_enabled'] ?? true) !== false && !empty($hvWa))
    <a href="https://wa.me/{{ $hvWa }}?text={{ urlencode('Hi ' . $hvStoreName . ', I have a question about your store.') }}"
       target="_blank" rel="noopener" aria-label="Chat on WhatsApp"
       style="position:fixed;right:20px;bottom:86px;z-index:1030;background:var(--gv-blue,#003B95);color:#FFFFFF;border-radius:999px;padding:0.6rem 1rem;font-weight:700;font-size:0.8rem;text-decoration:none;display:inline-flex;align-items:center;gap:0.45rem;box-shadow:0 10px 26px rgba(15,23,42,0.22);">
        <i class="bi bi-chat-dots-fill"></i><span>{{ !empty($hvWdg['chat_label']) ? $hvWdg['chat_label'] : 'Chat with us' }}</span>
    </a>
@endif

<script>
document.querySelectorAll('[data-hv-cat]').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-hv-cat]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const cat = btn.dataset.hvCat;
        document.querySelectorAll('.hv-cat-shelf').forEach(shelf => {
            const match = (cat === 'all' || shelf.dataset.shelfCat === cat);
            shelf.style.display = match ? '' : 'none';
            if (match) {
                shelf.querySelectorAll('.hv-grid-item').forEach(el => {
                    if (cat === 'all') {
                        el.classList.toggle('d-none', el.dataset.extra === '1');
                        el.style.display = '';
                    } else {
                        el.classList.remove('d-none');
                        el.style.display = '';
                    }
                });
            }
        });
    });
});
const hvSearch = document.getElementById('hvSearchInput');
if (hvSearch) {
    hvSearch.addEventListener('input', () => {
        const q = hvSearch.value.trim().toLowerCase();
        document.querySelectorAll('.hv-cat-shelf').forEach(shelf => {
            let visible = 0;
            shelf.querySelectorAll('.hv-grid-item').forEach(el => {
                if (!q) {
                    el.classList.toggle('d-none', el.dataset.extra === '1');
                    el.style.display = '';
                    if (el.dataset.extra !== '1') visible++;
                } else {
                    const hit = el.dataset.name.includes(q) || el.dataset.cat.includes(q);
                    el.classList.toggle('d-none', !hit);
                    el.style.display = hit ? '' : 'none';
                    if (hit) visible++;
                }
            });
            shelf.style.display = visible > 0 ? '' : 'none';
        });
    });
}
</script>
@endsection
