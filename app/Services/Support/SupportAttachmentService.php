<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class SupportAttachmentService
{
    public const MAX_FILES = 5;
    public const MAX_BYTES = 10485760; // 10 MB

    public const ALLOWED_EXTENSIONS = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'pdf'  => 'application/pdf',
        'txt'  => 'text/plain',
        'log'  => 'text/plain',
        'csv'  => 'text/csv',
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
    ];

    /**
     * Validate, strip EXIF metadata from images, optionally ClamAV-scan, and store on private disk.
     */
    public static function storeFiles(
        SupportTicket $ticket,
        array $files,
        string $uploaderType,
        ?int $uploaderId,
        ?int $messageId = null
    ): array {
        $saved = [];
        $errors = [];
        $count = 0;

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue;
            }
            if ($count >= self::MAX_FILES) {
                $errors[] = 'Maximum ' . self::MAX_FILES . ' attachments allowed per message.';
                break;
            }

            $origName = (string) $file->getClientOriginalName();
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!isset(self::ALLOWED_EXTENSIONS[$ext])) {
                $errors[] = "File '{$origName}' rejected: unsupported or executable file type.";
                continue;
            }

            $size = (int) $file->getSize();
            if ($size <= 0 || $size > self::MAX_BYTES) {
                $errors[] = "File '{$origName}' rejected: must be under 10 MB.";
                continue;
            }

            $tmpPath = $file->getRealPath();
            if (!$tmpPath || !is_readable($tmpPath)) {
                $errors[] = "File '{$origName}' could not be read.";
                continue;
            }

            // Magic-byte sanity check for images & PDF
            if (!self::passesMagicBytes($tmpPath, $ext)) {
                $errors[] = "File '{$origName}' failed content-type verification.";
                continue;
            }

            // Optional ClamAV scan if clamscan binary exists
            $scanStatus = 'skipped_no_clamav';
            if (self::isClamAvAvailable()) {
                $exitCode = 0;
                $out = [];
                @exec('clamscan --no-summary ' . escapeshellarg($tmpPath) . ' 2>&1', $out, $exitCode);
                if ($exitCode === 1) {
                    $errors[] = "File '{$origName}' failed malware scan and was rejected.";
                    continue;
                }
                $scanStatus = $exitCode === 0 ? 'clean' : 'skipped_no_clamav';
            }

            $relDir  = 'support_attachments/' . $ticket->public_uid;
            $absDir  = storage_path('app/private/' . $relDir);
            if (!is_dir($absDir)) {
                @mkdir($absDir, 0775, true);
            }

            $safeName  = Str::uuid()->toString() . '.' . $ext;
            $absTarget = $absDir . DIRECTORY_SEPARATOR . $safeName;
            $relPath   = $relDir . '/' . $safeName;

            // Strip EXIF/metadata on raster images when GD is available
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && self::stripImageMetadata($tmpPath, $absTarget, $ext)) {
                // Saved cleanly via GD re-encode
            } else {
                @copy($tmpPath, $absTarget);
            }

            if (!is_file($absTarget)) {
                $errors[] = "Failed to save '{$origName}'.";
                continue;
            }

            $saved[] = SupportTicketAttachment::create([
                'ticket_id'        => $ticket->id,
                'message_id'       => $messageId,
                'uploaded_by_type' => $uploaderType,
                'uploaded_by_id'   => $uploaderId,
                'original_name'    => substr(preg_replace('/[^\w.\- ()]/u', '_', $origName), 0, 240),
                'stored_path'      => $relPath,
                'mime_type'        => self::ALLOWED_EXTENSIONS[$ext],
                'size_bytes'       => (int) @filesize($absTarget),
                'sha256'           => @hash_file('sha256', $absTarget) ?: null,
                'scan_status'      => $scanStatus,
            ]);
            $count++;
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    public static function absolutePath(SupportTicketAttachment $att): string
    {
        return storage_path('app/private/' . ltrim((string) $att->stored_path, '/'));
    }

    private static function passesMagicBytes(string $path, string $ext): bool
    {
        $head = @file_get_contents($path, false, null, 0, 16);
        if ($head === false) {
            return false;
        }
        return match ($ext) {
            'png'         => str_starts_with($head, "\x89PNG\r\n\x1a\n"),
            'jpg', 'jpeg' => str_starts_with($head, "\xFF\xD8\xFF"),
            'gif'         => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            'webp'        => str_starts_with($head, 'RIFF') && str_contains($head, 'WEBP'),
            'pdf'         => str_starts_with($head, '%PDF-'),
            default       => true,
        };
    }

    private static function stripImageMetadata(string $src, string $dst, string $ext): bool
    {
        if (!function_exists('imagecreatefromstring')) {
            return false;
        }
        $raw = @file_get_contents($src);
        if ($raw === false) {
            return false;
        }
        $img = @imagecreatefromstring($raw);
        if (!$img) {
            return false;
        }
        $ok = match ($ext) {
            'png'         => @imagepng($img, $dst, 6),
            'webp'        => function_exists('imagewebp') ? @imagewebp($img, $dst, 88) : false,
            'jpg', 'jpeg' => @imagejpeg($img, $dst, 88),
            default       => false,
        };
        @imagedestroy($img);
        return (bool) $ok;
    }

    private static function isClamAvAvailable(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return false;
        }
        $which = @trim((string) @shell_exec('command -v clamscan 2>/dev/null'));
        return $which !== '';
    }
}
