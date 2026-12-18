<?php

namespace App\Theme;

final readonly class ThemeContext
{
    /**
     * Contract v1 — frozen read-only shape passed to every theme view as $kt.
     *
     * @param array<string, mixed> $store
     * @param array<string, mixed> $cart
     * @param array<int, array<string, mixed>> $menu
     * @param array<string, mixed> $page
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $theme
     */
    public function __construct(
        public array $store,
        public array $cart,
        public array $menu,
        public array $page,
        private array $settings = [],
        public array $theme = [],
        public string $contract = '1',
    ) {}

    public function setting(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->settings) ? $this->settings[$key] : $default;
    }

    /**
     * Build escaped inline CSS custom properties (--kt-*) for the theme root element.
     */
    public function cssVars(): string
    {
        $parts = [];
        foreach ($this->settings as $k => $v) {
            if (!is_scalar($v)) continue;
            $safeKey = preg_replace('/[^a-z0-9_\-]/i', '', (string) $k);
            if ($safeKey === '') continue;
            $val = is_bool($v) ? ($v ? '1' : '0') : trim((string) $v);
            // Strip any CSS-breaking characters
            $val = str_replace([';', '{', '}', '<', '>', '"', "'"], '', $val);
            $parts[] = '--kt-' . str_replace('_', '-', $safeKey) . ':' . $val;
        }
        return implode(';', $parts);
    }

    /**
     * Sample ThemeContext for install-time test rendering & CI render tests.
     */
    public static function sample(array $themeMeta = [], array $settings = []): self
    {
        return new self(
            store: [
                'id'           => 0,
                'name'         => 'Sample Craft Store',
                'slug'         => 'sample-store',
                'tagline'      => 'Handcrafted goods for modern living',
                'logo_url'     => '',
                'currency'     => 'INR',
                'symbol'       => '₹',
                'shipping_note'=> 'Free shipping over ₹999',
                'return_policy'=> '7-day easy returns',
            ],
            cart: [
                'count'          => 1,
                'subtotal'       => 999.00,
                'subtotal_paise' => 99900,
                'items'          => [
                    ['id' => 1, 'name' => 'Sample Product', 'price' => 999.00, 'qty' => 1, 'image_url' => ''],
                ],
            ],
            menu: [
                ['label' => 'Home', 'url' => '#'],
                ['label' => 'Shop', 'url' => '#shop'],
                ['label' => 'Track Order', 'url' => '#track'],
            ],
            page: [
                'title'      => 'Sample Page',
                'products'   => [
                    ['id' => 1, 'name' => 'Sample Ceramic Mug', 'category' => 'Home', 'price' => 999.00, 'original_price' => 1299.00, 'image_url' => '', 'badge' => 'Bestseller', 'stock' => 12, 'url' => '#'],
                    ['id' => 2, 'name' => 'Sample Brass Pen', 'category' => 'Accessories', 'price' => 799.00, 'original_price' => 999.00, 'image_url' => '', 'badge' => 'New', 'stock' => 8, 'url' => '#'],
                ],
                'product'    => ['id' => 1, 'name' => 'Sample Ceramic Mug', 'category' => 'Home', 'price' => 999.00, 'original_price' => 1299.00, 'description' => 'A handcrafted ceramic mug.', 'image_url' => '', 'stock' => 12],
                'categories' => ['Home', 'Accessories'],
            ],
            settings: $settings,
            theme: $themeMeta,
            contract: '1',
        );
    }
}
