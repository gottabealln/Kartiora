<?php

namespace App\Services;

use App\Models\Buyer;
use App\Models\BuyerLoyaltyPoint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public static function getOrderStatuses(): array
    {
        return [
            'placed'           => ['label' => 'Order Placed',     'bg' => '#EBF2FF', 'color' => '#003B95', 'icon' => 'bi-receipt',           'step' => 1],
            'confirmed'        => ['label' => 'Confirmed',        'bg' => '#E0F2FE', 'color' => '#0369A1', 'icon' => 'bi-check2-circle',     'step' => 2],
            'packed'           => ['label' => 'Packed',           'bg' => '#FEF3C7', 'color' => '#B45309', 'icon' => 'bi-box-seam-fill',     'step' => 3],
            'shipped'          => ['label' => 'Shipped',          'bg' => '#FFF2E6', 'color' => '#D95800', 'icon' => 'bi-truck',             'step' => 4],
            'out_for_delivery' => ['label' => 'Out for Delivery', 'bg' => '#F3E8FF', 'color' => '#7C3AED', 'icon' => 'bi-geo-alt-fill',      'step' => 5],
            'delivered'        => ['label' => 'Delivered',        'bg' => '#ECFDF5', 'color' => '#047857', 'icon' => 'bi-bag-check-fill',    'step' => 6],
            'cancelled'        => ['label' => 'Cancelled',        'bg' => '#FEF2F2', 'color' => '#DC2626', 'icon' => 'bi-x-circle-fill',     'step' => 0],
        ];
    }

    public static function getOrderStatusMeta(string $status): array
    {
        $all = self::getOrderStatuses();
        return $all[$status] ?? $all['placed'];
    }

    public static function generateOrderCode(): string
    {
        $year = date('Y');
        for ($i = 0; $i < 8; $i++) {
            $code = 'SB-' . $year . '-' . random_int(1000, 9999);
            if (!Order::where('order_code', $code)->exists()) {
                return $code;
            }
        }
        return 'SB-' . $year . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    public static function generateDemoTrackingNumber(string $courierName = ''): string
    {
        $prefix = 'SR';
        $lower  = strtolower($courierName);
        if (str_contains($lower, 'delhivery')) {
            $prefix = 'DLV';
        } elseif (str_contains($lower, 'bluedart')) {
            $prefix = 'BD';
        } elseif (str_contains($lower, 'xpress')) {
            $prefix = 'XB';
        } elseif (str_contains($lower, 'dtdc')) {
            $prefix = 'DT';
        }
        return $prefix . random_int(10000000, 99999999) . 'IN';
    }

    public static function getDemoTrackingTimeline(array $order): array
    {
        $status    = $order['status'] ?? 'placed';
        $meta      = self::getOrderStatusMeta($status);
        $step      = $meta['step'];
        $createdTs = !empty($order['created_at']) ? strtotime((string) $order['created_at']) : time();
        $shippedTs = !empty($order['shipped_at']) ? strtotime((string) $order['shipped_at']) : ($createdTs + 43200);
        $city      = trim((string) ($order['city'] ?? '')) ?: 'Destination City';
        $courier   = trim((string) ($order['courier_name'] ?? '')) ?: 'Kartiora Logistics (Demo API)';
        $note      = trim((string) ($order['tracking_note'] ?? ''));

        return [
            [
                'key'     => 'placed',
                'title'   => 'Order Placed',
                'desc'    => 'Order ' . ($order['order_code'] ?? '') . ' received by seller storefront.',
                'time'    => date('d M Y, h:i A', $createdTs),
                'done'    => $step >= 1,
                'current' => $step === 1,
            ],
            [
                'key'     => 'confirmed',
                'title'   => 'Order Confirmed',
                'desc'    => 'Seller verified inventory and accepted your order.',
                'time'    => $step >= 2 ? date('d M Y, h:i A', $createdTs + 3600) : 'Pending',
                'done'    => $step >= 2,
                'current' => $step === 2,
            ],
            [
                'key'     => 'packed',
                'title'   => 'Packed & Ready for Pickup',
                'desc'    => 'Package sealed and shipping label generated via Demo Courier API.',
                'time'    => $step >= 3 ? date('d M Y, h:i A', $createdTs + 14400) : 'Pending',
                'done'    => $step >= 3,
                'current' => $step === 3,
            ],
            [
                'key'     => 'shipped',
                'title'   => 'Shipped via ' . $courier,
                'desc'    => $note !== '' ? $note : 'Picked up by courier partner and departed origin sorting facility.',
                'time'    => $step >= 4 ? date('d M Y, h:i A', $shippedTs) : 'Awaiting dispatch',
                'done'    => $step >= 4,
                'current' => $step === 4,
            ],
            [
                'key'     => 'out_for_delivery',
                'title'   => 'Out for Delivery in ' . $city,
                'desc'    => 'Delivery executive is on the way to your address.',
                'time'    => $step >= 5 ? date('d M Y, h:i A', $shippedTs + 36000) : 'Upcoming',
                'done'    => $step >= 5,
                'current' => $step === 5,
            ],
            [
                'key'     => 'delivered',
                'title'   => 'Delivered',
                'desc'    => 'Package handed over to recipient.',
                'time'    => $step >= 6 ? (!empty($order['delivered_at']) ? date('d M Y, h:i A', strtotime((string) $order['delivered_at'])) : date('d M Y, h:i A', $shippedTs + 50400)) : 'Est. ' . date('d M Y', $createdTs + 3 * 86400),
                'done'    => $step >= 6,
                'current' => $step === 6,
            ],
        ];
    }

    /**
     * Exact legacy port of api/place_order.php wrapped in a DB transaction.
     */
    public static function placeOrder(array $data, ?int $authenticatedBuyerId = null): array
    {
        $vendorId        = (int) ($data['vendor_id'] ?? 0);
        $buyerName       = trim((string) ($data['buyer_name'] ?? ''));
        $buyerEmail      = strtolower(trim((string) ($data['buyer_email'] ?? '')));
        $buyerPhone      = trim((string) ($data['buyer_phone'] ?? ''));
        $shippingAddress = trim((string) ($data['shipping_address'] ?? ''));
        $city            = trim((string) ($data['city'] ?? ''));
        $state           = trim((string) ($data['state'] ?? ''));
        $pincode         = trim((string) ($data['pincode'] ?? ''));
        $paymentMethod   = trim((string) ($data['payment_method'] ?? 'cod')) ?: 'cod';
        $items           = $data['items'] ?? [];

        if ($vendorId <= 0 || $buyerName === '' || $buyerPhone === '' || $shippingAddress === '' || !is_array($items) || count($items) === 0) {
            return ['status' => 400, 'body' => ['ok' => false, 'error' => 'Please fill your name, phone, delivery address, and select at least one item.']];
        }

        $vendor = Vendor::find($vendorId);
        if (!$vendor) {
            return ['status' => 404, 'body' => ['ok' => false, 'error' => 'Store not found.']];
        }

        $buyerId = $authenticatedBuyerId;
        if ($buyerId === null && $buyerEmail !== '') {
            $buyerRow = Buyer::whereRaw('LOWER(email) = ?', [$buyerEmail])->first();
            if ($buyerRow) {
                $buyerId = (int) $buyerRow->id;
            }
        }

        $resolvedItems = [];
        $totalAmount   = 0.0;

        foreach ($items as $item) {
            $pid = (int) ($item['id'] ?? 0);
            $qty = max(1, (int) ($item['qty'] ?? 1));
            if ($pid <= 0) {
                continue;
            }
            $prod = Product::where('id', $pid)->where('vendor_id', $vendorId)->first();
            if ($prod) {
                $unit = (float) $prod->price;
                $totalAmount += ($unit * $qty);
                $resolvedItems[] = [
                    'product_id'       => (int) $prod->id,
                    'product_name'     => $prod->name,
                    'selected_options' => substr(trim((string) ($item['selected_options'] ?? '')), 0, 250),
                    'unit_price'       => $unit,
                    'quantity'         => $qty,
                    'image_path'       => $prod->image_path ?? '',
                ];
            }
        }

        if (count($resolvedItems) === 0) {
            return ['status' => 400, 'body' => ['ok' => false, 'error' => 'Selected products could not be found.']];
        }

        $orderCode      = self::generateOrderCode();
        $reqRedeemPts   = max(0, (int) ($data['redeem_points'] ?? 0));
        $paymentRef     = trim((string) ($data['payment_ref'] ?? ''));
        $paymentStatus  = $paymentRef !== '' ? 'paid' : (strtolower($paymentMethod) === 'cod' ? 'cod' : 'pending');
        $pointsRedeemed = 0;
        $loyaltyDisc    = 0.0;
        $stockError     = null;

        $result = DB::transaction(function () use (
            $vendor, $vendorId, $buyerId, $buyerName, $buyerEmail, $buyerPhone,
            $shippingAddress, $city, $state, $pincode, $paymentMethod, $paymentStatus, $paymentRef,
            $resolvedItems, $totalAmount, $orderCode, $reqRedeemPts, &$pointsRedeemed, &$loyaltyDisc, &$stockError
        ) {
            // Atomic stock validation & deduction with row-level lock to prevent overselling
            foreach ($resolvedItems as $ri) {
                $lockedProd = Product::where('id', $ri['product_id'])
                    ->where('vendor_id', $vendorId)
                    ->lockForUpdate()
                    ->first();
                if (!$lockedProd || (int) $lockedProd->stock < (int) $ri['quantity']) {
                    $avail = $lockedProd ? (int) $lockedProd->stock : 0;
                    $stockError = "Insufficient stock for {$ri['product_name']} (only {$avail} left).";
                    return null;
                }
                $lockedProd->decrement('stock', (int) $ri['quantity']);
            }

            if ($reqRedeemPts > 0) {
                $lCfg = LoyaltyService::getSettings($vendorId, (string) $vendor->name);
                $cleanPhone = preg_replace('/\s+/', '', trim($buyerPhone));
                if (!empty($lCfg['is_enabled']) && $cleanPhone !== '') {
                    $balRow = BuyerLoyaltyPoint::where('vendor_id', $vendorId)
                        ->where('buyer_phone', $cleanPhone)
                        ->lockForUpdate()
                        ->first();
                    $availPts = $balRow ? (int) $balRow->points_balance : 0;
                    $redCalc  = LoyaltyService::calculateRedemption($lCfg, $totalAmount, $reqRedeemPts, $availPts);
                    $pointsRedeemed = $redCalc['points_used'];
                    $loyaltyDisc    = $redCalc['discount_amount'];
                    $totalAmount    = $redCalc['final_total'];
                }
            }

            $order = Order::create([
                'order_code'       => $orderCode,
                'vendor_id'        => $vendorId,
                'buyer_id'         => $buyerId,
                'buyer_name'       => $buyerName,
                'buyer_email'      => $buyerEmail,
                'buyer_phone'      => $buyerPhone,
                'shipping_address' => $shippingAddress,
                'city'             => $city,
                'state'            => $state,
                'pincode'          => $pincode,
                'payment_method'   => $paymentMethod,
                'payment_status'   => $paymentStatus,
                'payment_ref'      => $paymentRef !== '' ? $paymentRef : null,
                'total_amount'     => $totalAmount,
                'status'           => 'placed',
                'tracking_note'    => 'Order received — awaiting seller confirmation' . ($loyaltyDisc > 0 ? (' (Loyalty discount ₹' . number_format($loyaltyDisc, 2) . ' applied)') : ''),
            ]);

            foreach ($resolvedItems as $ri) {
                OrderItem::create([
                    'order_id'         => $order->id,
                    'product_id'       => $ri['product_id'],
                    'product_name'     => $ri['product_name'],
                    'selected_options' => $ri['selected_options'],
                    'unit_price'       => $ri['unit_price'],
                    'quantity'         => $ri['quantity'],
                    'image_path'       => $ri['image_path'],
                ]);
            }

            if ($pointsRedeemed > 0) {
                LoyaltyService::adjustPoints(
                    $vendorId,
                    $buyerName,
                    $buyerPhone,
                    $buyerEmail,
                    'redeem',
                    $pointsRedeemed,
                    'Redeemed ₹' . number_format($loyaltyDisc, 2) . ' discount on order ' . $orderCode,
                    $orderCode
                );
            }

            $pointsEarned = LoyaltyService::awardPointsForOrder(
                $vendorId,
                $buyerName,
                $buyerEmail,
                $buyerPhone,
                $totalAmount,
                $orderCode
            );

            // Snapshot multi-tier reseller commissions in integer paise (idempotent)
            if ($paymentStatus === 'paid' || $paymentStatus === 'cod') {
                CommissionService::recordOrderCommission($order);
            }

            return [
                'ok'               => true,
                'order_code'       => $orderCode,
                'points_redeemed'  => $pointsRedeemed,
                'loyalty_discount' => $loyaltyDisc,
                'points_earned'    => $pointsEarned,
                'total_amount'     => $totalAmount,
                'track_url'        => 'track?order=' . urlencode($orderCode) . '&store=' . urlencode($vendor->subdomain),
            ];
        });

        if ($stockError !== null || $result === null) {
            return ['status' => 409, 'body' => ['ok' => false, 'error' => $stockError ?: 'Item out of stock.']];
        }

        return ['status' => 200, 'body' => $result];
    }
}
