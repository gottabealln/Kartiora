@props(['item', 'symbol' => '₹'])
<article class="kt-card">
    <div class="kt-card-title">{{ $item['name'] ?? 'Product' }}</div>
    <div class="kt-card-price">{{ $symbol }}{{ number_format((float) ($item['price'] ?? 0), 0) }}</div>
    <a href="{{ $item['url'] ?? '#' }}" class="kt-btn">View Product</a>
</article>
