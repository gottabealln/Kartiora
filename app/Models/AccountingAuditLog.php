<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingAuditLog extends Model
{
    protected $table = 'accounting_audit_logs';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'before_json' => 'array',
        'after_json'  => 'array',
        'created_at'  => 'datetime',
    ];
}
