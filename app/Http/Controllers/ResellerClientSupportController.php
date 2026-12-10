<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\ResellerClientMessage;
use App\Models\ResellerCustomer;
use App\Services\ThemeService;
use Illuminate\Http\Request;

class ResellerClientSupportController extends Controller
{
    public function handle(Request $request)
    {
        $code  = strtoupper(trim((string) ($request->input('code') ?? $request->query('code', ''))));
        $email = strtolower(trim((string) ($request->input('email') ?? $request->query('email', ''))));

        $resellerModel = $code !== '' ? Reseller::where('reseller_code', $code)->first() : null;
        $customerModel = null;
        $messages      = [];
        $error         = null;

        if ($resellerModel && $email !== '') {
            $customerModel = ResellerCustomer::where('reseller_id', $resellerModel->id)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();
            if (!$customerModel) {
                $error = 'No client account found for "' . $email . '" under ' . $resellerModel->business_name . '.';
            }
        }

        if ($request->isMethod('post') && $resellerModel && $customerModel) {
            $body = trim((string) $request->input('message', ''));
            if ($body !== '') {
                ResellerClientMessage::create([
                    'reseller_id' => $resellerModel->id,
                    'customer_id' => $customerModel->id,
                    'sender_role' => 'client',
                    'message'     => $body,
                    'is_read'     => 0,
                ]);
                return redirect('/reseller/client-support?code=' . urlencode($code) . '&email=' . urlencode($email) . '&sent=1');
            }
        }

        if ($resellerModel && $customerModel) {
            $messages = ResellerClientMessage::where('reseller_id', $resellerModel->id)
                ->where('customer_id', $customerModel->id)
                ->orderBy('id')
                ->get()
                ->toArray();
        }

        $reseller    = $resellerModel ? $resellerModel->toArray() : null;
        $rsPrimary   = ThemeService::sanitizeHexColor($reseller['theme_primary'] ?? '#003B95', '#003B95');
        $rsAccent    = ThemeService::sanitizeHexColor($reseller['theme_accent'] ?? '#FF7A00', '#FF7A00');
        $rsBg        = ThemeService::blendHex($rsPrimary, 0.96);
        $currLogoUrl    = $reseller ? assetUrl($reseller['logo_path'] ?? null, '/') : null;
        $currFaviconUrl = $reseller ? assetUrl($reseller['favicon_path'] ?? null, '/') : null;

        return view('reseller.client-support', [
            'code'        => $code,
            'email'       => $email,
            'reseller'    => $reseller,
            'customer'    => $customerModel ? $customerModel->toArray() : null,
            'messages'    => $messages,
            'error'       => $error,
            'rsPrimary'   => $rsPrimary,
            'rsAccent'    => $rsAccent,
            'rsBg'        => $rsBg,
            'currLogoUrl'    => $currLogoUrl,
            'currFaviconUrl' => $currFaviconUrl,
            'token'       => csrf_token(),
        ]);
    }
}
