@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">My Wishlist</h1>
    <p class="kt-muted">Products you save with the heart icon appear here.</p>
    <a href="{{ ($kt->store['base_url'] ?? '') }}/products" class="kt-btn">Browse Products</a>
</section>
@endsection
