<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BuyerLoyaltyPoint;
use App\Models\Product;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderApiController extends Controller
{
    /**
     * Compute authoritative order subtotal on the server from DB product prices (never trust client totals).
     */
    private function computeServerSubtotal(int $vendorId, array $items): float
    {
        $total = 0.0;
        foreach ($items as $it) {
            $pid = (int) ($it['id'] ?? $it['product_id'] ?? 0);
            $qty = max(1, min(99, (int) ($it['qty'] ?? 1)));
            if ($pid <= 0) continue;
            $prod = Product::where('id', $pid)->where('vendor_id', $vendorId)->where('is_active', true)->first();
            if ($prod) {
                $total += ((float) $prod->price) * $qty;
            }
        }
        return round($total, 2);
    }

    /**
     * Compute server-verified loyalty redemption for the logged-in buyer at a single vendor.
     */
    private function computeLoyaltyRedemption(int $vendorId, float $subtotal, int $requestedPoints): array
    {
        if ($requestedPoints <= 0 || $subtotal <= 0 || !Auth::guard('buyer')->check()) {
            return ['points' => 0, 'discount' => 0.0];
        }
        $cfg = LoyaltyService::getSettings($vendorId);
        if (empty($cfg['is_enabled'])) {
            return ['points' => 0, 'discount' => 0.0];
        }
        $minRedeem = max(1, (int) ($cfg['min_redeem_points'] ?? 50));
        if ($requestedPoints < $minRedeem) {
            return ['points' => 0, 'discount' => 0.0];
        }

        $buyer  = Auth::guard('buyer')->user();
        $bPhone = preg_replace('/\s+/', '', trim((string) ($buyer->phone ?? '')));
        $bEmail = strtolower(trim((string) ($buyer->email ?? '')));
        $lpRow  = BuyerLoyaltyPoint::where('vendor_id', $vendorId)
            ->where(function ($q) use ($bPhone, $bEmail) {
                if ($bPhone !== '') $q->where('buyer_phone', $bPhone);
                if ($bEmail !== '') $q->orWhereRaw('LOWER(buyer_email) = ?', [$bEmail]);
            })
            ->first();

        $balance = $lpRow ? (int) $lpRow->points_balance : 0;
        if ($balance < $minRedeem) {
            return ['points' => 0, 'discount' => 0.0];
        }

        $ptVal     = max(0.01, (float) ($cfg['point_value_inr'] ?? 1.0));
        $maxPct    = max(1, min(100, (int) ($cfg['max_redeem_percent'] ?? 20)));
        $maxInr    = round($subtotal * ($maxPct / 100), 2);
        $maxPts    = (int) floor($maxInr / $ptVal);
        $usePts    = min($requestedPoints, $balance, $maxPts);
        if ($usePts < $minRedeem) {
            return ['points' => 0, 'discount' => 0.0];
        }
        $discount  = round(min($subtotal - 1, $usePts * $ptVal), 2);
        if ($discount <= 0) {
            return ['points' => 0, 'discount' => 0.0];
        }
        return ['points' => $usePts, 'discount' => $discount];
    }

    /**
     * Step 1: POST /api/order-payment/init — Create a single-use, server-priced payment intent.
     */
    public function initPayment(Request $request)
    {
        $vendorId = (int) $request->input('vendor_id', 0);
        $method   = strtolower(trim((string) $request->input('payment_method', 'upi')));
        $items    = $request->input('items', []);

        if ($vendorId <= 0 || !is_array($items) || empty($items)) {
            return response()->json(['ok' => false, 'error' => 'Invalid cart items.'], 422);
        }

        $subtotal = $this->computeServerSubtotal($vendorId, $items);
        if ($subtotal <= 0) {
            return response()->json(['ok' => false, 'error' => 'Unable to verify product prices.'], 422);
        }
        $redeem   = $this->computeLoyaltyRedemption($vendorId, $subtotal, (int) $request->input('redeem_points', 0));
        $amount   = max(1.0, round($subtotal - $redeem['discount'], 2));

        $intentId = 'pi_' . bin2hex(random_bytes(12));
        $driver   = PaymentGatewayService::driver();
        $rzpOrderId = null;
        $rzpKeyId   = null;
        $amountPaise = (int) round($amount * 100);

        if ($driver === 'razorpay') {
            $rzp = PaymentGatewayService::createRazorpayOrder($amount, $intentId);
            if (!$rzp['ok']) {
                return response()->json(['ok' => false, 'error' => $rzp['error']], 502);
            }
            $rzpOrderId  = $rzp['order_id'];
            $rzpKeyId    = $rzp['key_id'];
            $amountPaise = $rzp['amount_paise'];
        }

        $intents  = session('order_payment_intents', []);
        // Prune expired intents (> 15 mins)
        $now = time();
        $intents = array_filter($intents, fn ($row) => ($row['expires_at'] ?? 0) > $now);

        $intents[$intentId] = [
            'vendor_id'         => $vendorId,
            'amount'            => $amount,
            'method'            => $method,
            'driver'            => $driver,
            'razorpay_order_id' => $rzpOrderId,
            'paid'              => false,
            'ref'               => null,
            'expires_at'        => $now + 900,
        ];
        session(['order_payment_intents' => $intents]);

        return response()->json([
            'ok'                => true,
            'intent_id'         => $intentId,
            'amount'            => $amount,
            'amount_paise'      => $amountPaise,
            'driver'            => $driver,
            'sandbox'           => $driver !== 'razorpay',
            'razorpay_order_id' => $rzpOrderId,
            'razorpay_key_id'   => $rzpKeyId,
        ]);
    }

    /**
     * Step 2: POST /api/order-payment/verify — Process sandbox/Razorpay payment & issue HMAC signature.
     */
    public function verifyPayment(Request $request)
    {
        $intentId = trim((string) $request->input('intent_id', ''));
        $intents  = session('order_payment_intents', []);

        if ($intentId === '' || empty($intents[$intentId])) {
            return response()->json(['ok' => false, 'error' => 'Payment session expired. Please try again.'], 422);
        }

        $intent = $intents[$intentId];
        if (($intent['expires_at'] ?? 0) < time()) {
            unset($intents[$intentId]);
            session(['order_payment_intents' => $intents]);
            return response()->json(['ok' => false, 'error' => 'Payment session expired. Please try again.'], 422);
        }

        $method = (string) ($intent['method'] ?? 'upi');
        $driver = (string) ($intent['driver'] ?? PaymentGatewayService::driver());

        if ($driver === 'razorpay') {
            $rzpOrderId = trim((string) $request->input('razorpay_order_id', ''));
            $rzpPayId   = trim((string) $request->input('razorpay_payment_id', ''));
            $rzpSig     = trim((string) $request->input('razorpay_signature', ''));

            if ($rzpOrderId !== (string) ($intent['razorpay_order_id'] ?? '') || !PaymentGatewayService::verifyRazorpaySignature($rzpOrderId, $rzpPayId, $rzpSig)) {
                return response()->json(['ok' => false, 'error' => 'Razorpay payment signature verification failed.'], 402);
            }
            $charge = ['ok' => true, 'ref' => $rzpPayId, 'error' => null];
        } else {
            $charge = PaymentGatewayService::charge((float) $intent['amount'], $method, [
                'card_number' => (string) $request->input('card_number', ''),
                'upi_id'      => (string) $request->input('upi_id', ''),
            ]);
        }

        if (!$charge['ok']) {
            return response()->json(['ok' => false, 'error' => $charge['error'] ?: 'Payment declined.'], 402);
        }

        $intent['paid'] = true;
        $intent['ref']  = $charge['ref'];
        $intents[$intentId] = $intent;
        session(['order_payment_intents' => $intents]);

        $signature = hash_hmac(
            'sha256',
            $intentId . '|' . $intent['vendor_id'] . '|' . number_format((float) $intent['amount'], 2, '.', '') . '|' . $charge['ref'],
            (string) config('app.key')
        );

        return response()->json([
            'ok'                => true,
            'intent_id'         => $intentId,
            'payment_ref'       => $charge['ref'],
            'payment_signature' => $signature,
        ]);
    }

    /**
     * Step 3: POST /api/place_order — Enforces verified payment for non-COD orders before creating the order.
     */
    public function placeOrder(Request $request)
    {
        // Mandatory buyer account to place an order
        if (!Auth::guard('buyer')->check()) {
            return response()->json([
                'ok'    => false,
                'error' => 'Please sign in or create a buyer account to place an order.',
            ], 401);
        }

        $data = $request->all();
        if (empty($data)) {
            $decoded = json_decode($request->getContent() ?: '', true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        if (isset($data['items']) && is_string($data['items'])) {
            $decodedItems = json_decode($data['items'], true);
            if (is_array($decodedItems)) {
                $data['items'] = $decodedItems;
            }
        }

        $method   = strtolower(trim((string) ($data['payment_method'] ?? 'cod')));
        $vendorId = (int) ($data['vendor_id'] ?? 0);
        $items    = is_array($data['items'] ?? null) ? $data['items'] : [];
        $upiUtr   = preg_replace('/\s+/', '', trim((string) ($data['upi_utr'] ?? '')));

        $isManualUpiFlow = ($method === 'upi');
        $upiScreenshotPath = null;

        if ($isManualUpiFlow) {
            if (!preg_match('/^\d{12}$/', $upiUtr)) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'Please enter a valid 12-digit UPI Transaction Number / UTR to place your order.',
                ], 422);
            }
            if ($request->hasFile('upi_screenshot')) {
                $upErr = null;
                $savedPath = \App\Services\UploadService::handleImageUpload($request->file('upi_screenshot'), 'upi_proofs', $upErr);
                if ($upErr) {
                    return response()->json(['ok' => false, 'error' => $upErr], 422);
                }
                $upiScreenshotPath = $savedPath;
            }
            $data['payment_ref'] = $upiUtr;
        } elseif ($method !== 'cod' && $method !== 'cash on delivery') {
            $intentId  = trim((string) ($data['payment_intent_id'] ?? ''));
            $signature = trim((string) ($data['payment_signature'] ?? ''));
            $intents   = session('order_payment_intents', []);

            if ($intentId === '' || empty($intents[$intentId])) {
                return response()->json(['ok' => false, 'error' => 'Payment required before confirming this order.'], 402);
            }

            $intent = $intents[$intentId];
            $serverSubtotal = $this->computeServerSubtotal($vendorId, $items);
            $redeemCheck    = $this->computeLoyaltyRedemption($vendorId, $serverSubtotal, (int) ($data['redeem_points'] ?? 0));
            $serverAmount   = max(1.0, round($serverSubtotal - $redeemCheck['discount'], 2));

            if (
                empty($intent['paid'])
                || ($intent['expires_at'] ?? 0) < time()
                || (int) $intent['vendor_id'] !== $vendorId
                || abs((float) $intent['amount'] - $serverAmount) > 0.01
            ) {
                return response()->json(['ok' => false, 'error' => 'Payment verification failed or cart changed. Please pay again.'], 402);
            }

            $expectedSig = hash_hmac(
                'sha256',
                $intentId . '|' . $intent['vendor_id'] . '|' . number_format((float) $intent['amount'], 2, '.', '') . '|' . (string) $intent['ref'],
                (string) config('app.key')
            );

            if (!hash_equals($expectedSig, $signature)) {
                return response()->json(['ok' => false, 'error' => 'Invalid payment signature.'], 403);
            }

            // Consume single-use intent immediately so it can never be replayed
            unset($intents[$intentId]);
            session(['order_payment_intents' => $intents]);
            $data['payment_ref'] = $intent['ref'];
        }

        $buyerId = Auth::guard('buyer')->check() ? (int) Auth::guard('buyer')->id() : null;
        // Loyalty point deduction is handled atomically inside OrderService::placeOrder()
        $res = OrderService::placeOrder($data, $buyerId);

        if (($res['status'] ?? 500) < 300) {
            $orderCode = (string) ($res['body']['order_code'] ?? $res['body']['order']['order_code'] ?? '');
            if ($orderCode !== '') {
                $orderModel = \App\Models\Order::where('order_code', $orderCode)->first();
                if ($isManualUpiFlow && $orderModel) {
                    $updateCols = [
                        'upi_utr'             => $upiUtr,
                        'upi_approval_status' => 'pending',
                        'payment_status'      => 'pending_approval',
                        'payment_ref'         => $upiUtr,
                    ];
                    if ($upiScreenshotPath && \Illuminate\Support\Facades\Schema::hasColumn('orders', 'upi_screenshot_path')) {
                        $updateCols['upi_screenshot_path'] = $upiScreenshotPath;
                    }
                    $orderModel->update($updateCols);
                    $res['body']['upi_approval_status'] = 'pending';
                    $res['body']['upi_utr'] = $upiUtr;
                    $res['body']['upi_screenshot_url'] = $upiScreenshotPath ? assetUrl($upiScreenshotPath) : null;
                } elseif (!$isManualUpiFlow && $orderModel) {
                    // Auto-generate storefront-branded invoice immediately for confirmed non-UPI orders
                    try {
                        $inv = \App\Services\SellerInvoiceService::generateForOrder($orderModel);
                        if ($inv) {
                            $res['body']['invoice_url'] = '/buyer/invoice/' . urlencode($inv->public_id) . '/download';
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Auto-invoice generation failed on order ' . $orderCode . ': ' . $e->getMessage());
                    }
                }
            }
        }

        return response()->json($res['body'], $res['status']);
    }

    /**
     * GET /api/buyer-upi-alerts — Check for unacknowledged approved/flagged UPI orders for the buyer.
     */
    public function buyerUpiAlerts(Request $request)
    {
        $codes = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('order_codes', '')))));
        $buyerId = Auth::guard('buyer')->check() ? (int) Auth::guard('buyer')->id() : 0;

        if ($buyerId === 0 && empty($codes)) {
            return response()->json(['ok' => true, 'alerts' => []]);
        }

        $q = \App\Models\Order::query()
            ->whereIn('upi_approval_status', ['approved', 'flagged'])
            ->whereNull('buyer_notified_at');

        $q->where(function ($sub) use ($buyerId, $codes) {
            if ($buyerId > 0) {
                $sub->orWhere('buyer_id', $buyerId);
            }
            if (!empty($codes)) {
                $sub->orWhereIn('order_code', array_slice($codes, 0, 20));
            }
        });

        $orders = $q->orderByDesc('updated_at')->limit(5)->get([
            'id', 'order_code', 'vendor_id', 'total_amount', 'upi_utr',
            'upi_approval_status', 'upi_flag_note', 'upi_approved_at',
        ])->map(function ($o) {
            $arr = $o->toArray();
            $inv = \App\Models\SellerInvoice::where('order_id', $o->id)->where('document_type', 'invoice')->first();
            $arr['invoice_url'] = $inv ? ('/buyer/invoice/' . urlencode($inv->public_id) . '/download') : null;
            return $arr;
        });

        return response()->json(['ok' => true, 'alerts' => $orders]);
    }

    /**
     * POST /api/buyer-upi-ack — Mark an approved/flagged UPI dialog as acknowledged by the buyer.
     */
    public function buyerUpiAck(Request $request)
    {
        $code = trim((string) $request->input('order_code', ''));
        if ($code === '') {
            return response()->json(['ok' => false], 422);
        }
        \App\Models\Order::where('order_code', $code)->update(['buyer_notified_at' => now()]);
        return response()->json(['ok' => true]);
    }

    /**
     * POST /api/buyer-upi-resubmit — Re-submit a corrected UTR / Transaction ID for a flagged UPI order.
     */
    public function buyerUpiResubmit(Request $request)
    {
        $code = trim((string) $request->input('order_code', ''));
        $utr  = preg_replace('/\s+/', '', trim((string) $request->input('upi_utr', '')));

        if ($code === '' || !preg_match('/^\d{12}$/', $utr)) {
            return response()->json(['ok' => false, 'error' => 'Please enter a valid 12-digit UPI Transaction Number / UTR.'], 422);
        }

        $order = \App\Models\Order::where('order_code', $code)
            ->where('upi_approval_status', 'flagged')
            ->first();

        if (!$order) {
            return response()->json(['ok' => false, 'error' => 'Order not found or not awaiting resubmission.'], 404);
        }

        $order->update([
            'upi_utr'             => $utr,
            'payment_ref'         => $utr,
            'upi_approval_status' => 'pending',
            'payment_status'      => 'pending_approval',
            'upi_flag_note'       => null,
            'buyer_notified_at'   => null,
        ]);

        return response()->json([
            'ok'  => true,
            'msg' => 'Updated Transaction ID / UTR submitted! The seller will verify it shortly.',
        ]);
    }

    /**
     * POST /api/webhooks/razorpay — Signature-verified Razorpay webhook for payment.captured / payment.failed / refund.processed.
     */
    public function razorpayWebhook(Request $request)
    {
        $secret = trim((string) env('RAZORPAY_WEBHOOK_SECRET', config('services.payments.razorpay.key_secret', '')));
        $sig    = (string) $request->header('X-Razorpay-Signature', '');
        $raw    = (string) $request->getContent();

        if ($secret === '' || $sig === '' || !hash_equals(hash_hmac('sha256', $raw, $secret), $sig)) {
            return response()->json(['ok' => false, 'error' => 'Invalid webhook signature'], 403);
        }

        $payload = json_decode($raw, true);
        $event   = (string) ($payload['event'] ?? '');
        $payId   = (string) ($payload['payload']['payment']['entity']['id'] ?? '');

        if ($payId !== '') {
            $order = \App\Models\Order::where('payment_ref', $payId)->first();
            if ($order) {
                if ($event === 'payment.captured') {
                    $order->payment_status = 'paid';
                    $order->save();
                } elseif ($event === 'payment.failed') {
                    $order->payment_status = 'failed';
                    $order->save();
                } elseif ($event === 'refund.processed') {
                    $order->payment_status = 'refunded';
                    $order->save();
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
