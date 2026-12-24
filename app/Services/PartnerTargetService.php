<?php

namespace App\Services;

use App\Models\Reseller;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PartnerTargetService
{
    /**
     * Generate a unique seller-onboarding invite code for a Channel Partner or Business Associate.
     */
    public static function generateSellerInviteCode(
        Reseller $reseller,
        ?string $label = null,
        ?int $maxUses = null,
        ?int $expiryDays = null
    ): array {
        $base = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) ($reseller->reseller_code ?: 'KCP')));
        $base = substr($base ?: 'KCP', 0, 8);

        do {
            $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
            $code = $base . '-' . $rand;
        } while (DB::table('seller_invite_codes')->where('code', $code)->exists());

        $now = now();
        $id  = DB::table('seller_invite_codes')->insertGetId([
            'reseller_id' => $reseller->id,
            'code'        => $code,
            'label'       => $label ? trim($label) : null,
            'max_uses'    => ($maxUses && $maxUses > 0) ? $maxUses : null,
            'used_count'  => 0,
            'status'      => 'active',
            'expires_at'  => ($expiryDays && $expiryDays > 0) ? $now->copy()->addDays($expiryDays) : null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return [
            'ok'   => true,
            'id'   => $id,
            'code' => $code,
        ];
    }

    /**
     * Find an active, usable seller invite code.
     */
    public static function findActiveSellerInviteCode(string $rawCode): ?object
    {
        if (!Schema::hasTable('seller_invite_codes')) {
            return null;
        }

        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return null;
        }

        $row = DB::table('seller_invite_codes')
            ->whereRaw('UPPER(code) = ?', [$code])
            ->where('status', 'active')
            ->first();

        if (!$row) {
            return null;
        }
        if ($row->expires_at && Carbon::parse($row->expires_at)->isPast()) {
            return null;
        }
        if ($row->max_uses !== null && (int) $row->used_count >= (int) $row->max_uses) {
            return null;
        }

        return $row;
    }

    /**
     * Record a seller sale under a partner's seller invite code (idempotent per vendor_id).
     */
    public static function recordSellerSale(Vendor $vendor, string $rawCode, float $amountInr = 0): ?object
    {
        if (!Schema::hasTable('partner_sales') || !Schema::hasTable('seller_invite_codes')) {
            return null;
        }

        $invite = self::findActiveSellerInviteCode($rawCode);
        if (!$invite) {
            return null;
        }

        return DB::transaction(function () use ($vendor, $invite, $amountInr) {
            $existing = DB::table('partner_sales')->where('vendor_id', $vendor->id)->first();
            if ($existing) {
                return $existing;
            }

            $creditedAmount = $amountInr > 0 ? $amountInr : (float) ($vendor->plan_price ?? 0);
            $now = now();

            $saleId = DB::table('partner_sales')->insertGetId([
                'reseller_id'           => (int) $invite->reseller_id,
                'seller_invite_code_id' => (int) $invite->id,
                'seller_invite_code'    => (string) $invite->code,
                'vendor_id'             => (int) $vendor->id,
                'vendor_name'           => (string) ($vendor->name ?? ''),
                'vendor_email'          => (string) ($vendor->owner_email ?? ''),
                'plan_tier'             => (string) ($vendor->plan_tier ?? 'starter'),
                'billing_cycle'         => (string) ($vendor->billing_cycle ?? 'monthly'),
                'amount_inr'            => round($creditedAmount, 2),
                'credited_at'           => $now,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            DB::table('seller_invite_codes')
                ->where('id', $invite->id)
                ->increment('used_count');

            if (Schema::hasColumn('vendors', 'referred_by_reseller_id')) {
                DB::table('vendors')
                    ->where('id', $vendor->id)
                    ->update([
                        'referred_by_reseller_id' => (int) $invite->reseller_id,
                        'seller_invite_code'      => (string) $invite->code,
                    ]);
            }

            return DB::table('partner_sales')->where('id', $saleId)->first();
        });
    }

    /**
     * Assign or update an active target for a direct child (or any partner if assigned by superadmin).
     */
    public static function setTarget(
        int $targetResellerId,
        string $assignedByType,
        ?int $assignedById,
        int $targetSales,
        float $targetRevenue,
        string $periodType = 'monthly',
        ?string $periodStart = null,
        ?string $periodEnd = null,
        ?string $notes = null
    ): array {
        $targetReseller = Reseller::find($targetResellerId);
        if (!$targetReseller) {
            return ['ok' => false, 'error' => 'Target channel partner not found.'];
        }

        if ($assignedByType === 'reseller') {
            if (!$assignedById || (int) $targetReseller->parent_reseller_id !== (int) $assignedById) {
                return ['ok' => false, 'error' => 'You can only set targets for direct partners directly under your hierarchy.'];
            }
        }

        if ($targetSales <= 0 && $targetRevenue <= 0) {
            return ['ok' => false, 'error' => 'Please enter a Sales Target or Revenue Target greater than 0.'];
        }

        [$start, $end] = self::resolvePeriodDates($periodType, $periodStart, $periodEnd);
        $now = now();

        DB::transaction(function () use (
            $targetResellerId,
            $assignedByType,
            $assignedById,
            $targetSales,
            $targetRevenue,
            $periodType,
            $start,
            $end,
            $notes,
            $now
        ) {
            // Archive any previous active target for this partner
            DB::table('partner_targets')
                ->where('reseller_id', $targetResellerId)
                ->where('status', 'active')
                ->update(['status' => 'archived', 'updated_at' => $now]);

            DB::table('partner_targets')->insert([
                'reseller_id'      => $targetResellerId,
                'assigned_by_type' => $assignedByType,
                'assigned_by_id'   => $assignedById,
                'period_type'      => $periodType,
                'period_start'     => $start->toDateString(),
                'period_end'       => $end->toDateString(),
                'target_sales'     => max(0, $targetSales),
                'target_revenue'   => max(0, round($targetRevenue, 2)),
                'notes'            => $notes ? trim($notes) : null,
                'status'           => 'active',
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        });

        return ['ok' => true];
    }

    /**
     * Resolve start and end dates for a target period.
     */
    public static function resolvePeriodDates(string $periodType, ?string $start = null, ?string $end = null): array
    {
        if ($periodType === 'custom' && $start && $end) {
            return [Carbon::parse($start)->startOfDay(), Carbon::parse($end)->endOfDay()];
        }
        $now = now();
        return match ($periodType) {
            'quarterly' => [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()],
            'yearly'    => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default     => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    /**
     * Compute live target progress (direct + full hierarchy subtree rollup) for a partner.
     */
    public static function getTargetProgress(int $resellerId): array
    {
        $target = Schema::hasTable('partner_targets')
            ? DB::table('partner_targets')
                ->where('reseller_id', $resellerId)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->first()
            : null;

        $start = $target ? Carbon::parse($target->period_start)->startOfDay() : now()->startOfMonth();
        $end   = $target ? Carbon::parse($target->period_end)->endOfDay() : now()->endOfMonth();

        // Collect this partner + all descendants in closure table
        $subtreeIds = [$resellerId];
        if (Schema::hasTable('reseller_closure')) {
            $desc = DB::table('reseller_closure')
                ->where('ancestor_id', $resellerId)
                ->pluck('descendant_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!empty($desc)) {
                $subtreeIds = array_values(array_unique(array_merge($subtreeIds, $desc)));
            }
        }

        $directStats = (object) ['sales_count' => 0, 'revenue_inr' => 0];
        $teamStats   = (object) ['sales_count' => 0, 'revenue_inr' => 0];

        if (Schema::hasTable('partner_sales')) {
            $directStats = DB::table('partner_sales')
                ->where('reseller_id', $resellerId)
                ->whereBetween('credited_at', [$start, $end])
                ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(amount_inr), 0) as revenue_inr')
                ->first();

            $teamStats = DB::table('partner_sales')
                ->whereIn('reseller_id', $subtreeIds)
                ->whereBetween('credited_at', [$start, $end])
                ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(amount_inr), 0) as revenue_inr')
                ->first();
        }

        $targetSales   = $target ? (int) $target->target_sales : 0;
        $targetRevenue = $target ? (float) $target->target_revenue : 0.0;
        $teamSales     = (int) ($teamStats->sales_count ?? 0);
        $teamRevenue   = (float) ($teamStats->revenue_inr ?? 0);

        $assignedByLabel = null;
        if ($target) {
            if ($target->assigned_by_type === 'superadmin') {
                $assignedByLabel = 'Kartiora Super Admin';
            } elseif ($target->assigned_by_id) {
                $upline = Reseller::find((int) $target->assigned_by_id);
                $assignedByLabel = $upline ? ($upline->name . ' (' . $upline->reseller_code . ')') : 'Upline Partner';
            }
        }

        return [
            'target'            => $target,
            'assigned_by_label' => $assignedByLabel,
            'period_start'      => $start->toDateString(),
            'period_end'        => $end->toDateString(),
            'target_sales'      => $targetSales,
            'target_revenue'    => $targetRevenue,
            'direct_sales'      => (int) ($directStats->sales_count ?? 0),
            'direct_revenue'    => (float) ($directStats->revenue_inr ?? 0),
            'team_sales'        => $teamSales,
            'team_revenue'      => $teamRevenue,
            'sales_pct'         => $targetSales > 0 ? min(100, round(($teamSales / $targetSales) * 100, 1)) : 0,
            'revenue_pct'       => $targetRevenue > 0 ? min(100, round(($teamRevenue / $targetRevenue) * 100, 1)) : 0,
        ];
    }
}
