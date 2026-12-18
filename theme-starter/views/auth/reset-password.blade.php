@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:460px;margin:0 auto;">
    <h1 class="kt-section-title">Reset Password</h1>
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/reset-password" class="kt-form" style="display:grid;gap:14px;">
        @csrf
        <input type="hidden" name="token" value="{{ $kt->page['token'] ?? '' }}">
        <input type="password" name="password" required minlength="6" placeholder="New password" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <button type="submit" class="kt-btn">Update Password</button>
    </form>
</section>
@endsection
