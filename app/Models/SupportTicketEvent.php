<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicketEvent extends Model
{
    protected $table = 'support_ticket_events';
    public $timestamps = false;
    protected $guarded = ['id'];

    protected $casts = [
        'meta'       => 'array',
        'created_at' => 'datetime',
    ];
}
