# Kartiora Support Ticket & Bug-Reporting System — Implementation Report

## 1. Summary of What Was Built (Branch: `feat/support-ticket-system`)
A complete, Zendesk / Freshdesk / Jira Service Management–grade support ticket and bug-reporting system built additively on top of Kartiora's existing Laravel 12 + MySQL architecture:

- **Strict Seller / Partner Separation (Safety Rule #5):**
  - **Sellers** access Support at `/admin/support/*` (middleware `auth.seller`) with seller-only categories, KB articles, announcements, known issues, and emails. Zero mentions of channel partners, resellers, or tiers appear anywhere on seller support or auth pages (verified by automated tests).
  - **Channel Partners** access Support at `https://partner.kartiora.com/support/*` (host-constrained) and `/reseller/tickets/*` (middleware `auth.reseller`) with partner-only categories, KB articles, announcements, and emails linking to `partner.kartiora.com`.
  - **Super Admin & Support Staff** share a unified workspace at `/superadmin/tickets/*` (middleware `auth.support_staff`) with standalone agent sign-in at `/support-staff/login`.
- **Database Schema (22 tables, single reversible migration):**
  - `database/migrations/2026_12_25_000001_create_support_ticket_system_tables.php` (`down()` cleanly drops all 22 `support_*` tables without touching any existing table).
  - Local MySQL backup saved before migration in `backups/kartiora_support_backup_*.sql`.
- **Core Capabilities Implemented:**
  1. **Ticket & Bug Creation:** Sequential human-friendly ticket numbers (`KT-000001`, row-locked in transaction), non-sequential UUID `public_uid` URLs, idempotency key double-submit protection, draft autosave, live duplicate & KB deflection suggestions, structured bug-report fields (affected URL, steps, expected/actual, frequency, S1–S4 severity, "started after change"), transparent technical context capture with consent checkbox & secret redaction, drag-and-drop + clipboard-paste attachments (allowlisted types, magic-byte check, ClamAV hook, GD EXIF stripping, private disk storage, authorized downloads), and "Report Bug" shortcuts in Seller Studio & Partner Console.
  2. **Lifecycle & State Machine (`TicketStateMachine`):** 8 statuses (`new`, `open`, `pending`, `on_hold`, `in_progress`, `resolved`, `closed`, `reopened`), enforced transitions, immutable activity timeline (`support_ticket_events`), SLA clock pause/resume on `pending`, configurable reopen window (default 7d), auto-escalation on repeated reopens (`>= 2`), requester "This solved my problem" & close, merge duplicate tickets, split message to new ticket, and related ticket links (`parent`, `child`, `caused_by`, `related_to`, `duplicate_of`).
  3. **Priority, Severity & SLA (`SupportSlaService`):** Keyword & severity auto-priority suggestion, per-group/per-priority SLA policies with `Asia/Kolkata` business hours & holiday calendar, live SLA status badges (`Due in…`, `Due soon`, `Breached`, `Paused`, `Met`), and scheduled warning/breach escalations (`support:run-maintenance`).
  4. **Staff Workspace (`StaffSupportController`):** RBAC roles (`super_admin`, `support_lead`, `support_agent`, `auditor`), saved views, multi-filters, full-text search across ticket numbers/subjects/messages, bulk actions, public replies vs. yellow private internal notes (`@mentions`), real-time collision detection (`/presence` heartbeat), canned response macros with variable interpolation (`{{requester_name}}`, `{{ticket_number}}`, `{{store_name}}`) and multi-step actions, round-robin/load-balanced auto-assignment, configurable automation rules (`when X then Y`) with fired-rule logs, Engineering Issue Escalation (`EngineeringIssueAdapter`, internal by default; Jira/GitHub/Linear disabled until configured), and CSAT thumbs up/down with negative-rating lead flagging.
  5. **Notifications, Email-to-Ticket & Webhooks (`SupportNotificationService`, `InboundEmailController`):** In-app bell notifications + per-user preferences, audience-isolated branded emails with signed reply-to tokens, HMAC-signed outbound webhooks (`ticket.created`, `ticket.updated`, `ticket.resolved`, `sla.breached` — disabled by default), and inbound email webhook (`/api/support/inbound-email` — disabled by default, with auto-responder/loop detection, quote trimming, and sender spoof verification).
  6. **Knowledge Base & Self-Service:** Audience-scoped Markdown KB articles with drafts/publish/version history, search, "Was this helpful?" voting, status/announcement banners, and Known Issues list.
  7. **Reporting & Analytics:** Created/resolved/backlog KPIs, avg First Response & Resolution time, SLA compliance %, reopen rate, CSAT %, category spike regression detector, agent workload table, CSV export, and scheduled weekly summary email (`support:run-maintenance --weekly-digest`).

## 2. Rollback Steps
To roll back cleanly without affecting any existing Kartiora data:
```bash
php artisan migrate:rollback --step=1
git checkout main
```

## 3. Suggested Next Steps (Not Implemented / Optional Extras)
- Configure outbound HMAC webhook URL & secret or inbound email webhook secret in `/superadmin/tickets/manage?tab=settings` when ready to enable external channels.
- Configure Jira / GitHub / Linear API credentials in `support_settings` (`engineering_adapter`) if you want engineering escalations synced to an external tracker.
- Configure a live cron entry `* * * * * cd /var/www/kartiora && php artisan schedule:run >> /dev/null 2>&1` on AWS EC2 to run SLA checks, auto-close, and weekly digests automatically.
