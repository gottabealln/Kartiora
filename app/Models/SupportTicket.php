<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportTicket extends Model
{
    protected $table = 'support_tickets';

    protected $guarded = ['id'];

    protected $casts = [
        'started_after_change'        => 'boolean',
        'context_consent'             => 'boolean',
        'technical_context'           => 'array',
        'tags'                        => 'array',
        'sla_first_response_breached' => 'boolean',
        'sla_resolution_breached'     => 'boolean',
        'requester_unread'            => 'boolean',
        'staff_unread'                => 'boolean',
        'first_response_due_at'       => 'datetime',
        'first_responded_at'          => 'datetime',
        'resolution_due_at'           => 'datetime',
        'sla_paused_at'               => 'datetime',
        'sla_warning_sent_at'         => 'datetime',
        'last_requester_reply_at'     => 'datetime',
        'last_agent_reply_at'         => 'datetime',
        'resolved_at'                 => 'datetime',
        'closed_at'                   => 'datetime',
        'pending_reminder_sent_at'    => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id')->orderBy('id');
    }

    public function publicMessages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id')
            ->where('is_internal_note', false)
            ->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupportTicketAttachment::class, 'ticket_id')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SupportTicketEvent::class, 'ticket_id')->orderByDesc('id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(SupportAgent::class, 'assigned_agent_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SupportCategory::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(SupportCategory::class, 'subcategory_id');
    }

    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SupportSlaPolicy::class, 'sla_policy_id');
    }

    public function knownIssue(): BelongsTo
    {
        return $this->belongsTo(SupportKnownIssue::class, 'known_issue_id');
    }

    public function csat(): HasOne
    {
        return $this->hasOne(SupportCsatRating::class, 'ticket_id');
    }
}
