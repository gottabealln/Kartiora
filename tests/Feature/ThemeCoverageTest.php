<?php

namespace Tests\Feature;

use App\Exceptions\MissingThemeTemplateException;
use App\Http\Controllers\ThemeController;
use App\Models\Product;
use App\Models\Theme;
use App\Models\Vendor;
use App\Services\ThemeRuntimeService;
use App\Services\ThemeValidatorService;
use Tests\TestCase;
use ZipArchive;

class ThemeCoverageTest extends TestCase
{
    public function test_every_active_theme_renders_all_required_templates_with_theme_marker(): void
    {
        $vendor = Vendor::orderBy('id')->first();
        $this->assertNotNull($vendor, 'A seeded vendor is required.');

        $themes = Theme::where('status', 'active')->get();
        $this->assertGreaterThan(0, $themes->count(), 'At least one active dynamic theme must exist.');

        $required = ThemeValidatorService::requiredTemplates();
        $this->assertCount(21, $required);

        foreach ($themes as $theme) {
            $ctx = ThemeController::buildVendorContext($vendor, $theme, [
                'title'      => 'Coverage Test',
                'query'      => 'lamp',
                'order_code' => 'ORD-TEST-1',
                'order'      => ['order_code' => 'ORD-TEST-1', 'status' => 'confirmed', 'total_amount' => 1499],
                'items'      => [['product_name' => 'Test Lamp', 'quantity' => 1]],
                'orders'     => [['order_code' => 'ORD-TEST-1', 'status' => 'confirmed', 'total_amount' => 1499]],
                'heading'    => 'About Us',
                'body'       => 'Store policy text.',
                'message'    => 'Not found.',
            ]);

            foreach ($required as $tpl) {
                $html = ThemeRuntimeService::render($theme, $tpl, $ctx);
                $this->assertStringContainsString(
                    'data-theme="' . $theme->slug . '"',
                    $html,
                    "Template [{$tpl}] for theme [{$theme->slug}] did not carry data-theme marker."
                );
            }
        }
    }

    public function test_active_theme_applies_across_all_storefront_and_buyer_routes(): void
    {
        $vendor  = Vendor::orderBy('id')->firstOrFail();
        $product = Product::where('vendor_id', $vendor->id)->where('is_active', 1)->firstOrFail();
        $theme   = Theme::where('slug', 'midnight-luxe')->where('status', 'active')->firstOrFail();

        $originalThemeId = $vendor->theme_id;
        $vendor->theme_id = $theme->id;
        $vendor->save();

        try {
            $slug   = $vendor->subdomain;
            $routes = [
                "/store/{$slug}",
                "/store/{$slug}/products",
                "/store/{$slug}/categories",
                "/store/{$slug}/search?q=test",
                "/store/{$slug}/product/{$product->id}",
                "/store/{$slug}/cart",
                "/store/{$slug}/checkout",
                "/store/{$slug}/order-confirmation",
                "/store/{$slug}/login",
                "/store/{$slug}/register",
                "/store/{$slug}/forgot-password",
                "/store/{$slug}/reset-password",
                "/store/{$slug}/pages/about",
                "/store/{$slug}/contact",
            ];

            foreach ($routes as $url) {
                $res = $this->get($url);
                $res->assertStatus(200);
                $res->assertSee('data-theme="midnight-luxe"', false);
            }

            // Theme-aware 404 inside storefront
            $notFound = $this->get("/store/{$slug}/this-page-does-not-exist-404");
            $notFound->assertStatus(404);
            $notFound->assertSee('data-theme="midnight-luxe"', false);
        } finally {
            $vendor->theme_id = $originalThemeId;
            $vendor->save();
        }
    }

    public function test_missing_template_fails_validation_and_throws_at_runtime(): void
    {
        // 1. Zip missing required templates fails install validation
        $tmpZip = storage_path('app/test-incomplete-theme.zip');
        $zip = new ZipArchive();
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme.json', json_encode([
            'name'      => 'Incomplete Theme',
            'slug'      => 'incomplete-theme-test',
            'version'   => '1.0.0',
            'contract'  => '1',
            'templates' => ['home'],
            'settings'  => [],
        ]));
        $zip->addFromString('views/home.blade.php', '<h1>Home</h1>');
        $zip->close();

        $result = ThemeValidatorService::validateZip($tmpZip);
        @unlink($tmpZip);

        $this->assertFalse($result['ok']);
        $joined = implode(' ', $result['errors']);
        $this->assertStringContainsString('Manifest missing required templates', $joined);
        $this->assertStringContainsString('auth.login', $joined);

        // 2. Runtime throws MissingThemeTemplateException in non-production
        $vendor = Vendor::orderBy('id')->firstOrFail();
        $theme  = Theme::where('slug', 'midnight-luxe')->where('status', 'active')->firstOrFail();
        $ctx    = ThemeController::buildVendorContext($vendor, $theme);

        $this->expectException(MissingThemeTemplateException::class);
        ThemeRuntimeService::render($theme, 'nonexistent.template', $ctx);
    }
}
