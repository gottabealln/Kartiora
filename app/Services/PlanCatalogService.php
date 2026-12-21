<?php

namespace App\Services;

use App\Models\PlatformOffer;
use App\Models\PlatformPlan;

class PlanCatalogService
{
    public static function getPlanCatalog(): array
    {
        $catalog = [
            'starter' => [
                'label'         => 'Explorer',
                'subtitle'      => 'For startups and small businesses.',
                'monthly_price' => 999.00,
                'yearly_price'  => 832.50,
                'yearly_total'  => 9990.00,
                'product_limit' => 25,
                'staff_limit'   => 1,
                'support_tier'  => 'Standard',
                'is_popular'    => 0,
                'badge_bg'      => '#E8F0FE',
                'badge_color'   => '#003B95',
                'accent_color'  => '#133F93',
                'defaults'      => [
                    'can_analytics'          => 0,
                    'can_video'              => 0,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 0,
                    'can_multi_staff'        => 0,
                    'can_zero_fees'          => 1,
                    'can_loyalty'            => 0,
                    'can_marketing'          => 0,
                ],
            ],
            'growth' => [
                'label'         => 'Essential',
                'subtitle'      => 'For growing businesses.',
                'monthly_price' => 1499.00,
                'yearly_price'  => 1249.17,
                'yearly_total'  => 14990.00,
                'product_limit' => 50,
                'staff_limit'   => 3,
                'support_tier'  => 'Advanced',
                'is_popular'    => 1,
                'badge_bg'      => '#ECFDF5',
                'badge_color'   => '#047857',
                'accent_color'  => '#2F8A41',
                'defaults'      => [
                    'can_analytics'          => 1,
                    'can_video'              => 1,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 0,
                    'can_multi_staff'        => 1,
                    'can_zero_fees'          => 1,
                    'can_loyalty'            => 0,
                    'can_marketing'          => 0,
                ],
            ],
            'pro' => [
                'label'         => 'Ultimate',
                'subtitle'      => 'For established and scaling brands.',
                'monthly_price' => 2999.00,
                'yearly_price'  => 2499.17,
                'yearly_total'  => 29990.00,
                'product_limit' => null,
                'staff_limit'   => 10,
                'support_tier'  => 'Priority',
                'is_popular'    => 0,
                'badge_bg'      => '#F3E8FF',
                'badge_color'   => '#6D28D9',
                'accent_color'  => '#6D3BDC',
                'defaults'      => [
                    'can_analytics'          => 1,
                    'can_video'              => 1,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 1,
                    'can_multi_staff'        => 1,
                    'can_zero_fees'          => 1,
                    'can_loyalty'            => 1,
                    'can_marketing'          => 1,
                ],
            ],
        ];

        try {
            $rows = PlatformPlan::all();
            foreach ($rows as $row) {
                $k = $row->tier_key;
                if (isset($catalog[$k])) {
                    $catalog[$k]['label']         = $row->label;
                    $catalog[$k]['subtitle']      = $row->subtitle;
                    $catalog[$k]['monthly_price'] = (float) $row->monthly_price;
                    $catalog[$k]['yearly_price']  = (float) $row->yearly_price;
                    $catalog[$k]['yearly_total']  = round((float) $row->monthly_price * 10, 2);
                    $catalog[$k]['is_popular']    = (int) $row->is_popular;
                }
            }
        } catch (\Throwable $e) {
            // Fallback silently to built-in catalog
        }

        return $catalog;
    }

    public static function normalizeTier(?string $tier): string
    {
        $t = strtolower(trim((string) $tier));
        return match ($t) {
            'pro', 'ultimate'     => 'pro',
            'growth', 'essential' => 'growth',
            default               => 'starter',
        };
    }

    public static function tierRank(?string $tier): int
    {
        return match (self::normalizeTier($tier)) {
            'pro'    => 3,
            'growth' => 2,
            default  => 1,
        };
    }

    public static function getEntitlements(?string $tier): array
    {
        $catalog = self::getPlanCatalog();
        $key     = self::normalizeTier($tier);
        $plan    = $catalog[$key];
        $defs    = $plan['defaults'] ?? [];

        return [
            'tier'                   => $key,
            'label'                  => $plan['label'],
            'rank'                   => self::tierRank($key),
            'monthly_price'          => (float) $plan['monthly_price'],
            'yearly_total'           => (float) $plan['yearly_total'],
            'product_limit'          => $plan['product_limit'],
            'staff_limit'            => (int) $plan['staff_limit'],
            'support_tier'           => $plan['support_tier'],
            'can_analytics'          => !empty($defs['can_analytics']),
            'can_video'              => !empty($defs['can_video']),
            'can_custom_domain'      => !empty($defs['can_custom_domain']),
            'can_unlimited_products' => !empty($defs['can_unlimited_products']),
            'can_multi_staff'        => !empty($defs['can_multi_staff']),
            'can_zero_fees'          => !empty($defs['can_zero_fees']),
            'can_loyalty'            => !empty($defs['can_loyalty']),
            'can_marketing'          => !empty($defs['can_marketing']),
        ];
    }

