<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderApiController extends Controller
{
    public function placeOrder(Request $request)
    {
        $data = $request->all();
        if (empty($data)) {
            $decoded = json_decode($request->getContent() ?: '', true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        $buyerId = Auth::guard('buyer')->check() ? (int) Auth::guard('buyer')->id() : null;
        $res = OrderService::placeOrder($data, $buyerId);

        return response()->json($res['body'], $res['status']);
    }
}
