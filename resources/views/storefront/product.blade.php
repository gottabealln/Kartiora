@extends('layouts.storefront')

@section('title', $product['name'] . ' — ' . $vendor['name'])

@push('head')
    <style>
        @if(($vendor['ui_theme'] ?? 'editorial') === 'harvest')
        body { background: #FDFBF7 !important; }
        .sf-navbar, .gv-navbar, .card, .pdp-card, .pdp-info-card {
            background: #FFFFFF !important;
            border-color: #EAE2D3 !important;
        }
        /* Match circular solid primary logo badge & cart pill from Artisan Market header */
        .gv-brand-avatar, .sf-brand-avatar, .brand-avatar, [class*="logo-badge"], [class*="brand-mark"] {
            background: var(--brand-primary, #003B95) !important;
            border-radius: 50% !important;
        }
        .pdp-media-stage { background: #FAF7F0 !important; border-color: #E2D7BE !important; }
        .pdp-thumb { border-color: #EAE2D3 !important; border-radius: 12px !important; }
        .pdp-thumb.active, .pdp-thumb:hover { border-color: var(--brand-primary, #003B95) !important; box-shadow: 0 0 0 2px rgba(0,59,149,0.15) !important; }
        /* Match Artisan Market category pill & green savings pill */
        .badge.bg-light, .pdp-chip, .pdp-cat-pill {
            background: #DDE6D5 !important;
            color: #2D4A35 !important;
            border: 0 !important;
        }
        .pdp-save-badge, [class*="save-pill"], .badge[style*="FFF7ED"], span[style*="FFF4E6"], span[style*="EA580C"] {
            background: #DCE8D4 !important;
            color: #245B37 !important;
        }
        /* Replace orange Buy Now & cart badge with store primary color */
        #pdpBuyNowBtn, .btn-buy-now, .gv-btn-orange, .btn-orange,
        button[style*="FF7A00"], a[style*="FF7A00"], .badge[style*="FF7A00"], span[style*="FF7A00"] {
            background: var(--brand-primary, #003B95) !important;
            border-color: var(--brand-primary, #003B95) !important;
            color: #FFFFFF !important;
        }
        #pdpAddToCartBtn, .btn-add-cart {
            border-color: var(--brand-primary, #003B95) !important;
            color: var(--brand-primary, #003B95) !important;
            background: #FFFFFF !important;
        }
        #pdpAddToCartBtn:hover, .btn-add-cart:hover {
            background: var(--brand-primary, #003B95) !important;
            color: #FFFFFF !important;
        }
        @endif
        .pdp-media-stage {
            position: relative;
            aspect-ratio: 4 / 3;
            background: #EEF3FA;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid var(--gv-border);
            box-shadow: var(--gv-shadow-sm);
        }
        .pdp-media-stage img,
        .pdp-media-stage video,
        .pdp-media-stage iframe {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border: 0;
            display: block;
        }
        .pdp-nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--gv-border);
            color: var(--gv-indigo);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(0, 59, 149, 0.12);
            z-index: 3;
        }
        .pdp-nav-arrow:hover { background: #fff; color: var(--gv-accent, #FF7A00); }
        .pdp-thumb {
            position: relative;
            width: 78px;
            height: 78px;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid transparent;
            background: #EEF3FA;
            cursor: pointer;
            flex-shrink: 0;
            padding: 0;
            transition: border-color 0.16s ease, transform 0.16s ease;
        }
        .pdp-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .pdp-thumb.active { border-color: var(--gv-accent, #FF7A00); transform: translateY(-2px); }
        .pdp-thumb-video {
            width: 100%; height: 100%;
            background: linear-gradient(135deg, var(--gv-blue, #003B95), var(--gv-blue-dark, #07193A));
            color: #fff; display: flex; flex-direction: column;
            align-items: center; justify-content: center; font-size: 0.65rem; font-weight: 700;
        }
        .pdp-info-card {
            background: #fff; border: 1px solid var(--gv-border);
            border-radius: 24px; padding: 1.75rem; box-shadow: var(--gv-shadow-sm);
        }
        .pdp-qty-box {
            display: inline-flex; align-items: center; gap: 0.5rem;
            background: var(--gv-bg); border: 1px solid var(--gv-border);
            border-radius: 999px; padding: 0.3rem 0.5rem;
        }
        .pdp-qty-box button {
            width: 32px; height: 32px; border-radius: 50%; border: none;
            background: #fff; color: var(--gv-indigo); font-weight: 700;
            box-shadow: 0 2px 6px rgba(0, 59, 149, 0.08);
        }
        .pdp-opt-btn {
            border: 1.5px solid var(--gv-border); background: #FFFFFF; color: var(--gv-indigo);
            border-radius: 999px; padding: 0.34rem 0.85rem; font-size: 0.8rem; font-weight: 600;
            display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; transition: all 0.15s ease;
        }
        .pdp-opt-btn:hover { border-color: var(--gv-blue); color: var(--gv-blue); }
        .pdp-opt-btn.active {
            background: var(--gv-blue); border-color: var(--gv-blue); color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(var(--gv-primary-rgb), 0.25);
        }
        .pdp-swatch-dot {
            width: 12px; height: 12px; border-radius: 50%;
            border: 1px solid rgba(0, 0, 0, 0.18); display: inline-block; flex-shrink: 0;
        }
    </style>
@endpush

@section('content')
    <!-- Clean Edge-to-Edge Sticky Store Header -->
    <nav class="store-top-header sticky-top">
        <div class="container py-2 py-md-3 d-flex align-items-center justify-content-between gap-2">
            <a href="store/{{ $storeQ }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0">
                <span class="store-brand-mark">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $vendor['name'] }}">
                    @else
                        {{ $vendor['logo_initials'] }}
                    @endif
                </span>
                <span class="store-brand-name text-truncate">{{ $vendor['name'] }}</span>
            </a>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="store/{{ $storeQ }}" class="store-nav-link px-2 px-sm-3" aria-label="Back to all products" title="All Products">
                    <i class="bi bi-arrow-left"></i><span class="d-none d-sm-inline ms-1">All Products</span>
                </a>
                <button class="store-cart-btn position-relative" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-label="Open Cart">
                    <i class="bi bi-bag-fill"></i>
                    <span class="d-none d-sm-inline ms-1">Cart</span>
                    <span id="pdpCartBadge" class="store-cart-badge">0</span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Product Detail Main Content -->
    <main class="container py-4">
        <div class="row g-4 align-items-start">
            <!-- Left: Multi-Image & Video Gallery -->
            <div class="col-lg-6">
                <div class="pdp-media-stage" id="mediaStage">
                    @if(!empty($product['badge']))
                        <span class="gv-badge badge-{{ $product['badge_type'] ?: 'accent' }}" style="z-index: 4;">
                            {{ $product['badge'] }}
                        </span>
                    @endif

                    <div id="mediaViewport" class="w-100 h-100">
                        <img src="{{ $gallery[0]['src'] }}" alt="{{ $product['name'] }}">
                    </div>

                    @if(count($gallery) > 1)
                        <button type="button" class="pdp-nav-arrow start-0 ms-2" id="prevMediaBtn" aria-label="Previous media">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <button type="button" class="pdp-nav-arrow end-0 me-2" id="nextMediaBtn" aria-label="Next media">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    @endif
                </div>

                @if(count($gallery) > 1)
                    <div class="d-flex gap-2 overflow-auto pt-3 pb-1" id="thumbStrip">
                        @foreach($gallery as $idx => $item)
                            <button type="button"
                                    class="pdp-thumb {{ $idx === 0 ? 'active' : '' }}"
                                    data-index="{{ $idx }}"
                                    aria-label="View item {{ $idx + 1 }}">
                                @if($item['type'] === 'video')
                                    <div class="pdp-thumb-video">
                                        <i class="bi bi-play-circle-fill fs-4 mb-1" style="color:var(--gv-accent, #FF7A00);"></i>
                                        <span>VIDEO</span>
                                    </div>
                                @else
                                    <img src="{{ $item['src'] }}" alt="Thumbnail {{ $idx + 1 }}">
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Right: Product Details, Description & Purchase Controls -->
            <div class="col-lg-6">
                <div class="pdp-info-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="badge rounded-pill px-3 py-1" style="background:var(--gv-lavender-soft, #E8F0FE);color:var(--gv-blue, #003B95);font-weight:600;">
                            {{ $product['category'] }}
                        </span>
                        <span class="small fw-semibold text-gv-muted">
                            <i class="bi bi-star-fill text-warning me-1"></i>{{ number_format((float)$product['rating'], 1) }}
                            ({{ (int)$product['reviews'] }} reviews)
                        </span>
                    </div>

                    <h1 class="h2 fw-bold mb-3">{{ $product['name'] }}</h1>

                    <div class="d-flex flex-wrap align-items-baseline gap-2 mb-3">
                        <span class="h2 fw-bold mb-0" style="color:var(--gv-blue, #003B95);">{{ formatINR((float)$product['price']) }}</span>
                        @if($hasDiscount)
                            <span class="fs-5 text-muted text-decoration-line-through">{{ formatINR((float)$product['original_price']) }}</span>
                            <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:#FFF0E0;color:#D95800;">
                                Save {{ formatINR($saveAmt) }} ({{ $savePct }}% OFF)
                            </span>
                        @endif
                    </div>

                    <div class="small fw-semibold mb-3 {{ (int)$product['stock'] > 0 ? 'text-success' : 'text-danger' }}">
                        <i class="bi {{ (int)$product['stock'] > 0 ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>
                        {{ (int)$product['stock'] > 0 ? (int)$product['stock'] . ' in stock — ready to ship' : 'Currently out of stock' }}
                    </div>

                    @if(!empty($productOptions))
                        <div class="mb-4 pt-2 border-top" id="pdpOptionsContainer">
                            @foreach($productOptions as $grp)
                                @php
                                    $gName = trim((string)($grp['name'] ?? ''));
                                    $gVals = is_array($grp['values'] ?? null) ? $grp['values'] : [];
                                    if ($gName === '' || empty($gVals)) continue;
                                    $isColorGroup = str_contains(strtolower($gName), 'color') || str_contains(strtolower($gName), 'finish');
                                @endphp
                                <div class="mb-3 pdp-option-group" data-group-name="{{ $gName }}">
                                    <div class="small fw-bold mb-2">
                                        {{ $gName }}:
                                        <span class="text-gv-blue pdp-group-selected">{{ $gVals[0] }}</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($gVals as $vIdx => $val)
                                            @php $hex = $isColorGroup ? ($colorHexMap[strtolower(trim((string)$val))] ?? null) : null; @endphp
                                            <button type="button"
                                                    class="pdp-opt-btn {{ $vIdx === 0 ? 'active' : '' }}"
                                                    data-value="{{ $val }}">
                                                @if($hex)
                                                    <span class="pdp-swatch-dot" style="background:{{ $hex }};"></span>
                                                @endif
                                                <span>{{ $val }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                        <div class="pdp-qty-box">
                            <button type="button" id="qtyMinus">−</button>
                            <span id="qtyValue" class="px-2 fw-bold">1</span>
                            <button type="button" id="qtyPlus">+</button>
                        </div>

                        <button type="button" id="pdpAddBtn" class="btn btn-gv-soft flex-grow-1 py-2" style="border-color:var(--gv-blue, #003B95);color:var(--gv-blue, #003B95);" {{ (int)$product['stock'] <= 0 ? 'disabled' : '' }}>
                            <i class="bi bi-bag-plus-fill me-1"></i>Add to Cart
                        </button>

                        <button type="button" id="pdpBuyNowBtn" class="btn btn-gv-primary flex-grow-1 py-2" {{ (int)$product['stock'] <= 0 ? 'disabled' : '' }}>
                            <i class="bi bi-lightning-charge-fill me-1"></i>Buy Now
                        </button>

                        <button type="button" class="btn btn-light border rounded-3 px-3 py-2 flex-shrink-0" data-wish-id="{{ (int)$product['id'] }}" aria-label="Save to Wishlist" title="Save to Wishlist">
                            <i class="bi bi-heart fs-5"></i>
                        </button>
                    </div>

                    <div class="border-top pt-3 mb-3">
                        <h2 class="h6 fw-bold mb-2">Product Description</h2>
                        <p class="text-gv-muted mb-0" style="line-height: 1.65; font-size: 0.94rem;">
                            {!! nl2br(e($product['description'] ?: 'No detailed description provided yet.')) !!}
                        </p>
                    </div>

                    <div class="border-top pt-3 d-flex flex-column gap-2 small text-gv-muted">
                        @if(!empty($vendor['shipping_note']))
                            <div><i class="bi bi-truck text-gv-blue me-2"></i>{{ $vendor['shipping_note'] }}</div>
                        @endif
                        @if(!empty($vendor['return_policy']))
                            <div><i class="bi bi-arrow-repeat text-gv-blue me-2"></i>{{ $vendor['return_policy'] }}</div>
                        @endif
                        <div><i class="bi bi-shield-check text-gv-blue me-2"></i>Sold directly by <strong>{{ $vendor['name'] }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $pBrochures = !empty($product['brochure_images']) ? (json_decode((string) $product['brochure_images'], true) ?: []) : [];
            $pSections  = !empty($product['detail_sections']) ? (json_decode((string) $product['detail_sections'], true) ?: []) : [];
            $pFaqs      = !empty($product['faqs']) ? (json_decode((string) $product['faqs'], true) ?: []) : [];
        @endphp

        <!-- A+ Brochure / Infographic Photos -->
        @if(!empty($pBrochures))
        <section class="mt-4 d-flex flex-column gap-3">
            @foreach($pBrochures as $bImg)
                <div class="rounded-4 overflow-hidden border bg-white shadow-sm">
                    <img src="{{ assetUrl($bImg) }}" alt="{{ $product['name'] }} Brochure" class="w-100 d-block" style="max-height:680px;object-fit:cover;" loading="lazy">
                </div>
            @endforeach
        </section>
        @endif

        <!-- Dynamic Expandable Detail Accordions -->
        @if(!empty($pSections))
        <section class="mt-4 bg-white rounded-4 border p-3 p-md-4 shadow-sm" style="border-color:#EAE2D3!important;">
            <div class="accordion accordion-flush" id="pdpDynamicAccordion">
                @foreach($pSections as $sIdx => $sec)
                    <div class="accordion-item border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold bg-white text-dark px-1 py-3 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#pdpSec{{ $sIdx }}">
                                {{ $sec['title'] ?? 'Details' }}
                            </button>
                        </h2>
                        <div id="pdpSec{{ $sIdx }}" class="accordion-collapse collapse" data-bs-parent="#pdpDynamicAccordion">
                            <div class="accordion-body px-1 pt-0 pb-3 small text-muted" style="line-height:1.7;">
                                {!! nl2br(e($sec['content'] ?? '')) !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        <!-- Dynamic Frequently Asked Questions (Cowberry-inspired Warm Cream Section) -->
        @if(!empty($pFaqs))
        <section class="mt-4 rounded-4 p-4 p-md-5" style="background:#FAF3DC;">
            <div class="text-center mb-4">
                <h2 class="h4 fw-bold mb-1" style="color:var(--brand-primary, #2F6B48);">Frequently Asked Questions</h2>
                <div style="width:52px;height:2.5px;background:#C49A6C;margin:8px auto 0;border-radius:99px;"></div>
            </div>
            <div class="d-flex flex-column gap-2" style="max-width:760px;margin:0 auto;">
                @foreach($pFaqs as $fIdx => $fq)
                    <div class="bg-white rounded-4 shadow-sm overflow-hidden">
                        <button class="btn w-100 text-start d-flex justify-content-between align-items-center p-3 px-4 fw-bold small text-dark border-0"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#pdpFaq{{ $fIdx }}">
                            <span>{{ $fq['question'] ?? '' }}</span>
                            <i class="bi bi-plus-lg flex-shrink-0 ms-2" style="color:var(--brand-primary, #2F6B48);"></i>
                        </button>
                        <div class="collapse" id="pdpFaq{{ $fIdx }}">
                            <div class="px-4 pb-3 small text-muted" style="line-height:1.65;">
                                {!! nl2br(e($fq['answer'] ?? '')) !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        <!-- PRODUCT REVIEWS SECTION -->
        <section id="product-reviews" class="mt-5 pt-2">
            @if($pdpFlash)
                <div class="alert alert-{{ $pdpFlash['type'] }} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
                    <i class="bi {{ $pdpFlash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }} me-2"></i>
                    {{ $pdpFlash['msg'] }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="review-panel h-100">
                        <h2 class="h5 fw-bold mb-3">Customer <span class="text-gv-blue">Reviews</span></h2>

                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="text-center px-3 py-2 rounded-4" style="background:#F4F7FC;border:1px solid var(--gv-border);">
                                <div class="h2 fw-bold mb-0" style="color:var(--gv-blue, #003B95);">{{ number_format((float)$product['rating'], 1) }}</div>
                                <div class="small text-warning">
                                    @for($s = 1; $s <= 5; $s++)
                                        <i class="bi {{ $s <= round((float)$product['rating']) ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </div>
                                <div class="text-gv-muted" style="font-size:0.72rem;">{{ $totalProdReviews }} {{ $totalProdReviews === 1 ? 'review' : 'reviews' }}</div>
                            </div>

                            <div class="flex-grow-1 d-flex flex-column gap-1">
                                @for($star = 5; $star >= 1; $star--)
                                    @php $pct = $totalProdReviews > 0 ? round(($starCounts[$star] / $totalProdReviews) * 100) : 0; @endphp
                                    <div class="d-flex align-items-center gap-2 small">
                                        <span class="text-gv-muted" style="width:26px;">{{ $star }}★</span>
                                        <div class="rating-bar-track">
                                            <div class="rating-bar-fill" style="width:{{ $pct }}%;"></div>
                                        </div>
                                        <span class="text-gv-muted" style="width:22px;text-align:right;">{{ $starCounts[$star] }}</span>
                                    </div>
                                @endfor
                            </div>
                        </div>

                        <hr class="my-3">

                        <h3 class="h6 fw-bold mb-2">Write a Review</h3>
                        <form method="POST">
                            @csrf
                            <input type="hidden" name="action" value="add_product_review">

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1 d-block">Your Rating</label>
                                <div class="star-picker">
                                    @for($i = 5; $i >= 1; $i--)
                                        <input type="radio" name="rating" id="pStar{{ $i }}" value="{{ $i }}" {{ $i === 5 ? 'checked' : '' }}>
                                        <label for="pStar{{ $i }}" title="{{ $i }} stars"><i class="bi bi-star-fill"></i></label>
                                    @endfor
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Your Name</label>
                                <input type="text" name="reviewer_name" class="form-control form-control-sm rounded-3" required placeholder="e.g. Aarav Patel">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Your Review</label>
                                <textarea name="comment" rows="3" class="form-control form-control-sm rounded-3" required placeholder="Share your experience with this product..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-gv-primary w-100 btn-sm py-2">
                                <i class="bi bi-send me-1"></i>Submit Product Review
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="review-panel h-100">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="h6 fw-bold mb-0">Verified Buyer Feedback ({{ $totalProdReviews }})</h3>
                        </div>

                        @if(empty($productReviews))
                            <div class="text-center py-5 text-gv-muted">
                                <i class="bi bi-chat-square-heart fs-1 opacity-50 d-block mb-2"></i>
                                <p class="fw-semibold mb-1">No reviews yet for this product</p>
                                <small>Be the first to share your thoughts using the form on the left!</small>
                            </div>
                        @else
                            <div class="d-flex flex-column gap-3">
                                @foreach($productReviews as $rev)
                                    <div class="review-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="review-avatar">{{ makeInitials($rev['reviewer_name']) }}</span>
                                                <div>
                                                    <div class="fw-bold small">{{ $rev['reviewer_name'] }}</div>
                                                    <div class="text-gv-muted" style="font-size:0.72rem;">
                                                        {{ date('M j, Y', strtotime($rev['created_at'])) }}
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="small" style="color:var(--gv-accent, #FF7A00);">
                                                @for($s = 1; $s <= 5; $s++)
                                                    <i class="bi {{ $s <= (int)$rev['rating'] ? 'bi-star-fill' : 'bi-star' }}"></i>
                                                @endfor
                                            </span>
                                        </div>
                                        <p class="small text-gv-muted mb-0" style="line-height:1.55;">
                                            {!! nl2br(e($rev['comment'])) !!}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if(!empty($relatedProducts))
            <section class="mt-5 pt-3">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="h4 fw-bold mb-0">
                        More from <span class="text-gv-blue">{{ $vendor['name'] }}</span>
                    </h2>
                    <a href="store/{{ $storeQ }}" class="small fw-semibold text-decoration-none text-gv-blue">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="row row-cols-2 row-cols-md-4 g-3 g-md-4">
                    @foreach($relatedProducts as $rp)
                        @php $rImg = assetUrl($rp['image_path']) ?: 'https://placehold.co/600x600/F4F7FC/003B95?text=No+Image'; @endphp
                        <div class="col">
                            <a href="store/{{ $storeQ }}/product/{{ (int)$rp['id'] }}" class="text-decoration-none">
                                <article class="gv-product-card">
                                    <div class="gv-product-thumb">
                                        <img src="{{ $rImg }}" alt="{{ $rp['name'] }}" loading="lazy">
                                        @if(!empty($rp['badge']))
                                            <span class="gv-badge badge-{{ $rp['badge_type'] ?: 'accent' }}">{{ $rp['badge'] }}</span>
                                        @endif
                                    </div>
                                    <div class="px-1 d-flex flex-column flex-grow-1">
                                        <span class="text-gv-muted" style="font-size:0.74rem;">{{ $rp['category'] }}</span>
                                        <h3 class="gv-product-title">{{ $rp['name'] }}</h3>
                                        <div class="mt-auto pt-1">
                                            <span class="gv-price">{{ formatINR((float)$rp['price']) }}</span>
                                            @if($rp['original_price'] !== null && (float)$rp['original_price'] > (float)$rp['price'])
                                                <span class="gv-price-old ms-1">{{ formatINR((float)$rp['original_price']) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </article>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <!-- Cart Offcanvas Drawer -->
    <div class="offcanvas offcanvas-end gv-offcanvas" tabindex="-1" id="cartDrawer">
        <div class="offcanvas-header bg-white border-bottom">
            <h5 class="offcanvas-title fw-bold">
                <i class="bi bi-bag-fill text-gv-blue me-2"></i>Your Cart
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <div id="pdpCartItems" class="flex-grow-1 overflow-auto"></div>
            <div class="bg-white rounded-4 p-3 mt-3 shadow-sm border">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-gv-muted fw-medium">Subtotal</span>
                    <span id="pdpCartSubtotal" class="h5 fw-bold text-gv-blue mb-0">₹0</span>
                </div>
                <button id="pdpCheckoutBtn" class="btn btn-gv-primary w-100 py-2" disabled>
                    Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Express Buy Now Modal -->
    <div class="modal fade" id="pdpBuyNowModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0" style="border-radius: 22px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-lightning-charge-fill me-1" style="color:var(--gv-accent, #FF7A00);"></i>Express Checkout</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 p-2 rounded-3 mb-3" style="background:#F4F7FC;border:1px solid var(--gv-border);">
                        <img src="{{ $primaryImg }}" alt="" class="rounded-3 object-fit-cover" style="width:62px;height:62px;">
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold small text-truncate">{{ $product['name'] }}</div>
                            <div id="pdpModalOpts" class="text-primary" style="font-size:0.74rem;"></div>
                            <div id="pdpModalPrice" class="fw-bold text-gv-blue small"></div>
                        </div>
                    </div>
                    <form id="pdpCheckoutForm">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Full Name *</label>
                                <input type="text" name="buyer_name" class="form-control form-control-sm rounded-3" required value="{{ $pdpBuyer['name'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Phone *</label>
                                <input type="tel" name="buyer_phone" class="form-control form-control-sm rounded-3" required value="{{ $pdpBuyer['phone'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Email</label>
                            <input type="email" name="buyer_email" class="form-control form-control-sm rounded-3" value="{{ $pdpBuyer['email'] ?? '' }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Delivery Address *</label>
                            <textarea name="shipping_address" class="form-control form-control-sm rounded-3" rows="2" required>{{ $pdpBuyer['address_line'] ?? '' }}</textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">City</label>
                                <input type="text" name="city" class="form-control form-control-sm rounded-3" value="{{ $pdpBuyer['city'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Pincode</label>
                                <input type="text" name="pincode" class="form-control form-control-sm rounded-3" value="{{ $pdpBuyer['pincode'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">Payment Method</label>
                            <select name="payment_method" class="form-select form-select-sm rounded-3">
                                <option value="upi" selected>UPI / GPay / PhonePe (Instant Pay)</option>
                                <option value="card">Credit / Debit Card</option>
                                <option value="cod">Cash on Delivery (COD)</option>
                            </select>
                        </div>
                        <div id="pdpErrBox" class="alert alert-danger py-2 px-3 small rounded-3 d-none mb-2"></div>
                        <button type="submit" id="pdpSubmitBtn" class="btn btn-gv-primary w-100 py-2">
                            Confirm Order <i class="bi bi-check2-circle ms-1"></i>
                        </button>
                    </form>
                    <div id="pdpSuccessBox" class="text-center py-3 d-none">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:56px;height:56px;background:#ECFDF5;color:#047857;font-size:1.6rem;">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <h5 class="fw-bold mb-1">Order Placed!</h5>
                        <div class="fw-bold font-monospace fs-5 text-primary py-2 px-3 rounded-3 d-inline-block mb-3" style="background:#EBF2FF;" id="pdpOrderCode"></div>
                        <a href="#" id="pdpTrackLink" class="btn btn-gv-primary w-100 py-2">
                            <i class="bi bi-truck me-1"></i>Track My Order Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const gallery = {!! json_encode($galleryJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        const productData = {!! json_encode([
            'id'    => (int)$product['id'],
            'name'  => $product['name'],
            'price' => (float)$product['price'],
            'stock' => (int)$product['stock'],
            'image' => $primaryImg,
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

        let activeIdx = 0;
        const viewport = document.getElementById('mediaViewport');
        const thumbs = document.querySelectorAll('.pdp-thumb');

        function renderMedia(idx) {
            activeIdx = (idx + gallery.length) % gallery.length;
            const item = gallery[activeIdx];
            if (item.type === 'video') {
                if (item.youtube) {
                    viewport.innerHTML = `<iframe src="${item.youtube}?autoplay=1" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
                } else {
                    viewport.innerHTML = `<video src="${item.src}" controls autoplay muted playsinline style="background:#000;"></video>`;
                }
            } else {
                viewport.innerHTML = `<img src="${item.src}" alt="${productData.name}">`;
            }
            thumbs.forEach((t, i) => t.classList.toggle('active', i === activeIdx));
        }

        thumbs.forEach((btn) => btn.addEventListener('click', () => renderMedia(Number(btn.dataset.index))));
        document.getElementById('prevMediaBtn')?.addEventListener('click', () => renderMedia(activeIdx - 1));
        document.getElementById('nextMediaBtn')?.addEventListener('click', () => renderMedia(activeIdx + 1));

        let qty = 1;
        let cartQty = 0;
        const qtyValue = document.getElementById('qtyValue');
        document.getElementById('qtyMinus')?.addEventListener('click', () => {
            qty = Math.max(1, qty - 1);
            qtyValue.textContent = String(qty);
        });
        document.getElementById('qtyPlus')?.addEventListener('click', () => {
            qty = Math.min(Math.max(1, productData.stock), qty + 1);
            qtyValue.textContent = String(qty);
        });

        function formatINRJS(val) {
            const num = Number(val);
            const isWhole = Math.abs(num - Math.round(num)) < 0.005;
            return '₹' + num.toLocaleString('en-IN', {
                minimumFractionDigits: isWhole ? 0 : 2,
                maximumFractionDigits: 2,
            });
        }

        function getSelectedOptionsString() {
            const parts = [];
            document.querySelectorAll('.pdp-option-group').forEach((grp) => {
                const name = grp.dataset.groupName;
                const activeBtn = grp.querySelector('.pdp-opt-btn.active');
                if (name && activeBtn) parts.push(`${name}: ${activeBtn.dataset.value}`);
            });
            return parts.join(' · ');
        }

        document.querySelectorAll('.pdp-option-group').forEach((grp) => {
            const labelEl = grp.querySelector('.pdp-group-selected');
            grp.querySelectorAll('.pdp-opt-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    grp.querySelectorAll('.pdp-opt-btn').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    if (labelEl) labelEl.textContent = btn.dataset.value;
                });
            });
        });

        function renderPdpCart() {
            const badge = document.getElementById('pdpCartBadge');
            const itemsEl = document.getElementById('pdpCartItems');
            const subEl = document.getElementById('pdpCartSubtotal');
            const chkBtn = document.getElementById('pdpCheckoutBtn');

            badge.textContent = String(cartQty);
            if (cartQty <= 0) {
                itemsEl.innerHTML = '<div class="text-center py-5 text-gv-muted"><i class="bi bi-bag fs-1 opacity-50 d-block mb-2"></i>Your cart is empty</div>';
                subEl.textContent = '₹0';
                chkBtn.disabled = true;
                return;
            }
            const sub = productData.price * cartQty;
            const optsText = getSelectedOptionsString();
            subEl.textContent = formatINRJS(sub);
            chkBtn.disabled = false;
            itemsEl.innerHTML = `
                <div class="gv-cart-item d-flex gap-3 align-items-center">
                    <img src="${productData.image}" class="rounded-3 object-fit-cover" style="width:62px;height:62px;">
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate small">${productData.name}</div>
                        ${optsText ? `<div class="text-primary" style="font-size:0.72rem;">${optsText}</div>` : ''}
                        <div class="text-gv-blue fw-bold small">${formatINRJS(productData.price)} &times; ${cartQty}</div>
                    </div>
                </div>`;
        }

        const pdpBuyModal = new bootstrap.Modal(document.getElementById('pdpBuyNowModal'));
        let activeOrderQty = 1;

        function openPdpCheckout(orderQty) {
            const optsText = getSelectedOptionsString();
            window.location.href = '/store/{{ urlencode($vendor['subdomain']) }}/checkout?product='
                + encodeURIComponent(productData.id)
                + '&qty=' + encodeURIComponent(orderQty)
                + (optsText ? '&options=' + encodeURIComponent(optsText) : '');
        }

        document.getElementById('pdpAddBtn')?.addEventListener('click', () => {
            cartQty += qty;
            renderPdpCart();
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('cartDrawer')).show();
        });

        document.getElementById('pdpBuyNowBtn')?.addEventListener('click', () => openPdpCheckout(qty));
        document.getElementById('pdpCheckoutBtn')?.addEventListener('click', () => {
            bootstrap.Offcanvas.getInstance(document.getElementById('cartDrawer'))?.hide();
            openPdpCheckout(Math.max(1, cartQty));
        });

        document.getElementById('pdpCheckoutForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const btn = document.getElementById('pdpSubmitBtn');
            const errBox = document.getElementById('pdpErrBox');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Placing Order...';
            errBox.classList.add('d-none');

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const payMethod = String(fd.get('payment_method') || 'cod').toLowerCase();
                const items = [{ id: productData.id, qty: activeOrderQty, selected_options: getSelectedOptionsString() }];

                let paymentIntentId = '';
                let paymentSignature = '';
                if (payMethod !== 'cod' && payMethod !== 'cash on delivery' && typeof window.kartioraRunOrderPayment === 'function') {
                    const verified = await window.kartioraRunOrderPayment({
                        vendorId: {{ (int)$vendor['id'] }},
                        payMethod,
                        items,
                        buyerName: fd.get('buyer_name') || '',
                        buyerEmail: fd.get('buyer_email') || '',
                        buyerPhone: fd.get('buyer_phone') || '',
                        csrfToken
                    });
                    paymentIntentId = verified.intent_id || '';
                    paymentSignature = verified.payment_signature || '';
                }

                const resp = await fetch('/api/place_order', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        vendor_id: {{ (int)$vendor['id'] }},
                        buyer_name: fd.get('buyer_name') || '',
                        buyer_email: fd.get('buyer_email') || '',
                        buyer_phone: fd.get('buyer_phone') || '',
                        shipping_address: fd.get('shipping_address') || '',
                        city: fd.get('city') || '',
                        pincode: fd.get('pincode') || '',
                        payment_method: payMethod,
                        payment_intent_id: paymentIntentId,
                        payment_signature: paymentSignature,
                        items
                    })
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) throw new Error(data.error || 'Could not place order.');
                document.getElementById('pdpOrderCode').textContent = data.order_code;
                document.getElementById('pdpTrackLink').href = data.track_url;
                e.target.classList.add('d-none');
                document.getElementById('pdpSuccessBox').classList.remove('d-none');
            } catch (err) {
                errBox.textContent = err.message || 'Order failed.';
                errBox.classList.remove('d-none');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Confirm Order <i class="bi bi-check2-circle ms-1"></i>';
            }
        });

        renderPdpCart();

        @if(!empty($isDemoPreview))
        // Free Demo Preview: clicking Buy Now, Add to Cart, or Checkout redirects to Pricing Plans
        const demoPricingUrl = @json('/pricing?store=' . urlencode($vendor['name'] ?? 'Your Store') . '&slug=' . urlencode($vendor['subdomain'] ?? ''));
        document.addEventListener('click', (e) => {
            const target = e.target.closest('#pdpBuyNowBtn, #pdpAddBtn, #pdpAddCartBtn, #pdpAddToCartBtn, .btn-buy-now, .btn-add-cart, a[href*="/checkout"], a[href*="/cart"], [data-buy-now], [data-add-cart]');
            if (!target) return;
            e.preventDefault();
            e.stopPropagation();
            window.location.href = demoPricingUrl;
        }, true);
        // Ensure Back to Store link preserves ?preview=demo
        document.querySelectorAll('a[href="/store/' + @json(urlencode($vendor['subdomain'] ?? '')) + '"]').forEach((a) => {
            a.href = '/store/' + @json(urlencode($vendor['subdomain'] ?? '')) + '?preview=demo';
        });
        @endif
    </script>
@endpush
