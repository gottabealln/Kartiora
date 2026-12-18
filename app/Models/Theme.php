<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $table = 'themes';
    protected $guarded = [];
    protected $casts = [
        'manifest'   => 'array',
        'is_default' => 'boolean',
    ];

    public function viewsPath(): string
    {
        return storage_path("app/themes/{$this->slug}/{$this->version}/views");
    }

    public function componentsPath(): string
    {
        return storage_path("app/themes/{$this->slug}/{$this->version}/components");
    }

    public function publicAssetsPath(): string
    {
        return public_path("themes/{$this->slug}/{$this->version}");
    }

    public function assetUrl(string $path): string
    {
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        return "/themes/{$this->slug}/{$this->version}/{$clean}";
    }

    public function settingsSchema(): array
    {
        return is_array($this->manifest['settings'] ?? null) ? $this->manifest['settings'] : [];
    }
}
