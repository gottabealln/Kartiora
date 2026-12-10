<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class BuyerProfileController extends Controller
{
    public function show(Request $request)
    {
        $storeSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->query('store', ''))));
        $qs        = $storeSlug !== '' ? ('?store=' . urlencode($storeSlug)) : '';

        if ($request->filled('logout')) {
            Auth::guard('buyer')->logout();
            $request->session()->regenerateToken();
            return redirect('/buyer-profile' . $qs);
        }

        $buyer = Auth::guard('buyer')->check() ? Auth::guard('buyer')->user()->toArray() : null;
        $buyerOrders = [];

        if ($buyer) {
            $orders = Order::query()
                ->join('vendors', 'vendors.id', '=', 'orders.vendor_id')
                ->select('orders.*', 'vendors.name as store_name', 'vendors.subdomain as store_slug')
                ->where(function ($q) use ($buyer) {
                    $q->where('orders.buyer_id', $buyer['id']);
                    if (!empty($buyer['email'])) {
                        $q->orWhere('orders.buyer_email', $buyer['email']);
                    }
                })
                ->orderByDesc('orders.id')
                ->get()
                ->toArray();

            foreach ($orders as &$ord) {
                $ord['items'] = OrderItem::where('order_id', $ord['id'])->get()->toArray();
            }
            unset($ord);
            $buyerOrders = $orders;
        }

        return view('storefront.buyer-profile', [
            'storeSlug'   => $storeSlug,
            'backUrl'     => $storeSlug !== '' ? '/store/' . urlencode($storeSlug) : '/login',
            'backLabel'   => $storeSlug !== '' ? 'Back to Store' : 'Kartiora Home',
            'buyer'       => $buyer,
            'buyerOrders' => $buyerOrders,
            'mode'        => $request->query('mode') === 'signup' ? 'signup' : 'login',
            'flash'       => session('buyer_flash'),
            'error'       => session('error'),
        ]);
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
                $request->session()->regenerate();
                Auth::guard('buyer')->login($buyer);
                return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                    'type' => 'success',
                    'msg'  => 'Welcome back, ' . $buyer->name . '!',
                ]);
            }

            return redirect('/buyer-profile' . $qs)->with('error', 'Invalid email or password. Try the demo buyer account below or create a profile.');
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

            $request->session()->regenerate();
            Auth::guard('buyer')->login($created);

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

            return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                'type' => 'success',
                'msg'  => 'Your buyer profile & delivery address have been saved.',
            ]);
        }

        return redirect('/buyer-profile' . $qs);
    }
}
