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
                'defaults'      => [
                    'can_analytics'          => 0,
                    'can_video'              => 0,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 0,
                    'can_multi_staff'        => 0,
                    'can_zero_fees'          => 1,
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
                'defaults'      => [
                    'can_analytics'          => 1,
                    'can_video'              => 1,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 0,
                    'can_multi_staff'        => 1,
                    'can_zero_fees'          => 1,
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
                'defaults'      => [
                    'can_analytics'          => 1,
                    'can_video'              => 1,
                    'can_custom_domain'      => 1,
                    'can_unlimited_products' => 1,
                    'can_multi_staff'        => 1,
                    'can_zero_fees'          => 1,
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

    public static function getFeatureDefinitions(): array
    {
        return [
            'can_analytics'          => ['label' => 'Sales & Store Analytics', 'icon' => 'bi-graph-up-arrow'],
            'can_video'              => ['label' => 'Product Video Galleries', 'icon' => 'bi-camera-video-fill'],
            'can_custom_domain'      => ['label' => 'Custom Domain Support',   'icon' => 'bi-globe2'],
            'can_unlimited_products' => ['label' => 'Unlimited Products',      'icon' => 'bi-infinity'],
            'can_multi_staff'        => ['label' => 'Multi-Staff (Up to 5)',   'icon' => 'bi-people-fill'],
            'can_zero_fees'          => ['label' => 'Zero Transaction Fees',   'icon' => 'bi-percent'],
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
