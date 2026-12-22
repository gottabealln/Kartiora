<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Services\ThemeEditorSettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ShowcaseDemoStoreSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = Vendor::updateOrCreate(
            ['subdomain' => 'aurelialiving'],
            [
                'name'                   => 'Aurelia Living',
                'logo_initials'          => 'AL',
                'business_type'          => 'Home & Lifestyle Brand',
                'tagline'                => 'Modern Home, Lighting & Artisanal Living Essentials',
                'bio'                    => 'Aurelia Living curates handcrafted lighting, sculptural ceramics, ergonomic workspace pieces, and timeless tableware — designed for calm, modern Indian homes.',
                'owner_name'             => 'Meera Nair',
                'owner_email'            => 'demo@aurelialiving.com',
                'contact_email'          => 'care@aurelialiving.com',
                'password_hash'          => Hash::make('demo1234'),
                'phone'                  => '+91 98470 55123',
                'whatsapp'               => '+91 98470 55123',
                'address'                => '42 Indiranagar 100 Feet Road, Bengaluru, Karnataka 560038',
                'location'               => 'Bengaluru, India',
                'business_hours'         => 'Mon – Sat, 10:00 AM – 8:00 PM',
                'instagram'              => '@aurelialiving.in',
                'shipping_note'          => 'Free express delivery across India on orders above ₹1,499. Dispatched within 24 hours.',
                'return_policy'          => '14-day hassle-free returns and instant replacements on damaged items.',
                'response_time'          => 'Usually replies within 15 minutes',
                'logo_path'              => '/assets/images/aurelia-logo.svg',
                'theme_primary'          => '#1F4E43',
                'theme_accent'           => '#C87D4B',
                'ui_theme'               => 'editorial',
                'theme_id'               => null,
                'plan_tier'              => 'pro',
                'billing_cycle'          => 'yearly',
                'plan_price'             => 2999,
                'status'                 => 'active',
                'rating'                 => 4.9,
                'reviews_count'          => 4,
                'banner_path'            => 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1600&q=80',
                'footer_config'          => json_encode([
                    'phone'      => '+91 98470 55123',
                    'email'      => 'care@aurelialiving.com',
                    'instagram'  => 'https://instagram.com/aurelialiving.in',
                    'facebook'   => 'https://facebook.com/aurelialiving',
                    'col1_title' => 'Account',
                    'col2_title' => 'Quick Links',
                    'copyright'  => '© 2026, AURELIA LIVING. All rights reserved',
                ]),
            ]
        );

        $products = [
            [
                'name'           => 'Solis Fluted Brass Table Lamp',
                'category'       => 'Lighting',
                'price'          => 3499,
                'original_price' => 4499,
                'stock'          => 24,
                'rating'         => 4.9,
                'reviews'        => 68,
                'badge'          => 'Best Seller',
                'badge_type'     => 'dark',
                'is_featured'    => 1,
                'is_new_arrival' => 0,
                'image_path'     => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Warm ambient bedside and living-room lamp with brushed antique brass base and pleated linen shade. Includes warm-white LED bulb.',
            ],
            [
                'name'           => 'Nordic Arc Matte Floor Lamp',
                'category'       => 'Lighting',
                'price'          => 5999,
                'original_price' => 7499,
                'stock'          => 12,
                'rating'         => 4.8,
                'reviews'        => 41,
                'badge'          => '20% Off',
                'badge_type'     => 'sale',
                'is_featured'    => 1,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Minimalist arching floor lamp in matte charcoal finish with heavy marble base for reading corners and lounges.',
            ],
            [
                'name'           => 'Halo Glass Pendant Light',
                'category'       => 'Lighting',
                'price'          => 2899,
                'original_price' => 3599,
                'stock'          => 18,
                'rating'         => 4.7,
                'reviews'        => 29,
                'badge'          => 'New',
                'badge_type'     => 'accent',
                'is_featured'    => 0,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1540932239986-30128078f3c5?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Hand-blown opal glass pendant light with adjustable braided cord — ideal above dining tables and kitchen islands.',
            ],
            [
                'name'           => 'Kanso Handcrafted Ceramic Vase Set',
                'category'       => 'Home Decor',
                'price'          => 1899,
                'original_price' => 2499,
                'stock'          => 36,
                'rating'         => 4.9,
                'reviews'        => 94,
                'badge'          => 'Best Seller',
                'badge_type'     => 'dark',
                'is_featured'    => 1,
                'is_new_arrival' => 0,
                'image_path'     => 'https://images.unsplash.com/photo-1612196808214-b8e1d6145a8c?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Set of 2 matte stoneware vases in warm sandstone glaze. Waterproof interior suitable for fresh stems or dried pampas.',
            ],
            [
                'name'           => 'Woven Linen Throw Blanket — Oat',
                'category'       => 'Home Decor',
                'price'          => 2199,
                'original_price' => 2799,
                'stock'          => 30,
                'rating'         => 4.8,
                'reviews'        => 53,
                'badge'          => 'Top Rated',
                'badge_type'     => 'dark',
                'is_featured'    => 1,
                'is_new_arrival' => 0,
                'image_path'     => 'https://images.unsplash.com/photo-1580301762395-21ce84d00bc6?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Breathable 100% handloom cotton-linen waffle throw with hand-knotted tassels. Softens with every wash.',
            ],
            [
                'name'           => 'Amber Cedarwood Soy Candle (280g)',
                'category'       => 'Home Decor',
                'price'          => 899,
                'original_price' => 1199,
                'stock'          => 60,
                'rating'         => 4.9,
                'reviews'        => 112,
                'badge'          => 'Gift Pick',
                'badge_type'     => 'accent',
                'is_featured'    => 0,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1602874801007-bd458bb1b8b6?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Small-batch hand-poured soy wax candle with notes of Atlas cedar, warm amber, and crushed cardamom. 55-hour burn time.',
            ],
            [
                'name'           => 'Walnut Ergonomic Desk Shelf',
                'category'       => 'Workspace',
                'price'          => 4299,
                'original_price' => 5299,
                'stock'          => 15,
                'rating'         => 4.9,
                'reviews'        => 47,
                'badge'          => 'Best Seller',
                'badge_type'     => 'dark',
                'is_featured'    => 1,
                'is_new_arrival' => 0,
                'image_path'     => 'https://images.unsplash.com/photo-1593062096033-9a26b09da705?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Solid American walnut monitor riser with hidden aluminum storage tray for keyboards, notebooks, and cables.',
            ],
            [
                'name'           => 'Merino Wool Felt Desk Mat',
                'category'       => 'Workspace',
                'price'          => 1299,
                'original_price' => 1699,
                'stock'          => 45,
                'rating'         => 4.7,
                'reviews'        => 38,
                'badge'          => 'New',
                'badge_type'     => 'accent',
                'is_featured'    => 0,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Anti-slip charcoal wool felt desk pad (90×40 cm) that cushions wrists and defines a clean, clutter-free workspace.',
            ],
            [
                'name'           => 'Brass & Leather Valet Catchall Tray',
                'category'       => 'Workspace',
                'price'          => 1499,
                'original_price' => 1899,
                'stock'          => 28,
                'rating'         => 4.8,
                'reviews'        => 24,
                'badge'          => 'Limited',
                'badge_type'     => 'sale',
                'is_featured'    => 0,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Vegetable-tanned full-grain leather organizer tray with solid brass snaps for keys, watches, and AirPods.',
            ],
            [
                'name'           => 'Artisan Speckled Dinnerware Set (12 Pc)',
                'category'       => 'Tableware',
                'price'          => 4999,
                'original_price' => 6499,
                'stock'          => 19,
                'rating'         => 4.9,
                'reviews'        => 76,
                'badge'          => 'Best Seller',
                'badge_type'     => 'dark',
                'is_featured'    => 1,
                'is_new_arrival' => 0,
                'image_path'     => 'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Microwave and dishwasher-safe glazed stoneware set: 4 dinner plates, 4 side plates, and 4 cereal bowls.',
            ],
            [
                'name'           => 'Handcrafted Pour-Over Coffee Carafe',
                'category'       => 'Tableware',
                'price'          => 1699,
                'original_price' => 2199,
                'stock'          => 33,
                'rating'         => 4.8,
                'reviews'        => 61,
                'badge'          => 'New',
                'badge_type'     => 'accent',
                'is_featured'    => 0,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Borosilicate glass 600ml pour-over coffee server with removable teakwood collar and stainless steel dripper.',
            ],
            [
                'name'           => 'Fluted Espresso & Matcha Cup Duo',
                'category'       => 'Tableware',
                'price'          => 999,
                'original_price' => 1299,
                'stock'          => 50,
                'rating'         => 4.9,
                'reviews'        => 44,
                'badge'          => '23% Off',
                'badge_type'     => 'sale',
                'is_featured'    => 1,
                'is_new_arrival' => 1,
                'image_path'     => 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?auto=format&fit=crop&w=900&q=80',
                'description'    => 'Set of 2 double-walled fluted ceramic cups crafted for morning espresso, cortados, or ceremonial matcha.',
            ],
        ];

        foreach ($products as $p) {
            Product::updateOrCreate(
                ['vendor_id' => $vendor->id, 'name' => $p['name']],
                array_merge($p, ['vendor_id' => $vendor->id, 'is_active' => 1])
            );
        }

        $reviews = [
            ['reviewer_name' => 'Ananya Menon', 'rating' => 5, 'comment' => 'The brass table lamp arrived in 2 days with zero plastic packaging. Looks straight out of a design magazine!'],
            ['reviewer_name' => 'Rohan Kulkarni', 'rating' => 5, 'comment' => 'Ordered the walnut desk shelf and felt mat — completely transformed my home office setup.'],
            ['reviewer_name' => 'Divya Krishnan', 'rating' => 5, 'comment' => 'The speckled stoneware dinnerware feels hefty and luxurious. Already ordering a second set as a housewarming gift.'],
            ['reviewer_name' => 'Siddharth Varma', 'rating' => 4, 'comment' => 'Super smooth WhatsApp updates and fast delivery to Kochi. Great quality across the board.'],
        ];

        foreach ($reviews as $rev) {
            VendorReview::firstOrCreate(
                ['vendor_id' => $vendor->id, 'reviewer_name' => $rev['reviewer_name']],
                ['rating' => $rev['rating'], 'comment' => $rev['comment']]
            );
        }

        // Publish rich Storefront Editor settings for Editorial theme so the live demo looks bespoke
        $prodArr = Product::where('vendor_id', $vendor->id)->where('is_active', 1)->get()->toArray();
        $state = ThemeEditorSettingsService::getThemeState($vendor, 'editorial', $prodArr);
        $draft = $state['draft'];
        $draft['announcement']['enabled'] = true;
        $draft['announcement']['text']    = 'Festive Home Edit · Free Express Shipping above ₹1,499 · 14-Day Easy Returns';
        $draft['hero']['slides'] = [
            [
                'image'      => 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1600&q=80',
                'eyebrow'    => 'AURELIA LIVING · BENGALURU',
                'headline'   => 'CALM, CRAFTED LIVING.',
                'subtext'    => 'Handcrafted lighting, sculptural ceramics & timeless home essentials delivered nationwide.',
                'cta_label'  => 'Shop Collection →',
                'cta_url'    => '#store-products-anchor',
            ],
            [
                'image'      => 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1600&q=80',
                'eyebrow'    => 'NEW SEASON EDIT',
                'headline'   => 'ELEVATE YOUR WORKSPACE.',
                'subtext'    => 'Solid walnut desk shelves, merino wool mats & warm brass lighting.',
                'cta_label'  => 'Explore Workspace →',
                'cta_url'    => '#store-products-anchor',
            ],
        ];
        $draft['footer']['about_text'] = 'Handcrafted lighting, ceramics & modern home essentials — designed in Bengaluru, shipped across India.';

        ThemeEditorSettingsService::publish($vendor, 'editorial', $draft, 'Flagship Demo Store Publish', $prodArr, $vendor->id);
    }
}
