@extends('layouts.auth')

@section('title', 'Channel Partner Portal — Kartiora')

@section('content')
    @php
        $__isPartnerHost = strtolower(request()->getHost()) === strtolower(trim((string) env('PARTNER_HOST', 'partner.kartiora.com')));
        $__partnerAuthUrl = $__isPartnerHost ? '/' : '/cptr/login';
        $__sellerLoginHref = $__isPartnerHost
            ? (rtrim((string) config('app.url', 'https://kartiora.com'), '/') . '/login')
            : '/login';
    @endphp
    <!-- FULL-HERO INTERACTIVE FRACTAL GLASS SECTION (MATCHES MAIN LOGIN PAGE) -->
    <div class="hero-scroll-stage">
        <section class="fractal-hero-page" id="heroSection">
            <canvas id="isoCubesCanvas" class="fractal-hero-canvas" aria-hidden="true"></canvas>

            <!-- Floating White Pill Navbar -->
            <div class="container pt-3 pt-md-4 fractal-hero-layer">
                <nav class="smartb-pill-nav mx-auto d-flex justify-content-between align-items-center gap-2">
                    <a href="{{ $__partnerAuthUrl }}" class="smartb-logo flex-shrink-0">
                        <img src="/assets/images/kartiora-logo.png" alt="Kartiora"
                            style="height:32px;width:auto;display:block;">
                    </a>

                    <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                        @if($loggedInReseller)
                            <a href="/cptr/overview" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard ({{ $loggedInReseller['reseller_code'] }})
                            </a>
                            <a href="/cptr/logout" class="smartb-nav-link text-danger fw-semibold text-nowrap">Sign Out</a>
                        @else
                            <button type="button" class="smartb-nav-link border-0 bg-transparent fw-semibold text-nowrap"
                                id="navLoginBtn">Partner Login</button>
                            <button type="button" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap"
                                id="navSignupBtn">Join with Code</button>
                        @endif
                    </div>
                </nav>
            </div>

            <!-- Centered Full-Hero Split Content -->
            <main class="container my-auto py-4 py-lg-5 fractal-hero-layer" style="max-width: 1140px;">
                <div class="row g-4 g-lg-5 align-items-center">
                    <!-- Left Column: Headline, Subtitle, Highlights & CTAs -->
                    <div class="col-lg-6">
                        <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:0.12em;color:#F4A878;">
                            District Channel Partner Program
                        </div>
                        <h1 class="hero-display-title mb-3">
                            Become a Kartiora<br><span class="hero-title-accent">Channel Partner.</span>
                        </h1>
                        <p class="hero-subtitle mb-3">
                            Lead a district-level network of 25 Business Associates, helping retailers, manufacturers, and
                            entrepreneurs launch their own branded online stores on Kartiora.
                        </p>

                        <div class="row g-2 mb-4 text-white small fw-semibold">
                            <div class="col-sm-6 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill" style="color:#FF7A00;"></i>
                                <span>1 Channel Partner per district</span>
                            </div>
                            <div class="col-sm-6 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill" style="color:#FF7A00;"></i>
                                <span>25 Business Associates</span>
                            </div>
                            <div class="col-sm-6 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill" style="color:#FF7A00;"></i>
                                <span>15% Channel Partner share</span>
                            </div>
                            <div class="col-sm-6 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill" style="color:#FF7A00;"></i>
                                <span>25% Business Associate share</span>
                            </div>
                        </div>

                        <div class="hero-cta-row">
                            <a href="#opportunity" class="btn btn-smartb-navy px-4 py-2">
                                <i class="bi bi-compass-fill me-1"></i>Explore the Opportunity
                            </a>
                            <a href="#structure" class="btn-hero-secondary">
                                <i class="bi bi-diagram-3 me-1"></i>District Structure
                            </a>
                        </div>
                    </div>

                    <!-- Right Column: Elevated Frosted Channel Partner Sign In / Invite-Code Onboarding Card -->
                    <div class="col-lg-6">
                        <div class="auth-card">
                            <div class="auth-mode-tabs">
                                <button type="button" class="auth-mode-btn {{ $mode === 'login' ? 'active' : '' }}"
                                    id="btnTabLogin">
                                    Partner Sign In
                                </button>
                                <button type="button" class="auth-mode-btn {{ $mode === 'register' ? 'active' : '' }}"
                                    id="btnTabReg">
                                    Join with Invite Code
                                </button>
                            </div>

                            @if($error)
                                <div class="alert alert-danger rounded-4 py-2 px-3 small border-0 mb-3">
                                    <i class="bi bi-exclamation-circle-fill me-1"></i>{{ $error }}
                                </div>
                            @endif
                            @if($info)
                                <div class="alert alert-success rounded-4 py-2 px-3 small border-0 mb-3">
                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $info }}
                                </div>
                            @endif

                            <!-- LOGIN FORM -->
                            <form method="POST" action="{{ $__partnerAuthUrl }}" id="rsLoginForm"
                                class="{{ $mode === 'login' ? '' : 'd-none' }}">
                                @csrf
                                <input type="hidden" name="action" value="login">

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Channel Partner or Staff Email</label>
                                    <input type="email" name="email" id="rsLoginEmail" class="form-control" required
                                        placeholder="partner@youragency.in">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Password</label>
                                    <div class="position-relative">
                                        <input type="password" name="password" id="rsLoginPass" class="form-control pe-5"
                                            required placeholder="Enter your password">
                                        <button type="button"
                                            class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none toggle-pass"
                                            data-target="rsLoginPass" tabindex="-1">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-smartb-navy w-100 py-2">
                                    Sign In to Partner Dashboard <i class="bi bi-arrow-right ms-1"></i>
                                </button>

                                <div class="text-center mt-3">
                                    <button type="button" id="switchToInviteLink"
                                        class="btn btn-link p-0 small fw-semibold text-decoration-none"
                                        style="color:var(--smartb-orange);">
                                        <i class="bi bi-ticket-perforated me-1"></i>Have an Invite Code? Activate your
                                        partner account →
                                    </button>
                                </div>
                            </form>

                            <!-- INVITE-CODE REGISTRATION FORM -->
                            <form method="POST" action="{{ $__partnerAuthUrl }}" id="rsRegForm"
                                class="{{ $mode === 'register' ? '' : 'd-none' }}">
                                @csrf
                                <input type="hidden" name="action" value="register">

                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Your Full Name *</label>
                                        <input type="text" name="name" class="form-control" required
                                            placeholder="e.g. Rohan Verma">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Agency / Brand Name *</label>
                                        <input type="text" name="business_name" class="form-control" required
                                            placeholder="e.g. Apex Digital">
                                    </div>
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Business Email *</label>
                                        <input type="email" name="email" class="form-control" required
                                            placeholder="you@agency.in">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Phone / WhatsApp</label>
                                        <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210">
                                    </div>
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Password (6+ chars) *</label>
                                        <input type="password" name="password" class="form-control" minlength="6" required
                                            placeholder="Min 6 characters">
                                    </div>
                                    @php
                                        $prefillCode = strtoupper(trim((string) request('code', request('ref', ''))));
                                        $isCodeLocked = request('locked') === '1' && $prefillCode !== '';
                                    @endphp
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">
                                            Invite Code *
                                            @if($isCodeLocked)
                                                <span
                                                    class="badge bg-success-subtle text-success border border-success-subtle ms-1"
                                                    style="font-size:0.65rem;"><i class="bi bi-lock-fill me-1"></i>Locked</span>
                                            @endif
                                        </label>
                                        <input type="text" name="invite_code"
                                            class="form-control font-monospace {{ $isCodeLocked ? 'bg-light text-muted' : '' }}"
                                            placeholder="e.g. KRT-XXXX-XXXX" value="{{ old('invite_code', $prefillCode) }}"
                                            required @if($isCodeLocked) readonly tabindex="-1" @endif>
                                        <div class="text-muted mt-1" style="font-size:0.7rem;">
                                            @if($isCodeLocked)
                                                <i class="bi bi-shield-check text-success me-1"></i>Auto-applied from your
                                                partner invite link.
                                            @else
                                                Enter the invite code issued by Kartiora or your upline partner.
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-smartb-navy w-100 py-2 mt-2">
                                    Join with Invite Code <i class="bi bi-arrow-right ms-1"></i>
                                </button>

                                <div class="text-center mt-2 text-muted" style="font-size:0.76rem;">
                                    Need an invite code? Contact <a href="mailto:partner@kartiora.com"
                                        class="fw-semibold text-decoration-none"
                                        style="color:#003B95;">partner@kartiora.com</a> or call <a href="tel:+919497541474"
                                        class="fw-semibold text-decoration-none" style="color:#003B95;">949 754 1474</a>.
                                </div>
                            </form>

                            <!-- Store Owner Login Link -->
                            <div
                                class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="small">
                                    <div class="fw-bold text-dark"><i class="bi bi-shop-window me-1"
                                            style="color:#FF7A00;"></i>Looking for your own store?</div>
                                    <div class="text-muted" style="font-size:0.75rem;">Sign in or launch a seller store
                                    </div>
                                </div>
                                <a href="{{ $__sellerLoginHref }}" class="btn btn-sm rounded-pill fw-bold px-3"
                                    style="background:#EEF4FF;color:#003B95;border:1px solid #C7DAFF;">
                                    Seller Login
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Scroll Down Cue -->
                <div class="text-center mt-4 pt-2">
                    <a href="#opportunity" class="scroll-cue">
                        <span>Explore the District Channel Partner Program</span>
                        <i class="bi bi-arrow-down"></i>
                    </a>
                </div>
            </main>
        </section>
    </div>

    <!-- BELOW-THE-FOLD SHEET (GLIDES UP OVER MINIMISING HERO) -->
    <div class="below-fold-sheet">

        <!-- SECTION 1: THE OPPORTUNITY -->
        <section id="opportunity" class="landing-light-section py-5">
            <div class="container py-4" style="max-width: 1140px;">
                <div class="row align-items-end mb-5 g-3">
                    <div class="col-lg-7">
                        <div class="section-eyebrow-light mb-2">THE OPPORTUNITY</div>
                        <h2 class="section-heading mb-2">Build a strong business network in your district</h2>
                        <p class="text-muted mb-0">
                            Kartiora empowers small and medium businesses to launch their own branded e-commerce websites
                            with their own domain and zero sales commission. As a District Channel Partner, you lead
                            regional adoption.
                        </p>
                    </div>
                    <div class="col-lg-5 text-lg-end">
                        <span class="badge rounded-pill px-3 py-2 fw-semibold"
                            style="background:#FFF3E8;color:#B4531A;border:1px solid #FAD6BB;">
                            <i class="bi bi-patch-check-fill me-1"></i>Invite-Only District Leadership Program
                        </span>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6 col-lg-4">
                        <div class="step-card h-100">
                            <span class="step-number">01</span>
                            <h3 class="h5 fw-bold mb-2">Business Development</h3>
                            <p class="text-muted small mb-0">
                                Lead and drive Kartiora's business growth across your assigned district through local
                                outreach, demonstrations, and SMB onboarding.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="step-card h-100">
                            <span class="step-number orange">02</span>
                            <h3 class="h5 fw-bold mb-2">Team of 25 Business Associates</h3>
                            <p class="text-muted small mb-0">
                                Recruit, manage, train, and mentor a dedicated field sales team of 25 Business Associates
                                covering every commercial pocket in your district.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <div class="step-card h-100">
                            <span class="step-number">03</span>
                            <h3 class="h5 fw-bold mb-2">Strong Customer Network</h3>
                            <p class="text-muted small mb-0">
                                Acquire, support, and expand small and medium business subscribers who run branded stores
                                under their own logo and custom domain.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-6">
                        <div class="step-card h-100">
                            <span class="step-number orange">04</span>
                            <h3 class="h5 fw-bold mb-2">Earn 15% Revenue Share</h3>
                            <p class="text-muted small mb-0">
                                Receive 15% revenue share from eligible district-wide subscription collections, including
                                renewals as per agreement terms.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-6">
                        <div class="step-card h-100">
                            <span class="step-number">05</span>
                            <h3 class="h5 fw-bold mb-2">Monitor Sales Performance</h3>
                            <p class="text-muted small mb-0">
                                Track associate onboarding, district subscriptions, and payout statements in real time
                                through your dedicated Channel Partner Console.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 2: DISTRICT BUSINESS STRUCTURE & TARGETS -->
        <section id="structure" class="landing-white-section py-5">
            <div class="container py-4" style="max-width: 1140px;">
                <div class="row g-5 align-items-start">
                    <div class="col-lg-6">
                        <div class="section-eyebrow-light mb-2">DISTRICT-LEVEL NETWORK</div>
                        <h2 class="section-heading mb-3">Clear operational &amp; sales structure</h2>
                        <p class="text-muted mb-4">
                            Every district operates as a focused, high-accountability hierarchy backed by Kartiora's
                            platform infrastructure and partner support.
                        </p>

                        <div class="d-flex flex-column gap-3">
                            <div class="p-3 rounded-4 border d-flex gap-3 align-items-start"
                                style="background:#F8FAFC;border-color:#E2E8F0 !important;">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white"
                                    style="width:40px;height:40px;background:#003B95;">01</div>
                                <div>
                                    <div class="fw-bold text-dark">Kartiora Platform</div>
                                    <div class="small text-muted">The e-commerce website builder powering every merchant's
                                        own branded storefront.</div>
                                </div>
                            </div>
                            <div class="p-3 rounded-4 border d-flex gap-3 align-items-start"
                                style="background:#FFF8F2;border-color:#FAD6BB !important;">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white"
                                    style="width:40px;height:40px;background:#FF7A00;">02</div>
                                <div>
                                    <div class="fw-bold text-dark">Channel Partner <span class="badge rounded-pill ms-1"
                                            style="background:#003B95;color:#fff;font-size:0.7rem;">1 per district</span>
                                    </div>
                                    <div class="small text-muted">Directly leads, manages, and supports district-level sales
                                        operations and 25 Business Associates.</div>
                                </div>
                            </div>
                            <div class="p-3 rounded-4 border d-flex gap-3 align-items-start"
                                style="background:#F8FAFC;border-color:#E2E8F0 !important;">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white"
                                    style="width:40px;height:40px;background:#003B95;">03</div>
                                <div>
                                    <div class="fw-bold text-dark">25 Business Associates</div>
                                    <div class="small text-muted">Field sales professionals who identify SMBs, conduct
                                        demos, and convert paid subscribers.</div>
                                </div>
                            </div>
                            <div class="p-3 rounded-4 border d-flex gap-3 align-items-start"
                                style="background:#F8FAFC;border-color:#E2E8F0 !important;">
                                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-white"
                                    style="width:40px;height:40px;background:#334155;">04</div>
                                <div>
                                    <div class="fw-bold text-dark">SMB Customers in the District</div>
                                    <div class="small text-muted">Retailers, manufacturers, and entrepreneurs operating
                                        branded Kartiora stores with local support.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="p-4 rounded-4 border" style="background:#F7FAFF;border-color:#D8E4F8 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <h3 class="h5 fw-bold mb-0 text-dark"><i class="bi bi-bar-chart-line-fill me-2"
                                        style="color:#003B95;"></i>District Sales Benchmark</h3>
                                <span class="small text-muted fw-semibold">Target Breakdown</span>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <div class="bg-white rounded-4 p-3 border h-100">
                                        <div class="small text-muted fw-semibold">Channel Partner</div>
                                        <div class="h2 fw-bold mb-0" style="color:#003B95;">1</div>
                                        <div class="text-muted" style="font-size:0.75rem;">Exclusive district lead</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-white rounded-4 p-3 border h-100">
                                        <div class="small text-muted fw-semibold">Business Associates</div>
                                        <div class="h2 fw-bold mb-0" style="color:#003B95;">25</div>
                                        <div class="text-muted" style="font-size:0.75rem;">Field sales team</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-white rounded-4 p-3 border h-100">
                                        <div class="small text-muted fw-semibold">Monthly / Associate</div>
                                        <div class="h2 fw-bold mb-0" style="color:#FF7A00;">50</div>
                                        <div class="text-muted" style="font-size:0.75rem;">600 subscriptions / yr</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-white rounded-4 p-3 border h-100">
                                        <div class="small text-muted fw-semibold">District Monthly</div>
                                        <div class="h2 fw-bold mb-0" style="color:#FF7A00;">1250</div>
                                        <div class="text-muted" style="font-size:0.75rem;">25 associates × 50 / mo</div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 rounded-4 text-white d-flex justify-content-between align-items-center"
                                style="background:#003B95;">
                                <div>
                                    <div class="small opacity-75 fw-semibold">District Annual Target</div>
                                    <div class="small opacity-75">1,250 monthly subscriptions × 12 months</div>
                                </div>
                                <div class="h2 fw-bold mb-0" style="color:#F4A878;">15,000</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 3: TRANSPARENT REVENUE SHARING -->
        <section id="revenue" class="landing-light-section py-5">
            <div class="container py-4" style="max-width: 1140px;">
                <div class="text-center mb-5">
                    <div class="section-eyebrow-light mb-2">INDEPENDENT COMMISSIONS</div>
                    <h2 class="section-heading mb-2">Transparent revenue-sharing structure</h2>
                    <p class="text-muted mx-auto" style="max-width: 640px;">
                        Both Channel Partners and Business Associates receive clear, independent allocations on eligible
                        subscription collections.
                    </p>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="p-4 p-md-5 rounded-4 text-white h-100"
                            style="background:linear-gradient(145deg,#1E40AF,#0B2160);">
                            <div class="display-3 fw-bold mb-1" style="color:#F4A878;">15%</div>
                            <div class="text-uppercase fw-bold small mb-3" style="letter-spacing:0.08em;">Channel Partner
                                Share</div>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Earn 15% on eligible
                                    subscription collections</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Calculated on
                                    district-wide subscription volume</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Includes renewals as per
                                    agreement terms</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Dedicated dashboard
                                    performance tracking</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-4 p-md-5 rounded-4 text-white h-100"
                            style="background:linear-gradient(145deg,#2563EB,#1B3A8C);">
                            <div class="display-3 fw-bold mb-1" style="color:#FFFFFF;">25%</div>
                            <div class="text-uppercase fw-bold small mb-3" style="letter-spacing:0.08em;">Business Associate
                                Share</div>
                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Earn 25% on direct
                                    customer acquisition</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Paid directly from
                                    eligible subscription collections</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Strong incentive for
                                    direct field conversions</li>
                                <li><i class="bi bi-check2-circle me-2" style="color:#F4A878;"></i>Ongoing merchant
                                    onboarding &amp; renewal support</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-4 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-3"
                    style="border-color:#FAD6BB !important;border-width:2px !important;">
                    <div style="max-width:740px;">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle-fill me-2"
                                style="color:#FF7A00;"></i>Important Operational Principle</div>
                        <div class="small text-muted">
                            These are separate allocations from eligible subscription revenue excluding GST. The Business
                            Associate's 25% is <strong>not</strong> deducted from the Channel Partner's 15%.
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 small fw-bold" style="color:#003B95;">
                        <span class="px-3 py-2 rounded-3 border bg-light">Eligible Revenue (excl. GST)</span>
                        <i class="bi bi-arrow-right"></i>
                        <span class="px-3 py-2 rounded-3" style="background:#EEF4FF;">15% Partner &amp; 25% Associate</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION 4: FIRST 90 DAYS ROADMAP -->
        <section id="roadmap" class="landing-white-section py-5">
            <div class="container py-4" style="max-width: 1140px;">
                <div class="text-center mb-5">
                    <div class="section-eyebrow-light mb-2">EXECUTION ROADMAP</div>
                    <h2 class="section-heading mb-2">Your first 90 days to build a district network</h2>
                    <p class="text-muted mx-auto" style="max-width: 600px;">
                        Grow across your district through direct visits, WhatsApp outreach, social media, referrals, local
                        trade associations, and business events.
                    </p>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="step-card h-100">
                            <span class="badge rounded-pill mb-3 px-3 py-1 fw-bold"
                                style="background:#FFF3E8;color:#B4531A;">Phase 1 · Set Up</span>
                            <h3 class="h5 fw-bold mb-2">Days 1–30</h3>
                            <p class="text-muted small mb-0">
                                Complete your Channel Partner activation, submit KYC verification, and recruit your initial
                                team of 25 Business Associates.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card h-100">
                            <span class="badge rounded-pill mb-3 px-3 py-1 fw-bold"
                                style="background:#EEF4FF;color:#003B95;">Phase 2 · Train &amp; Acquire</span>
                            <h3 class="h5 fw-bold mb-2">Days 31–45</h3>
                            <p class="text-muted small mb-0">
                                Deliver Kartiora product and sales training, run local awareness campaigns, and launch
                                structured SMB customer acquisition.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card h-100">
                            <span class="badge rounded-pill mb-3 px-3 py-1 fw-bold"
                                style="background:#ECFDF5;color:#047857;">Phase 3 · Scale</span>
                            <h3 class="h5 fw-bold mb-2">Days 46–90</h3>
                            <p class="text-muted small mb-0">
                                Monitor weekly conversion metrics, strengthen merchant onboarding, and scale district-wide
                                subscription performance.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-4 text-white d-flex flex-wrap justify-content-between align-items-center gap-3"
                    style="background:linear-gradient(90deg,#003B95,#1E40AF);">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width:48px;height:48px;background:rgba(255,255,255,0.14);">
                            <i class="bi bi-flag-fill fs-5" style="color:#F4A878;"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5"><span style="color:#F4A878;">3,750</span> new paid subscriptions</div>
                            <div class="small opacity-75">90-day district milestone with a full 25-associate network</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light rounded-pill fw-bold px-4 py-2 scroll-to-invite-cta"
                        style="color:#003B95;">
                        Activate with Invite Code <i class="bi bi-arrow-up-right ms-1"></i>
                    </button>
                </div>
            </div>
        </section>

        <!-- SECTION 5: FAQ & PARTNER CONTACT -->
        <section id="faq" class="landing-light-section py-5">
            <div class="container py-4" style="max-width: 900px;">
                <div class="text-center mb-5">
                    <div class="section-eyebrow-light mb-2">FAQ</div>
                    <h2 class="section-heading mb-2">Frequently asked questions</h2>
                </div>

                <div class="accordion d-flex flex-column gap-2" id="partnerFaq">
                    <div class="accordion-item border rounded-4 overflow-hidden bg-white">
                        <h3 class="accordion-header">
                            <button class="accordion-button fw-bold text-dark" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faq1">
                                What is the Kartiora Channel Partner Program?
                            </button>
                        </h3>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#partnerFaq">
                            <div class="accordion-body small text-muted">
                                A district-level program with one Channel Partner per district. The Channel Partner leads a
                                team of 25 Business Associates who acquire new paid subscribers among small and medium
                                businesses.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-4 overflow-hidden bg-white">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faq2">
                                How do Channel Partners sign up and log in?
                            </button>
                        </h3>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#partnerFaq">
                            <div class="accordion-body small text-muted">
                                Channel Partners are onboarded exclusively through official invite codes issued by Kartiora
                                or an authorized upline partner. Once you receive your invite code, use the <strong>Join
                                    with Invite Code</strong> tab at the top of this page to activate your account and
                                complete your KYC details.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-4 overflow-hidden bg-white">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faq3">
                                How does the revenue-sharing model work?
                            </button>
                        </h3>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#partnerFaq">
                            <div class="accordion-body small text-muted">
                                Channel Partners earn 15% of eligible subscription collections based on district-wide
                                volume. Business Associates earn 25% on their direct customer acquisition. These are
                                separate allocations from eligible subscription revenue excluding GST, so the Business
                                Associate's 25% is not deducted from the Channel Partner's 15%.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-4 overflow-hidden bg-white">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faq4">
                                Who can become a Channel Partner?
                            </button>
                        </h3>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#partnerFaq">
                            <div class="accordion-body small text-muted">
                                Entrepreneurs, business consultants, digital marketing and sales professionals, existing
                                business owners, and marketing agencies with strong local connections and the ambition to
                                lead a district network.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border rounded-4 overflow-hidden bg-white">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faq5">
                                How can I request a district invite code?
                            </button>
                        </h3>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#partnerFaq">
                            <div class="accordion-body small text-muted">
                                Reach out to the Kartiora Partner Desk at <a href="mailto:partner@kartiora.com"
                                    class="fw-semibold">partner@kartiora.com</a> or call <a href="tel:+919497541474"
                                    class="fw-semibold">949 754 1474</a> to discuss district availability and receive your
                                onboarding invite code.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="landing-footer py-4">
            <div class="container d-flex flex-wrap justify-content-center justify-content-sm-start align-items-center gap-3"
                style="max-width: 1140px;">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora"
                        style="height:22px;width:auto;vertical-align:middle;">
                    <span class="opacity-50">•</span>
                    <span>Owned by Medowa Global Ventures Pvt Ltd</span>
                </div>
            </div>
        </footer>
    </div>
