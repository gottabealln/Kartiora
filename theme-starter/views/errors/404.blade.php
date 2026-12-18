@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="text-align:center;padding:48px 16px;">
    <h1 class="kt-section-title">404 — Page Not Found</h1>
    <p class="kt-muted">{{ $kt->page['message'] ?? 'The page you are looking for could not be found.' }}</p>
    <a href="{{ $kt->store['base_url'] ?? '/' }}" class="kt-btn" style="margin-top:16px;display:inline-block;">Back to Store</a>
</section>
@endsection
