<?php

namespace App\Services;

use App\Models\Theme;
use ZipArchive;

class ThemeValidatorService
{
    public const MAX_ZIP_BYTES = 10 * 1024 * 1024; // 10 MB

    public const ALLOWED_EXTENSIONS = [
        'blade.php', 'css', 'js', 'json', 'jpg', 'jpeg', 'png', 'webp', 'svg', 'woff2', 'woff',
    ];

    public const SUPPORTED_CONTRACTS = ['1'];

    public const REQUIRED_TEMPLATES = [
        'home', 'collection', 'search', 'product', 'cart', 'checkout', 'order-confirmation',
        'auth.login', 'auth.register', 'auth.forgot-password', 'auth.reset-password',
        'account.dashboard', 'account.profile', 'account.orders', 'account.order-detail',
        'account.addresses', 'account.wishlist', 'pages.static', 'pages.contact',
        'errors.404', 'errors.500',
    ];

    public static function requiredTemplates(): array
    {
        return (array) config('themes.required_templates', self::REQUIRED_TEMPLATES);
    }

    public static function templateToRelativePath(string $template): string
    {
        return 'views/' . str_replace('.', '/', ltrim($template, '/')) . '.blade.php';
    }

    public const ALLOWED_SETTING_TYPES = ['color', 'text', 'textarea', 'boolean', 'number', 'select', 'image'];

    public const RESERVED_NAMES = [
        'kt', 'store', 'cart', 'page', 'errors', 'loop', 'slot',
        'attributes', 'component', '__env', 'app', 'request', 'session',
    ];

    /**
     * Validate a theme zip file completely before extraction.
     *
     * @return array{ok:bool, errors:string[], warnings:string[], manifest:?array}
     */
    public static function validateZip(string $zipPath): array
    {
        $errors   = [];
        $warnings = [];
        $manifest = null;

        if (!is_file($zipPath)) {
            return ['ok' => false, 'errors' => ['Uploaded zip file not found.'], 'warnings' => [], 'manifest' => null];
        }

        if (filesize($zipPath) > self::MAX_ZIP_BYTES) {
            return ['ok' => false, 'errors' => ['Theme zip exceeds maximum allowed size of 10 MB.'], 'warnings' => [], 'manifest' => null];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['ok' => false, 'errors' => ['Invalid or corrupted zip archive.'], 'warnings' => [], 'manifest' => null];
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) continue;

            // Zip-slip & traversal protection
            if (
                str_contains($name, '..')
                || str_starts_with($name, '/')
                || str_starts_with($name, '\\')
                || str_contains($name, "\0")
                || preg_match('/^[a-zA-Z]:/', $name)
            ) {
                $errors[] = "Zip-slip / unsafe path detected: {$name}";
                continue;
            }

            if (str_ends_with($name, '/')) {
                continue; // directory entry
            }

            $entries[] = $name;

            // Extension allowlist check
            $lower = strtolower($name);
            $allowed = false;
            foreach (self::ALLOWED_EXTENSIONS as $ext) {
                if (str_ends_with($lower, '.' . $ext)) {
                    $allowed = true;
                    break;
                }
            }
            if (!$allowed) {
                $errors[] = "Forbidden file extension: {$name}";
                continue;
            }

            // No PHP files in assets/
            if (str_starts_with($lower, 'assets/') && str_ends_with($lower, '.php')) {
                $errors[] = "PHP files are strictly forbidden inside assets/: {$name}";
                continue;
            }

            // Static security scan per file type
            $content = (string) $zip->getFromIndex($i);
            if (str_ends_with($lower, '.blade.php')) {
                $bladeErrs = self::scanBlade($name, $content);
                $errors = array_merge($errors, $bladeErrs);
            } elseif (str_ends_with($lower, '.svg')) {
                if (preg_match('/<\s*script\b|on[a-z]+\s*=/i', $content)) {
                    $errors[] = "SVG contains forbidden script or event handler: {$name}";
                }
            } elseif (str_ends_with($lower, '.css')) {
                if (preg_match('/(^|\s)\.(?!kt-)[a-zA-Z][a-zA-Z0-9_-]*\s*[\{,:]/m', $content)) {
                    $warnings[] = "CSS file {$name} contains class selectors outside the kt- prefix.";
                }
            } elseif (str_ends_with($lower, '.js')) {
                if (preg_match('/\bwindow\.(?!Kartiora\b)[a-zA-Z_]/', $content)) {
                    $warnings[] = "JS file {$name} references a global outside window.Kartiora.";
                }
            }
        }

        // Top-level theme.json required
        $rawManifest = $zip->getFromName('theme.json');
        if ($rawManifest === false) {
            $errors[] = 'theme.json must exist at the top level of the zip archive.';
        } else {
            $decoded = json_decode($rawManifest, true);
            if (!is_array($decoded)) {
                $errors[] = 'theme.json is not valid JSON.';
            } else {
                $manifest = $decoded;
                $errors = array_merge($errors, self::validateManifest($decoded, $entries));
            }
        }

        $zip->close();

