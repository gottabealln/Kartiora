<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InviteRedemption extends Model
{
    protected $table = 'invite_redemptions';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'redeemed_at' => 'datetime',
    ];
}