@endsection

@push('scripts')
    <script src="/assets/js/iso-cubes.js?v=3"></script>
    <script>
        const btnL = document.getElementById('btnTabLogin');
        const btnR = document.getElementById('btnTabReg');
        const fL = document.getElementById('rsLoginForm');
        const fR = document.getElementById('rsRegForm');

        function switchResellerMode(mode) {
            const isReg = mode === 'register';
            btnL?.classList.toggle('active', !isReg);
            btnR?.classList.toggle('active', isReg);
            fL?.classList.toggle('d-none', isReg);
            fR?.classList.toggle('d-none', !isReg);
        }

        btnL?.addEventListener('click', () => switchResellerMode('login'));
        btnR?.addEventListener('click', () => switchResellerMode('register'));
        document.getElementById('switchToInviteLink')?.addEventListener('click', () => switchResellerMode('register'));
        document.getElementById('navLoginBtn')?.addEventListener('click', () => {
            switchResellerMode('login');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        document.getElementById('navSignupBtn')?.addEventListener('click', () => {
            switchResellerMode('register');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        document.querySelectorAll('.scroll-to-invite-cta').forEach((btn) => {
            btn.addEventListener('click', () => {
                switchResellerMode('register');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
        document.querySelectorAll('.toggle-pass').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                if (!input) return;
                const isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                btn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            });
        });
    </script>
@endpush