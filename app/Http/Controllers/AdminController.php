<?php

namespace App\Http\Controllers;

use App\Models\BuyerLoyaltyPoint;
use App\Models\LoyaltyTransaction;
use App\Models\NotificationSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\ReturnRequest;
use App\Models\SellerActivityLog;
use App\Models\StoreNotification;
use App\Models\SupportMessage;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Services\CustomDomainService;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PlanCatalogService;
use App\Services\RazorpayService;
use App\Services\ReturnNotificationService;
use App\Services\ThemeService;
use App\Services\UploadService;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    private const ALLOWED_TABS = ['store', 'products', 'inventory', 'categories', 'orders', 'returns', 'payments', 'payment-approvals', 'loyalty', 'analytics', 'notifications', 'support', 'staff'];

    public function showTab(Request $request, string $tab = 'store')
    {
        if (!in_array($tab, self::ALLOWED_TABS, true)) {
            $tab = 'store';
        }

        $isAdminDemo = (bool) $request->attributes->get('is_admin_demo', false);
        $isSuperAdminImpersonating = (bool) $request->attributes->get('is_superadmin_impersonating', false);
        $vendorModel = $request->attributes->get('active_vendor');

        // Strict plan-tier feature gates (enforced server-side)
        $planTier     = PlanCatalogService::normalizeTier((string) ($vendorModel->plan_tier ?? 'starter'));
        $entitlements = PlanCatalogService::getEntitlements($planTier);
        $bypassGates  = $isAdminDemo || $isSuperAdminImpersonating;

        if ($tab === 'loyalty' && !$bypassGates && !$entitlements['can_loyalty']) {
            return redirect('/admin/store')
                ->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'Loyalty Points is available exclusively on the Ultimate plan (₹2,999/mo). Upgrade your plan to unlock it.',
                ])
                ->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('loyalty', $planTier));
        }

        if ($tab === 'notifications' && !$bypassGates && !$entitlements['can_marketing']) {
            return redirect('/admin/store')
                ->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'Marketing Tools & Customer Alerts are available exclusively on the Ultimate plan (₹2,999/mo). Upgrade your plan to unlock it.',
                ])
                ->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('marketing', $planTier));
        }

        // Handle POST Actions
        if ($request->isMethod('post')) {
            return $this->handlePost($request, $tab, $isAdminDemo, $vendorModel);
        }

        $planCatalog = PlanCatalogService::getPlanCatalog();

        $products           = [];
        $mediaByProduct     = [];
        $existingCategories = [];
        $productCategories  = [];
        $managedCategories  = [];
        $vendorOrders       = [];
        $pendingOrdersCount = 0;
        $totalOrderRevenue  = 0.0;
        $storeNotifications = [];
        $subscriberCount    = 0;
        $supportMessages    = [];
        $unreadSupportCount = 0;
        $loyaltySettings    = [];
        $loyaltyCustomers   = [];
        $loyaltyTxns        = [];

        if ($isAdminDemo) {
            $ds       = session('demo_store', []);
            $demoName = trim((string) ($ds['name'] ?? '')) ?: 'Aura Craft Bakery';
            $demoSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($ds['subdomain'] ?? '')))) ?: 'auracraftbakery';
            $vendor   = [
                'id'             => 0,
                'subdomain'      => $demoSlug,
                'name'           => $demoName,
                'logo_initials'  => makeInitials($demoName),
                'business_type'  => trim((string) ($ds['business_type'] ?? '')) ?: 'Artisan Bakery & Cafe',
                'tagline'        => trim((string) ($ds['tagline'] ?? '')) ?: 'Freshly baked sourdough, pastries & seasonal gift boxes.',
                'bio'            => trim((string) ($ds['bio'] ?? '')) ?: 'Small-batch artisan bakery crafting slow-fermented loaves, flaky croissants, and celebration cakes every morning.',
                'location'       => trim((string) ($ds['location'] ?? '')) ?: 'Indiranagar, Bengaluru',
                'address'        => '100 Feet Road, HAL 2nd Stage, Indiranagar, Bengaluru, Karnataka 560038',
                'response_time'  => 'Replies in ~10 mins',
                'business_hours' => 'Daily · 8:00 AM – 9:00 PM',
                'shipping_note'  => 'Same-day local delivery & pan-India express shipping on dry bakes',
                'return_policy'  => '100% freshness guarantee with instant replacement',
                'contact_email'  => 'hello@' . $demoSlug . '.kartiora.in',
                'phone'          => '+91 98450 12345',
                'whatsapp'       => '919845012345',
                'instagram'      => '@' . $demoSlug,
                'theme_primary'  => $ds['theme_primary'] ?? '#003B95',
                'theme_accent'   => $ds['theme_accent'] ?? '#FF7A00',
                'logo_path'      => $ds['logo_path'] ?? '',
                'banner_path'    => $ds['banner_path'] ?? 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=1400&q=80',
                'plan_tier'      => 'pro',
                'can_analytics'  => 1,
                'can_video'      => 1,
                'rating'         => 4.9,
                'reviews_count'  => 148,
                'layout_order'   => 'products,offers_banner,highlights,policies,reviews',
            ];
            $activeVendorId = 0;

            $loyaltySettings = [
                'vendor_id' => 0, 'is_enabled' => 1, 'program_name' => $vendor['name'] . ' Rewards',
                'points_per_100' => 5, 'point_value_inr' => 1.00, 'min_redeem_points' => 50,
                'max_redeem_percent' => 20, 'welcome_bonus_points' => 25,
            ];
            $loyaltyCustomers = [
                ['buyer_name' => 'Aarav Sharma', 'buyer_phone' => '+91 98765 43210', 'buyer_email' => 'aarav.sharma@example.com', 'points_balance' => 185, 'lifetime_earned' => 235, 'lifetime_redeemed' => 50],
                ['buyer_name' => 'Meera Nair', 'buyer_phone' => '+91 98201 44556', 'buyer_email' => 'meera.nair@example.com', 'points_balance' => 120, 'lifetime_earned' => 120, 'lifetime_redeemed' => 0],
                ['buyer_name' => 'Rohan Kulkarni', 'buyer_phone' => '+91 97654 22110', 'buyer_email' => 'rohan.k@example.com', 'points_balance' => 75, 'lifetime_earned' => 125, 'lifetime_redeemed' => 50],
            ];
            $loyaltyTxns = [
                ['buyer_name' => 'Aarav Sharma', 'buyer_phone' => '+91 98765 43210', 'txn_type' => 'earn', 'points' => 60, 'order_code' => 'SB-2026-2041', 'note' => 'Earned from order SB-2026-2041', 'created_at' => date('Y-m-d H:i:s', strtotime('-18 minutes'))],
                ['buyer_name' => 'Meera Nair', 'buyer_phone' => '+91 98201 44556', 'txn_type' => 'bonus', 'points' => 25, 'order_code' => 'SB-2026-2038', 'note' => 'First-order welcome bonus', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours'))],
                ['buyer_name' => 'Rohan Kulkarni', 'buyer_phone' => '+91 97654 22110', 'txn_type' => 'redeem', 'points' => 50, 'order_code' => 'SB-2026-2029', 'note' => 'Redeemed ₹50 discount at checkout', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))],
            ];
            $subscriberCount = 48;
            $storeNotifications = [
                ['id' => 901, 'title' => 'Weekend Offer: Flat 20% Off Bestsellers', 'body' => 'Fresh seasonal drop is now live on ' . $vendor['name'] . '. Order before Sunday midnight!', 'notif_type' => 'offer', 'target_url' => '', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
                ['id' => 902, 'title' => 'New Arrivals Added to Storefront', 'body' => 'Explore our latest curated items with same-day dispatch.', 'notif_type' => 'new_product', 'target_url' => '', 'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))],
            ];

            $products = [
                ['id' => 1001, 'vendor_id' => 0, 'name' => 'Country Sourdough Boule', 'category' => 'Artisan Breads', 'price' => 320.00, 'original_price' => 380.00, 'stock' => 14, 'rating' => 4.9, 'reviews' => 62, 'badge' => '-16%', 'badge_type' => 'sale', 'image_path' => 'https://images.unsplash.com/photo-1585478259715-876acc5be8eb?auto=format&fit=crop&w=600&q=80', 'description' => '36-hour naturally leavened sourdough loaf with a crackling crust and soft airy crumb.', 'options_json' => json_encode([['name' => 'Weight', 'values' => ['500g', '900g']], ['name' => 'Slice', 'values' => ['Whole Loaf', 'Pre-Sliced']]]), 'is_featured' => 1, 'is_new_arrival' => 1],
                ['id' => 1002, 'vendor_id' => 0, 'name' => 'French Butter Croissant Box', 'category' => 'Pastries', 'price' => 540.00, 'original_price' => 650.00, 'stock' => 9, 'rating' => 4.8, 'reviews' => 41, 'badge' => 'Bestseller', 'badge_type' => 'accent', 'image_path' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80', 'description' => 'Hand-laminated golden croissants baked fresh every morning with cultured Normandy butter.', 'options_json' => json_encode([['name' => 'Pack Size', 'values' => ['Box of 4', 'Box of 8']]]), 'is_featured' => 1, 'is_new_arrival' => 0],
                ['id' => 1003, 'vendor_id' => 0, 'name' => 'Belgian Dark Chocolate Babka', 'category' => 'Pastries', 'price' => 490.00, 'original_price' => null, 'stock' => 11, 'rating' => 4.9, 'reviews' => 29, 'badge' => 'New', 'badge_type' => 'dark', 'image_path' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=600&q=80', 'description' => 'Swirled brioche loaf layered with 70% dark chocolate ganache and toasted hazelnuts.', 'options_json' => json_encode([['name' => 'Weight', 'values' => ['450g', '750g']]]), 'is_featured' => 0, 'is_new_arrival' => 1],
                ['id' => 1004, 'vendor_id' => 0, 'name' => 'Festive Artisan Hamper', 'category' => 'Gift Boxes', 'price' => 1499.00, 'original_price' => 1850.00, 'stock' => 6, 'rating' => 5.0, 'reviews' => 18, 'badge' => '-19%', 'badge_type' => 'sale', 'image_path' => 'https://images.unsplash.com/photo-1549931319-a545dcf3bc73?auto=format&fit=crop&w=600&q=80', 'description' => 'Curated celebration box featuring freshly baked cookies, granola jar, and sourdough crackers.', 'options_json' => json_encode([['name' => 'Box Style', 'values' => ['Classic Ribbon', 'Kraft Gift Box']]]), 'is_featured' => 1, 'is_new_arrival' => 1],
            ];

            foreach ($products as $p) {
                if (!in_array($p['category'], $existingCategories, true)) $existingCategories[] = $p['category'];
                if (!in_array($p['category'], $productCategories, true)) $productCategories[] = $p['category'];
                $cName = trim((string) $p['category']) ?: 'General';
                $key   = strtolower($cName);
                if (!isset($managedCategories[$key])) {
                    $managedCategories[$key] = ['id' => 0, 'name' => $cName, 'image_path' => '', 'preview_url' => '', 'description' => 'Handpicked ' . strtolower($cName) . ' collection.', 'product_count' => 0, 'fallback_img' => assetUrl($p['image_path'], '/')];
                }
                $managedCategories[$key]['product_count']++;
            }

            $p0 = $products[0]; $p1 = $products[1]; $p2 = $products[2];
            $vendorOrders = [
                ['id' => 5004, 'order_code' => 'SB-2026-2041', 'status' => 'placed', 'is_opened' => 0, 'buyer_name' => 'Aarav Sharma', 'buyer_phone' => '+91 98765 43210', 'buyer_email' => 'aarav.sharma@example.com', 'shipping_address' => '42 Residency Road, Ashok Nagar', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pincode' => '560025', 'payment_method' => 'UPI', 'total_amount' => 640.00, 'courier_name' => '', 'tracking_number' => '', 'tracking_note' => 'Awaiting seller confirmation', 'created_at' => date('Y-m-d H:i:s', strtotime('-18 minutes')), 'items' => [['product_name' => $p0['name'], 'quantity' => 2, 'unit_price' => 320.00, 'line_total' => 640.00, 'selected_options' => 'Regular · Single']]],
                ['id' => 5003, 'order_code' => 'SB-2026-2038', 'status' => 'packed', 'is_opened' => 1, 'buyer_name' => 'Meera Nair', 'buyer_phone' => '+91 98201 44556', 'buyer_email' => 'meera.nair@example.com', 'shipping_address' => '19 Sea View Apartments, Bandra West', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400050', 'payment_method' => 'Card', 'total_amount' => 540.00, 'courier_name' => 'Delhivery Express (Demo API)', 'tracking_number' => 'DLV8841209IN', 'tracking_note' => 'Packed and ready for courier pickup', 'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours')), 'items' => [['product_name' => $p1['name'], 'quantity' => 1, 'unit_price' => 540.00, 'line_total' => 540.00, 'selected_options' => '']]],
                ['id' => 5002, 'order_code' => 'SB-2026-2029', 'status' => 'shipped', 'is_opened' => 1, 'buyer_name' => 'Rohan Kulkarni', 'buyer_phone' => '+91 97654 22110', 'buyer_email' => 'rohan.k@example.com', 'shipping_address' => '804 Koregaon Park Lane 6', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'payment_method' => 'UPI', 'total_amount' => 810.00, 'courier_name' => 'Shiprocket Surface (Demo API)', 'tracking_number' => 'SR99120455IN', 'tracking_note' => 'In transit — arriving tomorrow', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'items' => [['product_name' => $p2['name'], 'quantity' => 1, 'unit_price' => 490.00, 'line_total' => 490.00, 'selected_options' => ''], ['product_name' => $p0['name'], 'quantity' => 1, 'unit_price' => 320.00, 'line_total' => 320.00, 'selected_options' => '']]],
                ['id' => 5001, 'order_code' => 'SB-2026-2015', 'status' => 'delivered', 'is_opened' => 1, 'buyer_name' => 'Priya Menon', 'buyer_phone' => '+91 98451 88776', 'buyer_email' => 'priya.menon@example.com', 'shipping_address' => '14 Jubilee Hills Road 36', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500033', 'payment_method' => 'COD', 'total_amount' => 1080.00, 'courier_name' => 'BlueDart Priority (Demo API)', 'tracking_number' => 'BD77201944IN', 'tracking_note' => 'Delivered and signed by buyer', 'created_at' => date('Y-m-d H:i:s', strtotime('-4 days')), 'items' => [['product_name' => $p1['name'], 'quantity' => 2, 'unit_price' => 540.00, 'line_total' => 1080.00, 'selected_options' => '']]],
            ];
            foreach ($vendorOrders as $vo) {
                if (in_array($vo['status'], ['placed', 'confirmed', 'packed'], true)) $pendingOrdersCount++;
                if ($vo['status'] !== 'cancelled') $totalOrderRevenue += (float) $vo['total_amount'];
            }
            $supportMessages = [
                ['id' => 1, 'sender_role' => 'superadmin', 'message' => 'Welcome to Kartiora Store Studio! Once you publish your store, our Super Admin team is right here to help with custom domains, shipping setup, or payouts.', 'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour'))],
            ];
        } else {
            $vendor         = $vendorModel->toArray();
            $activeVendorId = (int) $vendorModel->id;

            $subscriberCount    = NotificationSubscriber::where('vendor_id', $activeVendorId)->count();
            $storeNotifications = StoreNotification::where('vendor_id', $activeVendorId)->orderByDesc('id')->limit(40)->get()->toArray();

            $vendorOrders = Order::where('vendor_id', $activeVendorId)
                ->orderByRaw("CASE WHEN is_opened = 0 AND status != 'cancelled' THEN 0 ELSE 1 END ASC")
                ->orderByDesc('id')
                ->get()
                ->toArray();

            foreach ($vendorOrders as &$vo) {
                $vo['items'] = OrderItem::where('order_id', $vo['id'])->get()->toArray();
                if (in_array($vo['status'], ['placed', 'confirmed', 'packed'], true)) $pendingOrdersCount++;
                if ($vo['status'] !== 'cancelled') $totalOrderRevenue += (float) $vo['total_amount'];
            }
            unset($vo);

            $unreadSupportCount = SupportMessage::where('vendor_id', $activeVendorId)->where('sender_role', 'superadmin')->where('is_read', 0)->count();
            if ($tab === 'support') {
                SupportMessage::where('vendor_id', $activeVendorId)->where('sender_role', 'superadmin')->where('is_read', 0)->update(['is_read' => 1]);
                $unreadSupportCount = 0;
                $supportMessages = SupportMessage::where('vendor_id', $activeVendorId)->orderBy('id')->get()->toArray();
            }

            if ($tab === 'loyalty') {
                $loyaltySettings  = LoyaltyService::getSettings($activeVendorId, (string) $vendor['name']);
                $loyaltyCustomers = BuyerLoyaltyPoint::where('vendor_id', $activeVendorId)->orderByDesc('points_balance')->orderByDesc('id')->get()->toArray();
                $loyaltyTxns      = LoyaltyTransaction::where('vendor_id', $activeVendorId)->orderByDesc('id')->limit(60)->get()->toArray();
            }

            $products = Product::where('vendor_id', $activeVendorId)->orderByDesc('id')->get()->toArray();
            if (!empty($products)) {
                $pIds = array_column($products, 'id');
                foreach (ProductMedia::whereIn('product_id', $pIds)->orderBy('sort_order')->orderBy('id')->get()->toArray() as $pm) {
                    $pid = (int) $pm['product_id'];
                    $mediaByProduct[$pid][] = [
                        'id'          => (int) $pm['id'],
                        'media_type'  => $pm['media_type'],
                        'media_path'  => $pm['media_path'],
                        'preview_url' => assetUrl($pm['media_path'], '/'),
                    ];
                }
            }

            foreach ($products as $p) {
                if (!in_array($p['category'], $existingCategories, true)) $existingCategories[] = $p['category'];
                if (!in_array($p['category'], $productCategories, true)) $productCategories[] = $p['category'];
            }

            foreach (VendorCategory::where('vendor_id', $activeVendorId)->orderBy('sort_order')->orderBy('id')->get()->toArray() as $vc) {
                $key = strtolower(trim((string) $vc['name']));
                $managedCategories[$key] = [
                    'id' => (int) $vc['id'], 'name' => $vc['name'], 'image_path' => $vc['image_path'] ?? '',
                    'preview_url' => !empty($vc['image_path']) ? assetUrl($vc['image_path'], '/') : '',
                    'description' => $vc['description'] ?? '', 'product_count' => 0, 'fallback_img' => '',
                ];
                if (!in_array($vc['name'], $existingCategories, true)) $existingCategories[] = $vc['name'];
            }

            foreach ($products as $p) {
                $cName = trim((string) $p['category']) ?: 'General';
                $key   = strtolower($cName);
                if (!isset($managedCategories[$key])) {
                    $managedCategories[$key] = ['id' => 0, 'name' => $cName, 'image_path' => '', 'preview_url' => '', 'description' => '', 'product_count' => 0, 'fallback_img' => ''];
                }
                $managedCategories[$key]['product_count']++;
                if ($managedCategories[$key]['fallback_img'] === '' && !empty($p['image_path'])) {
                    $managedCategories[$key]['fallback_img'] = assetUrl($p['image_path'], '/');
                }
            }
        }

        $vendorTier       = PlanCatalogService::normalizeTier($vendor['plan_tier'] ?? 'starter');
        $vendorPlan       = $planCatalog[$vendorTier];
        $entitlements     = PlanCatalogService::getEntitlements($vendorTier);
        $canLoyalty       = $bypassGates || $entitlements['can_loyalty'];
        $canMarketing     = $bypassGates || $entitlements['can_marketing'];
        $productLimit     = $entitlements['product_limit'];
        $productCount     = $activeVendorId > 0 ? Product::where('vendor_id', $activeVendorId)->count() : count($products);
        $productLimitHit  = !$bypassGates && $productLimit !== null && $productCount >= $productLimit;
        $canAnalytics     = !empty($vendor['can_analytics']) || ($vendorTier !== 'starter');
        $showAnalyticsTab = ($vendorTier !== 'starter') || !empty($vendor['can_analytics']);
        $adminDemoParam   = $isAdminDemo ? '?preview=demo' : '';
        $currLogo           = assetUrl($vendor['logo_path'] ?? null, '/');
        $currCover          = assetUrl($vendor['banner_path'] ?? null, '/');
        $serverPublicIp     = CustomDomainService::serverPublicIp();
        $customDomainVal    = trim((string) ($vendor['custom_domain'] ?? ''));
        $customDomainStatus = trim((string) ($vendor['custom_domain_status'] ?? 'none'));
        $customDomainActive = !$isAdminDemo && $customDomainVal !== '' && in_array($customDomainStatus, ['ssl_active', 'dns_verified'], true);
        $customDomainScheme = $customDomainStatus === 'ssl_active' ? 'https://' : 'http://';
        $liveStoreUrl       = $customDomainActive
            ? ($customDomainScheme . $customDomainVal)
            : ('/store/' . urlencode($vendor['subdomain'] ?? '') . ($isAdminDemo ? '?preview=demo' : ''));
        $shareStoreUrl      = $customDomainActive
            ? ($customDomainScheme . $customDomainVal)
            : url('/store/' . urlencode($vendor['subdomain'] ?? '') . ($isAdminDemo ? '?preview=demo' : ''));

        $sellerRzpCfg            = RazorpayService::getVendorPublicConfig($vendor);
        $sellerRazorpayEnabled   = !empty($sellerRzpCfg['is_configured']);
        $pendingUpiApprovalsCnt  = $activeVendorId > 0
            ? Order::where('vendor_id', $activeVendorId)
                ->where(function ($q) {
                    $q->whereIn('upi_approval_status', ['pending', 'flagged'])
                      ->orWhere(function ($q2) {
                          $q2->where('payment_method', 'upi')
                             ->where(function ($q3) {
                                 $q3->whereNull('upi_approval_status')
                                    ->orWhere('upi_approval_status', 'not_required');
                             });
                      });
                })
                ->count()
            : 0;
        $upiApprovalOrders       = ($activeVendorId > 0 && $tab === 'payment-approvals')
            ? Order::where('vendor_id', $activeVendorId)
                ->where(function ($q) {
                    $q->where('payment_method', 'upi')
                      ->orWhereIn('upi_approval_status', ['pending', 'approved', 'flagged']);
                })
                ->orderByRaw("FIELD(upi_approval_status, 'pending', 'flagged', 'approved', 'not_required')")
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->toArray()
            : [];

        $upiOrderItemsByOrder    = [];
        if (!empty($upiApprovalOrders)) {
            $orderIds = array_column($upiApprovalOrders, 'id');
            $allItems = OrderItem::whereIn('order_id', $orderIds)->get()->toArray();
            foreach ($allItems as $oi) {
                $upiOrderItemsByOrder[(int) $oi['order_id']][] = $oi;
            }
        }

        // Legacy helper aliases for verbatim Blade partial compatibility
        return view('admin.studio', [
            'tab'                       => $tab,
            'sellerRazorpayEnabled'     => $sellerRazorpayEnabled,
            'pendingUpiApprovalsCnt'    => $pendingUpiApprovalsCnt,
            'upiApprovalOrders'         => $upiApprovalOrders,
            'upiOrderItemsByOrder'      => $upiOrderItemsByOrder,
            'isAdminDemo'               => $isAdminDemo,
            'adminDemoParam'            => $adminDemoParam,
            'isSuperAdminImpersonating' => $isSuperAdminImpersonating,
            'activeVendorId'            => $activeVendorId,
            'vendor'                    => $vendor,
            'vendorTier'                => $vendorTier,
            'vendorPlan'                => $vendorPlan,
            'entitlements'              => $entitlements,
            'canLoyalty'                => $canLoyalty,
            'canMarketing'              => $canMarketing,
            'productLimit'              => $productLimit,
            'productCount'              => $productCount,
            'productLimitHit'           => $productLimitHit,
            'upgradePrompt'             => session('upgrade_prompt'),
            'planCatalog'               => $planCatalog,
            'canAnalytics'              => $canAnalytics,
            'showAnalyticsTab'          => $showAnalyticsTab,
            'products'                  => $products,
            'mediaByProduct'            => $mediaByProduct,
            'existingCategories'        => $existingCategories,
            'productCategories'         => $productCategories,
            'managedCategories'         => $managedCategories,
            'vendorOrders'              => $vendorOrders,
            'pendingOrdersCount'        => $pendingOrdersCount,
            'returnRequests'            => $activeVendorId > 0 ? ReturnRequest::where('vendor_id', $activeVendorId)->orderByDesc('id')->get()->toArray() : [],
            'pendingReturnsCount'       => $activeVendorId > 0 ? ReturnRequest::where('vendor_id', $activeVendorId)->whereIn('status', ['requested', 'approved', 'pickup_scheduled', 'picked_up', 'received_by_seller'])->count() : 0,
            'returnStatusLabels'        => ReturnNotificationService::STATUS_LABELS,
            'totalOrderRevenue'         => $totalOrderRevenue,
            'storeNotifications'        => $storeNotifications,
            'subscriberCount'           => $subscriberCount,
            'supportMessages'           => $supportMessages,
            'unreadSupportCount'        => $unreadSupportCount,
            'loyaltySettings'           => $loyaltySettings,
            'loyaltyMembers'            => $loyaltyCustomers,
            'loyaltyCustomers'          => $loyaltyCustomers,
            'loyaltyTxns'               => $loyaltyTxns,
            'currLogo'                  => $currLogo,
            'currCover'                 => $currCover,
            'shareStoreUrl'             => $shareStoreUrl,
            'liveStoreUrl'              => $liveStoreUrl,
            'serverPublicIp'            => $serverPublicIp,
            'isSellerStaff'             => (bool) $request->attributes->get('is_seller_staff', false),
            'sellerStaff'               => $request->attributes->get('seller_staff'),
            'staffAllowedTabs'          => $request->attributes->get('seller_staff') ? $request->attributes->get('seller_staff')->allowedTabs() : null,
            'staffMembers'              => ($activeVendorId > 0 && \Illuminate\Support\Facades\Schema::hasTable('vendor_staff'))
                ? \App\Models\VendorStaff::where('vendor_id', $activeVendorId)->orderByDesc('id')->get()->toArray()
                : [],
            'staffLimit'                => (int) ($entitlements['staff_limit'] ?? 1),
            'staffAllTabs'              => \App\Models\VendorStaff::ALL_TABS,
            'staffRolePresets'          => \App\Models\VendorStaff::ROLE_PRESETS,
            'flash'                     => session('admin_flash'),
            'token'                     => csrf_token(),
        ]);
    }

    private function handlePost(Request $request, string $tab, bool $isAdminDemo, $vendorModel)
    {
        $action = (string) $request->input('action', '');

        if ($isAdminDemo) {
            if ($action === 'mark_order_opened') {
                return response()->json(['ok' => true, 'demo' => true]);
            }
            return redirect('/admin/' . urlencode($tab) . '?preview=demo')->with('admin_flash', [
                'type' => 'warning',
                'msg'  => 'Demo Preview Mode — publish your store live to save changes, manage real orders, and upload files.',
            ]);
        }

        $activeVendorId = (int) $vendorModel->id;
        $planTier       = PlanCatalogService::normalizeTier((string) ($vendorModel->plan_tier ?? 'starter'));
        $entitlements   = PlanCatalogService::getEntitlements($planTier);
        $isSuperAdmin   = (bool) $request->attributes->get('is_superadmin_impersonating', false);

        if ($action === 'mark_order_opened') {
            $orderId = (int) $request->input('order_id', 0);
            if ($orderId > 0) {
                Order::where('id', $orderId)->where('vendor_id', $activeVendorId)->update(['is_opened' => 1]);
            }
            return response()->json(['ok' => true]);
        }

        if ($action === 'adjust_inventory') {
            $pid   = (int) $request->input('product_id', 0);
            $mode  = (string) $request->input('adjust_mode', 'add'); // add | deduct | set
            $qty   = max(0, (int) $request->input('adjust_qty', 0));
            $reason = in_array($request->input('reason'), ['restock', 'sale', 'return', 'damage', 'manual_adjustment'], true)
                ? (string) $request->input('reason')
                : 'manual_adjustment';
            $notes = mb_substr(trim((string) $request->input('notes', '')), 0, 255);
            $sku   = mb_substr(trim((string) $request->input('sku', '')), 0, 60);
            $lowTh = max(0, min(999, (int) $request->input('low_stock_threshold', 5)));

            $resMsg = \Illuminate\Support\Facades\DB::transaction(function () use ($pid, $activeVendorId, $mode, $qty, $reason, $notes, $sku, $lowTh) {
                $p = Product::where('id', $pid)->where('vendor_id', $activeVendorId)->lockForUpdate()->first();
                if (!$p) return null;
                $prev = (int) $p->stock;
                $next = match ($mode) {
                    'deduct' => max(0, $prev - $qty),
                    'set'    => $qty,
                    default  => $prev + $qty,
                };
                $delta = $next - $prev;
                $p->stock = $next;
                if ($sku !== '') $p->sku = $sku;
                $p->low_stock_threshold = $lowTh;
                $p->save();

                if ($delta !== 0) {
                    \Illuminate\Support\Facades\DB::table('inventory_logs')->insert([
                        'vendor_id'      => $activeVendorId,
                        'product_id'     => $p->id,
                        'change_qty'     => $delta,
                        'previous_stock' => $prev,
                        'new_stock'      => $next,
                        'reason'         => $reason,
                        'notes'          => $notes ?: null,
                        'created_at'     => now(),
                    ]);
                }
                SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'inventory_update', 'summary' => "Inventory updated for {$p->name}: {$prev} → {$next} ({$reason})"]);
                return "Updated stock for \"{$p->name}\" ({$prev} → {$next} units).";
            });

            if (!$resMsg) {
                return redirect('/admin/inventory')->with('admin_flash', ['type' => 'danger', 'msg' => 'Product not found.']);
            }
            return redirect('/admin/inventory')->with('admin_flash', ['type' => 'success', 'msg' => $resMsg]);
        }

        if ($action === 'save_return_settings') {
            $vendorModel->returns_enabled    = $request->input('returns_enabled') === '1' ? 1 : 0;
            $vendorModel->return_window_days = max(1, min(60, (int) $request->input('return_window_days', 7)));
            $vendorModel->save();
            return redirect('/admin/returns')->with('admin_flash', ['type' => 'success', 'msg' => 'Return & replacement settings saved.']);
        }

        if ($action === 'update_return_status') {
            $reqId = (int) $request->input('return_id', 0);
            $newStatus = trim((string) $request->input('status', ''));
            $sellerNote = trim((string) $request->input('seller_note', ''));
            $retReq = ReturnRequest::where('id', $reqId)->where('vendor_id', $activeVendorId)->first();
            if ($retReq && isset(ReturnNotificationService::STATUS_LABELS[$newStatus])) {
                $retReq->status      = $newStatus;
                $retReq->seller_note = $sellerNote;
                $retReq->save();
                ReturnNotificationService::notifyBuyer($vendorModel, $retReq);
                return redirect('/admin/returns')->with('admin_flash', ['type' => 'success', 'msg' => 'Return request updated & buyer notified via SMS, Email, and In-App notification!']);
            }
            return redirect('/admin/returns')->with('admin_flash', ['type' => 'danger', 'msg' => 'Could not update return request.']);
        }

        if ($action === 'save_loyalty_settings') {
            if (!$isSuperAdmin && !$entitlements['can_loyalty']) {
                return redirect('/admin/store')->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('loyalty', $planTier));
            }
            LoyaltyService::saveSettings($activeVendorId, $request->all());
            SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'store_update', 'summary' => 'Updated Loyalty Points settings']);
            return redirect('/admin/loyalty')->with('admin_flash', ['type' => 'success', 'msg' => 'Loyalty Points program settings saved.']);
        }

        if ($action === 'adjust_loyalty_points') {
            if (!$isSuperAdmin && !$entitlements['can_loyalty']) {
                return redirect('/admin/store')->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('loyalty', $planTier));
            }
            $bName  = trim((string) $request->input('buyer_name', ''));
            $bPhone = trim((string) $request->input('buyer_phone', ''));
            $bEmail = trim((string) $request->input('buyer_email', ''));
            $tType  = in_array($request->input('txn_type'), ['bonus', 'earn', 'redeem'], true) ? $request->input('txn_type') : 'bonus';
            $pts    = (int) $request->input('points', 0);
            $note   = trim((string) $request->input('note', '')) ?: ($tType === 'redeem' ? 'Redeemed by seller' : 'Bonus points awarded');

            $res = LoyaltyService::adjustPoints($activeVendorId, $bName, $bPhone, $bEmail, $tType, $pts, $note);
            if ($res['ok']) {
                return redirect('/admin/loyalty')->with('admin_flash', ['type' => 'success', 'msg' => ($tType === 'redeem' ? 'Redeemed ' : 'Awarded ') . $pts . ' points for ' . ($bName ?: $bPhone) . '. New balance: ' . $res['new_balance'] . ' pts.']);
            }
            return redirect('/admin/loyalty')->with('admin_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }

        if ($action === 'update_store') {
            $name      = trim((string) $request->input('name', ''));
            $subdomain = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->input('subdomain', ''))));
            if ($name === '' || $subdomain === '') {
                return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Business name and subdomain are required.']);
            }
            $reservedSubdomains = ['partner', 'partners', 'reseller', 'resellers', 'cptr', 'admin', 'superadmin', 'sadm012', 'app', 'api', 'www', 'mail', 'smtp', 'billing', 'support', 'store', 'static', 'cdn', 'kartiora'];
            if (in_array($subdomain, $reservedSubdomains, true)) {
                return redirect('/admin/store')->with('admin_flash', [
                    'type' => 'danger',
                    'msg'  => "The subdomain \"{$subdomain}\" is reserved by the platform. Please choose a different subdomain.",
                ]);
            }
            if (Vendor::whereRaw('LOWER(subdomain) = ?', [$subdomain])->where('id', '!=', $activeVendorId)->exists()) {
                return redirect('/admin/store')->with('admin_flash', [
                    'type' => 'danger',
                    'msg'  => "The subdomain \"{$subdomain}\" is already in use by another store. Please choose a different subdomain.",
                ]);
            }

            $logoPath   = $vendorModel->logo_path;
            $bannerPath = $vendorModel->banner_path;
            if ($request->input('remove_logo') === '1') {
                UploadService::deleteLocalUpload($logoPath);
                $logoPath = null;
            }
            if ($request->input('remove_banner') === '1') {
                UploadService::deleteLocalUpload($bannerPath);
                $bannerPath = null;
            }
            if ($request->hasFile('logo_file')) {
                $err = null;
                $uploaded = UploadService::handleImageUpload($request->file('logo_file'), 'store', $err);
                if ($err) return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Logo error: ' . $err]);
                if ($uploaded) {
                    UploadService::deleteLocalUpload($logoPath);
                    $logoPath = $uploaded;
                }
            }
            if ($request->hasFile('banner_file')) {
                $err = null;
                $uploaded = UploadService::handleImageUpload($request->file('banner_file'), 'store', $err);
                if ($err) return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Cover photo error: ' . $err]);
                if ($uploaded) {
                    UploadService::deleteLocalUpload($bannerPath);
                    $bannerPath = $uploaded;
                }
            }

            $vendorModel->fill([
                'name'           => $name,
                'subdomain'      => $subdomain,
                'business_type'  => trim((string) $request->input('business_type', '')),
                'tagline'        => trim((string) $request->input('tagline', '')),
                'bio'            => trim((string) $request->input('bio', '')),
                'address'        => trim((string) $request->input('address', '')),
                'location'       => trim((string) $request->input('location', '')),
                'business_hours' => trim((string) $request->input('business_hours', '')),
                'phone'          => trim((string) $request->input('phone', '')),
                'whatsapp'       => trim((string) $request->input('whatsapp', '')),
                'contact_email'  => trim((string) $request->input('contact_email', '')),
                'instagram'      => trim((string) $request->input('instagram', '')),
                'shipping_note'  => trim((string) $request->input('shipping_note', '')),
                'return_policy'  => trim((string) $request->input('return_policy', '')),
                'response_time'  => trim((string) $request->input('response_time', '')),
                'theme_primary'  => ThemeService::sanitizeHexColor($request->input('theme_primary'), '#003B95'),
                'theme_accent'   => ThemeService::sanitizeHexColor($request->input('theme_accent'), '#FF7A00'),
                'ui_theme'       => in_array($request->input('ui_theme'), ['editorial', 'boutique', 'harvest'], true) ? $request->input('ui_theme') : 'editorial',
                'layout_order'   => trim((string) $request->input('layout_order', 'products,offers_banner,highlights,policies,reviews')),
                'logo_path'      => $logoPath,
                'banner_path'    => $bannerPath,
                'logo_initials'  => makeInitials($name),
            ]);
            if (in_array($request->input('ui_theme'), ['editorial', 'boutique', 'harvest'], true)) {
                $vendorModel->theme_id = null;
            }
            $vendorModel->footer_config = json_encode([
                'phone'      => trim((string) $request->input('footer_phone', '')),
                'email'      => trim((string) $request->input('footer_email', '')),
                'facebook'   => trim((string) $request->input('footer_facebook', '')),
                'instagram'  => trim((string) $request->input('footer_instagram', '')),
                'youtube'    => trim((string) $request->input('footer_youtube', '')),
                'twitter'    => trim((string) $request->input('footer_twitter', '')),
                'col1_title' => trim((string) $request->input('footer_col1_title', 'Account')) ?: 'Account',
                'col2_title' => trim((string) $request->input('footer_col2_title', 'Quick Links')) ?: 'Quick Links',
                'col3_title' => trim((string) $request->input('footer_col3_title', 'Know Us Better')) ?: 'Know Us Better',
                'copyright'  => trim((string) $request->input('footer_copyright', '')),
            ]);
            $vendorModel->save();

            SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'store_update', 'summary' => 'Updated Business Profile & Theme']);
            return redirect('/admin/store')->with('admin_flash', ['type' => 'success', 'msg' => 'Business profile saved! Your storefront is updated live.']);
        }

        if (in_array($action, ['save_custom_domain', 'verify_custom_domain', 'remove_custom_domain'], true)) {
            if ($request->attributes->get('is_seller_staff', false)) {
                $staffObj = $request->attributes->get('seller_staff');
                $allowed  = $staffObj ? (array) $staffObj->allowedTabs() : [];
                if (!in_array('store', $allowed, true)) {
                    return redirect('/admin/store')->with('admin_flash', [
                        'type' => 'danger',
                        'msg'  => 'Only the store owner or authorized store managers can update custom domain settings.',
                    ]);
                }
            }

            if (!$isSuperAdmin && empty($entitlements['can_custom_domain'])) {
                return redirect('/admin/store')->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'Upgrade your store subscription to connect a custom domain.',
                ]);
            }

            if ($action === 'remove_custom_domain') {
                $oldDomain = (string) ($vendorModel->custom_domain ?? '');
                CustomDomainService::disconnectDomain($vendorModel);
                if ($oldDomain !== '') {
                    SellerActivityLog::create([
                        'vendor_id'   => $activeVendorId,
                        'action_type' => 'store_update',
                        'summary'     => "Disconnected custom domain: {$oldDomain}",
                    ]);
                }
                return redirect('/admin/store#customDomainCard')->with('admin_flash', [
                    'type' => 'info',
                    'msg'  => 'Custom domain disconnected. Your store remains accessible at your default store link.',
                ]);
            }

            if ($action === 'save_custom_domain' || ($action === 'verify_custom_domain' && $request->filled('custom_domain'))) {
                $rawInput   = (string) $request->input('custom_domain', '');
                $validation = CustomDomainService::validateDomain($rawInput, $activeVendorId);
                if (!$validation['ok']) {
                    return redirect('/admin/store#customDomainCard')->with('admin_flash', [
                        'type' => 'danger',
                        'msg'  => $validation['error'],
                    ]);
                }

                $newDomain = $validation['domain'];
                $oldDomain = CustomDomainService::normalizeDomain((string) ($vendorModel->custom_domain ?? ''));
                if ($oldDomain !== '' && $oldDomain !== $newDomain) {
                    CustomDomainService::disconnectDomain($vendorModel);
                }

                if ($oldDomain !== $newDomain) {
                    $vendorModel->custom_domain             = $newDomain;
                    $vendorModel->custom_domain_status      = 'pending_dns';
                    $vendorModel->custom_domain_verified_at = null;
                    $vendorModel->custom_domain_error       = null;
                    $vendorModel->save();

                    SellerActivityLog::create([
                        'vendor_id'   => $activeVendorId,
                        'action_type' => 'store_update',
                        'summary'     => "Saved custom domain: {$newDomain}",
                    ]);
                }

                if ($action === 'save_custom_domain') {
                    return redirect('/admin/store#customDomainCard')->with('admin_flash', [
                        'type' => 'success',
                        'msg'  => "Domain {$newDomain} saved! Add the DNS A records shown below, then click \"Verify DNS & Activate SSL\".",
                    ]);
                }
            }

            if ($action === 'verify_custom_domain') {
                $result = CustomDomainService::verifyAndProvisionSsl($vendorModel);
                if ($result['ok']) {
                    SellerActivityLog::create([
                        'vendor_id'   => $activeVendorId,
                        'action_type' => 'store_update',
                        'summary'     => "Verified custom domain ({$result['status']}): {$vendorModel->custom_domain}",
                    ]);
                }
                return redirect('/admin/store#customDomainCard')->with('admin_flash', [
                    'type' => $result['ok'] ? 'success' : 'warning',
                    'msg'  => $result['message'],
                ]);
            }
        }

        if ($action === 'save_upi_settings') {
            $upiId = strtolower(trim((string) $request->input('upi_id', '')));
            $payee = trim((string) $request->input('upi_payee_name', '')) ?: (string) $vendorModel->name;
            $enabled = (bool) $request->boolean('upi_enabled');

            if ($upiId !== '' && !preg_match('/^[a-z0-9.\-_]{2,64}@[a-z]{2,32}$/i', $upiId)) {
                return redirect('/admin/payments')->with('admin_flash', [
                    'type' => 'danger',
                    'msg'  => 'Please enter a valid UPI ID (e.g. yourstore@okicici or 9876543210@ybl).',
                ]);
            }

            $vendorModel->upi_id         = $upiId !== '' ? $upiId : null;
            $vendorModel->upi_payee_name = $payee;
            $vendorModel->upi_enabled    = $enabled;
            $vendorModel->save();

            SellerActivityLog::create([
                'vendor_id'   => $activeVendorId,
                'action_type' => 'upi_update',
                'summary'     => $upiId !== '' ? "Updated Direct UPI account ({$upiId})" : 'Cleared Direct UPI account',
            ]);

            return redirect('/admin/payments')->with('admin_flash', [
                'type' => 'success',
                'msg'  => $upiId !== ''
                    ? "Direct UPI account ({$upiId}) saved! Customer UPI payments will now route directly to your account."
                    : 'Direct UPI settings updated.',
            ]);
        }

        if ($action === 'save_razorpay_settings') {
            $enabled   = (bool) $request->boolean('razorpay_enabled');
            $mode      = $request->input('razorpay_mode') === 'live' ? 'live' : 'test';
            $keyId     = trim((string) $request->input('razorpay_key_id', ''));
            $keySecret = trim((string) $request->input('razorpay_key_secret', ''));

            if ($enabled && $keyId === '') {
                return redirect('/admin/payments')->with('admin_flash', [
                    'type' => 'danger',
                    'msg'  => 'Razorpay Key ID is required when enabling Razorpay.',
                ]);
            }

            $vendorModel->razorpay_enabled = $enabled;
            $vendorModel->razorpay_mode    = $mode;
            $vendorModel->razorpay_key_id  = $keyId !== '' ? $keyId : null;
            if ($keySecret !== '') {
                $vendorModel->razorpay_key_secret_enc = RazorpayService::encryptSecret($keySecret);
            }
            $vendorModel->save();

            SellerActivityLog::create([
                'vendor_id'   => $activeVendorId,
                'action_type' => 'razorpay_update',
                'summary'     => $enabled ? "Updated Razorpay gateway ({$mode} mode)" : 'Disabled Razorpay gateway',
            ]);

            $cfg = RazorpayService::getVendorPublicConfig($vendorModel);
            return redirect('/admin/payments')->with('admin_flash', [
                'type' => 'success',
                'msg'  => $cfg['is_configured']
                    ? 'Razorpay settings saved & active (' . strtoupper($mode) . ' mode)! Buyers can now pay with Razorpay or Direct UPI.'
                    : 'Razorpay settings saved. Add both Key ID and Secret Key and enable to accept online payments.',
            ]);
        }

        if ($action === 'test_razorpay_settings') {
            $keyId  = trim((string) ($vendorModel->razorpay_key_id ?? ''));
            $secret = RazorpayService::decryptSecret($vendorModel->razorpay_key_secret_enc ?? null);
            $res    = RazorpayService::testCredentials($keyId, $secret);
            return redirect('/admin/payments')->with('admin_flash', [
                'type' => $res['ok'] ? 'success' : 'danger',
                'msg'  => $res['ok'] ? $res['msg'] : $res['error'],
            ]);
        }

        if ($action === 'approve_upi_payment') {
            $orderId = (int) $request->input('order_id', 0);
            $order   = Order::where('id', $orderId)->where('vendor_id', $activeVendorId)->first();
            if ($order) {
                $order->update([
                    'payment_status'      => 'paid',
                    'upi_approval_status' => 'approved',
                    'upi_approved_at'     => now(),
                    'upi_flag_note'       => null,
                    'buyer_notified_at'   => null,
                ]);
                // Auto-generate storefront-branded invoice upon seller approval (shared by buyer & seller)
                try {
                    \App\Services\SellerInvoiceService::issueForOrder($order->fresh());
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Invoice generation on UPI approval failed for ' . $order->order_code . ': ' . $e->getMessage());
                }
                StoreNotification::create([
                    'vendor_id'  => $activeVendorId,
                    'title'      => 'Order Approved: ' . $order->order_code,
                    'body'       => 'Your UPI payment (UTR: ' . ($order->upi_utr ?: 'N/A') . ') for ₹' . number_format((float) $order->total_amount, 0) . ' has been verified and your order is approved!',
                    'notif_type' => 'custom',
                    'target_url' => '/store/' . urlencode((string) $vendorModel->subdomain) . '/track?order=' . urlencode((string) $order->order_code),
                ]);
                SellerActivityLog::create([
                    'vendor_id'   => $activeVendorId,
                    'action_type' => 'upi_approved',
                    'summary'     => 'Approved UPI payment for ' . $order->order_code . ' (UTR: ' . ($order->upi_utr ?: 'N/A') . ')',
                ]);
                return redirect('/admin/payment-approvals')->with('admin_flash', [
                    'type' => 'success',
                    'msg'  => 'Payment for order ' . $order->order_code . ' approved! The buyer has been notified.',
                ]);
            }
            return redirect('/admin/payment-approvals')->with('admin_flash', ['type' => 'danger', 'msg' => 'Order not found.']);
        }

        if ($action === 'flag_upi_payment') {
            $orderId = (int) $request->input('order_id', 0);
            $note    = trim((string) $request->input('flag_note', '')) ?: 'Transaction ID / UTR could not be matched with our bank statement. Please submit the correct details.';
            $order   = Order::where('id', $orderId)->where('vendor_id', $activeVendorId)->first();
            if ($order) {
                $order->update([
                    'payment_status'      => 'flagged',
                    'upi_approval_status' => 'flagged',
                    'upi_flag_note'       => substr($note, 0, 250),
                    'buyer_notified_at'   => null,
                ]);
                StoreNotification::create([
                    'vendor_id'  => $activeVendorId,
                    'title'      => 'Action Required: Order ' . $order->order_code,
                    'body'       => 'We could not verify your UPI payment (UTR: ' . ($order->upi_utr ?: 'N/A') . '). ' . $note,
                    'notif_type' => 'custom',
                    'target_url' => '/store/' . urlencode((string) $vendorModel->subdomain) . '/track?order=' . urlencode((string) $order->order_code),
                ]);
                SellerActivityLog::create([
                    'vendor_id'   => $activeVendorId,
                    'action_type' => 'upi_flagged',
                    'summary'     => 'Flagged UPI payment for ' . $order->order_code . ': ' . $note,
                ]);
                return redirect('/admin/payment-approvals')->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'Order ' . $order->order_code . ' flagged for review. Buyer will be prompted to re-submit UTR details.',
                ]);
            }
            return redirect('/admin/payment-approvals')->with('admin_flash', ['type' => 'danger', 'msg' => 'Order not found.']);
        }

        if ($action === 'create_staff') {
            if ($request->attributes->get('is_seller_staff')) {
                return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Only the store owner can create staff accounts.']);
            }
            $staffLimit = (int) ($entitlements['staff_limit'] ?? 1);
            $currentStaffCount = \App\Models\VendorStaff::where('vendor_id', $activeVendorId)->count();
            if (!$isSuperAdmin && $currentStaffCount >= $staffLimit) {
                return redirect('/admin/staff')->with('admin_flash', [
                    'type' => 'warning',
                    'msg'  => 'You have reached the ' . $staffLimit . ' staff account limit on your ' . $entitlements['label'] . ' plan. Upgrade to add more team members.',
                ]);
            }

            $sName  = trim((string) $request->input('staff_name', ''));
            $sEmail = strtolower(trim((string) $request->input('staff_email', '')));
            $sPass  = (string) $request->input('staff_password', '');
            $sRole  = trim((string) $request->input('role_label', 'Staff')) ?: 'Staff';
            $sPerms = array_values(array_intersect(
                (array) $request->input('permissions', []),
                array_keys(\App\Models\VendorStaff::ALL_TABS)
            ));

            if ($sName === '' || !filter_var($sEmail, FILTER_VALIDATE_EMAIL) || strlen($sPass) < 6) {
                return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Please enter a valid name, email, and password (minimum 6 characters).']);
            }
            if (empty($sPerms)) {
                return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Please select at least one section permission for this staff account.']);
            }
            if (\App\Models\VendorStaff::whereRaw('LOWER(email) = ?', [$sEmail])->exists() || Vendor::whereRaw('LOWER(owner_email) = ?', [$sEmail])->exists()) {
                return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'An account with this email already exists. Please use a different email.']);
            }

            \App\Models\VendorStaff::create([
                'vendor_id'     => $activeVendorId,
                'name'          => $sName,
                'email'         => $sEmail,
                'password_hash' => \Illuminate\Support\Facades\Hash::make($sPass),
                'role_label'    => substr($sRole, 0, 80),
                'permissions'   => $sPerms,
                'status'        => 'active',
            ]);

            SellerActivityLog::create([
                'vendor_id'   => $activeVendorId,
                'action_type' => 'staff_create',
                'summary'     => 'Created staff account: ' . $sName . ' (' . $sRole . ')',
            ]);

            return redirect('/admin/staff')->with('admin_flash', [
                'type' => 'success',
                'msg'  => 'Staff account created for ' . $sName . ' (' . $sEmail . ')! They can now sign in at /login.',
            ]);
        }

        if ($action === 'update_staff_perms') {
            if ($request->attributes->get('is_seller_staff')) {
                return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Only the store owner can update staff accounts.']);
            }
            $sid = (int) $request->input('staff_id', 0);
            $st  = \App\Models\VendorStaff::where('id', $sid)->where('vendor_id', $activeVendorId)->first();
            if ($st) {
                $sRole  = trim((string) $request->input('role_label', $st->role_label)) ?: $st->role_label;
                $sPerms = array_values(array_intersect(
                    (array) $request->input('permissions', []),
                    array_keys(\App\Models\VendorStaff::ALL_TABS)
                ));
                if (empty($sPerms)) {
                    return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Select at least one permission for ' . $st->name . '.']);
                }
                $st->role_label  = substr($sRole, 0, 80);
                $st->permissions = $sPerms;
                $newPass = (string) $request->input('new_password', '');
                if ($newPass !== '' && strlen($newPass) >= 6) {
                    $st->password_hash = \Illuminate\Support\Facades\Hash::make($newPass);
                }
                $st->save();
                return redirect('/admin/staff')->with('admin_flash', ['type' => 'success', 'msg' => 'Updated permissions for ' . $st->name . '.']);
            }
            return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Staff account not found.']);
        }

        if ($action === 'toggle_staff') {
            if ($request->attributes->get('is_seller_staff')) {
                return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Only the store owner can manage staff accounts.']);
            }
            $sid = (int) $request->input('staff_id', 0);
            $st  = \App\Models\VendorStaff::where('id', $sid)->where('vendor_id', $activeVendorId)->first();
            if ($st) {
                $st->status = $st->status === 'active' ? 'inactive' : 'active';
                $st->save();
                return redirect('/admin/staff')->with('admin_flash', [
                    'type' => 'success',
                    'msg'  => $st->name . ' is now ' . $st->status . '.',
                ]);
            }
            return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Staff account not found.']);
        }

        if ($action === 'delete_staff') {
            if ($request->attributes->get('is_seller_staff')) {
                return redirect('/admin/store')->with('admin_flash', ['type' => 'danger', 'msg' => 'Only the store owner can delete staff accounts.']);
            }
            $sid = (int) $request->input('staff_id', 0);
            $st  = \App\Models\VendorStaff::where('id', $sid)->where('vendor_id', $activeVendorId)->first();
            if ($st) {
                $sName = $st->name;
                $st->delete();
                return redirect('/admin/staff')->with('admin_flash', ['type' => 'success', 'msg' => 'Removed staff account: ' . $sName . '.']);
            }
            return redirect('/admin/staff')->with('admin_flash', ['type' => 'danger', 'msg' => 'Staff account not found.']);
        }

        if ($action === 'save_product') {
            $productId = (int) $request->input('product_id', 0);

            // Enforce plan product listing limit when creating a new product
            if ($productId === 0 && !$isSuperAdmin && $entitlements['product_limit'] !== null) {
                $currentCount = Product::where('vendor_id', $activeVendorId)->count();
                if ($currentCount >= $entitlements['product_limit']) {
                    return redirect('/admin/products')
                        ->with('admin_flash', [
                            'type' => 'warning',
                            'msg'  => 'You have reached the ' . $entitlements['product_limit'] . '-product limit on the ' . $entitlements['label'] . ' plan. Upgrade to add more products.',
                        ])
                        ->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('product_limit', $planTier));
                }
            }
            $name      = trim((string) $request->input('name', ''));
            $category  = trim((string) $request->input('category', '')) ?: 'General';
            $realPrice = (float) $request->input('real_price', $request->input('price', 0));
            $offerRaw  = trim((string) $request->input('offer_price', ''));
            $hasOffer  = $offerRaw !== '' && (float) $offerRaw > 0 && (float) $offerRaw < $realPrice;
            $price     = $hasOffer ? (float) $offerRaw : $realPrice;
            $origPrice = $hasOffer ? $realPrice : null;

            if ($name === '' || $price < 0) {
                return redirect('/admin/products')->with('admin_flash', ['type' => 'danger', 'msg' => 'Product name and valid price are required.']);
            }

            $optNames = (array) $request->input('option_name', []);
            $optVals  = (array) $request->input('option_values', []);
            $options  = [];
            foreach ($optNames as $i => $oName) {
                $oName = trim((string) $oName);
                $vals  = array_values(array_filter(array_map('trim', explode(',', (string) ($optVals[$i] ?? '')))));
                if ($oName !== '' && !empty($vals)) {
                    $options[] = ['name' => $oName, 'values' => $vals];
                }
            }

            $existing = $productId > 0 ? Product::where('id', $productId)->where('vendor_id', $activeVendorId)->first() : null;
            $imagePath = $existing ? (string) $existing->image_path : trim((string) $request->input('image_url', ''));
            if ($request->hasFile('image_file')) {
                $err = null;
                $uploaded = UploadService::handleImageUpload($request->file('image_file'), 'products', $err);
                if ($err) return redirect('/admin/products')->with('admin_flash', ['type' => 'danger', 'msg' => $err]);
                if ($uploaded) $imagePath = $uploaded;
            }

            $rawBadgeType = trim((string) $request->input('badge_type', 'accent'));
            $safeBadgeType = in_array($rawBadgeType, ['dark', 'accent', 'sale'], true) ? $rawBadgeType : 'accent';

            $payload = [
                'vendor_id'      => $activeVendorId,
                'name'           => $name,
                'category'       => $category,
                'price'          => $price,
                'original_price' => $origPrice,
                'stock'          => max(0, (int) $request->input('stock', 10)),
                'badge'          => trim((string) $request->input('badge', '')),
                'badge_type'     => $safeBadgeType,
                'image_path'     => $imagePath,
                'description'    => trim((string) $request->input('description', '')),
                'options_json'   => !empty($options) ? json_encode($options) : null,
                'is_featured'    => $request->filled('is_featured') ? 1 : 0,
                'is_new_arrival' => $request->filled('is_new_arrival') ? 1 : 0,
                'is_active'      => 1,
            ];

            if ($existing) {
                $existing->update($payload);
                $savedProduct = $existing;
            } else {
                $savedProduct = Product::create($payload);
            }

            // ---- Unified Multi-Photo / Multi-Video & Reordering ----
            $deleteIds = array_filter(array_map('intval', (array) $request->input('delete_media_ids', [])));
            if (!empty($deleteIds)) {
                $toDel = ProductMedia::where('product_id', $savedProduct->id)->whereIn('id', $deleteIds)->get();
                foreach ($toDel as $dm) {
                    UploadService::deleteLocalUpload($dm->media_path);
                    $dm->delete();
                }
            }

            $uploadedFilesMap = [];
            $mediaFiles = $request->file('media_files', []);
            if (is_array($mediaFiles)) {
                foreach ($mediaFiles as $idx => $file) {
                    if (!$file || !$file->isValid()) continue;
                    $mime = (string) $file->getClientMimeType();
                    $ext  = strtolower((string) $file->getClientOriginalExtension());
                    $isVid = str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'webm', 'ogg'], true);
                    $err = null;
                    $path = $isVid
                        ? UploadService::handleVideoUpload($file, 'products', $err)
                        : UploadService::handleImageUpload($file, 'products', $err);
                    if ($err) {
                        return redirect('/admin/products')->with('admin_flash', ['type' => 'danger', 'msg' => $err]);
                    }
                    if ($path) {
                        $uploadedFilesMap[(int) $idx] = [
                            'media_type' => $isVid ? 'video' : 'image',
                            'media_path' => $path,
                        ];
                    }
                }
            }

            $rawOrder = trim((string) $request->input('media_order', ''));
            $orderList = $rawOrder !== '' ? json_decode($rawOrder, true) : null;
            $firstImagePath = null;

            if (is_array($orderList)) {
                $sort = 0;
                foreach ($orderList as $item) {
                    if (!is_array($item)) continue;
                    $kind = (string) ($item['kind'] ?? '');

                    if ($kind === 'existing') {
                        $mid = (int) ($item['id'] ?? 0);
                        $pm = ProductMedia::where('id', $mid)->where('product_id', $savedProduct->id)->first();
                        if ($pm) {
                            $pm->sort_order = $sort++;
                            $pm->save();
                            if ($pm->media_type === 'image' && $firstImagePath === null) {
                                $firstImagePath = $pm->media_path;
                            }
                        }
                    } elseif ($kind === 'cover') {
                        $cPath = trim((string) ($item['path'] ?? ''));
                        if ($cPath !== '') {
                            $existsRow = ProductMedia::where('product_id', $savedProduct->id)->where('media_path', $cPath)->first();
                            if ($existsRow) {
                                $existsRow->sort_order = $sort++;
                                $existsRow->save();
                            } else {
                                ProductMedia::create([
                                    'product_id' => $savedProduct->id,
                                    'media_type' => 'image',
                                    'media_path' => $cPath,
                                    'sort_order' => $sort++,
                                ]);
                            }
                            if ($firstImagePath === null) {
                                $firstImagePath = $cPath;
                            }
                        }
                    } elseif ($kind === 'upload') {
                        $uIdx = (int) ($item['index'] ?? -1);
                        if (isset($uploadedFilesMap[$uIdx])) {
                            $u = $uploadedFilesMap[$uIdx];
                            ProductMedia::create([
                                'product_id' => $savedProduct->id,
                                'media_type' => $u['media_type'],
                                'media_path' => $u['media_path'],
                                'sort_order' => $sort++,
                            ]);
                            if ($u['media_type'] === 'image' && $firstImagePath === null) {
                                $firstImagePath = $u['media_path'];
                            }
                        }
                    } elseif ($kind === 'url') {
                        $uUrl  = trim((string) ($item['url'] ?? ''));
                        $uType = ($item['media_type'] ?? 'image') === 'video' ? 'video' : 'image';
                        if ($uUrl !== '' && preg_match('/^https?:\/\//i', $uUrl)) {
                            ProductMedia::create([
                                'product_id' => $savedProduct->id,
                                'media_type' => $uType,
                                'media_path' => $uUrl,
                                'sort_order' => $sort++,
                            ]);
                            if ($uType === 'image' && $firstImagePath === null) {
                                $firstImagePath = $uUrl;
                            }
                        }
                    }
                }

                if ($firstImagePath !== null) {
                    $savedProduct->image_path = $firstImagePath;
                    $savedProduct->save();
                } elseif (empty($orderList)) {
                    // keep existing image_path if none specified
                }
            }

            // Save A+ Content: Brochure Photos, Dynamic Detail Sections, and Product FAQs
            $brochures = array_values(array_filter(array_map('trim', (array) $request->input('existing_brochures', []))));
            $brochureFiles = $request->file('brochure_files', []);
            if (is_array($brochureFiles)) {
                foreach ($brochureFiles as $bf) {
                    if (!$bf || !$bf->isValid()) continue;
                    $bErr = null;
                    $bPath = UploadService::handleImageUpload($bf, 'products', $bErr);
                    if ($bPath && !$bErr) {
                        $brochures[] = $bPath;
                    }
                }
            }
            $secTitles   = (array) $request->input('detail_section_titles', []);
            $secContents = (array) $request->input('detail_section_contents', []);
            $detailSecs  = [];
            foreach ($secTitles as $si => $st) {
                $t = trim((string) $st);
                $c = trim((string) ($secContents[$si] ?? ''));
                if ($t !== '' && $c !== '') {
                    $detailSecs[] = ['title' => mb_substr($t, 0, 120), 'content' => $c];
                }
            }
            $faqQs = (array) $request->input('faq_questions', []);
            $faqAs = (array) $request->input('faq_answers', []);
            $faqList = [];
            foreach ($faqQs as $fi => $fq) {
                $qStr = trim((string) $fq);
                $aStr = trim((string) ($faqAs[$fi] ?? ''));
                if ($qStr !== '' && $aStr !== '') {
                    $faqList[] = ['question' => mb_substr($qStr, 0, 200), 'answer' => $aStr];
                }
            }
            if ($request->has('has_rich_content_fields')) {
                $savedProduct->brochure_images = !empty($brochures) ? json_encode($brochures) : null;
                $savedProduct->detail_sections = !empty($detailSecs) ? json_encode($detailSecs) : null;
                $savedProduct->faqs            = !empty($faqList) ? json_encode($faqList) : null;
                $savedProduct->save();
            }

            if ($existing) {
                SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'product_edit', 'summary' => 'Updated product: ' . $name]);
                return redirect('/admin/products')->with('admin_flash', ['type' => 'success', 'msg' => 'Product "' . $name . '" updated.']);
            }

            SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'product_add', 'summary' => 'Added product: ' . $name]);
            return redirect('/admin/products')->with('admin_flash', ['type' => 'success', 'msg' => 'Product "' . $name . '" added to your store!']);
        }

        if ($action === 'delete_product') {
            $pid = (int) $request->input('product_id', 0);
            $prod = Product::where('id', $pid)->where('vendor_id', $activeVendorId)->first();
            if ($prod) {
                $pName = $prod->name;
                ProductMedia::where('product_id', $prod->id)->delete();
                $prod->delete();
                SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'product_delete', 'summary' => 'Deleted product: ' . $pName]);
            }
            return redirect('/admin/products')->with('admin_flash', ['type' => 'success', 'msg' => 'Product deleted.']);
        }

        if ($action === 'save_category') {
            $catId   = (int) $request->input('category_id', 0);
            $catName = trim((string) $request->input('cat_name', ''));
            $catDesc = trim((string) $request->input('cat_description', ''));
            if ($catName === '') {
                return redirect('/admin/categories')->with('admin_flash', ['type' => 'danger', 'msg' => 'Category name is required.']);
            }
            $existing = $catId > 0 ? VendorCategory::where('id', $catId)->where('vendor_id', $activeVendorId)->first() : null;
            $imgPath  = $existing ? $existing->image_path : '';
            if ($request->hasFile('cat_image_file')) {
                $err = null;
                $uploaded = UploadService::handleImageUpload($request->file('cat_image_file'), 'store', $err);
                if (!$err && $uploaded) $imgPath = $uploaded;
            }
            if ($existing) {
                $existing->update(['name' => $catName, 'description' => $catDesc, 'image_path' => $imgPath]);
            } else {
                VendorCategory::create(['vendor_id' => $activeVendorId, 'name' => $catName, 'description' => $catDesc, 'image_path' => $imgPath]);
            }
            return redirect('/admin/categories')->with('admin_flash', ['type' => 'success', 'msg' => 'Category "' . $catName . '" saved.']);
        }

        if ($action === 'delete_category') {
            $catId = (int) $request->input('category_id', 0);
            VendorCategory::where('id', $catId)->where('vendor_id', $activeVendorId)->delete();
            return redirect('/admin/categories')->with('admin_flash', ['type' => 'success', 'msg' => 'Category removed.']);
        }

        if ($action === 'update_order_status') {
            $orderId   = (int) $request->input('order_id', 0);
            $newStatus = trim((string) $request->input('status', 'placed'));
            $order     = Order::where('id', $orderId)->where('vendor_id', $activeVendorId)->first();
            if ($order) {
                $courier  = trim((string) $request->input('courier_name', '')) ?: $order->courier_name;
                $tracking = trim((string) $request->input('tracking_number', '')) ?: $order->tracking_number;
                if (in_array($newStatus, ['packed', 'shipped', 'out_for_delivery', 'delivered'], true) && $tracking === '') {
                    $courier  = $courier ?: 'Shiprocket Express (Demo API)';
                    $tracking = OrderService::generateDemoTrackingNumber($courier);
                }
                $order->status          = $newStatus;
                $order->courier_name    = $courier;
                $order->tracking_number = $tracking;
                $order->tracking_note   = trim((string) $request->input('tracking_note', '')) ?: $order->tracking_note;
                $order->is_opened       = 1;
                if ($newStatus === 'shipped' && empty($order->shipped_at)) $order->shipped_at = now();
                if ($newStatus === 'delivered' && empty($order->delivered_at)) $order->delivered_at = now();
                $order->save();
            }
            return redirect('/admin/orders')->with('admin_flash', ['type' => 'success', 'msg' => 'Order status & tracking updated.']);
        }

        if ($action === 'send_custom_notification') {
            if (!$isSuperAdmin && !$entitlements['can_marketing']) {
                return redirect('/admin/store')->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('marketing', $planTier));
            }
            $title = trim((string) $request->input('notif_title', ''));
            $body  = trim((string) $request->input('notif_body', ''));
            $type  = trim((string) $request->input('notif_type', 'offer')) ?: 'offer';
            $url   = trim((string) $request->input('target_url', ''));
            if ($title !== '' && $body !== '') {
                $res = WebPushService::sendStorePush($activeVendorId, $title, $body, $type, $url);
                return redirect('/admin/notifications')->with('admin_flash', ['type' => 'success', 'msg' => 'Alert sent to storefront & ' . $res['sent'] . ' background push subscribers!']);
            }
            return redirect('/admin/notifications')->with('admin_flash', ['type' => 'danger', 'msg' => 'Notification title and message are required.']);
        }

        if ($action === 'edit_notification') {
            if (!$isSuperAdmin && !$entitlements['can_marketing']) {
                return redirect('/admin/store')->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('marketing', $planTier));
            }
            $nid = (int) $request->input('notif_id', 0);
            StoreNotification::where('id', $nid)->where('vendor_id', $activeVendorId)->update([
                'title'      => trim((string) $request->input('notif_title', '')),
                'body'       => trim((string) $request->input('notif_body', '')),
                'notif_type' => trim((string) $request->input('notif_type', 'offer')),
                'target_url' => trim((string) $request->input('target_url', '')),
            ]);
            return redirect('/admin/notifications')->with('admin_flash', ['type' => 'success', 'msg' => 'Alert updated.']);
        }

        if ($action === 'delete_notification') {
            if (!$isSuperAdmin && !$entitlements['can_marketing']) {
                return redirect('/admin/store')->with('upgrade_prompt', PlanCatalogService::buildUpgradePrompt('marketing', $planTier));
            }
            $nid = (int) $request->input('notif_id', 0);
            StoreNotification::where('id', $nid)->where('vendor_id', $activeVendorId)->delete();
            return redirect('/admin/notifications')->with('admin_flash', ['type' => 'success', 'msg' => 'Alert deleted.']);
        }

        if ($action === 'send_support_message') {
            $msg = trim((string) $request->input('message', ''));
            if ($msg !== '') {
                SupportMessage::create([
                    'vendor_id'   => $activeVendorId,
                    'sender_role' => 'vendor',
                    'message'     => $msg,
                    'is_read'     => 0,
                ]);
                SellerActivityLog::create(['vendor_id' => $activeVendorId, 'action_type' => 'support_message', 'summary' => 'Sent a support message']);
            }
            return redirect('/admin/support')->with('admin_flash', ['type' => 'success', 'msg' => 'Message sent to Kartiora Support.']);
        }

        return redirect('/admin/' . urlencode($tab));
    }

    public function showUpgrade(Request $request)
    {
        $isAdminDemo = (bool) $request->attributes->get('is_admin_demo', false);
        $vendorModel = $request->attributes->get('active_vendor');
        $planCatalog = PlanCatalogService::getPlanCatalog();

        $currentTier  = PlanCatalogService::normalizeTier((string) ($vendorModel->plan_tier ?? 'starter'));
        $currentRank  = PlanCatalogService::tierRank($currentTier);
        $currentCycle = strtolower((string) ($vendorModel->billing_cycle ?? 'monthly')) === 'yearly' ? 'yearly' : 'monthly';
        $entitlements = PlanCatalogService::getEntitlements($currentTier);
        $vendorId     = (int) ($vendorModel->id ?? 0);
        $productCount = $vendorId > 0 ? Product::where('vendor_id', $vendorId)->count() : 0;

        $recommended = (string) $request->query('recommended', '');
        if ($recommended !== '') {
            $recommended = PlanCatalogService::normalizeTier($recommended);
        }

        return view('admin.upgrade', [
            'vendor'             => is_object($vendorModel) ? $vendorModel->toArray() : (array) $vendorModel,
            'isAdminDemo'        => $isAdminDemo,
            'planCatalog'        => $planCatalog,
            'currentTier'        => $currentTier,
            'currentRank'        => $currentRank,
            'currentCycle'       => $currentCycle,
            'entitlements'       => $entitlements,
            'productCount'       => $productCount,
            'featureParam'       => (string) $request->query('feature', ''),
            'recommended'        => $recommended,
            'razorpayConfigured' => RazorpayService::isConfigured(),
            'razorpayMode'       => RazorpayService::getPublicConfig()['mode'],
            'flash'              => session('admin_flash'),
        ]);
    }

    public function handleUpgrade(Request $request)
    {
        $isAdminDemo = (bool) $request->attributes->get('is_admin_demo', false);
        if ($isAdminDemo) {
            return redirect('/admin/upgrade?preview=demo')->with('admin_flash', [
                'type' => 'warning',
                'msg'  => 'Demo Preview Mode — publish your store live to upgrade plans.',
            ]);
        }

        $vendorModel = $request->attributes->get('active_vendor');
        $planCatalog = PlanCatalogService::getPlanCatalog();
        $targetTier  = PlanCatalogService::normalizeTier((string) $request->input('plan_tier', ''));
        $cycle       = strtolower((string) $request->input('billing_cycle', 'monthly')) === 'yearly' ? 'yearly' : 'monthly';

        $currentTier = PlanCatalogService::normalizeTier((string) ($vendorModel->plan_tier ?? 'starter'));
        $currentRank = PlanCatalogService::tierRank($currentTier);
        $targetRank  = PlanCatalogService::tierRank($targetTier);

        if ($targetRank < $currentRank) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'danger',
                'msg'  => 'Self-service downgrades are not supported here. Please contact Kartiora Support to downgrade your plan.',
            ]);
        }

        if ($targetRank === $currentRank && strtolower((string) ($vendorModel->billing_cycle ?? 'monthly')) === $cycle) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'info',
                'msg'  => 'You are already on the ' . $planCatalog[$targetTier]['label'] . ' (' . ucfirst($cycle) . ') plan.',
            ]);
        }

        $targetPlan  = $planCatalog[$targetTier];
        $newPrice    = $cycle === 'yearly' ? (float) $targetPlan['yearly_total'] : (float) $targetPlan['monthly_price'];
        $amountPaise = (int) round($newPrice * 100);
        $feature     = (string) $request->input('feature', '');

        if (!RazorpayService::isConfigured()) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'danger',
                'msg'  => 'Online payment gateway (Razorpay) is not configured yet. Please contact Kartiora Super Admin to add the API Key and Secret Key under Payments.',
            ]);
        }

        $receipt = 'kt_upg_' . $vendorModel->id . '_' . time();
        $order   = RazorpayService::createOrder($amountPaise, $receipt, [
            'vendor_id'     => (string) $vendorModel->id,
            'plan_tier'     => $targetTier,
            'billing_cycle' => $cycle,
            'store'         => (string) ($vendorModel->subdomain ?? ''),
        ]);

        if (empty($order['ok']) || empty($order['order_id'])) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'danger',
                'msg'  => 'Could not initiate Razorpay payment: ' . ($order['error'] ?? 'Unknown error.'),
            ]);
        }

        session([
            'pending_upgrade' => [
                'vendor_id'         => (int) $vendorModel->id,
                'razorpay_order_id' => $order['order_id'],
                'plan_tier'         => $targetTier,
                'billing_cycle'     => $cycle,
                'amount_inr'        => $newPrice,
                'amount_paise'      => $order['amount'],
                'feature'           => $feature,
            ],
        ]);

        return view('admin.upgrade-checkout', [
            'vendor'      => $vendorModel->toArray(),
            'targetTier'  => $targetTier,
            'targetPlan'  => $targetPlan,
            'cycle'       => $cycle,
            'amountInr'   => $newPrice,
            'amountPaise' => $order['amount'],
            'orderId'     => $order['order_id'],
            'keyId'       => $order['key_id'],
        ]);
    }

    public function verifyUpgradePayment(Request $request)
    {
        $vendorModel = $request->attributes->get('active_vendor');
        $pending     = session('pending_upgrade');

        if (!is_array($pending) || (int) ($pending['vendor_id'] ?? 0) !== (int) $vendorModel->id) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'danger',
                'msg'  => 'Upgrade session expired or invalid. Please try again.',
            ]);
        }

        $orderId   = trim((string) $request->input('razorpay_order_id', ''));
        $paymentId = trim((string) $request->input('razorpay_payment_id', ''));
        $signature = trim((string) $request->input('razorpay_signature', ''));

        if ($orderId !== (string) $pending['razorpay_order_id'] || !RazorpayService::verifySignature($orderId, $paymentId, $signature)) {
            return redirect('/admin/upgrade')->with('admin_flash', [
                'type' => 'danger',
                'msg'  => 'Payment signature verification failed. Your plan was NOT changed. Contact support if money was debited.',
            ]);
        }

        $planCatalog = PlanCatalogService::getPlanCatalog();
        $targetTier  = PlanCatalogService::normalizeTier((string) $pending['plan_tier']);
        $cycle       = $pending['billing_cycle'] === 'yearly' ? 'yearly' : 'monthly';
        $targetPlan  = $planCatalog[$targetTier];
        $defs        = $targetPlan['defaults'];
        $newPrice    = (float) $pending['amount_inr'];

        $baseExpiry = now();
        if (!empty($vendorModel->subscription_expires_at)) {
            $existingExp = \Carbon\Carbon::parse($vendorModel->subscription_expires_at);
            if ($existingExp->isFuture()) {
                $baseExpiry = $existingExp;
            }
        }
        $newExpiry = $cycle === 'yearly' ? $baseExpiry->copy()->addYear() : $baseExpiry->copy()->addMonth();

        $vendorModel->update([
            'plan_tier'               => $targetTier,
            'billing_cycle'           => $cycle,
            'plan_price'              => $newPrice,
            'status'                  => 'active',
            'subscription_expires_at' => $newExpiry,
            'can_analytics'           => (int) ($defs['can_analytics'] ?? 1),
            'can_video'               => (int) ($defs['can_video'] ?? 1),
            'can_custom_domain'       => (int) ($defs['can_custom_domain'] ?? 1),
            'can_unlimited_products'  => (int) ($defs['can_unlimited_products'] ?? 0),
            'can_multi_staff'         => (int) ($defs['can_multi_staff'] ?? 0),
            'can_zero_fees'           => (int) ($defs['can_zero_fees'] ?? 1),
        ]);

        SellerActivityLog::create([
            'vendor_id'   => (int) $vendorModel->id,
            'action_type' => 'plan_upgrade_paid',
            'summary'     => 'Upgraded to ' . $targetPlan['label'] . ' (' . ucfirst($cycle) . ' · ₹' . number_format($newPrice, 0) . ') via Razorpay · Payment ID: ' . $paymentId,
        ]);

        $feature = (string) ($pending['feature'] ?? '');
        session()->forget('pending_upgrade');

        $redirectTo = match ($feature) {
            'loyalty'       => '/admin/loyalty',
            'marketing'     => '/admin/notifications',
            'product_limit' => '/admin/products',
            default         => '/admin/upgrade',
        };

        return redirect($redirectTo)->with('admin_flash', [
            'type' => 'success',
            'msg'  => 'Payment verified (' . $paymentId . ')! Your store is now on the ' . $targetPlan['label'] . ' plan (' . ucfirst($cycle) . ').',
        ]);
    }
}
