<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManifestController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $appId       = './?app=smartb-platform';
        $name        = 'Kartiora — Smart Stores';
        $shortName   = 'Kartiora';
        $description = 'Launch, shop, and manage multi-vendor storefronts seamlessly on Kartiora.';
        $startUrl    = './login';
        $themeColor  = '#003B95';
        $bgColor     = '#F4F7FC';
        $shortcuts   = [];
        $icons       = [
            ['src' => './assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ['src' => './assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ];

        $slug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim((string) $request->query('store', ''))));

        if ($slug !== '') {
            $v = Vendor::where('subdomain', $slug)->first(['name', 'subdomain', 'tagline', 'theme_primary', 'logo_path']);
            if ($v) {
                $storeQ      = urlencode($v->subdomain);
                $appId       = './?app=store-' . $v->subdomain;
                $name        = $v->name;
                $shortName   = mb_substr($v->name, 0, 14);
                $description = $v->tagline ?: ('Shop directly from ' . $v->name . '.');
                $startUrl    = './store/' . $storeQ;
                $themeColor  = $v->theme_primary ?: '#003B95';

                if (!empty($v->logo_path)) {
                    $logoSrc = preg_match('#^https?://#i', $v->logo_path) ? $v->logo_path : ('./' . ltrim($v->logo_path, '/'));
                    $ext     = strtolower(pathinfo(parse_url($logoSrc, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                    $mime    = match ($ext) {
                        'svg'         => 'image/svg+xml',
                        'jpg', 'jpeg' => 'image/jpeg',
                        'webp'        => 'image/webp',
                        default       => 'image/png',
                    };
                    array_unshift($icons, [
                        'src'     => $logoSrc,
                        'sizes'   => $ext === 'svg' ? 'any' : '512x512',
                        'type'    => $mime,
                        'purpose' => 'any',
                    ]);
                }

                $shortcuts = [
                    ['name' => 'All Products', 'short_name' => 'Products', 'url' => './store/' . $storeQ . '/products'],
                    ['name' => 'Categories', 'short_name' => 'Categories', 'url' => './store/' . $storeQ . '/categories'],
                    ['name' => 'Track Order', 'short_name' => 'Track', 'url' => './store/' . $storeQ . '/track'],
                ];
            }
        }

        $manifest = [
            'id'               => $appId,
            'name'             => $name,
            'short_name'       => $shortName,
            'description'      => $description,
            'start_url'        => $startUrl,
            'scope'            => './',
            'display'          => 'standalone',
            'orientation'      => 'portrait-primary',
            'theme_color'      => $themeColor,
            'background_color' => $bgColor,
            'icons'            => $icons,
        ];
        if (!empty($shortcuts)) {
            $manifest['shortcuts'] = $shortcuts;
        }

        return response()->json($manifest, 200, [
            'Content-Type'  => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
