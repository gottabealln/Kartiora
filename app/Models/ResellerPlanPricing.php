<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerPlanPricing extends Model
{
    protected $table = 'reseller_plans_pricing';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
