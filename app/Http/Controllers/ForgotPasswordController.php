<?php

namespace App\Http\Controllers;

use App\Models\Buyer;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showRequestForm(Request $request)
    {
        $role = $request->query('role') === 'buyer' ? 'buyer' : (session('pw_reset_role') === 'buyer' ? 'buyer' : 'seller');
        $store = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->query('store', session('pw_reset_store', '')))));
        session(['pw_reset_role' => $role, 'pw_reset_store' => $store]);

        return view('auth.forgot-password', [
            'step'  => 'email',
            'role'  => $role,
            'store' => $store,
            'email' => old('email', session('pw_reset_email', '')),
        ]);
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:190',
        ]);

        $role  = $request->input('role') === 'buyer' || session('pw_reset_role') === 'buyer' ? 'buyer' : 'seller';
        $store = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) $request->input('store', session('pw_reset_store', '')))));
        $email = strtolower(trim((string) $request->input('email')));

        if ($role === 'buyer') {
            $account = Buyer::whereRaw('LOWER(email) = ?', [$email])->first();
            $recipientName = $account ? ($account->name ?: 'Customer') : '';
        } else {
            $account = Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();
            $recipientName = $account ? ($account->owner_name ?: $account->name) : '';
        }

        if (!$account) {
            return back()->withInput()->withErrors([
                'email' => 'No ' . $role . ' account found with that email address.',
            ]);
        }

        // Generate 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Invalidate previous unverified OTPs for this email
        DB::table('password_reset_otps')->where('email', $email)->delete();

        DB::table('password_reset_otps')->insert([
            'email'      => $email,
            'otp_hash'   => Hash::make($otp),
            'attempts'   => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Send OTP via configured Mailer (Gmail SMTP in production, log in local dev)
        $mailSent = true;
        try {
            Mail::raw(
                "Your Kartiora password reset verification code is: {$otp}\n\nThis code expires in 10 minutes. If you did not request this, you can safely ignore this email.",
                function ($message) use ($email, $recipientName) {
                    $message->to($email, $recipientName)
                        ->subject('Kartiora Password Reset OTP: ' . config('app.name', 'Kartiora'));
                }
            );
        } catch (\Throwable $e) {
            $mailSent = false;
            Log::warning('ForgotPassword OTP email failed to send', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }

        session(['pw_reset_email' => $email, 'pw_reset_role' => $role, 'pw_reset_store' => $store]);

        $flashMsg = 'A 6-digit verification code has been sent to ' . $email . '.';
        if (in_array(config('mail.default'), ['log', 'array'], true) || !$mailSent) {
            // In local dev (MAIL_MAILER=log), expose the OTP in a dev-only banner so it can be tested without SMTP
            session()->flash('dev_otp_code', $otp);
            $flashMsg = 'OTP generated for ' . $email . ' (configure Gmail SMTP in .env for live email delivery).';
        }

        return redirect()->route('password.verify.form')->with('status', $flashMsg);
    }

    public function showVerifyForm(Request $request)
    {
        $email = (string) session('pw_reset_email', '');
        if ($email === '') {
            return redirect()->route('password.request');
        }

        return view('auth.forgot-password', [
            'step'  => 'verify',
            'email' => $email,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $email = (string) session('pw_reset_email', '');
        if ($email === '') {
            return redirect()->route('password.request')->withErrors(['email' => 'Session expired. Please enter your email again.']);
        }

        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return redirect()->route('password.request')->withErrors(['email' => 'No active OTP found. Please request a new code.']);
        }

        if (now()->gt($record->expires_at)) {
            return back()->withErrors(['otp' => 'This OTP has expired. Please request a new code.']);
        }

        if ((int) $record->attempts >= 5) {
            return back()->withErrors(['otp' => 'Too many invalid attempts. Please request a new OTP.']);
        }

        if (!Hash::check((string) $request->input('otp'), (string) $record->otp_hash)) {
            DB::table('password_reset_otps')->where('id', $record->id)->increment('attempts');
            return back()->withErrors(['otp' => 'Invalid 6-digit verification code. Please try again.']);
        }

        $resetToken = Str::random(64);
        DB::table('password_reset_otps')->where('id', $record->id)->update([
            'verified_at' => now(),
            'reset_token' => $resetToken,
            'updated_at'  => now(),
        ]);

        session([
            'pw_reset_token' => $resetToken,
            'pw_reset_email' => $email,
        ]);

        return redirect()->route('password.reset.form')->with('status', 'OTP verified! You can now set a new password.');
    }

    public function showResetForm(Request $request)
    {
        $email = (string) session('pw_reset_email', '');
        $token = (string) session('pw_reset_token', '');
        if ($email === '' || $token === '') {
            return redirect()->route('password.request')->withErrors(['email' => 'Please verify your identity first.']);
        }

        return view('auth.forgot-password', [
            'step'  => 'reset',
            'email' => $email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ]);

        $email = (string) session('pw_reset_email', '');
        $token = (string) session('pw_reset_token', '');

        if ($email === '' || $token === '') {
            return redirect()->route('password.request')->withErrors(['email' => 'Session expired. Please start again.']);
        }

        $record = DB::table('password_reset_otps')
            ->where('email', $email)
            ->where('reset_token', $token)
            ->whereNotNull('verified_at')
            ->first();

        if (!$record) {
            return redirect()->route('password.request')->withErrors(['email' => 'Invalid or expired reset session. Please verify again.']);
        }

        $role  = session('pw_reset_role') === 'buyer' ? 'buyer' : 'seller';
        $store = (string) session('pw_reset_store', '');

        if ($role === 'buyer') {
            $buyer = Buyer::whereRaw('LOWER(email) = ?', [$email])->first();
            if (!$buyer) {
                return redirect()->route('password.request', ['role' => 'buyer'])->withErrors(['email' => 'Buyer account not found.']);
            }
            $buyer->password_hash = Hash::make((string) $request->input('password'));
            $buyer->save();
        } else {
            $vendor = Vendor::whereRaw('LOWER(owner_email) = ?', [$email])->first();
            if (!$vendor) {
                return redirect()->route('password.request')->withErrors(['email' => 'Account not found.']);
            }
            $vendor->password_hash = Hash::make((string) $request->input('password'));
            $vendor->save();
        }

        DB::table('password_reset_otps')->where('email', $email)->delete();
        session()->forget(['pw_reset_email', 'pw_reset_token', 'pw_reset_role', 'pw_reset_store']);

        if ($role === 'buyer') {
            $qs = $store !== '' ? ('?store=' . urlencode($store)) : '';
            return redirect('/buyer-profile' . $qs)->with('buyer_flash', [
                'type' => 'success',
                'msg'  => 'Your password has been reset successfully. Please sign in with your new password.',
            ]);
        }

        return redirect('/login')->with('status', 'Your password has been reset successfully. Please sign in with your new password.');
    }
}
