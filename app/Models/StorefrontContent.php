<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StorefrontContent extends Model
{
    protected $table = 'storefront_contents';

    protected $fillable = [
        'vendor_id',
        'draft_json',
        'published_json',
        'published_version',
        'published_at',
    ];

    protected $casts = [
        'draft_json'        => 'array',
        'published_json'    => 'array',
        'published_version' => 'integer',
        'published_at'      => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(StorefrontContentVersion::class, 'vendor_id', 'vendor_id')
            ->orderByDesc('version_number');
    }
}
