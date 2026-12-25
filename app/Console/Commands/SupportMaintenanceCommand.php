<?php

namespace App\Console\Commands;

use App\Models\SupportTicket;
use App\Services\Support\SupportNotificationService;
use App\Services\Support\TicketStateMachine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SupportMaintenanceCommand extends Command
{
    protected $signature = 'support:run-maintenance {--weekly-digest : Send weekly summary email to Super Admin}';
    protected $description = 'Check SLA warnings/breaches, send pending reminders, auto-close resolved tickets, and optionally send weekly summary.';

    public function handle(): int
    {
        if ($this->option('weekly-digest')) {
            return $this->sendWeeklyDigest();
        }

        $now = now();
        $breaches = 0;
        $warnings = 0;
        $autoClosed = 0;
        $autoResolved = 0;

        // 1. SLA Warning (within 45 mins) & Breach Detection
        $openTickets = SupportTicket::whereNotIn('status', ['pending', 'resolved', 'closed'])->get();
        foreach ($openTickets as $t) {
            // First response SLA
            if (!$t->first_responded_at && $t->first_response_due_at) {
                if ($now->gt($t->first_response_due_at) && !$t->sla_first_response_breached) {
                    $t->sla_first_response_breached = true;
                    $t->save();
                    $breaches++;
                    $this->notifySlaBreach($t, 'First Response SLA Breached');
                } elseif (!$t->sla_warning_sent_at && $now->diffInMinutes($t->first_response_due_at, false) <= 45 && $now->lte($t->first_response_due_at)) {
                    $t->sla_warning_sent_at = $now;
                    $t->save();
                    $warnings++;
                    $this->notifySlaWarning($t, 'First Response SLA due soon');
                }
            }

            // Resolution SLA
            if ($t->resolution_due_at && $now->gt($t->resolution_due_at) && !$t->sla_resolution_breached) {
                $t->sla_resolution_breached = true;
                $t->save();
                $breaches++;
                $this->notifySlaBreach($t, 'Resolution SLA Breached');
            }
        }

        // 2. Auto-close Resolved tickets after configurable days (default 5)
        $closeDays = $this->getSettingDays('auto_close_days', 5);
        $toClose = SupportTicket::where('status', 'resolved')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', $now->copy()->subDays($closeDays))
            ->get();

        foreach ($toClose as $t) {
            TicketStateMachine::transition($t, 'closed', 'system', null, 'Auto-Close Scheduler', "No reply for {$closeDays} days after resolution");
            $autoClosed++;
        }

        // 3. Pending tickets: reminder at 2 days, auto-resolve after configurable days (default 4)
        $pendingDays = $this->getSettingDays('pending_resolve_days', 4);
        $pendingTickets = SupportTicket::where('status', 'pending')->get();
        foreach ($pendingTickets as $t) {
            $refTime = $t->last_agent_reply_at ?: $t->updated_at;
            if (!$refTime) {
                continue;
            }
            if ($refTime->lte($now->copy()->subDays($pendingDays))) {
                TicketStateMachine::transition($t, 'resolved', 'system', null, 'Auto-Resolve Scheduler', "No requester reply for {$pendingDays} days while pending");
                SupportNotificationService::notifyRequester($t, 'auto_resolved', "Ticket {$t->ticket_number} auto-resolved", "We haven't heard back in {$pendingDays} days, so we marked this ticket resolved. You can reopen it within the reopen window if you still need help.");
                $autoResolved++;
            } elseif (!$t->pending_reminder_sent_at && $refTime->lte($now->copy()->subDays(max(1, $pendingDays - 2)))) {
                $t->pending_reminder_sent_at = $now;
                $t->save();
                SupportNotificationService::notifyRequester($t, 'pending_reminder', "Reminder: waiting for your reply on {$t->ticket_number}", "Just checking in on your ticket ({$t->subject}). Please reply if you still need assistance, or it will auto-resolve soon.");
            }
        }

        $this->info("Support maintenance complete: warnings={$warnings}, breaches={$breaches}, auto_resolved={$autoResolved}, auto_closed={$autoClosed}");
        return self::SUCCESS;
    }

    private function notifySlaWarning(SupportTicket $t, string $label): void
    {
        if ($t->assigned_agent_id) {
            SupportNotificationService::notifyAgent((int) $t->assigned_agent_id, $t, 'sla_warning', "{$label}: {$t->ticket_number}", $t->subject);
        } else {
            SupportNotificationService::notifySuperAdmin($t, 'sla_warning', "{$label}: {$t->ticket_number}", $t->subject);
        }
    }

    private function notifySlaBreach(SupportTicket $t, string $label): void
    {
        if ($t->assigned_agent_id) {
            SupportNotificationService::notifyAgent((int) $t->assigned_agent_id, $t, 'sla_breached', "{$label}: {$t->ticket_number}", $t->subject);
        }
        SupportNotificationService::notifySuperAdmin($t, 'sla_breached', "{$label}: {$t->ticket_number}", "Priority: {$t->priority} · {$t->subject}");
        SupportNotificationService::dispatchWebhook('sla.breached', $t);
    }

    private function getSettingDays(string $key, int $default): int
    {
        $row = DB::table('support_settings')->where('key', $key)->first();
        if ($row && $row->value) {
            $dec = json_decode((string) $row->value, true);
            return max(1, (int) (is_array($dec) ? ($dec['days'] ?? $default) : $dec));
        }
        return $default;
    }

    private function sendWeeklyDigest(): int
    {
        $row = DB::table('support_settings')->where('key', 'weekly_digest_email')->first();
        $cfg = $row && $row->value ? json_decode((string) $row->value, true) : ['enabled' => true, 'to' => 'connect@kartiora.com'];
        if (empty($cfg['enabled']) || empty($cfg['to'])) {
            $this->info('Weekly digest disabled.');
            return self::SUCCESS;
        }

        $since    = now()->subDays(7);
        $created  = SupportTicket::where('created_at', '>=', $since)->count();
        $resolved = SupportTicket::whereNotNull('resolved_at')->where('resolved_at', '>=', $since)->count();
        $open     = SupportTicket::whereNotIn('status', ['resolved', 'closed'])->count();
        $breached = SupportTicket::where('created_at', '>=', $since)
            ->where(fn ($w) => $w->where('sla_first_response_breached', true)->orWhere('sla_resolution_breached', true))
            ->count();

        $body = "Kartiora Weekly Support Summary (Last 7 Days)\n\n"
            . "Tickets Created: {$created}\n"
            . "Tickets Resolved: {$resolved}\n"
            . "Current Open Backlog: {$open}\n"
            . "SLA Breaches (7d): {$breached}\n\n"
            . "View full reports at: " . rtrim((string) config('app.url'), '/') . "/superadmin/tickets/reports";

        Mail::raw($body, function ($m) use ($cfg) {
            $m->to((string) $cfg['to'])->subject('Kartiora Support — Weekly Summary Report');
        });

        $this->info("Weekly digest sent to {$cfg['to']}.");
        return self::SUCCESS;
    }
}
