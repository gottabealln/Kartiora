<?php

namespace Database\Seeders;

use App\Models\SupportAgent;
use App\Models\SupportAutomationRule;
use App\Models\SupportCannedResponse;
use App\Models\SupportCategory;
use App\Models\SupportKbArticle;
use App\Services\Support\SupportSlaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupportSystemSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Separate Category Sets (Seller vs Partner)
        $sellerCats = [
            ['slug' => 'storefront-themes', 'name' => 'Storefront & Themes'],
            ['slug' => 'orders-shipping',   'name' => 'Orders & Shipping'],
            ['slug' => 'payments-upi',      'name' => 'Payments, UPI & Invoices'],
            ['slug' => 'domain-ssl',        'name' => 'Custom Domain & SSL'],
            ['slug' => 'products-inventory','name' => 'Products & Inventory'],
            ['slug' => 'account-staff',     'name' => 'Account & Staff Access'],
        ];
        foreach ($sellerCats as $i => $c) {
            SupportCategory::firstOrCreate(
                ['audience' => 'seller', 'slug' => $c['slug']],
                ['name' => $c['name'], 'sort_order' => $i + 1, 'active' => true]
            );
        }

        $partnerCats = [
            ['slug' => 'partner-onboarding', 'name' => 'Partner Onboarding & KYC'],
            ['slug' => 'invite-codes-qr',    'name' => 'Storekeeper Invite Codes & QR'],
            ['slug' => 'targets-analytics',  'name' => 'Targets & Performance Analytics'],
            ['slug' => 'commissions-payouts','name' => 'Revenue Share & Payouts'],
            ['slug' => 'team-hierarchy',     'name' => 'District Team & Associates'],
        ];
        foreach ($partnerCats as $i => $c) {
            SupportCategory::firstOrCreate(
                ['audience' => 'partner', 'slug' => $c['slug']],
                ['name' => $c['name'], 'sort_order' => $i + 1, 'active' => true]
            );
        }

        // 2. Default SLA Policies (Asia/Kolkata)
        foreach (['seller', 'partner'] as $grp) {
            foreach (['urgent', 'high', 'normal', 'low'] as $prio) {
                SupportSlaService::resolvePolicy($grp, $prio);
            }
        }

        // 3. Default Automation Rule: S1 Critical Bug -> Urgent + Assign Support Lead + Notify Super Admin
        SupportAutomationRule::firstOrCreate(
            ['name' => 'Escalate Critical S1 Bugs'],
            [
                'trigger_event'  => 'ticket.created',
                'conditions'     => ['type' => 'bug', 'bug_severity' => 's1'],
                'actions'        => ['set_priority' => 'urgent', 'assign_role' => 'support_lead', 'add_tag' => 'critical-bug', 'notify_superadmin' => true],
                'priority_order' => 1,
                'active'         => true,
            ]
        );

        // 4. Default Canned Responses (Macros)
        SupportCannedResponse::firstOrCreate(
            ['title' => 'Request Screenshot / Steps to Reproduce'],
            [
                'category' => 'Bugs',
                'audience' => 'both',
                'body'     => "Hi {{requester_name}},\n\nThank you for reporting {{ticket_number}}. Could you please share a screenshot or the exact steps leading to this issue so our team can reproduce and fix it right away?",
                'actions'  => ['set_status' => 'pending', 'add_tag' => 'awaiting-info'],
                'active'   => true,
            ]
        );
        SupportCannedResponse::firstOrCreate(
            ['title' => 'Issue Resolved — Confirmation'],
            [
                'category' => 'General',
                'audience' => 'both',
                'body'     => "Hi {{requester_name}},\n\nWe have resolved {{ticket_number}} for {{store_name}}. Please verify on your end and let us know if you need anything else!",
                'actions'  => ['set_status' => 'resolved'],
                'active'   => true,
            ]
        );

        // 5. Audience-Isolated Knowledge Base Starter Articles
        SupportKbArticle::firstOrCreate(
            ['slug' => 'seller-connect-custom-domain'],
            [
                'audience'      => 'seller',
                'title'         => 'How to connect your custom domain to your Kartiora store',
                'body_markdown' => "## Connecting Your Domain\n- Open **Store Studio → Business Profile**.\n- Point an `A` record at your domain registrar to Kartiora's server IP.\n- Save your domain and SSL provisions automatically.",
                'status'        => 'published',
                'version'       => 1,
                'author_name'   => 'Kartiora Support',
            ]
        );
        SupportKbArticle::firstOrCreate(
            ['slug' => 'seller-upi-payment-approvals'],
            [
                'audience'      => 'seller',
                'title'         => 'Verifying 12-digit UPI UTR numbers & approving orders',
                'body_markdown' => "## Fast UPI Approval\n- Go to **Payment Approvals** in Store Studio.\n- Match the buyer's 12-digit UTR with your bank/UPI app statement.\n- Click **Approve** to confirm the order and issue the 18% GST invoice.",
                'status'        => 'published',
                'version'       => 1,
                'author_name'   => 'Kartiora Support',
            ]
        );
        SupportKbArticle::firstOrCreate(
            ['slug' => 'partner-storekeeper-qr-onboarding'],
            [
                'audience'      => 'partner',
                'title'         => 'How to onboard storekeepers with your QR code & track targets',
                'body_markdown' => "## Storekeeper Invite Workflow\n- Open **Targets & Analytics** in your Partner Console.\n- Download your **Storekeeper Invite QR** or copy your unique signup link.\n- Whenever a storekeeper enrolls in a plan using your code, 1 sale + plan revenue is automatically credited to your target.",
                'status'        => 'published',
                'version'       => 1,
                'author_name'   => 'Kartiora Partner Desk',
            ]
        );

        // 6. Demo Support Staff Accounts (Lead, Agent, Auditor)
        $pw = Hash::make('Support@2026');
        SupportAgent::firstOrCreate(['email' => 'lead.support@kartiora.com'], [
            'name' => 'Ananya Lead', 'password_hash' => $pw, 'role' => 'support_lead', 'availability' => 'online', 'max_load' => 30, 'active' => true,
        ]);
        SupportAgent::firstOrCreate(['email' => 'agent.support@kartiora.com'], [
            'name' => 'Vikram Agent', 'password_hash' => $pw, 'role' => 'support_agent', 'availability' => 'online', 'max_load' => 25, 'active' => true,
        ]);
        SupportAgent::firstOrCreate(['email' => 'auditor.support@kartiora.com'], [
            'name' => 'Meera Auditor', 'password_hash' => $pw, 'role' => 'auditor', 'availability' => 'online', 'max_load' => 0, 'active' => true,
        ]);
    }
}
