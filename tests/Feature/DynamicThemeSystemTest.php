<?php

namespace Tests\Feature;

use App\Models\StoreThemeSetting;
use App\Models\Theme;
use App\Models\Vendor;
use App\Services\ThemeInstallerService;
use App\Services\ThemeRuntimeService;
use App\Services\ThemeValidatorService;
use App\Theme\ThemeContext;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class DynamicThemeSystemTest extends TestCase
{
    private function makeZip(array $files): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kt_theme_test_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        return $path;
    }

    private function validThemeFiles(string $slug, string $version = '1.0.0', string $marker = 'STARTER'): array
    {
        return [
            'theme.json' => json_encode([
                'name'      => 'Test Theme ' . $slug,
                'slug'      => $slug,
                'version'   => $version,
                'contract'  => '1',
                'preview'   => 'preview.jpg',
                'templates' => ['home', 'product', 'cart', 'checkout'],
                'settings'  => [
                    ['key' => 'primary_color', 'label' => 'Primary Color', 'type' => 'color', 'default' => '#003B95'],
                    ['key' => 'banner_text',   'label' => 'Banner',        'type' => 'text',  'default' => $marker],
                ],
            ]),
            'views/layouts/app.blade.php' => '<!DOCTYPE html><html><body class="kt kt-{{ $kt->theme[\'slug\'] }}" style="{{ $kt->cssVars() }}">@yield(\'kt_content\')</body></html>',
            'views/home.blade.php'        => '@extends(\'theme::layouts.app\') @section(\'kt_content\') <h1>{{ $kt->store[\'name\'] }}</h1><p>{{ $kt->setting(\'banner_text\') }}</p><x-theme::card :title="$kt->theme[\'slug\']" /> @endsection',
            'views/product.blade.php'     => '@extends(\'theme::layouts.app\') @section(\'kt_content\') <div>{{ $kt->page[\'product\'][\'name\'] ?? \'\' }}</div> @endsection',
            'views/cart.blade.php'        => '@extends(\'theme::layouts.app\') @section(\'kt_content\') <div>Cart: {{ $kt->cart[\'count\'] }}</div> @endsection',
            'views/checkout.blade.php'    => '@extends(\'theme::layouts.app\') @section(\'kt_content\') <div>Checkout</div> @endsection',
            'components/card.blade.php'   => '@props([\'title\'])<div class="kt-card">{{ $title }}</div>',
            'assets/theme.css'            => '.kt-card { padding: 12px; }',
            'assets/theme.js'             => '(function(){ if (window.Kartiora) {} })();',
        ];
    }

    public function test_validator_rejects_zip_slip_forbidden_php_blade_svg_and_reserved_names(): void
    {
        // 1. Zip-slip
        $z1 = $this->makeZip(array_merge($this->validThemeFiles('bad-slip'), ['../escape.txt' => 'x']));
        $r1 = ThemeValidatorService::validateZip($z1);
        @unlink($z1);
        $this->assertFalse($r1['ok']);
        $this->assertStringContainsString('Zip-slip', implode(' ', $r1['errors']));

        // 2. PHP inside assets/
        $z2 = $this->makeZip(array_merge($this->validThemeFiles('bad-php'), ['assets/shell.php' => '<?php echo 1;']));
        $r2 = ThemeValidatorService::validateZip($z2);
        @unlink($z2);
        $this->assertFalse($r2['ok']);

        // 3. Forbidden Blade directive (@php) & reserved variable shadowing
        $badBlade = $this->validThemeFiles('bad-blade');
        $badBlade['views/home.blade.php'] = '@php $x = 1; @endphp @foreach($kt->page[\'products\'] as $kt) {{ $kt }} @endforeach';
        $z3 = $this->makeZip($badBlade);
        $r3 = ThemeValidatorService::validateZip($z3);
        @unlink($z3);
        $this->assertFalse($r3['ok']);
        $this->assertStringContainsString('@php', implode(' ', $r3['errors']));
        $this->assertStringContainsString('reserved', strtolower(implode(' ', $r3['errors'])));

        // 4. SVG with <script>
        $badSvg = $this->validThemeFiles('bad-svg');
        $badSvg['assets/icon.svg'] = '<svg><script>alert(1)</script></svg>';
        $z4 = $this->makeZip($badSvg);
        $r4 = ThemeValidatorService::validateZip($z4);
        @unlink($z4);
        $this->assertFalse($r4['ok']);
        $this->assertStringContainsString('SVG', implode(' ', $r4['errors']));

        // 5. Reserved setting key
        $badSetting = $this->validThemeFiles('bad-setting');
        $m = json_decode($badSetting['theme.json'], true);
        $m['settings'][] = ['key' => 'store', 'label' => 'Store', 'type' => 'text', 'default' => 'x'];
        $badSetting['theme.json'] = json_encode($m);
        $z5 = $this->makeZip($badSetting);
        $r5 = ThemeValidatorService::validateZip($z5);
        @unlink($z5);
        $this->assertFalse($r5['ok']);
        $this->assertStringContainsString('reserved', strtolower(implode(' ', $r5['errors'])));
    }

    public function test_install_duplicate_rejection_isolation_and_non_admin_block(): void
    {
        $slugA = 'iso-alpha-' . uniqid();
        $slugB = 'iso-beta-' . uniqid();

        $zipA = $this->makeZip($this->validThemeFiles($slugA, '1.0.0', 'ALPHA-MARKER'));
        $zipB = $this->makeZip($this->validThemeFiles($slugB, '1.0.0', 'BETA-MARKER'));

        $instA = ThemeInstallerService::installFromZip($zipA, 'test-admin', true, false);
        $instB = ThemeInstallerService::installFromZip($zipB, 'test-admin', true, false);
        $this->assertTrue($instA['ok'], implode(' | ', $instA['errors']));
        $this->assertTrue($instB['ok'], implode(' | ', $instB['errors']));

        // Duplicate slug+version must be rejected
        $dup = ThemeInstallerService::installFromZip($zipA, 'test-admin');
        $this->assertFalse($dup['ok']);

        // Two themes render cleanly in the same process without cross-contamination
        $htmlA = ThemeRuntimeService::render($instA['theme'], 'home', ThemeContext::sample(['slug' => $slugA], ['banner_text' => 'ALPHA-MARKER']));
        $htmlB = ThemeRuntimeService::render($instB['theme'], 'home', ThemeContext::sample(['slug' => $slugB], ['banner_text' => 'BETA-MARKER']));
        $this->assertStringContainsString('ALPHA-MARKER', $htmlA);
        $this->assertStringNotContainsString('BETA-MARKER', $htmlA);
        $this->assertStringContainsString('BETA-MARKER', $htmlB);
        $this->assertStringNotContainsString('ALPHA-MARKER', $htmlB);

        // Non-admin (seller) cannot upload themes to Super Admin route
        $seller = Vendor::first();
        if ($seller) {
            $this->actingAs($seller, 'seller')->post('/superadmin/themes/upload')->assertRedirect('/superadmin/login');
        }

        // Cleanup test artifacts
        @unlink($zipA);
        @unlink($zipB);
        File::deleteDirectory(storage_path("app/themes/{$slugA}"));
        File::deleteDirectory(storage_path("app/themes/{$slugB}"));
        File::deleteDirectory(public_path("themes/{$slugA}"));
        File::deleteDirectory(public_path("themes/{$slugB}"));
        $instA['theme']->delete();
        $instB['theme']->delete();
    }
}
