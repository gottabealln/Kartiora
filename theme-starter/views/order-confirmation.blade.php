@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">Order Confirmed</h1>
    @if(!empty($kt->page['order']))
        <div class="kt-card" style="padding:24px;">
            <p>Thank you for shopping with <strong>{{ $kt->store['name'] ?? 'our store' }}</strong>.</p>
            <p>Order Code: <strong>{{ $kt->page['order']['order_code'] ?? '' }}</strong></p>
            <p>Total: <strong>{{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float)($kt->page['order']['total_amount'] ?? 0), 2) }}</strong></p>
            <a href="{{ ($kt->store['base_url'] ?? '') }}/track?order={{ urlencode($kt->page['order']['order_code'] ?? '') }}" class="kt-btn">Track Order</a>
        </div>
    @else
        <p class="kt-muted">Your order has been received. Check your email or order history for updates.</p>
        <a href="{{ $kt->store['base_url'] ?? '/' }}" class="kt-btn">Continue Shopping</a>
    @endif
</section>
@endsection
