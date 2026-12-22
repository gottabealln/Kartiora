# Channel Partner Auth Separation & Host Architecture

## 1. Summary of Changes
- **Seller Auth Scrubbed (`kartiora.com/login`, `/forgot-password`):** Removed all 3 partner/reseller callouts and links from `resources/views/auth/login.blade.php` (nav link, hero CTA, auth card callout). Verified zero forbidden partner/reseller/tier/invite/commission mentions remain via automated test (`PartnerAuthSeparationTest`).
- **Strict Guard Separation:**
  - `kartiora.com/login` authenticates **only** `Vendor` (seller) accounts via the `seller` guard; partner credentials fail with `"These credentials do not match our records."` and create no session.
  - `partner.kartiora.com/login` & `/register` authenticate **only** `Reseller` (channel partner) accounts via the `reseller` guard, returning `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
- **Host-Only Isolated Session Cookies:** `SESSION_DOMAIN` stays `null` (host-only), and `config/session.php` automatically assigns a separate cookie name (`kartiora_partner_session`) on `partner.*` hosts so sessions never bleed across `kartiora.com` and `partner.kartiora.com`.
- **Reserved Platform Subdomains:** Blocked `partner`, `partners`, `reseller`, `resellers`, `admin`, `superadmin`, `app`, `api`, `www`, `mail`, `smtp`, `billing`, `support`, `store`, `static`, `cdn`, `kartiora` in both `LandingController` (seller signup) and `AdminController` (store profile edit).

## 2. Adding New Partner Pages
Add routes inside the `Route::domain(env('PARTNER_HOST', 'partner.kartiora.com'))` group in `routes/web.php`, attach `auth.reseller` for authenticated pages, and include `X-Robots-Tag: noindex, nofollow` for private/auth views.
