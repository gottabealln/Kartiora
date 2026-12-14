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

        $allowedThemes = ['classic', 'editorial', 'boutique'];
        $requestedTheme = strtolower(trim((string) $request->query('theme', '')));
        $activeUiTheme  = in_array($requestedTheme, $allowedThemes, true)
            ? $requestedTheme
            : (in_array($vendor['ui_theme'] ?? 'editorial', $allowedThemes, true) ? $vendor['ui_theme'] : 'editorial');

        $viewName = match ($activeUiTheme) {
            'editorial' => 'storefront.themes.editorial',
            'boutique'  => 'storefront.themes.boutique',
            default     => 'storefront.home',
        };

        $sfContent = StorefrontContentService::getPublished($vendorModel, $products);

        return view($viewName, [
            'vendor' => $vendor, 'sfContent' => $sfContent, 'isDemoPreview' => false, 'subdomainDisplay' => $vendor['subdomain'] . '.kartiora.com',
            'logoUrl' => assetUrl($vendor['logo_path']), 'bannerUrl' => assetUrl($vendor['banner_path']),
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

        return view('storefront.categories', [
            'vendor'      => $vendor,
            'products'    => $products,
            'categoryMap' => $categoryMap,
            'logoUrl'     => assetUrl($vendor['logo_path']),
            'storeQ'      => urlencode($vendor['subdomain']),
        ]);
    }

    public function products(Request $request, string $slug)
    {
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

        $productsJson = array_map(static fn (array $p): array => [
            'id' => (int) $p['id'], 'name' => $p['name'], 'category' => $p['category'],
            'price' => (float) $p['price'], 'original_price' => $p['original_price'] !== null ? (float) $p['original_price'] : null,
            'stock' => (int) $p['stock'], 'rating' => (float) $p['rating'], 'reviews' => (int) $p['reviews'],
            'badge' => $p['badge'], 'badge_type' => $p['badge_type'],
            'image' => assetUrl($p['image_path']) ?: 'https://placehold.co/600x600/F5F4FF/5B63FF?text=No+Image',
            'description' => $p['description'] ?? '',
        ], $products);

        $activeBuyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;

        return view('storefront.products', [
            'vendor'          => $vendor,
            'products'        => $products,
            'categories'      => $categories,
            'initialCategory' => $initialCategory,
            'productsJson'    => $productsJson,
            'activeBuyer'     => $activeBuyer,
            'logoUrl'         => assetUrl($vendor['logo_path']),
            'storeQ'          => urlencode($vendor['subdomain']),
        ]);
    }

    public function product(Request $request, string $slug, int $id)
    {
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

        return view('storefront.product', [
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
        ]);
    }

    public function checkout(Request $request, string $slug)
    {
        $vendorModel = $this->resolveVendor($slug);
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

        return view('storefront.checkout', [
            'vendor'             => $vendor,
            'logoUrl'            => assetUrl($vendor['logo_path']),
            'productsJson'       => $productsJson,
            'activeBuyer'        => $activeBuyer,
            'storeLoyalty'       => $storeLoyalty,
            'buyerLoyaltyPoints' => $buyerLoyaltyPoints,
            'mode'               => $request->query('mode') === 'cart' ? 'cart' : 'single',
            'productId'    => (int) $request->query('product', 0),
            'qty'          => max(1, min(99, (int) $request->query('qty', 1))),
            'options'      => trim((string) $request->query('options', '')),
        ]);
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

        return view('storefront.track', [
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
        ]);
    }
}
