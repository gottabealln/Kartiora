@extends('theme::layouts.app')

@section('kt_content')
    <section class="kt-hero">
        <h1 class="kt-hero-title">{{ $kt->store['name'] }}</h1>
        <p class="kt-hero-sub">{{ $kt->store['tagline'] }}</p>
    </section>

    <section class="kt-grid">
        @foreach($kt->page['products'] ?? [] as $item)
            <x-theme::product-card :item="$item" :symbol="$kt->store['symbol'] ?? '₹'" />
        @endforeach
    </section>
@endsection
