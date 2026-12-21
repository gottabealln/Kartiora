<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerInvoice extends Model
{
    protected $table = 'seller_invoices';
    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime',
        'due_at'    => 'datetime',
        'irn_data'  => 'array',
    ];

    public function items()
    {
        return $this->hasMany(SellerInvoiceItem::class, 'invoice_id')->orderBy('serial_no');
    }

    public function events()
    {
        return $this->hasMany(SellerInvoiceEvent::class, 'invoice_id')->orderByDesc('id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function originalInvoice()
    {
        return $this->belongsTo(self::class, 'original_invoice_id');
    }

    public function creditNotes()
    {
        return $this->hasMany(self::class, 'original_invoice_id')->where('document_type', 'credit_note');
    }

    public function getSnapshotDataAttribute(): array
    {
        $decoded = json_decode((string) $this->snapshot, true);
        return is_array($decoded) ? $decoded : [];
    }
}
