<?php

namespace App\Services;

use App\Models\CommissionLedger;
use App\Models\Order;
use App\Models\Tier;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class CommissionService
{
    /**
     * Compute profit pool in integer paise for an order.
     */
    public static function resolveOrderProfitPaise(Order $order): int
    {
        if ($order->profit_paise !== null && (int) $order->profit_paise > 0) {
            return (int) $order->profit_paise;
        }
        $settings  = TierService::getSettings();
        $marginPct = (float) ($settings['default_profit_margin_pct'] ?? 20.0);
        return (int) round(((float) $order->total_amount) * 100 * ($marginPct / 100));
    }

    /**
     * Record idempotent, exact-100%-sum commission ledger rows in integer paise for an order.
     * Any rounding remainder paise is always awarded to Kartiora (level 0).
     */
    public static function recordOrderCommission(Order $order, ?int $sellingResellerId = null): array
    {
        if (CommissionLedger::where('order_id', $order->id)->exists()) {
            return ['ok' => true, 'already_recorded' => true];
        }

        if ($sellingResellerId === null) {
            $vendor = Vendor::find($order->vendor_id);
            $sellingResellerId = ($vendor && !empty($vendor->reseller_id)) ? (int) $vendor->reseller_id : null;
        }

        $poolPaise = self::resolveOrderProfitPaise($order);
        if ($poolPaise <= 0) {
            return ['ok' => false, 'error' => 'Order profit pool is zero.'];
        }

        $activeTiers = Tier::where('active', true)->orderBy('level')->get()->keyBy('level');
        $rootTier    = $activeTiers->get(0);
        if (!$rootTier) {
            return ['ok' => false, 'error' => 'Kartiora root tier (level 0) not configured.'];
        }

        $settings = TierService::getSettings();
        $unusedRule = (string) ($settings['unused_share_rule'] ?? 'seller_keeps');

        // Build chain map: level => ['reseller_id' => int|null, 'tier' => Tier, 'percent' => float]
        $allocations = [];
        $allocations[0] = [
            'reseller_id' => null, // Kartiora
            'tier_id'     => (int) $rootTier->id,
            'percent'     => (float) $rootTier->share_percent,
        ];

        $upline = $sellingResellerId ? HierarchyService::getUplineChain($sellingResellerId) : [];
        $sellerLevel = 0;

        foreach ($upline as $node) {
            $lvl = (int) ($node['tier_level'] ?? 0);
            if ($lvl <= 0 || !$activeTiers->has($lvl)) continue;
            $t = $activeTiers->get($lvl);
            $allocations[$lvl] = [
                'reseller_id' => (int) $node['reseller_id'],
                'tier_id'     => (int) $t->id,
                'percent'     => (float) $t->share_percent,
            ];
            if ($lvl > $sellerLevel) {
                $sellerLevel = $lvl;
            }
        }

        // Handle unused lower-tier shares when a higher-tier reseller (e.g. B tier) sells directly
        $unusedPct = 0.0;
        foreach ($activeTiers as $lvl => $t) {
            if ($lvl > 0 && !isset($allocations[$lvl])) {
                $unusedPct += (float) $t->share_percent;
            }
        }

        if ($unusedPct > 0) {
            if ($unusedRule === 'kartiora' || $sellerLevel === 0) {
                $allocations[0]['percent'] += $unusedPct;
            } elseif ($unusedRule === 'immediate_upline') {
                $uplineLevel = $sellerLevel - 1;
                if (isset($allocations[$uplineLevel])) {
                    $allocations[$uplineLevel]['percent'] += $unusedPct;
                } else {
                    $allocations[0]['percent'] += $unusedPct;
                }
            } else {
                // Default: seller_keeps
                $allocations[$sellerLevel]['percent'] += $unusedPct;
            }
        }

        // Convert to integer paise using floor, giving exact remainder to Kartiora (level 0)
        $distributed = 0;
        foreach ($allocations as $lvl => &$alloc) {
            $paise = (int) floor($poolPaise * ($alloc['percent'] / 100.0));
            $alloc['amount_paise'] = $paise;
            $distributed += $paise;
        }
        unset($alloc);

        $remainder = $poolPaise - $distributed;
        $allocations[0]['amount_paise'] += $remainder;

        DB::transaction(function () use ($order, $poolPaise, $allocations) {
            foreach ($allocations as $alloc) {
                CommissionLedger::create([
                    'order_id'        => $order->id,
                    'reseller_id'     => $alloc['reseller_id'],
                    'tier_id'         => $alloc['tier_id'],
                    'percent_applied' => round($alloc['percent'], 2),
                    'pool_paise'      => $poolPaise,
                    'amount_paise'    => $alloc['amount_paise'],
                    'status'          => 'approved',
                    'note'            => 'Order ' . $order->order_code,
                ]);
            }
        });

        return ['ok' => true, 'pool_paise' => $poolPaise, 'rows' => count($allocations)];
    }

    /**
     * Reverse all commission ledger rows for a refunded/cancelled order.
     */
    public static function reverseOrderCommission(int $orderId, string $reason = 'Order cancelled/refunded'): int
    {
        return CommissionLedger::where('order_id', $orderId)
            ->where('status', '!=', 'reversed')
            ->update([
                'status' => 'reversed',
                'note'   => $reason,
            ]);
    }
}
