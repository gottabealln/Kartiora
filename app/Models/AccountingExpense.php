<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingExpense extends Model
{
    protected $table = 'accounting_expenses';
    protected $guarded = [];
    protected $casts = ['expense_date' => 'date'];
}
