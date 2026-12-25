<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportSlaPolicy extends Model
{
    protected $table = 'support_sla_policies';
    protected $guarded = ['id'];

    protected $casts = [
        'business_hours_only' => 'boolean',
        'business_hours'      => 'array',
        'holidays'            => 'array',
        'active'              => 'boolean',
    ];
}
