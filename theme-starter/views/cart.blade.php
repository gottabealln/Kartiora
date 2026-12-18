@extends('theme::layouts.app')

@section('kt_content')
    <section class="kt-cart">
        <h1 class="kt-hero-title">Your Cart ({{ $kt->cart['count'] ?? 0 }})</h1>
        @foreach($kt->cart['items'] ?? [] as $line)
            <div class="kt-card">{{ $line['name'] }} × {{ $line['qty'] }}</div>
        @endforeach
    </section>
@endsection
