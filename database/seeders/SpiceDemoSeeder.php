<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SpiceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $vendor = Vendor::updateOrCreate(
            ['subdomain' => 'malabarspices'],
            [
                'name'                  => 'Malabar Spice House',
                'business_type'         => 'Organic Spices & Masalas',
                'tagline'               => 'Single-origin, farm-direct Kerala & Kashmiri spices — stone-ground in small batches.',
                'bio'                   => 'Malabar Spice House partners directly with heirloom spice farms across Wayanad, Idukki, Alleppey, and Pampore. Every batch is lab-tested for essential oil content, zero adulterants, and peak aroma.',
                'logo_initials'         => 'MS',
                'logo_path'             => 'assets/images/malabar-spice-logo.svg',
                'banner_path'           => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=1600&q=85',
                'theme_primary'         => '#1B4D3E',
                'theme_accent'          => '#D97706',
                'ui_theme'              => 'harvest',
                'theme_id'              => null,
                'plan_tier'             => 'pro',
                'billing_cycle'         => 'yearly',
                'plan_price'            => 2499,
                'can_analytics'         => true,
                'can_video'             => true,
                'can_custom_domain'     => true,
                'can_unlimited_products'=> true,
                'can_multi_staff'       => true,
                'can_zero_fees'         => true,
                'contact_email'         => 'seller@malabarspices.com',
                'owner_email'           => 'seller@malabarspices.com',
                'password_hash'         => Hash::make('password123'),
                'phone'                 => '+91 98470 55123',
                'whatsapp'              => '+91 98470 55123',
                'location'              => 'Kochi, Kerala',
                'address'               => '14/22 Spice Exchange Road, Mattancherry, Kochi, Kerala 682002',
                'shipping_note'         => 'Free express shipping on orders over ₹799 · Freshly packed in airtight UV jars',
                'return_policy'         => '7-day freshness guarantee & easy replacement',
                'response_time'         => 'Replies within 30 mins',
                'rating'                => 4.9,
                'reviews_count'         => 184,
                'status'                => 'active',
            ]
        );

        // Categories with images
        $cats = [
            ['name' => 'Whole Spices',     'description' => 'Sun-dried, hand-sorted whole peppercorns, cardamom pods, cloves & cinnamon.', 'sort_order' => 1, 'image_path' => 'https://images.unsplash.com/photo-1599909533681-74dc4c5d2c5e?w=600&q=80'],
            ['name' => 'Ground Masalas',   'description' => 'Cold-ground single-origin turmeric, Byadgi chilli & coriander powders.',       'sort_order' => 2, 'image_path' => 'https://images.unsplash.com/photo-1615485500704-8e990f9900f7?w=600&q=80'],
            ['name' => 'Signature Blends', 'description' => 'Slow-roasted heirloom spice blends crafted in small batches.',               'sort_order' => 3, 'image_path' => 'https://images.unsplash.com/photo-1532336414038-cf19250c5757?w=600&q=80'],
            ['name' => 'Exotic & Saffron', 'description' => 'GI-tagged Kashmir Mongra saffron and rare culinary botanicals.',             'sort_order' => 4, 'image_path' => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=600&q=80'],
        ];
        foreach ($cats as $c) {
            VendorCategory::updateOrCreate(
                ['vendor_id' => $vendor->id, 'name' => $c['name']],
                ['description' => $c['description'], 'sort_order' => $c['sort_order'], 'image_path' => $c['image_path']]
            );
        }

        // Products with full nutritional values, culinary notes & FAQs
        $products = [
            [
                'name'           => 'Tellicherry Garbled Black Pepper (TGSEB)',
                'category'       => 'Whole Spices',
                'price'          => 349,
                'original_price' => 440,
                'stock'          => 64,
                'rating'         => 4.9,
                'reviews'        => 62,
                'badge'          => 'Bestseller',
                'badge_type'     => 'primary',
                'is_featured'    => true,
                'is_new_arrival' => false,
                'image_path'     => 'https://images.unsplash.com/photo-1599909533681-74dc4c5d2c5e?w=800&q=80',
                'description'    => 'Extra-bold 4.75mm+ Tellicherry peppercorns harvested late on the vine in Wayanad for maximum piperine (5.2%+) and warm citrusy heat.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['100g Jar', '250g Pouch', '500g Value Pack']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 251 kcal | Protein: 10.4 g | Carbohydrates: 64.0 g | Dietary Fiber: 25.3 g | Total Fat: 3.3 g | Piperine: 5.2% | Iron: 9.7 mg (54% DV) | Manganese: 12.8 mg | Vitamin K: 163.7 mcg | Calcium: 443 mg | Potassium: 1329 mg."],
                    ['title' => 'Origin & Quality Standards', 'content' => "Single-estate Wayanad, Kerala. Sun-dried on bamboo mats, triple-cleaned, non-irradiated, and lab-tested for volatile oil content (3.8%+)."],
                    ['title' => 'Culinary Uses & Pairing', 'content' => "Crack fresh over steaks, rasam, eggs, carbonara, roasted vegetables, and immunity-boosting turmeric milk (haldi doodh) to boost curcumin absorption by 2000%."],
                ],
                'faqs' => [
                    ['q' => 'What does TGSEB grade mean?', 'a' => 'Tellicherry Garbled Special Extra Bold — the largest, most aromatic 10% of the harvest (4.75mm+ diameter).'],
                    ['q' => 'How should I store whole peppercorns?', 'a' => 'Keep in an airtight glass jar away from direct sunlight. Whole peppercorns retain peak aroma for up to 24 months.'],
                ],
            ],
            [
                'name'           => 'Idukki Green Cardamom (8mm Bold Pods)',
                'category'       => 'Whole Spices',
                'price'          => 499,
                'original_price' => 620,
                'stock'          => 42,
                'rating'         => 4.9,
                'reviews'        => 48,
                'badge'          => 'Farm Direct',
                'badge_type'     => 'success',
                'is_featured'    => true,
                'is_new_arrival' => true,
                'image_path'     => 'https://images.unsplash.com/photo-1615485290382-441e4d049cb5?w=800&q=80',
                'description'    => 'Plump, vibrant green 8mm+ cardamom pods from the misty hills of Idukki, bursting with sweet eucalyptus-mint essential oils.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['50g Tin', '100g Jar', '250g Pack']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 311 kcal | Protein: 10.8 g | Carbohydrates: 68.5 g | Dietary Fiber: 28.0 g | Total Fat: 6.7 g | Essential Oil: 7.4% | Iron: 14.0 mg | Manganese: 28.0 mg | Calcium: 383 mg | Magnesium: 229 mg | Potassium: 1119 mg."],
                    ['title' => 'Health & Digestive Benefits', 'content' => "Rich in cineole and terpinyl acetate antioxidants. Traditionally used as a natural mouth freshener and post-meal digestive aid."],
                    ['title' => 'Best Recipes', 'content' => "Crush 2 pods for masala chai, kheer, Hyderabadi biryani, Swedish cardamom buns, or spiced Arabic coffee."],
                ],
                'faqs' => [
                    ['q' => 'Are these artificially colored green?', 'a' => 'Never. Our pods are shade-cured at low temperatures to naturally preserve their bright emerald husk.'],
                    ['q' => 'Should I crush the whole pod or just the seeds?', 'a' => 'Lightly bruise the pod to release seeds for chai/curries, or grind the black seeds fresh for desserts.'],
                ],
            ],
            [
                'name'           => 'Alleppey High-Curcumin Turmeric Powder',
                'category'       => 'Ground Masalas',
                'price'          => 229,
                'original_price' => 290,
                'stock'          => 95,
                'rating'         => 4.8,
                'reviews'        => 74,
                'badge'          => '5.5% Curcumin',
                'badge_type'     => 'warning',
                'is_featured'    => true,
                'is_new_arrival' => false,
                'image_path'     => 'https://images.unsplash.com/photo-1615485500704-8e990f9900f7?w=800&q=80',
                'description'    => 'Deep burnt-orange Alleppey finger turmeric cold-ground at under 35°C to lock in 5.5%+ natural curcumin — nearly double regular supermarket haldi.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['200g Jar', '500g Pouch', '1kg Chef Pack']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 312 kcal | Protein: 9.7 g | Carbohydrates: 67.1 g | Dietary Fiber: 22.7 g | Total Fat: 3.2 g | Natural Curcumin: 5.5%–6.2% | Iron: 55.0 mg | Potassium: 2080 mg | Vitamin B6: 1.8 mg | Manganese: 19.8 mg."],
                    ['title' => 'Lab-Tested Purity', 'content' => "Zero lead chromate, zero starch fillers, zero artificial yellow dye. Cold-milled in small weekly batches."],
                    ['title' => 'Golden Milk & Daily Use', 'content' => "Use 1/2 tsp with a pinch of Tellicherry black pepper in warm milk, dals, tadkas, and marinades."],
                ],
                'faqs' => [
                    ['q' => 'Why is Alleppey turmeric darker than regular turmeric?', 'a' => 'Higher natural curcumin concentration (5.5%+ vs 2% in ordinary turmeric) gives it a rich deep-orange hue.'],
                    ['q' => 'Is it lab-tested for heavy metals?', 'a' => 'Yes, every harvest lot is independently tested for lead, arsenic, and pesticide residues.'],
                ],
            ],
            [
                'name'           => 'Kashmir Mongra Saffron Strands (Grade A++)',
                'category'       => 'Exotic & Saffron',
                'price'          => 899,
                'original_price' => 1150,
                'stock'          => 28,
                'rating'         => 5.0,
                'reviews'        => 39,
                'badge'          => 'GI Tagged',
                'badge_type'     => 'primary',
                'is_featured'    => true,
                'is_new_arrival' => true,
                'image_path'     => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=800&q=80',
                'description'    => 'Pure deep-crimson Pampore Mongra stigmas — all-red threads with zero yellow style, ISO 3632 Category I certified (Crocin > 240).',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['1g Glass Vial', '2g Gift Box', '5g Reserve']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 310 kcal | Protein: 11.4 g | Carbohydrates: 65.4 g | Dietary Fiber: 3.9 g | Total Fat: 5.9 g | Crocin (Color): >240 | Safranal (Aroma): 35–42 | Vitamin C: 80.8 mg | Manganese: 28.4 mg | Iron: 11.1 mg | Potassium: 1724 mg."],
                    ['title' => 'How to Bloom Saffron', 'content' => "Steep 4–5 strands in 2 tbsp warm milk or water for 15 minutes until it turns luminous golden-amber before adding to kheer, biryani, or kahwa."],
                ],
                'faqs' => [
                    ['q' => 'How can I verify purity at home?', 'a' => 'Drop 2 strands in warm water: pure Mongra slowly releases a golden-yellow hue while the strands remain crimson red (never turning white).'],
                ],
            ],
            [
                'name'           => 'Byadgi Red Chilli Powder (Low Heat, Deep Red)',
                'category'       => 'Ground Masalas',
                'price'          => 259,
                'original_price' => 320,
                'stock'          => 78,
                'rating'         => 4.8,
                'reviews'        => 51,
                'badge'          => 'Natural Color',
                'badge_type'     => 'danger',
                'is_featured'    => false,
                'is_new_arrival' => false,
                'image_path'     => 'https://images.unsplash.com/photo-1588252303782-cb80119abd6d?w=800&q=80',
                'description'    => 'Sun-dried Karnataka Byadgi chillies stem-removed and stone-ground for a rich ruby-red gravy color with mild, smoky warmth (15,000 SHU).',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['200g Jar', '500g Pouch']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 282 kcal | Protein: 13.5 g | Carbohydrates: 49.7 g | Dietary Fiber: 34.8 g | Total Fat: 14.3 g | Vitamin A: 29,650 IU | Vitamin C: 76.4 mg | Iron: 17.3 mg | Potassium: 1950 mg | ASTA Color Value: 150+."],
                    ['title' => 'Ideal Dishes', 'content' => "Perfect for butter chicken, pav bhaji, tandoori marinades, sambar, and Mangalorean ghee roast without overpowering spice heat."],
                ],
                'faqs' => [
                    ['q' => 'How spicy is Byadgi chilli?', 'a' => 'Mild-to-medium (around 15,000 SHU), prized mainly for its deep natural crimson color and sweet smoky aroma.'],
                ],
            ],
            [
                'name'           => 'Royal 14-Spice Slow-Roasted Garam Masala',
                'category'       => 'Signature Blends',
                'price'          => 289,
                'original_price' => 360,
                'stock'          => 53,
                'rating'         => 4.9,
                'reviews'        => 44,
                'badge'          => 'Chef Blend',
                'badge_type'     => 'primary',
                'is_featured'    => true,
                'is_new_arrival' => false,
                'image_path'     => 'https://images.unsplash.com/photo-1532336414038-cf19250c5757?w=800&q=80',
                'description'    => 'Small-batch blend of 14 whole spices — green & black cardamom, Malabar cloves, mace, nutmeg, star anise, bay leaf, shahi jeera, and cinnamon.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['100g Jar', '250g Pouch']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 379 kcal | Protein: 12.1 g | Carbohydrates: 58.2 g | Dietary Fiber: 26.4 g | Total Fat: 15.1 g | Iron: 31.2 mg | Calcium: 612 mg | Magnesium: 248 mg | Zero added salt, zero MSG."],
                    ['title' => 'Usage Tip', 'content' => "Add 1/2 tsp during the final 2 minutes of cooking so the delicate roasted aromatics stay bright and fragrant."],
                ],
                'faqs' => [
                    ['q' => 'Does this contain coriander filler?', 'a' => 'No! Unlike commercial blends that use 60% coriander, our Royal Garam Masala is 100% pure warming aromatics.'],
                ],
            ],
            [
                'name'           => 'Malabar Hand-Picked Whole Cloves',
                'category'       => 'Whole Spices',
                'price'          => 319,
                'original_price' => 395,
                'stock'          => 60,
                'rating'         => 4.8,
                'reviews'        => 29,
                'badge'          => 'High Oil',
                'badge_type'     => 'success',
                'is_featured'    => false,
                'is_new_arrival' => true,
                'image_path'     => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=800&q=80',
                'description'    => 'Unbroken, oil-rich reddish-brown clove buds from Kanyakumari & Malabar hills with 16%+ eugenol essential oil.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['100g Jar', '250g Pouch']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 274 kcal | Protein: 6.0 g | Carbohydrates: 65.5 g | Dietary Fiber: 33.9 g | Total Fat: 13.0 g | Eugenol Oil: 16.2% | Manganese: 60.1 mg | Vitamin K: 141.8 mcg | Calcium: 632 mg | Iron: 11.8 mg."],
                    ['title' => 'Float Test Guarantee', 'content' => "Drop a clove in water — oil-rich Malabar cloves float vertically or sink, proving the essential oils have never been extracted."],
                ],
                'faqs' => [
                    ['q' => 'Have the essential oils been extracted?', 'a' => 'Never. Every bud is whole, plump, and passes the water float test.'],
                ],
            ],
            [
                'name'           => 'Ceylon True Cinnamon Quills (Alba Grade)',
                'category'       => 'Whole Spices',
                'price'          => 379,
                'original_price' => 460,
                'stock'          => 47,
                'rating'         => 4.9,
                'reviews'        => 36,
                'badge'          => 'Ultra-Low Coumarin',
                'badge_type'     => 'success',
                'is_featured'    => false,
                'is_new_arrival' => true,
                'image_path'     => 'https://images.unsplash.com/photo-1509358271058-acd22cc93898?w=800&q=80',
                'description'    => 'Delicate, multi-layered paper-thin True Cinnamon (Cinnamomum verum) quills — naturally sweet, floral, and safe for daily wellness use.',
                'options_json'   => json_encode([['name' => 'Pack Size', 'values' => ['100g Tube', '250g Pack']]]),
                'detail_sections'=> [
                    ['title' => 'Nutritional Profile (per 100g)', 'content' => "Energy: 247 kcal | Protein: 4.0 g | Carbohydrates: 80.6 g | Dietary Fiber: 53.1 g | Total Fat: 1.2 g | Coumarin: <0.004% (Ultra-Low) | Calcium: 1002 mg | Iron: 8.3 mg | Manganese: 17.5 mg."],
                    ['title' => 'True Cinnamon vs Cassia', 'content' => "Unlike thick, hard Cassia bark, Ceylon Alba quills crumble easily by hand and contain 250x less coumarin, making them ideal for daily tea, oatmeal, and smoothies."],
                ],
                'faqs' => [
                    ['q' => 'Can I consume Ceylon cinnamon daily?', 'a' => 'Yes! True Ceylon cinnamon has trace coumarin (<0.004%), making it safe for everyday wellness routines.'],
                ],
            ],
        ];

        $brochureSet = [
            'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=1200&q=80',
            'https://images.unsplash.com/photo-1532336414038-cf19250c5757?w=1200&q=80',
        ];
        $defaultExtraFaqs = [
            ['q' => 'Are your spices 100% pure and lab-tested?', 'a' => 'Yes. Every harvest lot is independently tested for essential oil percentage, moisture, and zero artificial colors, fillers, or heavy metals.'],
            ['q' => 'How fast do you ship across India?', 'a' => 'Orders are freshly packed in airtight UV-protected jars and dispatched within 24 hours, reaching most Indian pin codes in 2–4 business days.'],
            ['q' => 'What is the shelf life and storage advice?', 'a' => 'Best before 18–24 months from harvest. Store in a cool, dry place away from stove steam and direct sunlight.'],
        ];

        foreach ($products as $pData) {
            $pData['badge_type'] = in_array($pData['badge_type'] ?? '', ['danger', 'warning'], true) ? 'sale' : 'dark';
            $pData['brochure_images'] = json_encode($brochureSet);
            $mergedFaqs = array_merge($pData['faqs'] ?? [], $defaultExtraFaqs);
            $pData['faqs'] = json_encode($mergedFaqs);
            if (is_array($pData['detail_sections'] ?? null)) {
                $pData['detail_sections'] = json_encode($pData['detail_sections']);
            }
            $product = Product::updateOrCreate(
                ['vendor_id' => $vendor->id, 'name' => $pData['name']],
                array_merge($pData, ['vendor_id' => $vendor->id, 'is_active' => true])
            );

            if (ProductReview::where('product_id', $product->id)->count() === 0) {
                ProductReview::create([
                    'product_id'    => $product->id,
                    'reviewer_name' => 'Meera Nair',
                    'rating'        => 5,
                    'comment'       => 'Incredible aroma as soon as you open the jar. Far fresher than anything from the supermarket!',
                ]);
            }
        }

        if (VendorReview::where('vendor_id', $vendor->id)->count() === 0) {
            VendorReview::create([
                'vendor_id'     => $vendor->id,
                'reviewer_name' => 'Arjun Menon',
                'rating'        => 5,
                'comment'       => 'Authentic Kerala spices with full lab & nutrition transparency. Packed beautifully and delivered in 2 days.',
            ]);
            VendorReview::create([
                'vendor_id'     => $vendor->id,
                'reviewer_name' => 'Priya Sharma',
                'rating'        => 5,
                'comment'       => 'The Alleppey turmeric and Idukki cardamom completely transformed my daily chai and curries.',
            ]);
        }

        // Demo Buyer Account
        Buyer::updateOrCreate(
            ['email' => 'buyer@malabarspices.com'],
            [
                'name'          => 'Meera Nair',
                'phone'         => '+91 98470 11223',
                'password_hash' => Hash::make('password123'),
            ]
        );
    }
}
