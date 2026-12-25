<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportAutomationRule extends Model
{
    protected $table = 'support_automation_rules';
    protected $guarded = ['id'];

    protected $casts = [
        'conditions'    => 'array',
        'actions'       => 'array',
        'active'        => 'boolean',
        'last_fired_at' => 'datetime',
    ];
}
