<?php

namespace App\Http\Controllers;

use App\Models\Reseller;
use App\Models\ResellerStaff;
use App\Models\SellerActivityLog;
use App\Models\Vendor;
use App\Models\VendorStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PasswordOtpController extends Controller
{
    public function sendSellerOtp(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'message' => 'Password change is disabled in Demo Preview mode.'], 403);
        }

        $target = $this->resolveSellerTarget($request);
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'No registered email found on your account.'], 422);
        }

        return $this->issueOtp('seller_pw:' . $target['email'], $target['email'], $target['name'], 'Kartiora Store Account');
    }

    public function verifySellerOtpAndChange(Request $request)
    {
        if ($request->attributes->get('is_admin_demo', false)) {
            return response()->json(['ok' => false, 'message' => 'Password change is disabled in Demo Preview mode.'], 403);
        }

        $target = $this->resolveSellerTarget($request);
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'No registered email found on your account.'], 422);
        }

        $res = $this->verifyAndUpdatePassword($request, 'seller_pw:' . $target['email'], $target['model']);

        if ($res['ok'] && !empty($target['vendor_id'])) {
            try {
                SellerActivityLog::create([
                    'vendor_id'   => (int) $target['vendor_id'],
                    'action_type' => 'store_update',
                    'summary'     => 'Password changed via email OTP verification (' . $target['email'] . ')',
                ]);
            } catch (\Throwable) {
                // Best-effort log
            }
        }

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function sendPartnerOtp(Request $request)
    {
        $target = $this->resolvePartnerTarget($request);
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'No registered email found on your account.'], 422);
        }

        return $this->issueOtp('partner_pw:' . $target['email'], $target['email'], $target['name'], 'Kartiora Partner Account');
    }

    public function verifyPartnerOtpAndChange(Request $request)
    {
        $target = $this->resolvePartnerTarget($request);
        if (!$target) {
            return response()->json(['ok' => false, 'message' => 'No registered email found on your account.'], 422);
        }

        $res = $this->verifyAndUpdatePassword($request, 'partner_pw:' . $target['email'], $target['model']);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    private function resolveSellerTarget(Request $request): ?array
    {
        if (Auth::guard('seller_staff')->check()) {
            /** @var VendorStaff $staff */
            $staff = Auth::guard('seller_staff')->user();
            $email = strtolower(trim((string) ($staff->email ?? '')));
            if ($email === '') {
                return null;
            }
            return [
                'model'     => $staff,
                'email'     => $email,
                'name'      => (string) ($staff->name ?: 'Store Staff'),
                'vendor_id' => (int) $staff->vendor_id,
            ];
        }

        $vendor = Auth::guard('seller')->check()
            ? Auth::guard('seller')->user()
            : $request->attributes->get('active_vendor');

        if (!$vendor instanceof Vendor) {
            return null;
        }

        $email = strtolower(trim((string) ($vendor->owner_email ?: $vendor->contact_email ?: '')));
        if ($email === '') {
            return null;
        }

        return [
            'model'     => $vendor,
            'email'     => $email,
            'name'      => (string) ($vendor->owner_name ?: $vendor->name ?: 'Store Owner'),
            'vendor_id' => (int) $vendor->id,
        ];
    }

    private function resolvePartnerTarget(Request $request): ?array
    {
        if (Auth::guard('reseller_staff')->check()) {
            /** @var ResellerStaff $staff */
            $staff = Auth::guard('reseller_staff')->user();
            $email = strtolower(trim((string) ($staff->email ?? '')));
            if ($email === '') {
                return null;
            }
            return [
                'model' => $staff,
                'email' => $email,
                'name'  => (string) ($staff->name ?: 'Partner Staff'),
            ];
        }

        $partner = Auth::guard('reseller')->check()
            ? Auth::guard('reseller')->user()
            : $request->attributes->get('active_reseller');

        if (!$partner instanceof Reseller) {
            return null;
        }

        $email = strtolower(trim((string) ($partner->email ?? '')));
        if ($email === '') {
            return null;
        }

        return [
            'model' => $partner,
            'email' => $email,
            'name'  => (string) ($partner->name ?: $partner->business_name ?: 'Channel Partner'),
        ];
    }

    private function issueOtp(string $otpKey, string $email, string $recipientName, string $accountLabel)
    {
        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_otps')->where('email', $otpKey)->delete();
        DB::table('password_reset_otps')->insert([
            'email'      => $otpKey,
            'otp_hash'   => Hash::make($otp),
            'attempts'   => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $mailSent = true;
        try {
            Mail::raw(
                "Hello {$recipientName},\n\nYour 6-digit verification code to change your {$accountLabel} password is: {$otp}\n\nThis code expires in 10 minutes. If you did not request a password change, please ignore this email.",
                function ($message) use ($email, $recipientName, $accountLabel) {
                    $message->to($email, $recipientName)
                        ->subject("Your {$accountLabel} Password Change OTP");
                }
            );
        } catch (\Throwable $e) {
            $mailSent = false;
            Log::warning('Password change OTP email failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }

        $payload = [
            'ok'      => true,
            'message' => "A 6-digit OTP has been sent to {$email}. It expires in 10 minutes.",
        ];

        if (in_array(config('mail.default'), ['log', 'array'], true) || !$mailSent) {
            $payload['dev_otp'] = $otp;
        }

        return response()->json($payload);
    }

    private function verifyAndUpdatePassword(Request $request, string $otpKey, $model): array
    {
        $otp             = trim((string) $request->input('otp', ''));
        $newPassword     = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('new_password_confirmation', '');

        if (!preg_match('/^\d{6}$/', $otp)) {
            return ['ok' => false, 'message' => 'Please enter the 6-digit OTP sent to your email.'];
        }

        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'New password must be at least 6 characters long.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'message' => 'New password and confirmation do not match.'];
        }

        $record = DB::table('password_reset_otps')->where('email', $otpKey)->first();
        if (!$record) {
            return ['ok' => false, 'message' => 'No active OTP found. Please request a new OTP.'];
        }

        if (now()->greaterThan($record->expires_at)) {
            DB::table('password_reset_otps')->where('email', $otpKey)->delete();
            return ['ok' => false, 'message' => 'This OTP has expired. Please request a new code.'];
        }

        if ((int) $record->attempts >= 5) {
            DB::table('password_reset_otps')->where('email', $otpKey)->delete();
            return ['ok' => false, 'message' => 'Too many incorrect attempts. Please request a new OTP.'];
        }

        if (!Hash::check($otp, (string) $record->otp_hash)) {
            DB::table('password_reset_otps')->where('id', $record->id)->increment('attempts');
            $left = max(0, 4 - (int) $record->attempts);
            return ['ok' => false, 'message' => "Invalid OTP code. {$left} attempt(s) remaining."];
        }

        $model->password_hash = Hash::make($newPassword);
        $model->save();

        DB::table('password_reset_otps')->where('email', $otpKey)->delete();

        return ['ok' => true, 'message' => 'Password updated successfully! Use your new password the next time you sign in.'];
    }
}
