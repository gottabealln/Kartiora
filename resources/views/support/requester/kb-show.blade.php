<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $article->title }} â€” Help Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; } .sup-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }</style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="{{ $req['base_path'] }}/kb" class="btn btn-sm btn-light border rounded-pill">â† All Articles</a>
        <a href="{{ $req['base_path'] }}/new" class="btn btn-sm btn-primary rounded-pill">Still need help? Open Ticket</a>
    </div>
</header>
<main class="container py-4" style="max-width: 820px;">
    @if(session('support_flash'))
        <div class="alert alert-success rounded-4 border-0 small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif
    <div class="sup-card p-4 p-md-5">
        <h1 class="h4 fw-bold mb-2">{{ $article->title }}</h1>
        <div class="small text-muted mb-4">Version {{ $article->version }} Â· Updated {{ $article->updated_at->format('M j, Y') }}</div>
        <div class="mb-4">{!! \App\Services\Support\SupportMarkdownService::toSafeHtml($article->body_markdown) !!}</div>
        <hr>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span class="small fw-semibold">Was this article helpful?</span>
            <div class="d-flex gap-2">
                <form method="POST" action="{{ $req['base_path'] }}/kb/{{ $article->slug }}/vote">@csrf<input type="hidden" name="helpful" value="yes"><button class="btn btn-sm btn-outline-success rounded-pill">ðŸ‘ Yes ({{ $article->helpful_yes }})</button></form>
                <form method="POST" action="{{ $req['base_path'] }}/kb/{{ $article->slug }}/vote">@csrf<input type="hidden" name="helpful" value="no"><button class="btn btn-sm btn-outline-secondary rounded-pill">ðŸ‘Ž No ({{ $article->helpful_no }})</button></form>
            </div>
        </div>
    </div>
</main>
</body>
</html>
