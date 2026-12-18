@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="text-align:center;padding:48px 16px;">
    <h1 class="kt-section-title">500 — Something Went Wrong</h1>
    <p class="kt-muted">{{ $kt->page['message'] ?? 'Please try again in a moment.' }}</p>
    <a href="{{ $kt->store['base_url'] ?? '/' }}" class="kt-btn" style="margin-top:16px;display:inline-block;">Back to Store</a>
</section>
@endsection