        return [
            'ok'       => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
            'manifest' => $manifest,
        ];
    }

    public static function validateManifest(array $m, array $zipEntries): array
    {
        $errors = [];

        $name     = trim((string) ($m['name'] ?? ''));
        $slug     = trim((string) ($m['slug'] ?? ''));
        $version  = trim((string) ($m['version'] ?? ''));
        $contract = (string) ($m['contract'] ?? '');

        if ($name === '') $errors[] = 'Manifest missing required "name".';
        if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9\-]*$/', $slug)) {
            $errors[] = 'Manifest "slug" must be lowercase alphanumeric with hyphens.';
        }
        if ($version === '' || !preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/', $version)) {
            $errors[] = 'Manifest "version" must be semantic (e.g. 1.0.0).';
        }
        if (!in_array($contract, self::SUPPORTED_CONTRACTS, true)) {
            $errors[] = "Unsupported contract version: {$contract}. Supported: " . implode(', ', self::SUPPORTED_CONTRACTS);
        }

        // Duplicate slug + version check
        if ($slug !== '' && $version !== '' && Theme::where('slug', $slug)->where('version', $version)->exists()) {
            $errors[] = "Theme {$slug} version {$version} is already installed.";
        }

        // Required layout + templates present in manifest and zip
        if (!in_array('views/layouts/app.blade.php', $zipEntries, true)) {
            $errors[] = 'Zip missing required layout file: views/layouts/app.blade.php';
        }
        $templates = is_array($m['templates'] ?? null) ? $m['templates'] : [];
        $normalizedTemplates = array_map(static fn ($t) => str_replace('/', '.', trim((string) $t)), $templates);
        $missingInManifest = [];
        $missingFiles      = [];
        foreach (self::requiredTemplates() as $req) {
            if (!in_array($req, $normalizedTemplates, true)) {
                $missingInManifest[] = $req;
            }
            $expectedFile = self::templateToRelativePath($req);
            if (!in_array($expectedFile, $zipEntries, true)) {
                $missingFiles[] = $expectedFile;
            }
        }
        if (!empty($missingInManifest)) {
            $errors[] = 'Manifest missing required templates: ' . implode(', ', $missingInManifest);
        }
        if (!empty($missingFiles)) {
            $errors[] = 'Zip missing required template files: ' . implode(', ', $missingFiles);
        }

        // Settings schema validation
        $settings = $m['settings'] ?? [];
        if (!is_array($settings)) {
            $errors[] = 'Manifest "settings" must be an array.';
        } else {
            $seenKeys = [];
            foreach ($settings as $s) {
                if (!is_array($s)) {
                    $errors[] = 'Each setting definition must be an object.';
                    continue;
                }
                $key  = (string) ($s['key'] ?? '');
                $type = (string) ($s['type'] ?? '');
                if (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                    $errors[] = "Invalid setting key '{$key}': must match ^[a-z][a-z0-9_]*$.";
                }
                if (in_array($key, self::RESERVED_NAMES, true)) {
                    $errors[] = "Setting key '{$key}' is a reserved platform name.";
                }
                if (isset($seenKeys[$key])) {
                    $errors[] = "Duplicate setting key '{$key}' in manifest.";
                }
                $seenKeys[$key] = true;
                if (!in_array($type, self::ALLOWED_SETTING_TYPES, true)) {
                    $errors[] = "Unsupported setting type '{$type}' for key '{$key}'.";
                }
            }
        }

        return $errors;
    }

    /**
     * Static Blade security & reserved-variable scanner.
     */
    public static function scanBlade(string $file, string $content): array
    {
        $errors = [];

        $forbiddenPatterns = [
            '/@php\b/i'                => '@php directive is forbidden',
            '/<\?php\b/i'              => 'Raw <?php tag is forbidden',
            '/<\?=/i'                  => 'Raw <?= tag is forbidden',
            '/\bextract\s*\(/i'        => 'extract() is forbidden',
            '/\bcompact\s*\(/i'        => 'compact() is forbidden',
            '/\$\$/'                   => 'Variable variables ($$) are forbidden',
            '/@inject\b/i'             => '@inject directive is forbidden',
            '/@use\b/i'                => '@use directive is forbidden',
            '/\benv\s*\(/i'            => 'env() is forbidden in themes',
            '/\bconfig\s*\(/i'         => 'config() is forbidden in themes',
            '/\bDB::/i'                => 'DB:: is forbidden in themes',
            '/\b(eval|exec|system|shell_exec|passthru|proc_open)\s*\(/i' => 'Code/shell execution is forbidden',
            '/\bfile_get_contents\s*\(/i' => 'file_get_contents() is forbidden',
            '/\b(include|include_once|require|require_once)\s*\(/i' => 'PHP include/require is forbidden',
        ];

        foreach ($forbiddenPatterns as $regex => $msg) {
            if (preg_match($regex, $content)) {
                $errors[] = "{$file}: {$msg}.";
            }
        }

        // Check reserved variable shadowing in @foreach / @forelse or assignments
        $reservedRegex = implode('|', array_map(fn ($r) => preg_quote($r, '/'), self::RESERVED_NAMES));
        if (preg_match('/@for(?:each|else)\s*\([^)]*\bas\s+(?:\$[a-zA-Z0-9_]+\s*=>\s*)?\$(' . $reservedRegex . ')\b/i', $content, $m)) {
            $errors[] = "{$file}: Loop variable \${$m[1]} shadows a reserved platform name.";
        }
        if (preg_match('/\$(' . $reservedRegex . ')\s*=(?!=)/', $content, $m)) {
            $errors[] = "{$file}: Assignment to reserved variable \${$m[1]} is forbidden.";
        }

        return $errors;
    }
}
