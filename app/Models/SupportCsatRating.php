<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportCsatRating extends Model
{
    protected $table = 'support_csat_ratings';
    protected $guarded = ['id'];
    protected $casts = ['flagged_for_lead' => 'boolean'];
}
