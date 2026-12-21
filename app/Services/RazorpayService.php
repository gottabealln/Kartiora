<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class RazorpayService
{
    private const KEY_ENABLED = 'razorpay_enabled';
    private const KEY_MODE    = 'razorpay_mode';
    private const KEY_ID      = 'razorpay_key_id';
    private const KEY_SECRET  = 'razorpay_key_secret_enc';

    public static function getPublicConfig(): array
    {
        $enabled = self::getSetting(self::KEY_ENABLED, '0') === '1';
        $mode    = self::getSetting(self::KEY_MODE, 'test') === 'live' ? 'live' : 'test';
        $keyId   = trim(self::getSetting(self::KEY_ID, ''));
        $secret  = self::getDecryptedSecret();

        return [
            'enabled'      => $enabled,
            'mode'         => $mode,
            'key_id'       => $keyId,
            'has_secret'   => $secret !== '',
            'secret_mask'  => $secret !== '' ? str_repeat('•', max(8, strlen($secret) - 4)) . substr($secret, -4) : '',
            'is_configured'=> $enabled && $keyId !== '' && $secret !== '',
        ];
    }

    public static function isConfigured(): bool
    {
        return self::getPublicConfig()['is_configured'];
    }

    public static function saveConfig(bool $enabled, string $mode, string $keyId, string $newSecret = ''): void
    {
        $mode  = $mode === 'live' ? 'live' : 'test';
        $keyId = trim($keyId);

        PlatformSetting::updateOrCreate(['setting_key' => self::KEY_ENABLED], ['setting_value' => $enabled ? '1' : '0']);
        PlatformSetting::updateOrCreate(['setting_key' => self::KEY_MODE], ['setting_value' => $mode]);
        PlatformSetting::updateOrCreate(['setting_key' => self::KEY_ID], ['setting_value' => $keyId]);

        $newSecret = trim($newSecret);
        if ($newSecret !== '') {
            PlatformSetting::updateOrCreate(
                ['setting_key' => self::KEY_SECRET],
                ['setting_value' => Crypt::encryptString($newSecret)]
            );
        }
    }

    public static function getKeyId(): string
    {
        return trim(self::getSetting(self::KEY_ID, ''));
    }

    public static function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        $keyId  = self::getKeyId();
        $secret = self::getDecryptedSecret();

        if ($keyId === '' || $secret === '' || self::getSetting(self::KEY_ENABLED, '0') !== '1') {
            return ['ok' => false, 'error' => 'Razorpay is not configured. Ask Super Admin to enter the API Key and Secret Key under Payments.'];
        }

        if ($amountPaise < 100) {
            return ['ok' => false, 'error' => 'Invalid payment amount. Minimum ₹1.00 is required.'];
        }

        try {
            $resp = self::httpClient($keyId, $secret)
                ->timeout(15)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount'   => $amountPaise,
                    'currency' => 'INR',
                    'receipt'  => substr($receipt, 0, 40),
                    'notes'    => $notes,
                ]);

            if (!$resp->successful()) {
                $msg = $resp->json('error.description') ?: ('Razorpay returned HTTP ' . $resp->status());
                return ['ok' => false, 'error' => $msg];
            }

            $data = $resp->json();
            return [
                'ok'       => true,
                'order_id' => (string) ($data['id'] ?? ''),
                'amount'   => (int) ($data['amount'] ?? $amountPaise),
                'currency' => (string) ($data['currency'] ?? 'INR'),
                'key_id'   => $keyId,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Could not reach Razorpay API: ' . $e->getMessage()];
        }
    }

    public static function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = self::getDecryptedSecret();
        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public static function getVendorPublicConfig($vendor): array
    {
        $arr     = is_array($vendor) ? $vendor : (is_object($vendor) ? $vendor->toArray() : []);
        $enabled = !empty($arr['razorpay_enabled']);
        $mode    = ($arr['razorpay_mode'] ?? 'test') === 'live' ? 'live' : 'test';
        $keyId   = trim((string) ($arr['razorpay_key_id'] ?? ''));
        $secret  = self::decryptSecret($arr['razorpay_key_secret_enc'] ?? null);

        return [
            'enabled'       => $enabled,
            'mode'          => $mode,
            'key_id'        => $keyId,
            'has_secret'    => $secret !== '',
            'secret_mask'   => $secret !== '' ? str_repeat('•', max(8, strlen($secret) - 4)) . substr($secret, -4) : '',
            'is_configured' => $enabled && $keyId !== '' && $secret !== '',
        ];
    }

    public static function encryptSecret(string $plain): string
    {
        return Crypt::encryptString(trim($plain));
    }

    public static function decryptSecret(?string $enc): string
    {
        if (!$enc) {
            return '';
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable $e) {
            return '';
        }
    }

    public static function testCredentials(string $keyId, string $secret): array
    {
        $keyId  = trim($keyId);
        $secret = trim($secret);

        if ($keyId === '' || $secret === '') {
            return ['ok' => false, 'error' => 'Please save both Razorpay Key ID and Key Secret first.'];
        }

        try {
            $resp = self::httpClient($keyId, $secret)
                ->timeout(10)
                ->get('https://api.razorpay.com/v1/orders', ['count' => 1]);

            if ($resp->successful()) {
                return ['ok' => true, 'msg' => 'Connected to Razorpay successfully! Your API Key and Secret Key are valid.'];
            }
            $msg = $resp->json('error.description') ?: ('Authentication failed (HTTP ' . $resp->status() . ').');
            return ['ok' => false, 'error' => $msg];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Connection error: ' . $e->getMessage()];
        }
    }

    public static function testConnection(): array
    {
        return self::testCredentials(self::getKeyId(), self::getDecryptedSecret());
    }

    private static function httpClient(string $keyId, string $secret)
    {
        $client = Http::withBasicAuth($keyId, $secret)->acceptJson();

        $configured = (string) (env('RAZORPAY_CA_BUNDLE') ?: ini_get('curl.cainfo') ?: ini_get('openssl.cafile'));
        if ($configured !== '' && is_file($configured)) {
            return $client->withOptions(['verify' => $configured]);
        }

        // Local Windows/XAMPP fallback when php.ini has no CA bundle configured (keeps TLS verification ON)
        $candidates = [
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $client->withOptions(['verify' => $path]);
            }
        }

        return $client;
    }

    private static function getSetting(string $key, string $default = ''): string
    {
        try {
            $row = PlatformSetting::where('setting_key', $key)->first();
            return $row ? (string) $row->setting_value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private static function getDecryptedSecret(): string
    {
        $enc = self::getSetting(self::KEY_SECRET, '');
        if ($enc === '') {
            return '';
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
