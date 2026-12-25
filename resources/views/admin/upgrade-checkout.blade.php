<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <title>Complete Upgrade Payment â€” {{ $vendor['name'] ?? 'Kartiora' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', system-ui, sans-serif; background: #F4F7FC; color: #1E293B; min-height: 100vh; display: flex; flex-direction: column; }
        h1, h2, h3, .amount { font-family: 'Outfit', system-ui, sans-serif; }
        .pay-card { max-width: 520px; width: 100%; background: #fff; border: 1px solid #E2E8F0; border-radius: 22px; box-shadow: 0 20px 50px rgba(15, 23, 42, .08); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <header class="bg-white border-bottom py-3">
        <div class="container d-flex justify-content-between align-items-center" style="max-width:960px;">
            <a href="/admin/upgrade" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>Back to Plans
            </a>
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:26px;">
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center justify-content-center p-3 py-5">
        <div class="pay-card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                     style="width:56px;height:56px;border-radius:16px;background:#EBF2FF;color:#133984;font-size:1.5rem;">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h1 class="h4 fw-bold mb-1">Complete Your Plan Upgrade</h1>
                <p class="small text-muted mb-0">Secured by Razorpay Â· Instant plan activation after verification</p>
            </div>

            <div class="rounded-4 p-3 mb-4" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Store</span>
                    <strong class="text-dark">{{ $vendor['name'] ?? '' }}</strong>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Upgrading to</span>
                    <strong class="text-primary">{{ $targetPlan['label'] }} ({{ ucfirst($cycle) }})</strong>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Razorpay Order ID</span>
                    <code class="small">{{ $orderId }}</code>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between align-items-baseline">
                    <span class="fw-semibold text-dark">Total Payable</span>
                    <span class="amount h3 fw-bold mb-0" style="color:#133984;">â‚¹{{ number_format((float) $amountInr, 0) }}</span>
                </div>
                <div class="text-end text-muted" style="font-size:0.72rem;">+ applicable GST handled via Razorpay receipt</div>
            </div>

            <div id="payStatus" class="alert alert-warning small rounded-3 d-none mb-3"></div>

            <button type="button" id="rzpPayBtn" class="btn w-100 rounded-pill py-3 fw-bold text-white mb-2"
                    style="background:linear-gradient(135deg,#0C2461,#133984);border:0;">
                <i class="bi bi-lock-fill me-1"></i>Pay â‚¹{{ number_format((float) $amountInr, 0) }} with Razorpay
            </button>
            <a href="/admin/upgrade" class="btn btn-light w-100 rounded-pill py-2 small fw-semibold text-secondary">
                Cancel &amp; Return to Plans
            </a>

            <!-- Hidden server verification form -->
            <form id="rzpVerifyForm" method="POST" action="/admin/upgrade/verify" class="d-none">
                @csrf
                <input type="hidden" name="razorpay_order_id" id="vOrderId">
                <input type="hidden" name="razorpay_payment_id" id="vPaymentId">
                <input type="hidden" name="razorpay_signature" id="vSignature">
            </form>
        </div>
    </main>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        (function () {
            const statusEl = document.getElementById('payStatus');
            const payBtn   = document.getElementById('rzpPayBtn');

            const options = {
                key: @json($keyId),
                amount: {{ (int) $amountPaise }},
                currency: 'INR',
                name: 'Kartiora',
                description: @json($targetPlan['label'] . ' Plan (' . ucfirst($cycle) . ') Upgrade'),
                image: @json(url('/assets/images/kartiora-logo.png')),
                order_id: @json($orderId),
                prefill: {
                    name: @json($vendor['name'] ?? ''),
                    email: @json($vendor['owner_email'] ?? ''),
                    contact: @json($vendor['phone'] ?? ''),
                },
                notes: {
                    vendor_id: @json((string) ($vendor['id'] ?? '')),
                    plan_tier: @json($targetTier),
                    billing_cycle: @json($cycle),
                },
                theme: {
                    color: '#133984',
                },
                handler: function (response) {
                    payBtn.disabled = true;
                    payBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying payment...';
                    document.getElementById('vOrderId').value   = response.razorpay_order_id;
                    document.getElementById('vPaymentId').value = response.razorpay_payment_id;
                    document.getElementById('vSignature').value = response.razorpay_signature;
                    document.getElementById('rzpVerifyForm').submit();
                },
                modal: {
                    ondismiss: function () {
                        statusEl.classList.remove('d-none');
                        statusEl.textContent = 'Payment window closed. Your plan has not been changed â€” click the button below to try again.';
                    }
                }
            };

            function openCheckout() {
                statusEl.classList.add('d-none');
                if (typeof Razorpay === 'undefined') {
                    statusEl.classList.remove('d-none');
                    statusEl.textContent = 'Unable to load Razorpay Checkout. Check your internet connection and refresh.';
                    return;
                }
                const rzp = new Razorpay(options);
                rzp.on('payment.failed', function (resp) {
                    statusEl.classList.remove('d-none');
                    statusEl.textContent = 'Payment failed: ' + ((resp.error && resp.error.description) || 'Please try again.');
                });
                rzp.open();
            }

            payBtn.addEventListener('click', openCheckout);
            window.addEventListener('load', function () {
                setTimeout(openCheckout, 350);
            });
        })();
    </script>
</body>
</html>
