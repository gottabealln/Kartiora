<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerInvoiceItem extends Model
{
    protected $table = 'seller_invoice_items';
    public $timestamps = false;
    protected $guarded = [];
}
