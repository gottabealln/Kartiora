@php
    $storeQuery = $storeSlug !== '' ? ('&store=' . urlencode($storeSlug)) : '';
    $baseProfileUrl = '/buyer-profile' . ($storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '');
    $viewTitles = [
        'hub'         => 'My Profile',
        'rewards'     => 'My Rewards',
        'orders'      => 'My Orders',
        'coupons'     => 'Coupons & Offers',
        'wishlist'    => 'Wishlist',
        'help'        => 'Help Centre',
        'suggestions' => 'Kartiora Suggests',
        'settings'    => 'Settings',
    ];
    $pageHeading = $buyer ? ($viewTitles[$view] ?? 'My Profile') : 'My Profile';
    $headerBackUrl = ($buyer && $view !== 'hub') ? $baseProfileUrl : $backUrl;
    $bpVendor = isset($activeVendor) && $activeVendor
        ? (is_array($activeVendor) ? $activeVendor : $activeVendor->toArray())
        : ($storeSlug !== '' ? optional(\App\Models\Vendor::where('subdomain', $storeSlug)->first())->toArray() : null);
    $bpPrimary = !empty($bpVendor['theme_primary']) ? $bpVendor['theme_primary'] : '#003B95';
    $bpAccent  = !empty($bpVendor['theme_accent']) ? $bpVendor['theme_accent'] : '#FF7A00';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="manifest" href="/manifest.php{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}">
    <meta name="theme-color" content="{{ $bpPrimary }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <title>{{ $pageHeading }} — Kartiora</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --mp-bg: #F2F3F7;
            --mp-card: #FFFFFF;
            --mp-ink: #181C2E;
            --mp-muted: #64748B;
            --mp-border: #EAEDF3;
            --mp-primary: {{ $bpPrimary }};
            --mp-accent: {{ $bpAccent }};
            --mp-green: #10B981;
            --bs-primary: {{ $bpPrimary }};
            --bs-link-color: {{ $bpPrimary }};
        }
        .nav-pills .nav-link { color: var(--mp-primary); }
        .nav-pills .nav-link.active { background-color: var(--mp-primary) !important; color: #fff !important; }
        .text-primary { color: var(--mp-primary) !important; }
        .btn-primary { background-color: var(--mp-primary) !important; border-color: var(--mp-primary) !important; }
        .btn-outline-primary { color: var(--mp-primary) !important; border-color: var(--mp-primary) !important; }
        .btn-outline-primary:hover { background-color: var(--mp-primary) !important; color: #fff !important; }
        body {
            background: var(--mp-bg);
            color: var(--mp-ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            overflow-x: clip;
            margin: 0;
        }
        h1, h2, h3, h4, h5 { font-family: 'Plus Jakarta Sans', sans-serif; }

        /* Sticky Mobile-First App Topbar */
        .mp-topbar {
            background: #FFFFFF;
            border-bottom: 1px solid var(--mp-border);
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        .mp-topbar-inner {
            max-width: 680px;
            margin: 0 auto;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .mp-back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
            color: var(--mp-ink);
            font-weight: 700;
            font-size: 1.05rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .mp-top-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            background: #F4F6FA;
            border: 1px solid #E5E9F2;
            color: var(--mp-ink);
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .mp-top-pill:hover { background: #E9EEF7; color: var(--mp-ink); }
        .mp-cash-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 6px;
            background: #D1FAE5;
            color: #059669;
            font-size: 0.78rem;
        }

        /* Main Centered Container */
        .mp-shell {
            max-width: 680px;
            margin: 0 auto;
            padding: 1rem 0.9rem 3rem;
        }

        /* Grouped Profile Cards (Myntra-style) */
        .mp-group-card {
            background: var(--mp-card);
            border: 1px solid var(--mp-border);
            border-radius: 18px;
            overflow: hidden;
            margin-bottom: 0.9rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .mp-row-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            padding: 0.95rem 1.1rem;
            text-decoration: none;
            color: var(--mp-ink);
            background: transparent;
            border: 0;
            width: 100%;
            text-align: left;
            transition: background 0.14s ease;
        }
        .mp-row-item + .mp-row-item,
        .mp-row-divider {
            border-top: 1px solid #F1F4F9;
        }
        .mp-row-item:hover { background: #FAFBFD; color: var(--mp-ink); }
        .mp-row-left {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            min-width: 0;
            font-weight: 600;
            font-size: 0.93rem;
        }
        .mp-row-left i {
            font-size: 1.12rem;
            color: #334155;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
        }
        .mp-row-chevron {
            color: #64748B;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        /* Rewards & Coupons Pill Chips */
        .mp-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
            padding: 0.15rem 1.1rem 1rem;
        }
        .mp-reward-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.48rem 0.9rem;
            border-radius: 999px;
            border: 1px solid #DDE3EE;
            background: #FFFFFF;
            color: var(--mp-ink);
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 600;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .mp-reward-chip:hover {
            border-color: var(--mp-primary);
            background: #F6F9FF;
            color: var(--mp-primary);
        }

        /* Promo Sale Banner */
        .mp-sale-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.2rem;
            border-radius: 18px;
            margin-bottom: 0.9rem;
            text-decoration: none;
            color: #FFFFFF;
            background: linear-gradient(125deg, #003B95 0%, #4F46E5 52%, #FF7A00 100%);
            box-shadow: 0 10px 26px rgba(0, 59, 149, 0.16);
        }
        .mp-sale-cta {
            background: #FACC15;
            color: #111827;
            font-weight: 800;
            font-size: 0.82rem;
            padding: 0.45rem 0.95rem;
            border-radius: 999px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Dedicated My Rewards Balance Card (Screenshot 2 Style) */
        .mp-rewards-hero {
            background: #FFFFFF;
            border: 1px solid var(--mp-border);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
            margin-bottom: 1rem;
        }
        .mp-rewards-hero-top {
            padding: 1.4rem 1.35rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .mp-rewards-amount {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2.05rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--mp-ink);
            line-height: 1.1;
        }
        .mp-redeem-btn {
            background: var(--mp-accent);
            color: #FFFFFF;
            border: 0;
            border-radius: 14px;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 0.72rem 1.6rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 18px rgba(255, 63, 108, 0.25);
            transition: filter 0.15s ease, transform 0.15s ease;
        }
        .mp-redeem-btn:hover { color: #FFFFFF; filter: brightness(1.06); transform: translateY(-1px); }
        .mp-rewards-expiry {
            padding: 0.85rem 1.35rem;
            border-top: 1px solid #F1F4F9;
            background: #FAFBFD;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.88rem;
            color: #475569;
        }

        .bp-btn-primary {
            background: var(--mp-primary);
            color: #fff;
            border: none;
            border-radius: 999px;
            font-weight: 600;
            padding: 0.55rem 1.25rem;
        }
        .bp-btn-primary:hover { filter: brightness(0.9); color: #fff; }
    </style>
</head>
<body>

    <!-- Top Navigation Bar -->
    <header class="mp-topbar">
        <div class="mp-topbar-inner">
            <a href="{{ $headerBackUrl }}" class="mp-back-link">
                <i class="bi bi-arrow-left fs-5"></i>
                <span>{{ $pageHeading }}</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                @if($buyer)
                    <a href="/buyer-profile?view=rewards{{ $storeQuery }}" class="mp-top-pill" title="Loyalty Points Balance">
                        <span class="mp-cash-icon"><i class="bi bi-cash-stack"></i></span>
                        <span>{{ formatINR($totalLoyaltyInr) }}</span>
                    </a>
                    <a href="/buyer-profile?view=help{{ $storeQuery }}" class="mp-top-pill" title="Help Centre">
                        <i class="bi bi-headset"></i>
                        <span>Help</span>
                    </a>
                @else
                    <a href="/track{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}" class="mp-top-pill">
                        <i class="bi bi-truck"></i> Track
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="mp-shell">
        @if($flash)
            <div class="alert alert-{{ $flash['type'] === 'danger' ? 'danger' : 'success' }} alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3 small">
                {{ $flash['msg'] }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($error)
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-3 small">
                <i class="bi bi-exclamation-circle-fill me-2"></i>{{ $error }}
            </div>
        @endif

        @if(!$buyer)
            <!-- BUYER LOGIN / SIGNUP -->
            <div class="mp-group-card p-4 p-md-5 mt-2">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                         style="width:54px;height:54px;background:color-mix(in srgb, var(--mp-primary) 12%, #fff);color:var(--mp-primary);font-size:1.4rem;">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-1">My Profile &amp; Loyalty Points</h1>
                    <p class="text-muted small mb-0">Sign in to view your Loyalty Points balance, orders, coupons, and saved delivery addresses.</p>
                </div>

                <ul class="nav nav-pills nav-fill bg-light p-1 rounded-pill mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link rounded-pill fw-semibold {{ $mode === 'login' ? 'active' : '' }}" id="tabBuyerLogin" type="button">Sign In</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill fw-semibold {{ $mode === 'signup' ? 'active' : '' }}" id="tabBuyerSignup" type="button">Create Profile</button>
                    </li>
                </ul>

                <!-- Login Form -->
                <form method="POST" action="{{ $baseProfileUrl }}" id="buyerLoginForm" class="{{ $mode === 'login' ? '' : 'd-none' }}">
                    @csrf
                    <input type="hidden" name="action" value="buyer_login">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" id="blEmail" class="form-control rounded-3" required placeholder="you@example.com">
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Password</label>
                            <a href="{{ route('password.request', array_filter(['role' => 'buyer', 'store' => $storeSlug ?: null])) }}" class="small text-decoration-none fw-semibold" style="color:var(--mp-primary);">Forgot password?</a>
                        </div>
                        <input type="password" name="password" id="blPass" class="form-control rounded-3" required placeholder="Enter password">
                    </div>

                    <div class="d-flex align-items-center justify-content-between rounded-3 p-2.5 px-3 mb-4 small"
                         style="background:#FFF7ED;border:1px dashed #FDBA74;color:#9A3412;">
                        <span><strong>Demo Buyer:</strong> buyer@smartb.com / buyer123</span>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-0 fw-semibold" id="fillDemoBuyer">Fill</button>
                    </div>

                    <button type="submit" class="bp-btn-primary w-100 py-2">Sign In to My Profile</button>
                    <div class="d-flex align-items-center gap-2 my-3">
                        <hr class="flex-grow-1 m-0 opacity-25">
                        <span class="small text-muted fw-medium">or</span>
                        <hr class="flex-grow-1 m-0 opacity-25">
                    </div>
                    <a href="/auth/google?intent=buyer{{ $storeSlug !== '' ? '&store=' . urlencode($storeSlug) : '' }}"
                       class="btn btn-outline-secondary w-100 py-2 rounded-pill d-flex align-items-center justify-content-center gap-2 fw-semibold bg-white text-dark" style="border-color:#CBD5E1;">
                        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                            <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </a>
                </form>

                <!-- Signup Form -->
                <form method="POST" action="{{ $baseProfileUrl }}" id="buyerSignupForm" class="{{ $mode === 'signup' ? '' : 'd-none' }}">
                    @csrf
                    <input type="hidden" name="action" value="buyer_signup">

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="name" class="form-control rounded-3" required placeholder="Aarav Menon">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone *</label>
                            <input type="tel" name="phone" class="form-control rounded-3" required placeholder="+91 98450 22334">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Email *</label>
                            <input type="email" name="email" class="form-control rounded-3" required placeholder="you@example.com">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Password *</label>
                            <input type="password" name="password" class="form-control rounded-3" required minlength="6" placeholder="Min 6 chars">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Street Address</label>
                        <input type="text" name="address_line" class="form-control rounded-3" placeholder="Flat / House No, Street, Area">
                    </div>
                    <div class="row g-2 mb-4">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" class="form-control rounded-3" placeholder="Bengaluru">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">State</label>
                            <input type="text" name="state" class="form-control rounded-3" placeholder="Karnataka">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Pincode</label>
                            <input type="text" name="pincode" class="form-control rounded-3" placeholder="560038">
                        </div>
                    </div>
                    <button type="submit" class="bp-btn-primary w-100 py-2">Create Buyer Profile</button>
                    <div class="d-flex align-items-center gap-2 my-3">
                        <hr class="flex-grow-1 m-0 opacity-25">
                        <span class="small text-muted fw-medium">or</span>
                        <hr class="flex-grow-1 m-0 opacity-25">
                    </div>
                    <a href="/auth/google?intent=buyer{{ $storeSlug !== '' ? '&store=' . urlencode($storeSlug) : '' }}"
                       class="btn btn-outline-secondary w-100 py-2 rounded-pill d-flex align-items-center justify-content-center gap-2 fw-semibold bg-white text-dark" style="border-color:#CBD5E1;">
                        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                            <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                            <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
                        </svg>
                        <span>Sign up with Google</span>
                    </a>
                </form>
            </div>

        @elseif($view === 'rewards')
            <!-- =========================================================
                 MY REWARDS / LOYALTY POINTS INTERFACE (SCREENSHOT 2 STYLE)
                 ========================================================= -->
            <div class="mp-rewards-hero">
                <div class="mp-rewards-hero-top">
                    <div>
                        <div class="text-muted fw-semibold d-flex align-items-center gap-1 mb-1" style="font-size:0.95rem;">
                            <span>Loyalty Points Balance</span>
                            <i class="bi bi-chevron-right small"></i>
                        </div>
                        <div class="mp-rewards-amount">{{ formatINR($totalLoyaltyInr) }}</div>
                        <div class="text-muted small mt-1 fw-semibold">{{ number_format($totalLoyaltyPoints) }} pts across {{ count($loyaltyBalances) }} {{ count($loyaltyBalances) === 1 ? 'store' : 'stores' }}</div>
                    </div>
                    <a href="{{ $backUrl }}" class="mp-redeem-btn">Redeem</a>
                </div>
                <div class="mp-rewards-expiry">
                    <span class="mp-cash-icon" style="width:28px;height:28px;font-size:0.95rem;"><i class="bi bi-cash-stack"></i></span>
                    @if($totalLoyaltyPoints > 0)
                        <span><strong style="color:var(--mp-accent);">{{ formatINR($expiringInr) }}</strong> Loyalty Points ({{ $expiringPoints }} pts) expiring soon · Apply directly at checkout</span>
                    @else
                        <span>Place an order on any Kartiora store to start earning Loyalty Points automatically!</span>
                    @endif
                </div>
            </div>

            <!-- Store-wise Loyalty Wallets -->
            <div class="mp-group-card">
                <div class="px-3 pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small text-uppercase text-muted" style="letter-spacing:0.05em;">Store Loyalty Wallets</span>
                    <span class="small text-muted">{{ count($loyaltyBalances) }} active</span>
                </div>
                @if(empty($loyaltyBalances))
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-coin fs-2 d-block mb-2 opacity-50"></i>
                        No store loyalty points yet. Shop at any store to earn instant rewards!
                    </div>
                @else
                    @foreach($loyaltyBalances as $lb)
                        <div class="mp-row-item mp-row-divider">
                            <div class="d-flex align-items-center gap-3 min-w-0">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-bold flex-shrink-0"
                                     style="width:40px;height:40px;background:{{ $lb['theme_primary'] }};font-size:0.85rem;">
                                    {{ makeInitials($lb['store_name']) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold small text-truncate">{{ $lb['program_name'] }}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        {{ $lb['store_name'] }} · Earn {{ $lb['points_per_100'] }} pts / ₹100 · Min redeem {{ $lb['min_redeem'] }} pts
                                    </div>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold text-success">{{ formatINR($lb['inr_value']) }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $lb['points_balance'] }} pts</div>
                                @if($lb['store_slug'])
                                    <a href="/store/{{ urlencode($lb['store_slug']) }}" class="small fw-semibold text-decoration-none" style="color:var(--mp-primary);font-size:0.74rem;">Use →</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Points Activity Ledger -->
            <div class="mp-group-card">
                <div class="px-3 pt-3 pb-2 fw-bold small text-uppercase text-muted" style="letter-spacing:0.05em;">Points Activity History</div>
                @if(empty($loyaltyTxns))
                    <div class="p-4 text-center text-muted small">No loyalty point transactions recorded yet.</div>
                @else
                    @foreach($loyaltyTxns as $tx)
                        @php $isRedeem = (($tx['txn_type'] ?? '') === 'redeem'); @endphp
                        <div class="mp-row-item mp-row-divider">
                            <div class="min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $tx['note'] ?: ucfirst($tx['txn_type'] ?? 'earn') . ' points' }}</div>
                                <div class="text-muted" style="font-size:0.74rem;">
                                    {{ $tx['store_name'] ?? 'Store' }}
                                    @if(!empty($tx['order_code'])) · <span class="font-monospace">{{ $tx['order_code'] }}</span>@endif
                                    @if(!empty($tx['created_at'])) · {{ date('d M Y', strtotime($tx['created_at'])) }}@endif
                                </div>
                            </div>
                            <span class="fw-bold small flex-shrink-0 {{ $isRedeem ? 'text-danger' : 'text-success' }}">
                                {{ $isRedeem ? '-' : '+' }}{{ (int)$tx['points'] }} pts
                            </span>
                        </div>
                    @endforeach
                @endif
            </div>

        @elseif($view === 'orders')
            <!-- MY ORDERS VIEW -->
            @if(empty($buyerOrders))
                <div class="mp-group-card p-5 text-center">
                    <i class="bi bi-box-seam fs-1 text-muted d-block mb-2 opacity-50"></i>
                    <div class="fw-bold mb-1">No orders placed yet</div>
                    <p class="text-muted small mb-3">Orders you place while signed in will appear here with live tracking.</p>
                    <a href="{{ $backUrl }}" class="bp-btn-primary text-decoration-none d-inline-block">Start Shopping</a>
                </div>
            @else
                @foreach($buyerOrders as $ord)
                    <div class="mp-group-card p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-2 mb-2 border-bottom">
                            <div>
                                <span class="fw-bold font-monospace small">{{ $ord['order_code'] }}</span>
                                <span class="text-muted small ms-2">{{ $ord['store_name'] }}</span>
                            </div>
                            <span class="badge rounded-pill {{ $ord['status'] === 'delivered' ? 'bg-success-subtle text-success' : ($ord['status'] === 'cancelled' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary') }}">
                                {{ ucfirst($ord['status']) }}
                            </span>
                        </div>
                        @foreach($ord['items'] as $it)
                            <div class="d-flex justify-content-between align-items-center small py-1">
                                <span class="text-truncate">{{ $it['product_name'] }} × {{ (int)$it['quantity'] }}</span>
                                <span class="fw-semibold">{{ formatINR((float)$it['unit_price'] * (int)$it['quantity']) }}</span>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top small">
                            <span class="text-muted">{{ !empty($ord['created_at']) ? date('d M Y', strtotime($ord['created_at'])) : '' }} · {{ $ord['payment_method'] }}</span>
                            <div class="d-flex align-items-center gap-2">
                                <strong>{{ formatINR((float)$ord['total_amount']) }}</strong>
                                <a href="/track?order={{ urlencode($ord['order_code']) }}&store={{ urlencode($ord['store_slug']) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0" style="font-size:0.75rem;">Track</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        @elseif($view === 'coupons')
            <!-- COUPONS & OFFERS VIEW -->
            <div class="mp-group-card">
                <div class="px-3 pt-3 pb-2 fw-bold small text-uppercase text-muted" style="letter-spacing:0.05em;">Available Coupons</div>
                @if(empty($activeCoupons))
                    <div class="p-4 text-center text-muted small">No active coupons available right now. Check back soon!</div>
                @else
                    @foreach($activeCoupons as $cp)
                        <div class="mp-row-item mp-row-divider">
                            <div>
                                <div class="fw-bold small">{{ $cp['title'] }}</div>
                                <div class="text-muted" style="font-size:0.75rem;">
                                    Code: <strong class="font-monospace text-dark">{{ $cp['code'] }}</strong>
                                    @if(!empty($cp['expires_at'])) · Valid till {{ date('d M Y', strtotime($cp['expires_at'])) }}@endif
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                                    onclick="navigator.clipboard?.writeText('{{ $cp['code'] }}'); this.textContent='Copied!';">Copy</button>
                        </div>
                    @endforeach
                @endif
            </div>

        @elseif($view === 'wishlist')
            <!-- WISHLIST VIEW -->
            <div id="bpWishlistGrid" class="row g-3 mb-3 d-none"></div>
            <div id="bpWishlistEmpty" class="mp-group-card p-5 text-center">
                <i class="bi bi-heart fs-1 text-danger d-block mb-2 opacity-75"></i>
                <div class="fw-bold mb-1">Your Wishlist is Empty</div>
                <p class="text-muted small mb-3">Tap the heart icon on any product while browsing to save it here.</p>
                <a href="{{ $backUrl }}" class="bp-btn-primary text-decoration-none d-inline-block">Explore Products</a>
            </div>
            <script>
                (() => {
                    const slug = @json($storeSlug ?: 'default');
                    const wishKey = 'kartiora_wishlist_' + slug;
                    const catalog = @json($storeProducts ?? []);
                    const byId = new Map(catalog.map(p => [Number(p.id), p]));
                    const grid = document.getElementById('bpWishlistGrid');
                    const empty = document.getElementById('bpWishlistEmpty');

                    function renderWishlist() {
                        let ids = [];
                        try { ids = JSON.parse(localStorage.getItem(wishKey) || '[]'); } catch (e) {}
                        const items = Array.isArray(ids) ? ids.map(Number).filter(id => byId.has(id)).map(id => byId.get(id)) : [];
                        if (!items.length) {
                            grid.classList.add('d-none');
                            empty.classList.remove('d-none');
                            return;
                        }
                        empty.classList.add('d-none');
                        grid.classList.remove('d-none');
                        grid.innerHTML = items.map(p => `
                            <div class="col-6 col-md-4">
                                <div class="bg-white border rounded-4 p-2 h-100 d-flex flex-column shadow-sm position-relative">
                                    <button type="button" class="btn btn-sm btn-light rounded-circle position-absolute top-0 end-0 m-2 text-danger border"
                                            data-remove-wish="${p.id}" title="Remove from wishlist" style="width:30px;height:30px;padding:0;">
                                        <i class="bi bi-heart-fill"></i>
                                    </button>
                                    <a href="${p.url}" class="d-block rounded-3 overflow-hidden mb-2" style="aspect-ratio:1;background:#F8FAFC;">
                                        <img src="${p.image}" alt="" style="width:100%;height:100%;object-fit:cover;">
                                    </a>
                                    <a href="${p.url}" class="text-decoration-none text-dark fw-bold small text-truncate mb-1">${p.name}</a>
                                    <div class="fw-bold small text-primary mb-2">₹${Number(p.price).toLocaleString('en-IN')}</div>
                                    <a href="${p.url}" class="btn btn-sm btn-outline-primary rounded-pill mt-auto fw-semibold">View Product</a>
                                </div>
                            </div>
                        `).join('');
                        grid.querySelectorAll('[data-remove-wish]').forEach(btn => {
                            btn.addEventListener('click', () => {
                                const rid = Number(btn.dataset.removeWish);
                                const next = ids.map(Number).filter(x => x !== rid);
                                localStorage.setItem(wishKey, JSON.stringify(next));
                                renderWishlist();
                            });
                        });
                    }
                    renderWishlist();
                })();
            </script>

        @elseif($view === 'suggestions')
            <!-- KARTIORA SUGGESTS VIEW -->
            <div class="mp-group-card">
                <div class="px-3 pt-3 pb-2 fw-bold small text-uppercase text-muted" style="letter-spacing:0.05em;">Recommended Stores</div>
                @foreach($suggestedStores as $st)
                    <a href="/store/{{ urlencode($st['subdomain']) }}" class="mp-row-item mp-row-divider">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-3 text-white fw-bold flex-shrink-0"
                                 style="width:40px;height:40px;background:{{ $st['theme_primary'] ?: '#003B95' }};font-size:0.85rem;">
                                {{ $st['logo_initials'] ?: makeInitials($st['name']) }}
                            </div>
                            <div class="min-w-0">
                                <div class="fw-bold small text-truncate">{{ $st['name'] }}</div>
                                <div class="text-muted text-truncate" style="font-size:0.75rem;">{{ $st['business_type'] }} · ★ {{ $st['rating'] }}</div>
                            </div>
                        </div>
                        <i class="bi bi-chevron-right mp-row-chevron"></i>
                    </a>
                @endforeach
            </div>

        @elseif($view === 'help')
            <!-- HELP CENTRE VIEW -->
            <div class="mp-group-card p-4">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-headset text-primary me-1"></i>Need help with an order or Loyalty Points?</h2>
                <p class="small text-muted mb-3">Track any order live, check your Loyalty Points balance, or reach out directly to the store via WhatsApp on their storefront.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/track{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">Track an Order</a>
                    <a href="/buyer-profile?view=rewards{{ $storeQuery }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">Check Loyalty Points</a>
                    <a href="{{ $backUrl }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">Back to Store</a>
                </div>
            </div>

        @elseif($view === 'settings')
            <!-- SETTINGS VIEW -->
            <div class="mp-group-card mb-3">
                <div class="mp-row-item">
                    <div class="mp-row-left">
                        <i class="bi bi-download text-primary"></i>
                        <div>
                            <div class="fw-semibold">Install App</div>
                            <div class="text-muted" style="font-size:0.74rem;">Add this store to your home screen for faster access</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" id="bpInstallAppBtn" data-pwa-install>
                        Install
                    </button>
                </div>

                <div class="mp-row-item">
                    <div class="mp-row-left">
                        <i class="bi bi-bell text-primary"></i>
                        <div>
                            <div class="fw-semibold">Allow App Notifications</div>
                            <div class="text-muted" style="font-size:0.74rem;" id="bpNotifHint">Order updates, return status &amp; loyalty alerts</div>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="bpAllowNotifSwitch" style="width:2.6em;height:1.35em;cursor:pointer;">
                    </div>
                </div>
            </div>

            <div class="mp-group-card">
                <a href="/buyer-profile?logout=1{{ $storeQuery }}" class="mp-row-item text-danger">
                    <div class="mp-row-left text-danger"><i class="bi bi-box-arrow-right text-danger"></i><span>Sign Out ({{ $buyer['email'] }})</span></div>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
            </div>

        @else
            <!-- =========================================================
                 MY PROFILE HUB (SCREENSHOT 1 — MYNTRA-STYLE GROUPED CARDS)
                 ========================================================= -->
            <!-- Group 1: Shopping Shortcuts -->
            <div class="mp-group-card">
                <a href="/buyer-profile?view=orders{{ $storeQuery }}" class="mp-row-item">
                    <span class="mp-row-left">
                        <i class="bi bi-box-seam"></i>
                        <span>My Orders</span>
                        @if(count($buyerOrders) > 0)
                            <span class="badge rounded-pill bg-light text-dark border" style="font-size:0.72rem;">{{ count($buyerOrders) }}</span>
                        @endif
                    </span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
                <a href="/buyer-profile?view=wishlist{{ $storeQuery }}" class="mp-row-item">
                    <span class="mp-row-left"><i class="bi bi-heart"></i><span>Wishlist</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
                <a href="/track{{ $storeSlug !== '' ? '?store=' . urlencode($storeSlug) : '' }}" class="mp-row-item">
                    <span class="mp-row-left"><i class="bi bi-truck"></i><span>Track My Order</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
            </div>

            <!-- Group 2: Rewards & Coupons (with Loyalty Points Pill!) -->
            <div class="mp-group-card">
                <div class="mp-row-item" style="cursor:default;">
                    <span class="mp-row-left"><i class="bi bi-percent"></i><span>Rewards &amp; Coupons</span></span>
                </div>
                <div class="mp-chip-row">
                    <a href="/buyer-profile?view=rewards{{ $storeQuery }}" class="mp-reward-chip">
                        <span class="mp-cash-icon"><i class="bi bi-cash-stack"></i></span>
                        <span>Loyalty Points ({{ formatINR($totalLoyaltyInr) }})</span>
                        <i class="bi bi-chevron-right small text-muted"></i>
                    </a>
                    <a href="/buyer-profile?view=coupons{{ $storeQuery }}" class="mp-reward-chip">
                        <i class="bi bi-ticket-perforated text-primary"></i>
                        <span>Coupons</span>
                        <i class="bi bi-chevron-right small text-muted"></i>
                    </a>
                    <a href="/buyer-profile?view=rewards{{ $storeQuery }}" class="mp-reward-chip">
                        <i class="bi bi-trophy text-warning"></i>
                        <span>My Prizes</span>
                        <i class="bi bi-chevron-right small text-muted"></i>
                    </a>
                </div>
                <a href="/buyer-profile?view=rewards{{ $storeQuery }}" class="mp-row-item mp-row-divider">
                    <span class="mp-row-left"><i class="bi bi-gift"></i><span>Gift Cards &amp; Store Credit</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
            </div>

            <!-- Group 3: Collapsible Payments & Account/Address -->
            <div class="mp-group-card">
                <button type="button" class="mp-row-item" data-bs-toggle="collapse" data-bs-target="#mpPaymentsCollapse" aria-expanded="false">
                    <span class="mp-row-left"><i class="bi bi-wallet2"></i><span>Payments &amp; Currencies</span></span>
                    <i class="bi bi-chevron-down mp-row-chevron"></i>
                </button>
                <div class="collapse" id="mpPaymentsCollapse">
                    <div class="px-3 pb-3 pt-1 small text-muted border-top">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Default Currency</span><strong class="text-dark">INR (₹)</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span>Supported Methods</span><strong class="text-dark">UPI · Cards · COD · Loyalty Points</strong>
                        </div>
                    </div>
                </div>

                <button type="button" class="mp-row-item mp-row-divider" data-bs-toggle="collapse" data-bs-target="#mpAddressCollapse" aria-expanded="false">
                    <span class="mp-row-left"><i class="bi bi-person"></i><span>Manage Account &amp; Address</span></span>
                    <i class="bi bi-chevron-down mp-row-chevron"></i>
                </button>
                <div class="collapse" id="mpAddressCollapse">
                    <form method="POST" action="{{ $baseProfileUrl }}" class="p-3 border-top bg-light">
                        @csrf
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Full Name *</label>
                                <input type="text" name="name" class="form-control form-control-sm rounded-3" required value="{{ $buyer['name'] }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Phone</label>
                                <input type="tel" name="phone" class="form-control form-control-sm rounded-3" value="{{ $buyer['phone'] ?? '' }}">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Street Address</label>
                            <input type="text" name="address_line" class="form-control form-control-sm rounded-3" value="{{ $buyer['address_line'] ?? '' }}" placeholder="Flat / Street / Area">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">City</label>
                                <input type="text" name="city" class="form-control form-control-sm rounded-3" value="{{ $buyer['city'] ?? '' }}">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">State</label>
                                <input type="text" name="state" class="form-control form-control-sm rounded-3" value="{{ $buyer['state'] ?? '' }}">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Pincode</label>
                                <input type="text" name="pincode" class="form-control form-control-sm rounded-3" value="{{ $buyer['pincode'] ?? '' }}">
                            </div>
                        </div>
                        <button type="submit" class="bp-btn-primary btn-sm w-100 py-2">Save Account &amp; Address</button>
                    </form>
                </div>
            </div>

            <!-- Promotional Sale Banner -->
            <a href="{{ $backUrl }}" class="mp-sale-banner">
                <div>
                    <div class="text-uppercase fw-bold" style="font-size:0.7rem;letter-spacing:0.08em;opacity:0.85;">Rewards &amp; Offers Live</div>
                    <div class="fw-bold fs-5" style="line-height:1.15;">Earn &amp; Redeem Loyalty Points</div>
                </div>
                <span class="mp-sale-cta">Shop Now <i class="bi bi-arrow-right-circle-fill"></i></span>
            </a>

            <!-- Group 4: Support, Suggestions & Settings -->
            <div class="mp-group-card">
                <a href="/buyer-profile?view=help{{ $storeQuery }}" class="mp-row-item">
                    <span class="mp-row-left"><i class="bi bi-headset"></i><span>Help Centre</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
                <a href="/buyer-profile?view=suggestions{{ $storeQuery }}" class="mp-row-item">
                    <span class="mp-row-left"><i class="bi bi-stars"></i><span>Kartiora Suggests</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
                <a href="/buyer-profile?view=settings{{ $storeQuery }}" class="mp-row-item">
                    <span class="mp-row-left"><i class="bi bi-gear"></i><span>Settings</span></span>
                    <i class="bi bi-chevron-right mp-row-chevron"></i>
                </a>
            </div>
        @endif
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/pwa-install.js"></script>
    <script>
        const tL = document.getElementById('tabBuyerLogin');
        const tS = document.getElementById('tabBuyerSignup');
        const fL = document.getElementById('buyerLoginForm');
        const fS = document.getElementById('buyerSignupForm');
        tL?.addEventListener('click', () => { tL.classList.add('active'); tS.classList.remove('active'); fL.classList.remove('d-none'); fS.classList.add('d-none'); });
        tS?.addEventListener('click', () => { tS.classList.add('active'); tL.classList.remove('active'); fS.classList.remove('d-none'); fL.classList.add('d-none'); });
        document.getElementById('fillDemoBuyer')?.addEventListener('click', () => {
            document.getElementById('blEmail').value = 'buyer@smartb.com';
            document.getElementById('blPass').value  = 'buyer123';
        });

        // Settings tab: Allow App Notifications toggle
        const notifSwitch = document.getElementById('bpAllowNotifSwitch');
        const notifHint   = document.getElementById('bpNotifHint');
        if (notifSwitch) {
            const prefKey = 'kartiora_buyer_notifs';
            const supported = ('Notification' in window);
            if (!supported) {
                notifSwitch.disabled = true;
                if (notifHint) notifHint.textContent = 'Browser notifications are not supported on this device.';
            } else {
                const granted = Notification.permission === 'granted' && localStorage.getItem(prefKey) !== 'off';
                notifSwitch.checked = granted;
                if (Notification.permission === 'denied' && notifHint) {
                    notifHint.textContent = 'Blocked in browser settings — allow notifications in site settings.';
                }
                notifSwitch.addEventListener('change', async () => {
                    if (notifSwitch.checked) {
                        const perm = await Notification.requestPermission();
                        if (perm === 'granted') {
                            localStorage.setItem(prefKey, 'on');
                            if (notifHint) notifHint.textContent = 'Notifications enabled for order & return alerts.';
                        } else {
                            notifSwitch.checked = false;
                            localStorage.setItem(prefKey, 'off');
                            if (notifHint) notifHint.textContent = 'Permission not granted. Enable in browser site settings.';
                        }
                    } else {
                        localStorage.setItem(prefKey, 'off');
                        if (notifHint) notifHint.textContent = 'App notifications paused.';
                    }
                });
            }
        }
    </script>
</body>
</html>
