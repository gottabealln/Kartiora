<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\Reseller;
use App\Models\ResellerPlanPricing;

class ResellerHelperService
{
    public static function getBasePlans(): array
    {
        return [
            'explorer' => [
                'key'          => 'explorer',
                'label'        => 'Explorer',
                'base_monthly' => 999.00,
                'base_yearly'  => 9990.00,
                'limits'       => '25 products · Custom domain · 0% commission · 1 staff · Standard support',
                'badge_bg'     => '#EBF2FF',
                'badge_color'  => '#003B95',
            ],
            'essential' => [
                'key'          => 'essential',
                'label'        => 'Essential',
                'base_monthly' => 1499.00,
                'base_yearly'  => 14990.00,
                'limits'       => '50 products · Custom domain · 0% commission · 3 staff · Advanced support',
                'badge_bg'     => '#ECFDF5',
                'badge_color'  => '#047857',
            ],
            'ultimate' => [
                'key'          => 'ultimate',
                'label'        => 'Ultimate',
                'base_monthly' => 2999.00,
                'base_yearly'  => 29990.00,
                'limits'       => 'Unlimited products · Coupons, Marketing & CRM · 10 staff · Priority support',
                'badge_bg'     => '#F3E8FF',
                'badge_color'  => '#6D28D9',
            ],
        ];
    }

    public static function getPlatformSettings(): array
    {
        $defaults = [
            'kartiora_share_pct'     => 60.0,
            'min_wallet_balance'     => 1000.0,
            'gst_pct'                => 18.0,
            'auto_approve_resellers' => 0,
            'annual_months_charged'  => 10,
            'explorer_base_price'    => 999.0,
            'essential_base_price'   => 1499.0,
            'ultimate_base_price'    => 2999.0,
            'trial_days'             => 14,
            'trial_price'            => 14.0,
        ];

        try {
            $rows = PlatformSetting::all();
            foreach ($rows as $row) {
                $k = $row->setting_key;
                $v = $row->setting_value;
                if ($k === 'kartiora_revenue_share_pct' || $k === 'kartiora_share_pct') {
                    $defaults['kartiora_share_pct'] = (float) $v;
                } elseif ($k === 'reseller_min_wallet_balance' || $k === 'min_wallet_balance') {
                    $defaults['min_wallet_balance'] = (float) $v;
                } elseif ($k === 'gst_rate_pct' || $k === 'gst_pct') {
                    $defaults['gst_pct'] = (float) $v;
                } elseif ($k === 'auto_approve_resellers') {
                    $defaults['auto_approve_resellers'] = (int) $v;
                }
            }
        } catch (\Throwable $e) {
            // Keep defaults
        }

        return $defaults;
    }

    public static function getPricingMap(int $resellerId): array
    {
        $base = self::getBasePlans();
        $map = [];
        foreach ($base as $k => $bp) {
            $map[$k] = [
                'plan_key'        => $k,
                'base_monthly'    => $bp['base_monthly'],
                'base_yearly'     => $bp['base_yearly'],
                'selling_monthly' => $bp['base_monthly'],
                'selling_yearly'  => $bp['base_yearly'],
            ];
        }

        $rows = ResellerPlanPricing::where('reseller_id', $resellerId)->get();
        foreach ($rows as $r) {
            $k = $r->plan_key;
            if (isset($map[$k])) {
                $map[$k]['selling_monthly'] = max($map[$k]['base_monthly'], (float) $r->selling_monthly);
                $map[$k]['selling_yearly']  = max($map[$k]['base_yearly'], (float) $r->selling_yearly);
            }
        }

        return $map;
    }

    /**
     * Exact legacy 60:40 split + 100% reseller markup + 18% GST calculation.
     */
    public static function calculateCommercials(
        float $basePrice,
        float $sellingPrice,
        float $kartioraSharePct = 60.0,
        float $gstPct = 18.0
    ): array {
        $basePrice          = round(max(0, $basePrice), 2);
        $sellingPrice       = round(max($basePrice, $sellingPrice), 2);
        $kartioraShare      = round($basePrice * ($kartioraSharePct / 100.0), 2);
        $resellerBaseShare  = round($basePrice - $kartioraShare, 2);
        $resellerMarkup     = round($sellingPrice - $basePrice, 2);
        $resellerTotalEarn  = round($resellerBaseShare + $resellerMarkup, 2);
        $gstAmount          = round($sellingPrice * ($gstPct / 100.0), 2);
        $totalCharged       = round($sellingPrice + $gstAmount, 2);

        return [
            'base_price'             => $basePrice,
            'selling_price'          => $sellingPrice,
            'kartiora_share'         => $kartioraShare,
            'reseller_base_share'    => $resellerBaseShare,
            'reseller_markup'        => $resellerMarkup,
            'reseller_total_earning' => $resellerTotalEarn,
            'gst_amount'             => $gstAmount,
            'total_charged'          => $totalCharged,
        ];
    }

