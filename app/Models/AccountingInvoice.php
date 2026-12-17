<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingInvoice extends Model
{
    protected $table = 'accounting_invoices';
    protected $guarded = [];
    protected $casts = [
        'issue_date'       => 'date',
        'due_date'         => 'date',
        'is_recurring'     => 'boolean',
        'last_reminder_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(AccountingInvoiceItem::class, 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(AccountingClientPayment::class, 'invoice_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }
}
