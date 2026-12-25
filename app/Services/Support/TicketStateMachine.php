<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TicketStateMachine
{
    public const STATUSES = [
        'new',
        'open',
        'pending',
        'on_hold',
        'in_progress',
        'resolved',
        'closed',
        'reopened',
    ];

    /**
     * Allowed directed status transitions.
     */
    public const TRANSITIONS = [
        'new'         => ['open', 'in_progress', 'pending', 'on_hold', 'resolved', 'closed'],
        'open'        => ['in_progress', 'pending', 'on_hold', 'resolved', 'closed'],
        'in_progress' => ['open', 'pending', 'on_hold', 'resolved', 'closed'],
        'pending'     => ['open', 'in_progress', 'on_hold', 'resolved', 'closed'],
        'on_hold'     => ['open', 'in_progress', 'pending', 'resolved', 'closed'],
        'resolved'    => ['closed', 'reopened'],
        'reopened'    => ['open', 'in_progress', 'pending', 'on_hold', 'resolved', 'closed'],
        'closed'      => ['reopened'], // Staff override only (requesters blocked by reopen window)
    ];

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function getReopenWindowDays(): int
    {
        $row = DB::table('support_settings')->where('key', 'reopen_window_days')->first();
        if ($row && $row->value) {
            $decoded = json_decode($row->value, true);
            $days = is_array($decoded) ? (int) ($decoded['days'] ?? 7) : (int) $decoded;
            return max(1, $days);
        }
        return 7;
    }

    public static function canRequesterReopen(SupportTicket $ticket): bool
    {
        if ($ticket->status !== 'resolved') {
            return false;
        }
        if (!$ticket->resolved_at) {
            return true;
        }
        return Carbon::parse($ticket->resolved_at)->addDays(self::getReopenWindowDays())->isFuture();
    }

    /**
     * Transition a ticket cleanly, pausing/resuming SLA clock and logging the event.
     */
    public static function transition(
        SupportTicket $ticket,
        string $newStatus,
        string $actorType,
        ?int $actorId,
        string $actorName,
        ?string $reason = null
    ): array {
        $oldStatus = (string) $ticket->status;
        if ($oldStatus === $newStatus) {
            return ['ok' => true, 'ticket' => $ticket];
        }

        if (!self::canTransition($oldStatus, $newStatus)) {
            return ['ok' => false, 'error' => "Transition from '{$oldStatus}' to '{$newStatus}' is not allowed."];
        }

        if ($actorType === 'requester' && $newStatus === 'reopened' && !self::canRequesterReopen($ticket)) {
            return ['ok' => false, 'error' => 'This ticket is outside the reopen window. Please open a new support ticket instead.'];
        }

        $now = now();

        // Pause SLA clock when entering pending
        if ($newStatus === 'pending' && !$ticket->sla_paused_at) {
            $ticket->sla_paused_at = $now;
        }

        // Resume SLA clock when leaving pending, shifting resolution_due_at forward
        if ($oldStatus === 'pending' && $newStatus !== 'pending' && $ticket->sla_paused_at) {
            $pausedSec = max(0, (int) Carbon::parse($ticket->sla_paused_at)->diffInSeconds($now));
            $ticket->sla_paused_seconds = (int) $ticket->sla_paused_seconds + $pausedSec;
            if ($ticket->resolution_due_at) {
                $ticket->resolution_due_at = Carbon::parse($ticket->resolution_due_at)->addSeconds($pausedSec);
            }
            $ticket->sla_paused_at = null;
        }

        if ($newStatus === 'resolved') {
            $ticket->resolved_at = $now;
        }
        if ($newStatus === 'closed') {
            $ticket->closed_at = $now;
        }
        if ($newStatus === 'reopened') {
            $ticket->reopen_count = (int) $ticket->reopen_count + 1;
            $ticket->resolved_at  = null;
            $ticket->closed_at    = null;

            // Auto-escalate priority on repeated reopens (>= 2)
            if ($ticket->reopen_count >= 2 && $ticket->priority !== 'urgent') {
                $escalation = ['low' => 'normal', 'normal' => 'high', 'high' => 'urgent'];
                $oldP = $ticket->priority;
                $ticket->priority = $escalation[$oldP] ?? 'high';
                SupportTicketEvent::create([
                    'ticket_id'  => $ticket->id,
                    'actor_type' => 'system',
                    'actor_id'   => null,
                    'actor_name' => 'SLA Escalation Engine',
                    'event_type' => 'priority_escalated',
                    'old_value'  => $oldP,
                    'new_value'  => $ticket->priority,
                    'meta'       => ['reason' => 'Repeated reopen #' . $ticket->reopen_count],
                ]);
            }
        }

        $ticket->status = $newStatus;
        $ticket->save();

        SupportTicketEvent::create([
            'ticket_id'  => $ticket->id,
            'actor_type' => $actorType,
            'actor_id'   => $actorId,
            'actor_name' => $actorName,
            'event_type' => 'status_changed',
            'old_value'  => $oldStatus,
            'new_value'  => $newStatus,
            'meta'       => $reason ? ['reason' => $reason] : null,
        ]);

        return ['ok' => true, 'ticket' => $ticket];
    }
}
