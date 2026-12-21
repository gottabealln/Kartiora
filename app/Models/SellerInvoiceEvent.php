<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerInvoiceEvent extends Model
{
    protected $table = 'seller_invoice_events';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];
}
