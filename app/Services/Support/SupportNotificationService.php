<?php

namespace App\Services\Support;

use App\Models\Reseller;
use App\Models\SupportNotification;
use App\Models\SupportTicket;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SupportNotificationService
{
    public static function ticketUrlForRequester(SupportTicket $ticket): string
    {
        if ($ticket->requester_group === 'partner') {
            $host = env('PARTNER_HOST', 'partner.kartiora.com');
            return 'https://' . $host . '/support/tickets/' . $ticket->public_uid;
        }
        return rtrim((string) config('app.url', 'https://kartiora.com'), '/') . '/admin/support/tickets/' . $ticket->public_uid;
    }

    public static function ticketUrlForStaff(SupportTicket $ticket): string
    {
        return '/superadmin/tickets/' . $ticket->public_uid;
    }

    public static function notifyRequester(
        SupportTicket $ticket,
        string $type,
        string $title,
        string $body,
        bool $sendEmail = true
    ): void {
        $pref = DB::table('support_notification_prefs')
            ->where('user_type', $ticket->requester_group)
            ->where('user_id', $ticket->requester_id)
            ->first();

        $inAppAllowed = !$pref || (bool) $pref->in_app_enabled;
        $emailAllowed = !$pref || (bool) $pref->email_enabled;
        $url = $ticket->requester_group === 'partner'
            ? '/reseller/tickets/' . $ticket->public_uid
            : '/admin/support/tickets/' . $ticket->public_uid;

        if ($inAppAllowed) {
            SupportNotification::create([
                'recipient_type' => $ticket->requester_group,
                'recipient_id'   => (int) $ticket->requester_id,
                'ticket_id'      => $ticket->id,
                'type'           => $type,
                'title'          => substr($title, 0, 195),
                'body'           => substr($body, 0, 490),
                'url'            => $url,
            ]);
        }

        if ($sendEmail && $emailAllowed && filter_var($ticket->requester_email, FILTER_VALIDATE_EMAIL)) {
            self::sendBrandedEmail($ticket, $title, $body);
        }
    }

    public static function notifySuperAdmin(SupportTicket $ticket, string $type, string $title, string $body): void
    {
        SupportNotification::create([
            'recipient_type' => 'superadmin',
            'recipient_id'   => 0,
            'ticket_id'      => $ticket->id,
            'type'           => $type,
            'title'          => substr($title, 0, 195),
            'body'           => substr($body, 0, 490),
            'url'            => self::ticketUrlForStaff($ticket),
        ]);
    }

    public static function notifyAgent(int $agentId, SupportTicket $ticket, string $type, string $title, string $body): void
    {
        SupportNotification::create([
            'recipient_type' => 'agent',
            'recipient_id'   => $agentId,
            'ticket_id'      => $ticket->id,
            'type'           => $type,
            'title'          => substr($title, 0, 195),
            'body'           => substr($body, 0, 490),
            'url'            => self::ticketUrlForStaff($ticket),
        ]);
    }

    /**
     * Audience-isolated support email (seller emails NEVER mention partners; partner emails link to partner.kartiora.com).
     */
    private static function sendBrandedEmail(SupportTicket $ticket, string $subjectLine, string $bodyText): void
    {
        try {
            $isPartner = $ticket->requester_group === 'partner';
            $brandLabel = $isPartner ? 'Kartiora Partner Support' : 'Kartiora Store Support';
            $link = self::ticketUrlForRequester($ticket);
            $replyAddr = env('SUPPORT_REPLY_EMAIL', 'support@kartiora.com');
            $replyTo = str_contains($replyAddr, '@')
                ? str_replace('@', '+' . $ticket->reply_token . '@', $replyAddr)
                : $replyAddr;

            $fullSubject = "[{$ticket->ticket_number}] {$subjectLine} — {$brandLabel}";
            $plain = "Hello {$ticket->requester_name},\n\n"
                . "{$bodyText}\n\n"
                . "Ticket Number: {$ticket->ticket_number}\n"
                . "Status: " . ucfirst(str_replace('_', ' ', (string) $ticket->status)) . "\n"
                . "View & Reply Online: {$link}\n\n"
                . "You can reply directly to this email to add a message to your ticket.\n\n"
                . "— {$brandLabel}";

            Mail::raw($plain, function ($msg) use ($ticket, $fullSubject, $replyTo, $brandLabel) {
                $msg->to($ticket->requester_email, $ticket->requester_name)
                    ->subject($fullSubject)
                    ->replyTo($replyTo, $brandLabel);
            });
        } catch (\Throwable $e) {
            Log::warning('Support email delivery failed: ' . $e->getMessage());
        }
    }

    /**
     * Dispatch signed HMAC outbound webhook if enabled in support_settings.
     */
    public static function dispatchWebhook(string $event, SupportTicket $ticket): void
    {
        $row = DB::table('support_settings')->where('key', 'outbound_webhook')->first();
        if (!$row || !$row->value) {
            return;
        }
        $cfg = json_decode($row->value, true);
        if (empty($cfg['enabled']) || empty($cfg['url'])) {
            return;
        }
        $allowedEvents = is_array($cfg['events'] ?? null) ? $cfg['events'] : ['ticket.created', 'ticket.updated', 'ticket.resolved', 'sla.breached'];
        if (!in_array($event, $allowedEvents, true)) {
            return;
        }

        $payload = json_encode([
            'event'           => $event,
            'timestamp'       => now()->toIso8601String(),
            'ticket_number'   => $ticket->ticket_number,
            'public_uid'      => $ticket->public_uid,
            'requester_group' => $ticket->requester_group,
            'status'          => $ticket->status,
            'priority'        => $ticket->priority,
            'subject'         => $ticket->subject,
        ]);

        $sig = hash_hmac('sha256', (string) $payload, (string) ($cfg['secret'] ?? ''));

        try {
            $resp = Http::timeout(5)
                ->withHeaders([
                    'Content-Type'          => 'application/json',
                    'X-Kartiora-Event'      => $event,
                    'X-Kartiora-Signature'  => 'sha256=' . $sig,
                ])
                ->withBody((string) $payload, 'application/json')
                ->post((string) $cfg['url']);

            DB::table('support_webhook_deliveries')->insert([
                'event'            => $event,
                'ticket_id'        => $ticket->id,
                'endpoint_url'     => substr((string) $cfg['url'], 0, 490),
                'http_status'      => $resp->status(),
                'ok'               => $resp->successful(),
                'response_excerpt' => substr($resp->body(), 0, 500),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        } catch (\Throwable $e) {
            DB::table('support_webhook_deliveries')->insert([
                'event'            => $event,
                'ticket_id'        => $ticket->id,
                'endpoint_url'     => substr((string) $cfg['url'], 0, 490),
                'http_status'      => 0,
                'ok'               => false,
                'response_excerpt' => substr($e->getMessage(), 0, 500),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }

    /**
     * Inbound email-to-ticket parser (webhook/IMAP adapter; disabled until configured).
     * Includes auto-responder/loop detection, reply trimming, and spoof verification.
     */
    public static function handleInboundEmail(array $payload): array
    {
        $cfgRow = DB::table('support_settings')->where('key', 'inbound_email')->first();
        $cfg = $cfgRow && $cfgRow->value ? json_decode($cfgRow->value, true) : [];
        if (empty($cfg['enabled'])) {
            return ['ok' => false, 'status' => 403, 'error' => 'Inbound email-to-ticket is disabled.'];
        }

        // Loop & auto-responder detection
        $headers = array_change_key_case((array) ($payload['headers'] ?? []), CASE_LOWER);
        $autoSub = strtolower((string) ($headers['auto-submitted'] ?? ''));
        if ($autoSub !== '' && $autoSub !== 'no') {
            return ['ok' => false, 'status' => 202, 'error' => 'Ignored auto-responder email.'];
        }
        $fromEmail = strtolower(trim((string) ($payload['from'] ?? '')));
        if (str_contains($fromEmail, 'noreply') || str_contains($fromEmail, 'no-reply') || str_contains($fromEmail, 'mailer-daemon')) {
            return ['ok' => false, 'status' => 202, 'error' => 'Ignored automated sender.'];
        }

        $messageId = trim((string) ($payload['message_id'] ?? ''));
        if ($messageId !== '' && DB::table('support_ticket_messages')->where('email_message_id', $messageId)->exists()) {
            return ['ok' => true, 'duplicate' => true];
        }

        // Trim quoted reply thread
        $rawBody = (string) ($payload['text'] ?? $payload['body'] ?? '');
        $trimmedBody = self::trimQuotedReply($rawBody);
        if ($trimmedBody === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Empty message body.'];
        }

        // 1. Reply to existing ticket via signed reply token in To address (support+<token>@...)
        $toAddr = strtolower((string) ($payload['to'] ?? ''));
        if (preg_match('/\+([a-f0-9]{32,64})@/i', $toAddr, $m)) {
            $ticket = SupportTicket::where('reply_token', $m[1])->first();
            if (!$ticket) {
                return ['ok' => false, 'status' => 404, 'error' => 'Unknown reply token.'];
            }
            // Spoof protection: sender must match the ticket requester email
            if (strtolower($ticket->requester_email) !== $fromEmail) {
                return ['ok' => false, 'status' => 403, 'error' => 'Sender email does not match ticket requester.'];
            }
            SupportTicketService::addReply($ticket, 'requester', (int) $ticket->requester_id, $ticket->requester_name, $trimmedBody, false, [], 'email', $messageId ?: null);
            return ['ok' => true, 'action' => 'replied', 'ticket_number' => $ticket->ticket_number];
        }

        // 2. New ticket by email — ONLY from verified registered seller or partner addresses
        $vendor = Vendor::whereRaw('LOWER(owner_email) = ?', [$fromEmail])->first();
        if ($vendor) {
            $created = SupportTicketService::createTicket([
                'requester_group' => 'seller',
                'requester_id'    => (int) $vendor->id,
                'requester_name'  => $vendor->owner_name ?: $vendor->name,
                'requester_email' => $vendor->owner_email,
                'type'            => 'question',
                'subject'         => trim((string) ($payload['subject'] ?? 'Email Support Request')) ?: 'Email Support Request',
                'description'     => $trimmedBody,
            ]);
            return ['ok' => true, 'action' => 'created', 'ticket_number' => $created['ticket']->ticket_number];
        }

        $partner = Reseller::whereRaw('LOWER(email) = ?', [$fromEmail])->first();
        if ($partner) {
            $created = SupportTicketService::createTicket([
                'requester_group' => 'partner',
                'requester_id'    => (int) $partner->id,
                'requester_name'  => $partner->name,
                'requester_email' => $partner->email,
                'type'            => 'question',
                'subject'         => trim((string) ($payload['subject'] ?? 'Email Support Request')) ?: 'Email Support Request',
                'description'     => $trimmedBody,
            ]);
            return ['ok' => true, 'action' => 'created', 'ticket_number' => $created['ticket']->ticket_number];
        }

        return ['ok' => false, 'status' => 403, 'error' => 'Unrecognized sender address.'];
    }

    public static function trimQuotedReply(string $body): string
    {
        $lines = preg_split("/\r\n|\n|\r/", $body) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if (preg_match('/^On .+ wrote:$/i', $t) || str_starts_with($t, '-----Original Message-----') || str_starts_with($t, '---') || str_starts_with($t, '>')) {
                break;
            }
            $kept[] = $line;
        }
        return trim(implode("\n", $kept));
    }
}
