<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicketMessage extends Model
{
    protected $table = 'support_ticket_messages';
    protected $guarded = ['id'];

    protected $casts = [
        'is_internal_note' => 'boolean',
        'mentions'         => 'array',
    ];
}
