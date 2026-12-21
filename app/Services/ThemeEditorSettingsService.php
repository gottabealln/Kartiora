<?php

namespace App\Services;

use App\Models\StorefrontContent;
use App\Models\StorefrontContentVersion;
use App\Models\StoreThemeSetting;
use App\Models\Theme;
use App\Models\Vendor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Per-Theme Storefront Editor Settings Service
 *
 * Guarantees strict isolation of theme-specific settings per (store_id, theme_key, status)
 * while sharing seller-authored store content across all themes via `store_settings`.
 */
class ThemeEditorSettingsService
{
    public const CACHE_TTL = 600;
    public const MAX_HISTORY = 15;

    /**
     * Normalize a theme key ('classic', 'editorial', 'boutique', 'harvest', or dynamic theme slug).
     */
    public static function normalizeThemeKey(?string $themeKey, ?Vendor $vendor = null): string
    {
        $k = strtolower(trim((string) $themeKey));
        if ($k === '' && $vendor) {
            if (!empty($vendor->theme_id)) {
                $t = Theme::find((int) $vendor->theme_id);
                if ($t && $t->status === 'active') {
                    return (string) $t->slug;
                }
            }
            $k = strtolower(trim((string) ($vendor->ui_theme ?: 'editorial')));
        }
        if (str_starts_with($k, 'pkg:')) {
            $k = substr($k, 4);
        }
        $builtins = array_keys(config('editor_theme_schemas.builtin_themes', []));
        if (in_array($k, $builtins, true)) {
            return $k;
        }
        $dyn = Theme::where('slug', $k)->where('status', 'active')->first();
        if ($dyn) {
            return (string) $dyn->slug;
        }
        return 'editorial';
    }

    /**
     * List all available themes for the editor (built-ins + active dynamic zip themes).
     */
    public static function availableThemes(): array
    {
        $list = [];
        foreach (config('editor_theme_schemas.builtin_themes', []) as $key => $meta) {
            $list[$key] = [
                'key'      => $key,
                'name'     => $meta['label'],
                'label'    => $meta['label'],
                'kind'     => 'builtin',
                'type'     => 'builtin',
                'sections' => $meta['sections'],
                'schema'   => [],
                'settings' => [],
            ];
        }
        foreach (Theme::where('status', 'active')->orderBy('name')->get() as $t) {
            $manifest = is_array($t->manifest) ? $t->manifest : (json_decode((string) $t->manifest, true) ?: []);
            $settingsDefs = is_array($manifest['settings'] ?? null) ? $manifest['settings'] : [];
            $list[$t->slug] = [
                'key'      => (string) $t->slug,
                'name'     => (string) $t->name,
                'label'    => (string) $t->name,
                'kind'     => 'package',
                'type'     => 'dynamic',
                'theme_id' => (int) $t->id,
                'sections' => ['theme_customizer', 'announcement', 'header', 'footer'],
                'schema'   => $settingsDefs,
                'settings' => $settingsDefs,
            ];
        }
        return $list;
    }

    /**
     * Get the schema metadata for a specific theme key.
     */
    public static function getThemeSchema(string $themeKey): array
    {
        $themes = self::availableThemes();
        return $themes[$themeKey] ?? $themes['editorial'];
    }

    /**
     * Cache key strictly scoped by store_id AND theme_key.
     */
    public static function cacheKey(int $storeId, string $themeKey): string
    {
        return "storefront_theme_pub_{$storeId}_{$themeKey}";
    }

    public static function clearCache(int $storeId, ?string $themeKey = null): void
    {
        StorefrontContentService::clearCache($storeId);
        if ($themeKey !== null) {
            Cache::forget(self::cacheKey($storeId, $themeKey));
            return;
        }
        foreach (array_keys(self::availableThemes()) as $tk) {
            Cache::forget(self::cacheKey($storeId, $tk));
        }
    }

