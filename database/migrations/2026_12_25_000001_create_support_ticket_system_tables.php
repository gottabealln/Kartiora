<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('support_agents')) {
            Schema::create('support_agents', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('email', 160)->unique();
                $table->string('password_hash', 255);
                $table->string('role', 32)->default('support_agent')->index(); // super_admin | support_lead | support_agent | auditor
                $table->string('availability', 24)->default('online')->index(); // online | away | offline
                $table->unsignedInteger('max_load')->default(25);
                $table->json('assigned_categories')->nullable();
                $table->boolean('active')->default(true)->index();
                $table->timestamp('last_assigned_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_categories')) {
            Schema::create('support_categories', function (Blueprint $table) {
                $table->id();
                $table->string('audience', 24)->default('seller')->index(); // seller | partner
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('slug', 120);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['audience', 'slug']);
            });
        }

        if (!Schema::hasTable('support_sla_policies')) {
            Schema::create('support_sla_policies', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('requester_group', 24)->index(); // seller | partner
                $table->string('priority', 24)->index(); // low | normal | high | urgent
                $table->unsignedInteger('first_response_minutes')->default(240);
                $table->unsignedInteger('resolution_minutes')->default(1440);
                $table->boolean('business_hours_only')->default(true);
                $table->string('timezone', 64)->default('Asia/Kolkata');
                $table->json('business_hours')->nullable();
                $table->json('holidays')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['requester_group', 'priority']);
            });
        }

        if (!Schema::hasTable('support_known_issues')) {
            Schema::create('support_known_issues', function (Blueprint $table) {
                $table->id();
                $table->string('audience', 24)->default('both')->index(); // seller | partner | both
                $table->string('title', 200);
                $table->text('description');
                $table->text('workaround')->nullable();
                $table->string('status', 32)->default('investigating')->index(); // investigating | identified | monitoring | resolved
                $table->string('engineering_ref', 80)->nullable();
                $table->unsignedInteger('subscribers_count')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('public_uid', 40)->unique();
                $table->string('ticket_number', 32)->unique();
                $table->string('idempotency_key', 80)->nullable()->unique();

                $table->string('requester_group', 24)->index(); // seller | partner
                $table->unsignedBigInteger('requester_id')->index(); // vendor_id or reseller_id
                $table->unsignedBigInteger('requester_staff_id')->nullable()->index();
                $table->string('requester_name', 140);
                $table->string('requester_email', 160)->index();

                $table->string('type', 32)->default('question')->index(); // bug | question | feature | billing | account | other
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->unsignedBigInteger('subcategory_id')->nullable()->index();

                $table->string('subject', 240);
                $table->longText('description');
                $table->string('priority', 24)->default('normal')->index(); // low | normal | high | urgent
                $table->string('user_priority_suggestion', 24)->nullable();

                // Bug report fields
                $table->string('bug_severity', 16)->nullable()->index(); // s1 | s2 | s3 | s4
                $table->string('affected_url', 500)->nullable();
                $table->text('steps_to_reproduce')->nullable();
                $table->text('expected_result')->nullable();
                $table->text('actual_result')->nullable();
                $table->string('frequency', 24)->nullable(); // always | sometimes | once
                $table->boolean('started_after_change')->default(false);

                // Technical context
                $table->boolean('context_consent')->default(false);
                $table->json('technical_context')->nullable();

                // Lifecycle
                $table->string('status', 24)->default('new')->index(); // new | open | pending | on_hold | in_progress | resolved | closed | reopened
                $table->unsignedInteger('reopen_count')->default(0);
                $table->unsignedBigInteger('assigned_agent_id')->nullable()->index();
                $table->unsignedBigInteger('merged_into_ticket_id')->nullable()->index();
                $table->unsignedBigInteger('known_issue_id')->nullable()->index();

                // Engineering escalation
                $table->string('engineering_issue_provider', 32)->nullable();
                $table->string('engineering_issue_ref', 80)->nullable();
                $table->string('engineering_issue_status', 40)->nullable();
                $table->string('engineering_issue_url', 500)->nullable();

                // SLA tracking
                $table->unsignedBigInteger('sla_policy_id')->nullable();
                $table->timestamp('first_response_due_at')->nullable()->index();
                $table->timestamp('first_responded_at')->nullable();
                $table->timestamp('resolution_due_at')->nullable()->index();
                $table->timestamp('sla_paused_at')->nullable();
                $table->unsignedBigInteger('sla_paused_seconds')->default(0);
                $table->boolean('sla_first_response_breached')->default(false)->index();
                $table->boolean('sla_resolution_breached')->default(false)->index();
                $table->timestamp('sla_warning_sent_at')->nullable();

                // Activity & flags
                $table->timestamp('last_requester_reply_at')->nullable();
                $table->timestamp('last_agent_reply_at')->nullable();
                $table->timestamp('resolved_at')->nullable()->index();
                $table->timestamp('closed_at')->nullable();
                $table->timestamp('pending_reminder_sent_at')->nullable();
                $table->boolean('requester_unread')->default(false);
                $table->boolean('staff_unread')->default(true);
                $table->json('tags')->nullable();
                $table->string('reply_token', 64)->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_ticket_messages')) {
            Schema::create('support_ticket_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->string('sender_type', 24); // requester | agent | superadmin | system
                $table->unsignedBigInteger('sender_id')->nullable();
                $table->string('sender_name', 140);
                $table->boolean('is_internal_note')->default(false)->index();
                $table->longText('body');
                $table->json('mentions')->nullable();
                $table->string('channel', 24)->default('web'); // web | email | api
                $table->string('email_message_id', 255)->nullable()->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_ticket_attachments')) {
            Schema::create('support_ticket_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->unsignedBigInteger('message_id')->nullable()->index();
                $table->string('uploaded_by_type', 24);
                $table->unsignedBigInteger('uploaded_by_id')->nullable();
                $table->string('original_name', 255);
                $table->string('stored_path', 500);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('sha256', 64)->nullable();
                $table->string('scan_status', 32)->default('clean');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_ticket_events')) {
            Schema::create('support_ticket_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->string('actor_type', 24);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_name', 140);
                $table->string('event_type', 48)->index();
                $table->string('old_value', 255)->nullable();
                $table->string('new_value', 255)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('support_ticket_links')) {
            Schema::create('support_ticket_links', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->unsignedBigInteger('related_ticket_id')->index();
                $table->string('link_type', 32)->default('related_to'); // parent | child | caused_by | related_to | duplicate_of
                $table->timestamps();
                $table->unique(['ticket_id', 'related_ticket_id', 'link_type'], 'stl_unique_link');
            });
        }

        if (!Schema::hasTable('support_canned_responses')) {
            Schema::create('support_canned_responses', function (Blueprint $table) {
                $table->id();
                $table->string('title', 160);
                $table->string('category', 80)->nullable();
                $table->string('audience', 24)->default('both'); // seller | partner | both
                $table->longText('body');
                $table->json('actions')->nullable(); // e.g. {"set_status":"pending","add_tag":"waiting-info"}
                $table->unsignedBigInteger('owner_agent_id')->nullable()->index(); // null = shared
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_automation_rules')) {
            Schema::create('support_automation_rules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('trigger_event', 48)->default('ticket.created'); // ticket.created | ticket.updated | ticket.reopened
                $table->json('conditions');
                $table->json('actions');
                $table->unsignedInteger('priority_order')->default(10);
                $table->boolean('active')->default(true);
                $table->unsignedInteger('times_fired')->default(0);
                $table->timestamp('last_fired_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_automation_logs')) {
            Schema::create('support_automation_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('rule_id')->index();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->string('summary', 255);
                $table->timestamp('fired_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('support_csat_ratings')) {
            Schema::create('support_csat_ratings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->unique();
                $table->string('requester_group', 24)->index();
                $table->unsignedBigInteger('requester_id')->index();
                $table->string('rating', 16); // up | down
                $table->text('comment')->nullable();
                $table->boolean('flagged_for_lead')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_kb_categories')) {
            Schema::create('support_kb_categories', function (Blueprint $table) {
                $table->id();
                $table->string('audience', 24)->default('both')->index(); // seller | partner | both
                $table->string('name', 120);
                $table->string('slug', 120);
                $table->string('icon', 48)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['audience', 'slug']);
            });
        }

        if (!Schema::hasTable('support_kb_articles')) {
            Schema::create('support_kb_articles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kb_category_id')->nullable()->index();
                $table->string('audience', 24)->default('both')->index(); // seller | partner | both
                $table->string('title', 200);
                $table->string('slug', 200)->unique();
                $table->longText('body_markdown');
                $table->string('status', 24)->default('published')->index(); // draft | published
                $table->unsignedInteger('version')->default(1);
                $table->unsignedInteger('helpful_yes')->default(0);
                $table->unsignedInteger('helpful_no')->default(0);
                $table->string('author_name', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_kb_article_versions')) {
            Schema::create('support_kb_article_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('article_id')->index();
                $table->unsignedInteger('version');
                $table->string('title', 200);
                $table->longText('body_markdown');
                $table->string('edited_by', 120)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('support_announcements')) {
            Schema::create('support_announcements', function (Blueprint $table) {
                $table->id();
                $table->string('audience', 24)->default('both')->index(); // seller | partner | both
                $table->string('severity', 24)->default('info'); // info | warning | critical
                $table->string('title', 180);
                $table->text('body');
                $table->boolean('active')->default(true)->index();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_notifications')) {
            Schema::create('support_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('recipient_type', 24)->index(); // seller | partner | agent | superadmin
                $table->unsignedBigInteger('recipient_id')->default(0)->index();
                $table->unsignedBigInteger('ticket_id')->nullable()->index();
                $table->string('type', 48);
                $table->string('title', 200);
                $table->string('body', 500)->nullable();
                $table->string('url', 300)->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_notification_prefs')) {
            Schema::create('support_notification_prefs', function (Blueprint $table) {
                $table->id();
                $table->string('user_type', 24);
                $table->unsignedBigInteger('user_id');
                $table->boolean('email_enabled')->default(true);
                $table->boolean('in_app_enabled')->default(true);
                $table->json('events')->nullable();
                $table->timestamps();
                $table->unique(['user_type', 'user_id']);
            });
        }

        if (!Schema::hasTable('support_presence')) {
            Schema::create('support_presence', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id')->index();
                $table->string('viewer_type', 24);
                $table->unsignedBigInteger('viewer_id');
                $table->string('viewer_name', 120);
                $table->boolean('is_typing')->default(false);
                $table->timestamp('last_seen_at')->index();
                $table->unique(['ticket_id', 'viewer_type', 'viewer_id'], 'sp_unique_viewer');
            });
        }

        if (!Schema::hasTable('support_settings')) {
            Schema::create('support_settings', function (Blueprint $table) {
                $table->string('key', 80)->primary();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_webhook_deliveries')) {
            Schema::create('support_webhook_deliveries', function (Blueprint $table) {
                $table->id();
                $table->string('event', 64)->index();
                $table->unsignedBigInteger('ticket_id')->nullable()->index();
                $table->string('endpoint_url', 500);
                $table->unsignedInteger('http_status')->nullable();
                $table->boolean('ok')->default(false);
                $table->text('response_excerpt')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'support_webhook_deliveries',
            'support_settings',
            'support_presence',
            'support_notification_prefs',
            'support_notifications',
            'support_announcements',
            'support_kb_article_versions',
            'support_kb_articles',
            'support_kb_categories',
            'support_csat_ratings',
            'support_automation_logs',
            'support_automation_rules',
            'support_canned_responses',
            'support_ticket_links',
            'support_ticket_events',
            'support_ticket_attachments',
            'support_ticket_messages',
            'support_tickets',
            'support_known_issues',
            'support_sla_policies',
            'support_categories',
            'support_agents',
        ];
        foreach ($tables as $t) {
            Schema::dropIfExists($t);
        }
    }
};
