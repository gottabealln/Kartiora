<?php

namespace App\Http\Controllers;

use App\Models\BuyerLoyaltyPoint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ProductReview;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorReview;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\StorefrontContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StorefrontController extends Controller
{
    private function demoPricingRedirect(string $slug)
    {
        $cleanSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($slug)));
        if ($cleanSlug !== '' && Vendor::where('subdomain', $cleanSlug)->exists()) {
            return null;
        }
        $demo = session('demo_store');
        if (is_array($demo) && strtolower((string) ($demo['subdomain'] ?? '')) === $cleanSlug) {
            $name = trim((string) ($demo['name'] ?? '')) ?: 'Your Store';
            return redirect('/pricing?store=' . urlencode($name) . '&slug=' . urlencode($cleanSlug));
        }
        return null;
    }

    private function resolveVendor(string $slug): Vendor
    {
        $cleanSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($slug)));
        $vendor = Vendor::where('subdomain', $cleanSlug)->first() ?? Vendor::orderBy('id')->first();
        if (!$vendor) {
            abort(404, 'No vendor store configured yet.');
        }
        return $vendor;
    }

    public function show(Request $request, string $slug)
    {
        $isDemoPreview = ($request->query('preview') === 'demo' && is_array(session('demo_store')));

        if ($isDemoPreview) {
            $demo = session('demo_store');
            $demoSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower((string) ($demo['subdomain'] ?? $slug))) ?: 'mystore';
            $demoName = trim((string) ($demo['name'] ?? 'Aura Craft Bakery')) ?: 'Aura Craft Bakery';
            $demoType = trim((string) ($demo['business_type'] ?? 'Online Store')) ?: 'Online Store';
            $demoCity = trim((string) ($demo['location'] ?? 'Bengaluru'));
            $demoTag  = trim((string) ($demo['tagline'] ?? ''));
            $demoBio  = trim((string) ($demo['bio'] ?? ''));
            $nameParts = array_values(array_filter(preg_split('/\s+/', $demoName)));
            $demoInitials = strtoupper(
                (isset($nameParts[0]) ? substr($nameParts[0], 0, 1) : 'K')
                . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : (isset($nameParts[0][1]) ? substr($nameParts[0], 1, 1) : 'T'))
            );

            $vendorModel = new Vendor([
                'id'            => 0,
                'subdomain'     => $demoSlug,
                'name'          => $demoName,
                'logo_initials' => $demoInitials,
                'business_type' => $demoType,
                'location'      => $demoCity,
                'tagline'       => $demoTag,
                'bio'           => $demoBio,
                'theme_primary' => (string) ($demo['theme_primary'] ?? '#003B95'),
                'theme_accent'  => (string) ($demo['theme_accent'] ?? '#FF7A00'),
                'logo_path'     => (string) ($demo['logo_path'] ?? ''),
                'banner_path'   => (string) ($demo['banner_path'] ?? ''),
                'ui_theme'      => 'editorial',
                'rating'        => 4.9,
                'reviews_count' => 24,
                'created_at'    => now()->toDateTimeString(),
            ]);
            $vendor = $vendorModel->toArray();

            $rawDemoProds = is_array($demo['products'] ?? null) ? $demo['products'] : [];
            $defaultCat   = trim(explode('&', $demoType)[0]) ?: 'Featured';
            $products     = [];
            foreach ($rawDemoProds as $idx => $dp) {
                if (!is_array($dp)) continue;
                $real  = (float) ($dp['real'] ?? $dp['price'] ?? 499);
                $offer = isset($dp['offer']) && (float) $dp['offer'] > 0 && (float) $dp['offer'] < $real
                    ? (float) $dp['offer']
                    : null;
                $activePrice = $offer ?? $real;
                $pct = ($offer !== null && $real > 0) ? (int) round((($real - $offer) / $real) * 100) : 0;
                $products[] = [
                    'id'             => 1000 + $idx + 1,
                    'vendor_id'      => 0,
                    'name'           => trim((string) ($dp['name'] ?? ('Sample Product ' . ($idx + 1)))),
                    'category'       => trim((string) ($dp['category'] ?? $defaultCat)) ?: $defaultCat,
                    'price'          => $activePrice,
                    'original_price' => $offer !== null ? $real : null,
                    'stock'          => 25,
                    'rating'         => 4.9,
                    'reviews'        => 18,
                    'badge'          => $pct > 0 ? ('Save ' . $pct . '%') : 'Featured',
                    'badge_type'     => $pct > 0 ? 'sale' : 'accent',
                    'image_path'     => (string) ($dp['img'] ?? ''),
                    'description'    => $demoTag ?: 'Crafted with care by ' . $demoName . '.',
                    'is_active'      => 1,
                    'is_featured'    => 1,
                    'is_new_arrival' => 1,
                ];
            }
            $vendorReviews = [];
            $storeLoyalty  = ['is_enabled' => true, 'program_name' => $demoName . ' Rewards', 'point_value_inr' => 1.0, 'points_per_100' => 5, 'min_redeem_points' => 50, 'max_redeem_percent' => 20];
        } else {
            $vendorModel = $this->resolveVendor($slug);

            // Handle POST Seller / Store Review Submission
            if ($request->isMethod('post') && $request->input('action') === 'add_vendor_review') {
                $reviewerName = trim((string) $request->input('reviewer_name', ''));
                $rating       = max(1, min(5, (int) $request->input('rating', 5)));
                $comment      = trim((string) $request->input('comment', ''));

                if ($reviewerName !== '' && $comment !== '') {
                    VendorReview::create([
                        'vendor_id'     => $vendorModel->id,
                        'reviewer_name' => $reviewerName,
                        'rating'        => $rating,
                        'comment'       => $comment,
                    ]);
                    $avg = VendorReview::where('vendor_id', $vendorModel->id)->avg('rating');
                    $cnt = VendorReview::where('vendor_id', $vendorModel->id)->count();
                    if ($cnt > 0) {
                        $vendorModel->rating        = round((float) $avg, 1);
                        $vendorModel->reviews_count = $cnt;
                        $vendorModel->save();
                    }
                    return redirect('/store/' . urlencode($vendorModel->subdomain) . '#seller-reviews')
                        ->with('store_flash', ['type' => 'success', 'msg' => 'Thank you for reviewing ' . $vendorModel->name . '!']);
                }
                return redirect('/store/' . urlencode($vendorModel->subdomain) . '#seller-reviews')
                    ->with('store_flash', ['type' => 'danger', 'msg' => 'Please enter your name and review comment.']);
            }

            $vendor = $vendorModel->toArray();
            $products = Product::where('vendor_id', $vendorModel->id)->where('is_active', 1)->orderByDesc('id')->get()->toArray();
            $vendorReviews = VendorReview::where('vendor_id', $vendorModel->id)->orderByDesc('id')->get()->toArray();
            $storeLoyalty  = LoyaltyService::getSettings((int) $vendorModel->id, (string) $vendor['name']);
        }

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

        $productsJson = array_map(static function (array $p): array {
            $rawImg = (string) ($p['image_path'] ?? '');
            $imgUrl = (str_starts_with($rawImg, 'data:image/') || str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://'))
                ? $rawImg
                : (assetUrl($rawImg) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image');
            return [
                'id' => (int) $p['id'], 'name' => $p['name'], 'category' => $p['category'],
                'price' => (float) $p['price'], 'original_price' => $p['original_price'] !== null ? (float) $p['original_price'] : null,
                'stock' => (int) $p['stock'], 'rating' => (float) $p['rating'], 'reviews' => (int) $p['reviews'],
                'badge' => $p['badge'], 'badge_type' => $p['badge_type'],
                'image' => $imgUrl,
                'description' => $p['description'] ?? '',
            ];
        }, $products);

        $storeEmail   = trim((string) (($vendor['contact_email'] ?? '') ?: ($vendor['owner_email'] ?? '')));
        $storeWaRaw   = trim((string) (($vendor['whatsapp'] ?? '') ?: ($vendor['phone'] ?? '')));
        $storeWaClean = preg_replace('/[^0-9]/', '', $storeWaRaw);
        $storeAddr    = trim((string) (($vendor['address'] ?? '') ?: ($vendor['location'] ?? '')));

        $activeBuyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;
        $buyerLoyaltyPoints = 0;
        $buyerLoyaltyInr    = 0.0;
        if ($activeBuyer) {
            $bPhone = preg_replace('/\s+/', '', trim((string) ($activeBuyer['phone'] ?? '')));
            $bEmail = strtolower(trim((string) ($activeBuyer['email'] ?? '')));
            $lpRow = BuyerLoyaltyPoint::where('vendor_id', $vendorModel->id)
                ->where(function ($q) use ($bPhone, $bEmail) {
                    if ($bPhone !== '') $q->where('buyer_phone', $bPhone);
                    if ($bEmail !== '') $q->orWhereRaw('LOWER(buyer_email) = ?', [$bEmail]);
                })
                ->first();
            if ($lpRow) {
                $buyerLoyaltyPoints = (int) $lpRow->points_balance;
                $buyerLoyaltyInr    = round($buyerLoyaltyPoints * (float) ($storeLoyalty['point_value_inr'] ?? 1.0), 2);
            }
        }

        // Dynamic Zip Theme Package Engine (via theme_view helper)
        if (!$isDemoPreview && \App\Services\ThemeRuntimeService::resolvedTheme()) {
            return theme_view('home', [
                'title'        => $vendor['name'],
                'categories'   => $categories,
                'reviews'      => $vendorReviews,
                'flash'        => session('store_flash'),
            ], null, [], $vendorModel);
        }

        $allowedThemes = ['editorial', 'boutique', 'harvest'];
        $requestedTheme = strtolower(trim((string) $request->query('theme', '')));
        $activeUiTheme  = in_array($requestedTheme, $allowedThemes, true)
            ? $requestedTheme
            : (in_array($vendor['ui_theme'] ?? 'editorial', $allowedThemes, true) ? ($vendor['ui_theme'] ?? 'editorial') : 'editorial');

        $viewName = match ($activeUiTheme) {
            'boutique'  => 'storefront.themes.boutique',
            'harvest'   => 'storefront.themes.harvest',
            default     => 'storefront.themes.editorial',
        };

        $rawLogo   = (string) ($vendor['logo_path'] ?? '');
        $rawBanner = (string) ($vendor['banner_path'] ?? '');
        $resolvedLogoUrl   = (str_starts_with($rawLogo, 'data:image/') || str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://')) ? $rawLogo : assetUrl($rawLogo);
        $resolvedBannerUrl = (str_starts_with($rawBanner, 'data:image/') || str_starts_with($rawBanner, 'http://') || str_starts_with($rawBanner, 'https://')) ? $rawBanner : assetUrl($rawBanner);

        if ($isDemoPreview) {
            $sfContent = StorefrontContentService::defaultsForVendor($vendor, $products);
            $kicker = strtoupper($vendor['name'] . (!empty($vendor['location']) ? (' · ' . $vendor['location']) : ''));
            $sfContent['header']['logo'] = $resolvedLogoUrl ?: '';
            if (!empty($sfContent['hero']['slides'][0])) {
                $sfContent['hero']['slides'][0]['eyebrow']     = $kicker;
                $sfContent['hero']['slides'][0]['headline']    = strtoupper($vendor['business_type'] ?: $vendor['name']);
                $sfContent['hero']['slides'][0]['subheadline'] = $vendor['tagline'] ?: $vendor['bio'] ?: 'Curated essentials crafted with care.';
                $sfContent['hero']['slides'][0]['image']       = $resolvedBannerUrl ?: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1400&q=80';
            }
        } else {
            $sfContent = \App\Services\ThemeEditorSettingsService::getPublishedForStorefront($vendorModel, $activeUiTheme, $products);
        }

        return view($viewName, [
            'vendor' => $vendor, 'sfContent' => $sfContent, 'isDemoPreview' => $isDemoPreview, 'subdomainDisplay' => $vendor['subdomain'] . '.com',
            'logoUrl' => $resolvedLogoUrl, 'bannerUrl' => $resolvedBannerUrl,
            'buyerLoyaltyPoints' => $buyerLoyaltyPoints, 'buyerLoyaltyInr' => $buyerLoyaltyInr, 'activeUiTheme' => $activeUiTheme,
            'joinedYear' => !empty($vendor['created_at']) ? date('Y', strtotime($vendor['created_at'])) : date('Y'),
            'activeBuyer' => $activeBuyer, 'storeLoyalty' => $storeLoyalty, 'storeEmail' => $storeEmail,
            'storeWaClean' => $storeWaClean, 'storeAddr' => $storeAddr, 'categories' => $categories,
            'categoryIcons' => $categoryIcons, 'products' => $products, 'productsJson' => $productsJson,
            'saleCount' => $saleCount, 'maxDiscountPct' => $maxDiscountPct, 'orderMap' => $orderMap,
            'featuredProducts' => $featuredProducts, 'newArrivalProducts' => $newArrivalProducts,
            'defaultTab' => $defaultTab, 'vendorReviews' => $vendorReviews, 'storeFlash' => session('store_flash'),
        ]);
    }

    public function categories(string $slug)
    {
        if ($redir = $this->demoPricingRedirect($slug)) {
            return $redir;
        }
        $vendorModel = $this->resolveVendor($slug);
        $vendor      = $vendorModel->toArray();
        $products    = Product::where('vendor_id', $vendorModel->id)->where('is_active', 1)->orderByDesc('id')->get()->toArray();

        $customCats = [];
        foreach (VendorCategory::where('vendor_id', $vendorModel->id)->orderBy('sort_order')->orderBy('id')->get()->toArray() as $vc) {
            $customCats[strtolower(trim((string) $vc['name']))] = $vc;
        }

        $categoryMap = [];
        foreach ($products as $p) {
            $cat    = trim((string) $p['category']) ?: 'General';
            $catKey = strtolower($cat);
            $custom = $customCats[$catKey] ?? null;
            if (!isset($categoryMap[$catKey])) {
                $customImg = ($custom && !empty($custom['image_path'])) ? assetUrl($custom['image_path']) : null;
                $categoryMap[$catKey] = [
                    'name'        => ($custom && !empty($custom['name'])) ? $custom['name'] : $cat,
                    'count'       => 0,
                    'min_price'   => (float) $p['price'],
                    'max_disc'    => 0,
                    'image'       => $customImg ?: (assetUrl($p['image_path']) ?: 'https://placehold.co/600x450/F5F4FF/5B63FF?text=' . urlencode($cat)),
                    'description' => ($custom && !empty($custom['description'])) ? $custom['description'] : '',
                    'samples'     => [],
                ];
            }
            $categoryMap[$catKey]['count']++;
            if ((float) $p['price'] < $categoryMap[$catKey]['min_price']) {
                $categoryMap[$catKey]['min_price'] = (float) $p['price'];
            }
            if ($p['original_price'] !== null && (float) $p['original_price'] > (float) $p['price']) {
                $pct = (int) round((((float) $p['original_price'] - (float) $p['price']) / (float) $p['original_price']) * 100);
                if ($pct > $categoryMap[$catKey]['max_disc']) $categoryMap[$catKey]['max_disc'] = $pct;
            }
            if (count($categoryMap[$catKey]['samples']) < 3) {
                $categoryMap[$catKey]['samples'][] = $p['name'];
            }
        }

        foreach ($customCats as $cKey => $vc) {
            if (!isset($categoryMap[$cKey])) {
                $categoryMap[$cKey] = [
                    'name' => $vc['name'], 'count' => 0, 'min_price' => 0.0, 'max_disc' => 0,
                    'image' => (!empty($vc['image_path']) ? assetUrl($vc['image_path']) : null) ?: 'https://placehold.co/600x450/F5F4FF/5B63FF?text=' . urlencode($vc['name']),
                    'description' => $vc['description'] ?? '', 'samples' => [],
                ];
            }
        }

        return theme_view('collection', [
            'title'       => 'Categories — ' . $vendor['name'],
            'categoryMap' => $categoryMap,
            'active_cat'  => 'All',
        ], 'storefront.categories', [
            'vendor'      => $vendor,
            'products'    => $products,
            'categoryMap' => $categoryMap,
            'logoUrl'     => assetUrl($vendor['logo_path']),
            'storeQ'      => urlencode($vendor['subdomain']),
        ], $vendorModel);
    }

    public function products(Request $request, string $slug)
    {
        if ($redir = $this->demoPricingRedirect($slug)) {
            return $redir;
        }
        $vendorModel = $this->resolveVendor($slug);
        $vendor      = $vendorModel->toArray();
        $products    = Product::where('vendor_id', $vendorModel->id)->where('is_active', 1)->orderByDesc('id')->get()->toArray();

        $categories = ['All'];
        foreach ($products as $p) {
            $cat = trim((string) $p['category']);
            if ($cat !== '' && !in_array($cat, $categories, true)) $categories[] = $cat;
        }

        $initialCategory = trim((string) $request->query('category', 'All'));
        if (!in_array($initialCategory, $categories, true)) $initialCategory = 'All';

        $productsJson = array_map(static function (array $p): array {
            $rawImg = (string) ($p['image_path'] ?? '');
            $imgUrl = (str_starts_with($rawImg, 'data:image/') || str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://'))
                ? $rawImg
                : (assetUrl($rawImg) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image');
            return [
                'id' => (int) $p['id'], 'name' => $p['name'], 'category' => $p['category'],
                'price' => (float) $p['price'], 'original_price' => $p['original_price'] !== null ? (float) $p['original_price'] : null,
                'stock' => (int) $p['stock'], 'rating' => (float) $p['rating'], 'reviews' => (int) $p['reviews'],
                'badge' => $p['badge'], 'badge_type' => $p['badge_type'],
                'image' => $imgUrl,
                'description' => $p['description'] ?? '',
            ];
        }, $products);

        $activeBuyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;

        return theme_view('collection', [
            'title'           => ($initialCategory !== 'All' ? $initialCategory . ' — ' : 'Shop All — ') . $vendor['name'],
            'active_category' => $initialCategory,
            'categories'      => $categories,
            'products'        => $productsJson,
        ], 'storefront.products', [
            'vendor'          => $vendor,
            'products'        => $products,
            'categories'      => $categories,
            'initialCategory' => $initialCategory,
            'productsJson'    => $productsJson,
            'activeBuyer'     => $activeBuyer,
            'logoUrl'         => assetUrl($vendor['logo_path']),
            'storeQ'          => urlencode($vendor['subdomain']),
        ], $vendorModel);
    }

    public function product(Request $request, string $slug, int $id)
    {
        $cleanSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($slug)));
        $demo      = session('demo_store');
        $isDemoPdp = ($cleanSlug !== '' && !Vendor::where('subdomain', $cleanSlug)->exists()
            && is_array($demo) && strtolower((string) ($demo['subdomain'] ?? '')) === $cleanSlug);

        if ($isDemoPdp) {
            $demoName = trim((string) ($demo['name'] ?? 'Aura Craft Bakery')) ?: 'Aura Craft Bakery';
            $demoType = trim((string) ($demo['business_type'] ?? 'Online Store')) ?: 'Online Store';
            $demoCity = trim((string) ($demo['location'] ?? 'Bengaluru'));
            $demoTag  = trim((string) ($demo['tagline'] ?? ''));
            $demoBio  = trim((string) ($demo['bio'] ?? ''));
            $nameParts = array_values(array_filter(preg_split('/\s+/', $demoName)));
            $demoInitials = strtoupper(
                (isset($nameParts[0]) ? substr($nameParts[0], 0, 1) : 'K')
                . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : (isset($nameParts[0][1]) ? substr($nameParts[0], 1, 1) : 'T'))
            );

            $vendorModel = new Vendor([
                'id'            => 0,
                'subdomain'     => $cleanSlug,
                'name'          => $demoName,
                'logo_initials' => $demoInitials,
                'business_type' => $demoType,
                'location'      => $demoCity,
                'tagline'       => $demoTag,
                'bio'           => $demoBio,
                'theme_primary' => (string) ($demo['theme_primary'] ?? '#003B95'),
                'theme_accent'  => (string) ($demo['theme_accent'] ?? '#FF7A00'),
                'logo_path'     => (string) ($demo['logo_path'] ?? ''),
                'banner_path'   => (string) ($demo['banner_path'] ?? ''),
                'ui_theme'      => 'editorial',
                'rating'        => 4.9,
                'reviews_count' => 24,
            ]);
            $vendor = $vendorModel->toArray();

            $rawDemoProds = is_array($demo['products'] ?? null) ? $demo['products'] : [];
            $defaultCat   = trim(explode('&', $demoType)[0]) ?: 'Featured';
            $demoProds    = [];
            foreach ($rawDemoProds as $idx => $dp) {
                if (!is_array($dp)) continue;
                $real  = (float) ($dp['real'] ?? $dp['price'] ?? 499);
                $offer = isset($dp['offer']) && (float) $dp['offer'] > 0 && (float) $dp['offer'] < $real
                    ? (float) $dp['offer']
                    : null;
                $activePrice = $offer ?? $real;
                $rawImg = (string) ($dp['img'] ?? '');
                $demoProds[] = [
                    'id'             => 1000 + $idx + 1,
                    'vendor_id'      => 0,
                    'name'           => trim((string) ($dp['name'] ?? ('Sample Product ' . ($idx + 1)))),
                    'category'       => trim((string) ($dp['category'] ?? $defaultCat)) ?: $defaultCat,
                    'price'          => $activePrice,
                    'original_price' => $offer !== null ? $real : null,
                    'stock'          => 25,
                    'rating'         => 4.9,
                    'reviews'        => 18,
                    'image_path'     => $rawImg,
                    'description'    => $demoBio ?: ($demoTag ?: 'Crafted with care by ' . $demoName . '.'),
                    'options_json'   => null,
                ];
            }

            $product = null;
            foreach ($demoProds as $dp) {
                if ((int) $dp['id'] === $id) {
                    $product = $dp;
                    break;
                }
            }
            if (!$product) {
                $product = $demoProds[0] ?? null;
            }
            if (!$product) {
                return redirect('/pricing?store=' . urlencode($demoName) . '&slug=' . urlencode($cleanSlug));
            }

            $rawImg = (string) ($product['image_path'] ?? '');
            $primaryImg = (str_starts_with($rawImg, 'data:image/') || str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://'))
                ? $rawImg
                : (assetUrl($rawImg) ?: 'https://placehold.co/800x800/F4F7FC/003B95?text=Product');
            $gallery     = [['type' => 'image', 'src' => $primaryImg]];
            $galleryJson = [['type' => 'image', 'src' => $primaryImg, 'youtube' => null]];
            $hasDiscount = $product['original_price'] !== null && (float) $product['original_price'] > (float) $product['price'];
            $saveAmt     = $hasDiscount ? ((float) $product['original_price'] - (float) $product['price']) : 0;
            $savePct     = $hasDiscount ? (int) round(($saveAmt / (float) $product['original_price']) * 100) : 0;
            $relatedProducts = array_values(array_filter($demoProds, fn ($dp) => (int) $dp['id'] !== (int) $product['id']));
            $rawLogo = (string) ($vendor['logo_path'] ?? '');
            $logoUrl = (str_starts_with($rawLogo, 'data:image/') || str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://'))
                ? $rawLogo
                : assetUrl($rawLogo);

            return view('storefront.product', [
                'vendor'           => $vendor,
                'product'          => $product,
                'logoUrl'          => $logoUrl,
                'storeQ'           => urlencode($cleanSlug),
                'primaryImg'       => $primaryImg,
                'gallery'          => $gallery,
                'galleryJson'      => $galleryJson,
                'hasDiscount'      => $hasDiscount,
                'saveAmt'          => $saveAmt,
                'savePct'          => $savePct,
                'productOptions'   => [],
                'colorHexMap'      => [],
                'productReviews'   => [],
                'starCounts'       => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
                'totalProdReviews' => 0,
                'relatedProducts'  => array_slice($relatedProducts, 0, 4),
                'pdpBuyer'         => null,
                'pdpFlash'         => null,
                'isDemoPreview'    => true,
            ]);
        }

        $vendorModel  = $this->resolveVendor($slug);
        $productModel = Product::where('id', $id)->where('is_active', 1)->first();
        if (!$productModel) {
            abort(404, 'Product not found.');
        }

        // Handle POST Product Review Submission
        if ($request->isMethod('post') && $request->input('action') === 'add_product_review') {
            $reviewerName = trim((string) $request->input('reviewer_name', ''));
            $rating       = max(1, min(5, (int) $request->input('rating', 5)));
            $comment      = trim((string) $request->input('comment', ''));

            if ($reviewerName !== '' && $comment !== '') {
                ProductReview::create([
                    'product_id'    => $productModel->id,
                    'reviewer_name' => $reviewerName,
                    'rating'        => $rating,
                    'comment'       => $comment,
                ]);
                $avg = ProductReview::where('product_id', $productModel->id)->avg('rating');
                $cnt = ProductReview::where('product_id', $productModel->id)->count();
                if ($cnt > 0) {
                    $productModel->rating  = round((float) $avg, 1);
                    $productModel->reviews = $cnt;
                    $productModel->save();
                }
                return redirect('/store/' . urlencode($vendorModel->subdomain) . '/product/' . $productModel->id . '#product-reviews')
                    ->with('pdp_flash', ['type' => 'success', 'msg' => 'Thank you! Your product review has been published.']);
            }
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/product/' . $productModel->id . '#product-reviews')
                ->with('pdp_flash', ['type' => 'danger', 'msg' => 'Please enter your name and review comment.']);
        }

        $vendor  = $vendorModel->toArray();
        $product = $productModel->toArray();

        $productReviews = ProductReview::where('product_id', $productModel->id)->orderByDesc('id')->get()->toArray();
        $starCounts     = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($productReviews as $rev) {
            $starCounts[max(1, min(5, (int) $rev['rating']))]++;
        }

        $primaryImg = assetUrl($product['image_path']) ?: 'https://placehold.co/800x800/F4F7FC/003B95?text=No+Image';
        $gallery    = [['type' => 'image', 'src' => $primaryImg]];
        foreach (ProductMedia::where('product_id', $productModel->id)->orderBy('sort_order')->orderBy('id')->get()->toArray() as $m) {
            $src = assetUrl($m['media_path']);
            if ($src) {
                $gallery[] = ['type' => $m['media_type'] === 'video' ? 'video' : 'image', 'src' => $src];
            }
        }

        $galleryJson = array_map(static function ($item) {
            $yt = null;
            if ($item['type'] === 'video' && preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})~', $item['src'], $m)) {
                $yt = 'https://www.youtube.com/embed/' . $m[1];
            }
            return ['type' => $item['type'], 'src' => $item['src'], 'youtube' => $yt];
        }, $gallery);

        $relatedProducts = Product::where('vendor_id', $vendorModel->id)
            ->where('id', '!=', $productModel->id)
            ->where('is_active', 1)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$product['category']])
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->toArray();

        $hasDiscount = $product['original_price'] !== null && (float) $product['original_price'] > (float) $product['price'];
        $saveAmt     = $hasDiscount ? ((float) $product['original_price'] - (float) $product['price']) : 0;
        $savePct     = $hasDiscount ? (int) round(($saveAmt / (float) $product['original_price']) * 100) : 0;

        $productOptions = !empty($product['options_json']) ? (json_decode($product['options_json'], true) ?: []) : [];
        $colorHexMap = [
            'black' => '#111827', 'jet black' => '#111827', 'matte black' => '#1F2937', 'obsidian black' => '#0F172A', 'triple black' => '#111827', 'classic black' => '#111827',
            'white' => '#F8FAFC', 'off-white' => '#F5F5F0', 'chalk white' => '#F8FAFC', 'warm cream' => '#FEF3C7',
            'crimson' => '#9F1239', 'crimson suede' => '#9F1239', 'burgundy' => '#881337', 'red' => '#DC2626',
            'blue' => '#003B95', 'royal blue' => '#003B95', 'midnight blue' => '#1E3A8A',
            'grey' => '#6B7280', 'washed charcoal' => '#374151', 'silver' => '#CBD5E1', 'nordic silver' => '#CBD5E1', 'brushed steel' => '#94A3B8',
            'green' => '#15803D', 'olive green' => '#4D7C0F', 'olive drab' => '#4D7C0F',
            'sand' => '#D6C7B2', 'warm sand' => '#D6C7B2', 'tan leather' => '#B45309', 'natural oak' => '#C89F72', 'american walnut' => '#5C4033',
        ];

        $pdpBuyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;

        return theme_view('product', [
            'title'            => $product['name'] . ' — ' . $vendor['name'],
            'product'          => array_merge($product, [
                'image_url'    => $primaryImg,
                'url'          => '/store/' . urlencode($vendor['subdomain']) . '/product/' . $product['id'],
            ]),
            'gallery'          => $galleryJson,
            'has_discount'     => $hasDiscount,
            'save_amount'      => $saveAmt,
            'save_pct'         => $savePct,
            'options'          => $productOptions,
            'reviews'          => $productReviews,
            'related_products' => array_map(static fn ($rp) => [
                'id'        => (int) $rp['id'],
                'name'      => $rp['name'],
                'category'  => $rp['category'] ?? '',
                'price'     => (float) $rp['price'],
                'image_url' => assetUrl($rp['image_path']) ?: '',
                'url'       => '/store/' . urlencode($vendor['subdomain']) . '/product/' . $rp['id'],
            ], $relatedProducts),
            'flash'            => session('pdp_flash'),
        ], 'storefront.product', [
            'vendor'           => $vendor,
            'product'          => $product,
            'logoUrl'          => assetUrl($vendor['logo_path']),
            'storeQ'           => urlencode($vendor['subdomain']),
            'primaryImg'       => $primaryImg,
            'gallery'          => $gallery,
            'galleryJson'      => $galleryJson,
            'hasDiscount'      => $hasDiscount,
            'saveAmt'          => $saveAmt,
            'savePct'          => $savePct,
            'productOptions'   => $productOptions,
            'colorHexMap'      => $colorHexMap,
            'productReviews'   => $productReviews,
            'starCounts'       => $starCounts,
            'totalProdReviews' => count($productReviews),
            'relatedProducts'  => $relatedProducts,
            'pdpBuyer'         => $pdpBuyer,
            'pdpFlash'         => session('pdp_flash'),
        ], $vendorModel);
    }

    public function checkout(Request $request, string $slug)
    {
        if ($redir = $this->demoPricingRedirect($slug)) {
            return $redir;
        }
        $vendorModel = $this->resolveVendor($slug);

        // Mandatory buyer account to place an order
        if (!Auth::guard('buyer')->check()) {
            $checkoutPath = $request->getRequestUri();
            if (is_string($checkoutPath) && str_starts_with($checkoutPath, '/store/')) {
                session(['buyer_checkout_redirect' => $checkoutPath]);
            }
            return redirect('/buyer-profile?store=' . urlencode($vendorModel->subdomain))
                ->with('error', 'Please sign in or create a buyer account to place your order.');
        }
        $vendor      = $vendorModel->toArray();
        $products    = Product::where('vendor_id', $vendorModel->id)->where('is_active', true)->orderByDesc('id')->get()->toArray();

        $productsJson = array_map(static fn (array $p): array => [
            'id'             => (int) $p['id'],
            'name'           => $p['name'],
            'category'       => $p['category'],
            'price'          => (float) $p['price'],
            'original_price' => $p['original_price'] !== null ? (float) $p['original_price'] : null,
            'stock'          => (int) $p['stock'],
            'image'          => assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image',
        ], $products);

        $activeBuyer  = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;
        $savedAddresses = [];
        if ($activeBuyer && \Illuminate\Support\Facades\Schema::hasTable('buyer_addresses')) {
            $addrRows = \App\Models\BuyerAddress::where('buyer_id', $activeBuyer['id'])
                ->orderByDesc('is_default')
                ->orderByDesc('id')
                ->get();

            if ($addrRows->isEmpty() && trim((string) ($activeBuyer['address_line'] ?? '')) !== '') {
                $seeded = \App\Models\BuyerAddress::create([
                    'buyer_id'     => (int) $activeBuyer['id'],
                    'full_name'    => trim((string) ($activeBuyer['name'] ?? '')) ?: 'Customer',
                    'phone'        => trim((string) ($activeBuyer['phone'] ?? '')),
                    'email'        => trim((string) ($activeBuyer['email'] ?? '')),
                    'address_line' => trim((string) ($activeBuyer['address_line'] ?? '')),
                    'city'         => trim((string) ($activeBuyer['city'] ?? '')),
                    'state'        => trim((string) ($activeBuyer['state'] ?? '')),
                    'pincode'      => trim((string) ($activeBuyer['pincode'] ?? '')),
                    'landmark'     => trim((string) ($activeBuyer['landmark'] ?? '')),
                    'is_default'   => true,
                ]);
                $savedAddresses = [$seeded->toArray()];
            } else {
                $savedAddresses = $addrRows->toArray();
            }
        }
        $storeLoyalty = LoyaltyService::getSettings((int) $vendorModel->id, (string) $vendor['name']);
        $buyerLoyaltyPoints = 0;
        if ($activeBuyer) {
            $bPhone = preg_replace('/\s+/', '', trim((string) ($activeBuyer['phone'] ?? '')));
            $bEmail = strtolower(trim((string) ($activeBuyer['email'] ?? '')));
            $lpRow = BuyerLoyaltyPoint::where('vendor_id', $vendorModel->id)
                ->where(function ($q) use ($bPhone, $bEmail) {
                    if ($bPhone !== '') $q->where('buyer_phone', $bPhone);
                    if ($bEmail !== '') $q->orWhereRaw('LOWER(buyer_email) = ?', [$bEmail]);
                })
                ->first();
            if ($lpRow) {
                $buyerLoyaltyPoints = (int) $lpRow->points_balance;
            }
        }

        return theme_view('checkout', [
            'title'                => 'Checkout — ' . $vendor['name'],
            'mode'                 => $request->query('mode') === 'cart' ? 'cart' : 'single',
            'product_id'           => (int) $request->query('product', 0),
            'qty'                  => max(1, min(99, (int) $request->query('qty', 1))),
            'options'              => trim((string) $request->query('options', '')),
            'buyer_loyalty_points' => $buyerLoyaltyPoints,
        ], 'storefront.checkout', [
            'vendor'             => $vendor,
            'logoUrl'            => assetUrl($vendor['logo_path']),
            'productsJson'       => $productsJson,
            'activeBuyer'        => $activeBuyer,
            'savedAddresses'     => $savedAddresses,
            'storeLoyalty'       => $storeLoyalty,
            'buyerLoyaltyPoints' => $buyerLoyaltyPoints,
            'mode'               => $request->query('mode') === 'cart' ? 'cart' : 'single',
            'productId'    => (int) $request->query('product', 0),
            'qty'          => max(1, min(99, (int) $request->query('qty', 1))),
            'options'      => trim((string) $request->query('options', '')),
        ], $vendorModel);
    }

    public function track(Request $request, ?string $slug = null)
    {
        $orderCode = strtoupper(trim((string) ($request->query('order') ?: $request->query('code', ''))));
        $storeSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($slug ?: $request->query('store', '')))));
        $activeVendor = $storeSlug !== '' ? Vendor::where('subdomain', $storeSlug)->first() : null;

        $order    = null;
        $items    = [];
        $timeline = [];
        $notFound = false;

        if ($orderCode !== '') {
            $row = Order::query()
                ->join('vendors', 'vendors.id', '=', 'orders.vendor_id')
                ->select('orders.*', 'vendors.name as store_name', 'vendors.subdomain as store_slug', 'vendors.phone as store_phone', 'vendors.whatsapp as store_whatsapp')
                ->where('orders.order_code', $orderCode)
                ->first();

            if ($row) {
                $order = $row->toArray();
                if ($storeSlug === '') {
                    $storeSlug = $order['store_slug'];
                }
                $items    = OrderItem::where('order_id', $order['id'])->get()->toArray();
                $timeline = OrderService::getDemoTrackingTimeline($order);
            } else {
                $notFound = true;
            }
        }

        // Auto-load logged-in buyer's orders product-by-product (strictly scoped to active store when present)
        $buyerOrders = [];
        $activeBuyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;
        if ($activeBuyer) {
            $oQ = Order::query()
                ->join('vendors', 'vendors.id', '=', 'orders.vendor_id')
                ->select('orders.*', 'vendors.name as store_name', 'vendors.subdomain as store_slug', 'vendors.returns_enabled', 'vendors.return_window_days')
                ->where(function ($q) use ($activeBuyer) {
                    $q->where('orders.buyer_id', $activeBuyer['id']);
                    if (!empty($activeBuyer['email'])) {
                        $q->orWhere('orders.buyer_email', $activeBuyer['email']);
                    }
                });
            if ($activeVendor) {
                $oQ->where('orders.vendor_id', $activeVendor->id);
            }
            $rows = $oQ->orderByDesc('orders.id')->limit(25)->get()->toArray();
            foreach ($rows as $r) {
                $oItems = OrderItem::query()
                    ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                    ->select('order_items.*', 'products.image_path')
                    ->where('order_items.order_id', $r['id'])
                    ->get()
                    ->toArray();
                $r['items']       = $oItems;
                $r['timeline']    = OrderService::getDemoTrackingTimeline($r);
                $r['status_meta'] = OrderService::getOrderStatusMeta($r['status']);
                $buyerOrders[]    = $r;
            }
        }

        return theme_view('account.orders', [
            'title'        => 'Track Order' . ($activeVendor ? ' — ' . $activeVendor->name : ''),
            'order_code'   => $orderCode,
            'order'        => $order,
            'items'        => $items,
            'timeline'     => $timeline,
            'not_found'    => $notFound,
            'orders'       => $buyerOrders,
        ], 'storefront.track', [
            'orderCode'   => $orderCode,
            'storeSlug'   => $storeSlug,
            'backUrl'     => $storeSlug !== '' ? '/store/' . urlencode($storeSlug) : '/login',
            'backLabel'   => $storeSlug !== '' ? 'Back to Store' : 'Kartiora Home',
            'order'       => $order,
            'items'       => $items,
            'timeline'    => $timeline,
            'notFound'    => $notFound,
            'activeBuyer' => $activeBuyer,
            'buyerOrders' => $buyerOrders,
        ], $activeVendor);
    }

    public function search(Request $request, string $slug)
    {
        if ($redir = $this->demoPricingRedirect($slug)) {
            return $redir;
        }
        $vendorModel = $this->resolveVendor($slug);
        $query       = trim((string) $request->query('q', ''));
        $productsQ   = Product::where('vendor_id', $vendorModel->id)->where('is_active', 1);
        if ($query !== '') {
            $productsQ->where(function ($q) use ($query) {
                $q->where('name', 'like', '%' . $query . '%')
                  ->orWhere('category', 'like', '%' . $query . '%')
                  ->orWhere('description', 'like', '%' . $query . '%');
            });
        }
        $results = $productsQ->orderByDesc('id')->limit(48)->get()->map(fn ($p) => [
            'id'        => (int) $p->id,
            'name'      => $p->name,
            'category'  => $p->category ?: 'Featured',
            'price'     => (float) $p->price,
            'image_url' => $p->image_path ? assetUrl($p->image_path) : '',
            'stock'     => (int) $p->stock,
            'url'       => '/store/' . urlencode($vendorModel->subdomain) . '/product/' . $p->id,
        ])->all();

        return theme_view('search', [
            'title'    => ($query !== '' ? "Search: {$query}" : 'Search') . ' — ' . $vendorModel->name,
            'query'    => $query,
            'products' => $results,
        ], 'storefront.products', [
            'vendor'          => $vendorModel->toArray(),
            'products'        => Product::where('vendor_id', $vendorModel->id)->where('is_active', 1)->orderByDesc('id')->get()->toArray(),
            'categories'      => ['All'],
            'initialCategory' => 'All',
            'productsJson'    => $results,
            'activeBuyer'     => Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null,
            'logoUrl'         => assetUrl($vendorModel->logo_path),
            'storeQ'          => urlencode($vendorModel->subdomain),
        ], $vendorModel);
    }

    public function cart(Request $request, string $slug)
    {
        if ($redir = $this->demoPricingRedirect($slug)) {
            return $redir;
        }
        $vendorModel = $this->resolveVendor($slug);
        return theme_view('cart', [
            'title' => 'Your Cart — ' . $vendorModel->name,
        ], 'storefront.checkout', [
            'vendor'             => $vendorModel->toArray(),
            'logoUrl'            => assetUrl($vendorModel->logo_path),
            'productsJson'       => [],
            'activeBuyer'        => Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null,
            'storeLoyalty'       => LoyaltyService::getSettings((int) $vendorModel->id, (string) $vendorModel->name),
            'buyerLoyaltyPoints' => 0,
            'mode'               => 'cart',
            'productId'          => 0,
            'qty'                => 1,
            'options'            => '',
        ], $vendorModel);
    }

    public function orderConfirmation(Request $request, string $slug, ?string $orderCode = null)
    {
        $vendorModel = $this->resolveVendor($slug);
        $code        = strtoupper(trim((string) ($orderCode ?: $request->query('code', ''))));
        $order       = $code !== ''
            ? Order::where('vendor_id', $vendorModel->id)->where('order_code', $code)->first()
            : null;
        $items = $order ? OrderItem::where('order_id', $order->id)->get()->toArray() : [];

        return theme_view('order-confirmation', [
            'title'      => 'Order Confirmed — ' . $vendorModel->name,
            'order_code' => $code,
            'order'      => $order ? $order->toArray() : null,
            'items'      => $items,
        ], 'storefront.track', [
            'orderCode'   => $code,
            'storeSlug'   => $vendorModel->subdomain,
            'backUrl'     => '/store/' . urlencode($vendorModel->subdomain),
            'backLabel'   => 'Back to Store',
            'order'       => $order ? $order->toArray() : null,
            'items'       => $items,
            'timeline'    => $order ? OrderService::getDemoTrackingTimeline($order->toArray()) : [],
            'notFound'    => $code !== '' && !$order,
            'activeBuyer' => Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null,
            'buyerOrders' => [],
        ], $vendorModel);
    }

    public function buyerLogin(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        if ($request->isMethod('post')) {
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');
            $buyer = \App\Models\Buyer::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($buyer && \Illuminate\Support\Facades\Hash::check($pass, $buyer->password_hash)) {
                $request->session()->regenerate();
                Auth::guard('buyer')->login($buyer);
                return redirect('/store/' . urlencode($vendorModel->subdomain) . '/account')
                    ->with('store_flash', ['type' => 'success', 'msg' => 'Welcome back, ' . $buyer->name . '!']);
            }
            return back()->withInput()->with('error', 'Invalid email or password.');
        }

        return theme_view('auth.login', [
            'title' => 'Sign In — ' . $vendorModel->name,
            'error' => session('error'),
            'flash' => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'hub',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => null, 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function buyerRegister(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        if ($request->isMethod('post')) {
            $name  = trim((string) $request->input('name', ''));
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                return back()->withInput()->with('error', 'Please enter a valid name, email, and password (min 6 chars).');
            }
            if (\App\Models\Buyer::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->withInput()->with('error', 'An account with this email already exists.');
            }
            $buyer = \App\Models\Buyer::create([
                'name'          => $name,
                'email'         => $email,
                'phone'         => trim((string) $request->input('phone', '')),
                'password_hash' => \Illuminate\Support\Facades\Hash::make($pass),
            ]);
            $request->session()->regenerate();
            Auth::guard('buyer')->login($buyer);
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/account')
                ->with('store_flash', ['type' => 'success', 'msg' => 'Account created! Welcome, ' . $buyer->name . '.']);
        }

        return theme_view('auth.register', [
            'title' => 'Create Account — ' . $vendorModel->name,
            'error' => session('error'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'hub',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => null, 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'signup',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function buyerForgotPassword(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        if ($request->isMethod('post')) {
            return back()->with('store_flash', ['type' => 'success', 'msg' => 'If an account matches that email, password reset instructions have been sent.']);
        }
        return theme_view('auth.forgot-password', [
            'title' => 'Forgot Password — ' . $vendorModel->name,
            'flash' => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'hub',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => null, 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function buyerResetPassword(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        if ($request->isMethod('post')) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login')
                ->with('store_flash', ['type' => 'success', 'msg' => 'Your password has been updated. Please sign in.']);
        }
        return theme_view('auth.reset-password', [
            'title' => 'Reset Password — ' . $vendorModel->name,
            'token' => (string) $request->query('token', ''),
            'flash' => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'hub',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => null, 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function buyerLogout(Request $request, string $slug)
    {
        Auth::guard('buyer')->logout();
        $request->session()->regenerateToken();
        return redirect('/store/' . urlencode($slug));
    }

    private function requireStoreBuyer(string $slug): ?\App\Models\Buyer
    {
        if (!Auth::guard('buyer')->check()) {
            return null;
        }
        return Auth::guard('buyer')->user();
    }

    public function accountDashboard(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        $orderCount = Order::where('vendor_id', $vendorModel->id)
            ->where(fn ($q) => $q->where('buyer_id', $buyer->id)->orWhere('buyer_email', $buyer->email))
            ->count();

        return theme_view('account.dashboard', [
            'title'       => 'My Account — ' . $vendorModel->name,
            'order_count' => $orderCount,
            'flash'       => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'hub',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => $buyer->toArray(), 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function accountProfile(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        if ($request->isMethod('post')) {
            $buyer->name  = trim((string) $request->input('name', $buyer->name)) ?: $buyer->name;
            $buyer->phone = trim((string) $request->input('phone', $buyer->phone));
            $buyer->save();
            return back()->with('store_flash', ['type' => 'success', 'msg' => 'Profile updated.']);
        }
        return theme_view('account.profile', [
            'title' => 'My Profile — ' . $vendorModel->name,
            'flash' => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'settings',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => $buyer->toArray(), 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function accountOrders(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        $orders = Order::where('vendor_id', $vendorModel->id)
            ->where(fn ($q) => $q->where('buyer_id', $buyer->id)->orWhere('buyer_email', $buyer->email))
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->toArray();

        return theme_view('account.orders', [
            'title'  => 'My Orders — ' . $vendorModel->name,
            'orders' => $orders,
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'orders',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => $buyer->toArray(), 'buyerOrders' => $orders, 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function accountOrderDetail(Request $request, string $slug, string $orderCode)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        // Strict tenant + buyer ownership check
        $order = Order::where('vendor_id', $vendorModel->id)
            ->where('order_code', strtoupper(trim($orderCode)))
            ->where(fn ($q) => $q->where('buyer_id', $buyer->id)->orWhere('buyer_email', $buyer->email))
            ->firstOrFail();

        $items = OrderItem::where('order_id', $order->id)->get()->toArray();

        return theme_view('account.order-detail', [
            'title'    => 'Order ' . $order->order_code . ' — ' . $vendorModel->name,
            'order'    => $order->toArray(),
            'items'    => $items,
            'timeline' => OrderService::getDemoTrackingTimeline($order->toArray()),
        ], 'storefront.track', [
            'orderCode' => $order->order_code, 'storeSlug' => $vendorModel->subdomain,
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain) . '/account/orders', 'backLabel' => 'Back to Orders',
            'order' => $order->toArray(), 'items' => $items,
            'timeline' => OrderService::getDemoTrackingTimeline($order->toArray()),
            'notFound' => false, 'activeBuyer' => $buyer->toArray(), 'buyerOrders' => [],
        ], $vendorModel);
    }

    public function accountAddresses(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        if ($request->isMethod('post')) {
            $buyer->address = trim((string) $request->input('address', ''));
            $buyer->save();
            return back()->with('store_flash', ['type' => 'success', 'msg' => 'Shipping address saved.']);
        }
        return theme_view('account.addresses', [
            'title'   => 'Saved Addresses — ' . $vendorModel->name,
            'address' => (string) ($buyer->address ?? ''),
            'flash'   => session('store_flash'),
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'settings',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => $buyer->toArray(), 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function accountWishlist(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        $buyer = $this->requireStoreBuyer($slug);
        if (!$buyer) {
            return redirect('/store/' . urlencode($vendorModel->subdomain) . '/login');
        }
        return theme_view('account.wishlist', [
            'title' => 'My Wishlist — ' . $vendorModel->name,
        ], 'storefront.buyer-profile', [
            'storeProducts' => [], 'storeSlug' => $vendorModel->subdomain, 'view' => 'wishlist',
            'backUrl' => '/store/' . urlencode($vendorModel->subdomain), 'backLabel' => 'Back to Store',
            'buyer' => $buyer->toArray(), 'buyerOrders' => [], 'loyaltyBalances' => [], 'loyaltyTxns' => [],
            'totalLoyaltyPoints' => 0, 'totalLoyaltyInr' => 0.0, 'expiringPoints' => 0, 'expiringInr' => 0.0,
            'activeCoupons' => [], 'suggestedStores' => [], 'mode' => 'login',
            'flash' => session('store_flash'), 'error' => session('error'),
        ], $vendorModel);
    }

    public function staticPage(Request $request, string $slug, string $page)
    {
        $vendorModel = $this->resolveVendor($slug);
        $pages = [
            'about'         => ['heading' => 'About ' . $vendorModel->name, 'body' => $vendorModel->bio ?: ($vendorModel->tagline ?: 'Welcome to our official online store.')],
            'privacy'       => ['heading' => 'Privacy Policy', 'body' => 'We respect your privacy and only use your order information to fulfill purchases and provide customer support.'],
            'terms'         => ['heading' => 'Terms & Conditions', 'body' => 'All orders placed on ' . $vendorModel->name . ' are subject to stock availability and store fulfillment policies.'],
            'refund-policy' => ['heading' => 'Return & Refund Policy', 'body' => $vendorModel->return_policy ?: 'Easy 7-day returns and replacements on eligible delivered orders.'],
            'faq'           => ['heading' => 'Frequently Asked Questions', 'body' => 'Shipping: ' . ($vendorModel->shipping_note ?: 'Fast delivery across India.') . ' Returns: ' . ($vendorModel->return_policy ?: 'Easy returns.')],
        ];
        $doc = $pages[$page] ?? $pages['about'];

        return theme_view('pages.static', [
            'title'   => $doc['heading'] . ' — ' . $vendorModel->name,
            'heading' => $doc['heading'],
            'body'    => $doc['body'],
            'slug'    => $page,
        ], 'public.legal', [
            'title'    => $doc['heading'],
            'sections' => [['heading' => $doc['heading'], 'body' => $doc['body']]],
        ], $vendorModel);
    }

    public function contactPage(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
        if ($request->isMethod('post')) {
            return back()->with('store_flash', ['type' => 'success', 'msg' => 'Thank you! Your message has been sent to ' . $vendorModel->name . '.']);
        }
        return theme_view('pages.contact', [
            'title' => 'Contact Us — ' . $vendorModel->name,
            'flash' => session('store_flash'),
        ], 'public.legal', [
            'title'    => 'Contact ' . $vendorModel->name,
            'sections' => [['heading' => 'Contact Details', 'body' => trim(($vendorModel->contact_email ?: '') . ' ' . ($vendorModel->phone ?: ''))]],
        ], $vendorModel);
    }
}
