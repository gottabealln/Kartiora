<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HierarchyAuditLog extends Model
{
    protected $table = 'hierarchy_audit_logs';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];
}
