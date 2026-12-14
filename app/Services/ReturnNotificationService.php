<?php

namespace App\Services;

use App\Models\ReturnRequest;
use App\Models\StoreNotification;
use App\Models\Vendor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReturnNotificationService
{
    public const STATUS_LABELS = [
        'requested'              => 'Return/Replace Requested',
        'approved'               => 'Approved by Seller',
        'pickup_scheduled'       => 'Pickup Scheduled with Delivery Partner',
        'picked_up'              => 'Picked Up by Delivery Partner',
        'received_by_seller'     => 'Item Received by Seller',
        'replacement_dispatched' => 'Replacement Item Dispatched',
        'refunded'               => 'Refund Processed',
        'rejected'               => 'Request Declined',
    ];

    /**
     * Push buyer notifications across In-App, Email, and SMS channels.
     */
    public static function notifyBuyer(Vendor $vendor, ReturnRequest $req): void
    {
        $typeLabel   = $req->request_type === 'replace' ? 'Replacement' : 'Return';
        $statusLabel = self::STATUS_LABELS[$req->status] ?? ucfirst(str_replace('_', ' ', (string) $req->status));
        $title       = "{$typeLabel} Update · {$req->order_code}";
        $body        = "Your {$typeLabel} request for order {$req->order_code} at {$vendor->name} is now: {$statusLabel}."
            . (!empty($req->seller_note) ? " Note: {$req->seller_note}" : '');
        $trackUrl    = '/store/' . urlencode((string) $vendor->subdomain) . '/return/' . urlencode((string) $req->order_code);

        // 1. In-App Store Notification (also appears in Live Sync & Web Push)
        try {
            StoreNotification::create([
                'vendor_id'  => $vendor->id,
                'title'      => $title,
                'body'       => $body,
                'notif_type' => 'order_update',
                'target_url' => $trackUrl,
            ]);
            if (class_exists(WebPushService::class) && method_exists(WebPushService::class, 'broadcastToVendor')) {
                WebPushService::broadcastToVendor((int) $vendor->id, $title, $body, $trackUrl);
            }
        } catch (\Throwable $e) {
            Log::warning('In-app return notification skipped: ' . $e->getMessage());
        }

        // 2. Email Notification
        if (!empty($req->buyer_email) && filter_var($req->buyer_email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::raw($body . "\n\nTrack status: " . url($trackUrl), function ($m) use ($req, $title) {
                    $m->to($req->buyer_email)->subject($title);
                });
            } catch (\Throwable $e) {
                Log::warning('Return email notification skipped: ' . $e->getMessage());
            }
        }

        // 3. SMS Notification (logs cleanly; ready for Twilio / MSG91 / Fast2SMS webhook)
        if (!empty($req->buyer_phone)) {
            Log::info('[SMS DISPATCH] To: ' . $req->buyer_phone . ' | ' . $title . ' — ' . $body);
        }
    }
}
