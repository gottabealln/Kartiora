<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingReconciliation extends Model
{
    protected $table = 'accounting_reconciliations';
    protected $guarded = [];
    protected $casts = ['txn_date' => 'date'];
}
