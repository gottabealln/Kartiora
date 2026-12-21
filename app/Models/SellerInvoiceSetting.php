<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerInvoiceSetting extends Model
{
    protected $table = 'seller_invoice_settings';
    protected $guarded = [];
    protected $casts = [
        'gst_registered'    => 'boolean',
        'show_bank_details' => 'boolean',
        'auto_issue_cod'    => 'boolean',
        'e_invoice_enabled' => 'boolean',
    ];
}
