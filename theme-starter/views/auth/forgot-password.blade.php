@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:460px;margin:0 auto;">
    <h1 class="kt-section-title">Forgot Password</h1>
    @if(!empty($kt->page['flash']['msg']))
        <p class="kt-alert">{{ $kt->page['flash']['msg'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/forgot-password" class="kt-form" style="display:grid;gap:14px;">
        @csrf
        <input type="email" name="email" required placeholder="Enter your email" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Send Reset Link</button>
    </form>
</section>
@endsection
