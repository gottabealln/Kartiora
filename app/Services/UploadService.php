<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class UploadService
{
    public static function handleImageUpload(?UploadedFile $file, string $subDir, ?string &$error = null): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            $error = 'Image must be smaller than 5 MB.';
            return null;
        }

        $imgInfo = @getimagesize($file->getRealPath());
        if ($imgInfo === false) {
            $error = 'Uploaded file is not a valid image.';
            return null;
        }

        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        $mime = $imgInfo['mime'] ?? '';
        if (!isset($allowedMime[$mime])) {
            $error = 'Only JPG, PNG, WebP, and GIF images are allowed.';
            return null;
        }

        $ext       = $allowedMime[$mime];
        $safeDir   = trim($subDir, '/\\');
        $targetDir = public_path('uploads' . DIRECTORY_SEPARATOR . $safeDir);
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
            $error = 'Could not create upload directory (check server permissions on public/uploads).';
            return null;
        }
        if (!is_writable($targetDir)) {
            $error = 'Upload directory is not writable by the web server (public/uploads/' . $safeDir . ').';
            return null;
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        try {
            $file->move($targetDir, $filename);
        } catch (\Throwable $e) {
            $error = 'Could not save uploaded image: ' . $e->getMessage();
            return null;
        }

        return 'uploads/' . $safeDir . '/' . $filename;
    }

    public static function handleFaviconUpload(?UploadedFile $file, string $subDir = 'favicons', ?string &$error = null): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            $error = 'Favicon must be smaller than 2 MB.';
            return null;
        }

        $clientExt = strtolower($file->getClientOriginalExtension());
        $realPath  = $file->getRealPath();
        $ext       = null;

        if ($clientExt === 'ico') {
            $header = @file_get_contents($realPath, false, null, 0, 8);
            if ($header !== false && (substr($header, 0, 4) === "\x00\x00\x01\x00" || substr($header, 0, 4) === "\x89PNG")) {
                $ext = 'ico';
            } else {
                $error = 'Uploaded .ico file is not a valid icon.';
                return null;
            }
        } elseif ($clientExt === 'svg') {
            $svg = @file_get_contents($realPath);
            if ($svg === false || stripos($svg, '<svg') === false) {
                $error = 'Uploaded file is not a valid SVG icon.';
                return null;
            }
            if (preg_match('/<script|javascript:|on[a-z]+\s*=/i', $svg)) {
                $error = 'SVG favicon contains disallowed script content.';
                return null;
            }
            $ext = 'svg';
        } else {
            $imgInfo = @getimagesize($realPath);
            $allowedMime = [
                'image/png'  => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
                'image/x-icon' => 'ico',
                'image/vnd.microsoft.icon' => 'ico',
            ];
            $mime = is_array($imgInfo) ? ($imgInfo['mime'] ?? '') : '';
            if (!isset($allowedMime[$mime])) {
                $error = 'Only ICO, PNG, SVG, WebP, JPG, and GIF favicons are allowed.';
                return null;
            }
            $ext = $allowedMime[$mime];
        }

        $safeDir   = trim($subDir, '/\\');
        $targetDir = public_path('uploads' . DIRECTORY_SEPARATOR . $safeDir);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
            $error = 'Could not create favicon upload directory.';
            return null;
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $file->move($targetDir, $filename);

        return 'uploads/' . $safeDir . '/' . $filename;
    }

    public static function handleVideoUpload(?UploadedFile $file, string $subDir, ?string &$error = null): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        if ($file->getSize() > 25 * 1024 * 1024) {
            $error = 'Video must be smaller than 25 MB.';
            return null;
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['mp4', 'webm', 'ogg'], true)) {
            $error = 'Only MP4, WebM, and OGG videos are allowed.';
            return null;
        }

        $safeDir   = trim($subDir, '/\\');
        $targetDir = public_path('uploads' . DIRECTORY_SEPARATOR . $safeDir);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
            $error = 'Could not create video upload directory.';
            return null;
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $file->move($targetDir, $filename);

        return 'uploads/' . $safeDir . '/' . $filename;
    }

    public static function deleteLocalUpload(?string $relativePath): void
    {
        if (!$relativePath || preg_match('#^https?://#i', $relativePath)) {
            return;
        }
        if (strpos($relativePath, 'uploads/') !== 0) {
            return;
        }
        $fullPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
