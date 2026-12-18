@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section">
    <h1 class="kt-section-title">Order {{ $kt->page['order']['order_code'] ?? '' }}</h1>
    <div class="kt-card" style="padding:20px;">
        <p>Status: <strong>{{ ucfirst($kt->page['order']['status'] ?? 'pending') }}</strong></p>
        <p>Total: <strong>{{ $kt->store['symbol'] ?? '₹' }}{{ number_format((float)($kt->page['order']['total_amount'] ?? 0), 2) }}</strong></p>
        <ul>
            @foreach(($kt->page['items'] ?? []) as $line)
                <li>{{ $line['product_name'] ?? 'Item' }} × {{ $line['quantity'] ?? 1 }}</li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
