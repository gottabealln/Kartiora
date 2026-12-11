<?php

namespace App\Services;

use App\Models\PlatformOffer;

/**
 * Pluggable payment gateway for seller subscription checkout.
 *
 * - driver "sandbox" (default): trial gateway, simulates a charge. No real money moves.
 * - driver "razorpay": plug-in point. Set PAYMENT_DRIVER=razorpay, RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET,
 *   then implement createRazorpayOrder() / verifyRazorpay() below (marked TODO).
 */
class PaymentGatewayService
{
    public static function driver(): string
    {
        $d = (string) config('services.payments.driver', 'sandbox');
        return in_array($d, ['sandbox', 'razorpay'], true) ? $d : 'sandbox';
    }

    public static function isSandbox(): bool
    {
        return self::driver() === 'sandbox';
    }

    /**
     * Look up an active, unexpired offer code valid for the tier. Returns the offer array or null.
     */
    public static function findOffer(string $code, string $tier): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '') return null;
        $today = date('Y-m-d');
        $offer = PlatformOffer::whereRaw('UPPER(code) = ?', [$code])
            ->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('expires_at')->orWhere('expires_at', '')->orWhere('expires_at', '>=', $today);
            })
            ->first();
        if (!$offer) return null;
        $applies = trim((string) $offer->applicable_tier);
        if ($applies !== '' && $applies !== 'all' && $applies !== $tier) return null;
        return $offer->toArray();
    }

    /**
     * Compute price breakdown. $offer may be null.
     */
    public static function quote(float $base, ?array $offer): array
    {
        $discount = 0.0;
        if ($offer) {
            $val = (float) ($offer['discount_value'] ?? 0);
            $discount = ($offer['discount_type'] ?? 'percent') === 'flat' ? $val : round($base * $val / 100, 2);
            $discount = max(0.0, min($discount, $base));
        }
        $net   = round($base - $discount, 2);
        $gst   = round($net * 0.18, 2);
        return ['base' => $base, 'discount' => $discount, 'gst' => $gst, 'total' => round($net + $gst, 2)];
    }

    /**
     * Charge. Returns ['ok'=>bool, 'ref'=>string, 'error'=>?string].
     */
    public static function charge(float $amount, string $method, array $details = []): array
    {
        if (self::driver() === 'razorpay') {
            // TODO(Razorpay): 1) create order via POST https://api.razorpay.com/v1/orders (amount in paise)
            //                 2) open Razorpay Checkout in the browser with order_id
            //                 3) on callback, verify razorpay_signature = HMAC_SHA256(order_id|payment_id, key_secret)
            return ['ok' => false, 'ref' => '', 'error' => 'Razorpay is not configured yet. Set PAYMENT_DRIVER=sandbox or finish the Razorpay integration.'];
        }

        // ---- Sandbox simulation ----
        if ($amount < 0) {
            return ['ok' => false, 'ref' => '', 'error' => 'Invalid amount.'];
        }
        if ($method === 'card') {
            $digits = preg_replace('/\D/', '', (string) ($details['card_number'] ?? ''));
            if ($digits !== '' && $digits === '4000000000000002') {
                return ['ok' => false, 'ref' => '', 'error' => 'Sandbox: card declined (test card 4000 0000 0000 0002).'];
            }
        }
        return ['ok' => true, 'ref' => 'SBX-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10)), 'error' => null];
    }
}
