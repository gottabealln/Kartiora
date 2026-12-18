@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:560px;margin:0 auto;">
    <h1 class="kt-section-title">Contact {{ $kt->store['name'] ?? 'Us' }}</h1>
    @if(!empty($kt->page['flash']['msg']))
        <p class="kt-alert">{{ $kt->page['flash']['msg'] }}</p>
    @endif
    <form method="POST" action="{{ ($kt->store['base_url'] ?? '') }}/contact" style="display:grid;gap:14px;">
        @csrf
        <input type="text" name="name" required placeholder="Your Name" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <input type="email" name="email" required placeholder="Your Email" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);">
        <textarea name="message" rows="4" required placeholder="How can we help?" class="kt-input" style="padding:12px;border-radius:8px;border:1px solid var(--kt-border,#ccc);"></textarea>
        <button type="submit" class="kt-btn">Send Message</button>
    </form>
</section>
@endsection
