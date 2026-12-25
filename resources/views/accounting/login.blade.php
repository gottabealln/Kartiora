<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Kartiora Accounting â€” Staff Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="card border-0 shadow-sm rounded-4 p-4" style="max-width:420px;width:100%;">
        <div class="text-center mb-3">
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:28px;" class="mb-2">
            <h1 class="h5 fw-bold mb-0">Accounting Portal</h1>
            <p class="small text-muted">Accountant Â· Accounts Manager Â· Auditor</p>
        </div>
        @if(!empty($error))
            <div class="alert alert-danger small rounded-3 py-2">{{ $error }}</div>
        @endif
        <form method="POST" action="/accounting/login">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Staff Email</label>
                <input type="email" name="email" class="form-control" required placeholder="accountant@kartiora.com">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100 rounded-pill fw-semibold">Sign In to Accounting</button>
        </form>
        <div class="mt-3 p-2 rounded-3 bg-light small text-muted">
            <div class="fw-bold text-dark mb-1">Demo Accounts (password: <code>accounting123</code>):</div>
            <div><code>accountant@kartiora.com</code> (Accountant)</div>
            <div><code>manager@kartiora.com</code> (Accounts Manager)</div>
            <div><code>auditor@kartiora.com</code> (Auditor Â· Read-Only)</div>
        </div>
    </div>
</body>

</html>