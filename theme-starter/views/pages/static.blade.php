@extends('theme::layouts.app')

@section('kt_content')
<section class="kt-section" style="max-width:760px;margin:0 auto;">
    <h1 class="kt-section-title">{{ $kt->page['heading'] ?? ($kt->page['title'] ?? 'Information') }}</h1>
    <div class="kt-card" style="padding:24px;line-height:1.7;">
        <p>{{ $kt->page['body'] ?? '' }}</p>
    </div>
</section>
@endsection
