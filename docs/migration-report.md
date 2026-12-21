# Per-Theme Storefront Editor Migration Report

**Date:** 2026-12-21  
**Branch:** `fix/per-theme-editor-settings`  
**Backup Snapshot:** `backups/editor_settings_backup_20261221_050406.json` (70,462 bytes)

## 1. Schema Changes (Backward-Compatible & Reversible)
Migration: `database/migrations/2026_12_21_000001_create_per_theme_editor_settings_tables.php`
- Created `store_settings` (`store_id` UNIQUE, `settings`, `legacy_unmapped`, `updated_by`, timestamps)
- Created `store_theme_editor_settings` (`store_id`, `theme_key`, `status` [`draft`|`published`], `settings`, `schema_version`, `version`, `etag`, `updated_by`, timestamps; UNIQUE on `store_id, theme_key, status`)
- Created `store_theme_history` (`store_id`, `theme_key`, `version_number`, `label`, `snapshot`, `created_by`, `created_at`)
- **Legacy tables preserved intact:** `storefront_contents`, `storefront_content_versions`, `store_theme_settings`, and `vendors.ui_theme` / `vendors.theme_id` were NOT dropped or altered destructively.

## 2. Data Migration Results & Parity Verification
All 17 vendors were migrated idempotently via `ThemeEditorSettingsService::migrateVendor()` (verified by running twice with identical row counts: `store_settings=5`, `store_theme_editor_settings=6`, `store_theme_history=4`).

| Vendor ID | Subdomain | Active Theme | Before Hash | After Hash | Diff Keys |
|---:|---|---|---|---|---|
| 1 | `nordiccraft` | `harvest` | `58db3c0cec` | `58db3c0cec` | None |
| 2 | `velvetbean` | `boutique` | `b35cd087af` | `b35cd087af` | None |
| 3 | `crimsonwear` | `editorial` | `e01223b0d9` | `e01223b0d9` | None |
| 4 | `velvetbeanroasters1` | `classic` | `bfd2209e60` | `bfd2209e60` | None |
| 5 | `studioclay` | `classic` | `4274260feb` | `4274260feb` | None |
| 6 | `kochispice` | `classic` | `02ea2c361e` | `02ea2c361e` | None |
| 7 | `aurabotanics` | `classic` | `fc3303bc1e` | `fc3303bc1e` | None |
| 8 | `medowa` | `classic` | `cef682b6b3` | `cef682b6b3` | None |
| 9 | `coastallooms382` | `classic` | `aaf00b1b0f` | `aaf00b1b0f` | None |
| 10 | `velvetbean382` | `classic` | `18f1e20f40` | `18f1e20f40` | None |
| 11 | `studioclay382` | `classic` | `294208acde` | `294208acde` | None |
| 12 | `aurabotanicals382` | `classic` | `4c3972c63a` | `4c3972c63a` | None |
| 13 | `kochiartisans382` | `classic` | `799b41cf14` | `799b41cf14` | None |
| 14 | `malabarspice382` | `classic` | `8b5d0346fe` | `8b5d0346fe` | None |
| 15 | `trialcraft` | `classic` | `9c40e6a9e8` | `9c40e6a9e8` | None |
| 16 | `malabarspices` | `harvest` | `8a6157bc9f` | `8a6157bc9f` | None |
| 17 | `allenmedowa` | `editorial` | `118402c8f5` | `118402c8f5` | None |

**Result:** 17/17 stores matched with **0 mismatches**.

## 3. Tested Rollback Procedure
1. **Schema rollback tested:** `php artisan migrate:rollback --step=1` cleanly dropped the 3 new tables without affecting `storefront_contents`, `storefront_content_versions`, `store_theme_settings`, or `vendors`.
2. **Re-apply tested:** `php artisan migrate --force` + re-running `ThemeEditorSettingsService::migrateVendor()` restored the exact same row counts (`store_settings=5`, `store_theme_editor_settings=6`, `store_theme_history=4`).
3. **Code rollback:** `git checkout main` reverts all code changes; legacy `StorefrontContentService` remains untouched and functional.
