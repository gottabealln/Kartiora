@extends('layouts.auth')

@section('title', 'Reseller Partner Portal — Kartiora')

@section('content')
    <!-- FULL-HERO INTERACTIVE FRACTAL GLASS SECTION (MATCHES MAIN LOGIN PAGE) -->
    <div class="hero-scroll-stage">
    <section class="fractal-hero-page" id="heroSection">
        <canvas id="isoCubesCanvas" class="fractal-hero-canvas" aria-hidden="true"></canvas>

        <!-- Floating White Pill Navbar -->
        <div class="container pt-3 pt-md-4 fractal-hero-layer">
            <nav class="smartb-pill-nav mx-auto d-flex justify-content-between align-items-center gap-2">
                <a href="/login" class="smartb-logo flex-shrink-0">
                    <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:32px;width:auto;display:block;">
                </a>

                <div class="d-none d-lg-flex align-items-center gap-2">
                    <a href="#reseller-plans" class="smartb-nav-link text-nowrap">Plans &amp; Margin</a>
                    <a href="#how-reselling-works" class="smartb-nav-link text-nowrap">How It Works</a>
                    <a href="/login" class="smartb-nav-link text-nowrap">Seller Login</a>
                    <a href="/superadmin/login" class="smartb-nav-link text-nowrap">Super Admin</a>
                </div>

                <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0">
                    @if($loggedInReseller)
                        <a href="/reseller/overview" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard ({{ $loggedInReseller['reseller_code'] }})
                        </a>
                        <a href="/reseller/logout" class="smartb-nav-link text-danger fw-semibold text-nowrap">Sign Out</a>
                    @else
                        <button type="button" class="smartb-nav-link border-0 bg-transparent fw-semibold text-nowrap" id="navLoginBtn">Log In</button>
                        <button type="button" class="btn btn-smartb-navy btn-sm px-3 px-sm-4 py-2 text-nowrap" id="navSignupBtn">Apply Free</button>
                    @endif
                </div>
            </nav>
        </div>

        <!-- Centered Full-Hero Split Content -->
        <main class="container my-auto py-4 py-lg-5 fractal-hero-layer" style="max-width: 1140px;">
            <div class="row g-4 g-lg-5 align-items-center">
                <!-- Left Column: Headline, Subtitle & CTAs -->
                <div class="col-lg-6">
                    <h1 class="hero-display-title mb-3">
                        Sell Smart Stores<br>Under Your<br><span class="hero-title-accent">Own Brand.</span>
                    </h1>
                    <p class="hero-subtitle mb-4">
                        Join the Kartiora Channel Partner Network for free. Set your own customer-facing prices, keep {{ (float)(100 - $sharePct) }}% of base plans plus 100% of your markup, and manage all clients from your isolated partner dashboard.
                    </p>
                    <div class="hero-cta-row">
                        <a href="#reseller-plans" class="btn btn-smartb-navy px-4 py-2">
                            <i class="bi bi-tags-fill me-1"></i>Explore Base Plans &amp; Profit
                        </a>
                        <a href="/login" class="btn-hero-secondary">
                            <i class="bi bi-shop-window me-1"></i>Seller Portal
                        </a>
                    </div>
                </div>

                <!-- Right Column: Elevated Frosted Reseller Sign In / Apply Free Card -->
                <div class="col-lg-6">
                    <div class="auth-card">
                        <div class="auth-mode-tabs">
                            <button type="button" class="auth-mode-btn {{ $mode === 'login' ? 'active' : '' }}" id="btnTabLogin">
                                Partner Sign In
                            </button>
                            <button type="button" class="auth-mode-btn {{ $mode === 'register' ? 'active' : '' }}" id="btnTabReg">
                                Apply Free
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
                        <form method="POST" action="/reseller/login" id="rsLoginForm" class="{{ $mode === 'login' ? '' : 'd-none' }}">
                            @csrf
                            <input type="hidden" name="action" value="login">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Channel Partner or Staff Email</label>
                                <input type="email" name="email" id="rsLoginEmail" class="form-control" required placeholder="partner@youragency.in">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password</label>
                                <div class="position-relative">
                                    <input type="password" name="password" id="rsLoginPass" class="form-control pe-5" required placeholder="Enter your password">
                                    <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none toggle-pass" data-target="rsLoginPass" tabindex="-1">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-smartb-navy w-100 py-2">
                                Sign In to Partner Dashboard <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                            <div class="d-flex align-items-center gap-2 my-3">
                                <hr class="flex-grow-1 m-0 opacity-25">
                                <span class="small text-muted fw-medium">or</span>
                                <hr class="flex-grow-1 m-0 opacity-25">
                            </div>
                            <a href="/auth/google?intent=reseller" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold bg-white text-dark" style="border-color:#CBD5E1;">
                                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                                    <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                                    <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                                    <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                                    <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
                                </svg>
                                <span>Continue with Google</span>
                            </a>

                            <div class="text-center mt-2">
                                <a href="/reseller/login?mode=register" class="small fw-semibold text-decoration-none" style="color:var(--smartb-orange);">
                                    <i class="bi bi-ticket-perforated me-1"></i>Have an Invite Code? Join under your partner's hierarchy →
                                </a>
                            </div>
                        </form>

                        <!-- FREE REGISTRATION FORM -->
                        <form method="POST" action="/reseller/login" id="rsRegForm" enctype="multipart/form-data" class="{{ $mode === 'register' ? '' : 'd-none' }}">
                            @csrf
                            <input type="hidden" name="action" value="register">

                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Your Full Name *</label>
                                    <input type="text" name="name" class="form-control" required placeholder="e.g. Rohan Verma">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Agency / Brand Name *</label>
                                    <input type="text" name="business_name" class="form-control" required placeholder="e.g. Apex Digital">
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Business Email *</label>
                                    <input type="email" name="email" class="form-control" required placeholder="you@agency.in">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Phone / WhatsApp</label>
                                    <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210">
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Password (6+ chars) *</label>
                                    <input type="password" name="password" class="form-control" minlength="6" required placeholder="Min 6 characters">
                                </div>
                                @php
                                    $prefillCode = strtoupper(trim((string) request('code', request('ref', ''))));
                                    $isCodeLocked = request('locked') === '1' && $prefillCode !== '';
                                @endphp
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">
                                        Invite Code
                                        @if($isCodeLocked)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size:0.65rem;"><i class="bi bi-lock-fill me-1"></i>Locked</span>
                                        @else
                                            <span class="text-muted fw-normal">(Optional)</span>
                                        @endif
                                    </label>
                                    <input type="text"
                                           name="invite_code"
                                           class="form-control font-monospace {{ $isCodeLocked ? 'bg-light text-muted' : '' }}"
                                           placeholder="e.g. KRT-XXXX-XXXX"
                                           value="{{ $prefillCode }}"
                                           @if($isCodeLocked) readonly tabindex="-1" @endif>
                                    <div class="text-muted mt-1" style="font-size:0.7rem;">
                                        @if($isCodeLocked)
                                            <i class="bi bi-shield-check text-success me-1"></i>Auto-applied from your partner invite link (cannot be changed).
                                        @else
                                            Enter an invite code to join directly under that partner's hierarchy.
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- KYC & Identity Verification -->
                            <div class="p-3 rounded-3 border bg-light mb-2">
                                <div class="fw-bold small text-dark mb-2"><i class="bi bi-person-vcard-fill text-primary me-1"></i>KYC &amp; Identity Verification</div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">PAN Card Number *</label>
                                        <input type="text" name="pan_number" class="form-control form-control-sm font-monospace text-uppercase"
                                               maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]"
                                               value="{{ old('pan_number') }}" required placeholder="e.g. ABCDE1234F">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Personal ID Type *</label>
                                        <select name="id_proof_type" class="form-control form-control-sm form-select form-select-sm" required>
                                            <option value="">Select ID Type</option>
                                            <option value="aadhaar" {{ old('id_proof_type') === 'aadhaar' ? 'selected' : '' }}>Aadhaar Card</option>
                                            <option value="driving_license" {{ old('id_proof_type') === 'driving_license' ? 'selected' : '' }}>Driving License</option>
                                            <option value="passport" {{ old('id_proof_type') === 'passport' ? 'selected' : '' }}>Passport</option>
                                            <option value="voter_id" {{ old('id_proof_type') === 'voter_id' ? 'selected' : '' }}>Voter ID</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Personal ID Number *</label>
                                        <input type="text" name="id_proof_number" class="form-control form-control-sm font-monospace"
                                               maxlength="40" value="{{ old('id_proof_number') }}" required placeholder="Enter Aadhaar / DL / Passport No">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Passport-Size Photo *</label>
                                        <input type="file" name="passport_photo" class="form-control form-control-sm"
                                               accept="image/png,image/jpeg,image/webp" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Bank Details for Commission Payouts -->
                            <div class="p-3 rounded-3 border bg-light mb-2">
                                <div class="fw-bold small text-dark mb-2"><i class="bi bi-bank2 text-primary me-1"></i>Bank Details (For Payouts)</div>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Account Holder Name *</label>
                                        <input type="text" name="bank_account_holder" class="form-control form-control-sm"
                                               value="{{ old('bank_account_holder') }}" required placeholder="Name as per bank passbook">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Bank Name *</label>
                                        <input type="text" name="bank_name" class="form-control form-control-sm"
                                               value="{{ old('bank_name') }}" required placeholder="e.g. HDFC Bank, SBI">
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">Account Number *</label>
                                        <input type="text" name="bank_account_number" class="form-control form-control-sm font-monospace"
                                               maxlength="34" value="{{ old('bank_account_number') }}" required placeholder="Bank account number">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold mb-1">IFSC Code *</label>
                                        <input type="text" name="bank_ifsc" class="form-control form-control-sm font-monospace text-uppercase"
                                               maxlength="15" value="{{ old('bank_ifsc') }}" required placeholder="e.g. HDFC0001234">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Partner Subscription Plan</label>
                                <select name="billing_cycle" class="form-control form-select">
                                    <option value="monthly">Monthly Partner Plan — ₹999 / month (Instant Activation)</option>
                                    <option value="yearly">Annual Partner Plan — ₹9,990 / year · 2 Months Free (Recommended)</option>
                                    <option value="free">Apply for Approval Only (Requires Super Admin Approval)</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-smartb-navy w-100 py-2">
                                Continue to Activation <i class="bi bi-rocket-takeoff ms-1"></i>
                            </button>
                            <div class="d-flex align-items-center gap-2 my-3">
                                <hr class="flex-grow-1 m-0 opacity-25">
                                <span class="small text-muted fw-medium">or</span>
                                <hr class="flex-grow-1 m-0 opacity-25">
                            </div>
                            <a href="/auth/google?intent=reseller" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold bg-white text-dark" style="border-color:#CBD5E1;">
                                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                                    <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
                                    <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                                    <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                                    <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
                                </svg>
                                <span>Sign up with Google</span>
                            </a>
                        </form>

                        <!-- Seller Portal Callout -->
                        <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small">
                                <div class="fw-bold text-dark"><i class="bi bi-shop-window me-1" style="color:#FF7A00;"></i>Looking for your own store?</div>
                                <div class="text-muted" style="font-size:0.75rem;">Sign in or launch a seller store</div>
                            </div>
                            <a href="/login" class="btn btn-sm rounded-pill fw-bold px-3" style="background:#EEF4FF;color:#003B95;border:1px solid #C7DAFF;">
                                Seller Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Scroll Down Cue -->
            <div class="text-center mt-4 pt-2">
                <a href="#reseller-plans" class="scroll-cue">
                    <span>Explore channel partner plans &amp; earnings</span>
                    <i class="bi bi-arrow-down"></i>
                </a>
            </div>
        </main>
    </section>
    </div>

    <!-- BELOW-THE-FOLD SHEET (GLIDES UP OVER MINIMISING HERO) -->
    <div class="below-fold-sheet">
    <!-- SECTION 1: RESELLER PLANS & COMMERCIAL SPLIT -->
    <section id="reseller-plans" class="landing-light-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="text-center mb-5">
                <div class="section-eyebrow-light mb-2">CHANNEL PARTNER PRICING &amp; EARNINGS MODEL</div>
                <h2 class="section-heading mb-2">Keep {{ (float)(100 - $sharePct) }}% of base plans + 100% of your markup</h2>
                <p class="text-muted mx-auto" style="max-width: 620px;">
                    0% sales commission on customer stores · 2 Months Free on Annual plans · Just ₹14 for 14-Day Trials.
                </p>
            </div>

            <div class="row g-4">
                @foreach($basePlans as $pKey => $bp)
                    @php
                        $exSell = $bp['base_monthly'] + ($pKey === 'ultimate' ? 500 : 300);
                        $exMath = \App\Services\ResellerHelperService::calculateCommercials($bp['base_monthly'], $exSell, $sharePct, 18);
                    @endphp
                    <div class="col-md-4">
                        <div class="step-card d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge rounded-pill px-3 py-1 fw-bold" style="background:{{ $bp['badge_bg'] }};color:{{ $bp['badge_color'] }};">{{ $bp['label'] }}</span>
                                <span class="small text-muted fw-semibold">{{ formatINR($bp['base_yearly']) }}/yr</span>
                            </div>
                            <div class="d-flex align-items-baseline gap-1 mb-2">
                                <span class="h2 fw-bold mb-0">{{ formatINR($bp['base_monthly']) }}</span>
                                <span class="text-muted small">/ mo base</span>
                            </div>
                            <p class="small text-muted mb-3">{{ $bp['limits'] }}</p>

                            <div class="p-3 rounded-4 mb-3 small mt-auto" style="background:#F7FAFF;border:1px solid #E2EAF6;">
                                <div class="fw-bold text-dark mb-1">Example Profit (Selling at {{ formatINR($exSell) }}):</div>
                                <div class="d-flex justify-content-between text-muted"><span>Kartiora {{ $sharePct }}% wallet debit:</span><strong class="text-dark">{{ formatINR($exMath['kartiora_share']) }}</strong></div>
                                <div class="d-flex justify-content-between text-success fw-semibold mt-1"><span>Your Net Profit / store:</span><strong>+{{ formatINR($exMath['reseller_total_earning']) }}</strong></div>
                            </div>

                            <button type="button" class="btn {{ $pKey === 'essential' ? 'btn-smartb-navy' : 'btn-hero-secondary' }} w-100 py-2 select-pack-cta" data-pack="{{ $pKey === 'ultimate' ? '5000' : ($pKey === 'essential' ? '2500' : '1000') }}">
                                Start Reselling {{ $bp['label'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 2: HOW RESELLING WORKS -->
    <section id="how-reselling-works" class="landing-white-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="text-center mb-5">
                <div class="section-eyebrow-light mb-2">HOW IT WORKS</div>
                <h2 class="section-heading mb-2">Launch your white-label agency in 3 simple steps</h2>
                <p class="text-muted mx-auto" style="max-width: 600px;">
                    Your own logo, favicon, theme colors, custom domain, and dedicated partner storefront portal — ready out of the box.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">01</span>
                        <h3 class="h5 fw-bold mb-2">Brand Your Portal</h3>
                        <p class="text-muted small mb-0">
                            Upload your agency logo and favicon in your Partner Console. Your portal, pricing page, and client support automatically adapt to your brand colors.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number orange">02</span>
                        <h3 class="h5 fw-bold mb-2">Set Your Own Prices</h3>
                        <p class="text-muted small mb-0">
                            Configure your own monthly and annual selling prices for Explorer, Essential, and Ultimate plans. Keep 100% of every rupee above base cost.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="step-number">03</span>
                        <h3 class="h5 fw-bold mb-2">Enroll &amp; Earn Recurring</h3>
                        <p class="text-muted small mb-0">
                            Enroll clients from your console or let them sign up on your partner portal. Storefronts provision automatically and renewals grow your monthly income.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="landing-footer py-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3" style="max-width: 1140px;">
            <div class="d-flex align-items-center gap-2">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:22px;width:auto;vertical-align:middle;">
                <span class="opacity-50">•</span>
                <span>Multi-Tenant Channel Partner Partner Network</span>
            </div>
            <div class="d-flex gap-3 flex-wrap">
                <a href="/login" class="text-decoration-none text-muted">Seller Portal</a>
                <a href="/pricing" class="text-decoration-none text-muted">Pricing</a>
                <a href="/features" class="text-decoration-none text-muted">Features</a>
                <a href="/superadmin/login" class="text-decoration-none text-muted"><i class="bi bi-shield-lock me-1"></i>Super Admin</a>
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
        const fL   = document.getElementById('rsLoginForm');
        const fR   = document.getElementById('rsRegForm');

        function switchResellerMode(mode) {
            const isReg = mode === 'register';
            btnL?.classList.toggle('active', !isReg);
            btnR?.classList.toggle('active', isReg);
            fL?.classList.toggle('d-none', isReg);
            fR?.classList.toggle('d-none', !isReg);
        }

        btnL?.addEventListener('click', () => switchResellerMode('login'));
        btnR?.addEventListener('click', () => switchResellerMode('register'));
        document.getElementById('navLoginBtn')?.addEventListener('click', () => {
            switchResellerMode('login');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        document.getElementById('navSignupBtn')?.addEventListener('click', () => {
            switchResellerMode('register');
            window.scrollTo({ top: 0, behavior: 'smooth' });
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
        document.querySelectorAll('.select-pack-cta').forEach((btn) => {
            btn.addEventListener('click', () => {
                switchResellerMode('register');
                const sel = document.getElementById('rsWalletPackSelect');
                if (sel && btn.dataset.pack) sel.value = btn.dataset.pack;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>
@endpush
