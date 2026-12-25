<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $title }} â€” Kartiora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F7FC; color: #0F172A; }
        h1, h2 { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <header class="bg-white border-bottom py-3">
        <div class="container d-flex align-items-center justify-content-between" style="max-width:860px;">
            <a href="/login" class="text-decoration-none d-inline-flex align-items-center gap-2">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:28px;">
            </a>
            <a href="/login" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">Back to Home</a>
        </div>
    </header>
    <main class="container py-5" style="max-width:860px;">
        <div class="bg-white border rounded-4 p-4 p-md-5 shadow-sm">
            <h1 class="h3 fw-bold mb-2">{{ $title }}</h1>
            <p class="text-muted small mb-4">Last updated: {{ date('F j, Y') }}</p>
            @foreach($sections as $sec)
                <h2 class="h6 fw-bold mt-4 mb-2">{{ $sec['heading'] }}</h2>
                <p class="small text-secondary mb-0" style="line-height:1.7;">{{ $sec['body'] }}</p>
            @endforeach
        </div>
    </main>
</body>
</html>
