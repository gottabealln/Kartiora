<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportNotification extends Model
{
    protected $table = 'support_notifications';
    protected $guarded = ['id'];
    protected $casts = ['read_at' => 'datetime'];
}
