<?php

use App\Services\ThemeService;

if (!function_exists('h')) {
    function h(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('appBasePath')) {
    function appBasePath(): string
    {
        return '/';
    }
}

if (!function_exists('makeInitials')) {
    function makeInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name));
        $initials = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $initials .= strtoupper(substr($w, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }
        return $initials ?: 'SB';
    }
}

if (!function_exists('assetUrl')) {
    function assetUrl(?string $path, string $prefix = ''): string
    {
        if (!$path) {
            return '';
        }
        if (preg_match('#^(https?://|data:image/)#i', $path)) {
            return $path;
        }
        return $prefix . ltrim($path, '/');
    }
}

if (!function_exists('formatINR')) {
    function formatINR(float $amount): string
    {
        $isWhole = abs($amount - round($amount)) < 0.005;
        return '₹' . number_format($amount, $isWhole ? 0 : 2);
    }
}

if (!function_exists('sanitizeHexColor')) {
    function sanitizeHexColor(?string $hex, string $fallback): string
    {
        return ThemeService::sanitizeHexColor($hex, $fallback);
    }
}

if (!function_exists('blendHex')) {
    function blendHex(string $hex, float $amount): string
    {
        return ThemeService::blendHex($hex, $amount);
    }
}

if (!function_exists('renderVendorThemeStyle')) {
    function renderVendorThemeStyle(array $vendor): string
    {
        return ThemeService::renderVendorThemeStyle($vendor);
    }
}

if (!function_exists('getOrderStatuses')) {
    function getOrderStatuses(): array
    {
        return \App\Services\OrderService::getOrderStatuses();
    }
}

if (!function_exists('getOrderStatusMeta')) {
    function getOrderStatusMeta(string $status): array
    {
        return \App\Services\OrderService::getOrderStatusMeta($status);
    }
}

if (!function_exists('getResellerSlug')) {
    function getResellerSlug(array $reseller): string
    {
        return \App\Services\ResellerHelperService::getSlug($reseller);
    }
}

if (!function_exists('calculateResellerCommercials')) {
    function calculateResellerCommercials(float $basePrice, float $sellingPrice, float $sharePct = 60.0, float $gstPct = 18.0): array
    {
        return \App\Services\ResellerHelperService::calculateCommercials($basePrice, $sellingPrice, $sharePct, $gstPct);
    }
}

if (!function_exists('ensureResellerCustomerStore')) {
    function ensureResellerCustomerStore($pdo, array $customer, array $reseller): string
    {
        return \App\Services\ResellerHelperService::ensureCustomerStore($customer, $reseller);
    }
}

if (!function_exists('getPlanPrice')) {
    function getPlanPrice(string $tier, string $cycle = 'monthly', $pdo = null): float
    {
        $plans = \App\Services\PlanCatalogService::getPlanCatalog();
        $plan  = $plans[$tier] ?? $plans['starter'];
        return $cycle === 'yearly' ? (float) $plan['yearly_price'] : (float) $plan['monthly_price'];
    }
}

if (!function_exists('getFeatureDefinitions')) {
    function getFeatureDefinitions(): array
    {
        return \App\Services\PlanCatalogService::getFeatureDefinitions();
    }
}

if (!function_exists('getActiveBannerOffer')) {
    function getActiveBannerOffer($pdo = null): ?array
    {
        return \App\Services\PlanCatalogService::getActiveBannerOffer();
    }
}


if (!function_exists('theme_asset')) {
    function theme_asset(string $path): string
    {
        return \App\Services\ThemeRuntimeService::assetUrl($path);
    }
}


if (!function_exists('theme_view')) {
    /**
     * Render a storefront/buyer template through the active dynamic theme (`theme::*`)
     * when the resolved store has an active dynamic theme, otherwise render the legacy fallback view.
     */
    function theme_view(
        string $template,
        array $pageData = [],
        ?string $fallbackView = null,
        array $fallbackData = [],
        ?\App\Models\Vendor $vendor = null,
        int $status = 200
    ): \Illuminate\Http\Response|\Illuminate\Contracts\View\View {
        $resolvedVendor = $vendor ?? \App\Services\ThemeRuntimeService::resolvedVendor();
        $activeTheme    = \App\Services\ThemeRuntimeService::resolvedTheme();

        if (!$activeTheme && $resolvedVendor && !empty($resolvedVendor->theme_id) && !request()->filled('theme')) {
            $activeTheme = \App\Models\Theme::where('id', (int) $resolvedVendor->theme_id)
                ->where('status', 'active')
                ->first();
        }

        if ($activeTheme && $resolvedVendor) {
            $ctx  = \App\Http\Controllers\ThemeController::buildVendorContext($resolvedVendor, $activeTheme, $pageData);
            $html = \App\Services\ThemeRuntimeService::render($activeTheme, $template, $ctx);
            return response($html, $status);
        }

        if ($fallbackView !== null) {
            return response()->view($fallbackView, $fallbackData, $status);
        }

        abort(404);
    }
}
