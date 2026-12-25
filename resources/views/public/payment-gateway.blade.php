<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Secure Payment Gateway â€” Kartiora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at 12% 10%, rgba(0,59,149,0.08), transparent 42%),
                        radial-gradient(circle at 88% 85%, rgba(255,122,0,0.09), transparent 45%),
                        #F4F7FC;
            color: #07193A;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            overflow-x: clip;
        }
        h1, h2, h3, h4, h5 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .pg-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 24px;
            box-shadow: 0 18px 46px rgba(7, 25, 58, 0.07);
        }
        .step-pill {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.35rem 0.85rem; border-radius: 999px; font-size: 0.76rem; font-weight: 700;
            background: #FFFFFF; border: 1px solid #E2E8F0; color: #64748B;
        }
        .step-pill.done { background: #ECFDF5; border-color: #A7F3D0; color: #047857; }
        .step-pill.active { background: #003B95; border-color: #003B95; color: #FFFFFF; }
        .pay-method-card {
            border: 1.5px solid #E2E8F0; border-radius: 16px; padding: 0.9rem 1rem;
            cursor: pointer; transition: all 0.15s ease; background: #FAFBFD;
        }
        .pay-method-card.active {
            border-color: #003B95; background: #EBF2FF; box-shadow: 0 0 0 3px rgba(0,59,149,0.1);
        }
        .btn-pay-now {
            background: linear-gradient(135deg, #003B95 0%, #002766 100%);
            color: #FFFFFF; border: none; border-radius: 999px; font-weight: 700;
            padding: 0.85rem 1.5rem; box-shadow: 0 12px 26px rgba(0, 59, 149, 0.28);
            transition: transform 0.16s ease, filter 0.16s ease;
        }
        .btn-pay-now:hover { color: #FFFFFF; filter: brightness(1.06); transform: translateY(-1px); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
    <div class="container py-4 py-md-5" style="max-width: 960px;">
        <!-- Header -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="d-flex align-items-center gap-2">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;">
                <span class="badge rounded-pill bg-success-subtle text-success fw-semibold">
                    <i class="bi bi-shield-lock-fill me-1"></i>256-bit Secure Checkout
                </span>
            </div>
            <a href="/seller-onboarding" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>Edit Details
            </a>
        </div>

        <!-- 3-Step Indicator -->
        <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mb-4">
            <span class="step-pill done"><i class="bi bi-check-circle-fill"></i> 1. Store Account</span>
            <i class="bi bi-chevron-right text-muted small"></i>
            <span class="step-pill done"><i class="bi bi-check-circle-fill"></i> 2. Business Details</span>
            <i class="bi bi-chevron-right text-muted small"></i>
            <span class="step-pill active"><i class="bi bi-credit-card"></i> 3. Payment &amp; Launch</span>
        </div>

        <?php if ($payError): ?>
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
                <i class="bi bi-exclamation-circle-fill me-2"></i><?= h($payError) ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left: Payment Methods -->
            <div class="col-12 col-lg-7">
                <div class="pg-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h5 fw-bold mb-0">Choose Payment Method</h1>
                        <?php if (!empty($razorpayConfigured)): ?>
                            <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;">
                                <i class="bi bi-shield-check me-1"></i>Razorpay Â· <?= strtoupper(h($razorpayMode ?? 'test')) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill" style="background:#FFF2E6;color:#C2410C;"><?= $isSandbox ? 'Sandbox Gateway' : 'Live Gateway' ?></span>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="/payment-gateway" id="gatewayForm">
                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="complete_payment">
                        <input type="hidden" name="razorpay_order_id" id="onbRzpOrderId" value="">
                        <input type="hidden" name="razorpay_payment_id" id="onbRzpPaymentId" value="">
                        <input type="hidden" name="razorpay_signature" id="onbRzpSignature" value="">

                        <?php if (!empty($razorpayConfigured)): ?>
                            <input type="hidden" name="payment_method" value="razorpay">
                            <div class="p-4 rounded-4 border mb-4" style="background:#F8FAFC;border-color:#CBD5E1!important;">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                         style="width:44px;height:44px;background:#EBF2FF;color:#133984;font-size:1.3rem;">
                                        <i class="bi bi-shield-lock-fill"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small text-dark">Razorpay Secure Checkout</div>
                                        <div class="text-muted" style="font-size:0.78rem;">Choose UPI, GPay, PhonePe, Cards, NetBanking, or Wallets inside Razorpay.</div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge rounded-pill bg-white text-dark border fw-semibold"><i class="bi bi-qr-code-scan me-1 text-primary"></i>UPI / GPay / PhonePe</span>
                                    <span class="badge rounded-pill bg-white text-dark border fw-semibold"><i class="bi bi-credit-card me-1 text-primary"></i>Cards</span>
                                    <span class="badge rounded-pill bg-white text-dark border fw-semibold"><i class="bi bi-bank me-1 text-primary"></i>NetBanking</span>
                                    <span class="badge rounded-pill bg-white text-dark border fw-semibold"><i class="bi bi-wallet2 me-1 text-primary"></i>Wallets</span>
                                </div>
                            </div>

                            <button type="submit" class="btn-pay-now w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-lock-fill"></i>
                                <span>Pay <?= formatINR($grandTotal) ?> with Razorpay</span>
                            </button>
                            <div class="text-center text-muted mt-2" style="font-size:0.74rem;">
                                Secured by Razorpay Â· 256-bit SSL encrypted checkout.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2 mb-4">
                                <label class="pay-method-card active d-flex align-items-center gap-3" data-method="upi">
                                    <input class="form-check-input m-0" type="radio" name="payment_method" value="upi" checked>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">UPI (GPay / PhonePe / Paytm)</div>
                                        <div class="text-muted" style="font-size:0.75rem;">Instant verification with zero gateway fee</div>
                                    </div>
                                    <i class="bi bi-qr-code-scan fs-4 text-primary"></i>
                                </label>

                                <label class="pay-method-card d-flex align-items-center gap-3" data-method="card">
                                    <input class="form-check-input m-0" type="radio" name="payment_method" value="card">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">Credit / Debit Card</div>
                                        <div class="text-muted" style="font-size:0.75rem;">Visa, Mastercard, RuPay</div>
                                    </div>
                                    <i class="bi bi-credit-card-2-front fs-4 text-primary"></i>
                                </label>

                                <label class="pay-method-card d-flex align-items-center gap-3" data-method="netbanking">
                                    <input class="form-check-input m-0" type="radio" name="payment_method" value="netbanking">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">Net Banking</div>
                                        <div class="text-muted" style="font-size:0.75rem;">HDFC, ICICI, SBI, Axis &amp; all major Indian banks</div>
                                    </div>
                                    <i class="bi bi-bank fs-4 text-primary"></i>
                                </label>
                            </div>

                            <!-- Dynamic Demo Input -->
                            <div id="upiBox" class="p-3 rounded-4 border mb-4" style="background:#FAFBFD;">
                                <label class="form-label small fw-semibold mb-1">UPI ID</label>
                                <input type="text" class="form-control rounded-3" placeholder="yourname@okaxis" value="seller@upi">
                            </div>

                            <div id="cardBox" class="p-3 rounded-4 border mb-4 d-none" style="background:#FAFBFD;">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold mb-1">Card Number</label>
                                    <input type="text" class="form-control rounded-3 font-monospace" placeholder="4242 â€¢â€¢â€¢â€¢ â€¢â€¢â€¢â€¢ 4242">
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold mb-1">Expiry</label>
                                        <input type="text" class="form-control rounded-3" placeholder="12/28">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold mb-1">CVV</label>
                                        <input type="password" class="form-control rounded-3" placeholder="123" maxlength="4">
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn-pay-now w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-lock-fill"></i>
                                <span>Pay <?= formatINR($grandTotal) ?> &amp; Activate Subdomain</span>
                            </button>
                            <div class="text-center text-muted mt-2" style="font-size:0.74rem;">
                                Demo payment gateway active â€” ready for Razorpay / Cashfree live API keys.
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Right: Subdomain & Billing Summary -->
            <div class="col-12 col-lg-5">
                <div class="pg-card p-4">
                    <h2 class="h6 fw-bold mb-3">Order &amp; Subdomain Summary</h2>

                    <div class="p-3 rounded-4 mb-3" style="background:#F4F7FC;border:1px solid #DCE5F4;">
                        <div class="fw-bold text-dark"><?= h($pending['business_name']) ?></div>
                        <div class="font-monospace small text-primary mb-2"><?= h($pending['subdomain']) ?>.com</div>
                        <div class="small text-muted">
                            <div><i class="bi bi-person me-1"></i><?= h($pending['seller_name']) ?> Â· <?= h($pending['phone']) ?></div>
                            <?php if (!empty($pending['gst_number'])): ?>
                                <div><i class="bi bi-receipt me-1"></i>GST: <span class="font-monospace"><?= h($pending['gst_number']) ?></span></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Promo Code Form -->
                    <form method="POST" action="/payment-gateway" class="mb-3">
                        <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="apply_coupon">
                        <label class="form-label small fw-semibold mb-1">Have an Offer Code?</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="coupon_code" class="form-control text-uppercase font-monospace rounded-start-pill px-3"
                                   placeholder="e.g. LAUNCH20" value="<?= h($appliedOffer['code'] ?? '') ?>">
                            <button type="submit" class="btn btn-outline-primary rounded-end-pill px-3 fw-semibold">Apply</button>
                        </div>
                        <?php if ($couponMsg): ?>
                            <div class="small text-success mt-1 fw-semibold"><i class="bi bi-check-circle me-1"></i><?= h($couponMsg) ?></div>
                        <?php elseif ($couponErr): ?>
                            <div class="small text-danger mt-1"><?= h($couponErr) ?></div>
                        <?php endif; ?>
                    </form>

                    <!-- Price Breakdown -->
                    <div class="d-flex flex-column gap-2 small pt-2 border-top">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted"><?= h($planMeta['label']) ?> Plan (<?= ucfirst($billingCycle) ?>)</span>
                            <span class="fw-semibold"><?= formatINR($baseAmount) ?></span>
                        </div>
                        <?php if ($discountAmt > 0): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span>Offer Discount (<?= h($appliedOffer['code']) ?>)</span>
                                <span class="fw-semibold">- <?= formatINR($discountAmt) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">GST (18%)</span>
                            <span class="fw-semibold"><?= formatINR($gstTax) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                            <span class="fw-bold fs-6">Total Payable</span>
                            <span class="fw-bold fs-5 text-primary"><?= formatINR($grandTotal) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const cards = document.querySelectorAll('.pay-method-card');
        const upiBox = document.getElementById('upiBox');
        const cardBox = document.getElementById('cardBox');

        cards.forEach(c => {
            c.addEventListener('click', () => {
                cards.forEach(x => x.classList.remove('active'));
                c.classList.add('active');
                const m = c.dataset.method;
                upiBox?.classList.toggle('d-none', m !== 'upi');
                cardBox?.classList.toggle('d-none', m !== 'card');
            });
        });
    </script>
    <?php if (!empty($razorpayConfigured) && !empty($razorpayOrder['order_id'])): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        (function () {
            const form = document.getElementById('gatewayForm');
            if (!form) return;
            form.addEventListener('submit', function (e) {
                if (document.getElementById('onbRzpPaymentId').value !== '') return;
                e.preventDefault();
                if (typeof Razorpay === 'undefined') {
                    alert('Unable to load Razorpay Checkout. Please check your internet connection.');
                    return;
                }
                const rzp = new Razorpay({
                    key: <?= json_encode((string) ($razorpayOrder['key_id'] ?? '')) ?>,
                    amount: <?= (int) ($razorpayOrder['amount'] ?? 0) ?>,
                    currency: 'INR',
                    name: 'Kartiora',
                    description: <?= json_encode(($planMeta['label'] ?? 'Plan') . ' (' . ucfirst($billingCycle ?? 'monthly') . ') â€” ' . ($pending['business_name'] ?? 'Store')) ?>,
                    order_id: <?= json_encode((string) ($razorpayOrder['order_id'] ?? '')) ?>,
                    prefill: {
                        name: <?= json_encode((string) ($pending['seller_name'] ?? '')) ?>,
                        email: <?= json_encode((string) ($pending['email'] ?? '')) ?>,
                        contact: <?= json_encode((string) ($pending['phone'] ?? '')) ?>
                    },
                    theme: { color: '#133984' },
                    handler: function (resp) {
                        document.getElementById('onbRzpOrderId').value   = resp.razorpay_order_id;
                        document.getElementById('onbRzpPaymentId').value = resp.razorpay_payment_id;
                        document.getElementById('onbRzpSignature').value = resp.razorpay_signature;
                        form.submit();
                    }
                });
                rzp.open();
            });
        })();
    </script>
    <?php endif; ?>
</body>
</html>
