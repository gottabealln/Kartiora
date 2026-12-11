<?php

namespace Tests\Feature;

use App\Models\StorefrontContent;
use App\Models\StorefrontContentVersion;
use App\Models\Vendor;
use App\Services\StorefrontContentService;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StorefrontEditorTest extends TestCase
{
    private ?Vendor $vendorA = null;
    private ?Vendor $vendorB = null;

    protected function setUp(): void
    {
        parent::setUp();

        $vendors = Vendor::orderBy('id')->limit(2)->get();
        if ($vendors->count() < 2) {
            $this->markTestSkipped('Requires at least 2 seeded vendors in the database.');
        }
        $this->vendorA = $vendors[0];
        $this->vendorB = $vendors[1];

        // Clean any leftover test storefront content for vendorA & vendorB
        StorefrontContent::whereIn('vendor_id', [$this->vendorA->id, $this->vendorB->id])->delete();
        StorefrontContentVersion::whereIn('vendor_id', [$this->vendorA->id, $this->vendorB->id])->delete();
        StorefrontContentService::clearCache((int) $this->vendorA->id);
        StorefrontContentService::clearCache((int) $this->vendorB->id);
    }

    protected function tearDown(): void
    {
        if ($this->vendorA && $this->vendorB) {
            StorefrontContent::whereIn('vendor_id', [$this->vendorA->id, $this->vendorB->id])->delete();
            StorefrontContentVersion::whereIn('vendor_id', [$this->vendorA->id, $this->vendorB->id])->delete();
            StorefrontContentService::clearCache((int) $this->vendorA->id);
            StorefrontContentService::clearCache((int) $this->vendorB->id);
        }
        parent::tearDown();
    }

    public function test_sanitization_strips_xss_and_invalid_urls(): void
    {
        $defaults = StorefrontContentService::defaultsForVendor($this->vendorA->toArray());
        $dirty = [
            'announcement' => [
                'enabled'    => true,
                'text'       => '<script>alert("xss")</script>Summer Sale',
                'link'       => 'javascript:alert(1)',
                'bg_color'   => 'not-a-color',
                'text_color' => '#FFFFFF',
            ],
            'hero' => [
                'overlay_darkness' => 999,
                'slides' => [[
                    'headline' => '<b>Handcrafted</b> Goods',
                    'cta_link' => 'javascript:void(0)',
                ]],
            ],
        ];

        $clean = StorefrontContentService::validateAndSanitize($dirty, $defaults);

        $this->assertSame('alert("xss")Summer Sale', $clean['announcement']['text']);
        $this->assertStringNotContainsString('<script>', $clean['announcement']['text']);
        $this->assertSame('', $clean['announcement']['link']);
        $this->assertSame('', $clean['announcement']['bg_color']);
        $this->assertSame('#FFFFFF', $clean['announcement']['text_color']);
        $this->assertSame(85, $clean['hero']['overlay_darkness']);
        $this->assertSame('Handcrafted Goods', $clean['hero']['slides'][0]['headline']);
        $this->assertSame('#store-products-anchor', $clean['hero']['slides'][0]['cta_link']);
    }

    public function test_draft_preview_publish_and_version_restore_flow(): void
    {
        Auth::guard('seller')->login($this->vendorA);

        $draftPayload = StorefrontContentService::defaultsForVendor($this->vendorA->toArray());
        $draftPayload['announcement']['enabled'] = true;
        $draftPayload['announcement']['text']    = 'DRAFT ONLY BANNER 7788';
        $draftPayload['hero']['slides'][0]['headline'] = 'WINTER CRAFT DROP';

        // 1. Save draft — should NOT appear on live storefront yet
        $this->postJson('/admin/editor/draft', ['content' => $draftPayload])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $liveBefore = $this->get('/store/' . $this->vendorA->subdomain . '?theme=editorial');
        $liveBefore->assertOk();
        $liveBefore->assertDontSee('DRAFT ONLY BANNER 7788');

        // 2. Preview endpoint renders the unsaved draft in real storefront renderer
        $preview = $this->post('/admin/editor/preview', [
            'content'  => $draftPayload,
            'ui_theme' => 'editorial',
        ]);
        $preview->assertOk();
        $preview->assertSee('DRAFT ONLY BANNER 7788');
        $preview->assertSee('WINTER CRAFT DROP');

        // 3. Publish — now appears on live storefront and creates v1
        $pub = $this->postJson('/admin/editor/publish', [
            'content'  => $draftPayload,
            'ui_theme' => 'editorial',
        ]);
        $pub->assertOk()->assertJson(['ok' => true, 'published_version' => 1]);

        $liveAfter = $this->get('/store/' . $this->vendorA->subdomain . '?theme=editorial');
        $liveAfter->assertOk();
        $liveAfter->assertSee('DRAFT ONLY BANNER 7788');
        $liveAfter->assertSee('WINTER CRAFT DROP');

        // 4. Revert to default resets draft
        $this->postJson('/admin/editor/revert')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $revertedDraft = StorefrontContentService::getDraft($this->vendorA);
        $this->assertNotSame('WINTER CRAFT DROP', $revertedDraft['hero']['slides'][0]['headline']);

        // 5. Restore v1 brings back WINTER CRAFT DROP into draft
        $v1 = StorefrontContentVersion::where('vendor_id', $this->vendorA->id)->first();
        $this->assertNotNull($v1);

        $this->postJson('/admin/editor/restore/' . $v1->id)
            ->assertOk()
            ->assertJson(['ok' => true, 'version_number' => 1]);

        $restoredDraft = StorefrontContentService::getDraft($this->vendorA);
        $this->assertSame('WINTER CRAFT DROP', $restoredDraft['hero']['slides'][0]['headline']);
    }

    public function test_tenant_isolation_blocks_cross_vendor_restore(): void
    {
        // Publish a version for Vendor B
        StorefrontContentService::publish($this->vendorB, null, 'boutique', 'Vendor B v1');
        $vendorBVersion = StorefrontContentVersion::where('vendor_id', $this->vendorB->id)->first();
        $this->assertNotNull($vendorBVersion);

        // Log in as Vendor A and attempt to restore Vendor B's version
        Auth::guard('seller')->login($this->vendorA);
        $this->postJson('/admin/editor/restore/' . $vendorBVersion->id)
            ->assertStatus(404);
    }

    public function test_fallback_rendering_works_across_all_three_layouts(): void
    {
        foreach (['classic', 'editorial', 'boutique'] as $theme) {
            $res = $this->get('/store/' . $this->vendorA->subdomain . '?theme=' . $theme);
            $res->assertOk();
            $res->assertSee($this->vendorA->name);
        }
    }
}
