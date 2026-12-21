<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StorefrontContent;
use App\Models\Theme;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Services\LoyaltyService;
use App\Services\StorefrontContentService;
use App\Services\ThemeEditorSettingsService;
use App\Services\ThemeRuntimeService;
use Illuminate\Http\Request;

class StorefrontEditorController extends Controller
{
    /**
     * Resolve the authenticated seller's Vendor (strict tenant isolation).
     */
    private function resolveActiveVendor(Request $request, bool $allowDemoRead = false): ?Vendor
    {
        $isDemo = (bool) $request->attributes->get('is_admin_demo', false);
        if ($isDemo) {
            if (!$allowDemoRead) {
                return null;
            }
            return Vendor::orderBy('id')->first();
        }

        $vendor = $request->attributes->get('active_vendor');
        return $vendor instanceof Vendor ? $vendor : null;
    }

    /**
     * GET /admin/editor — Storefront Editor split-screen workspace.
     */
    public function index(Request $request)
    {
        $isAdminDemo = (bool) $request->attributes->get('is_admin_demo', false);
        $vendorModel = $this->resolveActiveVendor($request, true);
        if (!$vendorModel) {
            return redirect('/login');
        }

        $vendor          = $vendorModel->toArray();
        $products        = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $activeThemeKey  = ThemeEditorSettingsService::normalizeThemeKey($request->query('theme'), $vendorModel);
        $themeState      = ThemeEditorSettingsService::getThemeState($vendorModel, $activeThemeKey, $products);
        $media           = StorefrontContentService::getMediaLibrary($vendorModel, $products);
        $availableThemes = ThemeEditorSettingsService::availableThemes();

        $adminDemoParam = $isAdminDemo ? '?preview=demo' : '';

        return view('admin.editor', [
            'vendor'           => $vendor,
            'isAdminDemo'      => $isAdminDemo,
            'adminDemoParam'   => $adminDemoParam,
            'products'         => $products,
            'draft'            => $themeState['draft'],
            'publishedVersion' => $themeState['published_version'],
            'publishedAt'      => $themeState['published_at'],
            'versions'         => $themeState['versions'],
            'mediaLibrary'     => $media,
            'uiTheme'          => $activeThemeKey,
            'themeSchema'      => $themeState['schema'],
            'themeEtag'        => $themeState['etag'],
            'themeVersion'     => $themeState['version'],
            'availableThemes'  => $availableThemes,
        ]);
    }

