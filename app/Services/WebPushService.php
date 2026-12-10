<?php

namespace App\Services;

use App\Models\NotificationSubscriber;
use App\Models\StoreNotification;

class WebPushService
{
    public static function getVapidKeys(): ?array
    {
        $path = base_path(env('VAPID_KEYS_PATH', 'storage/app/vapid_keys.json'));
        if (!is_file($path)) {
            $path = storage_path('app/vapid_keys.json');
        }
        if (!is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || empty($decoded['public_key'])) {
            return null;
        }

        return $decoded;
    }

    /**
     * Save store notification and dispatch background Web Push using minishlink/web-push.
     */
    public static function sendStorePush(
        int $vendorId,
        string $title,
        string $body,
        string $notifType = 'custom',
        string $targetUrl = ''
    ): array {
        $notif = StoreNotification::create([
            'vendor_id'  => $vendorId,
            'notif_type' => $notifType,
            'title'      => $title,
            'body'       => $body,
            'target_url' => $targetUrl,
            'is_active'  => 1,
        ]);

        $sent = 0;
        $keys = self::getVapidKeys();
        $subs = NotificationSubscriber::where('vendor_id', $vendorId)
            ->where('push_endpoint', '!=', '')
            ->get();

        if ($keys && $subs->isNotEmpty() && class_exists(\Minishlink\WebPush\WebPush::class)) {
            try {
                $auth = [
                    'VAPID' => [
                        'subject'    => $keys['subject'] ?? 'mailto:support@kartiora.com',
                        'publicKey'  => $keys['public_key'],
                        'privateKey' => $keys['private_key'] ?? '',
                    ],
                ];
                $webPush = new \Minishlink\WebPush\WebPush($auth);
                $payload = json_encode([
                    'id'         => $notif->id,
                    'title'      => $title,
                    'body'       => $body,
                    'notif_type' => $notifType,
                    'target_url' => $targetUrl,
                ]);

                foreach ($subs as $sub) {
                    $subscription = \Minishlink\WebPush\Subscription::create([
                        'endpoint'        => $sub->push_endpoint,
                        'publicKey'       => $sub->push_p256dh ?: null,
                        'authToken'       => $sub->push_auth ?: null,
                        'contentEncoding' => 'aes128gcm',
                    ]);
                    $webPush->queueNotification($subscription, $payload);
                }

                foreach ($webPush->flush() as $report) {
                    if ($report->isSuccess()) {
                        $sent++;
                    }
                }
            } catch (\Throwable $e) {
                // Non-fatal: notification is still stored in DB for foreground polling
            }
        }

        return ['id' => $notif->id, 'sent' => $sent];
    }
}
