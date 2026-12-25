<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!empty($currFaviconUrl)): ?>
    <link rel="icon" href="<?= h($currFaviconUrl) ?>">
    <?php else: ?>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <?php endif; ?>
    <title><?= h($reseller['business_name'] ?? 'Client Support') ?> â€” Support Chat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --cs-primary: <?= h($rsPrimary) ?>; --cs-accent: <?= h($rsAccent) ?>; }
        body { background: <?= h($rsBg) ?>; font-family: 'Inter', -apple-system, sans-serif; min-height: 100vh; }
        .cs-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 20px; box-shadow: 0 12px 32px rgba(7,25,58,0.06); }
        .btn-cs-primary { background: var(--cs-primary); color: #fff; border: 0; border-radius: 999px; font-weight: 600; }
        .btn-cs-primary:hover { color: #fff; filter: brightness(1.08); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="py-4">
    <div class="container" style="max-width: 720px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <?php if ($currLogoUrl): ?>
                    <img src="<?= h($currLogoUrl) ?>" alt="" style="height:30px;max-width:140px;object-fit:contain;">
                <?php else: ?>
                    <span class="fw-bold fs-5" style="color:var(--cs-primary);"><?= h($reseller['business_name'] ?? 'Partner Support') ?></span>
                <?php endif; ?>
                <span class="badge rounded-pill bg-light text-dark border">Client Support</span>
            </div>
        </div>

        <?php if (!$reseller): ?>
            <div class="cs-card p-4 text-center">
                <h1 class="h5 fw-bold mb-2">Invalid Support Link</h1>
                <p class="text-muted small mb-0">Please use the Client Chat Link shared by your account manager.</p>
            </div>
        <?php elseif (!$customer): ?>
            <div class="cs-card p-4">
                <h1 class="h5 fw-bold mb-1">Contact <?= h($reseller['business_name']) ?> Support</h1>
                <p class="text-muted small mb-3">Enter your registered client email to open your support thread.</p>
                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 small py-2"><?= h($error) ?></div>
                <?php endif; ?>
                <form method="GET" class="d-flex gap-2">
                    <input type="hidden" name="code" value="<?= h($code) ?>">
                    <input type="email" name="email" class="form-control rounded-pill px-3" required placeholder="your-store-email@example.com" value="<?= h($email) ?>">
                    <button type="submit" class="btn btn-cs-primary px-4">Open Chat</button>
                </form>
            </div>
        <?php else: ?>
            <div class="cs-card overflow-hidden d-flex flex-column" style="height: 580px;">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold"><?= h($reseller['business_name']) ?> Support</div>
                        <div class="text-muted" style="font-size:0.75rem;">Logged in as <strong><?= h($customer['business_name']) ?></strong> (<?= h($customer['customer_name']) ?>)</div>
                    </div>
                    <span class="badge rounded-pill" style="background:#ECFDF5;color:#047857;">Direct Line</span>
                </div>

                <div class="p-3 flex-grow-1 overflow-auto d-flex flex-column gap-3" id="clientChatScroll" style="background:<?= h($rsBg) ?>;">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted small my-auto">Send your first message below â€” <?= h($reseller['business_name']) ?> will reply right here.</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m):
                            $isClient = ($m['sender_role'] === 'client');
                        ?>
                            <div class="d-flex flex-column <?= $isClient ? 'align-items-end' : 'align-items-start' ?>">
                                <div class="px-3 py-2 rounded-4 small shadow-sm"
                                     style="max-width:78%;<?= $isClient ? 'background:var(--cs-primary);color:#fff;border-bottom-right-radius:6px;' : 'background:#fff;color:#07193A;border:1px solid #E2E8F0;border-bottom-left-radius:6px;' ?>">
                                    <?= nl2br(h($m['message'])) ?>
                                </div>
                                <div class="text-muted mt-1 px-1" style="font-size:0.69rem;">
                                    <?= $isClient ? 'You' : h($reseller['business_name']) ?> Â· <?= !empty($m['created_at']) ? date('d M, h:i A', strtotime($m['created_at'])) : '' ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form method="POST" class="p-3 border-top bg-white d-flex gap-2 align-items-center">
                    <input type="hidden" name="_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="code" value="<?= h($code) ?>">
                    <input type="hidden" name="email" value="<?= h($email) ?>">
                    <input type="text" name="message" class="form-control rounded-pill px-3" required placeholder="Write a message to <?= h($reseller['business_name']) ?>...">
                    <button type="submit" class="btn btn-cs-primary px-4 flex-shrink-0">
                        <i class="bi bi-send-fill me-1"></i>Send
                    </button>
                </form>
            </div>
            <script>
                const cs = document.getElementById('clientChatScroll');
                if (cs) cs.scrollTop = cs.scrollHeight;
            </script>
        <?php endif; ?>
    </div>
</body>
</html>
