<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingAdjustment extends Model
{
    protected $table = 'accounting_adjustments';
    protected $guarded = [];
    protected $casts = ['approved_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }
}