    /**
     * Build theme-specific default settings for a given store + theme.
     */
    public static function themeDefaults(Vendor $vendor, string $themeKey, array $products = []): array
    {
        $base = StorefrontContentService::defaultsForVendor($vendor->toArray(), $products);
        $builtinMeta = config("editor_theme_schemas.builtin_themes.{$themeKey}");

        if (is_array($builtinMeta)) {
            $themeDefs = self::extractThemeSpecific($base);
            foreach (($builtinMeta['defaults'] ?? []) as $sec => $vals) {
                if (is_array($vals) && isset($themeDefs[$sec]) && is_array($themeDefs[$sec])) {
                    $themeDefs[$sec] = array_merge($themeDefs[$sec], $vals);
                } else {
                    $themeDefs[$sec] = $vals;
                }
            }
            return $themeDefs;
        }

        // Dynamic zip theme: build defaults from theme.json settings schema
        $schema = self::getThemeSchema($themeKey);
        $pkgDefaults = [];
        foreach (($schema['schema'] ?? []) as $field) {
            if (!empty($field['key'])) {
                $pkgDefaults[$field['key']] = $field['default'] ?? '';
            }
        }
        $themeDefs = self::extractThemeSpecific($base);
        $themeDefs['theme_customizer'] = $pkgDefaults;
        return $themeDefs;
    }

    /**
     * Split a full storefront content array into [shared, themeSpecific, unknown].
     */
    public static function splitPayload(array $payload): array
    {
        $sharedSpec = config('editor_theme_schemas.shared_keys', []);
        $themeSpec  = config('editor_theme_schemas.theme_specific_keys', []);

        $shared = [];
        $theme  = [];
        $unknown = [];

        foreach ($payload as $section => $val) {
            if ($section === 'theme_customizer' && is_array($val)) {
                $theme['theme_customizer'] = $val;
                continue;
            }
            $sRule = $sharedSpec[$section] ?? null;
            $tRule = $themeSpec[$section] ?? null;

            if ($sRule === '*') {
                $shared[$section] = $val;
                continue;
            }
            if ($tRule === '*') {
                $theme[$section] = $val;
                continue;
            }
            if (is_array($val) && (is_array($sRule) || is_array($tRule))) {
                foreach ($val as $k => $v) {
                    if (is_array($sRule) && in_array($k, $sRule, true)) {
                        $shared[$section][$k] = $v;
                    } elseif (is_array($tRule) && in_array($k, $tRule, true)) {
                        $theme[$section][$k] = $v;
                    } else {
                        $unknown["{$section}.{$k}"] = $v;
                    }
                }
            } else {
                $unknown[$section] = $val;
            }
        }

        return ['shared' => $shared, 'theme' => $theme, 'unknown' => $unknown];
    }

    public static function extractShared(array $full): array
    {
        return self::splitPayload($full)['shared'];
    }

    public static function extractThemeSpecific(array $full): array
    {
        return self::splitPayload($full)['theme'];
    }

    /**
     * Recombine shared store content + theme-specific settings over defaults.
     */
    public static function mergeCombined(array $defaults, array $shared, array $themeSpecific): array
    {
        $merged = StorefrontContentService::mergeWithDefaults($defaults, $shared);
        $merged = StorefrontContentService::mergeWithDefaults($merged, $themeSpecific);
        if (isset($themeSpecific['theme_customizer']) && is_array($themeSpecific['theme_customizer'])) {
            $merged['theme_customizer'] = $themeSpecific['theme_customizer'];
        }
        return $merged;
    }

