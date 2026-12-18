@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">My Orders</h1>
    @forelse(($kt->page['orders'] ?? []) as $ord)
        <div class="kt-card" style="padding:16px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <strong>{{ $ord['order_code'] ?? '' }}</strong>
                <div class="kt-muted">Status: {{ ucfirst($ord['status'] ?? 'pending') }}</div>
            </div>
            <div>
                <strong>{{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float)($ord['total_amount'] ?? 0), 2) }}</strong>
                <a href="{{ ($kt->store['base_url'] ?? '') }}/account/orders/{{ urlencode($ord['order_code'] ?? '') }}" class="kt-btn" style="margin-left:12px;">View</a>
            </div>
        </div>
    @empty
        <p class="kt-muted">You have not placed any orders in this store yet.</p>
    @endforelse
</section>
@endsection
