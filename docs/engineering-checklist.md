# Kartiora Engineering Checklist

Follow these safeguards on every change to prevent regressions and production incidents:

## 1. Adding or Modifying Routes
- Always attach the appropriate auth middleware (`auth.seller`, `auth.buyer`, `auth.reseller`, `auth.superadmin`).
- Apply `throttle:*` middleware to all auth, OTP, payment, and public form POST routes.
- Never return raw stack traces or internal DB errors to users.
- Add a feature test verifying both authorized access (`200`) and unauthorized/cross-tenant rejection (`302`/`401`/`403`).

## 2. Database Migrations
- Every migration must be **reversible** (`down()` cleanly undoes `up()`) and **backward-compatible** (never `DROP` or `TRUNCATE` live columns/tables in the same deploy).
- Add indexes on foreign keys, lookup columns (`store_id`, `vendor_id`, `email`, `order_code`), and unique constraints on business identifiers (`order_code`, `(store_id, theme_key, status)`).
- Test `php artisan migrate`, `php artisan migrate:rollback --step=1`, and re-migrate locally before committing.

## 3. Payments, Orders & Ledger Changes
- Wrap multi-step writes (order creation, stock deduction, ledger posting, theme publish) in `DB::transaction(...)`.
- Enforce idempotency keys on payment callbacks, webhooks, and ledger entries.
- Never use floating-point equality for money; round to 2 decimal places or store integer paise.
- Test in sandbox/test mode only; never commit live Razorpay/SMTP/OAuth secrets.

## 4. Blade Views & Null Safety
- Always use null-coalescing (`$arr['key'] ?? 'default'`) on optional array keys — never repeat `$arr['key']` in a ternary branch without `??`.
- Always escape user-supplied output (`{{ ... }}` or `e(...)`); avoid `{!! ... !!}` on untrusted input.

## 5. Themes & Storefront Editor
- Scope all editor reads, writes, drafts, history, and caches by `(store_id, theme_key)`.
- Send `etag` on draft saves and `Cache-Control: no-store` on editor state endpoints.
- Keep `config/editor_theme_schemas.php` and `docs/theme-contract-v1.md` updated when adding new theme settings.
