<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StoreThemeSetting;
use App\Models\Theme;
use App\Models\ThemeInstallLog;
use App\Models\Vendor;
use App\Services\ThemeInstallerService;
use App\Services\ThemeRuntimeService;
use App\Theme\ThemeContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class ThemeController extends Controller
{
    // =========================================================================
    // 1. SUPER ADMIN THEMES (/superadmin/themes)
    // =========================================================================

    public function adminIndex()
    {
        $themes = Theme::orderByDesc('is_default')->orderByDesc('id')->get();
        $logs   = ThemeInstallLog::orderByDesc('id')->limit(25)->get();
        $usage  = Vendor::whereNotNull('theme_id')->selectRaw('theme_id, COUNT(*) as cnt')->groupBy('theme_id')->pluck('cnt', 'theme_id');

        return view('superadmin.themes', [
            'themes' => $themes,
            'logs'   => $logs,
            'usage'  => $usage,
            'flash'  => session('sa_flash'),
        ]);
    }

    public function adminUpload(Request $request)
    {
        if (!$request->hasFile('theme_zip') || !$request->file('theme_zip')->isValid()) {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'Please upload a valid .zip theme package.']);
        }

        $file = $request->file('theme_zip');
        if (strtolower((string) $file->getClientOriginalExtension()) !== 'zip') {
            return back()->with('sa_flash', ['type' => 'danger', 'msg' => 'Only .zip theme archives are allowed.']);
        }

        $tmpDir = storage_path('app/tmp_themes');
        File::ensureDirectoryExists($tmpDir);
        $tmpName = 'upload_' . time() . '_' . bin2hex(random_bytes(4)) . '.zip';
        $file->move($tmpDir, $tmpName);
        $tmpPath = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;

        try {
            $res = ThemeInstallerService::installFromZip(
                $tmpPath,
                (string) (session('superadmin_email') ?: 'superadmin'),
                false,
                false
            );
        } finally {
            @unlink($tmpPath);
        }

        if (!$res['ok']) {
            return back()->with('sa_flash', [
                'type' => 'danger',
                'msg'  => 'Theme install rejected: ' . implode(' | ', array_slice($res['errors'], 0, 3)),
            ]);
        }

        $warnText = !empty($res['warnings']) ? (' (' . count($res['warnings']) . ' lint warnings)') : '';
        return back()->with('sa_flash', [
            'type' => 'success',
            'msg'  => "Theme \"{$res['theme']->name}\" v{$res['theme']->version} installed as Draft{$warnText}. Preview and Activate when ready.",
        ]);
    }

    public function adminActivate(Request $request, int $id)
    {
        $theme = Theme::findOrFail($id);
        if ($request->boolean('set_default')) {
            Theme::where('is_default', true)->update(['is_default' => false]);
            $theme->is_default = true;
        }
        $theme->status = 'active';
        $theme->save();
        Artisan::call('view:clear');

        return back()->with('sa_flash', ['type' => 'success', 'msg' => "Theme \"{$theme->name}\" v{$theme->version} is now Active and visible to all sellers."]);
    }

    public function adminDisable(int $id)
    {
        $theme = Theme::findOrFail($id);
        $defaultTheme = Theme::where('is_default', true)->where('status', 'active')->where('id', '!=', $theme->id)->first();

        // Move affected stores to default theme (or null built-in fallback)
        Vendor::where('theme_id', $theme->id)->update(['theme_id' => $defaultTheme?->id]);
        $theme->status     = 'disabled';
        $theme->is_default = false;
        $theme->save();
        Artisan::call('view:clear');

        return back()->with('sa_flash', ['type' => 'success', 'msg' => "Theme \"{$theme->name}\" disabled. Affected stores moved to default theme."]);
    }

    public function adminPreview(int $id)
    {
        $theme = Theme::findOrFail($id);
        $defaults = [];
        foreach ($theme->settingsSchema() as $s) {
            if (isset($s['key'])) $defaults[$s['key']] = $s['default'] ?? null;
        }
        $ctx = ThemeContext::sample([
            'slug'    => $theme->slug,
            'name'    => $theme->name,
            'version' => $theme->version,
        ], $defaults);

        return response(ThemeRuntimeService::render($theme, 'home', $ctx));
    }

    // =========================================================================
    // 2. SELLER THEME PICKER & CUSTOMIZE (/admin/themes)
    // =========================================================================

    private function currentVendor(Request $request): Vendor
    {
        $v = $request->attributes->get('active_vendor') ?? Auth::guard('seller')->user();
        if (!$v instanceof Vendor) abort(403, 'Seller session required.');
        return $v;
    }

    public function sellerIndex(Request $request)
    {
        $vendor = $this->currentVendor($request);
        $themes = Theme::where('status', 'active')->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.themes', [
            'vendor' => $vendor,
            'themes' => $themes,
            'flash'  => session('admin_flash'),
        ]);
    }

    public function sellerSelect(Request $request, int $id)
    {
        $vendor = $this->currentVendor($request);
        if ($id === 0) {
            $vendor->theme_id = null;
            $vendor->save();
            return back()->with('admin_flash', ['type' => 'success', 'msg' => 'Reverted to built-in storefront theme.']);
        }

        $theme = Theme::where('id', $id)->where('status', 'active')->firstOrFail();
        $vendor->theme_id = $theme->id;
        $vendor->save();

        return back()->with('admin_flash', ['type' => 'success', 'msg' => "Theme \"{$theme->name}\" is now live on your storefront!"]);
    }

    public function sellerPreview(Request $request, int $id)
    {
        $vendor = $this->currentVendor($request);
        $theme  = Theme::where('id', $id)->where('status', 'active')->firstOrFail();
        $ctx    = $this->buildVendorContext($vendor, $theme);

        return response(ThemeRuntimeService::render($theme, 'home', $ctx));
    }

    public function sellerCustomize(Request $request, int $id)
    {
        $vendor   = $this->currentVendor($request);
        $theme    = Theme::where('id', $id)->where('status', 'active')->firstOrFail();
        $settings = ThemeRuntimeService::resolveSettings((int) $vendor->id, $theme);

        if ($request->isMethod('post')) {
            $clean = [];
            foreach ($theme->settingsSchema() as $field) {
                $key  = (string) ($field['key'] ?? '');
                $type = (string) ($field['type'] ?? 'text');
                if ($key === '') continue;

                $raw = $request->input('settings.' . $key);
                $clean[$key] = match ($type) {
                    'boolean' => (bool) $request->boolean('settings.' . $key),
                    'number'  => is_numeric($raw) ? (float) $raw : ($field['default'] ?? 0),
                    'color'   => preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $raw) ? (string) $raw : ($field['default'] ?? '#111111'),
                    'select'  => in_array((string) $raw, (array) ($field['options'] ?? []), true) ? (string) $raw : ($field['default'] ?? ''),
                    default   => mb_substr(trim((string) ($raw ?? '')), 0, 500),
                };
            }

            StoreThemeSetting::updateOrCreate(
                ['store_id' => (int) $vendor->id, 'theme_id' => (int) $theme->id],
                ['settings' => $clean]
            );

            return redirect('/admin/themes/' . $theme->id . '/customize')->with('admin_flash', ['type' => 'success', 'msg' => 'Theme settings saved for your store!']);
        }

        return view('admin.theme-customize', [
            'vendor'   => $vendor,
            'theme'    => $theme,
            'settings' => $settings,
            'flash'    => session('admin_flash'),
        ]);
    }

    public static function buildVendorContext(Vendor $vendor, Theme $theme, array $pageData = []): ThemeContext
    {
        $products = Product::where('vendor_id', $vendor->id)
            ->where('is_active', 1)
            ->orderByDesc('id')
            ->limit(24)
            ->get()
            ->map(fn ($p) => [
                'id'             => (int) $p->id,
                'name'           => $p->name,
                'category'       => $p->category ?: 'Featured',
                'price'          => (float) $p->price,
                'original_price' => (float) ($p->original_price ?? 0),
                'image_url'      => $p->image_path ? assetUrl($p->image_path) : '',
                'badge'          => $p->badge ?? '',
                'stock'          => (int) $p->stock,
                'url'            => '/store/' . urlencode($vendor->subdomain) . '/product/' . $p->id,
            ])->all();

        $categories = array_values(array_unique(array_filter(array_column($products, 'category'))));
        $settings   = ThemeRuntimeService::resolveSettings((int) $vendor->id, $theme);

        $slugUrl = '/store/' . urlencode($vendor->subdomain);
        $activeBuyer = \Illuminate\Support\Facades\Auth::guard('buyer')->check()
            ? \Illuminate\Support\Facades\Auth::guard('buyer')->user()->only(['id', 'name', 'email', 'phone', 'address'])
            : null;

        return new ThemeContext(
            store: [
                'id'            => (int) $vendor->id,
                'name'          => $vendor->name,
                'slug'          => $vendor->subdomain,
                'subdomain'     => $vendor->subdomain,
                'theme_slug'    => $theme->slug,
                'tagline'       => $vendor->tagline ?: 'Official Online Store',
                'logo_url'      => $vendor->logo_path ? assetUrl($vendor->logo_path) : '',
                'currency'      => 'INR',
                'symbol'        => '₹',
                'shipping_note' => $vendor->shipping_note ?: 'Fast shipping across India',
                'return_policy' => $vendor->return_policy ?: 'Easy returns',
                'contact_email' => $vendor->contact_email ?: ($vendor->owner_email ?: ''),
                'phone'         => $vendor->phone ?: '',
                'whatsapp'      => $vendor->whatsapp ?: '',
                'address'       => $vendor->address ?: ($vendor->location ?: ''),
                'base_url'      => $slugUrl,
            ],
            cart: ['count' => 0, 'subtotal' => 0.0, 'subtotal_paise' => 0, 'items' => []],
            menu: [
                ['label' => 'Home', 'url' => $slugUrl],
                ['label' => 'Shop', 'url' => $slugUrl . '/products'],
                ['label' => 'Categories', 'url' => $slugUrl . '/categories'],
                ['label' => 'Search', 'url' => $slugUrl . '/search'],
                ['label' => 'Cart', 'url' => $slugUrl . '/cart'],
                ['label' => 'Track Order', 'url' => $slugUrl . '/track'],
                ['label' => $activeBuyer ? 'My Account' : 'Sign In', 'url' => $activeBuyer ? ($slugUrl . '/account') : ($slugUrl . '/login')],
            ],
            page: array_merge([
                'title'      => $vendor->name,
                'products'   => $products,
                'product'    => $products[0] ?? [],
                'categories' => $categories,
                'buyer'      => $activeBuyer,
            ], $pageData),
            settings: $settings,
            theme: [
                'slug'    => $theme->slug,
                'name'    => $theme->name,
                'version' => $theme->version,
            ],
            contract: (string) $theme->contract,
        );
    }
}
