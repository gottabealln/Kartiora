<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerCustomer extends Model
{
    protected $table = 'reseller_customers';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