    public static function getSlug(array $reseller): string
    {
        $slug = trim((string) ($reseller['portal_slug'] ?? ''));
        if ($slug !== '') {
            return $slug;
        }
        $name = strtolower(trim((string) ($reseller['business_name'] ?? '')));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $name), '-');
        return $slug !== '' ? $slug : strtolower((string) ($reseller['reseller_code'] ?? 'partner'));
    }

    public static function findBySlugOrCode(string $key): ?Reseller
    {
        $clean = strtolower(trim($key));
        if ($clean === '') {
            return null;
        }

        $exact = Reseller::whereRaw('LOWER(reseller_code) = ?', [$clean])->first();
        if ($exact) {
            return $exact;
        }

        foreach (Reseller::orderBy('id')->get() as $r) {
            if (self::getSlug($r->toArray()) === $clean) {
                return $r;
            }
        }

        return null;
    }

    public static function prefixForTierLevel(?int $tierLevel): string
    {
        return match ((int) $tierLevel) {
            1       => 'A',
            2       => 'KCP',
            3       => 'KBA',
            default => 'KCP',
        };
    }

    public static function generateUniqueResellerCode(?int $tierLevel = null): string
    {
        $prefix   = self::prefixForTierLevel($tierLevel);
        $existing = Reseller::where('reseller_code', 'like', $prefix . '-%')->pluck('reseller_code');
        $maxNum   = 0;

        foreach ($existing as $ec) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/i', (string) $ec, $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $next = $maxNum + 1;
        do {
            $code = $prefix . '-' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            $next++;
        } while (Reseller::where('reseller_code', $code)->exists());

        return $code;
    }

    /**
     * Auto-provision a live Vendor storefront for an enrolled reseller customer.
     */
    public static function ensureCustomerStore(array $customer, array $reseller): string
    {
        $bizName = trim((string) ($customer['business_name'] ?? 'New Store')) ?: 'New Store';
        $email   = strtolower(trim((string) ($customer['email'] ?? '')));
        $domain  = strtolower(trim((string) ($customer['domain_name'] ?? '')));

        $existing = $email !== '' ? \App\Models\Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first() : null;
        if ($existing) {
            return (string) $existing->subdomain;
        }

        $baseSlug = $domain !== ''
            ? preg_replace('/[^a-z0-9\-]/', '', explode('.', $domain)[0])
            : preg_replace('/[^a-z0-9]/', '', strtolower($bizName));
        $baseSlug = $baseSlug !== '' ? substr($baseSlug, 0, 24) : ('store' . random_int(100, 999));

        $slug = $baseSlug;
        $i = 2;
        while (\App\Models\Vendor::where('subdomain', $slug)->exists()) {
            $slug = substr($baseSlug, 0, 20) . $i;
            $i++;
        }

        $planMap  = ['explorer' => 'starter', 'essential' => 'growth', 'ultimate' => 'pro'];
        $planTier = $planMap[$customer['plan_key'] ?? 'explorer'] ?? 'starter';

        $vendor = \App\Models\Vendor::create([
            'subdomain'           => $slug,
            'name'                => $bizName,
            'business_type'       => 'Online Store',
            'tagline'             => 'Official storefront powered by ' . ($reseller['business_name'] ?? 'Kartiora'),
            'bio'                 => 'Welcome to ' . $bizName . '. Browse our curated collection and enjoy fast delivery.',
            'logo_initials'       => makeInitials($bizName),
            'theme_primary'       => ThemeService::sanitizeHexColor($reseller['theme_primary'] ?? '#003B95', '#003B95'),
            'theme_accent'        => ThemeService::sanitizeHexColor($reseller['theme_accent'] ?? '#FF7A00', '#FF7A00'),
            'plan_tier'           => $planTier,
            'billing_cycle'       => ($customer['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly',
            'plan_price'          => (float) ($customer['selling_price'] ?? 999),
            'can_analytics'       => $planTier !== 'starter' ? 1 : 0,
            'can_video'           => $planTier !== 'starter' ? 1 : 0,
            'can_custom_domain'   => 1,
            'can_unlimited_products' => $planTier === 'pro' ? 1 : 0,
            'can_multi_staff'     => $planTier !== 'starter' ? 1 : 0,
            'can_zero_fees'       => 1,
            'contact_email'       => $email,
            'owner_email'         => $email ?: ($slug . '@kartiora.com'),
            'password_hash'       => \Illuminate\Support\Facades\Hash::make('password123'),
            'phone'               => (string) ($customer['phone'] ?? ''),
            'whatsapp'            => (string) ($customer['phone'] ?? ''),
            'shipping_note'       => 'Free shipping over ₹999',
            'return_policy'       => '7-day easy returns',
            'response_time'       => 'Replies within 1 hr',
        ]);

        \App\Models\Product::create([
            'vendor_id'   => $vendor->id,
            'name'        => 'Signature Bestseller',
            'category'    => 'Featured',
            'price'       => 999.00,
            'stock'       => 25,
            'rating'      => 4.9,
            'reviews'     => 12,
            'badge'       => 'Bestseller',
            'badge_type'  => 'accent',
            'image_path'  => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80',
            'description' => 'Curated flagship product from ' . $bizName . '.',
            'is_featured' => 1,
            'is_active'   => 1,
        ]);

        return $slug;
    }
}
