<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingPayoutBatch extends Model
{
    protected $table = 'accounting_payout_batches';
    protected $guarded = [];
    protected $casts = ['approved_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(AccountingPayoutItem::class, 'batch_id');
    }
}
