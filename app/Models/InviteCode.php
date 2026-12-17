<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InviteCode extends Model
{
    protected $table = 'invite_codes';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'max_uses'   => 'integer',
        'used_count' => 'integer',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
