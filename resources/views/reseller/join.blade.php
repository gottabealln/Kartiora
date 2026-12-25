<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Join Kartiora Channel Partner Network</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #F4F7FC; color: #0F172A; min-height: 100vh; display: flex; align-items: center; }
        h1 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .join-card { background: #fff; border: 1px solid #DCE5F4; border-radius: 22px; box-shadow: 0 18px 46px rgba(7,25,58,.08); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<div class="container py-4" style="max-width:480px;">
    <div class="text-center mb-3">
        <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:32px;">
    </div>
    <div class="join-card p-4 p-md-5">
        <h1 class="h4 fw-bold mb-1">Channel Partner Sign Up</h1>
        <p class="small text-muted mb-3">Enter your invite code to join the Kartiora channel partner network. Your tier is assigned automatically from your invite code.</p>

        @if(!empty($error))
            <div class="alert alert-danger py-2 px-3 small rounded-3">{{ $error }}</div>
        @endif
        @if(!empty($success))
            <div class="alert alert-success py-2 px-3 small rounded-3">{{ $success }}</div>
        @endif

        <form method="POST" action="/join">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-bold" for="inviteCode">Invite Code *</label>
                <input type="text" id="inviteCode" name="invite_code" class="form-control font-monospace text-uppercase rounded-3"
                       required maxlength="16" placeholder="e.g. K7M9P2X4Q" value="{{ old('invite_code', $prefillCode) }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold" for="rName">Full Name *</label>
                <input type="text" id="rName" name="name" class="form-control rounded-3" required value="{{ old('name') }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold" for="rBiz">Business / Agency Name</label>
                <input type="text" id="rBiz" name="business_name" class="form-control rounded-3" value="{{ old('business_name') }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold" for="rEmail">Email Address *</label>
                <input type="email" id="rEmail" name="email" class="form-control rounded-3" required value="{{ old('email') }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold" for="rPhone">Phone / WhatsApp</label>
                <input type="tel" id="rPhone" name="phone" class="form-control rounded-3" value="{{ old('phone') }}">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold" for="rPass">Password (min 6 chars) *</label>
                <input type="password" id="rPass" name="password" class="form-control rounded-3" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-bold" style="background:#003B95;border:0;">
                Create Channel Partner Account
            </button>
        </form>
        <div class="text-center small text-muted mt-3">
            Already registered? <a href="/reseller/login" class="fw-semibold text-decoration-none">Log in here</a>
        </div>
    </div>
</div>
</body>
</html>
