<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationSubscriber;
use App\Models\StoreNotification;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function handle(Request $request)
    {
        // GET ?action=vapid_public_key
        if ($request->isMethod('get') && $request->query('action') === 'vapid_public_key') {
            $keys = WebPushService::getVapidKeys();
            return response()->json([
                'ok'         => $keys !== null,
                'public_key' => $keys['public_key'] ?? '',
            ]);
        }

        // POST: Subscribe buyer device
        if ($request->isMethod('post')) {
            $data = $request->all();
            if (empty($data)) {
                $decoded = json_decode($request->getContent() ?: '', true);
                if (is_array($decoded)) $data = $decoded;
            }

            $vendorId = (int) ($data['vendor_id'] ?? 0);
            $token    = trim((string) ($data['subscriber_token'] ?? ''));
            $device   = substr(trim((string) ($data['device_label'] ?? 'Web Browser')), 0, 110);
            $endpoint = trim((string) ($data['push_endpoint'] ?? ''));
            $p256dh   = trim((string) ($data['push_p256dh'] ?? ''));
            $auth     = trim((string) ($data['push_auth'] ?? ''));

            if ($vendorId <= 0 || $token === '') {
                return response()->json(['ok' => false, 'error' => 'Invalid subscription request.'], 400);
            }

            NotificationSubscriber::updateOrCreate(
                ['vendor_id' => $vendorId, 'subscriber_token' => $token],
                [
                    'device_label'  => $device,
                    'push_endpoint' => $endpoint,
                    'push_p256dh'   => $p256dh,
                    'push_auth'     => $auth,
                ]
            );

            $latestId = (int) (StoreNotification::where('vendor_id', $vendorId)->where('is_active', 1)->max('id') ?? 0);

            return response()->json([
                'ok'              => true,
                'latest_id'       => $latestId,
                'background_push' => $endpoint !== '',
            ]);
        }

        // GET ?endpoint=... (Called by Service Worker in background)
        if ($request->filled('endpoint')) {
            $ep = trim((string) $request->query('endpoint'));
            $row = NotificationSubscriber::query()
                ->join('store_notifications as n', function ($join) {
                    $join->on('n.vendor_id', '=', 'notification_subscribers.vendor_id')
                        ->where('n.is_active', '=', 1);
                })
                ->join('vendors as v', 'v.id', '=', 'notification_subscribers.vendor_id')
                ->where('notification_subscribers.push_endpoint', $ep)
                ->orderByDesc('n.id')
                ->select('n.id', 'n.notif_type', 'n.title', 'n.body', 'n.target_url', 'v.name as store_name')
                ->first();

            return response()->json(['ok' => true, 'notification' => $row ? $row->toArray() : null]);
        }

        // GET ?vendor_id=...&since_id=...
        $vendorId = (int) $request->query('vendor_id', 0);
        $sinceId  = (int) $request->query('since_id', 0);

        if ($vendorId <= 0) {
            return response()->json(['ok' => true, 'notifications' => [], 'latest_id' => 0]);
        }

        $q = StoreNotification::where('vendor_id', $vendorId)->where('is_active', 1);
        if ($sinceId > 0) {
            $rows = (clone $q)->where('id', '>', $sinceId)->orderBy('id')->limit(10)
                ->get(['id', 'notif_type', 'title', 'body', 'target_url', 'created_at'])->toArray();
        } else {
            $rows = (clone $q)->orderByDesc('id')->limit(10)
                ->get(['id', 'notif_type', 'title', 'body', 'target_url', 'created_at'])->toArray();
        }

        $latestId = (int) ($q->max('id') ?? 0);

        return response()->json([
            'ok'            => true,
            'latest_id'     => $latestId,
            'notifications' => $rows,
        ]);
    }
}
