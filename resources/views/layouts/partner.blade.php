<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if (!empty($faviconUrl))
    <link rel="icon" href="{{ $faviconUrl }}">
    @else
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    @endif
    <title>@yield('title', $reseller['business_name'] . ' â€” Launch Your Online Store')</title>
    <meta name="theme-color" content="{{ $palette['primary'] }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/auth.css?v=20261204f" rel="stylesheet">
    <style>
        /* Reseller Dynamic Brand Overrides on top of auth.css */
        :root {
            --smartb-navy: {{ $palette['primary'] }};
            --smartb-orange: {{ $palette['accent'] }};
            --rp-primary: {{ $palette['primary'] }};
            --rp-primary-dark: {{ $palette['primary_dark'] }};
            --rp-primary-soft: {{ $palette['primary_soft'] }};
            --rp-accent: {{ $palette['accent'] }};
            --rp-accent-soft: {{ $palette['accent_soft'] }};
            --rp-bg: {{ $palette['bg'] }};
            --rp-ink: {{ $palette['ink'] }};
        }
        .smartb-nav-link.active {
            color: var(--smartb-navy);
            background: rgba(0, 59, 149, 0.08);
        }
        .btn-smartb-navy {
            background: linear-gradient(135deg, var(--rp-accent) 0%, var(--rp-accent) 100%);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
        }
        .btn-smartb-navy:hover {
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.28);
        }
        .btn-hero-secondary {
            color: var(--rp-primary);
            border-color: rgba(0, 0, 0, 0.14);
        }
        .btn-hero-secondary:hover {
            color: var(--rp-primary-dark);
            border-color: var(--rp-primary);
        }
        .hero-title-accent {
            color: var(--rp-accent);
        }
        .step-number {
            background: linear-gradient(135deg, var(--rp-primary), var(--rp-primary-dark));
        }
        .step-number.orange {
            background: linear-gradient(135deg, var(--rp-accent), var(--rp-accent));
        }
        .feature-icon {
            background: var(--rp-primary-soft);
            color: var(--rp-primary);
        }
        .feature-icon.orange {
            background: var(--rp-accent-soft);
            color: var(--rp-accent);
        }
        .fractal-hero-page.is-subpage {
            min-height: auto;
            padding-bottom: 2.5rem;
        }
    </style>
    @stack('styles')
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <!-- FULL-HERO INTERACTIVE FRACTAL GLASS SECTION (MATCHES MAIN LOGIN PAGE) -->
    <div class="hero-scroll-stage">
    <section class="fractal-hero-page {{ ($activePage ?? 'home') !== 'home' ? 'is-subpage' : '' }}" id="heroSection">
        <canvas id="isoCubesCanvas" class="fractal-hero-canvas" aria-hidden="true"></canvas>

        <!-- Floating White Pill Navbar -->
        <div class="container pt-3 pt-md-4 fractal-hero-layer">
            <nav class="smartb-pill-nav mx-auto d-flex justify-content-between align-items-center gap-2">
                <a href="/partner/{{ $slug }}" class="smartb-logo flex-shrink-0">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $reseller['business_name'] }}" style="height:32px;max-width:170px;object-fit:contain;display:block;">
                    @else
                        <span>{{ $reseller['business_name'] }}</span>
                    @endif
                </a>

                <div class="d-none d-lg-flex align-items-center gap-2">
                    <a href="/partner/{{ $slug }}/pricing" class="smartb-nav-link text-nowrap {{ ($activePage ?? '') === 'pricing' ? 'active' : '' }}">Plans &amp; Pricing</a>
                    <a href="/partner/{{ $slug }}/benefits" class="smartb-nav-link text-nowrap {{ ($activePage ?? '') === 'benefits' ? 'active' : '' }}">Benefits</a>
                    <a href="/reseller/client-support?code={{ urlencode($reseller['reseller_code']) }}" class="smartb-nav-link text-nowrap">Support</a>
                    @if(!empty($reseller['phone']))
                        <a href="tel:{{ $reseller['phone'] }}" class="smartb-nav-link text-nowrap"><i class="bi bi-telephone me-1"></i>{{ $reseller['phone'] }}</a>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                    @if(($activePage ?? '') === 'home')
                        <button type="button" class="smartb-nav-link border-0 bg-transparent fw-semibold text-nowrap" id="navLoginBtn">Log In</button>
                        <button type="button" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap" id="navSignupBtn">Start Store</button>
                    @else
                        <a href="/partner/{{ $slug }}?mode=login" class="smartb-nav-link fw-semibold text-nowrap">Log In</a>
                        <a href="/partner/{{ $slug }}?mode=signup" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap">Start Store</a>
                    @endif
                </div>
            </nav>

            <!-- Mobile quick links -->
            <div class="d-flex d-lg-none justify-content-center gap-2 mt-2">
                <a href="/partner/{{ $slug }}/pricing" class="badge rounded-pill text-decoration-none px-3 py-2" style="background:rgba(255,255,255,0.88);color:var(--rp-primary);">Plans &amp; Pricing</a>
                <a href="/partner/{{ $slug }}/benefits" class="badge rounded-pill text-decoration-none px-3 py-2" style="background:rgba(255,255,255,0.88);color:var(--rp-primary);">Benefits</a>
            </div>
        </div>

        @yield('hero')
    </section>
    </div>

    <!-- BELOW-THE-FOLD SHEET -->
    <div class="below-fold-sheet">
        @yield('content')

        <!-- FOOTER -->
        <footer class="landing-footer py-4">
            <div class="container" style="max-width: 1140px;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $reseller['business_name'] }}" style="height:22px;max-width:120px;object-fit:contain;vertical-align:middle;">
                        @else
                            <strong style="color:var(--rp-primary);">{{ $reseller['business_name'] }}</strong>
                        @endif
                        @if(!empty($reseller['address']))
                            <span class="opacity-50">â€¢</span>
                            <span>{{ $reseller['address'] }}</span>
                        @endif
                    </div>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="/partner/{{ $slug }}" class="text-decoration-none text-muted">Home</a>
                        <a href="/partner/{{ $slug }}/pricing" class="text-decoration-none text-muted">Plans &amp; Pricing</a>
                        <a href="/partner/{{ $slug }}/benefits" class="text-decoration-none text-muted">Benefits</a>
                        <a href="/reseller/client-support?code={{ urlencode($reseller['reseller_code']) }}" class="text-decoration-none text-muted">Client Support</a>
                    </div>
                </div>
                @if(!empty($allDemoResellers))
                    @php
                        $subSuffix = ($activePage ?? '') === 'pricing' ? '/pricing' : (($activePage ?? '') === 'benefits' ? '/benefits' : '');
                    @endphp
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top small">
                        <span class="text-muted fw-semibold">Switch Demo Partner Theme:</span>
                        @foreach($allDemoResellers as $dr)
                            @php $drSlug = \App\Services\ResellerHelperService::getSlug($dr); @endphp
                            <a href="/partner/{{ $drSlug }}{{ $subSuffix }}" class="badge rounded-pill text-decoration-none px-2.5 py-1"
                               style="background:{{ $dr['theme_primary'] }};color:#fff;font-size:0.7rem;">
                                {{ $dr['business_name'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/iso-cubes.js?v=3"></script>
    @stack('scripts')
</body>
</html>
