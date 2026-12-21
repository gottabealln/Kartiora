# Kartiora Bug Register

**Branch:** `fix/automated-bug-hunt`  
**Baseline Tag:** `pre-bughunt-20261221`  
**DB Backup:** `backups/kartiora_bughunt_backup_20261221.sql` (1,150,162 bytes)

## Fixed Bugs

| ID | Area | Severity | Description | Root Cause | Fix | Test Added / Verified | Status |
|---|---|---|---|---|---|---|---|
| BUG-001 | Config / PHP 8.5 | Medium | 40 deprecation warnings (`PDO::MYSQL_ATTR_SSL_CA is deprecated since 8.5`) across every DB-backed test and request | `config/database.php:61,81` used legacy `PDO::MYSQL_ATTR_SSL_CA` instead of `Pdo\Mysql::ATTR_SSL_CA` | Guarded with `defined('Pdo\Mysql::ATTR_SSL_CA') ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA` | Full PHPUnit suite (0 deprecations) | Fixed |
| BUG-002 | Storefront Editor | High | `Undefined array key "name"` 500 error on `GET /admin/editor` | `ThemeEditorSettingsService::availableThemes()` returned `label`/`kind`/`schema` while `editor.blade.php` expected `name`/`type`/`settings` | Aligned `availableThemes()` to return both key sets + defensive fallback in Blade | `StorefrontEditorPerThemeTest` | Fixed |
| BUG-003 | Storefront Editor | High | All editing panels hidden on `/admin/editor` | `applySchemaPanels()` mapped string section keys with `s => s.key`, producing `[undefined]` | Handled both string keys and `{key}` objects in `editor.blade.php` | Verified in browser & tests | Fixed |
| BUG-004 | Seller Studio & Storefront | High | `Undefined array key "ui_theme"` 500 error on `/admin/store` and storefront layouts | Ternary `in_array($vendor['ui_theme'] ?? 'editorial', ...) ? $vendor['ui_theme'] : 'editorial'` read `$vendor['ui_theme']` without `??` when absent | Safely defaulted `$vendor['ui_theme'] ?? ...` in `studio.blade.php:358`, `storefront.blade.php:54`, and `StorefrontController.php:150` | `BugHuntRegressionTest::test_admin_store_handles_missing_ui_theme_gracefully` | Fixed |
| BUG-005 | Storefront Editor | Medium | `StorefrontEditorTest` regression after per-theme refactor (`revert` did not mirror reset draft to legacy `storefront_contents`) | `ThemeEditorSettingsService::resetThemeToDefaults()` only updated `store_theme_editor_settings` | Mirrored reset draft to `storefront_contents` for backward compatibility | `StorefrontEditorTest` | Fixed |
| BUG-006 | Public / Tests | Low | `ExampleTest` failed expecting `GET /` to redirect to `/login` | Landing page was promoted to `GET /` (`200 OK`) | Updated `ExampleTest` to assert `200` on `GET /` | `ExampleTest` + `BugHuntRegressionTest` | Fixed |

## Needs Owner Decision (Not Auto-Changed)

1. **`AuthAndTenancyTest::test_partner_white_label_portal_renders_dynamic_palette_and_logs_in` (302 on `/partner/apex-digital-commerce`):** `PartnerPortalController::show()` redirects to `/reseller/login` when the slug lookup doesn't match the seeded reseller's `reseller_code`/`custom_domain`. Confirm whether `/partner/{slug}` should match by slugified `business_name` in addition to `reseller_code`/`custom_domain`.
2. **`ResellerConsoleTest::test_authenticated_reseller_can_access_all_8_tabs_and_gateway` (302 on one reseller tab):** One of the 8 reseller tabs redirects based on reseller tier/permissions. Confirm intended tab access matrix for the seeded demo reseller.
3. **`DynamicThemeSystemTest` fixture templates:** The theme installer now enforces the full required template list from `config/themes.php`, so the legacy test helper `validThemeFiles()` (which only packs 5 templates) fails install validation as designed. Confirm whether to expand the test fixture to pack all required templates.
