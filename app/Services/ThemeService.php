<?php

namespace App\Services;

class ThemeService
{
    public static function sanitizeHexColor(?string $hex, string $fallback): string
    {
        $hex = trim((string) $hex);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            return strtoupper($hex);
        }
        return strtoupper($fallback);
    }

    public static function hexToRgbArray(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    public static function rgbArrayToHex(int $r, int $g, int $b): string
    {
        return sprintf(
            '#%02X%02X%02X',
            max(0, min(255, $r)),
            max(0, min(255, $g)),
            max(0, min(255, $b))
        );
    }

    /**
     * Blend a hex color toward white (amount > 0) or black (amount < 0).
     * $amount in [-1.0, 1.0].
     */
    public static function blendHex(string $hex, float $amount): string
    {
        [$r, $g, $b] = self::hexToRgbArray($hex);
        if ($amount >= 0) {
            $r = (int) round($r + (255 - $r) * $amount);
            $g = (int) round($g + (255 - $g) * $amount);
            $b = (int) round($b + (255 - $b) * $amount);
        } else {
            $f = 1.0 + $amount;
            $r = (int) round($r * $f);
            $g = (int) round($g * $f);
            $b = (int) round($b * $f);
        }
        return self::rgbArrayToHex($r, $g, $b);
    }

    /**
     * Cap a color's HSL lightness so pale brand colors (e.g. from a light logo) stay readable
     * for text, buttons and icons on white backgrounds. Darker colors are returned unchanged.
     */
    public static function readableHex(string $hex, float $maxL = 0.42): string
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, self::hexToRgbArray($hex));
        $mx = max($r, $g, $b);
        $mn = min($r, $g, $b);
        $l  = ($mx + $mn) / 2;
        if ($l <= $maxL) {
            return strtoupper($hex);
        }
        $h = 0.0;
        $s = 0.0;
        if ($mx !== $mn) {
            $d = $mx - $mn;
            $s = $l > 0.5 ? $d / (2 - $mx - $mn) : $d / ($mx + $mn);
            if ($mx === $r)      $h = (($g - $b) / $d + ($g < $b ? 6 : 0)) / 6;
            elseif ($mx === $g)  $h = (($b - $r) / $d + 2) / 6;
            else                 $h = (($r - $g) / $d + 4) / 6;
        }
        $l = $maxL;
        $s = $s > 0.05 ? max($s, 0.45) : 0.0;
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $f = function (float $t) use ($p, $q): float {
            $t = fmod($t + 1, 1);
            if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
            if ($t < 1 / 2) return $q;
            if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;
            return $p;
        };
        return self::rgbArrayToHex(
            (int) round($f($h + 1 / 3) * 255),
            (int) round($f($h) * 255),
            (int) round($f($h - 1 / 3) * 255)
        );
    }

    /**
     * Output a <style> tag overriding CSS variables for the active vendor's brand colors.
     * Exact byte-for-byte parity with legacy includes/theme_helper.php.
     */
    public static function renderVendorThemeStyle(array $vendor): string
    {
        $primary = self::readableHex(self::sanitizeHexColor($vendor['theme_primary'] ?? null, '#003B95'), 0.42);
        $accent  = self::readableHex(self::sanitizeHexColor($vendor['theme_accent'] ?? null, '#FF7A00'), 0.60);

        $primaryDeep   = self::blendHex($primary, -0.24);
        $primaryDark   = self::blendHex($primary, -0.45);
        $primarySoft   = self::blendHex($primary, 0.89);
        $primaryBorder = self::blendHex($primary, 0.72);
        $canvasBg      = self::blendHex($primary, 0.95);

        $accentDeep   = self::blendHex($accent, -0.14);
        $accentText   = self::blendHex($accent, -0.22);
        $accentSoft   = self::blendHex($accent, 0.87);
        $accentBorder = self::blendHex($accent, 0.68);

        [$pr, $pg, $pb] = self::hexToRgbArray($primary);
        [$ar, $ag, $ab] = self::hexToRgbArray($accent);

        return <<<HTML
    <style id="vendorDynamicTheme">
        :root {
            --gv-blue: {$primary};
            --gv-blue-deep: {$primaryDeep};
            --gv-indigo: {$primaryDark};
            --gv-accent: {$accent};
            --gv-accent-deep: {$accentDeep};
            --gv-accent-text: {$accentText};
            --gv-bg: {$canvasBg};
            --gv-lavender-soft: {$primarySoft};
            --gv-pink: {$accentSoft};
            --gv-border-primary: {$primaryBorder};
            --gv-border-accent: {$accentBorder};
            --gv-primary-rgb: {$pr}, {$pg}, {$pb};
            --gv-accent-rgb: {$ar}, {$ag}, {$ab};
            --gv-shadow-sm: 0 6px 20px rgba({$pr}, {$pg}, {$pb}, 0.06);
            --gv-shadow-md: 0 14px 36px rgba({$pr}, {$pg}, {$pb}, 0.11);
            --gv-shadow-blue: 0 10px 24px rgba({$ar}, {$ag}, {$ab}, 0.28);
        }
    </style>
HTML;
    }

    /**
     * Compute the Reseller Console dynamic CSS variable palette.
     */
    public static function resellerPalette(array $reseller): array
    {
        $rsPrimary = self::readableHex(self::sanitizeHexColor($reseller['theme_primary'] ?? '#003B95', '#003B95'), 0.42);
        $rsAccent  = self::readableHex(self::sanitizeHexColor($reseller['theme_accent'] ?? '#FF7A00', '#FF7A00'), 0.60);

        return [
            'primary'      => $rsPrimary,
            'primary_dark' => self::blendHex($rsPrimary, -0.25),
            'primary_soft' => self::blendHex($rsPrimary, 0.90),
            'accent'       => $rsAccent,
            'accent_hover' => self::blendHex($rsAccent, -0.14),
            'accent_soft'  => self::blendHex($rsAccent, 0.89),
            'canvas_bg'    => self::blendHex($rsPrimary, 0.96),
            'ink'          => self::blendHex($rsPrimary, -0.52),
        ];
    }

    /**
     * Compute the Partner Portal (/partner/{slug}) dynamic CSS variable palette.
     */
    public static function partnerPalette(array $reseller): array
    {
        $primary = self::readableHex(self::sanitizeHexColor($reseller['theme_primary'] ?? '#003B95', '#003B95'), 0.42);
        $accent  = self::readableHex(self::sanitizeHexColor($reseller['theme_accent'] ?? '#FF7A00', '#FF7A00'), 0.60);

        return [
            'primary'      => $primary,
            'primary_dark' => self::blendHex($primary, -0.28),
            'primary_soft' => self::blendHex($primary, 0.90),
            'accent'       => $accent,
            'accent_soft'  => self::blendHex($accent, 0.89),
            'bg'           => self::blendHex($primary, 0.95),
            'ink'          => self::blendHex($primary, -0.52),
        ];
    }
}
