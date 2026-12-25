<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Support Staff Login â€” Kartiora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background: #0B1430; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; }</style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<div class="card border-0 shadow-lg rounded-4 p-4" style="width: 100%; max-width: 400px;">
    <div class="text-center mb-3">
        <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;">
        <h1 class="h5 fw-bold mt-3 mb-1">Support Workspace Sign In</h1>
        <div class="small text-muted">For Support Agents, Leads, and Auditors</div>
    </div>
    @if(!empty($error))
        <div class="alert alert-danger rounded-3 py-2 small border-0">{{ $error }}</div>
    @endif
    <form method="POST" action="/support-staff/login">
        @csrf
        <div class="mb-3">
            <label class="form-label small fw-semibold">Staff Email</label>
            <input type="email" name="email" class="form-control" required value="{{ old('email') }}" placeholder="agent@kartiora.com">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold py-2">Sign In</button>
    </form>
</div>
</body>
</html>
