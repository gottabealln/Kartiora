<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php $resellerFavicon = !empty($activeReseller['favicon_path']) ? assetUrl($activeReseller['favicon_path'], '/') : null; @endphp
    @if ($resellerFavicon)
    <link rel="icon" href="{{ $resellerFavicon }}">
    @else
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    @endif
    <title>Channel Partner Subscription Renewal â€” Kartiora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 12% 0%, rgba(0, 59, 149, 0.08) 0%, transparent 42%),
                        radial-gradient(circle at 88% 8%, rgba(255, 122, 0, 0.09) 0%, transparent 40%),
                        #F4F7FC;
            color: #07193A;
            min-height: 100vh;
        }
        .pg-card {
            background: #fff;
            border: 1px solid #DCE5F4;
            border-radius: 22px;
            box-shadow: 0 16px 40px rgba(0, 59, 149, 0.07);
        }
        .pack-pill {
            border: 2px solid #DCE5F4;
            border-radius: 16px;
            padding: 1rem 1.1rem;
            cursor: pointer;
            transition: all 0.16s;
            background: #FAFBFD;
        }
        .pack-pill.active {
            border-color: #003B95;
            background: #EEF4FF;
            box-shadow: 0 0 0 3px rgba(0, 59, 149, 0.12);
        }
        .pay-method-opt {
            border: 1.5px solid #DCE5F4;
            border-radius: 14px;
            padding: 0.85rem 1rem;
            cursor: pointer;
            transition: all 0.15s;
        }
        .pay-method-opt.active {
            border-color: #003B95;
            background: #F4F8FF;
        }
        .btn-pay-now {
            background: linear-gradient(135deg, #003B95, #002766);
            color: #fff;
            border: 0;
            border-radius: 999px;
            font-weight: 700;
            padding: 0.85rem 1.5rem;
        }
        .btn-pay-now:hover { color: #fff; filter: brightness(1.08); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="py-4 py-md-5">
    @php
        $isSusp  = !empty($graceInfo['is_suspended']);
        $isGrace = !empty($graceInfo['is_in_grace']);
        $selPlan = $subscriptionPlans[$selectedCycle] ?? $subscriptionPlans['monthly'];
    @endphp
    <div class="container" style="max-width: 960px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center gap-2">
                <a href="/reseller/login"><img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;"></a>
                <span class="badge rounded-pill bg-success-subtle text-success fw-semibold">
                    <i class="bi bi-shield-lock-fill me-1"></i>Secure Channel Partner Billing
                </span>
            </div>
            @if(!$isSusp)
                <a href="{{ $isRenewal ? '/reseller/overview' : '/reseller/login?mode=register' }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back
                </a>
            @else
                <a href="/reseller/logout" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                    <i class="bi bi-box-arrow-right me-1"></i>Sign Out
                </a>
            @endif
        </div>

        @if($isSusp)
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4 d-flex align-items-start gap-3 p-3">
                <i class="bi bi-exclamation-octagon-fill fs-4 mt-1 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">Account Suspended â€” Renewal Required</div>
                    <div class="small">
                        Your channel partner subscription expired{{ !empty($graceInfo['expires_label']) ? (' on ' . $graceInfo['expires_label']) : '' }} and the 3-day grace period has ended. Renew your monthly or annual plan below to reactivate your account immediately.
                    </div>
                </div>
            </div>
        @elseif($isGrace)
            <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4 d-flex align-items-start gap-3 p-3">
                <i class="bi bi-clock-history fs-4 mt-1 flex-shrink-0"></i>
                <div>
                    <div class="fw-bold">3-Day Grace Period Active</div>
                    <div class="small">
                        Your subscription expired{{ !empty($graceInfo['expires_label']) ? (' on ' . $graceInfo['expires_label']) : '' }}. Renew before {{ $graceInfo['grace_ends_at'] ?? 'the grace period ends' }} to avoid automatic suspension.
                    </div>
                </div>
            </div>
        @endif

        @if($payError)
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $payError }}
            </div>
        @endif

        <form method="POST" id="resellerPayForm">
            @csrf
            <input type="hidden" name="action" value="complete_reseller_payment">
            <input type="hidden" name="mode" value="{{ $isRenewal ? 'renewal' : 'onboard' }}">
            <input type="hidden" name="billing_cycle" id="billingCycleInput" value="{{ $selectedCycle }}">

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="pg-card p-4 mb-4">
                        <h1 class="h5 fw-bold mb-1">
                            {{ $isRenewal ? 'Renew Your Channel Partner Subscription' : 'Activate Your Channel Partner Plan' }}
                        </h1>
                        <p class="text-muted small mb-3">
                            Choose a Monthly or Annual billing cycle. No wallet top-ups required â€” if a renewal is missed, you receive a 3-day grace period before account suspension.
                        </p>

                        <div class="row g-3 mb-4">
                            @foreach($subscriptionPlans as $key => $meta)
                                <div class="col-md-6">
                                    <div class="pack-pill h-100 {{ $selectedCycle === $key ? 'active' : '' }}"
                                         data-cycle="{{ $key }}"
                                         data-price="{{ $meta['price'] }}"
                                         data-label="{{ $meta['label'] }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold small text-uppercase" style="color:#003B95;">{{ $meta['label'] }}</span>
                                            <span class="badge rounded-pill" style="background:{{ $key === 'yearly' ? '#FF7A00' : '#E8F0FE' }};color:{{ $key === 'yearly' ? '#fff' : '#003B95' }};font-size:0.68rem;">{{ $meta['badge'] }}</span>
                                        </div>
                                        <div class="fw-bold fs-4 text-dark mb-1">{{ formatINR($meta['price']) }} <span class="fs-6 fw-normal text-muted">/ {{ $key === 'yearly' ? 'year' : 'month' }}</span></div>
                                        <div class="text-muted" style="font-size:0.74rem;">{{ $meta['desc'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <h2 class="h6 fw-bold mb-3">Select Payment Method</h2>
                        <div class="d-flex flex-column gap-2 mb-3">
                            <label class="pay-method-opt active d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="upi" checked class="form-check-input mt-0">
                                    <div>
                                        <div class="fw-bold small"><i class="bi bi-phone-fill text-primary me-1"></i>UPI / Google Pay / PhonePe / Paytm</div>
                                        <div class="text-muted" style="font-size:0.73rem;">Instant activation Â· Zero gateway fee</div>
                                    </div>
                                </div>
                                <span class="badge rounded-pill bg-success-subtle text-success">Instant</span>
                            </label>
                            <label class="pay-method-opt d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="card" class="form-check-input mt-0">
                                    <div>
                                        <div class="fw-bold small"><i class="bi bi-credit-card-2-front-fill text-primary me-1"></i>Credit / Debit Card</div>
                                        <div class="text-muted" style="font-size:0.73rem;">Visa, Mastercard, RuPay</div>
                                    </div>
                                </div>
                            </label>
                            <label class="pay-method-opt d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="netbanking" class="form-check-input mt-0">
                                    <div>
                                        <div class="fw-bold small"><i class="bi bi-bank2 text-primary me-1"></i>NetBanking (All Indian Banks)</div>
                                        <div class="text-muted" style="font-size:0.73rem;">HDFC, ICICI, SBI, Axis &amp; 50+ banks</div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="pg-card p-4 sticky-top" style="top: 1.5rem;">
                        <h2 class="h6 fw-bold mb-3">Subscription Summary</h2>
                        <div class="p-3 rounded-3 bg-light border small mb-3">
                            <div class="fw-bold text-dark">{{ $isRenewal ? ($activeReseller['business_name'] ?? '') : ($pending['business_name'] ?? '') }}</div>
                            <div class="text-muted">{{ $isRenewal ? ($activeReseller['name'] ?? '') : ($pending['name'] ?? '') }} Â· {{ $isRenewal ? ($activeReseller['email'] ?? '') : ($pending['email'] ?? '') }}</div>
                            @if(!empty($graceInfo['expires_label']))
                                <div class="text-muted mt-1" style="font-size:0.74rem;">Current expiry: <strong>{{ $graceInfo['expires_label'] }}</strong></div>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted" id="summaryPlanLabel">{{ $selPlan['label'] }}</span>
                            <span class="fw-bold text-dark" id="summaryPlanAmt">{{ formatINR($selPlan['price']) }}</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3 pb-3 border-bottom">
                            <span class="text-muted">Grace Period Policy</span>
                            <span class="fw-semibold text-dark">3 Days after expiry</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-bold">Total Payable</span>
                            <span class="fw-bold fs-4 text-primary" id="summaryTotalAmt">{{ formatINR($selPlan['price']) }}</span>
                        </div>

                        <button type="submit" class="btn-pay-now w-100">
                            <i class="bi bi-lock-fill me-1"></i>Pay &amp; {{ $isSusp ? 'Reactivate Account' : 'Renew Subscription' }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        const fmt = (n) => 'â‚¹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.querySelectorAll('.pack-pill').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.pack-pill').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                document.getElementById('billingCycleInput').value = card.dataset.cycle;
                document.getElementById('summaryPlanLabel').textContent = card.dataset.label;
                document.getElementById('summaryPlanAmt').textContent = fmt(card.dataset.price);
                document.getElementById('summaryTotalAmt').textContent = fmt(card.dataset.price);
            });
        });
        document.querySelectorAll('.pay-method-opt').forEach((opt) => {
            opt.addEventListener('click', () => {
                document.querySelectorAll('.pay-method-opt').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
            });
        });
    </script>
</body>
</html>
