<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionLedger extends Model
{
    protected $table = 'commission_ledger';
    protected $guarded = [];
    protected $casts = [
        'percent_applied' => 'float',
        'pool_paise'      => 'integer',
        'amount_paise'    => 'integer',
    ];
}
