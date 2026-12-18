<?php

namespace App\Exceptions;

use RuntimeException;

class MissingThemeTemplateException extends RuntimeException
{
    public function __construct(
        public readonly string $themeSlug,
        public readonly string $themeVersion,
        public readonly string $template,
        public readonly ?string $storeSlug = null,
    ) {
        $storePart = $storeSlug ? " for store '{$storeSlug}'" : '';
        parent::__construct(
            "Theme '{$themeSlug}@{$themeVersion}' is missing required template 'theme::{$template}'{$storePart}."
        );
    }
}
