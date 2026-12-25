<?php

namespace App\Services\Support;

use App\Models\SupportSlaPolicy;
use App\Models\SupportTicket;
use Carbon\Carbon;

class SupportSlaService
{
    /**
     * Auto-suggest priority from keywords, bug severity, and requester suggestion.
     */
    public static function suggestPriority(
        string $subject,
        string $description,
        ?string $bugSeverity = null,
        ?string $userSuggestion = null
    ): string {
        $text = strtolower($subject . ' ' . $description);

        $urgentKeywords = ['checkout broken', 'payment failed', 'payments down', 'data loss', 'cannot login', 'site down', 'store down', 'double charged', 'security breach'];
        foreach ($urgentKeywords as $kw) {
            if (str_contains($text, $kw)) {
                return 'urgent';
            }
        }

        if ($bugSeverity === 's1') {
            return 'urgent';
        }
        if ($bugSeverity === 's2') {
            return 'high';
        }

        $highKeywords = ['payment', 'checkout', 'upi', 'razorpay', 'payout', 'invoice', 'order missing', 'crash', '500 error', 'server error'];
        foreach ($highKeywords as $kw) {
            if (str_contains($text, $kw)) {
                return 'high';
            }
        }

        if (in_array($userSuggestion, ['low', 'normal', 'high', 'urgent'], true)) {
            return $userSuggestion;
        }

        return $bugSeverity === 's4' ? 'low' : 'normal';
    }

    /**
     * Ensure default SLA policies exist and fetch the matching policy.
     */
    public static function resolvePolicy(string $requesterGroup, string $priority): ?SupportSlaPolicy
    {
        $policy = SupportSlaPolicy::where('requester_group', $requesterGroup)
            ->where('priority', $priority)
            ->where('active', true)
            ->first();

        if ($policy) {
            return $policy;
        }

        // Fallback defaults (minutes)
        $defaults = [
            'urgent' => [30, 240],
            'high'   => [120, 720],
            'normal' => [240, 1440],
            'low'    => [480, 2880],
        ];
        [$frt, $res] = $defaults[$priority] ?? [240, 1440];

        return SupportSlaPolicy::firstOrCreate(
            ['requester_group' => $requesterGroup, 'priority' => $priority],
            [
                'name'                   => ucfirst($requesterGroup) . ' ' . ucfirst($priority) . ' SLA',
                'first_response_minutes' => $frt,
                'resolution_minutes'     => $res,
                'business_hours_only'    => $priority !== 'urgent',
                'timezone'               => 'Asia/Kolkata',
                'business_hours'         => [
                    'mon' => ['09:00', '18:00'],
                    'tue' => ['09:00', '18:00'],
                    'wed' => ['09:00', '18:00'],
                    'thu' => ['09:00', '18:00'],
                    'fri' => ['09:00', '18:00'],
                    'sat' => ['10:00', '14:00'],
                    'sun' => null,
                ],
                'holidays'               => [],
                'active'                 => true,
            ]
        );
    }

    /**
     * Add minutes respecting optional business hours & holidays in the policy timezone.
     */
    public static function addSlaMinutes(Carbon $start, int $minutes, SupportSlaPolicy $policy): Carbon
    {
        if (!$policy->business_hours_only) {
            return $start->copy()->addMinutes($minutes);
        }

        $tz       = $policy->timezone ?: 'Asia/Kolkata';
        $hours    = is_array($policy->business_hours) ? $policy->business_hours : [];
        $holidays = is_array($policy->holidays) ? $policy->holidays : [];
        $cursor   = $start->copy()->setTimezone($tz);
        $left     = max(1, $minutes);
        $guard    = 0;

        while ($left > 0 && $guard < 60) {
            $guard++;
            $dayKey  = strtolower($cursor->format('D')); // mon..sun
            $dateStr = $cursor->toDateString();
            $slot    = $hours[$dayKey] ?? null;

            if (!$slot || in_array($dateStr, $holidays, true)) {
                $cursor->addDay()->setTime(9, 0, 0);
                continue;
            }

            [$sH, $sM] = array_map('intval', explode(':', $slot[0] ?? '09:00'));
            [$eH, $eM] = array_map('intval', explode(':', $slot[1] ?? '18:00'));

            $openAt  = $cursor->copy()->setTime($sH, $sM, 0);
            $closeAt = $cursor->copy()->setTime($eH, $eM, 0);

            if ($cursor->lt($openAt)) {
                $cursor = $openAt->copy();
            }
            if ($cursor->gte($closeAt)) {
                $cursor->addDay()->setTime(9, 0, 0);
                continue;
            }

            $avail = (int) $cursor->diffInMinutes($closeAt);
            if ($left <= $avail) {
                $cursor->addMinutes($left);
                $left = 0;
            } else {
                $left -= $avail;
                $cursor->addDay()->setTime(9, 0, 0);
            }
        }

        return $cursor->setTimezone(config('app.timezone', 'UTC'));
    }

    /**
     * Apply SLA due timestamps to a ticket.
     */
    public static function applyToTicket(SupportTicket $ticket): void
    {
        $policy = self::resolvePolicy((string) $ticket->requester_group, (string) $ticket->priority);
        if (!$policy) {
            return;
        }
        $now = $ticket->created_at ? Carbon::parse($ticket->created_at) : now();
        $ticket->sla_policy_id         = $policy->id;
        $ticket->first_response_due_at = self::addSlaMinutes($now, (int) $policy->first_response_minutes, $policy);
        $ticket->resolution_due_at     = self::addSlaMinutes($now, (int) $policy->resolution_minutes, $policy);
        $ticket->save();
    }

    /**
     * Compute live SLA badge state for UI rendering.
     */
    public static function getSlaStatus(SupportTicket $ticket): array
    {
        if (in_array($ticket->status, ['resolved', 'closed'], true)) {
            $breached = (bool) ($ticket->sla_first_response_breached || $ticket->sla_resolution_breached);
            return [
                'state' => $breached ? 'breached' : 'met',
                'label' => $breached ? 'SLA Breached' : 'SLA Met',
                'badge' => $breached ? 'bg-danger' : 'bg-success',
            ];
        }
        if ($ticket->status === 'pending') {
            return ['state' => 'paused', 'label' => 'SLA Paused', 'badge' => 'bg-secondary'];
        }

        $now = now();
        $due = !$ticket->first_responded_at && $ticket->first_response_due_at
            ? Carbon::parse($ticket->first_response_due_at)
            : ($ticket->resolution_due_at ? Carbon::parse($ticket->resolution_due_at) : null);

        if (!$due) {
            return ['state' => 'ok', 'label' => 'Active', 'badge' => 'bg-info'];
        }
        if ($now->gt($due)) {
            return ['state' => 'breached', 'label' => 'Breached ' . $due->diffForHumans($now, true) . ' ago', 'badge' => 'bg-danger'];
        }
        if ($now->diffInMinutes($due) <= 60) {
            return ['state' => 'due_soon', 'label' => 'Due in ' . $now->diffForHumans($due, true), 'badge' => 'bg-warning text-dark'];
        }
        return ['state' => 'ok', 'label' => 'Due in ' . $now->diffForHumans($due, true), 'badge' => 'bg-primary'];
    }
}
