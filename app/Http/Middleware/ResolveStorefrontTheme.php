<?php

namespace App\Http\Middleware;

use App\Models\Theme;
use App\Models\Vendor;
use App\Services\ThemeRuntimeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStorefrontTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        ThemeRuntimeService::reset();

        $rawSlug = (string) ($request->route('slug') ?: $request->query('store', ''));
        $cleanSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($rawSlug)));

        $vendor = null;
        if ($cleanSlug !== '') {
            $vendor = Vendor::where('subdomain', $cleanSlug)->first();
        } elseif ($request->route('slug')) {
            $vendor = Vendor::orderBy('id')->first();
        }

        $activeTheme = null;
        if ($vendor && !empty($vendor->theme_id) && !$request->filled('theme')) {
            $activeTheme = Theme::where('id', (int) $vendor->theme_id)
                ->where('status', 'active')
                ->first();
        }

        $request->attributes->set('storefront_vendor', $vendor);
        $request->attributes->set('storefront_theme', $activeTheme);

        ThemeRuntimeService::setResolved($vendor, $activeTheme);

        if ($activeTheme) {
            ThemeRuntimeService::bindThemePaths($activeTheme);
        }

        return $next($request);
    }
}
