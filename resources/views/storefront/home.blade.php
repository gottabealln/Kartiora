@extends('layouts.storefront')

@section('title', $vendor['name'] . ' — Kartiora Storefront')

@section('content')
    @php
        $sf = $sfContent ?? [];
        $sfAnn = $sf['announcement'] ?? [];
        $sfHdr = $sf['header'] ?? [];
        $sfHero = $sf['hero'] ?? [];
        $sfFirstSlide = $sfHero['slides'][0] ?? [];
        $classicStoreName = !empty($sfHdr['store_name']) ? $sfHdr['store_name'] : $vendor['name'];
        $classicLogoUrl   = !empty($sfHdr['logo']) ? $sfHdr['logo'] : $logoUrl;
        $classicShowLogo  = ($sfHdr['show_logo'] ?? true) !== false;
        $classicShowName  = ($sfHdr['show_store_name'] ?? true) !== false;
        if (!$classicShowLogo && !$classicShowName) { $classicShowName = true; }
        $classicSoloBrand = ($classicShowLogo xor $classicShowName);
        $classicBannerUrl = !empty($sfFirstSlide['image']) ? $sfFirstSlide['image'] : $bannerUrl;
        $classicFocal     = $sfFirstSlide['focal_point'] ?? '50% 50%';
        $classicShowLoyalty = ($sfHdr['show_loyalty'] ?? true) !== false;
    @endphp

    @if(!empty($sfAnn['enabled']) && !empty($sfAnn['text']))
        <div class="text-center py-1 px-3 small fw-semibold"
             style="background:{{ !empty($sfAnn['bg_color']) ? $sfAnn['bg_color'] : 'var(--gv-blue, #003B95)' }};color:{{ !empty($sfAnn['text_color']) ? $sfAnn['text_color'] : '#FFFFFF' }};font-size:0.75rem;">
            @if(!empty($sfAnn['link']))
                <a href="{{ $sfAnn['link'] }}" class="text-decoration-none" style="color:inherit;">{{ $sfAnn['text'] }}</a>
            @else
                {{ $sfAnn['text'] }}
            @endif
        </div>
    @endif

    @if($isDemoPreview)
        <!-- Free Demo Preview Action Bar -> Redirects to Pricing to Publish -->
        <div class="py-2 px-3" style="background:var(--gv-indigo);color:#fff;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                    <span class="badge rounded-pill me-2" style="background:var(--gv-accent);color:#fff;">Demo Preview</span>
                    <span>Viewing <strong>{{ $subdomainDisplay }}</strong></span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <a href="admin/store?preview=demo" class="btn btn-sm btn-light rounded-pill px-3 fw-semibold" style="color:#003B95;">
                        <i class="bi bi-speedometer2 me-1"></i>Admin Dashboard
                    </a>
                    <a href="demo-builder" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-pencil me-1"></i>Edit Demo
                    </a>
                    <a href="pricing?store={{ urlencode($vendor['name']) }}&slug={{ urlencode($vendor['subdomain']) }}" class="btn btn-sm btn-gv-primary px-3">
                        Publish Store Live <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- HERO SECTION: Unified Business Card Shifted Upwards (No Duplicate Header) -->
    <header class="pt-2 pt-md-3 pb-3 pb-md-4">
        <div class="container">
            <div class="business-hero-card">
                <!-- Tucked-In Business Cover Photo -->
                <div class="business-cover-banner">
                    @if($classicBannerUrl)
                        <img src="{{ $classicBannerUrl }}" alt="{{ $sfFirstSlide['image_alt'] ?? ($classicStoreName . ' business photo') }}" style="object-position:{{ $classicFocal }};">
                    @endif
                    <div class="position-absolute top-0 start-0 end-0 p-2 p-md-3 d-flex justify-content-between align-items-center gap-1 gap-sm-2">
                        <span class="cover-glass-pill text-truncate d-none d-md-inline-flex align-items-center" style="max-width: 36%;">
                            <i class="bi bi-shop-window me-1 text-warning"></i>{{ !empty($sfFirstSlide['eyebrow']) ? $sfFirstSlide['eyebrow'] : ($vendor['business_type'] ?: 'Online Store') }}
                        </span>
                        <div class="d-flex align-items-center justify-content-end flex-wrap gap-1 gap-sm-2 ms-auto" style="max-width: 100%;">
                            <button type="button" class="cover-glass-pill border-0 d-inline-flex align-items-center px-2 py-1" data-store-notify-btn title="Enable Store Notifications" aria-label="Store Notifications">
                                <i class="bi bi-bell"></i>
                            </button>
                            <a href="store/{{ urlencode($vendor['subdomain']) }}/track" class="cover-glass-pill text-decoration-none d-inline-flex align-items-center px-2 py-1" title="Track Order">
                                <i class="bi bi-truck"></i><span class="d-none d-lg-inline ms-1">Track</span>
                            </a>
                            @if($classicShowLoyalty)
                            <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}&view=rewards" class="cover-glass-pill text-decoration-none d-inline-flex align-items-center px-2 px-sm-3 py-1" title="My Loyalty Points & Rewards" style="background: rgba(16, 185, 129, 0.92);">
                                <i class="bi bi-coin me-1"></i>
                                <span class="d-none d-sm-inline">Loyalty Points</span>
                                <span class="d-inline d-sm-none">Points</span>
                                @if(!empty($buyerLoyaltyPoints))
                                    <span class="badge rounded-pill bg-white text-dark ms-1" style="font-size:0.66rem;">{{ $buyerLoyaltyPoints }}</span>
                                @endif
                            </a>
                            @endif
                            <a href="buyer-profile?store={{ urlencode($vendor['subdomain']) }}" class="cover-glass-pill text-decoration-none d-inline-flex align-items-center px-2 py-1" title="My Profile & Orders">
                                <i class="bi bi-person-circle"></i><span class="d-none d-lg-inline ms-1">{{ $activeBuyer ? explode(' ', $activeBuyer['name'])[0] : 'Profile' }}</span>
                            </a>
                            <button type="button" class="cover-glass-pill border-0 d-none d-xl-inline-flex align-items-center px-2 py-1" data-pwa-install title="Install Store App" aria-label="Install Store App">
                                <i class="bi bi-download"></i><span class="ms-1">Install</span>
                            </button>
                            <button type="button" class="cover-glass-pill border-0 position-relative d-inline-flex align-items-center px-2 px-sm-3 py-1" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Open Cart" style="background: rgba(255, 122, 0, 0.92);">
                                <i class="bi bi-bag-fill"></i>
                                <span class="d-none d-sm-inline ms-1">Cart</span>
                                <span id="cartBadge" class="badge rounded-pill bg-white text-dark ms-1" style="font-size:0.68rem;">0</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Seamless Lower White Body with Overlapping Logo -->
                <div class="business-profile-body">
                    <div class="d-flex flex-column flex-sm-row align-items-start gap-3 gap-md-4">
                        <div class="hero-avatar-row d-flex align-items-end justify-content-between d-sm-block">
                            @if($classicShowLogo)
                            <div class="seller-hero-avatar {{ $classicSoloBrand ? 'mx-auto' : '' }}">
                                @if($classicLogoUrl)
                                    <img src="{{ $classicLogoUrl }}" alt="{{ $sfHdr['logo_alt'] ?? ($classicStoreName . ' logo') }}">
                                @else
                                    {{ $vendor['logo_initials'] }}
                                @endif
                            </div>
                            @endif
                            <!-- Mobile: Small Contact Buttons right beside Logo / above Heading -->
                            <div class="d-flex d-sm-none align-items-center gap-1 pb-1">
                                @if($storeAddr !== '')
                                    <button type="button" class="hero-quick-btn" data-bs-toggle="modal" data-bs-target="#addressModal" title="View Business Address">
                                        <i class="bi bi-geo-alt-fill"></i><span>Address</span>
                                    </button>
                                @endif
                                @if($storeEmail !== '')
                                    <a href="mailto:{{ $storeEmail }}" class="hero-quick-btn" title="Email {{ $vendor['name'] }}">
                                        <i class="bi bi-envelope-fill"></i><span>Email</span>
                                    </a>
                                @endif
                                @if($storeWaClean !== '')
                                    <a href="https://wa.me/{{ $storeWaClean }}?text={{ urlencode('Hi ' . $vendor['name'] . ', I have a question about your store.') }}"
                                       target="_blank" rel="noopener" class="hero-quick-btn is-wa" title="Chat on WhatsApp">
                                        <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="flex-grow-1">
                            <!-- Desktop: Small Contact Buttons directly above Store Heading -->
                            <div class="d-none d-sm-flex flex-wrap align-items-center gap-2 mb-2">
                                @if($storeAddr !== '')
                                    <button type="button" class="hero-quick-btn" data-bs-toggle="modal" data-bs-target="#addressModal" title="View Business Address">
                                        <i class="bi bi-geo-alt-fill"></i><span>Address</span>
                                    </button>
                                @endif
                                @if($storeEmail !== '')
                                    <a href="mailto:{{ $storeEmail }}" class="hero-quick-btn" title="Email {{ $vendor['name'] }}">
                                        <i class="bi bi-envelope-fill"></i><span>Email</span>
                                    </a>
                                @endif
                                @if($storeWaClean !== '')
                                    <a href="https://wa.me/{{ $storeWaClean }}?text={{ urlencode('Hi ' . $vendor['name'] . ', I have a question about your store.') }}"
                                       target="_blank" rel="noopener" class="hero-quick-btn is-wa" title="Chat on WhatsApp">
                                        <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
                                    </a>
                                @endif
                            </div>

                            @if($classicShowName)
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1 {{ $classicSoloBrand ? 'justify-content-center text-center' : '' }}">
                                <h1 class="fw-bold mb-0" style="font-size: clamp(1.5rem, 2.5vw, 2.2rem);">
                                    {{ $classicStoreName }}
                                </h1>
                                    
                            </div>
                            @endif

                            @php $classicSubline = !empty($sfFirstSlide['subheadline']) ? $sfFirstSlide['subheadline'] : ($vendor['tagline'] ?? ''); @endphp
                            @if(!empty($classicSubline))
                                <p class="fw-semibold text-gv-blue mb-1" style="font-size: 0.96rem;">
                                    {{ $classicSubline }}
                                </p>
                            @endif

                            @if(!empty($vendor['bio']))
                                <p class="text-gv-muted mb-0" style="font-size: 0.9rem; max-width: 760px;">
                                    {!! nl2br(e($vendor['bio'])) !!}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        @include('storefront.partials.custom-banners', ['slot' => 'after_hero'])
        @include('storefront.partials.custom-banners', ['slot' => 'after_categories'])
    </div>

    <!-- PRODUCT SEARCH BAR (Above Categories, Full-Width on Mobile) -->
    <section class="pb-2">
        <div class="container">
            <div class="store-search-box products-search-box">
                <i class="bi bi-search search-icon"></i>
                <input type="search" id="storeSearch" class="form-control" placeholder="Search products in {{ $vendor['name'] }}...">
            </div>
        </div>
    </section>

    <!-- COMPACT CATEGORY PILLS STRIP (Directly Below Search) -->
    @if(count($categories) > 1)
    <section class="pb-2" id="categories">
        <div class="container">
            <div class="d-flex gap-2 overflow-auto py-1 category-scroll-strip" role="group" aria-label="Product categories">
                @foreach($categories as $idx => $cat)
                    @php $icon = $categoryIcons[$cat] ?? 'bi-tag'; @endphp
                    <button type="button"
                            class="category-tile {{ $idx === 0 ? 'active' : '' }}"
                            data-category="{{ $cat }}">
                        <span class="cat-icon"><i class="bi {{ $icon }}"></i></span>
                        <span>{{ $cat }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- PRODUCTS & DYNAMIC DRAG-ORDERED SECTIONS -->
    <main id="products" class="py-3 py-md-4">
        <div class="container d-flex flex-column gap-4">
            <section id="products-section" style="order: {{ (int)$orderMap['products'] }};">
            <!-- Section Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mb-md-4">
                <div>
                    <h2 class="h4 fw-bold mb-0">
                        Best Selling <span class="text-gv-blue">Products</span>
                    </h2>
                    <small id="productCount" class="text-gv-muted">{{ count($products) }} {{ count($products) === 1 ? 'product' : 'products' }} available</small>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <select id="sortSelect" class="form-select form-select-sm border-0 shadow-sm"
                            style="width: auto; border-radius: 999px; padding: 0.44rem 2.1rem 0.44rem 0.95rem; background-color: #fff; color: var(--gv-indigo); font-weight: 500;">
                        <option value="featured">Sort: Featured</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                        <option value="rating">Top Rated</option>
                    </select>
                </div>
            </div>

            @if(empty($products))
                <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                    <i class="bi bi-box-seam fs-1 text-gv-blue opacity-50"></i>
                    <h5 class="mt-3 fw-bold">No products listed yet</h5>
                    <p class="text-gv-muted small mb-3">Add your first product from the Admin Panel to display it here.</p>
                    <a href="admin/products" class="btn btn-gv-primary">
                        <i class="bi bi-plus-lg me-1"></i>Add Product in Admin
                    </a>
                </div>
            @else
                <!-- Responsive Product Grid -->
                <div id="productGrid" class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                    @foreach($products as $p)
                        @php
                            $imgUrl = assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image';
                            $productLink = 'store/' . urlencode($vendor['subdomain']) . '/product/' . (int)$p['id'];
                        @endphp
                        <div class="col product-col"
                             data-id="{{ (int)$p['id'] }}"
                             data-category="{{ $p['category'] }}"
                             data-name="{{ $p['name'] }}"
                             data-price="{{ (float)$p['price'] }}"
                             data-rating="{{ (float)$p['rating'] }}">
                            <article class="gv-product-card">
                                <div class="gv-product-thumb">
                                    <a href="{{ $productLink }}" class="d-block w-100 h-100">
                                        <img src="{{ $imgUrl }}" alt="{{ $p['name'] }}" loading="lazy">
                                    </a>
                                    @if(!empty($p['badge']))
                                        <span class="gv-badge badge-{{ $p['badge_type'] ?: 'accent' }}">
                                            {{ $p['badge'] }}
                                        </span>
                                    @endif
                                    <button type="button" class="gv-quick-view quick-view-btn" data-id="{{ (int)$p['id'] }}">
                                        <i class="bi bi-eye me-1 text-gv-blue"></i>Quick View
                                    </button>
                                </div>

                                <div class="d-flex flex-column flex-grow-1 px-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-gv-muted" style="font-size: 0.74rem; font-weight: 500;">
                                            {{ $p['category'] }}
                                        </span>
                                        <span style="font-size: 0.74rem;" class="text-gv-muted">
                                            <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$p['rating'], 1) }}
                                        </span>
                                    </div>

                                    <h3 class="gv-product-title">
                                        <a href="{{ $productLink }}" class="text-decoration-none" style="color:inherit;">
                                            {{ $p['name'] }}
                                        </a>
                                    </h3>

                                    <div class="mt-auto pt-2">
                                        <div class="d-flex flex-wrap align-items-baseline gap-1">
                                            <span class="gv-price">{{ formatINR((float)$p['price']) }}</span>
                                            @if($p['original_price'] !== null && (float)$p['original_price'] > (float)$p['price'])
                                                @php
                                                    $saveAmt = (float)$p['original_price'] - (float)$p['price'];
                                                    $savePct = (int)round(($saveAmt / (float)$p['original_price']) * 100);
                                                @endphp
                                                <span class="gv-price-old">{{ formatINR((float)$p['original_price']) }}</span>
                                                <span class="save-tag">{{ $savePct }}% OFF</span>
                                            @endif
                                        </div>

                                        <div class="card-actions-row">
                                            <button type="button"
                                                    class="btn-card-cart add-to-cart-btn"
                                                    data-id="{{ (int)$p['id'] }}"
                                                    aria-label="Add {{ $p['name'] }} to cart">
                                                <i class="bi bi-bag-plus"></i><span>Add to Cart</span>
                                            </button>
                                            <button type="button"
                                                    class="btn-card-buy buy-now-btn"
                                                    data-id="{{ (int)$p['id'] }}"
                                                    aria-label="Buy {{ $p['name'] }} now">
                                                <i class="bi bi-lightning-charge-fill"></i><span>Buy Now</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Empty Filter State -->
            <div id="emptyState" class="text-center py-5 d-none">
                <i class="bi bi-search fs-1 text-gv-blue opacity-50"></i>
                <p class="mt-2 mb-0 fw-semibold">No products match your search</p>
                <small class="text-gv-muted">Try another category or clear your search term.</small>
            </div>
            </section>

            <!-- DRAGGABLE SALES & OFFERS PROMO BANNER -->
            <section id="offers-banner-section" style="order: {{ (int)$orderMap['offers_banner'] }};">
                <div class="sales-spotlight-box p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:var(--gv-accent);color:#fff;font-size:0.74rem;">
                                <i class="bi bi-fire me-1"></i>{{ $saleCount > 0 ? $saleCount . ' Deals Live' : 'Storefront Open' }}
                            </span>
                            <span class="small fw-semibold" style="color:var(--gv-blue);">
                                <i class="bi bi-truck me-1"></i>{{ $vendor['shipping_note'] }}
                            </span>
                        </div>
                        <h3 class="h4 fw-bold mb-1" style="color: var(--gv-indigo);">
                            @if($maxDiscountPct > 0)
                                Save up to <span style="color:var(--gv-accent);">{{ $maxDiscountPct }}% OFF</span> on featured items
                            @else
                                Shop New <span style="color:var(--gv-accent);">Arrivals</span> from {{ $vendor['name'] }}
                            @endif
                        </h3>
                        <p class="small text-gv-muted mb-0">
                            Direct pricing from {{ $vendor['name'] }}. Fast checkout &amp; verified stock.
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <a href="store/{{ urlencode($vendor['subdomain']) }}/products" class="btn btn-gv-primary px-4">
                            <i class="bi bi-bag-check-fill me-1"></i>Shop Best Sellers <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </section>

            @if(!empty($featuredProducts) || !empty($newArrivalProducts))
            <!-- FEATURED ITEMS & NEW ARRIVALS TABBED SHOWCASE -->
            <section id="showcase" style="order: {{ (int)$orderMap['highlights'] }};">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h4 fw-bold mb-0">
                            Store <span class="text-gv-blue">Highlights</span>
                        </h2>
                        <small class="text-gv-muted">Curated picks &amp; latest drops from {{ $vendor['name'] }}</small>
                    </div>
                    <ul class="nav showcase-tabs-pill" id="showcaseTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $defaultTab === 'featured' ? 'active' : '' }}"
                                    id="tab-featured-btn" data-bs-toggle="pill" data-bs-target="#pane-featured" type="button" role="tab">
                                <i class="bi bi-star-fill"></i>
                                <span>Featured</span>
                                <span class="showcase-count">{{ count($featuredProducts) }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $defaultTab === 'new' ? 'active' : '' }}"
                                    id="tab-new-btn" data-bs-toggle="pill" data-bs-target="#pane-new" type="button" role="tab">
                                <i class="bi bi-lightning-fill"></i>
                                <span>New Arrivals</span>
                                <span class="showcase-count">{{ count($newArrivalProducts) }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    <!-- Featured Items Pane -->
                    <div class="tab-pane fade {{ $defaultTab === 'featured' ? 'show active' : '' }}" id="pane-featured" role="tabpanel">
                        @if(empty($featuredProducts))
                            <div class="text-center py-4 bg-white rounded-4 shadow-sm small text-gv-muted">
                                No featured items selected yet.
                            </div>
                        @else
                            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                                @foreach($featuredProducts as $p)
                                    @php
                                        $imgUrl      = assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image';
                                        $productLink = 'store/' . urlencode($vendor['subdomain']) . '/product/' . (int)$p['id'];
                                    @endphp
                                    <div class="col">
                                        <article class="gv-product-card">
                                            <div class="gv-product-thumb">
                                                <a href="{{ $productLink }}" class="d-block w-100 h-100">
                                                    <img src="{{ $imgUrl }}" alt="{{ $p['name'] }}" loading="lazy">
                                                </a>
                                                <span class="gv-badge badge-accent">Featured</span>
                                            </div>
                                            <div class="d-flex flex-column flex-grow-1 px-1">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="text-gv-muted" style="font-size: 0.74rem; font-weight: 500;">{{ $p['category'] }}</span>
                                                    <span style="font-size: 0.74rem;" class="text-gv-muted"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$p['rating'], 1) }}</span>
                                                </div>
                                                <h3 class="gv-product-title">
                                                    <a href="{{ $productLink }}" class="text-decoration-none" style="color:inherit;">{{ $p['name'] }}</a>
                                                </h3>
                                                <div class="mt-auto pt-2">
                                                    <div class="d-flex flex-wrap align-items-baseline gap-1">
                                                        <span class="gv-price">{{ formatINR((float)$p['price']) }}</span>
                                                        @if($p['original_price'] !== null && (float)$p['original_price'] > (float)$p['price'])
                                                            @php $savePct = (int)round((((float)$p['original_price'] - (float)$p['price']) / (float)$p['original_price']) * 100); @endphp
                                                            <span class="gv-price-old">{{ formatINR((float)$p['original_price']) }}</span>
                                                            <span class="save-tag">{{ $savePct }}% OFF</span>
                                                        @endif
                                                    </div>
                                                    <div class="card-actions-row">
                                                        <button type="button" class="btn-card-cart add-to-cart-btn" data-id="{{ (int)$p['id'] }}">
                                                            <i class="bi bi-bag-plus"></i><span>Add to Cart</span>
                                                        </button>
                                                        <button type="button" class="btn-card-buy buy-now-btn" data-id="{{ (int)$p['id'] }}">
                                                            <i class="bi bi-lightning-charge-fill"></i><span>Buy Now</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- New Arrivals Pane -->
                    <div class="tab-pane fade {{ $defaultTab === 'new' ? 'show active' : '' }}" id="pane-new" role="tabpanel">
                        @if(empty($newArrivalProducts))
                            <div class="text-center py-4 bg-white rounded-4 shadow-sm small text-gv-muted">
                                No new arrivals added yet.
                            </div>
                        @else
                            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                                @foreach($newArrivalProducts as $p)
                                    @php
                                        $imgUrl      = assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image';
                                        $productLink = 'store/' . urlencode($vendor['subdomain']) . '/product/' . (int)$p['id'];
                                    @endphp
                                    <div class="col">
                                        <article class="gv-product-card">
                                            <div class="gv-product-thumb">
                                                <a href="{{ $productLink }}" class="d-block w-100 h-100">
                                                    <img src="{{ $imgUrl }}" alt="{{ $p['name'] }}" loading="lazy">
                                                </a>
                                                <span class="gv-badge badge-dark">New</span>
                                            </div>
                                            <div class="d-flex flex-column flex-grow-1 px-1">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="text-gv-muted" style="font-size: 0.74rem; font-weight: 500;">{{ $p['category'] }}</span>
                                                    <span style="font-size: 0.74rem;" class="text-gv-muted"><i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$p['rating'], 1) }}</span>
                                                </div>
                                                <h3 class="gv-product-title">
                                                    <a href="{{ $productLink }}" class="text-decoration-none" style="color:inherit;">{{ $p['name'] }}</a>
                                                </h3>
                                                <div class="mt-auto pt-2">
                                                    <div class="d-flex flex-wrap align-items-baseline gap-1">
                                                        <span class="gv-price">{{ formatINR((float)$p['price']) }}</span>
                                                        @if($p['original_price'] !== null && (float)$p['original_price'] > (float)$p['price'])
                                                            @php $savePct = (int)round((((float)$p['original_price'] - (float)$p['price']) / (float)$p['original_price']) * 100); @endphp
                                                            <span class="gv-price-old">{{ formatINR((float)$p['original_price']) }}</span>
                                                            <span class="save-tag">{{ $savePct }}% OFF</span>
                                                        @endif
                                                    </div>
                                                    <div class="card-actions-row">
                                                        <button type="button" class="btn-card-cart add-to-cart-btn" data-id="{{ (int)$p['id'] }}">
                                                            <i class="bi bi-bag-plus"></i><span>Add to Cart</span>
                                                        </button>
                                                        <button type="button" class="btn-card-buy buy-now-btn" data-id="{{ (int)$p['id'] }}">
                                                            <i class="bi bi-lightning-charge-fill"></i><span>Buy Now</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </section>
            @endif

            <!-- Store Trust & Policies -->
            <section id="policies" style="order: {{ (int)$orderMap['policies'] }};">
                <div class="row g-4 align-items-stretch">
                    <div class="col-lg-5">
                        <div class="seller-highlight-panel h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <div class="small opacity-75">Store Rating</div>
                                        <div class="fw-bold fs-5">Trusted Seller</div>
                                    </div>
                                    <span class="badge rounded-pill bg-white text-gv-blue px-3 py-2 fw-semibold">
                                        <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$vendor['rating'], 1) }} / 5.0
                                    </span>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-4">
                                        <div class="seller-metric-box text-center">
                                            <div class="metric-val">{{ (int)$vendor['reviews_count'] }}</div>
                                            <div class="metric-lbl">Reviews</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="seller-metric-box text-center">
                                            <div class="metric-val">{{ $vendor['orders_fulfilled'] }}</div>
                                            <div class="metric-lbl">Orders</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="seller-metric-box text-center">
                                            <div class="metric-val">{{ count($products) }}</div>
                                            <div class="metric-lbl">Products</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-3 small opacity-90">
                                @if(!empty($vendor['response_time']))
                                    <span><i class="bi bi-lightning-charge-fill me-1 text-warning"></i>{{ $vendor['response_time'] }}</span>
                                @endif
                                <span><i class="bi bi-calendar-check me-1"></i>Member since {{ $joinedYear }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="row g-3 h-100">
                            <div class="col-md-4">
                                <div class="gv-policy-card">
                                    <i class="bi bi-truck fs-4 text-gv-blue mb-2 d-inline-block"></i>
                                    <h5 class="h6 fw-bold mb-1">Fast Dispatch</h5>
                                    <p class="small text-gv-muted mb-0">{{ $vendor['shipping_note'] }}{{ !empty($vendor['location']) ? ' from ' . $vendor['location'] : '' }}.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="gv-policy-card">
                                    <i class="bi bi-arrow-repeat fs-4 text-gv-blue mb-2 d-inline-block"></i>
                                    <h5 class="h6 fw-bold mb-1">Easy Returns</h5>
                                    <p class="small text-gv-muted mb-0">{{ $vendor['return_policy'] }} with buyer protection.</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="gv-policy-card">
                                    <i class="bi bi-chat-heart fs-4 text-gv-blue mb-2 d-inline-block"></i>
                                    <h5 class="h6 fw-bold mb-1">Direct Support</h5>
                                    <p class="small text-gv-muted mb-0">{{ $vendor['response_time'] }} — reach out anytime.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SELLER / STORE REVIEWS SECTION -->
            <section id="seller-reviews" style="order: {{ (int)$orderMap['reviews'] }};">
                @if($storeFlash)
                    <div class="alert alert-{{ $storeFlash['type'] }} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
                        <i class="bi {{ $storeFlash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-2"></i>
                        {{ $storeFlash['msg'] }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="row g-4">
                    <!-- Left: Review This Seller Form -->
                    <div class="col-lg-5">
                        <div class="review-panel h-100">
                            <h3 class="h5 fw-bold mb-1">Review <span class="text-gv-blue">{{ $vendor['name'] }}</span></h3>
                            <p class="small text-gv-muted mb-3">Share your overall shopping &amp; delivery experience with this seller.</p>

                            <form method="POST">
                                @csrf
                                <input type="hidden" name="action" value="add_vendor_review">

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold mb-1 d-block">Rate Seller</label>
                                    <div class="star-picker">
                                        @for($i = 5; $i >= 1; $i--)
                                            <input type="radio" name="rating" id="vStar{{ $i }}" value="{{ $i }}" {{ $i === 5 ? 'checked' : '' }}>
                                            <label for="vStar{{ $i }}" title="{{ $i }} stars"><i class="bi bi-star-fill"></i></label>
                                        @endfor
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold mb-1">Your Name</label>
                                    <input type="text" name="reviewer_name" class="form-control form-control-sm rounded-3" required placeholder="e.g. Sneha Verma">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold mb-1">Your Feedback</label>
                                    <textarea name="comment" rows="3" class="form-control form-control-sm rounded-3" required placeholder="How was the service, packaging, and delivery?"></textarea>
                                </div>

                                <button type="submit" class="btn btn-gv-primary w-100 btn-sm py-2">
                                    <i class="bi bi-star-fill me-1"></i>Post Seller Review
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Right: Customer Reviews for Seller -->
                    <div class="col-lg-7">
                        <div class="review-panel h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="h6 fw-bold mb-0">What Buyers Say About This Store ({{ count($vendorReviews) }})</h3>
                                <span class="badge rounded-pill" style="background:#FFF0E0;color:#D95800;">
                                    <i class="bi bi-star-fill me-1"></i>{{ number_format((float)$vendor['rating'], 1) }} / 5.0
                                </span>
                            </div>

                            @if(empty($vendorReviews))
                                <div class="text-center py-5 text-gv-muted">
                                    <i class="bi bi-chat-heart fs-1 opacity-50 d-block mb-2"></i>
                                    <p class="fw-semibold mb-1">No seller reviews yet</p>
                                    <small>Be the first to review {{ $vendor['name'] }}!</small>
                                </div>
                            @else
                                <div class="d-flex flex-column gap-3">
                                    @foreach($vendorReviews as $vr)
                                        <div class="review-card">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="review-avatar">{{ makeInitials($vr['reviewer_name']) }}</span>
                                                    <div>
                                                        <div class="fw-bold small">{{ $vr['reviewer_name'] }}</div>
                                                        <div class="text-gv-muted" style="font-size:0.72rem;">
                                                            {{ date('M j, Y', strtotime($vr['created_at'])) }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <span class="small" style="color:#FF7A00;">
                                                    @for($s = 1; $s <= 5; $s++)
                                                        <i class="bi {{ $s <= (int)$vr['rating'] ? 'bi-star-fill' : 'bi-star' }}"></i>
                                                    @endfor
                                                </span>
                                            </div>
                                            <p class="small text-gv-muted mb-0" style="line-height:1.55;">
                                                {!! nl2br(e($vr['comment'])) !!}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Footer -->
    <footer class="gv-footer py-4 mt-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <strong class="text-dark">{{ $vendor['name'] }}</strong>
                <span class="mx-2 opacity-50">•</span>
                <span>{{ $subdomainDisplay }}</span>
            </div>
            <div>
                Hosted on <img src="assets/images/kartiora-logo.png" alt="Kartiora" style="height:18px;width:auto;vertical-align:-3px;margin:0 2px;"> Multi-Vendor Platform &copy; {{ date('Y') }}
            </div>
        </div>
    </footer>

    <!-- Mobile Floating Pill Dock -->
    <div class="gv-mobile-dock d-lg-none">
        <div class="gv-dock-pill">
            <a href="store/{{ urlencode($vendor['subdomain']) }}" class="gv-dock-link active">
                <i class="bi bi-house-door-fill"></i><span>Home</span>
            </a>
            <a href="store/{{ urlencode($vendor['subdomain']) }}/categories" class="gv-dock-link">
                <i class="bi bi-grid"></i><span>Categories</span>
            </a>
            <a href="store/{{ urlencode($vendor['subdomain']) }}/products" class="gv-dock-link">
                <i class="bi bi-box-seam"></i><span>Products</span>
            </a>
        </div>
        <button type="button" class="gv-dock-fab position-relative" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Cart">
            <i class="bi bi-bag-fill"></i>
        </button>
    </div>

    <!-- Quick View Modal -->
    <div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 overflow-hidden" style="border-radius: 24px;">
                <div class="row g-0">
                    <div class="col-md-6" style="background: var(--gv-bg);">
                        <img id="qvImage" src="" alt="" class="w-100 h-100 object-fit-cover" style="min-height: 300px;">
                    </div>
                    <div class="col-md-6 p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span id="qvCategory" class="gv-eyebrow"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <h4 id="qvTitle" class="fw-bold mb-2"></h4>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span id="qvPrice" class="h4 fw-bold text-gv-blue mb-0"></span>
                            <span id="qvOriginalPrice" class="text-muted text-decoration-line-through small d-none"></span>
                            <span id="qvDiscountBadge" class="save-tag d-none"></span>
                            <span class="small text-gv-muted ms-auto"><i class="bi bi-star-fill text-warning me-1"></i><span id="qvRating"></span></span>
                        </div>
                        <p id="qvDesc" class="text-gv-muted small mb-3"></p>
                        <div class="small text-success fw-semibold mb-4">
                            <i class="bi bi-check-circle-fill me-1"></i><span id="qvStock"></span>
                        </div>
                        <button id="qvAddBtn" type="button" class="btn btn-gv-primary mt-auto w-100 py-2">
                            <i class="bi bi-bag-plus me-1"></i>Add to Cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Seller Modal -->
    <div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0" style="border-radius: 24px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Contact <span class="text-gv-blue">{{ $vendor['name'] }}</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-gv-muted small mb-3">{{ $vendor['response_time'] }}. Send a direct inquiry to this vendor.</p>
                    <form onsubmit="event.preventDefault(); alert('Message sent to seller!'); bootstrap.Modal.getInstance(document.getElementById('contactModal')).hide();">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Your Name</label>
                            <input type="text" class="form-control rounded-3" required placeholder="Alex Rivera">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" class="form-control rounded-3" required placeholder="alex@example.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Message</label>
                            <textarea class="form-control rounded-3" rows="3" required placeholder="Ask about delivery, bundles, or custom orders..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-gv-primary w-100">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Business Address Popup Modal -->
    <div class="modal fade" id="addressModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 22px;">
                <div class="modal-header border-0 pb-1">
                    <h5 class="modal-title fw-bold fs-6 d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt-fill text-gv-blue"></i> Store Address
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="fw-bold small mb-1">{{ $vendor['name'] }}</div>
                    @if(!empty($vendor['address']))
                        <p class="small text-gv-muted mb-2">{{ $vendor['address'] }}</p>
                    @endif
                    @if(!empty($vendor['location']))
                        <div class="small text-gv-muted mb-2">
                            <i class="bi bi-pin-map me-1 text-gv-blue"></i>{{ $vendor['location'] }}
                        </div>
                    @endif
                    @if(!empty($vendor['business_hours']))
                        <div class="small text-gv-muted mb-2">
                            <i class="bi bi-clock me-1 text-gv-blue"></i>{{ $vendor['business_hours'] }}
                        </div>
                    @endif
                    @if(!empty($vendor['phone']))
                        <div class="small text-gv-muted mb-3">
                            <i class="bi bi-telephone me-1 text-gv-blue"></i>
                            <a href="tel:{{ $vendor['phone'] }}" class="text-decoration-none text-dark fw-semibold">{{ $vendor['phone'] }}</a>
                        </div>
                    @endif
                    @php $mapsQuery = trim(($vendor['address'] ?? '') . ' ' . ($vendor['location'] ?? '')); @endphp
                    @if($mapsQuery !== '')
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($mapsQuery) }}"
                           target="_blank" rel="noopener" class="btn btn-gv-primary btn-sm w-100">
                            <i class="bi bi-map me-1"></i>Open in Google Maps
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Express Buy Now Modal -->
    <div class="modal fade" id="buyNowModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0" style="border-radius: 22px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-lightning-charge-fill me-1" style="color:#FF7A00;"></i>Express Checkout
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 p-2 rounded-3 mb-3" style="background:#F4F7FC;border:1px solid var(--gv-border);">
                        <img id="bnImage" src="" alt="" class="rounded-3 object-fit-cover" style="width:62px;height:62px;">
                        <div class="flex-grow-1 min-w-0">
                            <div id="bnTitle" class="fw-bold small text-truncate"></div>
                            <div id="bnPrice" class="fw-bold text-gv-blue"></div>
                        </div>
                    </div>
                    <form id="buyNowForm">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Full Name *</label>
                                <input type="text" name="buyer_name" class="form-control form-control-sm rounded-3" required
                                       placeholder="Your name" value="{{ $activeBuyer['name'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Phone Number *</label>
                                <input type="tel" name="buyer_phone" class="form-control form-control-sm rounded-3" required
                                       placeholder="+91 98765 43210" value="{{ $activeBuyer['phone'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Email (for order history &amp; tracking)</label>
                            <input type="email" name="buyer_email" class="form-control form-control-sm rounded-3"
                                   placeholder="you@example.com" value="{{ $activeBuyer['email'] ?? '' }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Delivery Address *</label>
                            <textarea name="shipping_address" class="form-control form-control-sm rounded-3" rows="2" required
                                      placeholder="House/Flat, Street, Area">{{ $activeBuyer['address_line'] ?? '' }}</textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">City</label>
                                <input type="text" name="city" class="form-control form-control-sm rounded-3"
                                       placeholder="Bengaluru" value="{{ $activeBuyer['city'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Pincode</label>
                                <input type="text" name="pincode" class="form-control form-control-sm rounded-3"
                                       placeholder="560038" value="{{ $activeBuyer['pincode'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">Payment Method</label>
                            <select name="payment_method" class="form-select form-select-sm rounded-3">
                                <option value="cod">Cash on Delivery (COD)</option>
                                <option value="upi">UPI / GPay / PhonePe</option>
                            </select>
                        </div>
                        <div id="bnErrorBox" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-2"></div>
                        <button type="submit" id="bnSubmitBtn" class="btn btn-gv-primary w-100 py-2">
                            Confirm Order <i class="bi bi-check2-circle ms-1"></i>
                        </button>
                    </form>
                    <div id="bnSuccessBox" class="text-center py-3 d-none">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                             style="width:56px;height:56px;background:#ECFDF5;color:#047857;font-size:1.6rem;">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Order Placed Successfully!</h5>
                        <p class="small text-muted mb-2">Save your Order ID to track delivery status anytime:</p>
                        <div class="fw-bold font-monospace fs-5 text-primary py-2 px-3 rounded-3 d-inline-block mb-3"
                             style="background:#EBF2FF;" id="bnOrderCode">SB-2026-0000</div>
                        <div class="d-flex flex-column gap-2">
                            <a href="#" id="bnTrackLink" class="btn btn-gv-primary w-100 py-2">
                                <i class="bi bi-truck me-1"></i>Track My Order Now
                            </a>
                            <button type="button" class="btn btn-light border rounded-pill btn-sm" data-bs-dismiss="modal">Continue Shopping</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cart Offcanvas Drawer -->
    <div class="offcanvas offcanvas-end gv-offcanvas" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerLabel">
        <div class="offcanvas-header bg-white border-bottom">
            <h5 class="offcanvas-title fw-bold" id="cartDrawerLabel">
                <i class="bi bi-bag-fill text-gv-blue me-2"></i>Your Cart
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <div id="cartItems" class="flex-grow-1 overflow-auto"></div>
            <div class="bg-white rounded-4 p-3 mt-3 shadow-sm border">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-gv-muted fw-medium">Subtotal</span>
                    <span id="cartSubtotal" class="h5 fw-bold text-gv-blue mb-0">₹0</span>
                </div>
                <button id="checkoutBtn" class="btn btn-gv-primary w-100 py-2" disabled>
                    Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts_before_bootstrap')
    <script>
        window.KARTIORA_PRODUCTS   = {!! json_encode($productsJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        window.KARTIORA_VENDOR_ID  = {{ (int)($vendor['id'] ?? 0) }};
        window.KARTIORA_STORE_SLUG = {!! json_encode($vendor['subdomain'] ?? '') !!};
        window.KARTIORA_STORE_NAME = {!! json_encode($vendor['name'] ?? '') !!};
    </script>
@endpush
