<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorLoyaltySetting extends Model
{
    protected $table = 'vendor_loyalty_settings';
    protected $primaryKey = 'vendor_id';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
}
