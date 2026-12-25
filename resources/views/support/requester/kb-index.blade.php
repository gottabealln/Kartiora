<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Help Center â€” {{ $req['brand_title'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; } .sup-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }</style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $req['base_path'] }}" class="btn btn-sm btn-light border rounded-pill">â† Support Home</a>
            <span class="fw-bold">Help Center</span>
        </div>
        <a href="{{ $req['base_path'] }}/new" class="btn btn-sm btn-primary rounded-pill fw-semibold">New Ticket</a>
    </div>
</header>
<main class="container py-4" style="max-width: 900px;">
    <form method="GET" class="input-group mb-4">
        <input type="search" name="q" value="{{ $q }}" class="form-control rounded-start-pill ps-3" placeholder="Search help articlesâ€¦">
        <button class="btn btn-primary rounded-end-pill px-4" type="submit">Search</button>
    </form>
    <div class="sup-card p-4">
        @forelse($articles as $art)
            <div class="py-3 border-bottom">
                <a href="{{ $req['base_path'] }}/kb/{{ $art->slug }}" class="h6 fw-bold text-decoration-none text-primary d-block mb-1">{{ $art->title }}</a>
                <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($art->body_markdown), 160) }}</div>
            </div>
        @empty
            <div class="text-center text-muted py-4">No articles found matching your search.</div>
        @endforelse
        <div class="mt-3">{{ $articles->links() }}</div>
    </div>
</main>
</body>
</html>