    public static function canUseFeature(?string $tier, string $feature): bool
    {
        $ent = self::getEntitlements($tier);
        return match ($feature) {
            'loyalty'            => $ent['can_loyalty'],
            'marketing'          => $ent['can_marketing'],
            'analytics'          => $ent['can_analytics'],
            'video'              => $ent['can_video'],
            'unlimited_products' => $ent['can_unlimited_products'],
            'multi_staff'        => $ent['can_multi_staff'],
            default              => true,
        };
    }

    public static function buildUpgradePrompt(string $feature, ?string $currentTier = 'starter'): array
    {
        $catalog = self::getPlanCatalog();
        $curKey  = self::normalizeTier($currentTier);
        $curPlan = $catalog[$curKey];

        $map = [
            'loyalty' => [
                'title'       => 'Unlock Loyalty Points',
                'description' => 'Reward repeat shoppers with points, redemption rules, and automated balances on your storefront.',
                'required'    => 'pro',
                'feature_key' => 'loyalty',
            ],
            'marketing' => [
                'title'       => 'Unlock Marketing Tools & CRM',
                'description' => 'Send customer broadcasts, promotional alerts, and drive repeat orders directly from Store Studio.',
                'required'    => 'pro',
                'feature_key' => 'marketing',
            ],
            'product_limit' => [
                'title'       => $curKey === 'starter' ? 'Product Limit Reached (25/25)' : 'Product Limit Reached (50/50)',
                'description' => $curKey === 'starter'
                    ? 'You have reached the 25-product limit on Explorer. Upgrade to Essential (50 products) or Ultimate (Unlimited) to keep adding products.'
                    : 'You have reached the 50-product limit on Essential. Upgrade to Ultimate for unlimited product listings.',
                'required'    => $curKey === 'starter' ? 'growth' : 'pro',
                'feature_key' => 'product_limit',
            ],
            'staff_limit' => [
                'title'       => 'Staff Account Limit Reached',
                'description' => $curKey === 'starter'
                    ? 'Explorer includes 1 staff account. Upgrade to Essential (3 staff) or Ultimate (10 staff) to invite your team.'
                    : 'Essential includes 3 staff accounts. Upgrade to Ultimate for up to 10 staff accounts.',
                'required'    => $curKey === 'starter' ? 'growth' : 'pro',
                'feature_key' => 'staff_limit',
            ],
            'analytics' => [
                'title'       => 'Unlock Sales & Store Analytics',
                'description' => 'Track conversion insights, top-selling products, and customer trends in real time.',
                'required'    => 'growth',
                'feature_key' => 'analytics',
            ],
        ];

        $meta    = $map[$feature] ?? $map['loyalty'];
        $reqKey  = $meta['required'];
        $reqPlan = $catalog[$reqKey];

        return [
            'feature_key'    => $meta['feature_key'],
            'title'          => $meta['title'],
            'description'    => $meta['description'],
            'current_tier'   => $curKey,
            'current_label'  => $curPlan['label'],
            'required_tier'  => $reqKey,
            'required_label' => $reqPlan['label'],
            'required_price' => number_format((float) $reqPlan['monthly_price'], 0),
            'upgrade_url'    => '/admin/upgrade?feature=' . urlencode($meta['feature_key']) . '&recommended=' . urlencode($reqKey),
        ];
    }

    public static function getFeatureDefinitions(): array
    {
        return [
            'can_analytics'          => ['label' => 'Sales & Store Analytics',     'icon' => 'bi-graph-up-arrow'],
            'can_video'              => ['label' => 'Product Video Galleries',     'icon' => 'bi-camera-video-fill'],
            'can_custom_domain'      => ['label' => 'Custom Domain Support',       'icon' => 'bi-globe2'],
            'can_unlimited_products' => ['label' => 'Unlimited Products',          'icon' => 'bi-infinity'],
            'can_multi_staff'        => ['label' => 'Multi-Staff Accounts (3–10)', 'icon' => 'bi-people-fill'],
            'can_zero_fees'          => ['label' => 'Zero Sales Commission',       'icon' => 'bi-percent'],
        ];
    }

    public static function getActiveBannerOffer(): ?array
    {
        try {
            $today = date('Y-m-d');
            $offer = PlatformOffer::where('is_active', true)
                ->where('show_banner', true)
                ->where(function ($q) use ($today) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '')
                      ->orWhere('expires_at', '>=', $today);
                })
                ->orderByDesc('id')
                ->first();
            return $offer ? $offer->toArray() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
