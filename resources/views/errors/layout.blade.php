<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>@yield('code') — @yield('title') | Kartiora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #F4F7FC;
            color: #07193A;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .err-shell {
            width: 100%;
            max-width: 540px;
            background: #FFFFFF;
            border: 1px solid #DCE5F4;
            border-top: 4px solid #003B95;
            border-radius: 20px;
            padding: 40px 36px;
            box-shadow: 0 16px 40px rgba(0, 59, 149, 0.08);
            text-align: center;
        }
        .err-logo {
            height: 32px;
            width: auto;
            display: inline-block;
            margin-bottom: 24px;
        }
        .err-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: #FFF3E8;
            color: #C25100;
            border: 1px solid #FAD6BB;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .err-code {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: clamp(3.4rem, 10vw, 4.75rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.04em;
            color: #003B95;
            margin: 0 0 12px;
        }
        .err-code span {
            color: #FF7A00;
        }
        .err-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1.35rem;
            font-weight: 700;
            color: #07193A;
            margin: 0 0 10px;
        }
        .err-desc {
            font-size: 0.94rem;
            line-height: 1.6;
            color: #475569;
            margin: 0 0 28px;
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.15s ease, filter 0.15s ease, background 0.15s ease;
        }
        .err-btn-primary {
            background: #003B95;
            color: #FFFFFF;
            border: 1px solid #003B95;
        }
        .err-btn-primary:hover {
            background: #002D73;
            transform: translateY(-1px);
        }
        .err-btn-accent {
            background: #FF7A00;
            color: #FFFFFF;
            border: 1px solid #FF7A00;
        }
        .err-btn-accent:hover {
            filter: brightness(0.95);
            transform: translateY(-1px);
        }
        .err-btn-ghost {
            background: #F8FAFC;
            color: #1E293B;
            border: 1px solid #CBD5E1;
        }
        .err-btn-ghost:hover {
            background: #EEF4FF;
            border-color: #93C5FD;
            color: #003B95;
        }
        .err-foot {
            margin-top: 24px;
            font-size: 0.78rem;
            color: #64748B;
        }
        @media (max-width: 480px) {
            .err-shell { padding: 30px 22px; }
            .err-actions { flex-direction: column; }
            .err-btn { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="err-shell" role="main">
        <a href="/">
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" class="err-logo">
        </a>
        <div>
            <span class="err-badge">Error @yield('code')</span>
        </div>
        @php
            $__errCodeStr = trim((string) $__env->yieldContent('code', '404'));
            $__c1 = substr($__errCodeStr, 0, 1);
            $__c2 = substr($__errCodeStr, 1, 1);
            $__c3 = substr($__errCodeStr, 2);
        @endphp
        <h1 class="err-code">{{ $__c1 }}<span>{{ $__c2 }}</span>{{ $__c3 }}</h1>
        <h2 class="err-title">@yield('title')</h2>
        <p class="err-desc">@yield('message')</p>
        <div class="err-actions">
            <button type="button" class="err-btn err-btn-ghost" onclick="if (history.length > 1) { history.back(); } else { window.location.href = '/'; }">
                &larr; Go Back
            </button>
            <a href="/" class="err-btn err-btn-primary">
                Back to Home
            </a>
        </div>
    </main>
    <div class="err-foot">Kartiora &middot; Owned by Medowa Global Ventures Pvt Ltd</div>
</body>
</html>
