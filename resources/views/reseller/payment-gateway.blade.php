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
    <title>Channel Partner Payment Gateway — Kartiora</title>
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
            border: 1.5px solid #DCE5F4;
            border-radius: 16px;
            padding: 0.9rem;
            cursor: pointer;
            transition: all 0.16s;
            background: #FAFBFD;
        }
        .pack-pill.active {
            border-color: #003B95;
            background: #EEF4FF;
            box-shadow: 0 0 0 2px rgba(0, 59, 149, 0.12);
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
</head>
<body class="py-4 py-md-5">
    <div class="container" style="max-width: 960px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center gap-2">
                <a href="/reseller/login"><img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;"></a>
                <span class="badge rounded-pill bg-success-subtle text-success fw-semibold">
                    <i class="bi bi-shield-lock-fill me-1"></i>256-bit Secure Channel Partner Checkout
                </span>
            </div>
            <a href="<?= $isRecharge ? 'wallet' : 'login?mode=register' ?>" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>

        <?php if ($payError): ?>
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill me-1"></i><?= h($payError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="resellerPayForm">
            <input type="hidden" name="_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="complete_reseller_payment">
            <input type="hidden" name="mode" value="<?= $isRecharge ? 'recharge' : 'onboard' ?>">

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="pg-card p-4 mb-4">
                        <h1 class="h5 fw-bold mb-1">
                            <?= $isRecharge ? 'Recharge Your Reseller Wallet' : 'Activate Your Reseller Account & Wallet' ?>
                        </h1>
                        <p class="text-muted small mb-3">
                            100% of your deposit goes directly into your Kartiora Channel Partner Wallet (minimum balance ₹1,000 required to enroll stores). Zero registration fee!
                        </p>

                        <div class="row g-2 mb-3">
                            <?php foreach ($walletPacks as $amt => $meta): ?>
                                <div class="col-md-4">
                                    <div class="pack-pill h-100 <?= (int)$selectedAmt === $amt ? 'active' : '' ?>" data-amt="<?= $amt ?>">
                                        <div class="fw-bold text-primary fs-5"><?= formatINR((float)$amt) ?></div>
                                        <div class="fw-semibold small text-dark"><?= h($meta['label']) ?></div>
                                        <div class="text-muted" style="font-size:0.71rem;"><?= h($meta['desc']) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Or Enter Custom Wallet Deposit (Min ₹1,000)</label>
                            <input type="number" step="100" min="1000" name="wallet_amount" id="walletAmtInput" class="form-control rounded-3 fw-bold" value="<?= (int)$selectedAmt ?>" required>
                        </div>

                        <h2 class="h6 fw-bold mb-3">Select Payment Method</h2>
                        <div class="d-flex flex-column gap-2 mb-3">
                            <label class="pay-method-opt active d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="upi" checked class="form-check-input mt-0">
                                    <div>
                                        <div class="fw-bold small"><i class="bi bi-phone-fill text-primary me-1"></i>UPI / Google Pay / PhonePe / Paytm</div>
                                        <div class="text-muted" style="font-size:0.73rem;">Instant verification · Zero gateway fee</div>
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
                        <h2 class="h6 fw-bold mb-3">Order &amp; Wallet Summary</h2>
                        <div class="p-3 rounded-3 bg-light border small mb-3">
                            <div class="fw-bold text-dark"><?= h($isRecharge ? $activeReseller['business_name'] : $pending['business_name']) ?></div>
                            <div class="text-muted"><?= h($isRecharge ? $activeReseller['name'] : $pending['name']) ?> · <?= h($isRecharge ? $activeReseller['email'] : $pending['email']) ?></div>
                        </div>

                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Channel Partner Registration Fee</span>
                            <span class="fw-bold text-success">₹0 (FREE)</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Wallet Credit Added (100%)</span>
                            <strong id="sumCredit"><?= formatINR($selectedAmt) ?></strong>
                        </div>
                        <div class="border-top pt-3 mt-2 d-flex justify-content-between align-items-baseline mb-4">
                            <span class="fw-bold">Total Payable Now</span>
                            <span class="h4 fw-bold mb-0 text-primary" id="sumTotal"><?= formatINR($selectedAmt) ?></span>
                        </div>

                        <button type="submit" class="btn btn-pay-now w-100 mb-2">
                            <i class="bi bi-lock-fill me-1"></i>Pay <span id="btnPayAmt"><?= formatINR($selectedAmt) ?></span> &amp; <?= $isRecharge ? 'Credit Wallet' : 'Activate Dashboard' ?>
                        </button>
                        <div class="text-center text-muted" style="font-size:0.72rem;">
                            <i class="bi bi-check-circle-fill text-success me-1"></i>Instant activation · Recorded in wallet ledger &amp; Super Admin audit.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        const amtInput = document.getElementById('walletAmtInput');
        const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN');
        function syncTotals() {
            const v = Math.max(1000, Number(amtInput.value || 1000));
            document.getElementById('sumCredit').textContent = fmt(v);
            document.getElementById('sumTotal').textContent  = fmt(v);
            document.getElementById('btnPayAmt').textContent = fmt(v);
        }
        document.querySelectorAll('.pack-pill').forEach((p) => {
            p.addEventListener('click', () => {
                document.querySelectorAll('.pack-pill').forEach((x) => x.classList.remove('active'));
                p.classList.add('active');
                amtInput.value = p.dataset.amt;
                syncTotals();
            });
        });
        amtInput?.addEventListener('input', syncTotals);

        document.querySelectorAll('.pay-method-opt').forEach((opt) => {
            opt.addEventListener('click', () => {
                document.querySelectorAll('.pay-method-opt').forEach((x) => x.classList.remove('active'));
                opt.classList.add('active');
                opt.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>
</body>
</html>
