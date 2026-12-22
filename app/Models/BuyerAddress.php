<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerAddress extends Model
{
    protected $table = 'buyer_addresses';

    protected $fillable = [
        'buyer_id',
        'full_name',
        'phone',
        'email',
        'address_line',
        'city',
        'state',
        'pincode',
        'landmark',
        'delivery_instructions',
        'is_default',
    ];

    protected $casts = [
        'buyer_id'   => 'integer',
        'is_default' => 'boolean',
    ];
}
