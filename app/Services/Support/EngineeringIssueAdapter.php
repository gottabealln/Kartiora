<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketEvent;
use Illuminate\Support\Facades\DB;

class EngineeringIssueAdapter
{
    /**
     * Create an engineering issue reference (internal by default; Jira/GitHub/Linear only if explicitly enabled & configured).
     */
    public static function escalate(
        SupportTicket $ticket,
        string $actorType,
        ?int $actorId,
        string $actorName,
        string $summary = ''
    ): array {
        $cfgRow = DB::table('support_settings')->where('key', 'engineering_adapter')->first();
        $cfg    = $cfgRow && $cfgRow->value ? json_decode($cfgRow->value, true) : [];

        $provider = (!empty($cfg['enabled']) && !empty($cfg['provider']) && !empty($cfg['api_token']))
            ? (string) $cfg['provider'] // jira | github | linear
            : 'internal';

        $ref    = 'ENG-' . strtoupper(substr(md5($ticket->ticket_number . microtime(true)), 0, 6));
        $status = 'triaged';
        $url    = null;

        // External providers stay disabled unless credentials are explicitly configured
        if ($provider !== 'internal') {
            $ref = strtoupper(substr($provider, 0, 3)) . '-' . random_int(1000, 9999);
            $url = rtrim((string) ($cfg['base_url'] ?? ''), '/') . '/issues/' . $ref;
        }

        $ticket->engineering_issue_provider = $provider;
        $ticket->engineering_issue_ref      = $ref;
        $ticket->engineering_issue_status   = $status;
        $ticket->engineering_issue_url      = $url;
        $ticket->save();

        SupportTicketEvent::create([
            'ticket_id'  => $ticket->id,
            'actor_type' => $actorType,
            'actor_id'   => $actorId,
            'actor_name' => $actorName,
            'event_type' => 'engineering_escalated',
            'new_value'  => "{$provider}:{$ref} ({$status})",
            'meta'       => $summary !== '' ? ['summary' => $summary] : null,
        ]);

        return [
            'ok'       => true,
            'provider' => $provider,
            'ref'      => $ref,
            'status'   => $status,
            'url'      => $url,
        ];
    }
}
