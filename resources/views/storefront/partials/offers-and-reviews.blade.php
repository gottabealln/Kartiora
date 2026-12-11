@php
    $sf         = $sfContent ?? [];
    $sfPromo    = $sf['promo'] ?? [];
    $sfVis      = $sf['section_visibility'] ?? [];
    $sfOrder    = array_flip($sf['section_order'] ?? ['hero','categories','products','promo','trust','reviews','footer']);
    $offerItems = array_values(array_filter($products ?? [], function ($p) {
        return !empty($p['original_price']) && (float) $p['original_price'] > (float) ($p['price'] ?? 0);
    }));
@endphp

@if(($sfPromo['enabled'] ?? true) !== false && ($sfVis['promo'] ?? true) !== false && (count($offerItems) > 0 || !empty($sfPromo['headline'])))
<section class="my-4" id="store-offers-section" style="order:{{ $sfOrder['promo'] ?? 3 }};">
    <!-- Highlight Offer Banner -->
    <div class="rounded-4 p-3 p-sm-4 mb-3 text-white position-relative overflow-hidden"
         style="background:linear-gradient(135deg, var(--gv-blue, #003B95) 0%, var(--gv-indigo, #07193A) 100%);box-shadow:0 10px 26px rgba(0,0,0,0.12);">
        <div class="row align-items-center g-3">
            <div class="col-8 col-sm-8">
                <span class="badge rounded-pill mb-2" style="background:var(--gv-accent, #FF7A00);color:#fff;font-size:0.66rem;letter-spacing:0.06em;">
                    {{ !empty($sfPromo['eyebrow']) ? $sfPromo['eyebrow'] : 'LIMITED-TIME OFFERS' }}
                </span>
                <h3 class="h5 fw-bold mb-1 text-white">{{ !empty($sfPromo['headline']) ? $sfPromo['headline'] : ('Save up to ' . ($maxDiscountPct ?? 25) . '% Today') }}</h3>
                <p class="small mb-2" style="color:rgba(255,255,255,0.85);font-size:0.78rem;">
                    {{ !empty($sfPromo['text']) ? $sfPromo['text'] : 'Handpicked store deals with instant checkout & express dispatch.' }}
                </p>
                <a href="{{ !empty($sfPromo['cta_link']) ? $sfPromo['cta_link'] : '#store-offers-strip' }}"
                   class="btn btn-sm btn-light rounded-pill fw-bold px-3" style="color:var(--gv-blue, #003B95);font-size:0.78rem;">
                    {{ !empty($sfPromo['cta_label']) ? $sfPromo['cta_label'] : 'Grab Offer →' }}
                </a>
            </div>
            @if(!empty($sfPromo['image']))
            <div class="col-4 col-sm-4 text-end">
                <img src="{{ $sfPromo['image'] }}" alt="{{ $sfPromo['image_alt'] ?? 'Featured offer' }}"
                     loading="lazy" class="rounded-3 shadow-sm"
                     style="width:100%;max-width:110px;aspect-ratio:1;object-fit:cover;object-position:{{ $sfPromo['focal_point'] ?? '50% 50%' }};">
            </div>
            @endif
        </div>
    </div>

    <!-- Horizontal Discounted Offers Strip -->
    @if(count($offerItems) > 0)
    <div id="store-offers-strip">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h3 class="h6 fw-bold mb-0"><i class="bi bi-tags-fill me-1" style="color:var(--gv-accent, #FF7A00);"></i>Top Offers &amp; Savings</h3>
            <span class="small text-muted fw-semibold">{{ count($offerItems) }} deals</span>
        </div>
        <div class="d-flex gap-2 overflow-auto pb-2" style="scrollbar-width:none;">
            @foreach(array_slice($offerItems, 0, 8) as $op)
                @php
                    $opImg  = assetUrl($op['image_path']) ?: 'https://placehold.co/400x400/F6F8FC/003B95?text=Offer';
                    $opPrc  = (float) $op['price'];
                    $opOrig = (float) $op['original_price'];
                    $opPct  = $opOrig > $opPrc ? (int) round((($opOrig - $opPrc) / $opOrig) * 100) : 0;
                @endphp
                <article class="bg-white border rounded-4 p-2 flex-shrink-0 d-flex flex-column" style="width:168px;box-shadow:0 4px 12px rgba(0,0,0,0.04);">
                    <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int) $op['id'] }}" class="position-relative d-block rounded-3 overflow-hidden mb-2" style="aspect-ratio:1;background:#F8FAFC;">
                        <img src="{{ $opImg }}" alt="{{ $op['name'] }}" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
                        @if($opPct > 0)
                            <span class="position-absolute top-0 start-0 m-1 badge rounded-pill" style="background:var(--gv-accent, #FF7A00);font-size:0.64rem;">{{ $opPct }}% OFF</span>
                        @endif
                    </a>
                    <a href="store/{{ urlencode($vendor['subdomain']) }}/product/{{ (int) $op['id'] }}" class="text-decoration-none text-dark fw-bold small text-truncate mb-1">{{ $op['name'] }}</a>
                    <div class="d-flex align-items-baseline gap-1 mb-2">
                        <span class="fw-bold small" style="color:var(--gv-blue, #003B95);">{{ formatINR($opPrc) }}</span>
                        <span class="text-muted text-decoration-line-through" style="font-size:0.7rem;">{{ formatINR($opOrig) }}</span>
                    </div>
                    <button type="button" class="btn btn-sm rounded-pill fw-bold mt-auto buy-now-btn" data-id="{{ (int) $op['id'] }}"
                            style="background:var(--gv-blue, #003B95);color:#fff;font-size:0.74rem;">
                        Buy Offer
                    </button>
                </article>
            @endforeach
        </div>
    </div>
    @endif
</section>
@endif

@if(($sfVis['reviews'] ?? true) !== false && !empty($vendorReviews))
<section class="my-4" id="seller-reviews" style="order:{{ $sfOrder['reviews'] ?? 5 }};">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h3 class="h6 fw-bold mb-0"><i class="bi bi-star-fill text-warning me-1"></i>Customer Reviews</h3>
        <span class="small fw-semibold" style="color:var(--gv-blue, #003B95);">
            {{ number_format((float) ($vendor['rating'] ?? 4.9), 1) }} ★ ({{ count($vendorReviews) }})
        </span>
    </div>
    <div class="d-flex gap-2 overflow-auto pb-2" style="scrollbar-width:none;">
        @foreach(array_slice($vendorReviews, 0, 6) as $rev)
            <div class="bg-white border rounded-4 p-3 flex-shrink-0" style="width:240px;box-shadow:0 4px 12px rgba(0,0,0,0.04);">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold small text-truncate">{{ $rev['reviewer_name'] ?? 'Verified Shopper' }}</span>
                    <span class="text-warning small">{{ str_repeat('★', max(1, min(5, (int) ($rev['rating'] ?? 5)))) }}</span>
                </div>
                <p class="text-muted mb-0" style="font-size:0.76rem;line-height:1.45;">
                    "{{ \Illuminate\Support\Str::limit((string) ($rev['comment'] ?? ''), 110) }}"
                </p>
            </div>
        @endforeach
    </div>
</section>
@endif
