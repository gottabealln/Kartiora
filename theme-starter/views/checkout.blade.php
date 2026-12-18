@extends('theme::layouts.app')

@section('kt_content')
    <section class="kt-checkout">
        <h1 class="kt-hero-title">Checkout — {{ $kt->store['name'] }}</h1>
        <p class="kt-hero-sub">Subtotal: {{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float) ($kt->cart['subtotal'] ?? 0), 2) }}</p>
    </section>
@endsection
