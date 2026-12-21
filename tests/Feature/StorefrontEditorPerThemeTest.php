<?php

namespace Tests\Feature;

use App\Models\Vendor;
use App\Services\ThemeEditorSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontEditorPerThemeTest extends TestCase
{
    private ?Vendor $vendor = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->vendor = Vendor::orderBy('id')->first();
        if (!$this->vendor) {
            $this->markTestSkipped('No vendor seeded in database.');
        }
    }

    protected function tearDown(): void
    {
        if ($this->vendor) {
            DB::table('store_theme_editor_settings')
                ->where('store_id', $this->vendor->id)
                ->whereIn('theme_key', ['classic', 'editorial', 'boutique'])
                ->where('status', 'draft')
                ->delete();
        }
        parent::tearDown();
    }

    private function actingAsSeller()
    {
        return $this->actingAs($this->vendor, 'seller');
    }

    public function test_unauthenticated_editor_state_is_rejected(): void
    {
        $res = $this->getJson('/admin/editor/state?theme=classic');
        $this->assertTrue(in_array($res->getStatusCode(), [401, 302], true));
    }

    public function test_theme_switching_isolates_theme_specific_settings_and_syncs_shared_content(): void
    {
        // 1. Load classic state
        $classicRes = $this->actingAsSeller()->getJson('/admin/editor/state?theme=classic');
        $classicRes->assertOk();
        $this->assertStringContainsString('no-store', (string) $classicRes->headers->get('Cache-Control'));
        $classicDraft = $classicRes->json('draft');
        $classicEtag = $classicRes->json('etag');

        // 2. Modify a theme-specific field (announcement.bg_color) AND a shared field (announcement.text)
        $classicDraft['announcement']['bg_color'] = '#123456';
        $classicDraft['announcement']['text'] = 'Shared Promo Text Across Themes';

        $saveClassic = $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'classic',
            'etag' => $classicEtag,
            'content' => $classicDraft,
        ]);
        $saveClassic->assertOk()->assertJson(['ok' => true, 'theme_key' => 'classic']);

        // 3. Switch to editorial: shared text should be present, but classic's bg_color must NOT leak!
        $edRes = $this->actingAsSeller()->getJson('/admin/editor/state?theme=editorial');
        $edRes->assertOk();
        $edDraft = $edRes->json('draft');
        $this->assertSame('Shared Promo Text Across Themes', $edDraft['announcement']['text']);
        $this->assertNotSame('#123456', $edDraft['announcement']['bg_color'] ?? '');

        // 4. Save a different bg_color on editorial
        $edDraft['announcement']['bg_color'] = '#654321';
        $saveEd = $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'editorial',
            'etag' => $edRes->json('etag'),
            'content' => $edDraft,
        ]);
        $saveEd->assertOk();

        // 5. Switch back to classic: classic still has #123456
        $classicBack = $this->actingAsSeller()->getJson('/admin/editor/state?theme=classic');
        $classicBack->assertOk();
        $this->assertSame('#123456', $classicBack->json('draft.announcement.bg_color'));
    }

    public function test_stale_etag_is_rejected_with_409_conflict(): void
    {
        $res = $this->actingAsSeller()->getJson('/admin/editor/state?theme=boutique');
        $res->assertOk();
        $draft = $res->json('draft');

        // Save once to advance etag
        $first = $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'boutique',
            'etag' => $res->json('etag'),
            'content' => $draft,
        ]);
        $first->assertOk();

        // Attempt stale overwrite with an outdated etag
        $stale = $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'boutique',
            'etag' => 'stale-etag-0000',
            'content' => $draft,
        ]);
        $stale->assertStatus(409);
    }

    public function test_unknown_top_level_key_is_rejected_with_422(): void
    {
        $res = $this->actingAsSeller()->getJson('/admin/editor/state?theme=classic');
        $draft = $res->json('draft');
        $draft['malicious_unknown_key'] = ['foo' => 'bar'];

        $save = $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'classic',
            'etag' => $res->json('etag'),
            'content' => $draft,
        ]);
        $save->assertStatus(422);
    }

    public function test_copy_from_theme_and_reset_to_defaults(): void
    {
        // Save distinct style on editorial
        $ed = $this->actingAsSeller()->getJson('/admin/editor/state?theme=editorial');
        $edDraft = $ed->json('draft');
        $edDraft['announcement']['bg_color'] = '#ABCDEF';
        $this->actingAsSeller()->postJson('/admin/editor/draft', [
            'theme_key' => 'editorial',
            'etag' => $ed->json('etag'),
            'content' => $edDraft,
        ])->assertOk();

        // Copy from editorial -> boutique
        $copy = $this->actingAsSeller()->postJson('/admin/editor/copy-theme', [
            'source_theme' => 'editorial',
            'target_theme' => 'boutique',
        ]);
        $copy->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('#ABCDEF', $copy->json('draft.announcement.bg_color'));

        // Reset boutique to defaults
        $reset = $this->actingAsSeller()->postJson('/admin/editor/revert', [
            'theme_key' => 'boutique',
        ]);
        $reset->assertOk()->assertJson(['ok' => true]);
        $this->assertNotSame('#ABCDEF', $reset->json('draft.announcement.bg_color'));
    }

    public function test_cache_keys_are_scoped_per_store_and_theme(): void
    {
        $k1 = ThemeEditorSettingsService::cacheKey(1, 'classic');
        $k2 = ThemeEditorSettingsService::cacheKey(1, 'editorial');
        $k3 = ThemeEditorSettingsService::cacheKey(2, 'classic');
        $this->assertNotSame($k1, $k2);
        $this->assertNotSame($k1, $k3);
    }

    public function test_schema_config_has_no_duplicate_section_keys(): void
    {
        $cfg = config('editor_theme_schemas');
        $this->assertIsArray($cfg);
        $this->assertNotEmpty($cfg['builtin_themes'] ?? []);
        foreach ($cfg['builtin_themes'] as $slug => $themeDef) {
            $keys = array_column($themeDef['sections'] ?? [], 'key');
            $this->assertSame(count($keys), count(array_unique($keys)), "Duplicate section keys in {$slug}");
        }
    }
}
