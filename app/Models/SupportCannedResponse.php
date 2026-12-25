<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportCannedResponse extends Model
{
    protected $table = 'support_canned_responses';
    protected $guarded = ['id'];
    protected $casts = ['actions' => 'array', 'active' => 'boolean'];
}
