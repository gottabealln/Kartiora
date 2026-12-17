<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerPayout extends Model
{
    protected $table = 'reseller_payouts';
    protected $guarded = [];
    protected $casts = [
        'amount_paise' => 'integer',
        'paid_at'      => 'datetime',
    ];
}
