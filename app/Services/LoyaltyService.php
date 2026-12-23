<?php

namespace App\Services;

use App\Models\BuyerLoyaltyPoint;
use App\Models\LoyaltyTransaction;
use App\Models\VendorLoyaltySetting;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public static function getSettings(int $vendorId, string $storeName = ''): array
    {
        $defaults = [
            'vendor_id'            => $vendorId,
            'is_enabled'           => 1,
            'program_name'         => ($storeName !== '' ? $storeName . ' Rewards' : 'Store Rewards'),
            'points_per_100'       => 5,
            'point_value_inr'      => 1.00,
            'min_redeem_points'    => 50,
            'max_redeem_percent'   => 20,
            'welcome_bonus_points' => 25,
        ];

        if ($vendorId <= 0) {
            return $defaults;
        }

        // Strictly gate loyalty to sellers whose active plan includes Loyalty (e.g. Ultimate / Pro)
        $vendor = \App\Models\Vendor::find($vendorId);
        if ($vendor && !PlanCatalogService::canUseFeature((string) ($vendor->plan_tier ?? 'starter'), 'loyalty')) {
            $defaults['is_enabled'] = 0;
            return $defaults;
        }

        $row = VendorLoyaltySetting::where('vendor_id', $vendorId)->first();
        if ($row) {
            return array_merge($defaults, [
                'is_enabled'           => (int) $row->is_enabled,
                'program_name'         => (string) $row->program_name,
                'points_per_100'       => (int) $row->points_per_100,
                'point_value_inr'      => (float) $row->point_value_inr,
                'min_redeem_points'    => (int) $row->min_redeem_points,
                'max_redeem_percent'   => max(1, min(50, (int) ($row->max_redeem_percent ?? 20))),
                'welcome_bonus_points' => (int) $row->welcome_bonus_points,
            ]);
        }

        return $defaults;
    }

    public static function saveSettings(int $vendorId, array $data): void
    {
        $enabled = !empty($data['is_enabled']) ? 1 : 0;
        $name    = substr(trim((string) ($data['program_name'] ?? 'Store Rewards')) ?: 'Store Rewards', 0, 120);
        $per100  = max(1, min(500, (int) ($data['points_per_100'] ?? 5)));
        $ptVal   = max(0.10, min(100.00, round((float) ($data['point_value_inr'] ?? 1.0), 2)));
        $minRed  = max(1, min(10000, (int) ($data['min_redeem_points'] ?? 50)));
        // Hard cap at 50% so no customer can ever get a product for free using loyalty points
        $maxPct  = max(1, min(50, (int) ($data['max_redeem_percent'] ?? 20)));
        $bonus   = max(0, min(5000, (int) ($data['welcome_bonus_points'] ?? 25)));

        VendorLoyaltySetting::updateOrCreate(
            ['vendor_id' => $vendorId],
            [
                'is_enabled'           => $enabled,
                'program_name'         => $name,
                'points_per_100'       => $per100,
                'point_value_inr'      => $ptVal,
                'min_redeem_points'    => $minRed,
                'max_redeem_percent'   => $maxPct,
                'welcome_bonus_points' => $bonus,
            ]
        );
    }

    /**
     * Exact legacy port of calculateLoyaltyRedemption().
     * Strictly enforces seller's max_redeem_percent (hard-capped at 50%) so no product is ever free.
     */
    public static function calculateRedemption(array $cfg, float $orderSubtotal, int $requestedPoints, int $availablePoints): array
    {
        if (empty($cfg['is_enabled']) || $orderSubtotal <= 1.0 || $requestedPoints <= 0 || $availablePoints <= 0) {
            return ['points_used' => 0, 'discount_amount' => 0.0, 'final_total' => round($orderSubtotal, 2)];
        }

        $minRedeem = max(1, (int) ($cfg['min_redeem_points'] ?? 50));
        if ($availablePoints < $minRedeem || $requestedPoints < $minRedeem) {
            return ['points_used' => 0, 'discount_amount' => 0.0, 'final_total' => round($orderSubtotal, 2)];
        }

        $pointVal    = max(0.10, (float) ($cfg['point_value_inr'] ?? 1.0));
        $maxPct      = max(1, min(50, (int) ($cfg['max_redeem_percent'] ?? 20)));
        $maxDiscInr  = min(round($orderSubtotal * ($maxPct / 100.0), 2), max(0.0, round($orderSubtotal - 1.0, 2)));
        $maxPtsByCap = (int) floor($maxDiscInr / $pointVal);
        $pointsUsed  = min($requestedPoints, $availablePoints, $maxPtsByCap);

        if ($pointsUsed < $minRedeem) {
            return ['points_used' => 0, 'discount_amount' => 0.0, 'final_total' => round($orderSubtotal, 2)];
        }

        $discount   = min($maxDiscInr, round($pointsUsed * $pointVal, 2));
        $finalTotal = max(1.0, round($orderSubtotal - $discount, 2));

        return [
            'points_used'     => $pointsUsed,
            'discount_amount' => $discount,
            'final_total'     => $finalTotal,
        ];
    }

    public static function adjustPoints(
        int $vendorId,
        string $buyerName,
        string $buyerPhone,
        string $buyerEmail,
        string $txnType,
        int $points,
        string $note = '',
        string $orderCode = ''
    ): array {
        $phone  = preg_replace('/\s+/', '', trim($buyerPhone));
        $points = abs($points);
        if ($vendorId <= 0 || $phone === '' || $points <= 0) {
            return ['ok' => false, 'error' => 'Customer phone and positive points are required.'];
        }

        return DB::transaction(function () use ($vendorId, $buyerName, $phone, $buyerEmail, $txnType, $points, $note, $orderCode) {
            $row = BuyerLoyaltyPoint::where('vendor_id', $vendorId)
                ->where('buyer_phone', $phone)
                ->lockForUpdate()
                ->first();

            $isRedeem = ($txnType === 'redeem');
            $currBal  = $row ? (int) $row->points_balance : 0;

            if ($isRedeem && $currBal < $points) {
                return ['ok' => false, 'error' => 'Customer only has ' . $currBal . ' points available.'];
            }

            $newBal = $isRedeem ? ($currBal - $points) : ($currBal + $points);

            if ($row) {
                if ($buyerName !== '') {
                    $row->buyer_name = $buyerName;
                }
                if ($buyerEmail !== '') {
                    $row->buyer_email = $buyerEmail;
                }
                $row->points_balance    = $newBal;
                $row->lifetime_earned   = (int) $row->lifetime_earned + ($isRedeem ? 0 : $points);
                $row->lifetime_redeemed = (int) $row->lifetime_redeemed + ($isRedeem ? $points : 0);
                $row->save();
            } else {
                BuyerLoyaltyPoint::create([
                    'vendor_id'         => $vendorId,
                    'buyer_name'        => $buyerName ?: 'Customer',
                    'buyer_email'       => $buyerEmail,
                    'buyer_phone'       => $phone,
                    'points_balance'    => $newBal,
                    'lifetime_earned'   => $isRedeem ? 0 : $points,
                    'lifetime_redeemed' => $isRedeem ? $points : 0,
                ]);
            }

            LoyaltyTransaction::create([
                'vendor_id'   => $vendorId,
                'buyer_phone' => $phone,
                'buyer_name'  => $buyerName ?: 'Customer',
                'txn_type'    => $txnType,
                'points'      => $points,
                'order_code'  => $orderCode,
                'note'        => $note,
            ]);

            return ['ok' => true, 'new_balance' => $newBal];
        });
    }

    public static function awardPointsForOrder(
        int $vendorId,
        string $buyerName,
        string $buyerEmail,
        string $buyerPhone,
        float $orderTotal,
        string $orderCode
    ): int {
        $cfg = self::getSettings($vendorId);
        if (empty($cfg['is_enabled'])) {
            return 0;
        }
        $phone = preg_replace('/\s+/', '', trim($buyerPhone));
        if ($phone === '') {
            return 0;
        }

        $isFirst = !BuyerLoyaltyPoint::where('vendor_id', $vendorId)
            ->where('buyer_phone', $phone)
            ->exists();

        $earned = (int) (floor($orderTotal / 100.0) * (int) $cfg['points_per_100']);
        $totalAwarded = 0;

        if ($earned > 0) {
            self::adjustPoints($vendorId, $buyerName, $phone, $buyerEmail, 'earn', $earned, 'Earned from order ' . $orderCode, $orderCode);
            $totalAwarded += $earned;
        }
        if ($isFirst && (int) $cfg['welcome_bonus_points'] > 0) {
            $bonus = (int) $cfg['welcome_bonus_points'];
            self::adjustPoints($vendorId, $buyerName, $phone, $buyerEmail, 'bonus', $bonus, 'First-order welcome bonus', $orderCode);
            $totalAwarded += $bonus;
        }

        return $totalAwarded;
    }
}
