<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportAnnouncement extends Model
{
    protected $table = 'support_announcements';
    protected $guarded = ['id'];

    protected $casts = [
        'active'    => 'boolean',
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
    ];
}
