<?php

namespace App\Services;

use App\Models\PlatformOffer;
use Illuminate\Support\Facades\Http;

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
     * Create a Razorpay Order (amount in paise) via Razorpay REST API.
     */
    public static function createRazorpayOrder(float $amountInr, string $receipt): array
    {
        $keyId     = trim((string) config('services.payments.razorpay.key_id', ''));
        $keySecret = trim((string) config('services.payments.razorpay.key_secret', ''));
        if ($keyId === '' || $keySecret === '') {
            return ['ok' => false, 'error' => 'Razorpay Key ID or Key Secret is missing in .env.'];
        }

        try {
            $http = Http::withBasicAuth($keyId, $keySecret)->timeout(15);
            if (app()->environment('local')) {
                $http = $http->withoutVerifying();
            }
            $resp = $http->post('https://api.razorpay.com/v1/orders', [
                    'amount'   => (int) round($amountInr * 100),
                    'currency' => 'INR',
                    'receipt'  => substr($receipt, 0, 40),
                ]);

            $json = $resp->json();
            if (!$resp->successful() || empty($json['id'])) {
                $msg = $json['error']['description'] ?? ('Razorpay API error (HTTP ' . $resp->status() . ')');
                return ['ok' => false, 'error' => $msg];
            }

            return [
                'ok'           => true,
                'order_id'     => (string) $json['id'],
                'key_id'       => $keyId,
                'amount_paise' => (int) ($json['amount'] ?? round($amountInr * 100)),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Unable to reach Razorpay: ' . $e->getMessage()];
        }
    }

    /**
     * Verify Razorpay Checkout HMAC-SHA256 signature.
     */
    public static function verifyRazorpaySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $keySecret = trim((string) config('services.payments.razorpay.key_secret', ''));
        if ($keySecret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
        return hash_equals($expected, $signature);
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
