<?php

namespace App\Services\Support;

use App\Models\SupportAgent;
use App\Models\SupportCsatRating;
use App\Models\SupportTicket;
use App\Models\SupportTicketEvent;
use App\Models\SupportTicketMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportTicketService
{
    /**
     * Create a new ticket atomically with sequential KT-000001 numbering, UUID public_uid, and idempotency guard.
     */
    public static function createTicket(array $data, array $uploadedFiles = []): array
    {
        $idempKey = !empty($data['idempotency_key']) ? substr(trim((string) $data['idempotency_key']), 0, 80) : null;
        if ($idempKey) {
            $existing = SupportTicket::where('idempotency_key', $idempKey)->first();
            if ($existing) {
                return ['ok' => true, 'ticket' => $existing, 'duplicate' => true, 'attachment_errors' => []];
            }
        }

        $priority = SupportSlaService::suggestPriority(
            (string) ($data['subject'] ?? ''),
            (string) ($data['description'] ?? ''),
            $data['bug_severity'] ?? null,
            $data['user_priority_suggestion'] ?? null
        );

        $contextConsent = !empty($data['context_consent']);
        $techContext    = ($contextConsent && is_array($data['technical_context'] ?? null))
            ? SupportMarkdownService::redactContext($data['technical_context'])
            : null;

        $ticket = DB::transaction(function () use ($data, $idempKey, $priority, $contextConsent, $techContext) {
            // Row-locked sequential ticket number KT-000001
            $lastId = (int) (DB::table('support_tickets')->lockForUpdate()->max('id') ?? 0);
            $nextSeq = $lastId + 1;
            do {
                $ticketNumber = 'KT-' . str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);
                $nextSeq++;
            } while (DB::table('support_tickets')->where('ticket_number', $ticketNumber)->exists());

            $created = SupportTicket::create([
                'public_uid'               => Str::uuid()->toString(),
                'ticket_number'            => $ticketNumber,
                'idempotency_key'          => $idempKey,
                'requester_group'          => (string) $data['requester_group'],
                'requester_id'             => (int) $data['requester_id'],
                'requester_staff_id'       => !empty($data['requester_staff_id']) ? (int) $data['requester_staff_id'] : null,
                'requester_name'           => substr(trim((string) $data['requester_name']), 0, 140),
                'requester_email'          => strtolower(trim((string) $data['requester_email'])),
                'type'                     => (string) ($data['type'] ?? 'question'),
                'category_id'              => !empty($data['category_id']) ? (int) $data['category_id'] : null,
                'subcategory_id'           => !empty($data['subcategory_id']) ? (int) $data['subcategory_id'] : null,
                'subject'                  => substr(trim((string) $data['subject']), 0, 240),
                'description'              => (string) $data['description'],
                'priority'                 => $priority,
                'user_priority_suggestion' => $data['user_priority_suggestion'] ?? null,
                'bug_severity'             => ($data['type'] ?? '') === 'bug' ? ($data['bug_severity'] ?? null) : null,
                'affected_url'             => !empty($data['affected_url']) ? substr((string) $data['affected_url'], 0, 500) : null,
                'steps_to_reproduce'       => $data['steps_to_reproduce'] ?? null,
                'expected_result'          => $data['expected_result'] ?? null,
                'actual_result'            => $data['actual_result'] ?? null,
                'frequency'                => $data['frequency'] ?? null,
                'started_after_change'     => !empty($data['started_after_change']),
                'context_consent'          => $contextConsent,
                'technical_context'        => $techContext,
                'status'                   => 'new',
                'last_requester_reply_at'  => now(),
                'requester_unread'         => false,
                'staff_unread'             => true,
                'tags'                     => [],
                'reply_token'              => bin2hex(random_bytes(24)),
            ]);

            // Initial requester message
            SupportTicketMessage::create([
                'ticket_id'        => $created->id,
                'sender_type'      => 'requester',
                'sender_id'        => (int) $data['requester_id'],
                'sender_name'      => $created->requester_name,
                'is_internal_note' => false,
                'body'             => $created->description,
                'channel'          => 'web',
            ]);

            SupportTicketEvent::create([
                'ticket_id'  => $created->id,
                'actor_type' => 'requester',
                'actor_id'   => (int) $data['requester_id'],
                'actor_name' => $created->requester_name,
                'event_type' => 'created',
                'new_value'  => $created->ticket_number . ' (' . $created->type . ', ' . $created->priority . ')',
            ]);

            return $created;
        });

        // Store attachments on private disk
        $attErrors = [];
        if (!empty($uploadedFiles)) {
            $attRes = SupportAttachmentService::storeFiles($ticket, $uploadedFiles, 'requester', (int) $data['requester_id']);
            $attErrors = $attRes['errors'];
        }

        // Apply SLA, run automation rules, auto-assign if still unassigned
        SupportSlaService::applyToTicket($ticket);
        SupportAutomationService::evaluate($ticket, 'ticket.created');
        $ticket->refresh();
        if (!$ticket->assigned_agent_id) {
            SupportAutomationService::autoAssign($ticket);
        }

        // Notifications & Webhook
        SupportNotificationService::notifyRequester(
            $ticket,
            'ticket_created',
            "We received your ticket: {$ticket->subject}",
            "Thank you for contacting support. Your ticket {$ticket->ticket_number} has been logged and our team will respond shortly."
        );
        SupportNotificationService::notifySuperAdmin(
            $ticket,
            'ticket_created',
            "New {$ticket->requester_group} ticket {$ticket->ticket_number}",
            "{$ticket->requester_name}: {$ticket->subject} (Priority: {$ticket->priority})"
        );
        SupportNotificationService::dispatchWebhook('ticket.created', $ticket);

        return ['ok' => true, 'ticket' => $ticket->fresh(), 'duplicate' => false, 'attachment_errors' => $attErrors];
    }

    /**
     * Add a public reply or internal note (with @mention parsing and first-response SLA marking).
     */
    public static function addReply(
        SupportTicket $ticket,
        string $senderType,
        ?int $senderId,
        string $senderName,
        string $body,
        bool $isInternalNote = false,
        array $uploadedFiles = [],
        string $channel = 'web',
        ?string $emailMessageId = null
    ): array {
        // Parse @mentions in internal notes / staff replies
        $mentionedIds = [];
        if ($senderType !== 'requester' && preg_match_all('/@([a-zA-Z0-9._-]+)/', $body, $m)) {
            foreach (array_unique($m[1]) as $handle) {
                $agent = SupportAgent::where('active', true)
                    ->where(function ($q) use ($handle) {
                        $q->whereRaw('LOWER(name) LIKE ?', [strtolower($handle) . '%'])
                          ->orWhereRaw('LOWER(email) LIKE ?', [strtolower($handle) . '@%']);
                    })->first();
                if ($agent) {
                    $mentionedIds[] = (int) $agent->id;
                }
            }
        }

        $msg = SupportTicketMessage::create([
            'ticket_id'        => $ticket->id,
            'sender_type'      => $senderType,
            'sender_id'        => $senderId,
            'sender_name'      => $senderName,
            'is_internal_note' => $isInternalNote,
            'body'             => $body,
            'mentions'         => !empty($mentionedIds) ? array_values(array_unique($mentionedIds)) : null,
            'channel'          => $channel,
            'email_message_id' => $emailMessageId,
        ]);

        $attErrors = [];
        if (!empty($uploadedFiles)) {
            $attRes = SupportAttachmentService::storeFiles($ticket, $uploadedFiles, $senderType, $senderId, $msg->id);
            $attErrors = $attRes['errors'];
        }

        $now = now();
        if ($senderType === 'requester') {
            $ticket->last_requester_reply_at = $now;
            $ticket->staff_unread            = true;
            $ticket->requester_unread        = false;
            if ($ticket->status === 'pending') {
                TicketStateMachine::transition($ticket, 'open', 'requester', $senderId, $senderName, 'Requester replied');
            } elseif ($ticket->status === 'resolved' && TicketStateMachine::canRequesterReopen($ticket)) {
                TicketStateMachine::transition($ticket, 'reopened', 'requester', $senderId, $senderName, 'Requester replied after resolution');
            } else {
                $ticket->save();
            }

            if ($ticket->assigned_agent_id) {
                SupportNotificationService::notifyAgent((int) $ticket->assigned_agent_id, $ticket, 'requester_replied', "New reply on {$ticket->ticket_number}", "{$senderName} replied: " . substr($body, 0, 140));
            } else {
                SupportNotificationService::notifySuperAdmin($ticket, 'requester_replied', "New reply on {$ticket->ticket_number}", "{$senderName} replied: " . substr($body, 0, 140));
            }
        } else {
            if (!$isInternalNote) {
                $ticket->last_agent_reply_at = $now;
                $ticket->requester_unread    = true;
                $ticket->staff_unread        = false;
                if (!$ticket->first_responded_at) {
                    $ticket->first_responded_at = $now;
                    if ($ticket->first_response_due_at && $now->gt($ticket->first_response_due_at)) {
                        $ticket->sla_first_response_breached = true;
                    }
                }
                if ($ticket->status === 'new') {
                    TicketStateMachine::transition($ticket, 'open', $senderType, $senderId, $senderName, 'Agent replied');
                } else {
                    $ticket->save();
                }

                SupportNotificationService::notifyRequester(
                    $ticket,
                    'agent_replied',
                    "New reply on {$ticket->ticket_number}: {$ticket->subject}",
                    "{$senderName} replied:\n\n" . substr($body, 0, 500)
                );
            }

            foreach ($mentionedIds as $aid) {
                SupportNotificationService::notifyAgent($aid, $ticket, 'mentioned', "You were mentioned on {$ticket->ticket_number}", "{$senderName} mentioned you in a note.");
            }
        }

        SupportNotificationService::dispatchWebhook('ticket.updated', $ticket);

        return ['ok' => true, 'message' => $msg, 'attachment_errors' => $attErrors];
    }

    /**
     * Merge a duplicate ticket into a primary target ticket.
     */
    public static function mergeTickets(SupportTicket $source, SupportTicket $target, string $actorType, ?int $actorId, string $actorName): array
    {
        if ($source->id === $target->id) {
            return ['ok' => false, 'error' => 'Cannot merge a ticket into itself.'];
        }

        DB::transaction(function () use ($source, $target, $actorType, $actorId, $actorName) {
            SupportTicketMessage::create([
                'ticket_id'        => $target->id,
                'sender_type'      => 'system',
                'sender_name'      => $actorName,
                'is_internal_note' => true,
                'body'             => "Merged ticket {$source->ticket_number} (\"{$source->subject}\") into this ticket.",
                'channel'          => 'web',
            ]);

            $source->merged_into_ticket_id = $target->id;
            $source->status                = 'closed';
            $source->closed_at             = now();
            $source->save();

            DB::table('support_ticket_links')->updateOrInsert(
                ['ticket_id' => $source->id, 'related_ticket_id' => $target->id, 'link_type' => 'duplicate_of'],
                ['created_at' => now(), 'updated_at' => now()]
            );

            SupportTicketEvent::create([
                'ticket_id'  => $source->id,
                'actor_type' => $actorType,
                'actor_id'   => $actorId,
                'actor_name' => $actorName,
                'event_type' => 'merged',
                'new_value'  => $target->ticket_number,
            ]);
        });

        return ['ok' => true];
    }

    /**
     * Split a specific message into a brand-new linked ticket.
     */
    public static function splitMessageToTicket(SupportTicket $parent, SupportTicketMessage $msg, string $actorType, ?int $actorId, string $actorName): array
    {
        $res = self::createTicket([
            'requester_group' => $parent->requester_group,
            'requester_id'    => $parent->requester_id,
            'requester_name'  => $parent->requester_name,
            'requester_email' => $parent->requester_email,
            'type'            => $parent->type,
            'category_id'     => $parent->category_id,
            'subject'         => '[Split] ' . $parent->subject,
            'description'     => $msg->body,
        ]);

        if (!empty($res['ticket'])) {
            DB::table('support_ticket_links')->updateOrInsert(
                ['ticket_id' => $parent->id, 'related_ticket_id' => $res['ticket']->id, 'link_type' => 'parent'],
                ['created_at' => now(), 'updated_at' => now()]
            );
            SupportTicketEvent::create([
                'ticket_id'  => $parent->id,
                'actor_type' => $actorType,
                'actor_id'   => $actorId,
                'actor_name' => $actorName,
                'event_type' => 'split_created',
                'new_value'  => $res['ticket']->ticket_number,
            ]);
        }

        return $res;
    }

    /**
     * Record CSAT rating (thumbs up/down + optional comment); flag negative ratings for lead.
     */
    public static function submitCsat(SupportTicket $ticket, string $rating, ?string $comment = null): SupportCsatRating
    {
        $cleanRating = $rating === 'down' ? 'down' : 'up';
        $flagged     = $cleanRating === 'down';

        $csat = SupportCsatRating::updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'requester_group'  => $ticket->requester_group,
                'requester_id'     => $ticket->requester_id,
                'rating'           => $cleanRating,
                'comment'          => $comment ? substr(trim($comment), 0, 1000) : null,
                'flagged_for_lead' => $flagged,
            ]
        );

        if ($flagged) {
            SupportNotificationService::notifySuperAdmin(
                $ticket,
                'csat_negative',
                "Negative CSAT flagged on {$ticket->ticket_number}",
                $comment ? "Requester comment: {$comment}" : 'Requester rated support negatively.'
            );
        }

        return $csat;
    }
}