    /**
     * GET /admin/editor/state?theme=<key> — Per-theme JSON state for the editor.
     */
    public function state(Request $request)
    {
        $vendorModel = $this->resolveActiveVendor($request, true);
        if (!$vendorModel) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $themeKey = ThemeEditorSettingsService::normalizeThemeKey((string) $request->query('theme', ''), $vendorModel);
        $state    = ThemeEditorSettingsService::getThemeState($vendorModel, $themeKey, $products);

        return response()->json([
            'ok'                => true,
            'theme_key'         => $state['theme_key'],
            'ui_theme'          => $state['theme_key'],
            'schema'            => $state['schema'],
            'draft'             => $state['draft'],
            'version'           => $state['version'],
            'etag'              => $state['etag'],
            'published_version' => $state['published_version'],
            'published_at'      => $state['published_at'],
            'versions'          => $state['versions'],
            'media'             => StorefrontContentService::getMediaLibrary($vendorModel, $products),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * POST /admin/editor/draft — Save draft strictly scoped to (store_id, theme_key).
     */
    public function saveDraft(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only. Log in as a seller to save changes.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $payload  = $request->input('content');
        $themeKey = trim((string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''));
        $etag     = $request->input('etag');
        if (!is_array($payload)) {
            return response()->json(['ok' => false, 'error' => 'Invalid content payload.'], 422);
        }

        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $res      = ThemeEditorSettingsService::saveDraft(
            $vendorModel,
            $themeKey,
            $payload,
            $products,
            is_string($etag) ? $etag : null,
            (int) $vendorModel->id
        );

        if (empty($res['ok'])) {
            return response()->json($res, (int) ($res['code'] ?? 422));
        }

        return response()->json($res)->header('Cache-Control', 'no-store');
    }

    /**
     * POST /admin/editor/publish — Publish ONLY the selected theme and activate it in one transaction.
     */
    public function publish(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only. Log in as a seller to publish.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $payload  = $request->input('content');
        $themeKey = trim((string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''));
        $label    = $request->input('label');

        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $result   = ThemeEditorSettingsService::publish(
            $vendorModel,
            $themeKey,
            is_array($payload) ? $payload : null,
            is_string($label) ? $label : null,
            $products,
            (int) $vendorModel->id
        );

        if (empty($result['ok'])) {
            return response()->json($result, (int) ($result['code'] ?? 422));
        }

        return response()->json([
            'ok'                => true,
            'theme_key'         => $result['theme_key'],
            'ui_theme'          => $result['theme_key'],
            'draft'             => $result['draft'],
            'published_version' => $result['published_version'],
            'published_at'      => $result['published_at'],
            'versions'          => $result['versions'],
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * POST /admin/editor/discard — Discard draft changes ONLY for the selected theme.
     */
    public function discard(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $themeKey = trim((string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''));
        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $state    = ThemeEditorSettingsService::discardDraft($vendorModel, $themeKey, $products);

        return response()->json([
            'ok'        => true,
            'theme_key' => $state['theme_key'],
            'draft'     => $state['draft'],
            'version'   => $state['version'],
            'etag'      => $state['etag'],
        ]);
    }

    /**
     * POST /admin/editor/revert — Reset ONLY the selected theme to its defaults (shared content untouched).
     */
    public function revert(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $themeKey = trim((string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''));
        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $state    = ThemeEditorSettingsService::resetThemeToDefaults($vendorModel, $themeKey, $products, (int) $vendorModel->id);

        return response()->json([
            'ok'        => true,
            'theme_key' => $state['theme_key'],
            'draft'     => $state['draft'],
            'version'   => $state['version'],
            'etag'      => $state['etag'],
        ]);
    }

    /**
     * POST /admin/editor/copy-theme — Copy compatible settings from another theme into the selected theme.
     */
    public function copyTheme(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $source = trim((string) $request->input('source_theme', ''));
        $target = trim((string) ($request->input('target_theme') ?: $request->input('theme_key') ?: ''));
        if ($source === '' || $target === '') {
            return response()->json(['ok' => false, 'error' => 'Source and target themes are required.'], 422);
        }

        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $res      = ThemeEditorSettingsService::copyFromTheme($vendorModel, $source, $target, $products, (int) $vendorModel->id);

        return response()->json([
            'ok'          => true,
            'copied_keys' => $res['copied_keys'],
            'theme_key'   => $res['state']['theme_key'],
            'draft'       => $res['state']['draft'],
            'version'     => $res['state']['version'],
            'etag'        => $res['state']['etag'],
        ]);
    }

    /**
     * POST /admin/editor/restore/{versionId} — Restore a per-theme history snapshot into that theme's draft.
     */
    public function restore(Request $request, int $versionId)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $themeKey = trim((string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''));
        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $restored = ThemeEditorSettingsService::restoreHistory($vendorModel, $themeKey, $versionId, $products, (int) $vendorModel->id);

        if (!$restored) {
            return response()->json(['ok' => false, 'error' => 'Version not found for this store and theme.'], 404);
        }

        return response()->json([
            'ok'             => true,
            'theme_key'      => $restored['state']['theme_key'],
            'ui_theme'       => $restored['state']['theme_key'],
            'draft'          => $restored['state']['draft'],
            'version'        => $restored['state']['version'],
            'etag'           => $restored['state']['etag'],
            'version_number' => $restored['version_number'],
        ]);
    }

    /**
     * POST /admin/editor/upload — Upload & compress image for Storefront Editor (no php_fileinfo required).
     */
    public function upload(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'error' => 'Demo mode is read-only.'], 403);
        }
        $vendorModel = $this->resolveActiveVendor($request, false);
        if (!$vendorModel) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $file = $request->file('image');
        if (!$file || !$file->isValid()) {
            return response()->json(['ok' => false, 'error' => 'Please select a valid image file.'], 422);
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return response()->json(['ok' => false, 'error' => 'Image must be 5 MB or smaller.'], 422);
        }

        $tmpPath = $file->getRealPath();
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            return response()->json(['ok' => false, 'error' => 'Uploaded file is not a valid image.'], 422);
        }

        $mime = $imgInfo['mime'] ?? '';
        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowedMimes[$mime])) {
            return response()->json(['ok' => false, 'error' => 'Allowed image formats: JPG, PNG, WebP, GIF.'], 422);
        }

