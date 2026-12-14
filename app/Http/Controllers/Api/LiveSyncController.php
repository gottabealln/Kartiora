<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reseller;
use App\Models\StorefrontContent;
use App\Models\SupportMessage;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LiveSyncController extends Controller
{
    public function poll(Request $request)
    {
        $scope = strtolower(trim((string) $request->query('scope', '')));

        if ($scope === 'seller') {
            $vendor = null;
            if (session('superadmin_auth') && session('superadmin_impersonating_vendor_id')) {
                $vendor = Vendor::find((int) session('superadmin_impersonating_vendor_id'));
            } elseif (Auth::guard('seller')->check()) {
                $vendor = Auth::guard('seller')->user();
            }
            if (!$vendor) {
                return response()->json(['ok' => false], 401);
            }

            $vid = (int) $vendor->id;
            $ordersCount   = Order::where('vendor_id', $vid)->count();
            $latestOrderId = (int) (Order::where('vendor_id', $vid)->max('id') ?? 0);
            $pendingOrders = Order::where('vendor_id', $vid)->where('status', 'pending')->count();
            $latestOrderTs = (string) (Order::where('vendor_id', $vid)->max('updated_at') ?? '');
            $supportCount  = SupportMessage::where('vendor_id', $vid)->count();
            $productsCount = Product::where('vendor_id', $vid)->count();

            $sig = implode('|', [$ordersCount, $latestOrderId, $pendingOrders, $latestOrderTs, $supportCount, $productsCount]);

            return response()->json([
                'ok'             => true,
                'hash'           => md5($sig),
                'orders_count'   => $ordersCount,
                'pending_orders' => $pendingOrders,
                'latest_order'   => $latestOrderId,
            ]);
        }

        if ($scope === 'reseller') {
            $reseller = Auth::guard('reseller')->check() ? Auth::guard('reseller')->user() : null;
            if (!$reseller) {
                return response()->json(['ok' => false], 401);
            }
            $rid = (int) $reseller->id;
            $wallet = (string) $reseller->wallet_balance;
            $vendorsCount = DB::table('vendors')->where('reseller_id', $rid)->count();
            $txnsCount    = DB::table('reseller_wallet_transactions')->where('reseller_id', $rid)->count();
            $msgCount     = DB::table('reseller_support_messages')->where('reseller_id', $rid)->count();
            $sig = implode('|', [$wallet, $vendorsCount, $txnsCount, $msgCount]);

            return response()->json(['ok' => true, 'hash' => md5($sig)]);
        }

        if ($scope === 'superadmin') {
            if (!session('superadmin_auth')) {
                return response()->json(['ok' => false], 401);
            }
            $vendorsCount   = Vendor::count();
            $ordersCount    = Order::count();
            $latestOrderId  = (int) (Order::max('id') ?? 0);
            $resellersCount = Reseller::count();
            $supportCount   = SupportMessage::count();
            $sig = implode('|', [$vendorsCount, $ordersCount, $latestOrderId, $resellersCount, $supportCount]);

            return response()->json(['ok' => true, 'hash' => md5($sig)]);
        }

        if ($scope === 'storefront') {
            $slug = preg_replace('/[^a-z0-9\-]/i', '', strtolower(trim((string) $request->query('slug', ''))));
            if ($slug === '') {
                return response()->json(['ok' => false], 400);
            }
            $vendor = Vendor::where('subdomain', $slug)->first();
            if (!$vendor) {
                return response()->json(['ok' => false], 404);
            }
            $vid = (int) $vendor->id;
            $sfVer = (int) (StorefrontContent::where('vendor_id', $vid)->value('published_version') ?? 0);
            $prodCount = Product::where('vendor_id', $vid)->where('is_active', true)->count();
            $prodTs    = (string) (Product::where('vendor_id', $vid)->max('updated_at') ?? '');
            $sig = implode('|', [$vendor->ui_theme, $vendor->updated_at, $sfVer, $prodCount, $prodTs]);

            return response()->json(['ok' => true, 'hash' => md5($sig)]);
        }

        return response()->json(['ok' => false], 400);
    }
}
