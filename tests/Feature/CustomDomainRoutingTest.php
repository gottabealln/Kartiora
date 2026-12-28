<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Services\CustomDomainService;
use Tests\TestCase;

class CustomDomainRoutingTest extends TestCase
{
    private ?Vendor $vendor = null;
    private array $originalDomainFields = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->vendor = Vendor::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('subscription_expires_at')
                  ->orWhere('subscription_expires_at', '>', now());
            })
            ->orderBy('id')
            ->first() ?: Vendor::where('status', 'active')->orderBy('id')->first();
        if ($this->vendor) {
            $this->originalDomainFields = [
                'custom_domain'             => $this->vendor->custom_domain,
                'custom_domain_status'      => $this->vendor->custom_domain_status ?? 'none',
                'custom_domain_verified_at' => $this->vendor->custom_domain_verified_at,
                'custom_domain_error'       => $this->vendor->custom_domain_error,
            ];
        }
    }

    protected function tearDown(): void
    {
        CustomDomainService::$dnsResolverOverride = null;

        if ($this->vendor && !empty($this->originalDomainFields)) {
            Vendor::where('id', $this->vendor->id)->update($this->originalDomainFields);
        }

        parent::tearDown();
    }

    public function test_domain_normalization_and_platform_blocklist(): void
    {
        $this->assertSame('aurelialiving.com', CustomDomainService::normalizeDomain('  https://www.AureliaLiving.com/products?ref=1 '));
        $this->assertSame('shop.brand.in', CustomDomainService::normalizeDomain('http://shop.brand.in:8080/'));

        $this->assertFalse(CustomDomainService::validateDomain('kartiora.com')['ok']);
        $this->assertFalse(CustomDomainService::validateDomain('partner.kartiora.com')['ok']);
        $this->assertFalse(CustomDomainService::validateDomain('medowaconnect.com')['ok']);
        $this->assertFalse(CustomDomainService::validateDomain('smartb.digital')['ok']);
        $this->assertFalse(CustomDomainService::validateDomain('13.201.187.136')['ok']);
        $this->assertFalse(CustomDomainService::validateDomain('mybrand.localhost')['ok']);
        $this->assertTrue(CustomDomainService::validateDomain('aurelialiving-custom-test.com')['ok']);
    }

    public function test_custom_domain_serves_storefront_at_root_with_clean_links_and_blocks_admin(): void
    {
        if (!$this->vendor) {
            $this->markTestSkipped('No active vendor found.');
        }

        $testDomain = 'brand-' . $this->vendor->id . '-customtest.com';
        Vendor::where('id', $this->vendor->id)->update([
            'custom_domain'        => $testDomain,
            'custom_domain_status' => 'ssl_active',
        ]);

        // Root request on custom domain renders the seller's storefront directly
        $home = $this->get('http://' . $testDomain . '/');
        $home->assertStatus(200);
        $home->assertSee($this->vendor->name, false);
        $this->assertStringNotContainsString('/store/' . $this->vendor->subdomain . '/', $home->getContent());

        // www.<domain> also resolves to the exact same storefront
        $wwwProducts = $this->get('http://www.' . $testDomain . '/products');
        $wwwProducts->assertStatus(200);

        // Legacy /store/{slug}/products on custom domain redirects 301 to clean /products
        $legacy = $this->get('http://' . $testDomain . '/store/' . $this->vendor->subdomain . '/products');
        $legacy->assertStatus(301);
        $this->assertStringEndsWith('/products', (string) $legacy->headers->get('Location'));

        // Platform admin/partner/superadmin paths are strictly 404 on seller custom domains
        $this->get('http://' . $testDomain . '/admin/store')->assertStatus(404);
        $this->get('http://' . $testDomain . '/sadm012/login')->assertStatus(404);
        $this->get('http://' . $testDomain . '/cptr/login')->assertStatus(404);

        // Old slugs (/superadmin, /reseller) are 404 everywhere, while /sadm012 and /cptr work on main host
        $this->get('http://localhost/superadmin/login')->assertStatus(404);
        $this->get('http://localhost/reseller/login')->assertStatus(404);
        $this->get('http://localhost/sadm012/login')->assertStatus(200);
        $this->get('http://localhost/cptr/login')->assertStatus(200);

        // Unclaimed custom domains return 404
        $this->get('http://unclaimed-unknown-store-9999.com/')->assertStatus(404);
    }

    public function test_seller_studio_custom_domain_save_verify_and_disconnect_workflow(): void
    {
        if (!$this->vendor) {
            $this->markTestSkipped('No active vendor found.');
        }

        // 1. Store Studio renders Custom Domain card with zero partner mentions
        $studio = $this->actingAs($this->vendor, 'seller')->get('/admin/store');
        $studio->assertStatus(200);
        $studio->assertSee('Custom Domain', false);
        $studio->assertSee(CustomDomainService::serverPublicIp(), false);

        $lowerHtml = strtolower($studio->getContent());
        foreach (['channel partner', 'reseller', 'partner.kartiora.com', 'downline', 'upline'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $lowerHtml);
        }

        // 2. Save custom domain
        $testDomain = 'studio-' . $this->vendor->id . '-brand.com';
        $saveRes = $this->actingAs($this->vendor, 'seller')->post('/admin/store', [
            'action'        => 'save_custom_domain',
            'custom_domain' => 'https://www.' . strtoupper($testDomain) . '/',
        ]);
        $saveRes->assertRedirect('/admin/store#customDomainCard');

        $this->vendor->refresh();
        $this->assertSame($testDomain, $this->vendor->custom_domain);
        $this->assertSame('pending_dns', $this->vendor->custom_domain_status);

        // 3. Verify DNS when A record points to wrong IP -> stays pending_dns
        CustomDomainService::$dnsResolverOverride = fn (string $host) => ['198.51.100.25'];
        $this->actingAs($this->vendor, 'seller')->post('/admin/store', [
            'action' => 'verify_custom_domain',
        ])->assertRedirect('/admin/store#customDomainCard');

        $this->vendor->refresh();
        $this->assertSame('pending_dns', $this->vendor->custom_domain_status);
        $this->assertNotEmpty($this->vendor->custom_domain_error);

        // 4. Verify DNS when A record points to Kartiora server IP -> dns_verified / ssl_active
        CustomDomainService::$dnsResolverOverride = fn (string $host) => [CustomDomainService::serverPublicIp()];
        $this->actingAs($this->vendor, 'seller')->post('/admin/store', [
            'action' => 'verify_custom_domain',
        ])->assertRedirect('/admin/store#customDomainCard');

        $this->vendor->refresh();
        $this->assertContains($this->vendor->custom_domain_status, ['dns_verified', 'ssl_active']);
        $this->assertNotNull($this->vendor->custom_domain_verified_at);

        // 5. Disconnect domain
        $this->actingAs($this->vendor, 'seller')->post('/admin/store', [
            'action' => 'remove_custom_domain',
        ])->assertRedirect('/admin/store#customDomainCard');

        $this->vendor->refresh();
        $this->assertNull($this->vendor->custom_domain);
        $this->assertSame('none', $this->vendor->custom_domain_status);
    }
}
