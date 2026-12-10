@extends('layouts.partner')

@section('title', $reseller['business_name'] . ' — Launch Your Online Store')

@section('hero')
    <!-- Centered Full-Hero Split Content (Pixel-Matched to Main Login Page) -->
    <main class="container my-auto py-4 py-lg-5 fractal-hero-layer" style="max-width: 1140px;">
        <div class="row g-4 g-lg-5 align-items-center">
            <!-- Left Column: Headline, Subtitle & CTAs -->
            <div class="col-lg-6">
                <h1 class="hero-display-title mb-3">
                    Your Brand.<br>Your Smart Store.<br><span class="hero-title-accent">Built to Sell.</span>
                </h1>
                <p class="hero-subtitle mb-4">
                    Launch your own custom-domain eCommerce store with <strong>{{ $reseller['business_name'] }}</strong>. Keep 100% of your sales with 0% commission and manage products, orders, and loyalty rewards effortlessly.
                </p>
                <div class="hero-cta-row">
                    <a href="/partner/{{ $slug }}/pricing" class="btn btn-smartb-navy px-4 py-2">
                        <i class="bi bi-tags-fill me-1"></i>Explore Plans &amp; Pricing
                    </a>
                    <a href="/partner/{{ $slug }}/benefits" class="btn-hero-secondary">
                        <i class="bi bi-stars me-1"></i>See Benefits
                    </a>
                    <a href="/reseller/client-support?code={{ urlencode($reseller['reseller_code']) }}" class="btn-hero-secondary">
                        <i class="bi bi-chat-dots-fill me-1"></i>Client Support
                    </a>
                </div>
            </div>

            <!-- Right Column: Elevated Frosted White Login / Create Store Card -->
            <div class="col-lg-6">
                <div class="auth-card">
                    <div class="auth-mode-tabs">
                        <button type="button" class="auth-mode-btn {{ $mode === 'login' ? 'active' : '' }}" id="rpTabLogin">
                            Store Log In
                        </button>
                        <button type="button" class="auth-mode-btn {{ $mode === 'signup' ? 'active' : '' }}" id="rpTabSignup">
                            Create Your Store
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
                    <form method="POST" action="/partner/{{ $slug }}" id="rpLoginForm" class="{{ $mode === 'login' ? '' : 'd-none' }}">
                        @csrf
                        <input type="hidden" name="action" value="login">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Store Owner or Partner Email</label>
                            <input type="email" name="email" id="rpLoginEmail" class="form-control" required placeholder="you@yourstore.in">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <div class="position-relative">
                                <input type="password" name="password" id="rpLoginPassword" class="form-control pe-5" required placeholder="Enter your password">
                                <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none toggle-pass" data-target="rpLoginPassword" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-smartb-navy w-100 py-2">
                            Sign In to Dashboard <i class="bi bi-arrow-right ms-1"></i>
                        </button>

                        <div class="text-center text-muted mt-3" style="font-size:0.76rem;">
                            Partner admin? Sign in with <code>{{ $reseller['email'] }}</code> to open your {{ $reseller['business_name'] }} console.
                        </div>
                    </form>

                    <!-- CREATE STORE FORM -->
                    <form method="POST" action="/partner/{{ $slug }}" id="rpSignupForm" class="{{ $mode === 'signup' ? '' : 'd-none' }}">
                        @csrf
                        <input type="hidden" name="action" value="signup">

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Your Name *</label>
                                <input type="text" name="customer_name" class="form-control" required placeholder="e.g. Priya Menon">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Store / Brand Name *</label>
                                <input type="text" name="business_name" class="form-control" required placeholder="e.g. Loom &amp; Leaf">
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Email *</label>
                                <input type="email" name="email" class="form-control" required placeholder="owner@store.in">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Phone / WhatsApp</label>
                                <input type="text" name="phone" class="form-control" placeholder="+91 98...">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Choose Plan</label>
                                <select name="plan_key" id="rpPlanSelect" class="form-control form-select">
                                    @foreach($basePlans as $pk => $bp)
                                        <option value="{{ $pk }}" {{ ($selectedPlan ?? '') === $pk ? 'selected' : '' }}>{{ $bp['label'] }} — {{ formatINR($pricingMap[$pk]['selling_monthly']) }}/mo</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1">Billing Cycle</label>
                                <select name="billing_cycle" id="rpCycleSelect" class="form-control form-select">
                                    <option value="monthly" {{ ($selectedCycle ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="yearly" {{ ($selectedCycle ?? 'monthly') === 'yearly' ? 'selected' : '' }}>Yearly (2 Months Free)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-smartb-navy w-100 py-2">
                            Launch My Store Now <i class="bi bi-rocket-takeoff ms-1"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Scroll Down Cue -->
        <div class="text-center mt-4 pt-2">
            <a href="#plans" class="scroll-cue">
                <span>Explore plans by {{ $reseller['business_name'] }}</span>
                <i class="bi bi-arrow-down"></i>
            </a>
        </div>
    </main>
@endsection

@section('content')
    <!-- SECTION 1: RESELLER'S CUSTOM-PRICED PLANS -->
    <section id="plans" class="landing-light-section py-5">
        <div class="container py-4" style="max-width: 1140px;">
            <div class="row align-items-end mb-5 g-3">
                <div class="col-lg-8">
                    <div class="section-eyebrow-light mb-2">PLANS BY {{ strtoupper($reseller['business_name']) }}</div>
                    <h2 class="section-heading mb-1">Simple, transparent store plans</h2>
                    <p class="text-muted small mb-0">0% sales commission · Custom domain on every plan · 2 Months Free on yearly billing.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="/partner/{{ $slug }}/pricing" class="btn-hero-secondary d-inline-flex align-items-center gap-1">
                        Full Plan Comparison <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="row g-4">
                @foreach($basePlans as $pk => $bp)
                    @php $isPop = ($pk === 'essential'); @endphp
                    <div class="col-md-4">
                        <div class="step-card d-flex flex-column" @if($isPop) style="border-color:var(--rp-accent);" @endif>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-uppercase small" style="color:var(--rp-primary);">{{ $bp['label'] }}</span>
                                @if($isPop)
                                    <span class="badge rounded-pill px-3 py-1" style="background:var(--rp-accent);color:#fff;">Most Popular</span>
                                @endif
                            </div>
                            <div class="d-flex align-items-baseline gap-1 mb-1">
                                <span class="h2 fw-bold mb-0">{{ formatINR($pricingMap[$pk]['selling_monthly']) }}</span>
                                <span class="text-muted small">/ month + GST</span>
                            </div>
                            <div class="small text-muted mb-3">Or <strong>{{ formatINR($pricingMap[$pk]['selling_yearly']) }}/year</strong> · 2 Months Free</div>
                            <p class="small text-muted mb-4">{{ $bp['limits'] }}</p>
                            <button type="button" class="btn {{ $isPop ? 'btn-smartb-navy' : 'btn-hero-secondary' }} mt-auto w-100 py-2 select-rp-plan" data-plan="{{ $pk }}">
                                Get Started <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 2: BENEFITS CTA BANNER -->
    <section class="landing-white-section py-5">
        <div class="container py-3" style="max-width: 1140px;">
            <div class="seller-cta-banner d-flex flex-wrap justify-content-between align-items-center gap-4">
                <div style="max-width: 640px;">
                    <div class="section-eyebrow-light mb-2">WHY {{ strtoupper($reseller['business_name']) }}</div>
                    <h2 class="section-heading h3 mb-2">Everything you need to sell online — without marketplace fees</h2>
                    <p class="text-muted small mb-0">Explore all features, WhatsApp &amp; UPI checkout tools, loyalty rewards, and dedicated local onboarding included with {{ $reseller['business_name'] }}.</p>
                </div>
                <a href="/partner/{{ $slug }}/benefits" class="btn btn-smartb-navy px-4 py-2">
                    Explore All Benefits <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        const tL = document.getElementById('rpTabLogin');
        const tS = document.getElementById('rpTabSignup');
        const fL = document.getElementById('rpLoginForm');
        const fS = document.getElementById('rpSignupForm');

        function switchPartnerMode(mode) {
            const isSignup = mode === 'signup';
            tL?.classList.toggle('active', !isSignup);
            tS?.classList.toggle('active', isSignup);
            fL?.classList.toggle('d-none', isSignup);
            fS?.classList.toggle('d-none', !isSignup);
        }

        tL?.addEventListener('click', () => switchPartnerMode('login'));
        tS?.addEventListener('click', () => switchPartnerMode('signup'));
        document.getElementById('navLoginBtn')?.addEventListener('click', () => {
            switchPartnerMode('login');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
        document.getElementById('navSignupBtn')?.addEventListener('click', () => {
            switchPartnerMode('signup');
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
        document.querySelectorAll('.select-rp-plan').forEach((b) => {
            b.addEventListener('click', () => {
                switchPartnerMode('signup');
                const sel = document.getElementById('rpPlanSelect');
                if (sel && b.dataset.plan) sel.value = b.dataset.plan;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>
@endpush
