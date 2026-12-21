# Kartiora Monitoring & Alerting Guide

## 1. Health Check Endpoint
- **URL:** `GET /health`
- **Response (`200 OK`):** `{ "status": "ok", "checks": { "db": "ok", "cache": "ok", "storage": "ok" }, "timestamp": "..." }`
- **Degraded (`503 Service Unavailable`):** Returned if DB, cache, or `storage/logs` is unavailable.
- **Uptime Probe:** Poll `/health` every 60 seconds; alert if non-200 for 2 consecutive checks.

## 2. Recommended Alert Thresholds
| Metric | Warning | Critical | Action |
|---|---|---|---|
| HTTP 5xx Error Rate | > 0.5% over 5 min | > 2% over 5 min | Inspect `storage/logs/laravel.log` & recent deploy |
| Slow DB Queries | > 250 ms | > 1,000 ms | Check missing indexes & N+1 queries |
| Failed Queue Jobs (`failed_jobs`) | > 5 / hour | > 20 / hour | Run `php artisan queue:failed` and inspect payloads |
| Payment / Webhook Failures | > 2% over 15 min | > 5% over 15 min | Check Razorpay webhook logs & idempotency keys |
| Disk Usage (`storage/`) | > 75% | > 90% | Rotate logs & prune old backups/temp uploads |

## 3. Structured Logging & Error Tracking
- Log unhandled exceptions with `request_id`, `user_id`/`vendor_id`, `url`, and redacted input (never log passwords, OTPs, CSRF tokens, or API secrets).
- To enable Sentry in production, install `sentry/sentry-laravel`, set `SENTRY_LARAVEL_DSN` in `.env`, and configure `SENTRY_TRACES_SAMPLE_RATE=0.1`.
