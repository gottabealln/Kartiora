<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\Vendor;
use App\Services\ReturnNotificationService;
use App\Services\UploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReturnRequestController extends Controller
{
    public function show(Request $request, string $slug, string $orderCode)
    {
        $cleanSlug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($slug)));
        $vendorModel = Vendor::where('subdomain', $cleanSlug)->firstOrFail();
        $vendor = $vendorModel->toArray();

        $order = Order::where('vendor_id', $vendorModel->id)
            ->where('order_code', trim($orderCode))
            ->firstOrFail();

        if (strtolower((string) ($order->status ?? '')) !== 'delivered') {
            return back()->with('return_flash', ['type' => 'danger', 'msg' => 'Return or replacement can only be requested after the order has been delivered.']);
        }

        $items = OrderItem::where('order_id', $order->id)->get()->toArray();
        $existing = ReturnRequest::where('vendor_id', $vendorModel->id)
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        $returnsEnabled = ($vendor['returns_enabled'] ?? true) ? true : false;
        $isDelivered    = strtolower((string) ($order->status ?? '')) === 'delivered';
        $windowDays     = max(1, (int) ($vendor['return_window_days'] ?? 7));
        $orderDate      = $order->updated_at ?: $order->created_at;
        $daysSince      = $orderDate ? (int) now()->diffInDays($orderDate, true) : 0;
        $withinWindow   = $daysSince <= $windowDays;

        return theme_view('account.order-detail', [
            'title'  => 'Return Request — ' . $order->order_code,
            'order'  => $order->toArray(),
            'items'  => $items,
            'flash'  => session('return_flash'),
        ], 'storefront.return-request', [
            'vendor'         => $vendor,
            'logoUrl'        => assetUrl($vendor['logo_path']),
            'order'          => $order->toArray(),
            'items'          => $items,
            'existing'       => $existing ? $existing->toArray() : null,
            'returnsEnabled' => $returnsEnabled,
            'isDelivered'    => $isDelivered,
            'windowDays'     => $windowDays,
            'daysSince'      => $daysSince,
            'withinWindow'   => $withinWindow,
            'statusLabels'   => ReturnNotificationService::STATUS_LABELS,
            'flash'          => session('return_flash'),
        ], $vendorModel);
    }

    public function submit(Request $request, string $slug, string $orderCode)
    {
        $cleanSlug   = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim($slug)));
        $vendorModel = Vendor::where('subdomain', $cleanSlug)->firstOrFail();

        if (!($vendorModel->returns_enabled ?? true)) {
            return back()->with('return_flash', ['type' => 'danger', 'msg' => 'Returns & replacements are currently disabled for this store.']);
        }

        $order = Order::where('vendor_id', $vendorModel->id)
            ->where('order_code', trim($orderCode))
            ->firstOrFail();

        if (strtolower((string) ($order->status ?? '')) !== 'delivered') {
            return back()->with('return_flash', ['type' => 'danger', 'msg' => 'Return or replacement can only be requested after the order has been delivered.']);
        }

        $windowDays = max(1, (int) ($vendorModel->return_window_days ?? 7));
        $orderDate  = $order->updated_at ?: $order->created_at;
        if ($orderDate && now()->diffInDays($orderDate, true) > $windowDays) {
            return back()->with('return_flash', ['type' => 'danger', 'msg' => "The {$windowDays}-day return/replacement window for this order has expired."]);
        }

        $already = ReturnRequest::where('vendor_id', $vendorModel->id)->where('order_id', $order->id)->exists();
        if ($already) {
            return back()->with('return_flash', ['type' => 'warning', 'msg' => 'A return/replacement request has already been submitted for this order.']);
        }

        $reqType = $request->input('request_type') === 'return' ? 'return' : 'replace';
        $reason  = trim((string) $request->input('reason', ''));
        $details = trim((string) $request->input('details', ''));

        if ($reason === '') {
            return back()->withInput()->with('return_flash', ['type' => 'danger', 'msg' => 'Please select a reason for your return or replacement.']);
        }

        $photoPath = null;
        if ($request->hasFile('product_photo')) {
            $err = null;
            $photoPath = UploadService::handleImageUpload($request->file('product_photo'), 'returns', $err);
            if ($err) {
                return back()->withInput()->with('return_flash', ['type' => 'danger', 'msg' => 'Photo error: ' . $err]);
            }
        }

        $videoPath = null;
        if ($request->hasFile('product_video')) {
            $err = null;
            $videoPath = UploadService::handleVideoUpload($request->file('product_video'), 'returns', $err);
            if ($err) {
                return back()->withInput()->with('return_flash', ['type' => 'danger', 'msg' => 'Video error: ' . $err]);
            }
        }

        $buyerId = Auth::guard('buyer')->check() ? (int) Auth::guard('buyer')->id() : $order->buyer_id;

        $created = ReturnRequest::create([
            'vendor_id'    => $vendorModel->id,
            'order_id'     => $order->id,
            'order_code'   => $order->order_code,
            'buyer_id'     => $buyerId,
            'buyer_name'   => $order->buyer_name,
            'buyer_email'  => $order->buyer_email,
            'buyer_phone'  => $order->buyer_phone,
            'request_type' => $reqType,
            'reason'       => $reason,
            'details'      => $details,
            'photo_path'   => $photoPath,
            'video_path'   => $videoPath,
            'status'       => 'requested',
        ]);

        ReturnNotificationService::notifyBuyer($vendorModel, $created);

        return redirect('/store/' . urlencode($vendorModel->subdomain) . '/return/' . urlencode($order->order_code))
            ->with('return_flash', ['type' => 'success', 'msg' => 'Your ' . ($reqType === 'replace' ? 'replacement' : 'return') . ' request has been submitted! You will receive SMS, Email & in-app updates.']);
    }
}