        $subDir    = 'uploads/storefront/v' . (int) $vendorModel->id;
        $targetDir = public_path($subDir);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $baseName  = 'sf_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));
        $savedPath = null;

        // Try GD compression + WebP conversion (max 1600px wide) when GD + WebP are available
        if (function_exists('imagewebp') && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $src = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($tmpPath),
                'image/png'  => @imagecreatefrompng($tmpPath),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
                default      => false,
            };
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                $maxW = 1600;
                if ($w > $maxW) {
                    $newW = $maxW;
                    $newH = (int) round($h * ($maxW / $w));
                    $dst  = imagecreatetruecolor($newW, $newH);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                    imagedestroy($src);
                    $src = $dst;
                } else {
                    imagepalettetotruecolor($src);
                    imagealphablending($src, true);
                    imagesavealpha($src, true);
                }
                $fileName = $baseName . '.webp';
                if (@imagewebp($src, $targetDir . DIRECTORY_SEPARATOR . $fileName, 84)) {
                    $savedPath = '/' . $subDir . '/' . $fileName;
                }
                imagedestroy($src);
            }
        }

        if (!$savedPath) {
            $ext      = $allowedMimes[$mime];
            $fileName = $baseName . '.' . $ext;
            $file->move($targetDir, $fileName);
            $savedPath = '/' . $subDir . '/' . $fileName;
        }

        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();

        return response()->json([
            'ok'    => true,
            'url'   => $savedPath,
            'media' => StorefrontContentService::getMediaLibrary($vendorModel, $products),
        ]);
    }

    /**
     * POST /admin/editor/preview — Render the REAL storefront view using unsaved draft JSON (editor iframe only).
     */
    public function preview(Request $request)
    {
        $vendorModel = $this->resolveActiveVendor($request, true);
        if (!$vendorModel) {
            abort(401, 'Unauthorized');
        }

        $vendor   = $vendorModel->toArray();
        $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();
        $defaults = StorefrontContentService::defaultsForVendor($vendor, $products);

        $rawContent = $request->input('content');
        if (is_string($rawContent)) {
            $decoded = json_decode($rawContent, true);
            $rawContent = is_array($decoded) ? $decoded : null;
        }

        $themeKey = ThemeEditorSettingsService::normalizeThemeKey(
            (string) ($request->input('theme_key') ?: $request->input('ui_theme') ?: ''),
            $vendorModel
        );

        $sfContent = is_array($rawContent)
            ? StorefrontContentService::validateAndSanitize($rawContent, $defaults)
            : ThemeEditorSettingsService::getThemeState($vendorModel, $themeKey, $products)['draft'];

        // If previewing a dynamic uploaded zip theme (e.g. ivory-studio, midnight-luxe)
        $schema = ThemeEditorSettingsService::getThemeSchema($themeKey);
        if (($schema['kind'] ?? 'builtin') === 'package' && !empty($schema['theme_id'])) {
            $themeRow = Theme::find((int) $schema['theme_id']);
            if ($themeRow) {
                $ctx = ThemeController::buildVendorContext($vendorModel, $themeRow);
                return response(ThemeRuntimeService::render($themeRow, 'home', $ctx));
            }
        }

        $uiTheme = in_array($themeKey, ['classic', 'editorial', 'boutique', 'harvest'], true) ? $themeKey : 'editorial';
        $vendor['ui_theme'] = $uiTheme;

        $vendorReviews = VendorReview::where('vendor_id', $vendorModel->id)->orderByDesc('id')->get()->toArray();
        $storeLoyalty  = LoyaltyService::getSettings((int) $vendorModel->id, (string) $vendor['name']);

        $categories = ['All'];
        foreach ($products as $p) {
            $cat = trim((string) $p['category']);
            if ($cat !== '' && !in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }
        $categoryIcons = [
            'All' => 'bi-grid-fill', 'Workspace' => 'bi-laptop', 'Audio' => 'bi-headphones',
            'Lighting' => 'bi-lamp', 'Accessories' => 'bi-gift', 'Apparel' => 'bi-bag-heart',
            'Home' => 'bi-house-heart', 'Tech' => 'bi-cpu',
        ];

        $saleCount = 0;
        $maxDiscountPct = 0;
        foreach ($products as $p) {
            if ($p['original_price'] !== null && (float) $p['original_price'] > (float) $p['price']) {
                $saleCount++;
                $pct = (int) round((((float) $p['original_price'] - (float) $p['price']) / (float) $p['original_price']) * 100);
                if ($pct > $maxDiscountPct) $maxDiscountPct = $pct;
            }
        }

        $allowedSections = ['products', 'offers_banner', 'highlights', 'policies', 'reviews'];
        $rawLayout = array_filter(array_map('trim', explode(',', (string) ($vendor['layout_order'] ?? 'products,offers_banner,highlights,policies,reviews'))));
        $renderOrder = array_values(array_unique(array_intersect($rawLayout, $allowedSections)));
        foreach ($allowedSections as $secKey) {
            if (!in_array($secKey, $renderOrder, true)) $renderOrder[] = $secKey;
        }
        $orderMap = array_flip($renderOrder);

        $featuredProducts   = array_values(array_filter($products, fn ($p) => !empty($p['is_featured'])));
        $newArrivalProducts = array_values(array_filter($products, fn ($p) => !empty($p['is_new_arrival'])));
        $defaultTab         = !empty($featuredProducts) ? 'featured' : 'new';

        $productsJson = array_map(static fn (array $p): array => [
            'id' => (int) $p['id'], 'name' => $p['name'], 'category' => $p['category'],
            'price' => (float) $p['price'], 'original_price' => $p['original_price'] !== null ? (float) $p['original_price'] : null,
            'stock' => (int) $p['stock'], 'rating' => (float) $p['rating'], 'reviews' => (int) $p['reviews'],
            'badge' => $p['badge'], 'badge_type' => $p['badge_type'],
            'image' => assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image',
            'description' => $p['description'] ?? '',
        ], $products);

        $storeEmail   = trim((string) (($vendor['contact_email'] ?? '') ?: ($vendor['owner_email'] ?? '')));
        $storeWaRaw   = trim((string) (($vendor['whatsapp'] ?? '') ?: ($vendor['phone'] ?? '')));
        $storeWaClean = preg_replace('/[^0-9]/', '', $storeWaRaw);
        $storeAddr    = trim((string) (($vendor['address'] ?? '') ?: ($vendor['location'] ?? '')));

        $viewName = match ($uiTheme) {
            'editorial' => 'storefront.themes.editorial',
            'boutique'  => 'storefront.themes.boutique',
            'harvest'   => 'storefront.themes.harvest',
            default     => 'storefront.home',
        };

        return view($viewName, [
            'vendor'             => $vendor,
            'uiTheme'            => $uiTheme,
            'activeUiTheme'      => $uiTheme,
            'sfContent'          => $sfContent,
            'isEditorPreview'    => true,
            'isDemoPreview'      => false,
            'subdomainDisplay'   => ($vendor['subdomain'] ?? '') . '.com',
            'logoUrl'            => !empty($sfContent['header']['logo']) ? $sfContent['header']['logo'] : assetUrl($vendor['logo_path'] ?? ''),
            'bannerUrl'          => !empty($sfContent['hero']['slides'][0]['image']) ? $sfContent['hero']['slides'][0]['image'] : assetUrl($vendor['banner_path'] ?? ''),
            'joinedYear'         => !empty($vendor['created_at']) ? date('Y', strtotime($vendor['created_at'])) : date('Y'),
            'products'           => $products,
            'vendorReviews'      => $vendorReviews,
            'storeLoyalty'       => $storeLoyalty,
            'categories'         => $categories,
            'categoryIcons'      => $categoryIcons,
            'saleCount'          => $saleCount,
            'maxDiscountPct'     => $maxDiscountPct,
            'orderMap'           => $orderMap,
            'featuredProducts'   => $featuredProducts,
            'newArrivalProducts' => $newArrivalProducts,
            'defaultTab'         => $defaultTab,
            'productsJson'       => $productsJson,
            'storeEmail'         => $storeEmail,
            'storeWaRaw'         => $storeWaRaw,
            'storeWaClean'       => $storeWaClean,
            'storeAddr'          => $storeAddr,
            'activeBuyer'        => null,
            'buyerLoyaltyPoints' => 250,
            'buyerLoyaltyInr'    => 25.0,
            'storeFlash'         => null,
        ]);
    }
}
