<?php

namespace Tests\Feature;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BugHuntRegressionTest extends TestCase
{
    public function test_health_endpoint_returns_ok_without_sensitive_data(): void
    {
        $res = $this->getJson('/health');
        $res->assertOk()
            ->assertJsonStructure(['status', 'checks' => ['db', 'cache', 'storage'], 'timestamp'])
            ->assertJson(['status' => 'ok', 'checks' => ['db' => 'ok', 'cache' => 'ok', 'storage' => 'ok']]);

        $raw = $res->getContent();
        $this->assertStringNotContainsString('DB_PASSWORD', $raw);
        $this->assertStringNotContainsString('APP_KEY', $raw);
    }

    public function test_public_marketing_pages_return_200(): void
    {
        foreach (['/', '/login', '/forgot-password', '/pricing', '/features', '/how-it-works', '/faq'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_admin_store_handles_missing_ui_theme_gracefully(): void
    {
        $vendor = Vendor::orderBy('id')->first();
        if (!$vendor) {
            $this->markTestSkipped('No vendor seeded.');
        }

        $res = $this->actingAs($vendor, 'seller')->get('/admin/store');
        $res->assertStatus(200);
    }

    public function test_forgot_password_otp_flow_resets_password_safely(): void
    {
        $vendor = Vendor::orderBy('id')->first();
        if (!$vendor) {
            $this->markTestSkipped('No vendor seeded.');
        }

        $originalHash = $vendor->password_hash;

        try {
            // 1. Request OTP
            $sendRes = $this->post('/forgot-password/send-otp', ['email' => $vendor->owner_email]);
            $sendRes->assertRedirect('/forgot-password/verify');

            $devOtp = session('dev_otp_code');
            $this->assertNotEmpty($devOtp);

            // 2. Wrong OTP is rejected
            $badRes = $this->post('/forgot-password/verify', ['otp' => '000000']);
            $badRes->assertSessionHasErrors('otp');

            // 3. Valid OTP is accepted
            $okRes = $this->post('/forgot-password/verify', ['otp' => $devOtp]);
            $okRes->assertRedirect('/forgot-password/reset');

            // 4. Reset password
            $resetRes = $this->post('/forgot-password/reset', [
                'password'              => 'newSecurePass123',
                'password_confirmation' => 'newSecurePass123',
            ]);
            $resetRes->assertRedirect('/login');

            $vendor->refresh();
            $this->assertTrue(Hash::check('newSecurePass123', $vendor->password_hash));
        } finally {
            // Always restore original password hash so demo credentials stay intact
            $vendor->password_hash = $originalHash;
            $vendor->save();
            DB::table('password_reset_otps')->where('email', strtolower($vendor->owner_email))->delete();
        }
    }
}
