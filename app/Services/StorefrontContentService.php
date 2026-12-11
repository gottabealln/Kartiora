<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StorefrontContent;
use App\Models\StorefrontContentVersion;
use App\Models\Vendor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StorefrontContentService
{
    public const CACHE_TTL_SECONDS = 600;
    public const MAX_VERSIONS      = 10;

    public const DEFAULT_SECTION_ORDER = [
        'hero',
        'categories',
        'products',
        'promo',
        'trust',
        'reviews',
        'footer',
    ];

    /**
     * Cache key for a vendor's published storefront content.
     */
    public static function cacheKey(int $vendorId): string
    {
        return "storefront_content_pub_{$vendorId}";
    }

    /**
     * Invalidate cached published storefront content for a vendor.
     */
    public static function clearCache(int $vendorId): void
    {
        Cache::forget(self::cacheKey($vendorId));
    }

    /**
     * Generate sensible, backward-compatible defaults from existing vendor + products data.
     */
    public static function defaultsForVendor(array $vendor, array $products = []): array
    {
        $storeName = trim((string) ($vendor['name'] ?? 'Store'));
        $location  = trim((string) ($vendor['location'] ?? ''));
        $tagline   = trim((string) ($vendor['tagline'] ?? ''));
        $bannerUrl = !empty($vendor['banner_path'])
            ? assetUrl((string) $vendor['banner_path'])
            : 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1400&q=85';

        $shippingNote = trim((string) ($vendor['shipping_note'] ?? 'Free shipping over ₹999'));
        $returnPolicy = trim((string) ($vendor['return_policy'] ?? '14-day hassle-free returns'));
        $announcementText = $shippingNote . ($returnPolicy !== '' ? ' · ' . $returnPolicy : '');

        // Extract distinct categories with first product image fallback
        $catItems = [];
        $seenCats = [];
        foreach ($products as $p) {
            $cat = trim((string) ($p['category'] ?? ''));
            if ($cat === '' || isset($seenCats[$cat])) {
                continue;
            }
            $seenCats[$cat] = true;
            $catItems[] = [
                'name'    => $cat,
                'enabled' => true,
                'image'   => !empty($p['image_path']) ? assetUrl((string) $p['image_path']) : '',
                'alt'     => $cat,
            ];
        }

        // First discounted product or first product for promo block fallback
        $dealProduct = null;
        foreach ($products as $p) {
            if (!empty($p['original_price']) && (float) $p['original_price'] > (float) ($p['price'] ?? 0)) {
                $dealProduct = $p;
                break;
            }
        }
        if (!$dealProduct && !empty($products)) {
            $dealProduct = $products[0];
        }

        $storeEmail = trim((string) (($vendor['contact_email'] ?? '') ?: ($vendor['owner_email'] ?? '')));
        $storePhone = trim((string) (($vendor['whatsapp'] ?? '') ?: ($vendor['phone'] ?? '')));
        $storeAddr  = trim((string) (($vendor['address'] ?? '') ?: $location));
        $storeSlug  = urlencode((string) ($vendor['subdomain'] ?? ''));

        // Build default hero slides: Slide 1 = Brand Banner, Slides 2-3 = Products on Offer
        $defaultSlides = [
            [
                'id'          => 'slide-1',
                'eyebrow'     => strtoupper($storeName . ($location !== '' ? ' · ' . $location : '')),
                'headline'    => 'DESIGN & LIFESTYLE STORE',
                'subheadline' => $tagline !== '' ? $tagline : 'Curated everyday essentials, crafted for modern living.',
                'cta_label'   => 'Shop Collection →',
                'cta_link'    => '#store-products-anchor',
                'image'       => $bannerUrl,
                'image_alt'   => $storeName . ' featured banner',
                'focal_point' => '50% 50%',
            ],
        ];

        $offerProducts = array_values(array_filter($products, function ($p) {
            return !empty($p['image_path'])
                && !empty($p['original_price'])
                && (float) $p['original_price'] > (float) ($p['price'] ?? 0);
        }));
        if (empty($offerProducts)) {
            $offerProducts = array_values(array_filter($products, fn ($p) => !empty($p['image_path'])));
        }

        foreach (array_slice($offerProducts, 0, 2) as $oIdx => $op) {
            $price = (float) ($op['price'] ?? 0);
            $orig  = (float) ($op['original_price'] ?? 0);
            $savePct = ($orig > $price && $orig > 0) ? (int) round((($orig - $price) / $orig) * 100) : 0;
            $eyebrow = $savePct > 0
                ? ('SPECIAL OFFER · SAVE ' . $savePct . '%')
                : ('FEATURED DROP · ' . strtoupper((string) ($op['category'] ?? 'COLLECTION')));
            $priceLine = $savePct > 0
                ? ('Now ₹' . number_format($price, 0) . ' (was ₹' . number_format($orig, 0) . ')')
                : ('₹' . number_format($price, 0));
            $desc = trim((string) ($op['description'] ?? ''));
            $sub  = $priceLine . ($desc !== '' ? ' · ' . mb_substr($desc, 0, 80) : '');

            $defaultSlides[] = [
                'id'          => 'slide-offer-' . ($oIdx + 1),
                'eyebrow'     => $eyebrow,
                'headline'    => (string) ($op['name'] ?? 'Featured Offer'),
                'subheadline' => $sub,
                'cta_label'   => $savePct > 0 ? 'Shop Offer →' : 'View Product →',
                'cta_link'    => '/store/' . $storeSlug . '/product/' . (int) ($op['id'] ?? 0),
                'image'       => assetUrl((string) $op['image_path']),
                'image_alt'   => (string) ($op['name'] ?? 'Offer product'),
                'focal_point' => '50% 50%',
            ];
        }

        return [
            'announcement' => [
                'enabled'    => true,
                'text'       => $announcementText,
                'link'       => '',
                'bg_color'   => '',
                'text_color' => '',
            ],
            'header' => [
                'store_name'      => $storeName,
                'show_logo'       => true,
                'show_store_name' => true,
                'logo'            => !empty($vendor['logo_path']) ? assetUrl((string) $vendor['logo_path']) : '',
                'logo_alt'        => $storeName . ' logo',
                'show_search'     => true,
                'show_loyalty'    => true,
                'sticky'          => true,
            ],
            'hero' => [
                'autoplay'           => true,
                'autoplay_ms'        => 4500,
                'overlay_darkness'   => 45,
                'text_alignment'     => 'center',
                'text_color'         => 'auto',
                'slides'             => $defaultSlides,
            ],
            'categories' => [
                'enabled'        => true,
                'title'          => 'Shop by Space',
                'view_all_label' => 'View all',
                'items'          => $catItems,
            ],
            'product_sections' => [
                [
                    'id'          => 'sec-bestsellers',
                    'title'       => 'Best Sellers',
                    'enabled'     => true,
                    'source'      => 'featured',
                    'category'    => '',
                    'product_ids' => [],
                    'limit'       => 8,
                    'swipe_label' => 'Swipe →',
                ],
                [
                    'id'          => 'sec-new-arrivals',
                    'title'       => 'New Arrivals',
                    'enabled'     => true,
                    'source'      => 'newest',
                    'category'    => '',
                    'product_ids' => [],
                    'limit'       => 8,
                    'swipe_label' => 'Swipe →',
                ],
            ],
            'promo' => [
                'enabled'       => true,
                'eyebrow'       => 'DEAL OF THE DAY',
                'headline'      => $dealProduct ? (string) $dealProduct['name'] : 'Limited-Time Store Offer',
                'text'          => $dealProduct && !empty($dealProduct['description'])
                    ? mb_substr((string) $dealProduct['description'], 0, 140)
                    : 'Grab our most-loved pieces at special store-exclusive pricing.',
                'image'         => $dealProduct && !empty($dealProduct['image_path']) ? assetUrl((string) $dealProduct['image_path']) : '',
                'image_alt'     => $dealProduct ? (string) $dealProduct['name'] : 'Featured promotion',
                'focal_point'   => '50% 50%',
                'cta_label'     => 'Shop Deal',
                'cta_link'      => '#store-products-anchor',
                'countdown_end' => '',
            ],
            'footer' => [
                'enabled'       => true,
                'about_text'    => $tagline !== '' ? $tagline : ('Official storefront of ' . $storeName . '.'),
                'contact_email' => $storeEmail,
                'contact_phone' => $storePhone,
                'address'       => $storeAddr,
                'instagram'     => '',
                'facebook'      => '',
                'twitter'       => '',
                'shipping_text' => $shippingNote,
                'return_text'   => $returnPolicy,
            ],
            'widgets' => [
                'chat_enabled'       => true,
                'chat_label'         => 'Chat with us',
                'notif_enabled'      => true,
                'notif_title'        => 'Stay in the loop',
                'notif_message'      => 'Get instant alerts on new drops & exclusive deals from ' . $storeName . '.',
                'notif_accept_label' => 'Allow',
                'notif_dismiss_label'=> 'Not now',
            ],
            'custom_banners' => [],
            'section_order' => self::DEFAULT_SECTION_ORDER,
            'section_visibility' => [
                'hero'       => true,
                'categories' => true,
                'products'   => true,
                'promo'      => true,
                'trust'      => true,
                'reviews'    => true,
                'footer'     => true,
            ],
        ];
    }

    /**
     * Deep-merge stored config over defaults so missing keys always gracefully fall back.
     */
    public static function mergeWithDefaults(array $defaults, ?array $stored): array
    {
        if (empty($stored)) {
            return $defaults;
        }

        $merged = $defaults;
        foreach ($defaults as $key => $defaultVal) {
            if (!array_key_exists($key, $stored)) {
                continue;
            }
            $storedVal = $stored[$key];
            if (in_array($key, ['section_order'], true) && is_array($storedVal)) {
                $allowed = self::DEFAULT_SECTION_ORDER;
                $clean = array_values(array_unique(array_intersect($storedVal, $allowed)));
                foreach ($allowed as $s) {
                    if (!in_array($s, $clean, true)) {
                        $clean[] = $s;
                    }
                }
                $merged[$key] = $clean;
            } elseif ($key === 'product_sections' && is_array($storedVal) && !empty($storedVal)) {
                $merged[$key] = $storedVal;
            } elseif ($key === 'custom_banners' && is_array($storedVal)) {
                $merged[$key] = $storedVal;
            } elseif (is_array($defaultVal) && is_array($storedVal)) {
                $merged[$key] = array_merge($defaultVal, $storedVal);
                // Preserve non-empty slides array if provided
                if ($key === 'hero' && isset($storedVal['slides']) && is_array($storedVal['slides']) && count($storedVal['slides']) > 0) {
                    $merged['hero']['slides'] = $storedVal['slides'];
                }
                if ($key === 'categories' && isset($storedVal['items']) && is_array($storedVal['items'])) {
                    // Merge any newly added product categories not yet in saved list
                    $existingNames = array_map(fn ($i) => (string) ($i['name'] ?? ''), $storedVal['items']);
                    $items = $storedVal['items'];
                    foreach ($defaultVal['items'] ?? [] as $defCat) {
                        if (!in_array($defCat['name'], $existingNames, true)) {
                            $items[] = $defCat;
                        }
                    }
                    $merged['categories']['items'] = $items;
                }
            } else {
                $merged[$key] = $storedVal;
            }
        }

        return $merged;
    }

    /**
     * Get published storefront content for a vendor (cached).
     */
    public static function getPublished(Vendor $vendor, array $products = []): array
    {
        $vendorArr = $vendor->toArray();
        $defaults  = self::defaultsForVendor($vendorArr, $products);

        $stored = Cache::remember(self::cacheKey((int) $vendor->id), self::CACHE_TTL_SECONDS, function () use ($vendor) {
            $row = StorefrontContent::where('vendor_id', $vendor->id)->first();
            return $row && is_array($row->published_json) ? $row->published_json : null;
        });

        return self::mergeWithDefaults($defaults, $stored);
    }

    /**
     * Get draft storefront content for a vendor (falls back to published, then defaults).
     */
    public static function getDraft(Vendor $vendor, array $products = []): array
    {
        $vendorArr = $vendor->toArray();
        $defaults  = self::defaultsForVendor($vendorArr, $products);
        $row       = StorefrontContent::where('vendor_id', $vendor->id)->first();

        $stored = null;
        if ($row) {
            $stored = is_array($row->draft_json) ? $row->draft_json : (is_array($row->published_json) ? $row->published_json : null);
        }

        return self::mergeWithDefaults($defaults, $stored);
    }

    /**
     * Sanitize a plain text string (strip HTML tags, trim, enforce max length).
     */
    public static function cleanText($value, int $maxLen = 200, string $fallback = ''): string
    {
        $str = trim(strip_tags((string) ($value ?? '')));
        if ($str === '') {
            return $fallback;
        }
        return mb_substr($str, 0, $maxLen);
    }

    /**
     * Validate and sanitize a URL or relative path / anchor. Rejects javascript: and data: URLs.
     */
    public static function cleanUrl($value, int $maxLen = 500): string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return '';
        }
        $str = mb_substr($str, 0, $maxLen);

        // Allow internal anchors and relative paths starting with /
        if (str_starts_with($str, '#') || str_starts_with($str, '/')) {
            if (str_starts_with($str, '//')) {
                return '';
            }
            return $str;
        }

        // Allow http:// and https:// URLs only
        if (preg_match('#^https?://#i', $str) && filter_var($str, FILTER_VALIDATE_URL)) {
            return $str;
        }

        return '';
    }

    /**
     * Validate a CSS hex color (#RGB or #RRGGBB). Returns empty string if invalid.
     */
    public static function cleanHexColor($value): string
    {
        $str = trim((string) ($value ?? ''));
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $str)) {
            return $str;
        }
        return '';
    }

    /**
     * Validate and sanitize an entire storefront content payload.
     */
    public static function validateAndSanitize(array $input, array $defaults): array
    {
        $out = $defaults;

        // 1. Announcement
        if (isset($input['announcement']) && is_array($input['announcement'])) {
            $a = $input['announcement'];
            $out['announcement'] = [
                'enabled'    => !empty($a['enabled']),
                'text'       => self::cleanText($a['text'] ?? '', 180),
                'link'       => self::cleanUrl($a['link'] ?? ''),
                'bg_color'   => self::cleanHexColor($a['bg_color'] ?? ''),
                'text_color' => self::cleanHexColor($a['text_color'] ?? ''),
            ];
        }

        // 2. Header
        if (isset($input['header']) && is_array($input['header'])) {
            $h = $input['header'];
            $showLogo = array_key_exists('show_logo', $h) ? !empty($h['show_logo']) : true;
            $showName = array_key_exists('show_store_name', $h) ? !empty($h['show_store_name']) : true;
            if (!$showLogo && !$showName) {
                $showName = true;
            }
            $out['header'] = [
                'store_name'      => self::cleanText($h['store_name'] ?? '', 80, $defaults['header']['store_name']),
                'show_logo'       => $showLogo,
                'show_store_name' => $showName,
                'logo'            => self::cleanUrl($h['logo'] ?? ''),
                'logo_alt'        => self::cleanText($h['logo_alt'] ?? '', 120),
                'show_search'     => !empty($h['show_search']),
                'show_loyalty'    => !empty($h['show_loyalty']),
                'sticky'          => !empty($h['sticky']),
            ];
        }

        // 3. Hero (1-5 slides)
        if (isset($input['hero']) && is_array($input['hero'])) {
            $hr = $input['hero'];
            $align = in_array($hr['text_alignment'] ?? '', ['left', 'center', 'right'], true) ? $hr['text_alignment'] : 'center';
            $tColor = in_array($hr['text_color'] ?? '', ['light', 'dark', 'auto'], true) ? $hr['text_color'] : 'auto';
            $overlay = max(0, min(85, (int) ($hr['overlay_darkness'] ?? 45)));
            $autoplayMs = max(2000, min(12000, (int) ($hr['autoplay_ms'] ?? 4500)));

            $slides = [];
            if (!empty($hr['slides']) && is_array($hr['slides'])) {
                foreach (array_slice($hr['slides'], 0, 5) as $idx => $s) {
                    if (!is_array($s)) continue;
                    $focal = trim((string) ($s['focal_point'] ?? '50% 50%'));
                    if (!preg_match('/^\d{1,3}%\s+\d{1,3}%$/', $focal)) {
                        $focal = '50% 50%';
                    }
                    $slides[] = [
                        'id'          => self::cleanText($s['id'] ?? ('slide-' . ($idx + 1)), 40, 'slide-' . ($idx + 1)),
                        'eyebrow'     => self::cleanText($s['eyebrow'] ?? '', 80),
                        'headline'    => self::cleanText($s['headline'] ?? '', 120),
                        'subheadline' => self::cleanText($s['subheadline'] ?? '', 240),
                        'cta_label'   => self::cleanText($s['cta_label'] ?? '', 40),
                        'cta_link'    => self::cleanUrl($s['cta_link'] ?? '#store-products-anchor') ?: '#store-products-anchor',
                        'image'       => self::cleanUrl($s['image'] ?? ''),
                        'image_alt'   => self::cleanText($s['image_alt'] ?? '', 140),
                        'focal_point' => $focal,
                    ];
                }
            }
            if (empty($slides)) {
                $slides = $defaults['hero']['slides'];
            }

            $out['hero'] = [
                'autoplay'         => !empty($hr['autoplay']),
                'autoplay_ms'      => $autoplayMs,
                'overlay_darkness' => $overlay,
                'text_alignment'   => $align,
                'text_color'       => $tColor,
                'slides'           => $slides,
            ];
        }

        // 4. Categories
        if (isset($input['categories']) && is_array($input['categories'])) {
            $c = $input['categories'];
            $items = [];
            if (isset($c['items']) && is_array($c['items'])) {
                foreach (array_slice($c['items'], 0, 30) as $ci) {
                    if (!is_array($ci)) continue;
                    $name = self::cleanText($ci['name'] ?? '', 60);
                    if ($name === '') continue;
                    $items[] = [
                        'name'    => $name,
                        'enabled' => !empty($ci['enabled']),
                        'image'   => self::cleanUrl($ci['image'] ?? ''),
                        'alt'     => self::cleanText($ci['alt'] ?? $name, 120),
                    ];
                }
            }
            $out['categories'] = [
                'enabled'        => !empty($c['enabled']),
                'title'          => self::cleanText($c['title'] ?? '', 80, 'Shop by Space'),
                'view_all_label' => self::cleanText($c['view_all_label'] ?? '', 40, 'View all'),
                'items'          => $items,
            ];
        }

        // 5. Product Sections
        if (isset($input['product_sections']) && is_array($input['product_sections'])) {
            $sections = [];
            $allowedSources = ['featured', 'newest', 'all', 'category', 'manual'];
            foreach (array_slice($input['product_sections'], 0, 6) as $idx => $ps) {
                if (!is_array($ps)) continue;
                $source = in_array($ps['source'] ?? '', $allowedSources, true) ? $ps['source'] : 'featured';
                $ids = [];
                if (!empty($ps['product_ids']) && is_array($ps['product_ids'])) {
                    $ids = array_values(array_unique(array_filter(array_map('intval', $ps['product_ids']), fn ($id) => $id > 0)));
                }
                $sections[] = [
                    'id'          => self::cleanText($ps['id'] ?? ('sec-' . ($idx + 1)), 40, 'sec-' . ($idx + 1)),
                    'title'       => self::cleanText($ps['title'] ?? '', 80, 'Featured Products'),
                    'enabled'     => !empty($ps['enabled']),
                    'source'      => $source,
                    'category'    => self::cleanText($ps['category'] ?? '', 60),
                    'product_ids' => array_slice($ids, 0, 24),
                    'limit'       => max(2, min(24, (int) ($ps['limit'] ?? 8))),
                    'swipe_label' => self::cleanText($ps['swipe_label'] ?? '', 30, 'Swipe →'),
                ];
            }
            if (!empty($sections)) {
                $out['product_sections'] = $sections;
            }
        }

        // 6. Promo Block
        if (isset($input['promo']) && is_array($input['promo'])) {
            $p = $input['promo'];
            $focal = trim((string) ($p['focal_point'] ?? '50% 50%'));
            if (!preg_match('/^\d{1,3}%\s+\d{1,3}%$/', $focal)) {
                $focal = '50% 50%';
            }
            $countdown = trim((string) ($p['countdown_end'] ?? ''));
            if ($countdown !== '' && strtotime($countdown) === false) {
                $countdown = '';
            }
            $out['promo'] = [
                'enabled'       => !empty($p['enabled']),
                'eyebrow'       => self::cleanText($p['eyebrow'] ?? '', 60),
                'headline'      => self::cleanText($p['headline'] ?? '', 120),
                'text'          => self::cleanText($p['text'] ?? '', 280),
                'image'         => self::cleanUrl($p['image'] ?? ''),
                'image_alt'     => self::cleanText($p['image_alt'] ?? '', 140),
                'focal_point'   => $focal,
                'cta_label'     => self::cleanText($p['cta_label'] ?? '', 40),
                'cta_link'      => self::cleanUrl($p['cta_link'] ?? '#store-products-anchor') ?: '#store-products-anchor',
                'countdown_end' => $countdown,
            ];
        }

        // 7. Footer
        if (isset($input['footer']) && is_array($input['footer'])) {
            $f = $input['footer'];
            $email = trim((string) ($f['contact_email'] ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = '';
            }
            $out['footer'] = [
                'enabled'       => !empty($f['enabled']),
                'about_text'    => self::cleanText($f['about_text'] ?? '', 300),
                'contact_email' => $email,
                'contact_phone' => self::cleanText($f['contact_phone'] ?? '', 40),
                'address'       => self::cleanText($f['address'] ?? '', 200),
                'instagram'     => self::cleanUrl($f['instagram'] ?? ''),
                'facebook'      => self::cleanUrl($f['facebook'] ?? ''),
                'twitter'       => self::cleanUrl($f['twitter'] ?? ''),
                'shipping_text' => self::cleanText($f['shipping_text'] ?? '', 160),
                'return_text'   => self::cleanText($f['return_text'] ?? '', 160),
            ];
        }

        // 8. Floating Widgets
        if (isset($input['widgets']) && is_array($input['widgets'])) {
            $w = $input['widgets'];
            $out['widgets'] = [
                'chat_enabled'        => !empty($w['chat_enabled']),
                'chat_label'          => self::cleanText($w['chat_label'] ?? '', 40, 'Chat with us'),
                'notif_enabled'       => !empty($w['notif_enabled']),
                'notif_title'         => self::cleanText($w['notif_title'] ?? '', 80, 'Stay in the loop'),
                'notif_message'       => self::cleanText($w['notif_message'] ?? '', 200),
                'notif_accept_label'  => self::cleanText($w['notif_accept_label'] ?? '', 30, 'Allow'),
                'notif_dismiss_label' => self::cleanText($w['notif_dismiss_label'] ?? '', 30, 'Not now'),
            ];
        }

        // 8b. Custom Dynamic Banners (up to 6, each with customizable placement)
        if (isset($input['custom_banners']) && is_array($input['custom_banners'])) {
            $allowedPlacements = ['after_hero', 'after_categories', 'after_products', 'after_promo', 'after_reviews'];
            $banners = [];
            foreach (array_slice($input['custom_banners'], 0, 6) as $idx => $b) {
                if (!is_array($b)) continue;
                $placement = in_array($b['placement'] ?? '', $allowedPlacements, true) ? $b['placement'] : 'after_categories';
                $focal = trim((string) ($b['focal_point'] ?? '50% 50%'));
                if (!preg_match('/^\d{1,3}%\s+\d{1,3}%$/', $focal)) {
                    $focal = '50% 50%';
                }
                $banners[] = [
                    'id'          => self::cleanText($b['id'] ?? ('banner-' . ($idx + 1)), 40, 'banner-' . ($idx + 1)),
                    'enabled'     => !empty($b['enabled']),
                    'placement'   => $placement,
                    'eyebrow'     => self::cleanText($b['eyebrow'] ?? '', 60),
                    'headline'    => self::cleanText($b['headline'] ?? '', 120),
                    'subtext'     => self::cleanText($b['subtext'] ?? '', 220),
                    'cta_label'   => self::cleanText($b['cta_label'] ?? '', 40),
                    'cta_link'    => self::cleanUrl($b['cta_link'] ?? '#store-products-anchor') ?: '#store-products-anchor',
                    'image'       => self::cleanUrl($b['image'] ?? ''),
                    'image_alt'   => self::cleanText($b['image_alt'] ?? '', 140),
                    'focal_point' => $focal,
                    'bg_color'    => self::cleanHexColor($b['bg_color'] ?? ''),
                ];
            }
            $out['custom_banners'] = $banners;
        }

        // 9. Section Order & Visibility
        if (isset($input['section_order']) && is_array($input['section_order'])) {
            $allowed = self::DEFAULT_SECTION_ORDER;
            $clean = array_values(array_unique(array_intersect($input['section_order'], $allowed)));
            foreach ($allowed as $s) {
                if (!in_array($s, $clean, true)) {
                    $clean[] = $s;
                }
            }
            $out['section_order'] = $clean;
        }
        if (isset($input['section_visibility']) && is_array($input['section_visibility'])) {
            $vis = [];
            foreach (self::DEFAULT_SECTION_ORDER as $s) {
                $vis[$s] = !empty($input['section_visibility'][$s]);
            }
            $out['section_visibility'] = $vis;
        }

        return $out;
    }

    /**
     * Save draft JSON for a vendor without affecting published storefront.
     */
    public static function saveDraft(Vendor $vendor, array $input, array $products = []): array
    {
        $defaults  = self::defaultsForVendor($vendor->toArray(), $products);
        $sanitized = self::validateAndSanitize($input, $defaults);

        StorefrontContent::updateOrCreate(
            ['vendor_id' => $vendor->id],
            ['draft_json' => $sanitized]
        );

        return $sanitized;
    }

    /**
     * Publish current draft (or provided payload), record a version snapshot, prune old versions, and clear cache.
     */
    public static function publish(Vendor $vendor, ?array $input = null, ?string $uiTheme = null, ?string $label = null, array $products = []): array
    {
        $defaults = self::defaultsForVendor($vendor->toArray(), $products);

        return DB::transaction(function () use ($vendor, $input, $uiTheme, $label, $defaults) {
            $row = StorefrontContent::firstOrNew(['vendor_id' => $vendor->id]);

            if ($input !== null) {
                $sanitized = self::validateAndSanitize($input, $defaults);
            } elseif (is_array($row->draft_json)) {
                $sanitized = self::validateAndSanitize($row->draft_json, $defaults);
            } else {
                $sanitized = $defaults;
            }

            $nextVersion = ((int) $row->published_version) + 1;
            $row->draft_json        = $sanitized;
            $row->published_json    = $sanitized;
            $row->published_version = $nextVersion;
            $row->published_at      = now();
            $row->save();

            if ($uiTheme !== null && in_array($uiTheme, ['classic', 'editorial', 'boutique'], true)) {
                $vendor->ui_theme = $uiTheme;
                $vendor->save();
            }

            StorefrontContentVersion::create([
                'vendor_id'      => $vendor->id,
                'version_number' => $nextVersion,
                'label'          => self::cleanText($label ?? ('Published v' . $nextVersion), 120),
                'ui_theme'       => $vendor->ui_theme ?: 'classic',
                'content_json'   => $sanitized,
                'created_at'     => now(),
            ]);

            // Keep only the most recent MAX_VERSIONS snapshots
            $keepIds = StorefrontContentVersion::where('vendor_id', $vendor->id)
                ->orderByDesc('version_number')
                ->limit(self::MAX_VERSIONS)
                ->pluck('id')
                ->all();

            if (!empty($keepIds)) {
                StorefrontContentVersion::where('vendor_id', $vendor->id)
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            }

            self::clearCache((int) $vendor->id);

            return [
                'content'           => $sanitized,
                'published_version' => $nextVersion,
                'published_at'      => $row->published_at?->toIso8601String(),
                'ui_theme'          => $vendor->ui_theme ?: 'classic',
            ];
        });
    }

    /**
     * Discard unsaved draft changes by copying published_json (or defaults) back into draft_json.
     */
    public static function discardDraft(Vendor $vendor, array $products = []): array
    {
        $defaults = self::defaultsForVendor($vendor->toArray(), $products);
        $row      = StorefrontContent::where('vendor_id', $vendor->id)->first();
        $target   = ($row && is_array($row->published_json))
            ? self::mergeWithDefaults($defaults, $row->published_json)
            : $defaults;

        StorefrontContent::updateOrCreate(
            ['vendor_id' => $vendor->id],
            ['draft_json' => $target]
        );

        return $target;
    }

    /**
     * Reset draft to factory defaults generated from the store profile.
     */
    public static function revertToDefault(Vendor $vendor, array $products = []): array
    {
        $defaults = self::defaultsForVendor($vendor->toArray(), $products);

        StorefrontContent::updateOrCreate(
            ['vendor_id' => $vendor->id],
            ['draft_json' => $defaults]
        );

        return $defaults;
    }

    /**
     * Restore a previous published version into draft_json (strictly scoped to vendor_id).
     */
    public static function restoreVersion(Vendor $vendor, int $versionId, array $products = []): ?array
    {
        $version = StorefrontContentVersion::where('id', $versionId)
            ->where('vendor_id', $vendor->id)
            ->first();

        if (!$version || !is_array($version->content_json)) {
            return null;
        }

        $defaults = self::defaultsForVendor($vendor->toArray(), $products);
        $restored = self::mergeWithDefaults($defaults, $version->content_json);

        StorefrontContent::updateOrCreate(
            ['vendor_id' => $vendor->id],
            ['draft_json' => $restored]
        );

        return [
            'content'        => $restored,
            'version_number' => $version->version_number,
            'ui_theme'       => $version->ui_theme,
        ];
    }

    /**
     * List recent published versions for a vendor.
     */
    public static function listVersions(Vendor $vendor): array
    {
        return StorefrontContentVersion::where('vendor_id', $vendor->id)
            ->orderByDesc('version_number')
            ->limit(self::MAX_VERSIONS)
            ->get()
            ->map(fn ($v) => [
                'id'             => (int) $v->id,
                'version_number' => (int) $v->version_number,
                'label'          => $v->label ?: ('Version ' . $v->version_number),
                'ui_theme'       => $v->ui_theme ?: 'classic',
                'created_at'     => $v->created_at ? $v->created_at->format('M j, Y · g:i A') : '',
            ])
            ->all();
    }

    /**
     * Collect previously uploaded images for this vendor (media library).
     */
    public static function getMediaLibrary(Vendor $vendor, array $products = []): array
    {
        $urls = [];
        $add  = function (string $url, string $label) use (&$urls) {
            $url = trim($url);
            if ($url === '' || isset($urls[$url])) return;
            $urls[$url] = ['url' => $url, 'label' => $label];
        };

        if (!empty($vendor->logo_path)) {
            $add(assetUrl((string) $vendor->logo_path), 'Store Logo');
        }
        if (!empty($vendor->banner_path)) {
            $add(assetUrl((string) $vendor->banner_path), 'Store Banner');
        }

        // Storefront editor uploads directory for this vendor
        $dir = public_path('uploads/storefront/v' . (int) $vendor->id);
        if (is_dir($dir)) {
            $files = @scandir($dir) ?: [];
            foreach (array_reverse($files) as $f) {
                if ($f === '.' || $f === '..') continue;
                $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $add('/uploads/storefront/v' . (int) $vendor->id . '/' . $f, 'Uploaded Media');
                }
            }
        }

        foreach ($products as $p) {
            if (!empty($p['image_path'])) {
                $add(assetUrl((string) $p['image_path']), (string) ($p['name'] ?? 'Product'));
            }
        }

        return array_values(array_slice($urls, 0, 48));
    }

    /**
     * Resolve products for a configured product section.
     */
    public static function resolveSectionProducts(array $section, array $allProducts): array
    {
        $source = (string) ($section['source'] ?? 'featured');
        $limit  = max(1, min(24, (int) ($section['limit'] ?? 8)));

        if ($source === 'featured') {
            $list = array_values(array_filter($allProducts, fn ($p) => !empty($p['is_featured'])));
            if (empty($list)) {
                $list = $allProducts;
            }
        } elseif ($source === 'newest') {
            $list = array_values(array_filter($allProducts, fn ($p) => !empty($p['is_new_arrival'])));
            if (empty($list)) {
                $list = $allProducts;
            }
        } elseif ($source === 'category') {
            $cat  = strtolower(trim((string) ($section['category'] ?? '')));
            $list = array_values(array_filter($allProducts, fn ($p) => strtolower(trim((string) ($p['category'] ?? ''))) === $cat));
        } elseif ($source === 'manual') {
            $byId = [];
            foreach ($allProducts as $p) {
                $byId[(int) $p['id']] = $p;
            }
            $list = [];
            foreach ((array) ($section['product_ids'] ?? []) as $pid) {
                if (isset($byId[(int) $pid])) {
                    $list[] = $byId[(int) $pid];
                }
            }
        } else {
            $list = $allProducts;
        }

        return array_slice($list, 0, $limit);
    }
}
