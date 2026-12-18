@extends('theme::layouts.app')

@section('kt_content')
<article class="kt-pdp" style="padding:28px 0;">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:36px;align-items:start;">
        <div class="kt-pdp-media" style="background:rgba(255,255,255,0.04);border:1px solid rgba(128,128,128,0.2);border-radius:16px;overflow:hidden;">
            @if(!empty($kt->page['product']['image_url']))
                <img src="{{ $kt->page['product']['image_url'] }}" alt="{{ $kt->page['product']['name'] ?? 'Product' }}" style="width:100%;aspect-ratio:1/1;object-fit:cover;display:block;">
            @else
                <div style="aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;opacity:.5;">No Image</div>
            @endif
        </div>

        <div class="kt-pdp-info" style="display:grid;gap:14px;">
            @if(!empty($kt->page['product']['category']))
                <div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;opacity:.7;">{{ $kt->page['product']['category'] }}</div>
            @endif

            <h1 class="kt-hero-title" style="margin:0;font-size:clamp(1.6rem,3vw,2.4rem);line-height:1.15;">
                {{ $kt->page['product']['name'] ?? 'Product' }}
            </h1>

            <div style="display:flex;align-items:baseline;gap:12px;flex-wrap:wrap;">
                <span class="kt-price-lg" style="font-size:1.75rem;font-weight:700;">
                    {{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float) ($kt->page['product']['price'] ?? 0), 0) }}
                </span>
                @if(!empty($kt->page['has_discount']) && !empty($kt->page['product']['original_price']))
                    <span style="text-decoration:line-through;opacity:.55;">
                        {{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float) $kt->page['product']['original_price'], 0) }}
                    </span>
                    <span style="font-size:12px;font-weight:700;padding:3px 8px;border-radius:999px;background:var(--kt-accent,#d4af37);color:#111;">
                        Save {{ (int) ($kt->page['save_pct'] ?? 0) }}%
                    </span>
                @endif
            </div>

            <div style="font-size:14px;opacity:.85;">
                @if((int) ($kt->page['product']['stock'] ?? 0) > 0)
                    In stock ({{ (int) $kt->page['product']['stock'] }} available)
                @else
                    Out of stock
                @endif
            </div>

            @if(!empty($kt->page['product']['description']))
                <p class="kt-hero-sub" style="margin:4px 0 8px;line-height:1.7;opacity:.88;">
                    {{ $kt->page['product']['description'] }}
                </p>
            @endif

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px;">
                <a href="{{ ($kt->store['base_url'] ?? '') }}/checkout?product={{ (int) ($kt->page['product']['id'] ?? 0) }}&qty=1" class="kt-btn" style="padding:12px 24px;border-radius:10px;font-weight:700;text-decoration:none;display:inline-block;">
                    Buy Now
                </a>
                <a href="{{ ($kt->store['base_url'] ?? '') }}/products" class="kt-btn" style="padding:12px 20px;border-radius:10px;opacity:.85;text-decoration:none;display:inline-block;">
                    Continue Shopping
                </a>
            </div>
        </div>
    </div>

    @if(!empty($kt->page['related_products']))
        <section class="kt-section" style="margin-top:48px;">
            <h2 class="kt-section-title" style="margin-bottom:20px;">You May Also Like</h2>
            <div class="kt-grid">
                @foreach($kt->page['related_products'] as $rel)
                    <x-theme::product-card :product="$rel" :symbol="$kt->store['symbol'] ?? '₹'" />
                @endforeach
            </div>
        </section>
    @endif
</article>
@endsection
