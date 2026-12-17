<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingPayoutItem extends Model
{
    protected $table = 'accounting_payout_items';
    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    public function batch()
    {
        return $this->belongsTo(AccountingPayoutBatch::class, 'batch_id');
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }
}
