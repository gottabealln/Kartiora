<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerClientMessage extends Model
{
    protected $table = 'reseller_client_messages';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
