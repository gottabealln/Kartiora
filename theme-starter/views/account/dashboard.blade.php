@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">Welcome, {{ $kt->page['buyer']['name'] ?? 'Customer' }}</h1>
    <div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
        <a href="{{ ($kt->store['base_url'] ?? '') }}/account/orders" class="kt-btn">My Orders ({{ $kt->page['order_count'] ?? 0 }})</a>
        <a href="{{ ($kt->store['base_url'] ?? '') }}/account/profile" class="kt-btn">Profile</a>
        <a href="{{ ($kt->store['base_url'] ?? '') }}/account/addresses" class="kt-btn">Addresses</a>
        <a href="{{ ($kt->store['base_url'] ?? '') }}/account/wishlist" class="kt-btn">Wishlist</a>
        <a href="{{ ($kt->store['base_url'] ?? '') }}/logout" class="kt-btn">Sign Out</a>
    </div>
</section>
@endsection
