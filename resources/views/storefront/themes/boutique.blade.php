@extends('layouts.storefront')

@section('title', $vendor['name'] . ' — Official Store')

@push('head')
    <style>
        body { background: #FFFFFF !important; }
        .bq-announce {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            font-size: 0.72rem;
            font-weight: 600;
            text-align: center;
            padding: 0.4rem 0.75rem;
        }
        .bq-header {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #E5E7EB;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .bq-header-inner {
            max-width: 1140px;
            margin: 0 auto;
            height: 56px;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .bq-logo-box {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid #E5E7EB;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 800;
            color: var(--gv-blue, #003B95);
            background: #F6F8FC;
            flex-shrink: 0;
        }
        .bq-logo-box img { width: 100%; height: 100%; object-fit: cover; }
        .bq-cart-pill {
            background: #EAF1FF;
            color: var(--gv-blue, #003B95);
            border: 0;
            border-radius: 999px;
            height: 36px;
            padding: 0 0.8rem;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .bq-wrap { max-width: 1140px; margin: 0 auto; padding: 1rem 1rem 3rem; }
        @media (max-width: 767.98px) {
            html, body { overflow-x: clip; max-width: 100%; }
            .bq-header-inner { padding: 0 0.5rem; gap: 0.35rem; }
            .bq-cart-pill { height: 32px; padding: 0 0.55rem; font-size: 0.76rem; }
            .bq-split-hero { grid-template-columns: 1fr; }
        }

        /* 1. 50/50 Split Hero Promo Card (Figma 3211:350) */
        .bq-split-hero {
            background: var(--gv-blue, #003B95);
            border-radius: 16px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 240px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .bq-split-left {
            padding: 1.35rem 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #FFFFFF;
        }
        .bq-new-badge {
            display: inline-block;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.64rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            padding: 2px 8px;
            border-radius: 4px;
            margin-bottom: 0.45rem;
        }
        .bq-split-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: clamp(1.25rem, 3vw, 2rem);
            line-height: 1.18;
            margin-bottom: 0.4rem;
            color: #FFFFFF;
        }
        .bq-split-sub {
            font-size: 0.78rem;
            color: rgba(255,255,255,0.86);
            line-height: 1.45;
            margin-bottom: 1rem;
        }
        .bq-split-cta {
            align-self: flex-start;
            background: #FFFFFF;
            color: var(--gv-blue, #003B95);
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.5rem 0.95rem;
            border-radius: 999px;
            text-decoration: none;
        }
        .bq-split-right {
            position: relative;
            background: rgba(255,255,255,0.08);
            min-height: 230px;
        }
        .bq-split-right img { width: 100%; height: 100%; object-fit: cover; display: block; }

        /* 2. Circular Category Avatars (Figma 3211:364) */
        .bq-cat-strip {
            display: flex;
            gap: 16px;
            overflow-x: auto;
            padding-bottom: 6px;
            scrollbar-width: none;
        }
        .bq-cat-strip::-webkit-scrollbar { display: none; }
        .bq-cat-item {
            width: 76px;
            flex-shrink: 0;
            text-align: center;
            cursor: pointer;
        }
        .bq-cat-ring {
            width: 64px;
            height: 64px;
            border-radius: 999px;
            border: 2px solid #E5E7EB;
            padding: 3px;
            margin: 0 auto 6px;
            overflow: hidden;
            background: #F6F8FC;
            transition: border-color 0.15s ease;
        }
        .bq-cat-item.active .bq-cat-ring { border-color: var(--gv-blue, #003B95); }
        .bq-cat-ring img { width: 100%; height: 100%; object-fit: cover; border-radius: 999px; display: block; }
        .bq-cat-lbl { font-size: 0.75rem; font-weight: 600; color: #111827; }

        /* 3. Horizontal Swipeable Best Sellers Carousel (Figma 3211:391) */
        .bq-carousel {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 8px;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
        }
        .bq-carousel::-webkit-scrollbar { display: none; }
        .bq-prod-card {
            width: 184px;
            flex-shrink: 0;
            scroll-snap-align: start;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .bq-prod-img {
            position: relative;
            aspect-ratio: 1 / 1;
            background: #F6F8FC;
            overflow: hidden;
        }
        .bq-prod-img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .bq-save-pill {
            position: absolute;
            top: 8px;
            left: 8px;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.62rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
        }
        .bq-choose-solid {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            border: 0;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.76rem;
            padding: 0.5rem 0.6rem;
            width: 100%;
        }
        .bq-choose-solid:hover { filter: brightness(1.08); }

        /* 4. Deal of the Day Spotlight (Figma 3211:435) */
        .bq-deal-card {
            background: #F6F8FC;
            border: 1px solid #E5E7EB;
            border-radius: 16px;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.9rem;
            margin: 1.5rem 0;
        }
        .bq-deal-thumb {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            background: #FFFFFF;
        }
        .bq-buy-btn {
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            border: 0;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.55rem 1rem;
            flex-shrink: 0;
        }

        /* 5. Trust Strip Tiles (Figma 3211:445) */
        .bq-trust-tile {
            background: #F6F8FC;
            border-radius: 12px;
            padding: 0.75rem 0.5rem;
            text-align: center;
            height: 100%;
        }
    </style>
@endpush

@section('content')
    <!-- Announcement Strip -->
    @php
        $sf = $sfContent ?? [];
        $sfAnn = $sf['announcement'] ?? [];
        $sfHdr = $sf['header'] ?? [];
        $sfHero = $sf['hero'] ?? [];
        $sfCat = $sf['categories'] ?? [];
        $sfProdSecs = $sf['product_sections'] ?? [];
        $sfPromo = $sf['promo'] ?? [];
        $sfFtr = $sf['footer'] ?? [];
        $sfVis = $sf['section_visibility'] ?? [];
        $sfOrder = array_flip($sf['section_order'] ?? ['hero','categories','products','promo','trust','reviews','footer']);

        $displayStoreName = !empty($sfHdr['store_name']) ? $sfHdr['store_name'] : $vendor['name'];
        $displayLogo      = !empty($sfHdr['logo']) ? $sfHdr['logo'] : $logoUrl;
        $displayLogoAlt   = !empty($sfHdr['logo_alt']) ? $sfHdr['logo_alt'] : $displayStoreName;
        $showLogo         = ($sfHdr['show_logo'] ?? true) !== false;
        $showStoreName    = ($sfHdr['show_store_name'] ?? true) !== false;
        if (!$showLogo && !$showStoreName) { $showStoreName = true; }
        $isSoloBrand      = ($showLogo xor $showStoreName);
        $showSearch       = ($sfHdr['show_search'] ?? true) !== false;
        $showLoyalty      = !empty($storeLoyalty['is_enabled']) && (($sfHdr['show_loyalty'] ?? true) !== false);
        $isSticky         = ($sfHdr['sticky'] ?? true) !== false;
        $firstSlide       = $sfHero['slides'][0] ?? [];
    @endphp
    @if(($sfAnn['enabled'] ?? true) !== false)
    <div class="bq-announce" style="{{ !empty($sfAnn['bg_color']) ? 'background:' . $sfAnn['bg_color'] . ';' : '' }}{{ !empty($sfAnn['text_color']) ? 'color:' . $sfAnn['text_color'] . ';' : '' }}">
        @if(!empty($sfAnn['link']))
            <a href="{{ $sfAnn['link'] }}" class="text-decoration-none" style="color:inherit;">{{ !empty($sfAnn['text']) ? $sfAnn['text'] : (($vendor['shipping_note'] ?: 'Free Shipping Above ₹999') . ' · ' . ($vendor['return_policy'] ?: '7-Day Easy Returns')) }}</a>
        @else
            {{ !empty($sfAnn['text']) ? $sfAnn['text'] : (($vendor['shipping_note'] ?: 'Free Shipping Above ₹999') . ' · ' . ($vendor['return_policy'] ?: '7-Day Easy Returns')) }}
        @endif
    </div>
    @endif

    <!-- Clean White Sticky Header -->
    <header class="bq-header" style="{{ !$isSticky ? 'position:relative;' : '' }}">
        <div class="bq-header-inner" style="position:relative;">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-sm border-0 p-1 text-dark" data-bs-toggle="offcanvas" data-bs-target="#storeNavDrawer" aria-label="Menu">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <a href="store/{{ urlencode($vendor['subdomain']) }}"
                   class="text-decoration-none d-inline-flex align-items-center justify-content-center gap-2 min-w-0"
                   style="{{ $isSoloBrand ? 'position:absolute;left:50%;transform:translateX(-50%);max-width:52%;' : '' }}">
                    @if($showLogo)
                    <span class="bq-logo-box" style="{{ !$showStoreName ? 'width:34px;height:34px;' : '' }}">
                        @if($displayLogo)
                            <img src="{{ $displayLogo }}" alt="{{ $displayLogoAlt }}">
                        @else
                            {{ $vendor['logo_initials'] }}
                        @endif
                    </span>
                    @endif
                    @if($showStoreName)
                    <span class="fw-bold text-truncate" style="color:var(--gv-blue);font-family:'Plus Jakarta Sans',sans-serif;font-size:1rem;">{{ $displayStoreName }}</span>
                    @endif
                </a>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @php
                    $bqHeaderCats = [];
                    foreach ($products as $__bp) {
                        $__bc = trim((string) ($__bp['category'] ?? '')) ?: 'General';
                        $bqHeaderCats[$__bc] = ($bqHeaderCats[$__bc] ?? 0) + 1;
                    }
                @endphp
                @if(count($bqHeaderCats) > 0)
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border rounded-pill px-2 px-sm-3 dropdown-toggle d-inline-flex align-items-center gap-1 fw-semibold text-nowrap" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:0.76rem;color:var(--gv-blue);">
                        <i class="bi bi-grid-fill"></i><span class="d-none d-sm-inline">All Categories</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-4 py-2" style="min-width:220px;max-height:340px;overflow-y:auto;">
                        @foreach($bqHeaderCats as $__cn => $__cc)
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center small py-2" href="store/{{ urlencode($vendor['subdomain']) }}/products?category={{ urlencode($__cn) }}">
                                    <span>{{ $__cn }}</span>
                                    <span class="badge rounded-pill bg-light text-muted border">{{ $__cc }}</span>
                                </a>
                            </li>
                        @endforeach
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item small fw-bold text-center py-2" style="color:var(--gv-blue);" href="store/{{ urlencode($vendor['subdomain']) }}/categories">
                                View All Categories <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </li>
                    </ul>
                </div>
                @endif
                @if($showLoyalty)
                <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}&view=rewards"
                   class="d-inline-flex align-items-center gap-1 text-decoration-none px-2 py-1 rounded-pill"
                   style="background:#ECFDF5;color:#047857;border:1px solid #A7F3D0;font-size:0.72rem;font-weight:700;" title="Loyalty Points">
                    <i class="bi bi-coin"></i>
                    <span class="d-none d-sm-inline">Loyalty Points</span>
                    @if(!empty($buyerLoyaltyPoints))<span>{{ $buyerLoyaltyPoints }}</span>@endif
                </a>
                @endif
                @if($showSearch)
                <button type="button" class="btn btn-sm border-0 p-1 text-dark" id="bqSearchToggle" aria-label="Search">
                    <i class="bi bi-search fs-6"></i>
                </button>
                @endif
                <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}&view=wishlist" class="btn btn-sm border-0 p-1 text-dark position-relative" aria-label="Wishlist" title="Wishlist">
                    <i class="bi bi-heart fs-6"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" style="font-size:0.58rem;" data-wish-count>0</span>
                </a>
                <button type="button" class="bq-cart-pill" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Cart">
                    <i class="bi bi-bag"></i>
                    <span id="cartBadge">0</span>
                </button>
            </div>
        </div>
        @if($showSearch)
        <div id="bqSearchWrap" class="d-none px-3 pb-2" style="max-width:1140px;margin:0 auto;">
            <input type="search" id="bqSearchInput" class="form-control form-control-sm rounded-pill px-3" placeholder="Search products in {{ $displayStoreName }}...">
        </div>
        @endif
    </header>

    <main class="bq-wrap d-flex flex-column">
        <!-- 1. 50/50 Split Hero Promo Card -->
        @if(($sfVis['hero'] ?? true) !== false)
        <section class="bq-split-hero" style="order:{{ $sfOrder['hero'] ?? 0 }};">
            <div class="bq-split-left" style="text-align:{{ $sfHero['text_alignment'] ?? 'left' }};">
                <div>
                    <span class="bq-new-badge">{{ !empty($firstSlide['eyebrow']) ? $firstSlide['eyebrow'] : 'NEW DROP' }}</span>
                    <h1 class="bq-split-title">{{ !empty($firstSlide['headline']) ? $firstSlide['headline'] : ($vendor['business_type'] ?: $displayStoreName) }}</h1>
                    <p class="bq-split-sub mb-0">{{ !empty($firstSlide['subheadline']) ? $firstSlide['subheadline'] : ($vendor['tagline'] ?: ('Curated essentials from ' . $displayStoreName)) }}</p>
                </div>
                <a href="{{ !empty($firstSlide['cta_link']) ? $firstSlide['cta_link'] : '#bqBestSellers' }}" class="bq-split-cta mt-3">{{ !empty($firstSlide['cta_label']) ? $firstSlide['cta_label'] : 'Shop Now →' }}</a>
            </div>
            <div class="bq-split-right">
                @php $bqHeroImg = !empty($firstSlide['image']) ? $firstSlide['image'] : ($bannerUrl ?: (!empty($products[0]['image_path']) ? assetUrl($products[0]['image_path']) : '')); @endphp
                @if($bqHeroImg)
                    <img src="{{ $bqHeroImg }}" alt="{{ $firstSlide['image_alt'] ?? $displayStoreName }}" style="object-position:{{ $firstSlide['focal_point'] ?? '50% 50%' }};">
                @endif
            </div>
        </section>
        @endif

        @include('storefront.partials.custom-banners', ['slot' => 'after_hero'])

        <!-- 2. Circular Category Avatars -->
        @php
            $catThumbs = [];
            if (!empty($sfCat['items']) && is_array($sfCat['items'])) {
                foreach ($sfCat['items'] as $ci) {
                    if (empty($ci['enabled'])) continue;
                    $cName = trim((string)($ci['name'] ?? ''));
                    if ($cName !== '') {
                        $catThumbs[$cName] = !empty($ci['image']) ? $ci['image'] : $bannerUrl;
                    }
                }
            }
            if (empty($catThumbs)) {
                foreach ($products as $pr) {
                    $cName = trim((string)($pr['category'] ?? ''));
                    if ($cName !== '' && !isset($catThumbs[$cName])) {
                        $catThumbs[$cName] = assetUrl($pr['image_path']) ?: $bannerUrl;
                    }
                }
            }
        @endphp
        @if(($sfCat['enabled'] ?? true) !== false && ($sfVis['categories'] ?? true) !== false && count($catThumbs) > 0)
            <section class="mb-4" style="order:{{ $sfOrder['categories'] ?? 1 }};">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0">{{ !empty($sfCat['title']) ? $sfCat['title'] : 'Explore Categories' }}</h2>
                    <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);">{{ !empty($sfCat['view_all_label']) ? $sfCat['view_all_label'] : ('All ' . count($catThumbs)) }}</a>
                </div>
                <div class="bq-cat-strip">
                    <div class="bq-cat-item active bq-cat-filter" data-cat="All">
                        <div class="bq-cat-ring">
                            @if($bannerUrl)
                                <img src="{{ $bannerUrl }}" alt="All" loading="lazy">
                            @endif
                        </div>
                        <div class="bq-cat-lbl text-truncate">All</div>
                    </div>
                    @foreach($catThumbs as $cName => $cImg)
                        <div class="bq-cat-item bq-cat-filter" data-cat="{{ $cName }}">
                            <div class="bq-cat-ring">
                                @if($cImg)
                                    <img src="{{ $cImg }}" alt="{{ $cName }}" loading="lazy">
                                @endif
                            </div>
                            <div class="bq-cat-lbl text-truncate">{{ $cName }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @include('storefront.partials.custom-banners', ['slot' => 'after_categories'])

        <!-- 3. Horizontal Swipeable Best Sellers Carousel -->
        @php
            $bqSec = $sfProdSecs[0] ?? [];
            $bqProducts = !empty($bqSec) ? \App\Services\StorefrontContentService::resolveSectionProducts($bqSec, $products) : $products;
            $bqGrouped = [];
            foreach ($bqProducts as $bp) {
                $bc = trim((string) ($bp['category'] ?? '')) ?: 'General';
                $bqGrouped[$bc][] = $bp;
            }
            $bqFeatured = array_slice($bqGrouped, 0, 3, true);
        @endphp
        @if(($sfVis['products'] ?? true) !== false)
        <section id="bqBestSellers" class="mb-3" style="order:{{ $sfOrder['products'] ?? 2 }};">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <span class="badge rounded-pill mb-1" style="background:#EEF2FF;color:var(--gv-blue);font-size:0.64rem;letter-spacing:0.05em;">FEATURED COLLECTIONS</span>
                    <h2 class="h6 fw-bold mb-0">{{ !empty($bqSec['title']) ? $bqSec['title'] : 'Highlighted Categories' }}</h2>
                </div>
                <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);">All Categories ({{ count($bqGrouped) }}) →</a>
            </div>

            @foreach($bqFeatured as $bqCatName => $bqItems)
                <div class="bq-cat-shelf mb-4 p-3 rounded-4 border bg-light" data-shelf-cat="{{ $bqCatName }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <h3 class="small fw-bold text-dark mb-0">{{ $bqCatName }}</h3>
                            <span class="badge rounded-pill bg-light text-muted border" style="font-size:0.65rem;">{{ count($bqItems) }}</span>
                        </div>
                        <a href="store/{{ urlencode($vendor['subdomain']) }}/products?category={{ urlencode($bqCatName) }}" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);font-size:0.78rem;">View all →</a>
                    </div>
                    <div class="bq-carousel">
                        @foreach(array_slice($bqItems, 0, 6) as $p)
                            @php
                                $pImg = assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F6F8FC/003B95?text=Product';
                                $orig = $p['original_price'] !== null ? (float)$p['original_price'] : 0;
                                $prc  = (float)$p['price'];
                                $savePct = ($orig > $prc && $orig > 0) ? (int)round((($orig - $prc) / $orig) * 100) : 0;
                            @endphp
                            <article class="bq-prod-card bq-prod-item"
                                     data-cat="{{ $p['category'] }}"
                                     data-name="{{ strtolower($p['name'] . ' ' . $p['category']) }}">
                                <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int)$p['id'] }}" class="bq-prod-img text-decoration-none">
                                    <img src="{{ $pImg }}" alt="{{ $p['name'] }}" loading="lazy">
                                    <button type="button" class="sf-wish-btn" data-wish-id="{{ (int)$p['id'] }}" aria-label="Add to wishlist"><i class="bi bi-heart"></i></button>
                                    @if($savePct > 0)
                                        <span class="bq-save-pill">Save {{ $savePct }}%</span>
                                    @endif
                                </a>
                                <div class="p-2 p-sm-3 d-flex flex-column flex-grow-1">
                                    <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int)$p['id'] }}" class="text-decoration-none text-dark fw-bold small text-truncate mb-1">{{ $p['name'] }}</a>
                                    <div class="d-flex align-items-baseline gap-2 mb-2">
                                        <span class="fw-bold" style="color:var(--gv-blue);font-size:0.88rem;">{{ formatINR($prc) }}</span>
                                        @if($orig > $prc)
                                            <span class="text-muted text-decoration-line-through" style="font-size:0.7rem;">{{ formatINR($orig) }}</span>
                                        @endif
                                    </div>
                                    <button type="button" class="bq-choose-solid mt-auto quick-view-btn" data-id="{{ (int)$p['id'] }}">
                                        Choose options
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
        @endif

        <!-- 4. Deal of the Day Spotlight -->
        @php $dealProd = $products[0] ?? null; @endphp
        @if(($sfPromo['enabled'] ?? true) !== false && ($sfVis['promo'] ?? true) !== false && ($dealProd || !empty($sfPromo['headline'])))
            @php
                $dealImg = !empty($sfPromo['image']) ? $sfPromo['image'] : ($dealProd ? (assetUrl($dealProd['image_path']) ?: 'https://placehold.co/300x300/F6F8FC/003B95?text=Deal') : 'https://placehold.co/300x300/F6F8FC/003B95?text=Deal');
            @endphp
            <section class="bq-deal-card" style="order:{{ $sfOrder['promo'] ?? 3 }};">
                <img src="{{ $dealImg }}" alt="{{ $sfPromo['image_alt'] ?? ($sfPromo['headline'] ?? 'Deal') }}" class="bq-deal-thumb" loading="lazy" style="object-position:{{ $sfPromo['focal_point'] ?? '50% 50%' }};">
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-uppercase" style="color:var(--gv-accent);font-size:0.65rem;letter-spacing:0.06em;">{{ !empty($sfPromo['eyebrow']) ? $sfPromo['eyebrow'] : 'DEAL OF THE DAY' }}</div>
                    <div class="fw-bold small text-truncate">{{ !empty($sfPromo['headline']) ? $sfPromo['headline'] : ($dealProd['name'] ?? '') }}</div>
                    <div class="text-muted" style="font-size:0.76rem;">{{ !empty($sfPromo['text']) ? $sfPromo['text'] : ($dealProd ? formatINR((float)$dealProd['price']) . ' · Free COD' : '') }}</div>
                    @if(!empty($sfPromo['countdown_end']))
                        <div class="small fw-bold mt-1" style="color:var(--gv-accent);font-size:0.72rem;" data-sf-countdown="{{ $sfPromo['countdown_end'] }}"></div>
                    @endif
                </div>
                @if(!empty($sfPromo['cta_link']) && $sfPromo['cta_link'] !== '#store-products-anchor')
                    <a href="{{ $sfPromo['cta_link'] }}" class="bq-buy-btn text-decoration-none">{{ !empty($sfPromo['cta_label']) ? $sfPromo['cta_label'] : 'Buy' }}</a>
                @elseif($dealProd)
                    <button type="button" class="bq-buy-btn buy-now-btn" data-id="{{ (int)$dealProd['id'] }}">{{ !empty($sfPromo['cta_label']) ? $sfPromo['cta_label'] : 'Buy' }}</button>
                @endif
            </section>
        @endif

        <!-- 5. Trust Strip -->
        @include('storefront.partials.custom-banners', ['slot' => 'after_products'])
        @include('storefront.partials.offers-and-reviews')
        @include('storefront.partials.custom-banners', ['slot' => 'after_promo'])
        @include('storefront.partials.custom-banners', ['slot' => 'after_reviews'])

        @if(($sfVis['trust'] ?? true) !== false)
        <section class="row g-2 mb-4" style="order:{{ $sfOrder['trust'] ?? 4 }};">
            <div class="col-4">
                <div class="bq-trust-tile">
                    <i class="bi bi-arrow-return-left fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold" style="font-size:0.72rem;">Free Returns</div>
                </div>
            </div>
            <div class="col-4">
                <div class="bq-trust-tile">
                    <i class="bi bi-truck fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold" style="font-size:0.72rem;">24h Dispatch</div>
                </div>
            </div>
            <div class="col-4">
                <div class="bq-trust-tile">
                    <i class="bi bi-shield-check fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold" style="font-size:0.72rem;">UPI / COD</div>
                </div>
            </div>
        </section>
        @endif

        <!-- Compact Footer -->
        @if(($sfFtr['enabled'] ?? true) !== false && ($sfVis['footer'] ?? true) !== false)
        <footer class="text-center pt-3 border-top" style="order:{{ $sfOrder['footer'] ?? 6 }};">
            <div class="fw-bold small" style="color:var(--gv-blue);">{{ $displayStoreName }}</div>
            @if(!empty($sfFtr['about_text']))
                <div class="text-muted small mb-1" style="font-size:0.74rem;">{{ $sfFtr['about_text'] }}</div>
            @endif
            <div class="text-muted" style="font-size:0.74rem;">{{ $subdomainDisplay }} · Powered by Kartiora</div>
        </footer>
        @endif
    </main>

    @php $sfWdg = ($sfContent ?? [])['widgets'] ?? []; @endphp
    @if(($sfWdg['chat_enabled'] ?? true) !== false && !empty($storeWaClean))
        <a href="https://wa.me/{{ $storeWaClean }}?text={{ urlencode('Hi ' . $displayStoreName . ', I have a question about your store.') }}"
           target="_blank" rel="noopener" aria-label="Chat on WhatsApp"
           style="position:fixed;right:16px;bottom:20px;z-index:1030;background:var(--gv-blue,#003B95);color:#FFFFFF;border-radius:999px;padding:0.65rem 1rem;font-weight:700;font-size:0.8rem;text-decoration:none;display:inline-flex;align-items:center;gap:0.45rem;box-shadow:0 10px 26px rgba(15,23,42,0.22);">
            <i class="bi bi-chat-dots-fill"></i><span>{{ !empty($sfWdg['chat_label']) ? $sfWdg['chat_label'] : 'Chat with us' }}</span>
        </a>
    @endif

    @include('storefront.partials.modals')
@endsection

@push('scripts_before_bootstrap')
    <script>
        window.KARTIORA_PRODUCTS   = {!! json_encode($productsJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        window.KARTIORA_VENDOR_ID  = {{ (int)($vendor['id'] ?? 0) }};
        window.KARTIORA_STORE_SLUG = {!! json_encode($vendor['subdomain'] ?? '') !!};
        window.KARTIORA_STORE_NAME = {!! json_encode($vendor['name'] ?? '') !!};
    </script>
@endpush

@push('scripts')
    <script>
        (function() {
            const items = Array.from(document.querySelectorAll('.bq-prod-item'));
            let activeCat = 'All';
            let searchQ = '';

            function applyFilter() {
                document.querySelectorAll('.bq-cat-shelf').forEach((shelf) => {
                    const okShelfCat = activeCat === 'All' || shelf.dataset.shelfCat === activeCat;
                    let visible = 0;
                    shelf.querySelectorAll('.bq-prod-item').forEach((el) => {
                        const okCat = activeCat === 'All' || el.dataset.cat === activeCat;
                        const okQ   = !searchQ || (el.dataset.name || '').includes(searchQ);
                        const show  = okCat && okQ;
                        el.classList.toggle('d-none', !show);
                        if (show) visible++;
                    });
                    shelf.classList.toggle('d-none', !(okShelfCat && visible > 0));
                });
            }

            document.querySelectorAll('.bq-cat-filter').forEach((card) => {
                card.addEventListener('click', () => {
                    document.querySelectorAll('.bq-cat-filter').forEach((c) => c.classList.remove('active'));
                    card.classList.add('active');
                    activeCat = card.dataset.cat || 'All';
                    applyFilter();
                });
            });

            document.getElementById('bqSearchToggle')?.addEventListener('click', () => {
                const w = document.getElementById('bqSearchWrap');
                w?.classList.toggle('d-none');
                if (!w?.classList.contains('d-none')) document.getElementById('bqSearchInput')?.focus();
            });
            document.getElementById('bqSearchInput')?.addEventListener('input', (e) => {
                searchQ = e.target.value.trim().toLowerCase();
                applyFilter();
            });
        })();
    </script>
@endpush
