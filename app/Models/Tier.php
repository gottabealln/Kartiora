<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tier extends Model
{
    protected $table = 'tiers';
    protected $guarded = [];
    protected $casts = [
        'level'         => 'integer',
        'share_percent' => 'float',
        'max_children'  => 'integer',
        'active'        => 'boolean',
    ];
}
