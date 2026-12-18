<?php

namespace App\Services;

use App\Exceptions\MissingThemeTemplateException;
use App\Models\StoreThemeSetting;
use App\Models\Theme;
use App\Models\Vendor;
use App\Theme\ThemeContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

class ThemeRuntimeService
{
    private static ?Theme $activeTheme = null;
    private static ?ThemeContext $activeContext = null;
    private static ?Vendor $resolvedVendor = null;
    private static ?Theme $resolvedTheme = null;

    public static function reset(): void
    {
        self::$activeTheme    = null;
        self::$activeContext  = null;
        self::$resolvedVendor = null;
        self::$resolvedTheme  = null;
    }

    public static function setResolved(?Vendor $vendor, ?Theme $theme): void
    {
        self::$resolvedVendor = $vendor;
        self::$resolvedTheme  = $theme;
    }

    public static function resolvedVendor(): ?Vendor
    {
        return self::$resolvedVendor;
    }

    public static function resolvedTheme(): ?Theme
    {
        return self::$resolvedTheme;
    }

    public static function currentTheme(): ?Theme
    {
        return self::$activeTheme;
    }

    public static function assetUrl(string $path): string
    {
        if (!self::$activeTheme) {
            return '/' . ltrim($path, '/');
        }
        return self::$activeTheme->assetUrl($path);
    }

    /**
     * Resolve merged settings (manifest defaults + store overrides) for a store + theme.
     */
    public static function resolveSettings(int $storeId, Theme $theme): array
    {
        $defaults = [];
        foreach ($theme->settingsSchema() as $field) {
            if (isset($field['key'])) {
                $defaults[$field['key']] = $field['default'] ?? null;
            }
        }
        $saved = StoreThemeSetting::where('store_id', $storeId)
            ->where('theme_id', $theme->id)
            ->value('settings');

        return is_array($saved) ? array_merge($defaults, $saved) : $defaults;
    }

    /**
     * Register ONLY the active theme's isolated `theme` view namespace + anonymous component path.
     * No silent fallback path is appended so missing templates are always caught explicitly.
     */
    public static function bindThemePaths(Theme $theme): void
    {
        self::$activeTheme = $theme;

        $viewPaths = [];
        if (is_dir($theme->viewsPath())) {
            $viewPaths[] = $theme->viewsPath();
        }

        View::replaceNamespace('theme', $viewPaths);

        if (is_dir($theme->componentsPath())) {
            Blade::anonymousComponentPath($theme->componentsPath(), 'theme');
        }
    }

    /**
     * Render a theme template strictly with `$kt` (ThemeContext).
     *
     * Missing template policy:
     * - Local / staging / testing: throw MissingThemeTemplateException (never silent).
     * - Production: log a structured warning (theme, store, template) and fall back to default theme.
     *
     * Runtime render error policy:
     * - Log error, record last_error, and fall back to default theme so the store never goes down.
     */
    public static function render(Theme $theme, string $template, ThemeContext $ctx): string
    {
        $defaultTheme = Theme::where('is_default', true)->where('status', 'active')->first();
        self::bindThemePaths($theme);
        self::$activeContext = $ctx;

        // Inject ONLY $kt via view composer on theme::*
        View::composer('theme::*', function ($view) {
            if (self::$activeContext !== null) {
                $view->with('kt', self::$activeContext);
            }
        });

        $viewName  = 'theme::' . $template;
        $storeSlug = (string) ($ctx->store['subdomain'] ?? $ctx->store['slug'] ?? '');

        if (!View::exists($viewName)) {
            if (!app()->environment('production')) {
                throw new MissingThemeTemplateException($theme->slug, $theme->version, $template, $storeSlug ?: null);
            }

            Log::warning("Missing theme template [{$theme->slug}@{$theme->version} :: {$template}]", [
                'theme_id'   => $theme->id,
                'theme_slug' => $theme->slug,
                'store_slug' => $storeSlug,
                'template'   => $template,
            ]);

            if ($defaultTheme && $defaultTheme->id !== $theme->id) {
                self::bindThemePaths($defaultTheme);
                if (View::exists($viewName)) {
                    return view($viewName)->render();
                }
            }

            throw new MissingThemeTemplateException($theme->slug, $theme->version, $template, $storeSlug ?: null);
        }

        try {
            return view($viewName)->render();
        } catch (\Throwable $e) {
            Log::error("Dynamic theme render failed [{$theme->slug}@{$theme->version} :: {$template}]", [
                'store_slug' => $storeSlug,
                'template'   => $template,
                'error'      => $e->getMessage(),
            ]);

            $theme->last_error = mb_substr($e->getMessage(), 0, 500);
            $theme->save();

            // Safety net: fall back to default theme if available and different
            if ($defaultTheme && $defaultTheme->id !== $theme->id) {
                self::bindThemePaths($defaultTheme);
                if (View::exists($viewName)) {
                    return view($viewName)->render();
                }
            }

            throw $e;
        }
    }
}
