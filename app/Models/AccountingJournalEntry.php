<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingJournalEntry extends Model
{
    protected $table = 'accounting_journal_entries';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['entry_date' => 'date', 'created_at' => 'datetime'];

    public function lines()
    {
        return $this->hasMany(AccountingJournalLine::class, 'journal_entry_id');
    }
}
