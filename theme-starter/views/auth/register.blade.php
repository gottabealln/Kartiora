@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:460px;margin:0 auto;">
    <h1 class="kt-section-title">Create Account</h1>
    @if(!empty($kt->page['error']))
        <p class="kt-alert">{{ $kt->page['error'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/register" class="kt-form" style="display:grid;gap:14px;">
        @csrf
        <input type="text" name="name" required placeholder="Full Name" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="email" name="email" required placeholder="Email address" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="tel" name="phone" placeholder="Phone number" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="password" name="password" required minlength="6" placeholder="Password (min 6 chars)" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Create Account</button>
    </form>
    <p style="margin-top:14px;">Already have an account? <a href="{{ ($kt->store['base_url'] ?? '') }}/login">Sign in</a></p>
</section>
@endsection
