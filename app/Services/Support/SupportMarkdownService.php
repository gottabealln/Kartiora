<?php

namespace App\Services\Support;

class SupportMarkdownService
{
    /**
     * Render a strictly sanitized subset of Markdown to safe HTML (XSS-safe).
     */
    public static function toSafeHtml(string $markdown): string
    {
        $escaped = htmlspecialchars(str_replace(["\r\n", "\r"], "\n", $markdown), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Fenced code blocks
        $escaped = preg_replace_callback('/```([a-zA-Z0-9_-]*)\n(.*?)```/s', function ($m) {
            return '<pre class="bg-dark text-light p-3 rounded-3 small overflow-auto my-2"><code>' . trim($m[2]) . '</code></pre>';
        }, $escaped);

        // Inline code
        $escaped = preg_replace('/`([^`\n]+)`/', '<code class="px-1 py-0.5 rounded bg-light border text-dark">$1</code>', $escaped);

        // Bold & italic
        $escaped = preg_replace('/\*\*([^\*\n]+)\*\*/', '<strong>$1</strong>', $escaped);
        $escaped = preg_replace('/\*([^\*\n]+)\*/', '<em>$1</em>', $escaped);

        // Headings
        $escaped = preg_replace('/^### (.+)$/m', '<h6 class="fw-bold mt-3 mb-1">$1</h6>', $escaped);
        $escaped = preg_replace('/^## (.+)$/m', '<h5 class="fw-bold mt-3 mb-2">$1</h5>', $escaped);
        $escaped = preg_replace('/^# (.+)$/m', '<h4 class="fw-bold mt-3 mb-2">$1</h4>', $escaped);

        // Safe links (https/http only)
        $escaped = preg_replace(
            '/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/',
            '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>',
            $escaped
        );

        // Unordered list items
        $escaped = preg_replace('/^- (.+)$/m', '<li>$1</li>', $escaped);
        $escaped = preg_replace('/(<li>.*<\/li>\n?)+/s', '<ul class="mb-2 ps-3">$0</ul>', $escaped);

        // Line breaks outside block elements
        return nl2br($escaped, false);
    }

    /**
     * Redact sensitive tokens, passwords, card numbers, and bearer headers from captured context.
     */
    public static function redactContext(array $ctx): array
    {
        $blockedKeys = ['password', 'token', 'secret', 'authorization', 'cookie', 'card', 'cvv', 'bank_account', 'body', 'csrf'];
        $clean = [];

        foreach ($ctx as $k => $v) {
            $lk = strtolower((string) $k);
            $skip = false;
            foreach ($blockedKeys as $bk) {
                if (str_contains($lk, $bk)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }
            if (is_array($v)) {
                $clean[$k] = self::redactContext($v);
            } elseif (is_string($v)) {
                // Strip bearer tokens, query tokens, and long digit runs (card/account numbers)
                $s = preg_replace('/(bearer\s+[A-Za-z0-9\-._~+\/]+=*)/i', '[REDACTED]', $v);
                $s = preg_replace('/([?&](?:token|key|secret|password|auth)=)[^&\s]+/i', '$1[REDACTED]', $s);
                $s = preg_replace('/\b\d{12,19}\b/', '[REDACTED_NUMBER]', $s);
                $clean[$k] = substr($s, 0, 500);
            } else {
                $clean[$k] = $v;
            }
        }

        return $clean;
    }
}
