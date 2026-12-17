<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingJournalLine extends Model
{
    protected $table = 'accounting_journal_lines';
    public $timestamps = false;
    protected $guarded = [];

    public function entry()
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }

    public function account()
    {
        return $this->belongsTo(AccountingAccount::class, 'account_id');
    }
}
