<?php

namespace App\Services;

use App\Models\Reseller;
use App\Models\Vendor;
use Carbon\Carbon;

class SubscriptionGraceService
{
    public const GRACE_DAYS = 3;

    /**
     * Evaluate subscription status with a 3-day grace period after expiry.
     */
    public static function evaluate(?string $expiresAt, ?string $currentStatus = null): array
    {
        if (empty($expiresAt)) {
            $isSusp = ($currentStatus === 'suspended');
            return [
                'state'           => $isSusp ? 'suspended' : 'active',
                'days_left'       => null,
                'grace_days_left' => 0,
                'grace_ends_at'   => null,
                'expires_label'   => null,
                'is_in_grace'     => false,
                'is_suspended'    => $isSusp,
            ];
        }

        $exp      = Carbon::parse($expiresAt);
        $daysLeft = (int) now()->startOfDay()->diffInDays($exp->copy()->startOfDay(), false);
        $graceEnd = $exp->copy()->addDays(self::GRACE_DAYS);

        if ($daysLeft > 0) {
            $isSusp = ($currentStatus === 'suspended');
            return [
                'state'           => $isSusp ? 'suspended' : ($daysLeft <= 7 ? 'expiring_soon' : 'active'),
                'days_left'       => $daysLeft,
                'grace_days_left' => 0,
                'grace_ends_at'   => $graceEnd->format('M j, Y'),
                'expires_label'   => $exp->format('M j, Y'),
                'is_in_grace'     => false,
                'is_suspended'    => $isSusp,
            ];
        }

        if ($daysLeft >= -self::GRACE_DAYS) {
            $graceDaysLeft = self::GRACE_DAYS + $daysLeft; // 3 on expiry day, 2 on day +1, 1 on day +2, 0 on day +3 (final day)
            return [
                'state'           => 'grace_period',
                'days_left'       => $daysLeft,
                'grace_days_left' => max(0, $graceDaysLeft),
                'grace_ends_at'   => $graceEnd->format('M j, Y'),
                'expires_label'   => $exp->format('M j, Y'),
                'is_in_grace'     => true,
                'is_suspended'    => false,
            ];
        }

        return [
            'state'           => 'suspended',
            'days_left'       => $daysLeft,
            'grace_days_left' => 0,
            'grace_ends_at'   => $graceEnd->format('M j, Y'),
            'expires_label'   => $exp->format('M j, Y'),
            'is_in_grace'     => false,
            'is_suspended'    => true,
        ];
    }

    /**
     * Enforce 3-day grace period on a Seller (Vendor) and suspend if past grace.
     */
    public static function enforceForVendor(Vendor $vendor): array
    {
        $eval = self::evaluate(
            $vendor->subscription_expires_at ? (string) $vendor->subscription_expires_at : null,
            (string) ($vendor->status ?? 'active')
        );

        if ($eval['is_suspended'] && $vendor->status !== 'suspended') {
            $vendor->status = 'suspended';
            $vendor->save();
        }

        return $eval;
    }

    /**
     * Enforce 3-day grace period on a Channel Partner (Reseller) and suspend if past grace.
     */
    public static function enforceForReseller(Reseller $reseller): array
    {
        $eval = self::evaluate(
            $reseller->subscription_expires_at ? (string) $reseller->subscription_expires_at : null,
            (string) ($reseller->status ?? 'active')
        );

        if ($eval['is_suspended'] && $reseller->status !== 'suspended') {
            $reseller->status = 'suspended';
            $reseller->save();
        }

        return $eval;
    }

    /**
     * Renew a Channel Partner's monthly or annual subscription and reactivate if suspended.
     */
    public static function renewReseller(Reseller $reseller, string $cycle = 'monthly'): Carbon
    {
        $base = now();
        if (!empty($reseller->subscription_expires_at)) {
            $existing = Carbon::parse($reseller->subscription_expires_at);
            if ($existing->isFuture()) {
                $base = $existing;
            }
        }

        $newExpiry = $cycle === 'yearly' ? $base->copy()->addYear() : $base->copy()->addMonth();
        $reseller->subscription_expires_at = $newExpiry;
        $reseller->status = 'active';
        $reseller->save();

        return $newExpiry;
    }

    /**
     * Daily batch enforcement: suspend all vendors and channel partners past the 3-day grace period.
     */
    public static function enforceAll(): array
    {
        $cutoff = now()->startOfDay()->subDays(self::GRACE_DAYS);

        $vendorsSuspended = Vendor::whereNotNull('subscription_expires_at')
            ->where('status', '!=', 'suspended')
            ->where('subscription_expires_at', '<', $cutoff)
            ->update(['status' => 'suspended']);

        $resellersSuspended = Reseller::whereNotNull('subscription_expires_at')
            ->where('status', '!=', 'suspended')
            ->where('subscription_expires_at', '<', $cutoff)
            ->update(['status' => 'suspended']);

        return [
            'vendors_suspended'   => $vendorsSuspended,
            'resellers_suspended' => $resellersSuspended,
            'cutoff'              => $cutoff->toDateTimeString(),
        ];
    }
}
