<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformOffer extends Model
{
    protected $table = 'platform_offers';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
