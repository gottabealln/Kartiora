<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Super Admin Login — Kartiora Platform</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/superadmin/assets/superadmin.css" rel="stylesheet">
</head>

<body>
    <main class="sa-login-shell">
        <div class="sa-login-card">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <a href="/login" class="sa-brand">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora"
                        style="height:36px;width:auto;display:inline-block;">
                    <span class="sa-role-badge"><i class="bi bi-shield-lock-fill"></i> Super Admin</span>
                </a>
                <a href="/login" class="text-decoration-none small fw-semibold text-muted">
                    <i class="bi bi-arrow-left"></i> Seller Portal
                </a>
            </div>

            <h1 class="h4 fw-bold mb-1">Platform Owner Sign In</h1>
            <p class="text-muted small mb-4">Manage all subscribed sellers, subdomains, pricing tiers, and feature
                access.</p>

            @if($error)
                <div class="alert alert-danger py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ $error }}</span>
                </div>
            @endif

            <form method="POST" action="/superadmin/login" novalidate>
                @csrf

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark" for="saEmail">Owner Email</label>
                    <input type="email" class="form-control rounded-3 py-2" id="saEmail" name="email" required
                        placeholder="connect@kartiora.com" value="{{ old('email', '') }}">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark" for="saPassword">Password</label>
                    <input type="password" class="form-control rounded-3 py-2" id="saPassword" name="password" required
                        placeholder="Enter Super Admin password">
                </div>

                @if(app()->environment('local'))
                <div class="sa-demo-chip mb-4">
                    <div>
                        <i class="bi bi-key-fill me-1"></i>
                        <strong>Owner:</strong> connect@kartiora.com / superadmin123
                    </div>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-0 fw-semibold"
                        id="fillOwnerBtn">
                        Fill
                    </button>
                </div>
                @endif

                <button type="submit" class="sa-btn-cobalt w-100 justify-content-center py-2.5">
                    <i class="bi bi-shield-check"></i> Open Super Admin Console
                </button>
            </form>
        </div>
    </main>

    <script>
        document.getElementById('fillOwnerBtn')?.addEventListener('click', function () {
            document.getElementById('saEmail').value = 'connect@kartiora.com';
            document.getElementById('saPassword').value = 'superadmin123';
        });
    </script>
</body>

</html>