    /**
     * Load shared store content for a vendor (falls back to vendor defaults).
     */
    public static function getSharedSettings(Vendor $vendor, array $products = []): array
    {
        $defaults = self::extractShared(StorefrontContentService::defaultsForVendor($vendor->toArray(), $products));
        $row = DB::table('store_settings')->where('store_id', $vendor->id)->first();
        if (!$row || empty($row->settings)) {
            return $defaults;
        }
        $decoded = json_decode((string) $row->settings, true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        return StorefrontContentService::mergeWithDefaults($defaults, $decoded);
    }

    /**
     * Load draft (or published, or defaults) settings for a specific (store_id, theme_key).
     */
    public static function getThemeState(Vendor $vendor, string $themeKey, array $products = []): array
    {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);
        $baseDefaults = StorefrontContentService::defaultsForVendor($vendor->toArray(), $products);
        $themeDefs    = self::themeDefaults($vendor, $themeKey, $products);
        $shared       = self::getSharedSettings($vendor, $products);

        $draftRow = DB::table('store_theme_editor_settings')
            ->where('store_id', $vendor->id)
            ->where('theme_key', $themeKey)
            ->where('status', 'draft')
            ->first();

        $pubRow = DB::table('store_theme_editor_settings')
            ->where('store_id', $vendor->id)
            ->where('theme_key', $themeKey)
            ->where('status', 'published')
            ->first();

        $themeData = $themeDefs;
        $activeRow = $draftRow ?: $pubRow;
        if ($activeRow && !empty($activeRow->settings)) {
            $dec = json_decode((string) $activeRow->settings, true);
            if (is_array($dec)) {
                $themeData = self::mergeCombined($themeDefs, [], $dec);
            }
        }

        $combined = self::mergeCombined($baseDefaults, $shared, $themeData);
        $version  = (int) ($draftRow->version ?? $pubRow->version ?? 1);
        $etag     = (string) ($draftRow->etag ?? $pubRow->etag ?? md5(json_encode($combined)));

        return [
            'theme_key'         => $themeKey,
            'schema'            => self::getThemeSchema($themeKey),
            'draft'             => $combined,
            'shared'            => $shared,
            'theme_settings'    => $themeData,
            'version'           => $version,
            'etag'              => $etag,
            'published_version' => (int) ($pubRow->version ?? 0),
            'published_at'      => $pubRow && $pubRow->updated_at ? date('M j, Y · g:i A', strtotime((string) $pubRow->updated_at)) : null,
            'versions'          => self::listHistory($vendor->id, $themeKey),
        ];
    }

