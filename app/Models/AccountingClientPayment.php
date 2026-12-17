<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingClientPayment extends Model
{
    protected $table = 'accounting_client_payments';
    protected $guarded = [];
    protected $casts = ['payment_date' => 'date'];

    public function invoice()
    {
        return $this->belongsTo(AccountingInvoice::class, 'invoice_id');
    }
}
