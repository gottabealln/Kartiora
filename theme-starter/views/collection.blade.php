@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">{{ $kt->page['title'] ?? 'Shop Collection' }}</h1>
    <div class="kt-grid">
        @forelse(($kt->page['products'] ?? []) as $item)
            <x-theme::product-card :product="$item" :symbol="$kt->store['symbol'] ?? '₹'" />
        @empty
            <p class="kt-muted">No products found in this collection.</p>
        @endforelse
    </div>
</section>
@endsection
