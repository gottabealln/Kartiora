<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerLoyaltyPoint extends Model
{
    protected $table = 'buyer_loyalty_points';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