    /**
     * Load published settings for live storefront rendering (cached by store_id + theme_key).
     */
    public static function getPublishedForStorefront(Vendor $vendor, string $themeKey, array $products = []): array
    {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);
        $cacheKey = self::cacheKey((int) $vendor->id, $themeKey);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vendor, $themeKey, $products) {
            $baseDefaults = StorefrontContentService::defaultsForVendor($vendor->toArray(), $products);
            $themeDefs    = self::themeDefaults($vendor, $themeKey, $products);
            $shared       = self::getSharedSettings($vendor, $products);

            $pubRow = DB::table('store_theme_editor_settings')
                ->where('store_id', $vendor->id)
                ->where('theme_key', $themeKey)
                ->where('status', 'published')
                ->first();

            if ($pubRow && !empty($pubRow->settings)) {
                $dec = json_decode((string) $pubRow->settings, true);
                if (is_array($dec)) {
                    $themeData = self::mergeCombined($themeDefs, [], $dec);
                    return self::mergeCombined($baseDefaults, $shared, $themeData);
                }
            }

            // Backward-compatible fallback to legacy storefront_contents if not yet migrated
            return StorefrontContentService::getPublished($vendor, $products);
        });
    }

    /**
     * Validate unknown keys & types against the theme schema, then save draft for (store_id, theme_key).
     */
    public static function saveDraft(
        Vendor $vendor,
        string $themeKey,
        array $payload,
        array $products = [],
        ?string $expectedEtag = null,
        ?int $userId = null
    ): array {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);
        $split    = self::splitPayload($payload);

        // Reject unknown top-level/nested keys
        if (!empty($split['unknown'])) {
            return [
                'ok'    => false,
                'code'  => 422,
                'error' => 'Unknown setting keys rejected: ' . implode(', ', array_keys($split['unknown'])),
            ];
        }

        // Validate dynamic zip theme customizer keys if present
        $schema = self::getThemeSchema($themeKey);
        if ($schema['kind'] === 'package' && isset($split['theme']['theme_customizer'])) {
            $allowed = [];
            foreach ($schema['schema'] as $f) {
                if (!empty($f['key'])) $allowed[$f['key']] = $f;
            }
            foreach ($split['theme']['theme_customizer'] as $k => $v) {
                if (!isset($allowed[$k])) {
                    return ['ok' => false, 'code' => 422, 'error' => "Unknown theme setting key: {$k}"];
                }
            }
        }

        // Optimistic concurrency check (prevents stale overwrites during fast switches)
        $existingDraft = DB::table('store_theme_editor_settings')
            ->where('store_id', $vendor->id)
            ->where('theme_key', $themeKey)
            ->where('status', 'draft')
            ->first();

        if ($expectedEtag !== null && $expectedEtag !== '' && $existingDraft && !empty($existingDraft->etag) && $existingDraft->etag !== $expectedEtag) {
            return [
                'ok'    => false,
                'code'  => 409,
                'error' => 'Stale draft version detected. Reloaded latest settings for this theme.',
            ];
        }

        $defaults  = StorefrontContentService::defaultsForVendor($vendor->toArray(), $products);
        $sanitized = StorefrontContentService::validateAndSanitize($payload, $defaults);
        $cleanSplit = self::splitPayload($sanitized);
        if (isset($split['theme']['theme_customizer'])) {
            $cleanSplit['theme']['theme_customizer'] = $split['theme']['theme_customizer'];
        }

        $newVersion = ((int) ($existingDraft->version ?? 0)) + 1;
        $newEtag    = hash('sha256', $vendor->id . '|' . $themeKey . '|' . $newVersion . '|' . json_encode($cleanSplit['theme']));

        DB::transaction(function () use ($vendor, $themeKey, $cleanSplit, $newVersion, $newEtag, $userId) {
            DB::table('store_settings')->updateOrInsert(
                ['store_id' => $vendor->id],
                [
                    'settings'   => json_encode($cleanSplit['shared']),
                    'updated_by' => $userId,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            DB::table('store_theme_editor_settings')->updateOrInsert(
                ['store_id' => $vendor->id, 'theme_key' => $themeKey, 'status' => 'draft'],
                [
                    'settings'       => json_encode($cleanSplit['theme']),
                    'schema_version' => (string) config('editor_theme_schemas.schema_version', '1'),
                    'version'        => $newVersion,
                    'etag'           => $newEtag,
                    'updated_by'     => $userId,
                    'updated_at'     => now(),
                    'created_at'     => now(),
                ]
            );
        });

        $state = self::getThemeState($vendor, $themeKey, $products);
        return [
            'ok'       => true,
            'draft'    => $state['draft'],
            'version'  => $state['version'],
            'etag'     => $state['etag'],
            'theme_key'=> $themeKey,
            'saved_at' => now()->format('g:i:s A'),
        ];
    }

    /**
     * Publish a specific theme's draft settings and activate that theme in ONE transaction.
     */
    public static function publish(
        Vendor $vendor,
        string $themeKey,
        ?array $payload = null,
        ?string $label = null,
        array $products = [],
        ?int $userId = null
    ): array {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);

        if (is_array($payload)) {
            $saved = self::saveDraft($vendor, $themeKey, $payload, $products, null, $userId);
            if (empty($saved['ok'])) {
                return $saved;
            }
        }

        $state  = self::getThemeState($vendor, $themeKey, $products);
        $schema = self::getThemeSchema($themeKey);

        $pubVersion = 1;
        DB::transaction(function () use ($vendor, $themeKey, $state, $schema, $label, $userId, &$pubVersion) {
            $existingPub = DB::table('store_theme_editor_settings')
                ->where('store_id', $vendor->id)
                ->where('theme_key', $themeKey)
                ->where('status', 'published')
                ->first();

            $pubVersion = ((int) ($existingPub->version ?? 0)) + 1;
            $pubEtag    = hash('sha256', $vendor->id . '|' . $themeKey . '|pub|' . $pubVersion . '|' . json_encode($state['theme_settings']));

            DB::table('store_theme_editor_settings')->updateOrInsert(
                ['store_id' => $vendor->id, 'theme_key' => $themeKey, 'status' => 'published'],
                [
                    'settings'       => json_encode($state['theme_settings']),
                    'schema_version' => (string) config('editor_theme_schemas.schema_version', '1'),
                    'version'        => $pubVersion,
                    'etag'           => $pubEtag,
                    'updated_by'     => $userId,
                    'updated_at'     => now(),
                    'created_at'     => now(),
                ]
            );

            // Per-theme history snapshot
            DB::table('store_theme_history')->insert([
                'store_id'       => $vendor->id,
                'theme_key'      => $themeKey,
                'version_number' => $pubVersion,
                'label'          => $label ? mb_substr(trim($label), 0, 140) : ('Published v' . $pubVersion),
                'snapshot'       => json_encode($state['theme_settings']),
                'created_by'     => $userId,
                'created_at'     => now(),
            ]);

            // Prune old history beyond MAX_HISTORY for this (store_id, theme_key)
            $oldIds = DB::table('store_theme_history')
                ->where('store_id', $vendor->id)
                ->where('theme_key', $themeKey)
                ->orderByDesc('version_number')
                ->skip(self::MAX_HISTORY)
                ->take(100)
                ->pluck('id');
            if ($oldIds->isNotEmpty()) {
                DB::table('store_theme_history')->whereIn('id', $oldIds)->delete();
            }

            // Activate theme on vendor
            if ($schema['kind'] === 'package' && !empty($schema['theme_id'])) {
                $vendor->theme_id = (int) $schema['theme_id'];
                $vendor->save();
                // Sync dynamic theme settings to store_theme_settings so $kt->setting() reads it
                StoreThemeSetting::updateOrCreate(
                    ['store_id' => $vendor->id, 'theme_id' => (int) $schema['theme_id']],
                    ['settings' => $state['theme_settings']['theme_customizer'] ?? []]
                );
            } else {
                $vendor->ui_theme = $themeKey;
                $vendor->theme_id = null;
                $vendor->save();
            }

            // Keep legacy storefront_contents in sync for the currently active theme (zero breakage)
            StorefrontContent::updateOrCreate(
                ['vendor_id' => $vendor->id],
                [
                    'draft_json'        => $state['draft'],
                    'published_json'    => $state['draft'],
                    'published_version' => $pubVersion,
                    'published_at'      => now(),
                ]
            );
        });

        self::clearCache((int) $vendor->id, $themeKey);

        return [
            'ok'                => true,
            'theme_key'         => $themeKey,
            'draft'             => $state['draft'],
            'published_version' => $pubVersion,
            'published_at'      => now()->format('M j, Y · g:i A'),
            'versions'          => self::listHistory($vendor->id, $themeKey),
        ];
    }

    /**
     * Discard draft changes for a single theme (revert draft to that theme's published version).
     */
    public static function discardDraft(Vendor $vendor, string $themeKey, array $products = []): array
    {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);
        $pubRow = DB::table('store_theme_editor_settings')
            ->where('store_id', $vendor->id)
            ->where('theme_key', $themeKey)
            ->where('status', 'published')
            ->first();

        if ($pubRow) {
            DB::table('store_theme_editor_settings')->updateOrInsert(
                ['store_id' => $vendor->id, 'theme_key' => $themeKey, 'status' => 'draft'],
                [
                    'settings'   => $pubRow->settings,
                    'version'    => ((int) $pubRow->version) + 1,
                    'etag'       => hash('sha256', $vendor->id . '|' . $themeKey . '|discard|' . time()),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        } else {
            DB::table('store_theme_editor_settings')
                ->where('store_id', $vendor->id)
                ->where('theme_key', $themeKey)
                ->where('status', 'draft')
                ->delete();
        }

        $state = self::getThemeState($vendor, $themeKey, $products);

        // Mirror reset draft to legacy storefront_contents for backward compatibility
        if (\Illuminate\Support\Facades\Schema::hasTable('storefront_contents')) {
            DB::table('storefront_contents')->updateOrInsert(
                ['vendor_id' => $vendor->id],
                ['draft_json' => json_encode($state['draft']), 'updated_at' => now()]
            );
        }

        return $state;
    }

    /**
     * Reset ONLY the selected theme's settings to that theme's factory defaults (shared content untouched).
     */
    public static function resetThemeToDefaults(Vendor $vendor, string $themeKey, array $products = [], ?int $userId = null): array
    {
        $themeKey  = self::normalizeThemeKey($themeKey, $vendor);
        $themeDefs = self::themeDefaults($vendor, $themeKey, $products);
        $etag      = hash('sha256', $vendor->id . '|' . $themeKey . '|reset|' . microtime(true));

        DB::table('store_theme_editor_settings')->updateOrInsert(
            ['store_id' => $vendor->id, 'theme_key' => $themeKey, 'status' => 'draft'],
            [
                'settings'       => json_encode($themeDefs),
                'schema_version' => (string) config('editor_theme_schemas.schema_version', '1'),
                'version'        => 1,
                'etag'           => $etag,
                'updated_by'     => $userId,
                'updated_at'     => now(),
                'created_at'     => now(),
            ]
        );

        $state = self::getThemeState($vendor, $themeKey, $products);

        // Mirror reset draft to legacy storefront_contents for backward compatibility
        if (\Illuminate\Support\Facades\Schema::hasTable('storefront_contents')) {
            DB::table('storefront_contents')->updateOrInsert(
                ['vendor_id' => $vendor->id],
                ['draft_json' => json_encode($state['draft']), 'updated_at' => now()]
            );
        }

        return $state;
    }

    /**
     * Copy compatible theme-specific settings from $sourceThemeKey into $targetThemeKey's draft.
     */
    public static function copyFromTheme(Vendor $vendor, string $sourceThemeKey, string $targetThemeKey, array $products = [], ?int $userId = null): array
    {
        $srcKey = self::normalizeThemeKey($sourceThemeKey, $vendor);
        $dstKey = self::normalizeThemeKey($targetThemeKey, $vendor);

        $srcState = self::getThemeState($vendor, $srcKey, $products);
        $dstState = self::getThemeState($vendor, $dstKey, $products);

        $copiedKeys = [];
        $merged     = $dstState['theme_settings'];

        foreach ($srcState['theme_settings'] as $sec => $val) {
            if ($sec === 'theme_customizer') continue;
            if (!array_key_exists($sec, $merged)) continue;
            if (is_array($val) && is_array($merged[$sec])) {
                foreach ($val as $k => $v) {
                    if (array_key_exists($k, $merged[$sec]) && gettype($v) === gettype($merged[$sec][$k])) {
                        $merged[$sec][$k] = $v;
                        $copiedKeys[] = "{$sec}.{$k}";
                    }
                }
            } elseif (gettype($val) === gettype($merged[$sec])) {
                $merged[$sec] = $val;
                $copiedKeys[] = $sec;
            }
        }

        $etag = hash('sha256', $vendor->id . '|' . $dstKey . '|copy|' . microtime(true));
        DB::table('store_theme_editor_settings')->updateOrInsert(
            ['store_id' => $vendor->id, 'theme_key' => $dstKey, 'status' => 'draft'],
            [
                'settings'       => json_encode($merged),
                'schema_version' => (string) config('editor_theme_schemas.schema_version', '1'),
                'version'        => ((int) $dstState['version']) + 1,
                'etag'           => $etag,
                'updated_by'     => $userId,
                'updated_at'     => now(),
                'created_at'     => now(),
            ]
        );

        $newState = self::getThemeState($vendor, $dstKey, $products);
        return [
            'ok'          => true,
            'copied_keys' => $copiedKeys,
            'state'       => $newState,
        ];
    }

    /**
     * List per-theme history snapshots.
     */
    public static function listHistory(int $storeId, string $themeKey): array
    {
        return DB::table('store_theme_history')
            ->where('store_id', $storeId)
            ->where('theme_key', $themeKey)
            ->orderByDesc('version_number')
            ->limit(self::MAX_HISTORY)
            ->get()
            ->map(fn ($r) => [
                'id'             => (int) $r->id,
                'version_number' => (int) $r->version_number,
                'label'          => (string) ($r->label ?: ('v' . $r->version_number)),
                'theme_key'      => (string) $r->theme_key,
                'created_at'     => $r->created_at ? date('M j, Y · g:i A', strtotime((string) $r->created_at)) : '',
            ])
            ->all();
    }

    /**
     * Restore a per-theme history snapshot into that theme's draft.
     */
    public static function restoreHistory(Vendor $vendor, string $themeKey, int $historyId, array $products = [], ?int $userId = null): ?array
    {
        $themeKey = self::normalizeThemeKey($themeKey, $vendor);
        $row = DB::table('store_theme_history')
            ->where('id', $historyId)
            ->where('store_id', $vendor->id)
            ->where('theme_key', $themeKey)
            ->first();

        if (!$row) {
            return null;
        }

        $etag = hash('sha256', $vendor->id . '|' . $themeKey . '|restore|' . $historyId . '|' . microtime(true));
        DB::table('store_theme_editor_settings')->updateOrInsert(
            ['store_id' => $vendor->id, 'theme_key' => $themeKey, 'status' => 'draft'],
            [
                'settings'       => $row->snapshot,
                'schema_version' => (string) config('editor_theme_schemas.schema_version', '1'),
                'version'        => ((int) $row->version_number) + 1,
                'etag'           => $etag,
                'updated_by'     => $userId,
                'updated_at'     => now(),
                'created_at'     => now(),
            ]
        );

        return [
            'version_number' => (int) $row->version_number,
            'state'          => self::getThemeState($vendor, $themeKey, $products),
        ];
    }

    /**
     * Idempotent, zero-data-loss migration of a vendor's legacy `storefront_contents`
     * into `store_settings` + `store_theme_editor_settings` for their active theme.
     */
    public static function migrateVendor(Vendor $vendor): array
    {
        $activeTheme = self::normalizeThemeKey(null, $vendor);
        $legacy      = StorefrontContent::where('vendor_id', $vendor->id)->first();
        $unmapped    = [];

        if ($legacy) {
            $pubRaw   = is_array($legacy->published_json) ? $legacy->published_json : (json_decode((string) $legacy->published_json, true) ?: []);
            $draftRaw = is_array($legacy->draft_json) ? $legacy->draft_json : (json_decode((string) $legacy->draft_json, true) ?: []);

            $pubSplit   = self::splitPayload($pubRaw);
            $draftSplit = self::splitPayload($draftRaw);
            $unmapped   = array_merge($pubSplit['unknown'], $draftSplit['unknown']);

            $shared = !empty($draftSplit['shared']) ? $draftSplit['shared'] : $pubSplit['shared'];
            DB::table('store_settings')->updateOrInsert(
                ['store_id' => $vendor->id],
                [
                    'settings'        => json_encode($shared),
                    'legacy_unmapped' => !empty($unmapped) ? json_encode($unmapped) : null,
                    'updated_at'      => now(),
                    'created_at'      => now(),
                ]
            );

            if (!empty($pubSplit['theme'])) {
                DB::table('store_theme_editor_settings')->updateOrInsert(
                    ['store_id' => $vendor->id, 'theme_key' => $activeTheme, 'status' => 'published'],
                    [
                        'settings'       => json_encode($pubSplit['theme']),
                        'schema_version' => '1',
                        'version'        => max(1, (int) ($legacy->published_version ?? 1)),
                        'etag'           => hash('sha256', $vendor->id . '|' . $activeTheme . '|migrated-pub'),
                        'updated_at'     => now(),
                        'created_at'     => now(),
                    ]
                );
            }

            if (!empty($draftSplit['theme'])) {
                DB::table('store_theme_editor_settings')->updateOrInsert(
                    ['store_id' => $vendor->id, 'theme_key' => $activeTheme, 'status' => 'draft'],
                    [
                        'settings'       => json_encode($draftSplit['theme']),
                        'schema_version' => '1',
                        'version'        => max(1, (int) ($legacy->published_version ?? 1)),
                        'etag'           => hash('sha256', $vendor->id . '|' . $activeTheme . '|migrated-draft'),
                        'updated_at'     => now(),
                        'created_at'     => now(),
                    ]
                );
            }
        }

        // Also migrate legacy storefront_content_versions into per-theme store_theme_history
        $legacyVers = StorefrontContentVersion::where('vendor_id', $vendor->id)->orderBy('version_number')->get();
        foreach ($legacyVers as $lv) {
            $tKey = self::normalizeThemeKey((string) ($lv->ui_theme ?: $activeTheme), $vendor);
            $exists = DB::table('store_theme_history')
                ->where('store_id', $vendor->id)
                ->where('theme_key', $tKey)
                ->where('version_number', (int) $lv->version_number)
                ->exists();
            if (!$exists) {
                $raw = is_array($lv->content_json) ? $lv->content_json : (json_decode((string) $lv->content_json, true) ?: []);
                $sp  = self::splitPayload($raw);
                DB::table('store_theme_history')->insert([
                    'store_id'       => $vendor->id,
                    'theme_key'      => $tKey,
                    'version_number' => (int) $lv->version_number,
                    'label'          => (string) ($lv->label ?: ('v' . $lv->version_number)),
                    'snapshot'       => json_encode($sp['theme']),
                    'created_at'     => $lv->created_at ?: now(),
                ]);
            }
        }

        return [
            'vendor_id'    => (int) $vendor->id,
            'subdomain'    => (string) $vendor->subdomain,
            'active_theme' => $activeTheme,
            'had_legacy'   => (bool) $legacy,
            'unmapped_cnt' => count($unmapped),
        ];
    }
}
