@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:460px;margin:0 auto;">
    <h1 class="kt-section-title">Sign In</h1>
    @if(!empty($kt->page['error']))
        <p class="kt-alert">{{ $kt->page['error'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/login" class="kt-form" style="display:grid;gap:14px;">
        @csrf
        <input type="email" name="email" required placeholder="Email address" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="password" name="password" required placeholder="Password" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Sign In</button>
    </form>
    <p style="margin-top:14px;"><a href="{{ ($kt->store['base_url'] ?? '') }}/register">Create an account</a> · <a href="{{ ($kt->store['base_url'] ?? '') }}/forgot-password">Forgot password?</a></p>
</section>
@endsection
