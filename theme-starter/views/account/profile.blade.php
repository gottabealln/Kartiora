@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:520px;margin:0 auto;">
    <h1 class="kt-section-title">My Profile</h1>
    @if(!empty($kt->page['flash']['msg']))
        <p class="kt-alert">{{ $kt->page['flash']['msg'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/account/profile" style="display:grid;gap:14px;">
        @csrf
        <input type="text" name="name" value="{{ $kt->page['buyer']['name'] ?? '' }}" required placeholder="Full Name" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="tel" name="phone" value="{{ $kt->page['buyer']['phone'] ?? '' }}" placeholder="Phone" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Save Profile</button>
    </form>
</section>
@endsection
