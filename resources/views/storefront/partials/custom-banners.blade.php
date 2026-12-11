@php
    $slotName = $slot ?? 'after_categories';
    $allBanners = $sfContent['custom_banners'] ?? [];
    $slotBanners = array_values(array_filter($allBanners, function ($b) use ($slotName) {
        return !empty($b['enabled']) && (($b['placement'] ?? 'after_categories') === $slotName);
    }));
@endphp

@foreach($slotBanners as $cb)
    @php
        $cbBg    = !empty($cb['bg_color']) ? $cb['bg_color'] : 'var(--gv-blue, #003B95)';
        $cbImg   = !empty($cb['image']) ? $cb['image'] : '';
        $cbFocal = $cb['focal_point'] ?? '50% 50%';
    @endphp
    <section class="my-3" data-custom-banner="{{ $cb['id'] ?? '' }}">
        <div class="rounded-4 overflow-hidden position-relative text-white p-3 p-sm-4"
             style="background:{{ $cbBg }};min-height:132px;box-shadow:0 8px 24px rgba(0,0,0,0.1);">
            @if($cbImg)
                <img src="{{ $cbImg }}" alt="{{ $cb['image_alt'] ?? ($cb['headline'] ?? 'Offer banner') }}"
                     loading="lazy"
                     style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:{{ $cbFocal }};opacity:0.35;pointer-events:none;">
                <div style="position:absolute;inset:0;background:linear-gradient(90deg, rgba(0,0,0,0.68) 0%, rgba(0,0,0,0.28) 100%);pointer-events:none;"></div>
            @endif
            <div class="position-relative d-flex flex-wrap align-items-center justify-content-between gap-3" style="z-index:2;">
                <div style="max-width:560px;">
                    @if(!empty($cb['eyebrow']))
                        <span class="badge rounded-pill mb-1" style="background:var(--gv-accent, #FF7A00);color:#fff;font-size:0.65rem;letter-spacing:0.06em;">
                            {{ $cb['eyebrow'] }}
                        </span>
                    @endif
                    @if(!empty($cb['headline']))
                        <h3 class="h5 fw-bold mb-1 text-white">{{ $cb['headline'] }}</h3>
                    @endif
                    @if(!empty($cb['subtext']))
                        <p class="small mb-0" style="color:rgba(255,255,255,0.9);font-size:0.8rem;">{{ $cb['subtext'] }}</p>
                    @endif
                </div>
                @if(!empty($cb['cta_label']))
                    <a href="{{ !empty($cb['cta_link']) ? $cb['cta_link'] : '#store-products-anchor' }}"
                       class="btn btn-sm btn-light rounded-pill fw-bold px-3 flex-shrink-0"
                       style="color:var(--gv-blue, #003B95);">
                        {{ $cb['cta_label'] }}
                    </a>
                @endif
            </div>
        </div>
    </section>
@endforeach
