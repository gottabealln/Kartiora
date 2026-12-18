@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:520px;margin:0 auto;">
    <h1 class="kt-section-title">Saved Addresses</h1>
    @if(!empty($kt->page['flash']['msg']))
        <p class="kt-alert">{{ $kt->page['flash']['msg'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/account/addresses" style="display:grid;gap:14px;">
        @csrf
        <textarea name="address" rows="4" placeholder="Enter your default shipping address" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">{{ $kt->page['address'] ?? '' }}</textarea>
        <button type="submit" class="kt-btn">Save Address</button>
    </form>
</section>
@endsection
