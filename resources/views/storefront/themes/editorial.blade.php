@extends('layouts.storefront')

@section('title', $vendor['name'] . ' — Official Store')

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { background: #FFFFFF !important; }
        .ed-topbar {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .ed-topbar-inner {
            max-width: 1140px;
            margin: 0 auto;
            height: 58px;
            padding: 0 1rem;
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 0.75rem;
        }
        .ed-topbar-inner > :first-child { justify-self: start; }
        .ed-topbar-inner > :nth-child(2) { justify-self: center; }
        .ed-topbar-inner > :last-child { justify-self: end; }
        @media (max-width: 767.98px) {
            html, body { overflow-x: clip; max-width: 100%; }
            .ed-topbar-inner { display: flex; justify-content: space-between; padding: 0 0.5rem; gap: 0.35rem; }
            .ed-icon-btn { width: 32px; height: 32px; font-size: 1rem; }
            .ed-brand-logo { width: 26px; height: 26px; }
            .ed-brand-name { font-size: 0.9rem; max-width: 118px; }
        }
        .ed-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 999px;
            border: 0;
            background: transparent;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            text-decoration: none;
            position: relative;
        }
        .ed-icon-btn:hover { background: rgba(255,255,255,0.14); color: #FFFFFF; }
        .ed-brand-logo {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            border: 1px solid rgba(255,255,255,0.35);
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 800;
            background: rgba(255,255,255,0.12);
            color: #FFFFFF;
            flex-shrink: 0;
        }
        .ed-brand-logo img { width: 100%; height: 100%; object-fit: cover; }
        .ed-brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 1.05rem;
            letter-spacing: -0.02em;
            color: #FFFFFF;
        }
        .ed-cart-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            min-width: 16px;
            height: 16px;
            border-radius: 999px;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.62rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
        }
        .ed-wrap { max-width: 1140px; margin: 0 auto; padding: 1rem 1rem 5.5rem; }

        /* Tall Rounded Editorial Hero (Figma 3211:28) */
        .ed-hero {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            min-height: 410px;
            background: var(--gv-indigo, #002768);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 2.25rem 1.5rem 1.15rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            margin-bottom: 1.75rem;
        }
        .ed-hero-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            opacity: 0;
            transition: opacity 0.65s ease;
        }
        .ed-hero-bg.active { opacity: 1; }
        .ed-slide-text {
            transition: opacity 0.45s ease;
        }
        .ed-dot { width: 8px; height: 8px; border-radius: 999px; background: rgba(255,255,255,0.5); border: 0; padding: 0; cursor: pointer; transition: all 0.2s ease; }
        .ed-dot.active { width: 22px; height: 8px; background: #FFFFFF; }
        .ed-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(0,0,0,0.58) 0%, rgba(0,0,0,0.22) 50%, rgba(0,0,0,0.68) 100%);
            z-index: 1;
        }
        .ed-hero-content { position: relative; z-index: 2; text-align: center; }
        .ed-hero-kicker {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.86);
            margin-bottom: 0.55rem;
        }
        .ed-hero-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 800;
            font-size: clamp(2.1rem, 5vw, 3.2rem);
            line-height: 1.05;
            letter-spacing: -0.02em;
            text-transform: uppercase;
            color: #FFFFFF;
            margin-bottom: 0.6rem;
        }
        .ed-hero-sub {
            font-size: 0.76rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.9);
            max-width: 520px;
            margin: 0 auto;
        }
        .ed-hero-bottom {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 2rem;
        }
        .ed-dots { display: inline-flex; align-items: center; gap: 7px; }
        .ed-hero-cta {
            background: #FFFFFF;
            color: #111827;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.52rem 1.05rem;
            border-radius: 999px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.16);
        }

        /* Horizontal Lifestyle Category Story Cards (Figma 3211:46) */
        .ed-story-strip {
            display: flex;
            justify-content: safe center;
            gap: 14px;
            overflow-x: auto;
            padding-bottom: 6px;
            scrollbar-width: none;
        }
        .ed-story-strip::-webkit-scrollbar { display: none; }
        .ed-story-card {
            position: relative;
            width: 132px;
            height: 168px;
            border-radius: 12px;
            overflow: hidden;
            background: #F3F4F6;
            flex-shrink: 0;
            cursor: pointer;
            border: 2px solid transparent;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .ed-story-card.active { border-color: var(--gv-blue, #003B95); }
        .ed-story-card img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ed-story-grad {
            position: absolute;
            inset: auto 0 0 0;
            height: 62px;
            background: linear-gradient(0deg, rgba(0,0,0,0.72) 0%, rgba(0,0,0,0) 100%);
        }
        .ed-story-lbl {
            position: absolute;
            left: 10px;
            bottom: 10px;
            right: 10px;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.86rem;
            z-index: 2;
        }

        /* Tabs & Clean Product Grid (Figma 3211:77) */
        .ed-tabs {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #E5E7EB;
            margin-bottom: 1rem;
        }
        .ed-tab-btn {
            border: 0;
            background: transparent;
            padding: 0.55rem 0;
            margin-right: 1.25rem;
            font-weight: 700;
            font-size: 0.92rem;
            color: #6B7280;
            border-bottom: 2.5px solid transparent;
        }
        .ed-tab-btn.active {
            color: var(--gv-blue, #003B95);
            border-bottom-color: var(--gv-blue, #003B95);
        }
        .ed-prod-card {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .ed-prod-media {
            position: relative;
            aspect-ratio: 1 / 1;
            background: #F7F8FA;
            overflow: hidden;
        }
        .ed-prod-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ed-save-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: var(--gv-accent, #FF7A00);
            color: #FFFFFF;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
        }
        .ed-rating-pill {
            position: absolute;
            bottom: 8px;
            left: 8px;
            background: rgba(255,255,255,0.94);
            color: #111827;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .ed-choose-btn {
            border: 1.5px solid var(--gv-blue, #003B95);
            background: #FFFFFF;
            color: var(--gv-blue, #003B95);
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.78rem;
            padding: 0.48rem 0.5rem;
            width: 100%;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }
        .ed-choose-btn:hover {
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
        }

        /* Trust Strip & Floating Chat */
        .ed-trust-strip {
            background: #F7F8FA;
            border-top: 1px solid #E5E7EB;
            border-bottom: 1px solid #E5E7EB;
            padding: 1.25rem 1rem;
            margin-top: 2rem;
        }
        .ed-float-chat {
            position: fixed;
            right: 16px;
            bottom: 20px;
            z-index: 1030;
            background: var(--gv-blue, #003B95);
            color: #FFFFFF;
            border-radius: 999px;
            padding: 0.65rem 1rem;
            font-weight: 700;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            box-shadow: 0 10px 24px rgba(0,0,0,0.22);
        }
        .ed-float-chat:hover { color: #FFFFFF; filter: brightness(1.08); }
    </style>
@endpush

@section('content')
    @php
        $sf = $sfContent ?? [];
        $sfAnn = $sf['announcement'] ?? [];
        $sfHdr = $sf['header'] ?? [];
        $sfHero = $sf['hero'] ?? [];
        $sfCat = $sf['categories'] ?? [];
        $sfProdSecs = $sf['product_sections'] ?? [];
        $sfFtr = $sf['footer'] ?? [];
        $sfWdg = $sf['widgets'] ?? [];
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
        $showLoyalty      = ($sfHdr['show_loyalty'] ?? true) !== false;
        $isSticky         = ($sfHdr['sticky'] ?? true) !== false;
    @endphp

    @if(!empty($sfAnn['enabled']) && !empty($sfAnn['text']))
        <div class="text-center py-1 px-3 small fw-semibold"
             style="background:{{ !empty($sfAnn['bg_color']) ? $sfAnn['bg_color'] : '#07193A' }};color:{{ !empty($sfAnn['text_color']) ? $sfAnn['text_color'] : '#FFFFFF' }};font-size:0.74rem;">
            @if(!empty($sfAnn['link']))
                <a href="{{ $sfAnn['link'] }}" class="text-decoration-none" style="color:inherit;">{{ $sfAnn['text'] }}</a>
            @else
                {{ $sfAnn['text'] }}
            @endif
        </div>
    @endif

    <!-- 1. Solid Brand-Color Top Header -->
    <header class="ed-topbar" style="{{ !$isSticky ? 'position:relative;' : '' }}">
        <div class="ed-topbar-inner" style="position:relative;">
            <button type="button" class="ed-icon-btn" data-bs-toggle="offcanvas" data-bs-target="#storeNavDrawer" aria-label="Menu">
                <i class="bi bi-list fs-4"></i>
            </button>

            <a href="store/{{ urlencode($vendor['subdomain']) }}"
               class="text-decoration-none d-inline-flex align-items-center justify-content-center gap-2 min-w-0"
               style="{{ $isSoloBrand ? 'position:absolute;left:50%;transform:translateX(-50%);max-width:54%;' : '' }}">
                @if($showLogo)
                <span class="ed-brand-logo" style="{{ !$showStoreName ? 'width:36px;height:36px;' : '' }}">
                    @if($displayLogo)
                        <img src="{{ $displayLogo }}" alt="{{ $displayLogoAlt }}">
                    @else
                        {{ $vendor['logo_initials'] }}
                    @endif
                </span>
                @endif
                @if($showStoreName)
                <span class="ed-brand-name text-truncate">{{ $displayStoreName }}</span>
                @endif
            </a>

            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                @php
                    $edHeaderCats = [];
                    foreach ($products as $__ep) {
                        $__ec = trim((string) ($__ep['category'] ?? '')) ?: 'General';
                        $edHeaderCats[$__ec] = ($edHeaderCats[$__ec] ?? 0) + 1;
                    }
                @endphp
                @if(count($edHeaderCats) > 0)
                <div class="dropdown d-none d-sm-block">
                    <button class="ed-icon-btn w-auto px-2 dropdown-toggle d-inline-flex align-items-center gap-1 text-nowrap" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size:0.75rem;font-weight:700;">
                        <i class="bi bi-grid-fill"></i><span class="d-none d-md-inline">All Categories</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-4 py-2" style="min-width:220px;max-height:340px;overflow-y:auto;">
                        @foreach($edHeaderCats as $__cn => $__cc)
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
                   style="background:rgba(16,185,129,0.92);color:#fff;font-size:0.72rem;font-weight:700;" title="Loyalty Points">
                    <i class="bi bi-coin"></i>
                    <span class="d-none d-sm-inline">Loyalty Points</span>
                    @if(!empty($buyerLoyaltyPoints))<span>{{ $buyerLoyaltyPoints }}</span>@endif
                </a>
                @endif
                @if($showSearch)
                <button type="button" class="ed-icon-btn" id="edSearchToggle" aria-label="Search">
                    <i class="bi bi-search"></i>
                </button>
                @endif
                <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}&view=wishlist" class="ed-icon-btn" aria-label="Wishlist" title="Wishlist">
                    <i class="bi bi-heart"></i>
                    <span class="ed-cart-badge d-none" data-wish-count>0</span>
                </a>
                <button type="button" class="ed-icon-btn" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Cart">
                    <i class="bi bi-bag"></i>
                    <span id="cartBadge" class="ed-cart-badge">0</span>
                </button>
            </div>
        </div>
        <!-- Collapsible Search Bar -->
        @if($showSearch)
        <div id="edSearchWrap" class="d-none px-3 pb-2" style="max-width:1140px;margin:0 auto;">
            <input type="search" id="edSearchInput" class="form-control form-control-sm rounded-pill px-3" placeholder="Search products in {{ $displayStoreName }}...">
        </div>
        @endif
    </header>

    <main class="ed-wrap d-flex flex-column">
        <!-- 2. Auto-Scrolling Tall Rounded Editorial Hero Carousel -->
        @php
            $heroSlides = [];
            if (!empty($sfHero['slides']) && is_array($sfHero['slides'])) {
                foreach ($sfHero['slides'] as $sl) {
                    $heroSlides[] = [
                        'img'     => !empty($sl['image']) ? $sl['image'] : ($bannerUrl ?: (!empty($products[0]['image_path']) ? assetUrl($products[0]['image_path']) : '')),
                        'alt'     => $sl['image_alt'] ?? ($sl['headline'] ?? $displayStoreName),
                        'focal'   => $sl['focal_point'] ?? '50% 50%',
                        'kicker'  => $sl['eyebrow'] ?? '',
                        'title'   => $sl['headline'] ?? ($vendor['business_type'] ?: 'ROOTED IN CRAFT'),
                        'sub'     => $sl['subheadline'] ?? '',
                        'ctaText' => $sl['cta_label'] ?? 'Shop Collection →',
                        'ctaHref' => !empty($sl['cta_link']) ? $sl['cta_link'] : '#edProductsSection',
                    ];
                }
            }
            if (empty($heroSlides)) {
                $heroSlides[] = [
                    'img'     => $bannerUrl ?: (!empty($products[0]['image_path']) ? assetUrl($products[0]['image_path']) : ''),
                    'alt'     => $displayStoreName,
                    'focal'   => '50% 50%',
                    'kicker'  => strtoupper($displayStoreName) . (!empty($vendor['location']) ? ' · ' . strtoupper($vendor['location']) : ''),
                    'title'   => $vendor['business_type'] ?: 'ROOTED IN CRAFT',
                    'sub'     => $vendor['tagline'] ?: ('Explore curated products from ' . $displayStoreName),
                    'ctaText' => 'Shop Collection →',
                    'ctaHref' => '#edProductsSection',
                ];
            }
            $overlayAlpha = max(0, min(85, (int) ($sfHero['overlay_darkness'] ?? 45))) / 100;
            $heroAlign = $sfHero['text_alignment'] ?? 'center';
            $heroTextColor = ($sfHero['text_color'] ?? 'auto') === 'dark' ? '#0F172A' : '#FFFFFF';
        @endphp
        @if(($sfVis['hero'] ?? true) !== false)
        <section class="ed-hero" id="edHeroCarousel" style="order:{{ $sfOrder['hero'] ?? 0 }};">
            @foreach($heroSlides as $sIdx => $sl)
                @if(!empty($sl['img']))
                    <img src="{{ $sl['img'] }}" alt="{{ $sl['alt'] }}" class="ed-hero-bg {{ $sIdx === 0 ? 'active' : '' }}" data-slide-img="{{ $sIdx }}" style="object-position:{{ $sl['focal'] }};">
                @endif
            @endforeach
            <div class="ed-hero-overlay" style="background:linear-gradient(180deg, rgba(0,0,0,{{ min(0.9, $overlayAlpha + 0.1) }}) 0%, rgba(0,0,0,{{ max(0.05, $overlayAlpha - 0.15) }}) 50%, rgba(0,0,0,{{ min(0.92, $overlayAlpha + 0.18) }}) 100%);"></div>

            <div class="ed-hero-content ed-slide-text" id="edSlideText" style="text-align:{{ $heroAlign }};">
                <div class="ed-hero-kicker" id="edSlideKicker" style="color:{{ $heroTextColor }};opacity:0.88;">{{ $heroSlides[0]['kicker'] }}</div>
                <h1 class="ed-hero-title" id="edSlideTitle" style="color:{{ $heroTextColor }};">{{ $heroSlides[0]['title'] }}</h1>
                <div class="ed-hero-sub" id="edSlideSub" style="color:{{ $heroTextColor }};opacity:0.9;{{ $heroAlign === 'left' ? 'margin:0;' : ($heroAlign === 'right' ? 'margin:0 0 0 auto;' : '') }}">{{ $heroSlides[0]['sub'] }}</div>
            </div>

            <div class="ed-hero-bottom">
                <div class="ed-dots" role="tablist" aria-label="Hero slides">
                    @foreach($heroSlides as $sIdx => $sl)
                        <button type="button" class="ed-dot {{ $sIdx === 0 ? 'active' : '' }}" data-slide-dot="{{ $sIdx }}" aria-label="Slide {{ $sIdx + 1 }}"></button>
                    @endforeach
                </div>
                <a href="{{ $heroSlides[0]['ctaHref'] }}" class="ed-hero-cta" id="edSlideCta">{{ $heroSlides[0]['ctaText'] }}</a>
            </div>
        </section>
        @endif

        @include('storefront.partials.custom-banners', ['slot' => 'after_hero'])

        <!-- 3. Horizontal Lifestyle Category Story Cards -->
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
                    <h2 class="h6 fw-bold mb-0" style="font-size:1.08rem;">{{ !empty($sfCat['title']) ? $sfCat['title'] : 'Shop by Space' }}</h2>
                    <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);">{{ !empty($sfCat['view_all_label']) ? $sfCat['view_all_label'] : 'View all' }}</a>
                </div>
                <div class="ed-story-strip">
                    <div class="ed-story-card active ed-cat-filter" data-cat="All">
                        @if($bannerUrl)
                            <img src="{{ $bannerUrl }}" alt="All" loading="lazy">
                        @endif
                        <div class="ed-story-grad"></div>
                        <div class="ed-story-lbl">All Items</div>
                    </div>
                    @foreach($catThumbs as $cName => $cImg)
                        <div class="ed-story-card ed-cat-filter" data-cat="{{ $cName }}">
                            @if($cImg)
                                <img src="{{ $cImg }}" alt="{{ $cName }}" loading="lazy">
                            @endif
                            <div class="ed-story-grad"></div>
                            <div class="ed-story-lbl text-truncate">{{ $cName }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @include('storefront.partials.custom-banners', ['slot' => 'after_categories'])

        <!-- 4. Best Sellers / New Arrivals Product Grid -->
        @php
            $tab1Title = $sfProdSecs[0]['title'] ?? 'Best Sellers';
            $tab2Title = $sfProdSecs[1]['title'] ?? 'New Arrivals';
            $edGrouped = [];
            foreach ($products as $ep) {
                $ec = trim((string) ($ep['category'] ?? '')) ?: 'General';
                $edGrouped[$ec][] = $ep;
            }
            $edFeatured = array_slice($edGrouped, 0, 3, true);
        @endphp
        @if(($sfVis['products'] ?? true) !== false)
        <section id="edProductsSection" style="order:{{ $sfOrder['products'] ?? 2 }};">
            <div class="ed-tabs">
                <div>
                    <button type="button" class="ed-tab-btn active" data-tab="all">{{ $tab1Title }}</button>
                    <button type="button" class="ed-tab-btn" data-tab="new">{{ $tab2Title }}</button>
                </div>
                <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);" id="edProdCount">All Categories ({{ count($edGrouped) }}) →</a>
            </div>

            <div id="edCategoryShelves" class="d-flex flex-column gap-4 mt-3">
                @foreach($edFeatured as $edCatName => $edItems)
                    <div class="ed-cat-shelf p-3 p-md-4 rounded-4 border bg-light" data-shelf-cat="{{ $edCatName }}">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <h3 class="h6 fw-bold mb-0">{{ $edCatName }}</h3>
                                <span class="badge rounded-pill bg-light text-muted border" style="font-size:0.68rem;">{{ count($edItems) }}</span>
                            </div>
                            <a href="store/{{ urlencode($vendor['subdomain']) }}/products?category={{ urlencode($edCatName) }}" class="small fw-semibold text-decoration-none" style="color:var(--gv-blue);">
                                View all {{ count($edItems) }} →
                            </a>
                        </div>
                        <div class="row g-3">
                            @foreach(array_slice($edItems, 0, 4) as $p)
                                @php
                                    $pImg = assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F7F8FA/003B95?text=Product';
                                    $orig = $p['original_price'] !== null ? (float)$p['original_price'] : 0;
                                    $prc  = (float)$p['price'];
                                    $savePct = ($orig > $prc && $orig > 0) ? (int)round((($orig - $prc) / $orig) * 100) : 0;
                                @endphp
                                <div class="col-6 col-md-4 col-lg-3 ed-prod-col"
                                     data-cat="{{ $p['category'] }}"
                                     data-new="{{ !empty($p['is_new_arrival']) ? '1' : '0' }}"
                                     data-name="{{ strtolower($p['name'] . ' ' . $p['category']) }}">
                                    <article class="ed-prod-card">
                                        <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int)$p['id'] }}" class="ed-prod-media text-decoration-none">
                                            <img src="{{ $pImg }}" alt="{{ $p['name'] }}" loading="lazy">
                                            <button type="button" class="sf-wish-btn" data-wish-id="{{ (int)$p['id'] }}" aria-label="Add to wishlist"><i class="bi bi-heart"></i></button>
                                            @if($savePct > 0)
                                                <span class="ed-save-badge">Save {{ $savePct }}%</span>
                                            @endif
                                            <span class="ed-rating-pill"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$p['rating'], 1) }}</span>
                                        </a>
                                        <div class="p-2 p-sm-3 d-flex flex-column flex-grow-1">
                                            <div class="text-uppercase text-muted fw-semibold" style="font-size:0.64rem;letter-spacing:0.05em;">{{ $p['category'] }}</div>
                                            <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int)$p['id'] }}" class="text-decoration-none text-dark fw-semibold small text-truncate mb-1">{{ $p['name'] }}</a>
                                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                                <span class="fw-bold" style="color:var(--gv-blue);font-size:0.9rem;">{{ formatINR($prc) }}</span>
                                                @if($orig > $prc)
                                                    <span class="text-muted text-decoration-line-through" style="font-size:0.72rem;">{{ formatINR($orig) }}</span>
                                                @endif
                                            </div>
                                            <button type="button" class="ed-choose-btn mt-auto quick-view-btn" data-id="{{ (int)$p['id'] }}">
                                                Choose options
                                            </button>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center mt-4">
                <a href="store/{{ urlencode($vendor['subdomain']) }}/products" class="btn btn-outline-dark rounded-pill px-4 fw-semibold">
                    Browse All {{ count($products) }} Products →
                </a>
            </div>
        </section>
        @endif

        @include('storefront.partials.custom-banners', ['slot' => 'after_products'])

        @include('storefront.partials.offers-and-reviews')
        @include('storefront.partials.custom-banners', ['slot' => 'after_promo'])
        @include('storefront.partials.custom-banners', ['slot' => 'after_reviews'])
    </main>

    <!-- 5. Trust & Guarantee Strip -->
    @if(($sfVis['trust'] ?? true) !== false)
    <section class="ed-trust-strip">
        <div class="container" style="max-width:1140px;">
            <div class="row g-3 text-center">
                <div class="col-4">
                    <i class="bi bi-arrow-return-left fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold small">Free Returns</div>
                    <div class="text-muted" style="font-size:0.7rem;">{{ !empty($sfFtr['return_text']) ? $sfFtr['return_text'] : ($vendor['return_policy'] ?: '7-day easy policy') }}</div>
                </div>
                <div class="col-4">
                    <i class="bi bi-truck fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold small">Fast Dispatch</div>
                    <div class="text-muted" style="font-size:0.7rem;">{{ !empty($sfFtr['shipping_text']) ? $sfFtr['shipping_text'] : ($vendor['shipping_note'] ?: '24h dispatch') }}</div>
                </div>
                <div class="col-4">
                    <i class="bi bi-shield-check fs-5 d-block mb-1" style="color:var(--gv-blue);"></i>
                    <div class="fw-bold small">Secure UPI / COD</div>
                    <div class="text-muted" style="font-size:0.7rem;">100% protected</div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- 6. Compact Brand Footer -->
    @if(($sfFtr['enabled'] ?? true) !== false && ($sfVis['footer'] ?? true) !== false)
    <footer class="py-4 text-center bg-white">
        <div class="fw-bold small" style="color:var(--gv-blue);">{{ $displayStoreName }}</div>
        @if(!empty($sfFtr['about_text']))
            <div class="text-muted small mb-1" style="font-size:0.74rem;">{{ $sfFtr['about_text'] }}</div>
        @endif
        <div class="text-muted" style="font-size:0.75rem;">{{ $subdomainDisplay }} · Powered by Kartiora</div>
    </footer>
    @endif

    <!-- Floating WhatsApp Chat Pill -->
    @if(($sfWdg['chat_enabled'] ?? true) !== false && !empty($storeWaClean))
        <a href="https://wa.me/{{ $storeWaClean }}?text={{ urlencode('Hi ' . $displayStoreName . ', I have a question about your store.') }}"
           target="_blank" rel="noopener" class="ed-float-chat" aria-label="Chat on WhatsApp">
            <i class="bi bi-chat-dots-fill"></i><span>{{ !empty($sfWdg['chat_label']) ? $sfWdg['chat_label'] : 'Chat' }}</span>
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
            const cols = Array.from(document.querySelectorAll('.ed-prod-col'));
            const countEl = document.getElementById('edProdCount');
            let activeCat = 'All';
            let activeTab = 'all';
            let searchQ = '';

            function applyFilter() {
                let shown = 0;
                document.querySelectorAll('.ed-cat-shelf').forEach((shelf) => {
                    const okShelfCat = activeCat === 'All' || shelf.dataset.shelfCat === activeCat;
                    let shelfShown = 0;
                    shelf.querySelectorAll('.ed-prod-col').forEach((el) => {
                        const okCat = activeCat === 'All' || el.dataset.cat === activeCat;
                        const okTab = activeTab === 'all' || el.dataset.new === '1';
                        const okQ   = !searchQ || (el.dataset.name || '').includes(searchQ);
                        const vis   = okCat && okTab && okQ;
                        el.classList.toggle('d-none', !vis);
                        if (vis) { shelfShown++; shown++; }
                    });
                    shelf.classList.toggle('d-none', !(okShelfCat && shelfShown > 0));
                });
                if (countEl) countEl.textContent = shown + ' items';
            }

            document.querySelectorAll('.ed-cat-filter').forEach((card) => {
                card.addEventListener('click', () => {
                    document.querySelectorAll('.ed-cat-filter').forEach((c) => c.classList.remove('active'));
                    card.classList.add('active');
                    activeCat = card.dataset.cat || 'All';
                    applyFilter();
                });
            });

            document.querySelectorAll('.ed-tab-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.ed-tab-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeTab = btn.dataset.tab || 'all';
                    applyFilter();
                });
            });

            document.getElementById('edSearchToggle')?.addEventListener('click', () => {
                const w = document.getElementById('edSearchWrap');
                w?.classList.toggle('d-none');
                if (!w?.classList.contains('d-none')) document.getElementById('edSearchInput')?.focus();
            });
            document.getElementById('edSearchInput')?.addEventListener('input', (e) => {
                searchQ = e.target.value.trim().toLowerCase();
                applyFilter();
            });

            // Auto-scrolling Editorial Hero Carousel
            const slides = {!! json_encode($heroSlides, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            if (slides.length > 1) {
                let curSlide = 0;
                const heroEl  = document.getElementById('edHeroCarousel');
                const imgs    = document.querySelectorAll('[data-slide-img]');
                const dots    = document.querySelectorAll('[data-slide-dot]');
                const kicker  = document.getElementById('edSlideKicker');
                const title   = document.getElementById('edSlideTitle');
                const sub     = document.getElementById('edSlideSub');
                const cta     = document.getElementById('edSlideCta');
                const textBox = document.getElementById('edSlideText');

                function goToSlide(idx) {
                    curSlide = (idx + slides.length) % slides.length;
                    const s = slides[curSlide];
                    imgs.forEach((im) => im.classList.toggle('active', Number(im.dataset.slideImg) === curSlide));
                    dots.forEach((d)  => d.classList.toggle('active', Number(d.dataset.slideDot) === curSlide));
                    if (textBox) textBox.style.opacity = '0.35';
                    setTimeout(() => {
                        if (kicker) kicker.textContent = s.kicker || '';
                        if (title)  title.textContent  = s.title || '';
                        if (sub)    sub.textContent    = s.sub || '';
                        if (cta) { cta.textContent = s.ctaText || 'Shop Collection →'; cta.href = s.ctaHref || '#edProductsSection'; }
                        if (textBox) textBox.style.opacity = '1';
                    }, 160);
                }

                dots.forEach((d) => d.addEventListener('click', () => { goToSlide(Number(d.dataset.slideDot)); resetTimer(); }));

                const autoPlayOn = {{ ($sfHero['autoplay'] ?? true) !== false ? 'true' : 'false' }};
                const autoPlayMs = {{ max(2000, min(12000, (int) ($sfHero['autoplay_ms'] ?? 4500))) }};
                let timer = autoPlayOn ? setInterval(() => goToSlide(curSlide + 1), autoPlayMs) : null;
                function resetTimer() { if (!autoPlayOn) return; clearInterval(timer); timer = setInterval(() => goToSlide(curSlide + 1), autoPlayMs); }
                heroEl?.addEventListener('mouseenter', () => { if (timer) clearInterval(timer); });
                heroEl?.addEventListener('mouseleave', () => resetTimer());
            }

            @if(!empty($isDemoPreview))
            // Free Demo Preview: route any product/buy/cart action to Pricing to choose a plan
            const demoPricingUrl = @json('/pricing?store=' . urlencode($vendor['name'] ?? 'Your Store') . '&slug=' . urlencode($vendor['subdomain'] ?? ''));
            document.addEventListener('click', (e) => {
                const target = e.target.closest('a[href*="/product/"], a[href*="/checkout"], a[href*="/cart"], a[href*="/categories"], a[href*="/products"], .btn-card-buy, .btn-card-cart, .ed-choose-btn, [data-buy-now], [data-add-cart]');
                if (!target) return;
                e.preventDefault();
                e.stopPropagation();
                window.location.href = demoPricingUrl;
            }, true);
            @endif
        })();
    </script>
@endpush
