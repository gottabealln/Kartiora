<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerActivityLog extends Model
{
    protected $table = 'seller_activity_logs';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
