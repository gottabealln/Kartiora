<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingInvoiceItem extends Model
{
    protected $table = 'accounting_invoice_items';
    public $timestamps = false;
    protected $guarded = [];
}
