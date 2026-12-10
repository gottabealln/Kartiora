<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSubscriber extends Model
{
    protected $table = 'notification_subscribers';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
