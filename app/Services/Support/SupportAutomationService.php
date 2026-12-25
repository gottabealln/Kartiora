<?php

namespace App\Services\Support;

use App\Models\SupportAgent;
use App\Models\SupportAutomationRule;
use App\Models\SupportTicket;
use App\Models\SupportTicketEvent;
use Illuminate\Support\Facades\DB;

class SupportAutomationService
{
    /**
     * Evaluate all active rules for a trigger event and apply matching actions.
     */
    public static function evaluate(SupportTicket $ticket, string $triggerEvent): array
    {
        $rules = SupportAutomationRule::where('trigger_event', $triggerEvent)
            ->where('active', true)
            ->orderBy('priority_order')
            ->get();

        $fired = [];
        foreach ($rules as $rule) {
            if (!self::matches($ticket, (array) $rule->conditions)) {
                continue;
            }

            $summary = self::applyActions($ticket, (array) $rule->actions);
            $rule->times_fired   = (int) $rule->times_fired + 1;
            $rule->last_fired_at = now();
            $rule->save();

            DB::table('support_automation_logs')->insert([
                'rule_id'   => $rule->id,
                'ticket_id' => $ticket->id,
                'summary'   => substr($summary, 0, 250),
                'fired_at'  => now(),
            ]);

            SupportTicketEvent::create([
                'ticket_id'  => $ticket->id,
                'actor_type' => 'system',
                'actor_id'   => null,
                'actor_name' => 'Automation: ' . $rule->name,
                'event_type' => 'automation_fired',
                'new_value'  => $summary,
            ]);

            $fired[] = $rule->name;
        }

        return $fired;
    }

    /**
     * Round-robin / lowest-load auto-assignment respecting availability and max_load.
     */
    public static function autoAssign(SupportTicket $ticket, ?string $preferredRole = null): ?SupportAgent
    {
        $q = SupportAgent::where('active', true)
            ->where('availability', 'online');

        if ($preferredRole) {
            $q->where('role', $preferredRole);
        } else {
            $q->whereIn('role', ['support_agent', 'support_lead']);
        }

        $candidates = $q->orderBy('last_assigned_at')->orderBy('id')->get();
        if ($candidates->isEmpty()) {
            return null;
        }

        // Score by current open workload, respecting max_load & category affinity
        $best = null;
        $bestScore = PHP_INT_MAX;

        foreach ($candidates as $agent) {
            $openCount = SupportTicket::where('assigned_agent_id', $agent->id)
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count();

            if ($openCount >= (int) $agent->max_load) {
                continue;
            }

            $cats = is_array($agent->assigned_categories) ? $agent->assigned_categories : [];
            $categoryBonus = ($ticket->category_id && in_array((int) $ticket->category_id, array_map('intval', $cats), true)) ? -5 : 0;
            $score = $openCount + $categoryBonus;

            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $agent;
            }
        }

        if (!$best) {
            return null;
        }

        $ticket->assigned_agent_id = $best->id;
        if ($ticket->status === 'new') {
            $ticket->status = 'open';
        }
        $ticket->save();

        $best->last_assigned_at = now();
        $best->save();

        SupportTicketEvent::create([
            'ticket_id'  => $ticket->id,
            'actor_type' => 'system',
            'actor_id'   => null,
            'actor_name' => 'Auto-Assignment',
            'event_type' => 'assigned',
            'new_value'  => $best->name . ' (' . $best->role . ')',
        ]);

        return $best;
    }

    private static function matches(SupportTicket $ticket, array $conds): bool
    {
        foreach ($conds as $field => $expected) {
            if ($expected === null || $expected === '') {
                continue;
            }
            if ($field === 'keyword') {
                $haystack = strtolower($ticket->subject . ' ' . $ticket->description);
                if (!str_contains($haystack, strtolower((string) $expected))) {
                    return false;
                }
                continue;
            }
            $actual = $ticket->{$field} ?? null;
            if (is_array($expected)) {
                if (!in_array($actual, $expected, true)) {
                    return false;
                }
            } elseif ((string) $actual !== (string) $expected) {
                return false;
            }
        }
        return true;
    }

    private static function applyActions(SupportTicket $ticket, array $actions): string
    {
        $parts = [];

        if (!empty($actions['set_priority']) && in_array($actions['set_priority'], ['low', 'normal', 'high', 'urgent'], true)) {
            $ticket->priority = $actions['set_priority'];
            $ticket->save();
            SupportSlaService::applyToTicket($ticket);
            $parts[] = 'priority=' . $actions['set_priority'];
        }

        if (!empty($actions['add_tag'])) {
            $tags = is_array($ticket->tags) ? $ticket->tags : [];
            $tag = trim((string) $actions['add_tag']);
            if ($tag !== '' && !in_array($tag, $tags, true)) {
                $tags[] = $tag;
                $ticket->tags = $tags;
                $ticket->save();
                $parts[] = 'tag=' . $tag;
            }
        }

        if (!empty($actions['assign_role'])) {
            $agent = self::autoAssign($ticket, (string) $actions['assign_role']);
            if ($agent) {
                $parts[] = 'assigned=' . $agent->name;
            }
        } elseif (!empty($actions['assign_agent_id'])) {
            $agent = SupportAgent::find((int) $actions['assign_agent_id']);
            if ($agent) {
                $ticket->assigned_agent_id = $agent->id;
                $ticket->save();
                $parts[] = 'assigned=' . $agent->name;
            }
        }

        if (!empty($actions['notify_superadmin'])) {
            SupportNotificationService::notifySuperAdmin(
                $ticket,
                'automation_alert',
                "Escalated Ticket {$ticket->ticket_number}: {$ticket->subject}",
                "Triggered by automation rule (Priority: {$ticket->priority})."
            );
            $parts[] = 'notified=superadmin';
        }

        return implode(', ', $parts) ?: 'rule matched';
    }
}
