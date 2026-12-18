<?php

namespace App\Services;

use App\Models\Theme;
use App\Models\ThemeInstallLog;
use App\Theme\ThemeContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ThemeInstallerService
{
    /**
     * Full transactional install pipeline:
     * validate -> extract to versioned storage/public -> test-render every template -> save draft DB row.
     * Cleans up completely on any failure.
     *
     * @return array{ok:bool, theme:?Theme, errors:string[], warnings:string[]}
     */
    public static function installFromZip(string $zipPath, string $uploadedBy = 'superadmin', bool $autoActivate = false, bool $markDefault = false): array
    {
        $val = ThemeValidatorService::validateZip($zipPath);
        $slug    = (string) ($val['manifest']['slug'] ?? '');
        $version = (string) ($val['manifest']['version'] ?? '');

        if (!$val['ok']) {
            ThemeInstallLog::create([
                'uploaded_by' => $uploadedBy,
                'slug'        => $slug ?: null,
                'version'     => $version ?: null,
                'result'      => 'failed',
                'errors'      => $val['errors'],
                'warnings'    => $val['warnings'],
                'created_at'  => now(),
            ]);
            return ['ok' => false, 'theme' => null, 'errors' => $val['errors'], 'warnings' => $val['warnings']];
        }

        $manifest    = $val['manifest'];
        $checksum    = hash_file('sha256', $zipPath);
        $storageBase = storage_path("app/themes/{$slug}/{$version}");
        $publicBase  = public_path("themes/{$slug}/{$version}");

        try {
            File::ensureDirectoryExists($storageBase . '/views');
            File::ensureDirectoryExists($storageBase . '/components');
            File::ensureDirectoryExists($publicBase);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('Could not reopen zip archive for extraction.');
            }

            $previewRel = trim((string) ($manifest['preview'] ?? 'preview.jpg'));
            $previewPublicUrl = null;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || str_ends_with($name, '/')) continue;
                $content = (string) $zip->getFromIndex($i);

                if (str_starts_with($name, 'views/') || str_starts_with($name, 'components/') || $name === 'theme.json') {
                    $dest = $storageBase . '/' . $name;
                    File::ensureDirectoryExists(dirname($dest));
                    File::put($dest, $content);
                } elseif (str_starts_with($name, 'assets/')) {
                    $relAsset = substr($name, strlen('assets/'));
                    $dest = $publicBase . '/' . $relAsset;
                    File::ensureDirectoryExists(dirname($dest));
                    File::put($dest, $content);
                } elseif ($name === $previewRel) {
                    $dest = $publicBase . '/' . basename($previewRel);
                    File::put($dest, $content);
                    $previewPublicUrl = "/themes/{$slug}/{$version}/" . basename($previewRel);
                }
            }
            $zip->close();

            // Create temporary unsaved Theme model for test-rendering every declared template
            $tempTheme = new Theme([
                'slug'     => $slug,
                'name'     => (string) $manifest['name'],
                'version'  => $version,
                'contract' => (string) $manifest['contract'],
                'manifest' => $manifest,
            ]);

            $defaultSettings = [];
            foreach (($manifest['settings'] ?? []) as $s) {
                if (isset($s['key'])) $defaultSettings[$s['key']] = $s['default'] ?? null;
            }
            $sampleCtx = ThemeContext::sample([
                'slug'    => $slug,
                'name'    => (string) $manifest['name'],
                'version' => $version,
            ], $defaultSettings);

            foreach (($manifest['templates'] ?? []) as $tpl) {
                ThemeRuntimeService::render($tempTheme, (string) $tpl, $sampleCtx);
            }

            // Persist in DB inside a transaction
            $theme = DB::transaction(function () use ($slug, $version, $manifest, $previewPublicUrl, $checksum, $uploadedBy, $autoActivate, $markDefault, $val) {
                if ($markDefault) {
                    Theme::where('is_default', true)->update(['is_default' => false]);
                }
                $created = Theme::create([
                    'slug'         => $slug,
                    'name'         => (string) $manifest['name'],
                    'version'      => $version,
                    'contract'     => (string) $manifest['contract'],
                    'status'       => $autoActivate ? 'active' : 'draft',
                    'manifest'     => $manifest,
                    'preview_path' => $previewPublicUrl,
                    'checksum'     => $checksum,
                    'is_default'   => $markDefault,
                    'uploaded_by'  => $uploadedBy,
                ]);

                ThemeInstallLog::create([
                    'uploaded_by' => $uploadedBy,
                    'slug'        => $slug,
                    'version'     => $version,
                    'result'      => 'success',
                    'errors'      => [],
                    'warnings'    => $val['warnings'],
                    'created_at'  => now(),
                ]);

                return $created;
            });

            Artisan::call('view:clear');

            return ['ok' => true, 'theme' => $theme, 'errors' => [], 'warnings' => $val['warnings']];
        } catch (\Throwable $e) {
            // Full cleanup on failure — platform stays untouched
            if (is_dir($storageBase)) File::deleteDirectory($storageBase);
            if (is_dir($publicBase)) File::deleteDirectory($publicBase);

            $errList = ['Install / test-render failed: ' . $e->getMessage()];
            ThemeInstallLog::create([
                'uploaded_by' => $uploadedBy,
                'slug'        => $slug ?: null,
                'version'     => $version ?: null,
                'result'      => 'failed',
                'errors'      => $errList,
                'warnings'    => $val['warnings'],
                'created_at'  => now(),
            ]);

            return ['ok' => false, 'theme' => null, 'errors' => $errList, 'warnings' => $val['warnings']];
        }
    }
}
