<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password â€” Kartiora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --kt-navy: #003B95; --kt-orange: #FF5A1F; --kt-bg: #F4F7FB; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--kt-bg); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .fp-card { width: 100%; max-width: 440px; background: #fff; border: 1px solid #E2E8F0; border-radius: 20px; box-shadow: 0 20px 50px rgba(15,23,42,.08); padding: 2rem; }
        .fp-steps { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; gap: .5rem; }
        .fp-step { flex: 1; text-align: center; font-size: .74rem; font-weight: 700; color: #94A3B8; padding: .4rem .5rem; border-radius: 999px; background: #F1F5F9; }
        .fp-step.active { background: #EBF2FF; color: var(--kt-navy); }
        .fp-step.done { background: #DCFCE7; color: #15803D; }
        .btn-kt-navy { background: var(--kt-navy); color: #fff; border: none; border-radius: 12px; font-weight: 700; }
        .btn-kt-navy:hover { background: #002C70; color: #fff; }
        .form-control { border-radius: 12px; padding: .65rem .9rem; }
        .otp-input { letter-spacing: .5rem; font-size: 1.35rem; font-weight: 800; text-align: center; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<div class="fp-card">
    @php
        $fpRole  = $role ?? (session('pw_reset_role') === 'buyer' ? 'buyer' : 'seller');
        $fpStore = $store ?? (string) session('pw_reset_store', '');
        $backUrl = $fpRole === 'buyer' ? ('/buyer-profile' . ($fpStore !== '' ? '?store=' . urlencode($fpStore) : '')) : '/login';
        $googleResetIntent = $fpRole === 'buyer' ? 'buyer_password_reset' : 'password_reset';
    @endphp
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="{{ $backUrl }}" class="text-decoration-none small fw-semibold text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
        <span class="fw-extrabold" style="color:var(--kt-navy);letter-spacing:-.02em;">Kartiora</span>
    </div>

    <h1 class="h4 fw-bold mb-1">Reset Your Password</h1>
    <p class="text-muted small mb-3">
        @if($step === 'email')
            Enter your registered seller email to receive a 6-digit OTP, or verify instantly with Google.
        @elseif($step === 'verify')
            Enter the 6-digit verification code sent to <strong>{{ $email }}</strong>.
        @else
            Choose a new password for <strong>{{ $email }}</strong>.
        @endif
    </p>

    <div class="fp-steps">
        <div class="fp-step {{ $step === 'email' ? 'active' : 'done' }}">1. Email</div>
        <div class="fp-step {{ $step === 'verify' ? 'active' : ($step === 'reset' ? 'done' : '') }}">2. Verify OTP</div>
        <div class="fp-step {{ $step === 'reset' ? 'active' : '' }}">3. New Password</div>
    </div>

    @if(session('status'))
        <div class="alert alert-success py-2 px-3 small rounded-3">{{ session('status') }}</div>
    @endif

    @if(session('dev_otp_code'))
        <div class="alert alert-warning py-2 px-3 small rounded-3">
            <i class="bi bi-shield-lock me-1"></i><strong>Local Dev OTP:</strong> <code class="fs-6 fw-bold">{{ session('dev_otp_code') }}</code>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    @if($step === 'email')
        <form method="POST" action="{{ route('password.send_otp') }}">
            @csrf
            <input type="hidden" name="role" value="{{ $fpRole }}">
            <input type="hidden" name="store" value="{{ $fpStore }}">
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="fpEmail">Registered {{ $fpRole === 'buyer' ? 'Buyer' : 'Seller' }} Email</label>
                <input type="email" name="email" id="fpEmail" class="form-control" required autofocus
                       placeholder="{{ $fpRole === 'buyer' ? 'you@example.com' : 'seller@yourstore.com' }}" value="{{ old('email', $email) }}">
            </div>
            <button type="submit" class="btn btn-kt-navy w-100 py-2">
                Send 6-Digit OTP <i class="bi bi-envelope-check ms-1"></i>
            </button>
        </form>

        <div class="d-flex align-items-center gap-2 my-3">
            <hr class="flex-grow-1 m-0 opacity-25">
            <span class="small text-muted fw-medium">or verify instantly</span>
            <hr class="flex-grow-1 m-0 opacity-25">
        </div>

        <a href="/auth/google?intent={{ $googleResetIntent }}{{ $fpStore !== '' ? '&store=' . urlencode($fpStore) : '' }}" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold bg-white text-dark" style="border-color:#CBD5E1;border-radius:12px;">
            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
            </svg>
            <span>Verify with Google Account</span>
        </a>
    @elseif($step === 'verify')
        <form method="POST" action="{{ route('password.verify_otp') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="fpOtp">6-Digit OTP Code</label>
                <input type="text" name="otp" id="fpOtp" class="form-control otp-input" required autofocus
                       inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000">
            </div>
            <button type="submit" class="btn btn-kt-navy w-100 py-2">
                Verify OTP <i class="bi bi-check2-circle ms-1"></i>
            </button>
        </form>
        <form method="POST" action="{{ route('password.send_otp') }}" class="mt-3 text-center">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <button type="submit" class="btn btn-link btn-sm text-decoration-none">Didn't receive the code? Resend OTP</button>
        </form>
    @else
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="fpPass">New Password</label>
                <input type="password" name="password" id="fpPass" class="form-control" required minlength="6" autofocus placeholder="Minimum 6 characters">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="fpPassConfirm">Confirm New Password</label>
                <input type="password" name="password_confirmation" id="fpPassConfirm" class="form-control" required minlength="6" placeholder="Re-enter new password">
            </div>
            <button type="submit" class="btn btn-kt-navy w-100 py-2">
                Update Password <i class="bi bi-shield-check ms-1"></i>
            </button>
        </form>
    @endif
</div>
</body>
</html>
