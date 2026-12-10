<?php

namespace Database\Seeders;

use App\Models\PlatformPlan;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\ResellerCustomer;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Idempotent seed for demo accounts, base plans, and sample storefronts.
     * Safe to run on every Render deployment boot.
     */
    public function run(): void
    {
        // 1. Platform Plans
        $plans = [
            ['tier_key' => 'starter', 'label' => 'Explorer',  'subtitle' => 'For startups and small businesses.',    'monthly_price' => 999.00,  'yearly_price' => 832.50,  'is_popular' => false],
            ['tier_key' => 'growth',  'label' => 'Essential', 'subtitle' => 'For growing businesses.',               'monthly_price' => 1499.00, 'yearly_price' => 1249.17, 'is_popular' => true],
            ['tier_key' => 'pro',     'label' => 'Ultimate',  'subtitle' => 'For established and scaling brands.',   'monthly_price' => 2999.00, 'yearly_price' => 2499.17, 'is_popular' => false],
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

        // 3. Demo Seller Storefronts (password123)
        $sellerPass = Hash::make('password123');

        $nordic = Vendor::firstOrCreate(
            ['subdomain' => 'nordiccraft'],
            [
                'name'                   => 'Nordic Craft Studio',
                'business_type'          => 'Home & Decor',
                'tagline'                => 'Minimalist handcrafted home goods & ceramics.',
                'bio'                    => 'Small-batch Scandinavian-inspired ceramics, lighting, and decor shipped nationwide.',
                'logo_initials'          => 'NC',
                'theme_primary'          => '#003B95',
                'theme_accent'           => '#FF7A00',
                'plan_tier'              => 'pro',
                'billing_cycle'          => 'monthly',
                'plan_price'             => 2999.00,
                'status'                 => 'active',
                'subscription_status'    => 'active',
                'can_analytics'          => true,
                'can_video'              => true,
                'can_custom_domain'      => true,
                'can_unlimited_products' => true,
                'can_multi_staff'        => true,
                'can_zero_fees'          => true,
                'owner_name'             => 'Aarav Nair',
                'owner_email'            => 'seller@nordiccraft.com',
                'contact_email'          => 'seller@nordiccraft.com',
                'password_hash'          => $sellerPass,
                'phone'                  => '+91 98450 11223',
                'whatsapp'               => '+91 98450 11223',
                'location'               => 'Bengaluru, India',
                'shipping_note'          => 'Free shipping over ₹999',
                'return_policy'          => '7-day easy returns',
                'response_time'          => 'Replies within 1 hr',
            ]
        );

        if (Product::where('vendor_id', $nordic->id)->count() === 0) {
            Product::create([
                'vendor_id'   => $nordic->id,
                'name'        => 'Matte Stoneware Vase',
                'category'    => 'Ceramics',
                'price'       => 1499.00,
                'stock'       => 24,
                'rating'      => 4.9,
                'reviews'     => 18,
                'badge'       => 'Bestseller',
                'badge_type'  => 'accent',
                'image_path'  => 'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?auto=format&fit=crop&w=800&q=80',
                'description' => 'Wheel-thrown matte stoneware vase finished in warm Nordic chalk glaze.',
                'is_featured' => true,
                'is_active'   => true,
            ]);
            Product::create([
                'vendor_id'   => $nordic->id,
                'name'        => 'Oak & Brass Desk Lamp',
                'category'    => 'Lighting',
                'price'       => 3299.00,
                'stock'       => 12,
                'rating'      => 4.8,
                'reviews'     => 11,
                'badge'       => 'New',
                'badge_type'  => 'primary',
                'image_path'  => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=800&q=80',
                'description' => 'Solid white oak base paired with brushed brass shade and warm LED bulb.',
                'is_featured' => true,
                'is_active'   => true,
            ]);
        }

        $crimson = Vendor::firstOrCreate(
            ['subdomain' => 'crimsonwear'],
            [
                'name'                   => 'Crimson Street Studio',
                'business_type'          => 'Apparel & Streetwear',
                'tagline'                => 'Everyday essentials & heavyweight cotton drops.',
                'bio'                    => 'Independent Indian streetwear label crafting heavyweight tees, hoodies, and caps.',
                'logo_initials'          => 'CS',
                'theme_primary'          => '#991B1B',
                'theme_accent'           => '#F59E0B',
                'plan_tier'              => 'growth',
                'billing_cycle'          => 'monthly',
                'plan_price'             => 1499.00,
                'status'                 => 'active',
                'subscription_status'    => 'active',
                'can_analytics'          => true,
                'can_video'              => true,
                'can_custom_domain'      => true,
                'can_unlimited_products' => false,
                'can_multi_staff'        => true,
                'can_zero_fees'          => true,
                'owner_name'             => 'Rhea Kapoor',
                'owner_email'            => 'seller@crimsonwear.com',
                'contact_email'          => 'seller@crimsonwear.com',
                'password_hash'          => $sellerPass,
                'phone'                  => '+91 98201 44556',
                'whatsapp'               => '+91 98201 44556',
                'location'               => 'Mumbai, India',
                'shipping_note'          => 'Express dispatch in 24 hrs',
                'return_policy'          => '7-day size exchange',
                'response_time'          => 'Replies within 30 min',
            ]
        );

        if (Product::where('vendor_id', $crimson->id)->count() === 0) {
            Product::create([
                'vendor_id'   => $crimson->id,
                'name'        => 'Heavyweight Oversized Tee',
                'category'    => 'T-Shirts',
                'price'       => 1199.00,
                'stock'       => 40,
                'rating'      => 4.9,
                'reviews'     => 27,
                'badge'       => 'Drop',
                'badge_type'  => 'accent',
                'image_path'  => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=80',
                'description' => '260 GSM combed cotton oversized t-shirt with structured rib collar.',
                'is_featured' => true,
                'is_active'   => true,
            ]);
        }

        // 4. Demo Master Reseller (reseller@apexdigital.in / reseller123)
        $apex = Reseller::firstOrCreate(
            ['email' => 'reseller@apexdigital.in'],
            [
                'reseller_code'       => 'KRT-RS-1001',
                'level_type'          => 'master',
                'name'                => 'Rohan Verma',
                'business_name'       => 'Apex Digital Commerce',
                'password_hash'       => Hash::make('reseller123'),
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

        if (ResellerCustomer::where('reseller_id', $apex->id)->count() === 0) {
            ResellerCustomer::create([
                'reseller_id'            => $apex->id,
                'customer_name'          => 'Priya Menon',
                'business_name'          => 'Loom & Leaf Studio',
                'email'                  => 'priya@loomandleaf.in',
                'phone'                  => '+91 98450 33221',
                'domain_name'            => 'loomandleaf.in',
                'plan_key'               => 'essential',
                'billing_cycle'          => 'monthly',
                'base_price'             => 1499.00,
                'selling_price'          => 1799.00,
                'kartiora_share'         => 899.40,
                'reseller_base_share'    => 599.60,
                'reseller_markup'        => 300.00,
                'reseller_total_earning' => 899.60,
                'gst_amount'             => 323.82,
                'total_charged'          => 2122.82,
                'status'                 => 'active',
                'starts_at'              => date('Y-m-d'),
                'expires_at'             => date('Y-m-d', strtotime('+1 month')),
            ]);
        }
    }
}
