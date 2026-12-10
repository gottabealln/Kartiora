<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformOffer;
use App\Models\PlatformPayment;
use App\Models\PlatformPlan;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\ResellerClientMessage;
use App\Models\ResellerCustomer;
use App\Models\ResellerStaff;
use App\Models\ResellerSupportMessage;
use App\Models\ResellerWalletTxn;
use App\Models\SellerActivityLog;
use App\Models\SupportMessage;
use App\Models\Vendor;
use App\Models\VendorReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Idempotent rich demo seeder for Kartiora (safe to run on every Render boot).
     */
    public function run(): void
    {
        // 1. Platform Plans
        $plans = [
            ['tier_key' => 'starter', 'label' => 'Explorer',  'subtitle' => 'For startups and small businesses.',  'monthly_price' => 999.00,  'yearly_price' => 832.50,  'is_popular' => false],
            ['tier_key' => 'growth',  'label' => 'Essential', 'subtitle' => 'For growing businesses.',             'monthly_price' => 1499.00, 'yearly_price' => 1249.17, 'is_popular' => true],
            ['tier_key' => 'pro',     'label' => 'Ultimate',  'subtitle' => 'For established and scaling brands.', 'monthly_price' => 2999.00, 'yearly_price' => 2499.17, 'is_popular' => false],
        ];
        foreach ($plans as $p) {
            PlatformPlan::firstOrCreate(['tier_key' => $p['tier_key']], $p);
        }

        // 2. Platform Settings
        $settings = [
            'kartiora_revenue_share_pct'  => '60',
            'reseller_min_wallet_balance' => '1000',
            'gst_rate_pct'                => '18',
            'auto_approve_resellers'      => '0',
        ];
        foreach ($settings as $k => $v) {
            PlatformSetting::firstOrCreate(['setting_key' => $k], ['setting_value' => $v]);
        }

        // 3. Platform Promotional Offers
        PlatformOffer::firstOrCreate(
            ['code' => 'LAUNCH20'],
            [
                'title'           => '20% Off Annual Store Plans',
                'discount_type'   => 'percent',
                'discount_value'  => 20.00,
                'applicable_tier' => 'all',
                'expires_at'      => date('Y-m-d', strtotime('+60 days')),
                'is_active'       => true,
                'show_banner'     => true,
            ]
        );
        PlatformOffer::firstOrCreate(
            ['code' => 'SCALE500'],
            [
                'title'           => 'Flat ₹500 Off Ultimate Plan',
                'discount_type'   => 'flat',
                'discount_value'  => 500.00,
                'applicable_tier' => 'pro',
                'expires_at'      => date('Y-m-d', strtotime('+45 days')),
                'is_active'       => true,
                'show_banner'     => false,
            ]
        );

        // 4. Demo Seller Storefronts (all password: password123)
        $sellerPass = Hash::make('password123');

        $vendorSeeds = [
            [
                'subdomain' => 'nordiccraft',
                'name' => 'Nordic Craft Studio',
                'business_type' => 'Home & Decor',
                'tagline' => 'Minimalist handcrafted home goods & ceramics.',
                'bio' => 'Small-batch Scandinavian-inspired ceramics, lighting, and decor shipped nationwide.',
                'logo_initials' => 'NC',
                'theme_primary' => '#003B95',
                'theme_accent' => '#FF7A00',
                'plan_tier' => 'pro',
                'billing_cycle' => 'monthly',
                'plan_price' => 2999.00,
                'status' => 'active',
                'can_analytics' => true,
                'can_video' => true,
                'can_custom_domain' => true,
                'can_unlimited_products' => true,
                'can_multi_staff' => true,
                'can_zero_fees' => true,
                'rating' => 4.9,
                'reviews_count' => 42,
                'orders_fulfilled' => '310+',
                'owner_name' => 'Aarav Nair',
                'owner_email' => 'seller@nordiccraft.com',
                'contact_email' => 'seller@nordiccraft.com',
                'phone' => '+91 98450 11223',
                'whatsapp' => '+91 98450 11223',
                'location' => 'Bengaluru, India',
                'address' => '12th Main, Indiranagar, Bengaluru 560038',
                'shipping_note' => 'Free shipping over ₹999',
                'return_policy' => '7-day easy returns',
                'response_time' => 'Replies within 1 hr',
                'products' => [
                    ['Matte Stoneware Vase', 'Ceramics', 1499, 1899, 24, 4.9, 18, 'Bestseller', 'accent', 'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?auto=format&fit=crop&w=800&q=80', 'Wheel-thrown matte stoneware vase finished in warm Nordic chalk glaze.', true],
                    ['Oak & Brass Desk Lamp', 'Lighting', 3299, 3999, 12, 4.8, 11, 'New', 'accent', 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=800&q=80', 'Solid white oak base paired with brushed brass shade and warm LED bulb.', true],
                    ['Woven Linen Throw Blanket', 'Textiles', 2199, 2599, 19, 4.9, 9, null, null, 'https://images.unsplash.com/photo-1580301762395-21ce84d00bc6?auto=format&fit=crop&w=800&q=80', 'Breathable stonewashed Belgian linen throw in oatmeal melange.', false],
                    ['Hand-Carved Walnut Serving Tray', 'Kitchen', 1799, 2199, 15, 4.7, 6, 'Limited', 'accent', 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=800&q=80', 'Oiled walnut wood tray ideal for espresso service and table styling.', false],
                ],
            ],
            [
                'subdomain' => 'crimsonwear',
                'name' => 'Crimson Street Studio',
                'business_type' => 'Apparel & Streetwear',
                'tagline' => 'Everyday essentials & heavyweight cotton drops.',
                'bio' => 'Independent Indian streetwear label crafting heavyweight tees, hoodies, and caps.',
                'logo_initials' => 'CS',
                'theme_primary' => '#991B1B',
                'theme_accent' => '#F59E0B',
                'plan_tier' => 'growth',
                'billing_cycle' => 'monthly',
                'plan_price' => 1499.00,
                'status' => 'active',
                'can_analytics' => true,
                'can_video' => true,
                'can_custom_domain' => true,
                'can_unlimited_products' => false,
                'can_multi_staff' => true,
                'can_zero_fees' => true,
                'rating' => 4.8,
                'reviews_count' => 64,
                'orders_fulfilled' => '520+',
                'owner_name' => 'Rhea Kapoor',
                'owner_email' => 'seller@crimsonwear.com',
                'contact_email' => 'seller@crimsonwear.com',
                'phone' => '+91 98201 44556',
                'whatsapp' => '+91 98201 44556',
                'location' => 'Mumbai, India',
                'address' => 'Pali Hill, Bandra West, Mumbai 400050',
                'shipping_note' => 'Express dispatch in 24 hrs',
                'return_policy' => '7-day size exchange',
                'response_time' => 'Replies within 30 min',
                'products' => [
                    ['Heavyweight Oversized Tee', 'T-Shirts', 1199, 1499, 40, 4.9, 27, 'Drop', 'accent', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=80', '260 GSM combed cotton oversized t-shirt with structured rib collar.', true],
                    ['Boxy Fleece Hoodie — Charcoal', 'Hoodies', 2699, 3199, 22, 4.8, 19, 'Bestseller', 'accent', 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=800&q=80', '400 GSM brushed French terry hoodie with dropped shoulders.', true],
                    ['Washed Twill Dad Cap', 'Accessories', 799, 999, 55, 4.7, 14, null, null, 'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=800&q=80', 'Garment-washed cotton twill cap with tonal embroidered crest.', false],
                    ['Utility Cargo Trousers', 'Bottoms', 2499, 2999, 18, 4.8, 12, 'New', 'accent', 'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?auto=format&fit=crop&w=800&q=80', 'Relaxed ripstop cotton cargos with gusseted pockets and drawcord hem.', false],
                ],
            ],
            [
                'subdomain' => 'velvetbean',
                'name' => 'Velvet Bean Roasters',
                'business_type' => 'Specialty Coffee',
                'tagline' => 'Single-estate Chikmagalur & Coorg micro-lots roasted weekly.',
                'bio' => 'Small-batch specialty coffee roasters delivering fresh whole beans and pour-over gear.',
                'logo_initials' => 'VB',
                'theme_primary' => '#451A03',
                'theme_accent' => '#D97706',
                'plan_tier' => 'growth',
                'billing_cycle' => 'yearly',
                'plan_price' => 1249.17,
                'status' => 'active',
                'can_analytics' => true,
                'can_video' => true,
                'can_custom_domain' => true,
                'can_unlimited_products' => false,
                'can_multi_staff' => true,
                'can_zero_fees' => true,
                'rating' => 4.9,
                'reviews_count' => 53,
                'orders_fulfilled' => '440+',
                'owner_name' => 'Kabir Menon',
                'owner_email' => 'seller@velvetbean.com',
                'contact_email' => 'seller@velvetbean.com',
                'phone' => '+91 98470 99881',
                'whatsapp' => '+91 98470 99881',
                'location' => 'Kochi, India',
                'address' => 'Fort Kochi, Ernakulam, Kerala 682001',
                'shipping_note' => 'Roasted to order · Free over ₹799',
                'return_policy' => 'Freshness guarantee',
                'response_time' => 'Replies within 1 hr',
                'products' => [
                    ['Ratnagiri Estate Honey Roast (250g)', 'Whole Beans', 599, 699, 60, 4.9, 31, 'Roaster Pick', 'accent', 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=800&q=80', 'Medium-light honey process Arabica with notes of jaggery, fig, and cocoa.', true],
                    ['Cold Brew Concentrate Pack (6 Cans)', 'Cold Brew', 899, 1050, 35, 4.8, 17, 'Popular', 'accent', 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=800&q=80', '18-hour slow-steeped smooth cold brew concentrate.', true],
                    ['Glass Pour-Over Carafe Set', 'Brew Gear', 1899, 2299, 14, 4.9, 8, null, null, 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=800&q=80', 'Borosilicate V60 dripper with 600ml server and 40 paper filters.', false],
                ],
            ],
            [
                'subdomain' => 'kochispice',
                'name' => 'Kochi Spice House',
                'business_type' => 'Gourmet & Spices',
                'tagline' => 'Single-origin Malabar pepper, cardamom & heirloom spices.',
                'bio' => 'Direct-from-farm Kerala spices packed fresh in airtight UV jars.',
                'logo_initials' => 'KS',
                'theme_primary' => '#065F46',
                'theme_accent' => '#EA580C',
                'plan_tier' => 'starter',
                'billing_cycle' => 'monthly',
                'plan_price' => 999.00,
                'status' => 'active',
                'can_analytics' => false,
                'can_video' => false,
                'can_custom_domain' => true,
                'can_unlimited_products' => false,
                'can_multi_staff' => false,
                'can_zero_fees' => true,
                'rating' => 4.8,
                'reviews_count' => 29,
                'orders_fulfilled' => '190+',
                'owner_name' => 'Meera Varghese',
                'owner_email' => 'seller@kochispice.in',
                'contact_email' => 'seller@kochispice.in',
                'phone' => '+91 97451 66778',
                'whatsapp' => '+91 97451 66778',
                'location' => 'Ernakulam, India',
                'address' => 'Jew Town Road, Mattancherry, Kochi 682002',
                'shipping_note' => 'Ships across India in 3–5 days',
                'return_policy' => '7-day replacement guarantee',
                'response_time' => 'Replies within 2 hrs',
                'products' => [
                    ['Tellicherry Bold Black Pepper (200g)', 'Whole Spices', 380, 450, 80, 4.9, 22, 'Harvest Fresh', 'accent', 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?auto=format&fit=crop&w=800&q=80', 'Sun-dried TGSEB grade Malabar black peppercorns.', true],
                    ['Idukki Green Cardamom (100g)', 'Whole Spices', 490, 560, 45, 4.8, 15, 'Bestseller', 'accent', 'https://images.unsplash.com/photo-1532336414038-cf19250c5757?auto=format&fit=crop&w=800&q=80', '8mm+ bold aromatic green cardamom pods from Idukki hills.', true],
                    ['Malabar Chef Gift Box (5 Jars)', 'Gift Sets', 1650, 1950, 20, 4.9, 9, 'Gift', 'accent', 'https://images.unsplash.com/photo-1509358271058-acd22cc93898?auto=format&fit=crop&w=800&q=80', 'Curated 5-spice culinary tasting set with recipe booklet.', false],
                ],
            ],
            [
                'subdomain' => 'studioclay',
                'name' => 'Studio Clay Co.',
                'business_type' => 'Artisan Pottery',
                'tagline' => 'Hand-glazed tableware crafted by Jaipur studio potters.',
                'bio' => 'Functional everyday stoneware plates, matcha bowls, and mugs fired at 1220°C.',
                'logo_initials' => 'SC',
                'theme_primary' => '#1E3A8A',
                'theme_accent' => '#EA580C',
                'plan_tier' => 'growth',
                'billing_cycle' => 'monthly',
                'plan_price' => 1499.00,
                'status' => 'active',
                'can_analytics' => true,
                'can_video' => true,
                'can_custom_domain' => true,
                'can_unlimited_products' => false,
                'can_multi_staff' => true,
                'can_zero_fees' => true,
                'rating' => 4.9,
                'reviews_count' => 31,
                'orders_fulfilled' => '240+',
                'owner_name' => 'Devika Rathore',
                'owner_email' => 'seller@studioclay.in',
                'contact_email' => 'seller@studioclay.in',
                'phone' => '+91 98290 55441',
                'whatsapp' => '+91 98290 55441',
                'location' => 'Jaipur, India',
                'address' => 'C-Scheme, Jaipur, Rajasthan 302001',
                'shipping_note' => 'Breakage-insured packaging',
                'return_policy' => 'Free replacement on transit damage',
                'response_time' => 'Replies within 1 hr',
                'products' => [
                    ['Speckled Ceramic Dinner Set (4 Pc)', 'Tableware', 2899, 3499, 16, 4.9, 19, 'Studio Fav', 'accent', 'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=800&q=80', 'Microwave and dishwasher safe stoneware dinner plates.', true],
                    ['Artisan Matcha Whisk Bowl', 'Drinkware', 999, 1249, 28, 4.8, 12, null, null, 'https://images.unsplash.com/photo-1565193566173-7a0ee3dbe261?auto=format&fit=crop&w=800&q=80', 'Wide-rim chawan bowl in reactive sea-mist glaze.', false],
                ],
            ],
            [
                'subdomain' => 'aurabotanics',
                'name' => 'Aura Botanics',
                'business_type' => 'Skincare & Wellness',
                'tagline' => 'Clean plant-powered serums & cold-pressed botanical oils.',
                'bio' => 'Dermatologist-tested vegan skincare formulated in small batches in Pune.',
                'logo_initials' => 'AB',
                'theme_primary' => '#0F766E',
                'theme_accent' => '#F59E0B',
                'plan_tier' => 'starter',
                'billing_cycle' => 'monthly',
                'plan_price' => 999.00,
                'status' => 'trial',
                'can_analytics' => false,
                'can_video' => false,
                'can_custom_domain' => true,
                'can_unlimited_products' => false,
                'can_multi_staff' => false,
                'can_zero_fees' => true,
                'rating' => 4.7,
                'reviews_count' => 14,
                'orders_fulfilled' => '85+',
                'owner_name' => 'Ananya Deshmukh',
                'owner_email' => 'seller@aurabotanics.in',
                'contact_email' => 'seller@aurabotanics.in',
                'phone' => '+91 98230 88990',
                'whatsapp' => '+91 98230 88990',
                'location' => 'Pune, India',
                'address' => 'Koregaon Park, Pune 411001',
                'shipping_note' => 'Free shipping over ₹699',
                'return_policy' => '14-day hassle-free returns',
                'response_time' => 'Replies within 2 hrs',
                'products' => [
                    ['Saffron & Rosehip Glow Serum (30ml)', 'Serums', 1299, 1599, 34, 4.8, 14, 'Bestseller', 'accent', 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=800&q=80', 'Cold-pressed rosehip oil infused with Kashmiri saffron strands.', true],
                    ['Vetiver & Neroli Facial Mist', 'Toners', 699, 849, 42, 4.7, 9, null, null, 'https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=800&q=80', 'Steam-distilled floral hydrosol for instant hydration.', false],
                ],
            ],
        ];

        $vendorsBySub = [];
        $firstProductBySub = [];
        foreach ($vendorSeeds as $vs) {
            $prods = $vs['products'];
            unset($vs['products']);
            $vs['password_hash'] = $sellerPass;

            $vendor = Vendor::firstOrCreate(['subdomain' => $vs['subdomain']], $vs);
            $vendorsBySub[$vs['subdomain']] = $vendor;

            if (Product::where('vendor_id', $vendor->id)->count() === 0) {
                foreach ($prods as $idx => $pr) {
                    $createdProd = Product::create([
                        'vendor_id'      => $vendor->id,
                        'name'           => $pr[0],
                        'category'       => $pr[1],
                        'price'          => $pr[2],
                        'original_price' => $pr[3],
                        'stock'          => $pr[4],
                        'rating'         => $pr[5],
                        'reviews'        => $pr[6],
                        'badge'          => $pr[7],
                        'badge_type'     => $pr[8],
                        'image_path'     => $pr[9],
                        'description'    => $pr[10],
                        'is_featured'    => $pr[11],
                        'is_active'      => true,
                    ]);
                    if ($idx === 0) {
                        $firstProductBySub[$vs['subdomain']] = $createdProd;
                    }
                }
            } else {
                $firstProductBySub[$vs['subdomain']] = Product::where('vendor_id', $vendor->id)->first();
            }

            // Platform subscription payment record per active vendor
            $payRef = 'PAY-' . strtoupper(substr($vs['subdomain'], 0, 4)) . '-001';
            if ($vs['status'] === 'active' && !PlatformPayment::where('payment_ref', $payRef)->exists()) {
                $sub = (float) $vs['plan_price'];
                $gst = round($sub * 0.18, 2);
                PlatformPayment::create([
                    'payment_ref'     => $payRef,
                    'vendor_id'       => $vendor->id,
                    'seller_name'     => $vs['owner_name'],
                    'owner_email'     => $vs['owner_email'],
                    'store_name'      => $vs['name'],
                    'subdomain'       => $vs['subdomain'],
                    'plan_tier'       => $vs['plan_tier'],
                    'billing_cycle'   => $vs['billing_cycle'],
                    'payment_method'  => 'UPI / Razorpay',
                    'subtotal'        => $sub,
                    'discount_amount' => 0.00,
                    'coupon_code'     => '',
                    'gst_amount'      => $gst,
                    'total_paid'      => round($sub + $gst, 2),
                    'status'          => 'paid',
                ]);
            }
        }

        // 5. Sample Storefront Orders + Order Items + Reviews
        $orderSeeds = [
            ['KRT-ORD-9001', 'nordiccraft', 'Siddharth Rao', 'sid.rao@gmail.com', '+91 98451 22334', '44 Lavelle Road', 'Bengaluru', 'Karnataka', '560001', 'UPI', 'delivered', 'BlueDart', 'BD889120441'],
            ['KRT-ORD-9002', 'nordiccraft', 'Neha Kulkarni', 'neha.k@outlook.com', '+91 98201 77665', '18 Carter Road', 'Mumbai', 'Maharashtra', '400050', 'Card', 'shipped', 'Delhivery', 'DLV55401928'],
            ['KRT-ORD-9003', 'crimsonwear', 'Arjun Mehta', 'arjun.m@gmail.com', '+91 98111 33445', '22 Hauz Khas', 'New Delhi', 'Delhi', '110016', 'UPI', 'confirmed', '', ''],
            ['KRT-ORD-9004', 'crimsonwear', 'Tanvi Joshi', 'tanvi.joshi@gmail.com', '+91 98230 11992', '9 Baner Road', 'Pune', 'Maharashtra', '411045', 'COD', 'placed', '', ''],
            ['KRT-ORD-9005', 'velvetbean', 'Vikram Pillai', 'vikram.p@gmail.com', '+91 98470 55443', '7 Panampilly Nagar', 'Kochi', 'Kerala', '682036', 'UPI', 'delivered', 'DTDC', 'DTDC771209'],
            ['KRT-ORD-9006', 'studioclay', 'Kavya Sharma', 'kavya.s@gmail.com', '+91 98290 66112', '15 Malviya Nagar', 'Jaipur', 'Rajasthan', '302017', 'Card', 'shipped', 'BlueDart', 'BD99201188'],
        ];

        foreach ($orderSeeds as $os) {
            $v = $vendorsBySub[$os[1]] ?? null;
            $p = $firstProductBySub[$os[1]] ?? null;
            if (!$v || !$p || Order::where('order_code', $os[0])->exists()) {
                continue;
            }
            $order = Order::create([
                'order_code'       => $os[0],
                'vendor_id'        => $v->id,
                'buyer_name'       => $os[2],
                'buyer_email'      => $os[3],
                'buyer_phone'      => $os[4],
                'shipping_address' => $os[5],
                'city'             => $os[6],
                'state'            => $os[7],
                'pincode'          => $os[8],
                'payment_method'   => $os[9],
                'total_amount'     => $p->price,
                'status'           => $os[10],
                'is_opened'        => $os[10] !== 'pending',
                'courier_name'     => $os[11],
                'tracking_number'  => $os[12],
                'tracking_note'    => $os[10] === 'delivered' ? 'Delivered to recipient' : ($os[10] === 'shipped' ? 'In transit to hub' : ''),
            ]);
            OrderItem::create([
                'order_id'         => $order->id,
                'product_id'       => $p->id,
                'product_name'     => $p->name,
                'selected_options' => 'Standard',
                'unit_price'       => $p->price,
                'quantity'         => 1,
                'image_path'       => $p->image_path,
            ]);
        }

        if (VendorReview::count() === 0 && isset($vendorsBySub['nordiccraft'], $vendorsBySub['crimsonwear'])) {
            VendorReview::create(['vendor_id' => $vendorsBySub['nordiccraft']->id, 'reviewer_name' => 'Siddharth Rao', 'rating' => 5, 'comment' => 'Packaging was spotless and the stoneware vase looks even better in person.']);
            VendorReview::create(['vendor_id' => $vendorsBySub['nordiccraft']->id, 'reviewer_name' => 'Neha Kulkarni', 'rating' => 5, 'comment' => 'Fast delivery and super responsive WhatsApp support!']);
            VendorReview::create(['vendor_id' => $vendorsBySub['crimsonwear']->id, 'reviewer_name' => 'Arjun Mehta', 'rating' => 5, 'comment' => '260 GSM fabric quality is unmatched at this price point.']);
        }

        // 6. Seller Support Messages & Activity Logs (for Super Admin Seller Workspace)
        if (SupportMessage::count() === 0 && isset($vendorsBySub['nordiccraft'], $vendorsBySub['crimsonwear'])) {
            SupportMessage::create(['vendor_id' => $vendorsBySub['nordiccraft']->id, 'sender_role' => 'vendor', 'message' => 'Hi team, can you help verify our custom domain shop.nordiccraft.in?', 'is_read' => true]);
            SupportMessage::create(['vendor_id' => $vendorsBySub['nordiccraft']->id, 'sender_role' => 'superadmin', 'message' => 'Hi Aarav! Your CNAME is verified and SSL is live now.', 'is_read' => true]);
            SupportMessage::create(['vendor_id' => $vendorsBySub['crimsonwear']->id, 'sender_role' => 'vendor', 'message' => 'We want to upgrade to Ultimate before our weekend drop — can you enable unlimited products?', 'is_read' => false]);
        }

        if (SellerActivityLog::count() === 0) {
            foreach (['nordiccraft', 'crimsonwear', 'velvetbean', 'kochispice', 'studioclay'] as $subKey) {
                if (!isset($vendorsBySub[$subKey])) continue;
                SellerActivityLog::create([
                    'vendor_id'   => $vendorsBySub[$subKey]->id,
                    'action_type' => 'signup',
                    'summary'     => 'Storefront provisioned and went live',
                    'details'     => 'Subdomain: ' . $subKey . '.kartiora.in',
                ]);
            }
            if (isset($vendorsBySub['nordiccraft'])) {
                SellerActivityLog::create([
                    'vendor_id'   => $vendorsBySub['nordiccraft']->id,
                    'action_type' => 'product_create',
                    'summary'     => 'Published 4 catalog items',
                    'details'     => 'Ceramics, Lighting, Textiles, Kitchen',
                ]);
            }
        }

        // 7. Demo Reseller Network (4 partners — all password: reseller123)
        $resellerPass = Hash::make('reseller123');

        $apex = Reseller::firstOrCreate(
            ['reseller_code' => 'KRT-RS-1001'],
            [
                'email'               => 'reseller@apexdigital.in',
                'level_type'          => 'master',
                'name'                => 'Rohan Verma',
                'business_name'       => 'Apex Digital Commerce',
                'password_hash'       => $resellerPass,
                'phone'               => '+91 98450 77889',
                'address'             => 'Indiranagar, Bengaluru',
                'website_url'         => 'https://apexdigital.in',
                'custom_domain'       => 'stores.apexdigital.in',
                'domain_status'       => 'verified',
                'logo_path'           => '',
                'favicon_path'        => '',
                'theme_primary'       => '#003B95',
                'theme_accent'        => '#FF7A00',
                'white_label_enabled' => true,
                'wallet_balance'      => 12500.00,
                'min_wallet_balance'  => 1000.00,
                'kartiora_share_pct'  => 60.00,
                'status'              => 'active',
            ]
        );

        $spark = Reseller::firstOrCreate(
            ['reseller_code' => 'KRT-RS-1002'],
            [
                'email'               => 'partner@sparklaunch.in',
                'level_type'          => 'master',
                'name'                => 'Sneha Iyer',
                'business_name'       => 'SparkLaunch Media',
                'password_hash'       => $resellerPass,
                'phone'               => '+91 98204 33112',
                'address'             => 'Lower Parel, Mumbai',
                'website_url'         => 'https://sparklaunch.in',
                'custom_domain'       => 'launch.sparklaunch.in',
                'domain_status'       => 'verified',
                'logo_path'           => '',
                'favicon_path'        => '',
                'theme_primary'       => '#0F766E',
                'theme_accent'        => '#F59E0B',
                'white_label_enabled' => true,
                'wallet_balance'      => 8400.00,
                'min_wallet_balance'  => 1000.00,
                'kartiora_share_pct'  => 60.00,
                'status'              => 'active',
            ]
        );

        $verve = Reseller::firstOrCreate(
            ['reseller_code' => 'KRT-RS-1003'],
            [
                'email'               => 'hello@vervecommerce.in',
                'parent_reseller_id'  => $apex->id,
                'level_type'          => 'sub',
                'name'                => 'Karan Malhotra',
                'business_name'       => 'Verve Commerce Lab',
                'password_hash'       => $resellerPass,
                'phone'               => '+91 98118 90231',
                'address'             => 'CyberHub, Gurugram',
                'website_url'         => 'https://vervecommerce.in',
                'custom_domain'       => 'shop.vervecommerce.in',
                'domain_status'       => 'pending',
                'logo_path'           => '',
                'favicon_path'        => '',
                'theme_primary'       => '#6D28D9',
                'theme_accent'        => '#EC4899',
                'white_label_enabled' => true,
                'wallet_balance'      => 4200.00,
                'min_wallet_balance'  => 1000.00,
                'kartiora_share_pct'  => 60.00,
                'status'              => 'active',
            ]
        );

        Reseller::firstOrCreate(
            ['reseller_code' => 'KRT-RS-1004'],
            [
                'email'               => 'founder@crimsonpeak.in',
                'level_type'          => 'individual',
                'name'                => 'Nikhil Thomas',
                'business_name'       => 'CrimsonPeak Retail',
                'password_hash'       => $resellerPass,
                'phone'               => '+91 98471 44009',
                'address'             => 'MG Road, Kochi',
                'website_url'         => 'https://crimsonpeak.in',
                'custom_domain'       => '',
                'domain_status'       => 'pending',
                'logo_path'           => '',
                'favicon_path'        => '',
                'theme_primary'       => '#991B1B',
                'theme_accent'        => '#F97316',
                'white_label_enabled' => true,
                'wallet_balance'      => 1000.00,
                'min_wallet_balance'  => 1000.00,
                'kartiora_share_pct'  => 60.00,
                'status'              => 'pending',
            ]
        );

        // 8. Reseller Client Subscriptions (mix of active, expiring soon, trial, expired)
        $custSeeds = [
            [$apex->id,  'Priya Menon',   'Loom & Leaf Studio',     'priya@loomandleaf.in',    '+91 98450 33221', 'loomandleaf.in',    'essential', 'monthly', 1499, 1799, 'active',  '+25 days'],
            [$apex->id,  'Raghav Shetty', 'Malnad Honey Co.',       'raghav@malnadhoney.in',   '+91 98452 11908', 'malnadhoney.in',    'ultimate',  'yearly',  29990, 34990, 'active', '+10 days'],
            [$apex->id,  'Ishita Sen',    'Kala Silk Collective',   'ishita@kalasilk.in',      '+91 98301 55442', 'kalasilk.in',       'explorer',  'monthly', 999,  1299, 'trial',   '+6 days'],
            [$spark->id, 'Farhan Shaikh', 'Bombay Leather Works',   'farhan@bombayleather.in', '+91 98209 66118', 'bombayleather.in',  'ultimate',  'monthly', 2999, 3499, 'active',  '+22 days'],
            [$spark->id, 'Aditi Kulkarni','Sahyadri Tea House',     'aditi@sahyadritea.in',    '+91 98221 77440', 'sahyadritea.in',    'essential', 'monthly', 1499, 1899, 'active',  '+8 days'],
            [$verve->id, 'Manish Arora',  'Urban Fit Gear',         'manish@urbanfitgear.in',  '+91 98114 88321', 'urbanfitgear.in',   'essential', 'monthly', 1499, 1799, 'active',  '+19 days'],
            [$verve->id, 'Pooja Bansal',  'Aura Candles Delhi',     'pooja@auracandles.in',    '+91 98119 44102', 'auracandles.in',    'explorer',  'monthly', 999,  1199, 'expired', '-5 days'],
        ];

        $firstApexCust = null;
        foreach ($custSeeds as $cs) {
            $existing = ResellerCustomer::where('reseller_id', $cs[0])->where('email', $cs[3])->first();
            if ($existing) {
                if ($cs[0] === $apex->id && !$firstApexCust) $firstApexCust = $existing;
                continue;
            }
            $base = (float) $cs[8];
            $sell = (float) $cs[9];
            $kShare = round($base * 0.60, 2);
            $rBase  = round($base - $kShare, 2);
            $rMark  = round(max(0, $sell - $base), 2);
            $gst    = round($sell * 0.18, 2);

            $createdCust = ResellerCustomer::create([
                'reseller_id'            => $cs[0],
                'customer_name'          => $cs[1],
                'business_name'          => $cs[2],
                'email'                  => $cs[3],
                'phone'                  => $cs[4],
                'domain_name'            => $cs[5],
                'plan_key'               => $cs[6],
                'billing_cycle'          => $cs[7],
                'base_price'             => $base,
                'selling_price'          => $sell,
                'kartiora_share'         => $kShare,
                'reseller_base_share'    => $rBase,
                'reseller_markup'        => $rMark,
                'reseller_total_earning' => round($rBase + $rMark, 2),
                'gst_amount'             => $gst,
                'total_charged'          => round($sell + $gst, 2),
                'status'                 => $cs[10],
                'starts_at'              => date('Y-m-d', strtotime('-20 days')),
                'expires_at'             => date('Y-m-d', strtotime($cs[11])),
            ]);
            if ($cs[0] === $apex->id && !$firstApexCust) $firstApexCust = $createdCust;
        }

        // 9. Reseller Wallet Transactions
        $walletSeeds = [
            ['WTX-1001', $apex->id,  'credit', 15000.00, 0.00,     15000.00, 'Opening Master Reseller Wallet Deposit (UPI)', 'reseller'],
            ['WTX-1002', $apex->id,  'debit',  899.40,   15000.00, 14100.60, 'Kartiora 60% share — Loom & Leaf Studio (Essential monthly)', 'reseller'],
            ['WTX-1003', $apex->id,  'debit',  1600.60,  14100.60, 12500.00, 'Kartiora 60% share — Malnad Honey Co. renewal adjustment', 'superadmin'],
            ['WTX-1004', $spark->id, 'credit', 10000.00, 0.00,     10000.00, 'Opening Growth Agency Wallet Deposit (Card)', 'reseller'],
            ['WTX-1005', $spark->id, 'debit',  1600.00,  10000.00, 8400.00,  'Kartiora 60% share — Bombay Leather Works (Ultimate)', 'reseller'],
            ['WTX-1006', $verve->id, 'credit', 5000.00,  0.00,     5000.00,  'Starter Wallet Top-Up by Super Admin', 'superadmin'],
        ];
        foreach ($walletSeeds as $ws) {
            ResellerWalletTxn::firstOrCreate(
                ['txn_code' => $ws[0]],
                [
                    'reseller_id'    => $ws[1],
                    'txn_type'       => $ws[2],
                    'amount'         => $ws[3],
                    'balance_before' => $ws[4],
                    'balance_after'  => $ws[5],
                    'description'    => $ws[6],
                    'created_by'     => $ws[7],
                ]
            );
        }

        // 10. Reseller Staff Accounts under Apex Digital (password: staff123)
        $staffPass = Hash::make('staff123');
        ResellerStaff::firstOrCreate(
            ['email' => 'sales@apexdigital.in'],
            [
                'reseller_id'    => $apex->id,
                'name'           => 'Varun Deshpande',
                'password_hash'  => $staffPass,
                'role_label'     => 'Sales Executive',
                'perm_customers' => true,
                'perm_sales'     => true,
                'perm_wallet'    => false,
                'perm_marketing' => true,
                'perm_reports'   => false,
                'status'         => 'active',
            ]
        );
        ResellerStaff::firstOrCreate(
            ['email' => 'ops@apexdigital.in'],
            [
                'reseller_id'    => $apex->id,
                'name'           => 'Divya Krishnan',
                'password_hash'  => $staffPass,
                'role_label'     => 'Client Onboarding Lead',
                'perm_customers' => true,
                'perm_sales'     => false,
                'perm_wallet'    => true,
                'perm_marketing' => false,
                'perm_reports'   => true,
                'status'         => 'active',
            ]
        );

        // 11. Reseller Client Chat & Kartiora Super Admin Helpdesk Messages
        if ($firstApexCust && ResellerClientMessage::count() === 0) {
            ResellerClientMessage::create(['reseller_id' => $apex->id, 'customer_id' => $firstApexCust->id, 'sender_role' => 'client', 'message' => 'Hi Rohan! Can you help us point loomandleaf.in to our new storefront?', 'is_read' => false]);
            ResellerClientMessage::create(['reseller_id' => $apex->id, 'customer_id' => $firstApexCust->id, 'sender_role' => 'reseller', 'message' => 'Sure Priya! Add a CNAME pointing to stores.apexdigital.in and we will activate SSL right away.', 'is_read' => true]);
        }

        if (ResellerSupportMessage::count() === 0) {
            ResellerSupportMessage::create(['reseller_id' => $apex->id, 'sender_role' => 'reseller', 'message' => 'Hi Kartiora team, we just uploaded our custom favicon and verified stores.apexdigital.in. Can you confirm our Master Reseller volume tier?', 'is_read' => false]);
            ResellerSupportMessage::create(['reseller_id' => $spark->id, 'sender_role' => 'reseller', 'message' => 'Hello! We topped up ₹10,000 via card — please share the GST invoice for our accounting team.', 'is_read' => true]);
            ResellerSupportMessage::create(['reseller_id' => $spark->id, 'sender_role' => 'superadmin', 'message' => 'Hi Sneha, your GST invoice for WTX-1004 has been emailed to partner@sparklaunch.in!', 'is_read' => false]);
        }
    }
}
