# Storefront Editor — Per-Theme Settings Diagnosis

**Date:** 2026-12-21  
**Branch:** `fix/per-theme-editor-settings`  
**Backup Snapshot:** `backups/editor_settings_backup_20261221_050406.json`

## End-to-End Flow Mapped

1. **UI (`resources/views/admin/editor.blade.php`)**:
   - Top theme bar renders built-in tabs (`classic`, `editorial`, `boutique`, `harvest`) plus uploaded active dynamic themes (`Theme::where('status', 'active')` — e.g. `ivory-studio`, `midnight-luxe`).
   - Left sidebar renders one static hardcoded set of accordion panels (Announcement Bar, Header & Logo, Hero & Banners, Categories Section, Product Sections, Promo / Deal Block, Custom Offer Banners, Footer & Policies, Floating Widgets, Section Order & Visibility).
   - Theme tab click (`[data-theme]`, line 781) only toggles `currentTheme` in JS and reloads the preview iframe — it does **not** fetch per-theme settings, does **not** reset editor form state, and does **not** cancel any pending debounced autosave.
2. **API (`app/Http/Controllers/StorefrontEditorController.php`)**:
   - `GET /admin/editor/state` — returns a single `draft` JSON blob from `storefront_contents` keyed only by `vendor_id` (ignores theme).
   - `POST /admin/editor/draft` — saves `content` into `storefront_contents.draft_json` keyed only by `vendor_id` (no `theme_key`, no ETag/version check).
   - `POST /admin/editor/publish` — publishes `storefront_contents.published_json`, sets `vendors.ui_theme`, and writes a row to `storefront_content_versions` (which stores `ui_theme` on the row, but `listVersions()` returns all themes mixed together!).
   - `POST /admin/editor/preview` — only supports built-in themes (`classic`, `editorial`, `boutique`, `harvest`) and ignores dynamic zip themes (`ivory-studio`, `midnight-luxe`).
3. **Storage**:
   - `storefront_contents`: `(id, vendor_id, draft_json, published_json, published_version, published_at)` — **single shared bucket per store** with no `theme_key` column.
   - `storefront_content_versions`: `(id, vendor_id, version_number, label, ui_theme, content_json)` — single sequence per store; history is not filtered per theme.
   - `store_theme_settings`: `(id, store_id, theme_id, settings)` — only used by dynamic zip themes via `ThemeController`, with no `status` (`draft`/`published`) split and no integration with Storefront Editor.
4. **Caching (`app/Services/StorefrontContentService.php`)**:
   - `cacheKey(int $vendorId)` returns `"storefront_content_pub_{$vendorId}"` — **does not include `theme_key`**!

## Root Causes Found (with Evidence)

| # | Root Cause | Evidence |
|---|---|---|
| 1 | **Single shared settings bucket per store** | `storefront_contents` has only `vendor_id` (`draft_json`, `published_json`). Switching from Artisan to Classic or Editorial reads and overwrites the exact same row. |
| 2 | **Frontend state never resets or re-fetches on theme switch** | `resources/views/admin/editor.blade.php:781` updates `currentTheme` and refreshes the preview, leaving the previous theme's form values in `state` and DOM inputs — so saving writes the old theme's values under the new theme. |
| 3 | **Autosave race condition on theme switch** | Pending debounced autosave timer is not cancelled or flushed to the outgoing theme before switching `currentTheme`, allowing an in-flight save to land on the wrong theme. |
| 4 | **One hardcoded section list for all themes** | `editor.blade.php` renders identical hardcoded panels regardless of whether the selected theme is Classic, Editorial, Boutique, Artisan, Ivory Studio, or Midnight Luxe. |
| 5 | **Draft, published & history not scoped per theme** | `StorefrontEditorController::saveDraft`, `discard`, `revert`, `restore`, and `listVersions` operate on `vendor_id` alone without `theme_key` or optimistic concurrency (`version`/`etag`). |
| 6 | **Preview does not support dynamic zip themes or per-theme draft isolation** | `StorefrontEditorController::preview()` line 343 hardcodes `['classic', 'editorial', 'boutique', 'harvest']`, silently falling back to `editorial` for `ivory-studio` / `midnight-luxe`. |
| 7 | **Cache key omits theme identifier** | `StorefrontContentService::cacheKey($vendorId)` omits `theme_key`, risking stale/cross-theme reads. |
| 8 | **Shared store content mixed with theme-specific styling** | Store name, logo, contact details, announcement text, hero slides, and footer links live inside the same JSON object as theme-specific colors, visibility toggles, and section ordering. |
