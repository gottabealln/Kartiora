<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerWalletTxn extends Model
{
    protected $table = 'reseller_wallet_txns';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
