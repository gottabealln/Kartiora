<?php

namespace Tests\Feature;

use App\Models\Reseller;
use App\Models\Vendor;
use Tests\TestCase;

class PartnerAuthSeparationTest extends TestCase
{
    private const FORBIDDEN_TERMS = [
        'channel partner',
        'reseller',
        'distributor',
        'invite code',
        'referral code',
        'downline',
        'upline',
        'partner.kartiora.com',
        '/reseller/login',
        '/cptr/login',
        'become a channel partner',
        'partner login',
    ];

    public function test_seller_auth_pages_contain_zero_partner_mentions(): void
    {
        $urls = [
            '/login',
            '/login?mode=signup',
            '/login?code=TEST123&ref=abc&partner=1',
            '/forgot-password',
        ];

        foreach ($urls as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $body = strtolower($res->getContent());

            foreach (self::FORBIDDEN_TERMS as $term) {
                $this->assertStringNotContainsString(
                    $term,
                    $body,
                    "Forbidden term '{$term}' found on seller auth URL: {$url}"
                );
            }
        }
    }

    public function test_partner_credentials_are_rejected_on_seller_login_with_generic_error(): void
    {
        $reseller = Reseller::first();
        if (!$reseller) {
            $this->markTestSkipped('No reseller seeded.');
        }

        $res = $this->post('/login', [
            'action'   => 'login',
            'email'    => $reseller->email,
            'password' => 'reseller123',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('error', 'These credentials do not match our records.');
        $this->assertFalse(auth()->guard('seller')->check());
    }

    public function test_reserved_platform_subdomains_are_blocked_on_seller_signup(): void
    {
        foreach (['partner', 'admin', 'www', 'api', 'app', 'mail'] as $reserved) {
            $res = $this->post('/login', [
                'action'        => 'signup',
                'business_name' => 'Test Reserved Biz',
                'subdomain'     => $reserved,
                'email'         => "test_{$reserved}@example.com",
                'password'      => 'secret123',
            ]);

            $res->assertRedirect('/login?mode=signup');
            $res->assertSessionHas('error');
        }
    }

    public function test_partner_site_preserves_critical_copy_and_form_fields_word_for_word(): void
    {
        $html = file_get_contents(base_path('partner-site/index.html'));
        $this->assertNotFalse($html);

        $mustContain = [
            'Become a Kartiora Channel Partner',
            'Build Your Business Network',
            '1 Channel Partner per district',
            '25 Business Associates',
            '375 new subscriptions a month',
            '4,500 new subscriptions a year',
            'E-commerce website builder, not an online shopping marketplace',
            'Earn 15% on eligible subscription collections',
            'Earn 25% on direct customer acquisition',
            'Important operational principle: these are separate allocations from eligible subscription revenue excluding GST.',
            '₹999',
            '₹1,499',
            '₹2,999',
            'Annual subscription offer: get 12 months of service by paying for 10 months',
            '1,125',
            '949 754 1474',
            'partner@kartiora.com',
            'Medowa Global Ventures Pvt Ltd',
            'name="name"',
            'name="org"',
            'name="mobile"',
            'name="wa"',
            'name="email"',
            'name="district"',
            'name="state"',
            'name="prof"',
            'name="exp"',
            'name="intro"',
            'https://partner.kartiora.com/login',
        ];

        foreach ($mustContain as $phrase) {
            $this->assertStringContainsString($phrase, $html, "Missing required partner content: {$phrase}");
        }
    }

    public function test_partner_host_serves_login_page_directly_with_updated_footer(): void
    {
        $root = $this->get('http://partner.kartiora.com/');
        $root->assertStatus(200)
            ->assertSee('Partner Sign In', false)
            ->assertSee('Join with Invite Code', false)
            ->assertSee('Owned by Medowa Global Ventures Pvt Ltd', false)
            ->assertDontSee('Operated by Medowa Global Ventures Pvt Ltd', false)
            ->assertDontSee('Seller Portal', false);
        $this->assertStringContainsString('noindex', (string) $root->headers->get('X-Robots-Tag'));

        $login = $this->get('http://partner.kartiora.com/login');
        $login->assertStatus(200);
        $this->assertStringContainsString('noindex', (string) $login->headers->get('X-Robots-Tag'));
    }
}
