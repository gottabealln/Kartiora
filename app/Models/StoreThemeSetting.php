<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreThemeSetting extends Model
{
    protected $table = 'store_theme_settings';
    protected $guarded = [];
    protected $casts = [
        'settings' => 'array',
    ];
}
