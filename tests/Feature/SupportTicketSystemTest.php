<?php

namespace Tests\Feature;

use App\Models\Reseller;
use App\Models\SupportAgent;
use App\Models\SupportTicket;
use App\Models\Vendor;
use App\Services\Support\SupportMarkdownService;
use App\Services\Support\SupportNotificationService;
use App\Services\Support\SupportTicketService;
use App\Services\Support\TicketStateMachine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SupportTicketSystemTest extends TestCase
{
    private const SELLER_FORBIDDEN_WORDS = [
        'channel partner',
        'reseller',
        'partner.kartiora.com',
        'kcp-',
        'kba-',
        'downline',
        'upline',
    ];

    public function test_seller_support_pages_contain_zero_partner_mentions(): void
    {
        $vendor = Vendor::first();
        if (!$vendor) {
            $this->markTestSkipped('No vendor seeded.');
        }

        $this->actingAs($vendor, 'seller');

        foreach (['/admin/support', '/admin/support/new', '/admin/support/kb'] as $url) {
            $res = $this->get($url);
            $res->assertStatus(200);
            $body = strtolower($res->getContent());
            foreach (self::SELLER_FORBIDDEN_WORDS as $word) {
                $this->assertStringNotContainsString($word, $body, "Forbidden partner term '{$word}' leaked on seller support page: {$url}");
            }
        }
    }

    public function test_ticket_creation_idempotency_s1_escalation_and_strict_isolation(): void
    {
        $vendor  = Vendor::first();
        $partner = Reseller::where('status', 'active')->whereNotNull('pan_number')->first() ?: Reseller::where('status', 'active')->first();
        if (!$vendor || !$partner) {
            $this->markTestSkipped('Vendor and Reseller required.');
        }

        $idemp = 'test_idemp_' . uniqid();

        // 1. Create S1 Bug ticket for Seller
        $res1 = SupportTicketService::createTicket([
            'requester_group' => 'seller',
            'requester_id'    => $vendor->id,
            'requester_name'  => $vendor->name,
            'requester_email' => $vendor->owner_email ?: 'seller@example.com',
            'type'            => 'bug',
            'bug_severity'    => 's1',
            'subject'         => 'Checkout broken after update',
            'description'     => 'Customers cannot complete checkout.',
            'idempotency_key' => $idemp,
            'context_consent' => true,
            'technical_context' => [
                'browser'  => 'Chrome',
                'password' => 'SHOULD_BE_STRIPPED',
                'token'    => 'Bearer abc123secret',
            ],
        ]);

        $ticket = $res1['ticket'];
        $this->assertStringStartsWith('KT-', $ticket->ticket_number);
        $this->assertEquals('urgent', $ticket->priority);
        $this->assertArrayNotHasKey('password', $ticket->technical_context ?? []);
        $this->assertArrayNotHasKey('token', $ticket->technical_context ?? []);

        // 2. Idempotency key prevents duplicate submission
        $res2 = SupportTicketService::createTicket([
            'requester_group' => 'seller',
            'requester_id'    => $vendor->id,
            'requester_name'  => $vendor->name,
            'requester_email' => $vendor->owner_email ?: 'seller@example.com',
            'type'            => 'bug',
            'subject'         => 'Duplicate submit',
            'description'     => 'Should return same ticket.',
            'idempotency_key' => $idemp,
        ]);
        $this->assertTrue($res2['duplicate']);
        $this->assertEquals($ticket->id, $res2['ticket']->id);

        // 3. Add staff internal note and verify requester NEVER sees it
        SupportTicketService::addReply($ticket, 'superadmin', 0, 'Super Admin', 'SECRET_INTERNAL_NOTE_XYZ', true);

        $this->actingAs($vendor, 'seller');
        $sellerView = $this->get('/admin/support/tickets/' . $ticket->public_uid);
        $sellerView->assertStatus(200);
        $sellerView->assertDontSee('SECRET_INTERNAL_NOTE_XYZ');

        // 4. Partner CANNOT access Seller's ticket (strict isolation -> 404)
        $this->actingAs($partner, 'reseller');
        $partnerAttempt = $this->get('/reseller/tickets/tickets/' . $ticket->public_uid);
        $partnerAttempt->assertStatus(404);

        // Cleanup
        $ticket->delete();
    }

    public function test_state_machine_reopen_escalation_and_csat_flagging(): void
    {
        $vendor = Vendor::first();
        if (!$vendor) {
            $this->markTestSkipped('No vendor seeded.');
        }

        $res = SupportTicketService::createTicket([
            'requester_group' => 'seller',
            'requester_id'    => $vendor->id,
            'requester_name'  => $vendor->name,
            'requester_email' => $vendor->owner_email ?: 'seller@example.com',
            'type'            => 'question',
            'subject'         => 'Simple question ' . uniqid(),
            'description'     => 'How do I edit my store banner?',
            'user_priority_suggestion' => 'low',
        ]);
        $t = $res['ticket'];
        $this->assertEquals('low', $t->priority);

        // Pending pauses SLA clock
        $r1 = TicketStateMachine::transition($t, 'pending', 'superadmin', 0, 'Admin');
        $this->assertTrue($r1['ok']);
        $this->assertNotNull($t->fresh()->sla_paused_at);

        // Resolve -> Reopen #1 -> Resolve -> Reopen #2 auto-escalates priority low -> normal
        TicketStateMachine::transition($t, 'resolved', 'superadmin', 0, 'Admin');
        TicketStateMachine::transition($t, 'reopened', 'requester', $vendor->id, $vendor->name);
        TicketStateMachine::transition($t, 'resolved', 'superadmin', 0, 'Admin');
        TicketStateMachine::transition($t, 'reopened', 'requester', $vendor->id, $vendor->name);
        $this->assertEquals('normal', $t->fresh()->priority);

        // Negative CSAT flags for lead
        $csat = SupportTicketService::submitCsat($t, 'down', 'Took too long');
        $this->assertTrue($csat->flagged_for_lead);

        $t->delete();
    }

    public function test_readonly_auditor_cannot_reply_to_tickets(): void
    {
        $auditor = SupportAgent::where('role', 'auditor')->first();
        if (!$auditor) {
            $auditor = SupportAgent::create([
                'name' => 'Test Auditor', 'email' => 'auditor_' . uniqid() . '@kartiora.com',
                'password_hash' => Hash::make('secret123'), 'role' => 'auditor', 'active' => true,
            ]);
        }

        $vendor = Vendor::first();
        if (!$vendor) {
            $this->markTestSkipped('No vendor seeded.');
        }

        $res = SupportTicketService::createTicket([
            'requester_group' => 'seller',
            'requester_id'    => $vendor->id,
            'requester_name'  => $vendor->name,
            'requester_email' => $vendor->owner_email ?: 'seller@example.com',
            'type'            => 'question',
            'subject'         => 'Auditor RBAC Test ' . uniqid(),
            'description'     => 'Testing read-only auditor permissions.',
        ]);
        $t = $res['ticket'];

        $this->actingAs($auditor, 'support_agent');
        $this->get('/superadmin/tickets')->assertStatus(200);
        $this->get('/superadmin/tickets/' . $t->public_uid)->assertStatus(200);
        $this->post('/superadmin/tickets/' . $t->public_uid . '/reply', ['body' => 'Should be blocked'])->assertStatus(403);

        $t->delete();
    }

    public function test_markdown_xss_sanitization_and_inbound_email_disabled_by_default(): void
    {
        $html = SupportMarkdownService::toSafeHtml('<script>alert(1)</script> **Bold**');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<strong>Bold</strong>', $html);

        $resp = $this->postJson('/api/support/inbound-email', ['from' => 'a@b.com', 'text' => 'hi']);
        $resp->assertStatus(403);
    }
}
