# Kartiora Support Ticket & Bug-Reporting System — Stack Scan & Architecture Notes

## 1. Stack & Environment Scan
- **Runtime:** PHP 8.5.12 (Windows local dev), Laravel 11.x, MySQL (`kartiora_laravel`).
- **Auth Guards (`config/auth.php`):**
  - `seller` (`App\Models\Vendor`) + `seller_staff` (`App\Models\VendorStaff`) — Seller Store Studio (`/admin/*`).
  - `reseller` (`App\Models\Reseller`) + `reseller_staff` (`App\Models\ResellerStaff`) — Channel Partner Portal (`partner.kartiora.com/*` and `/reseller/*`).
  - Super Admin — session-backed (`superadmin_auth`) via `auth.superadmin` middleware (`/superadmin/*`).
  - `accounting` (`App\Models\AccountingUser`), `buyer` (`App\Models\Buyer`).
  - **New Support Staff Guard:** Added `support_agent` session guard (or unified `auth.support_staff` middleware supporting both Super Admin and Support Agents with strict RBAC roles: `super_admin`, `support_lead`, `support_agent`, `auditor`).
- **Storage (`config/filesystems.php`):**
  - Private disk: `local` → `storage_path('app/private')` (used for all ticket attachments; served exclusively via authorized controller routes / signed URLs).
  - Note: Local PHP 8.5 CLI lacks `ext-fileinfo`, so MIME validation uses strict extension + magic-byte inspection (`finfo` fallback when available) and image EXIF stripping uses GD re-encoding when `gd` is available.
- **Queues & Scheduling (`routes/console.php`):**
  - Laravel `Schedule::command(...)` registered in `routes/console.php`.
  - Support SLA checks, pending reminders, auto-close, and weekly summary digest are implemented as Artisan commands scheduled in `routes/console.php`.
- **Mail:** Standard Laravel `Mail` facade (`log` / SMTP configurable via `.env`).
- **UI & Design Systems:**
  - Seller Dashboard (`/admin/*`): Bootstrap 5.3 + Bootstrap Icons, Kartiora Navy `#003B95` & Orange `#FF7A00`, sidebar desktop + bottom mobile nav (`admin/studio.blade.php`).
  - Partner Dashboard (`partner.kartiora.com` / `/reseller/*`): Bootstrap 5.3 + Bootstrap Icons, Kartiora Navy `#003B95`, clean card layout (`reseller/console.blade.php`, `reseller/targets.blade.php`).
  - Super Admin (`/superadmin/*`): Bootstrap 5.3 + `sa-shell` / `sa-sidebar` / `sa-card` architecture (`superadmin/console.blade.php`).

## 2. Strict Separation Architecture (Safety Rule #5)
- **Seller Support Routes:** `/admin/support/*` (middleware `auth.seller`) — renders seller-only views (`resources/views/support/seller/*`), uses `audience = 'seller'` categories, KB articles, announcements, and known issues. Zero mentions of channel partners, resellers, or tiers anywhere in HTML, JS, JSON, or emails.
- **Partner Support Routes:** Host-constrained on `partner.kartiora.com/support/*` AND `/reseller/tickets/*` (middleware `auth.reseller`) — renders partner-only views (`resources/views/support/partner/*`), uses `audience = 'partner'` categories, KB articles, announcements, and known issues. Links in partner emails point exclusively to `partner.kartiora.com`.
- **Staff Workspace Routes:** `/superadmin/tickets/*` (middleware `auth.support_staff`) — accessible by Super Admin and Support Agents (`support_lead`, `support_agent`, `auditor`), with server-side RBAC policy checks on every endpoint.

## 3. Decision Log
1. **Unified Backend, Strictly Scoped Views:** One normalized schema (`support_*` tables) with explicit `requester_group` (`seller` | `partner`) and `audience` (`seller` | `partner` | `both`) columns enforces tenant & audience isolation at the query and policy level.
2. **Non-Sequential Public URLs + Sequential Ticket Numbers:** Every ticket has a unique sequential `ticket_number` (`KT-000001`, generated inside a DB transaction with row-level lock + unique index) for humans, and a UUIDv4 `public_uid` used in all requester URLs to prevent ID enumeration.
3. **Private Attachment Storage + Magic-Byte Validation:** Attachments are stored under `storage/app/private/support_attachments/{ticket_uid}/`, validated against an explicit allowlist (`png`, `jpg`, `jpeg`, `webp`, `gif`, `pdf`, `txt`, `log`, `mp4`, `webm`, `csv`), scanned via `clamscan` if present on host, EXIF-stripped via GD for images, and served only through authorized controller endpoints.
4. **Pure Laravel + Bootstrap 5 (Zero External Paid Dependencies):** No external packages installed; safe Markdown rendering uses an internal strict sanitizer (escapes all raw HTML first, then converts safe Markdown subset to HTML).
5. **External Adapters Disabled by Default:** Inbound email webhook, outbound HMAC webhooks, and engineering issue escalation adapters (Jira/GitHub/Linear) are built with clean interfaces and disabled by default until configured in Support Settings.
