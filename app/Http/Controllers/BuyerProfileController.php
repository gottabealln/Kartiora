<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\BuyerAddress;
use App\Models\BuyerLoyaltyPoint;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformOffer;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class BuyerProfileController extends Controller
{
    public function show(Request $request)
    {
        $storeSlug    = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->query('store', ''))));
        $activeVendor = $storeSlug !== '' ? Vendor::where('subdomain', $storeSlug)->first() : null;
        $activeVid    = $activeVendor ? (int) $activeVendor->id : 0;
        $allowedViews = ['hub', 'rewards', 'orders', 'coupons', 'wishlist', 'help', 'suggestions', 'settings'];
        $view = in_array($request->query('view'), $allowedViews, true) ? (string) $request->query('view') : 'hub';
        $qs   = $storeSlug !== '' ? ('?store=' . urlencode($storeSlug)) : '';

        if ($request->filled('logout')) {
            Auth::guard('buyer')->logout();
            $request->session()->regenerateToken();
            return redirect('/buyer-profile' . $qs);
        }

        $buyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;
        $buyerOrders        = [];
        $loyaltyBalances    = [];
        $loyaltyTxns        = [];
        $totalLoyaltyPoints = 0;
        $totalLoyaltyInr    = 0.0;
        $expiringPoints     = 0;
        $expiringInr        = 0.0;

        if ($buyer) {
            $ordersQ = Order::query()
                ->join('vendors', 'vendors.id', '=', 'orders.vendor_id')
                ->select('orders.*', 'vendors.name as store_name', 'vendors.subdomain as store_slug')
                ->where(function ($q) use ($buyer) {
                    $q->where('orders.buyer_id', $buyer['id']);
                    if (!empty($buyer['email'])) {
                        $q->orWhere('orders.buyer_email', $buyer['email']);
                    }
                });
            if ($activeVid > 0) {
                $ordersQ->where('orders.vendor_id', $activeVid);
            }
            $orders = $ordersQ->orderByDesc('orders.id')->get()->toArray();

            foreach ($orders as &$ord) {
                $ord['items'] = OrderItem::where('order_id', $ord['id'])->get()->toArray();
                $inv = \App\Models\SellerInvoice::where('order_id', $ord['id'])
                    ->where('document_type', 'invoice')
                    ->first();
                $isConfirmedOrder = ($ord['status'] ?? '') !== 'cancelled' && (
                    in_array(strtolower((string) ($ord['payment_status'] ?? '')), ['paid', 'cod', 'confirmed'], true)
                    || strtolower((string) ($ord['upi_approval_status'] ?? '')) === 'approved'
                    || strtolower((string) ($ord['payment_method'] ?? '')) === 'cod'
                );
                if (!$inv && $isConfirmedOrder) {
                    try {
                        $oModel = Order::find((int) $ord['id']);
                        if ($oModel) {
                            $inv = \App\Services\SellerInvoiceService::issueForOrder($oModel);
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Buyer profile invoice issue failed for order ' . $ord['id'] . ': ' . $e->getMessage());
                    }
                }
                $ord['invoice_url'] = $inv ? ('/buyer/invoice/' . urlencode($inv->public_id) . '/download') : null;
                $ord['invoice_number'] = $inv ? $inv->invoice_number : null;
            }
            unset($ord);
            $buyerOrders = $orders;

            // Load Loyalty Points strictly for the active store (standalone seller isolation)
            $bPhone = preg_replace('/\s+/', '', trim((string) ($buyer['phone'] ?? '')));
            $bEmail = strtolower(trim((string) ($buyer['email'] ?? '')));
            if ($bPhone !== '' || $bEmail !== '') {
                $lpQ = BuyerLoyaltyPoint::query()
                    ->leftJoin('vendors as v', 'v.id', '=', 'buyer_loyalty_points.vendor_id')
                    ->select('buyer_loyalty_points.*', 'v.name as store_name', 'v.subdomain as store_slug', 'v.theme_primary')
                    ->where(function ($q) use ($bPhone, $bEmail) {
                        if ($bPhone !== '') $q->where('buyer_loyalty_points.buyer_phone', $bPhone);
                        if ($bEmail !== '') $q->orWhereRaw('LOWER(buyer_loyalty_points.buyer_email) = ?', [$bEmail]);
                    });
                if ($activeVid > 0) {
                    $lpQ->where('buyer_loyalty_points.vendor_id', $activeVid);
                }
                $lpRows = $lpQ->orderByDesc('buyer_loyalty_points.points_balance')->get();

                foreach ($lpRows as $row) {
                    $cfg = LoyaltyService::getSettings((int) $row->vendor_id, (string) ($row->store_name ?? ''));
                    $pts = (int) $row->points_balance;
                    $inr = round($pts * (float) $cfg['point_value_inr'], 2);
                    $totalLoyaltyPoints += $pts;
                    $totalLoyaltyInr    += $inr;

                    $loyaltyBalances[] = [
                        'vendor_id'        => (int) $row->vendor_id,
                        'store_name'       => (string) ($row->store_name ?: 'Store'),
                        'store_slug'       => (string) ($row->store_slug ?: ''),
                        'theme_primary'    => (string) ($row->theme_primary ?: '#003B95'),
                        'program_name'     => (string) $cfg['program_name'],
                        'points_balance'   => $pts,
                        'inr_value'        => $inr,
                        'point_value_inr'  => (float) $cfg['point_value_inr'],
                        'points_per_100'   => (int) $cfg['points_per_100'],
                        'min_redeem'       => (int) $cfg['min_redeem_points'],
                        'max_redeem_pct'   => (int) $cfg['max_redeem_percent'],
                        'lifetime_earned'  => (int) $row->lifetime_earned,
                        'lifetime_redeemed'=> (int) $row->lifetime_redeemed,
                    ];
                }

                if ($bPhone !== '') {
                    $txnQ = LoyaltyTransaction::query()
                        ->leftJoin('vendors as v', 'v.id', '=', 'loyalty_transactions.vendor_id')
                        ->select('loyalty_transactions.*', 'v.name as store_name', 'v.subdomain as store_slug')
                        ->where('loyalty_transactions.buyer_phone', $bPhone);
                    if ($activeVid > 0) {
                        $txnQ->where('loyalty_transactions.vendor_id', $activeVid);
                    }
                    $loyaltyTxns = $txnQ->orderByDesc('loyalty_transactions.id')
                        ->limit(40)
                        ->get()
                        ->toArray();
                }

                if ($totalLoyaltyPoints > 0) {
                    $expiringPoints = min($totalLoyaltyPoints, max(1, (int) round($totalLoyaltyPoints * 0.4)));
                    $expiringInr    = round($totalLoyaltyInr * ($expiringPoints / max(1, $totalLoyaltyPoints)), 2);
                }
            }
        }

        $activeCoupons = PlatformOffer::where('is_active', true)->orderByDesc('id')->limit(10)->get()->toArray();
        // Standalone seller isolation: never list other stores on a seller's storefront
        $suggestedStores = [];

        $storeProducts = [];
        if ($activeVid > 0) {
            $storeProducts = Product::where('vendor_id', $activeVid)
                ->where('is_active', true)
                ->orderByDesc('id')
                ->get()
                ->map(fn ($p) => [
                    'id'    => (int) $p->id,
                    'name'  => (string) $p->name,
                    'price' => (float) $p->price,
                    'image' => assetUrl((string) $p->image_path) ?: 'https://placehold.co/300x300/EEF4FF/003B95?text=Item',
                    'url'   => '/store/' . urlencode($storeSlug) . '/product/' . (int) $p->id,
                ])
                ->all();
        }

        $themeTemplate = !$buyer
            ? ($request->query('mode') === 'signup' ? 'auth.register' : 'auth.login')
            : match ($view) {
                'orders'   => 'account.orders',
                'wishlist' => 'account.wishlist',
                'settings' => 'account.profile',
                default    => 'account.dashboard',
            };

        return theme_view($themeTemplate, [
            'title'         => ($buyer ? 'My Account' : 'Sign In') . ($activeVendor ? ' — ' . $activeVendor->name : ''),
            'orders'        => $buyerOrders,
            'order_count'   => count($buyerOrders),
            'storeProducts' => $storeProducts,
            'flash'         => session('buyer_flash'),
            'error'         => session('error'),
        ], 'storefront.buyer-profile', [
            'storeProducts'      => $storeProducts,
            'storeSlug'          => $storeSlug,
            'view'               => $view,
            'backUrl'            => $storeSlug !== '' ? '/store/' . urlencode($storeSlug) : '/login',
            'backLabel'          => $storeSlug !== '' ? 'Back to Store' : 'Kartiora Home',
            'buyer'              => $buyer,
            'buyerOrders'        => $buyerOrders,
            'loyaltyBalances'    => $loyaltyBalances,
            'loyaltyTxns'        => $loyaltyTxns,
            'totalLoyaltyPoints' => $totalLoyaltyPoints,
            'totalLoyaltyInr'    => round($totalLoyaltyInr, 2),
            'expiringPoints'     => $expiringPoints,
            'expiringInr'        => $expiringInr,
            'activeCoupons'      => $activeCoupons,
            'suggestedStores'    => $suggestedStores,
            'mode'               => $request->query('mode') === 'signup' ? 'signup' : 'login',
            'flash'              => session('buyer_flash'),
            'error'              => session('error'),
        ], $activeVendor);
    }

    public function handlePost(Request $request)
    {
        $storeSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->query('store', ''))));
        $qs        = $storeSlug !== '' ? ('?store=' . urlencode($storeSlug)) : '';
        $action    = (string) $request->input('action', '');

        if ($action === 'buyer_login') {
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');
            $buyer = Buyer::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($buyer && Hash::check($pass, $buyer->password_hash)) {
                $pendingCheckout = session()->pull('buyer_checkout_redirect');
                $request->session()->regenerate();
                Auth::guard('buyer')->login($buyer);
                if (is_string($pendingCheckout) && str_starts_with($pendingCheckout, '/store/')) {
                    return redirect($pendingCheckout);
                }
                return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                    'type' => 'success',
                    'msg'  => 'Welcome back, ' . $buyer->name . '!',
                ]);
            }

            return redirect('/buyer-profile' . $qs)->with('error', 'Invalid email or password.');
        }

        if ($action === 'buyer_signup') {
            $name  = trim((string) $request->input('name', ''));
            $email = strtolower(trim((string) $request->input('email', '')));
            $pass  = (string) $request->input('password', '');

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                return redirect('/buyer-profile?mode=signup' . ($storeSlug !== '' ? '&store=' . urlencode($storeSlug) : ''))
                    ->with('error', 'Please enter your name, a valid email, and a password (min 6 characters).');
            }

            if (Buyer::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect('/buyer-profile' . $qs)->with('error', 'An account with this email already exists. Please sign in.');
            }

            $created = Buyer::create([
                'name'          => $name,
                'email'         => $email,
                'phone'         => trim((string) $request->input('phone', '')),
                'password_hash' => Hash::make($pass),
                'address_line'  => trim((string) $request->input('address_line', '')),
                'city'          => trim((string) $request->input('city', '')),
                'state'         => trim((string) $request->input('state', '')),
                'pincode'       => trim((string) $request->input('pincode', '')),
                'landmark'      => trim((string) $request->input('landmark', '')),
            ]);

            $pendingCheckout = session()->pull('buyer_checkout_redirect');
            $request->session()->regenerate();
            Auth::guard('buyer')->login($created);

            if (is_string($pendingCheckout) && str_starts_with($pendingCheckout, '/store/')) {
                return redirect($pendingCheckout);
            }

            return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                'type' => 'success',
                'msg'  => 'Buyer profile created! Your shipping details will auto-fill at checkout.',
            ]);
        }

        if ($action === 'update_profile' && Auth::guard('buyer')->check()) {
            $buyer = Auth::guard('buyer')->user();
            $name  = trim((string) $request->input('name', ''));
            if ($name === '') {
                return redirect('/buyer-profile' . $qs)->with('error', 'Full name is required.');
            }

            $buyer->name         = $name;
            $buyer->phone        = trim((string) $request->input('phone', ''));
            $buyer->address_line = trim((string) $request->input('address_line', ''));
            $buyer->city         = trim((string) $request->input('city', ''));
            $buyer->state        = trim((string) $request->input('state', ''));
            $buyer->pincode      = trim((string) $request->input('pincode', ''));
            $buyer->landmark     = trim((string) $request->input('landmark', ''));
            $buyer->save();

            if ($buyer->address_line !== '' && Schema::hasTable('buyer_addresses')) {
                $defaultAddr = BuyerAddress::where('buyer_id', $buyer->id)
                    ->where('is_default', true)
                    ->first();
                $payload = [
                    'full_name'    => $buyer->name,
                    'phone'        => $buyer->phone ?: '',
                    'email'        => $buyer->email ?: '',
                    'address_line' => $buyer->address_line,
                    'city'         => $buyer->city ?: '',
                    'state'        => $buyer->state ?: '',
                    'pincode'      => $buyer->pincode ?: '',
                    'landmark'     => $buyer->landmark ?: '',
                    'is_default'   => true,
                ];
                if ($defaultAddr) {
                    $defaultAddr->update($payload);
                } else {
                    BuyerAddress::create(array_merge(['buyer_id' => $buyer->id], $payload));
                }
            }

            return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                'type' => 'success',
                'msg'  => 'Your buyer profile & delivery address have been saved.',
            ]);
        }

        return redirect('/buyer-profile' . $qs);
    }

    public function saveAddress(Request $request, ?int $id = null)
    {
        if (!Auth::guard('buyer')->check()) {
            return response()->json(['ok' => false, 'error' => 'Please sign in to save delivery addresses.'], 401);
        }

        if (!Schema::hasTable('buyer_addresses')) {
            return response()->json(['ok' => false, 'error' => 'Address book is not initialized yet.'], 503);
        }

        $buyer = Auth::guard('buyer')->user();
        $data = $request->validate([
            'full_name'             => 'required|string|max:120',
            'phone'                 => 'required|string|max:32',
            'email'                 => 'nullable|email|max:180',
            'address_line'          => 'required|string|max:500',
            'city'                  => 'required|string|max:100',
            'state'                 => 'nullable|string|max:100',
            'pincode'               => 'required|string|max:20',
            'landmark'              => 'nullable|string|max:180',
            'delivery_instructions' => 'nullable|string|max:300',
            'is_default'            => 'nullable|boolean',
        ]);

        $targetId = $id ?: (int) $request->input('id', 0);
        $hasExisting = BuyerAddress::where('buyer_id', $buyer->id)->exists();
        $makeDefault = (bool) ($data['is_default'] ?? !$hasExisting);

        if ($makeDefault) {
            BuyerAddress::where('buyer_id', $buyer->id)->update(['is_default' => false]);
        }

        $attrs = [
            'full_name'             => trim((string) $data['full_name']),
            'phone'                 => trim((string) $data['phone']),
            'email'                 => trim((string) ($data['email'] ?? $buyer->email ?? '')),
            'address_line'          => trim((string) $data['address_line']),
            'city'                  => trim((string) $data['city']),
            'state'                 => trim((string) ($data['state'] ?? '')),
            'pincode'               => trim((string) $data['pincode']),
            'landmark'              => trim((string) ($data['landmark'] ?? '')),
            'delivery_instructions' => trim((string) ($data['delivery_instructions'] ?? '')),
            'is_default'            => $makeDefault,
        ];

        if ($targetId > 0) {
            $address = BuyerAddress::where('buyer_id', $buyer->id)->where('id', $targetId)->first();
            if (!$address) {
                return response()->json(['ok' => false, 'error' => 'Address not found.'], 404);
            }
            $address->update($attrs);
        } else {
            $address = BuyerAddress::create(array_merge(['buyer_id' => $buyer->id], $attrs));
        }

        if ($makeDefault || trim((string) ($buyer->address_line ?? '')) === '') {
            $buyer->address_line = $address->address_line;
            $buyer->city         = $address->city;
            $buyer->state        = $address->state;
            $buyer->pincode      = $address->pincode;
            if (trim((string) ($buyer->phone ?? '')) === '' && $address->phone !== '') {
                $buyer->phone = $address->phone;
            }
            $buyer->save();
        }

        return response()->json([
            'ok'      => true,
            'address' => $address->fresh()->toArray(),
        ]);
    }
}
