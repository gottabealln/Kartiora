<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Services\Support\SupportNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InboundEmailController extends Controller
{
    public function receive(Request $request)
    {
        $cfgRow = DB::table('support_settings')->where('key', 'inbound_email')->first();
        $cfg    = $cfgRow && $cfgRow->value ? json_decode($cfgRow->value, true) : [];

        if (empty($cfg['enabled'])) {
            return response()->json(['ok' => false, 'error' => 'Inbound email webhook is disabled.'], 403);
        }

        $secret = (string) ($cfg['webhook_secret'] ?? '');
        if ($secret !== '') {
            $sig = (string) $request->header('X-Kartiora-Inbound-Signature', '');
            $expected = hash_hmac('sha256', (string) $request->getContent(), $secret);
            if (!hash_equals($expected, $sig)) {
                return response()->json(['ok' => false, 'error' => 'Invalid webhook signature.'], 401);
            }
        }

        $res = SupportNotificationService::handleInboundEmail($request->all());
        return response()->json($res, $res['status'] ?? ($res['ok'] ? 200 : 422));
    }
}
