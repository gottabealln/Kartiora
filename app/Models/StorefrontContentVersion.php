<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorefrontContentVersion extends Model
{
    protected $table = 'storefront_content_versions';

    public $timestamps = false;

    protected $fillable = [
        'vendor_id',
        'version_number',
        'label',
        'ui_theme',
        'content_json',
        'created_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'content_json'   => 'array',
        'created_at'     => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
