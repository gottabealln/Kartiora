@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">Search Products</h1>
    <form method="GET" action="{{ ($kt->store['base_url'] ?? '') }}/search" class="kt-search-form" style="display:flex;gap:10px;margin-bottom:24px;">
        <input type="text" name="q" value="{{ $kt->page['query'] ?? '' }}" placeholder="Search products..." class="kt-input" style="flex:1;padding:10px 14px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Search</button>
    </form>
    <div class="kt-grid">
        @forelse(($kt->page['products'] ?? []) as $item)
            <x-theme::product-card :product="$item" :symbol="$kt->store['symbol'] ?? '₹'" />
        @empty
            <p class="kt-muted">No products matched your search.</p>
        @endforelse
    </div>
</section>
@endsection
