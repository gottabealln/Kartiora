<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingTaxProfile extends Model
{
    protected $table = 'accounting_tax_profiles';
    protected $guarded = [];
    protected $casts = [
        'pan_encrypted'          => 'encrypted',
        'bank_account_encrypted' => 'encrypted',
        'ifsc_encrypted'         => 'encrypted',
    ];

    public static function mask(?string $val, int $visibleEnd = 4): string
    {
        $s = trim((string) $val);
        if ($s === '') return '—';
        if (strlen($s) <= $visibleEnd) return str_repeat('•', strlen($s));
        return str_repeat('•', strlen($s) - $visibleEnd) . substr($s, -$visibleEnd);
    }
}
