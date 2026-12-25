<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\SupportAgent;
use App\Models\SupportAnnouncement;
use App\Models\SupportAutomationRule;
use App\Models\SupportCannedResponse;
use App\Models\SupportCategory;
use App\Models\SupportCsatRating;
use App\Models\SupportKbArticle;
use App\Models\SupportKnownIssue;
use App\Models\SupportNotification;
use App\Models\SupportSlaPolicy;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketEvent;
use App\Models\SupportTicketMessage;
use App\Models\Tier;
use App\Models\Vendor;
use App\Services\Support\EngineeringIssueAdapter;
use App\Services\Support\SupportAttachmentService;
use App\Services\Support\SupportNotificationService;
use App\Services\Support\SupportSlaService;
use App\Services\Support\SupportTicketService;
use App\Services\Support\TicketStateMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffSupportController extends Controller
{
    private function staff(Request $request): array
    {
        return (array) $request->attributes->get('support_staff', []);
    }

    private function requireEdit(array $staff): void
    {
        abort_unless(!empty($staff['can_edit']), 403, 'Read-only auditor role cannot modify tickets.');
    }

    private function requireManage(array $staff): void
    {
        abort_unless(!empty($staff['can_manage']), 403, 'Support Lead or Super Admin access required.');
    }

    // =========================================================================
    // SUPPORT AGENT AUTH (/support-staff/login)
    // =========================================================================
    public function showLogin()
    {
        return view('support.staff.login', ['error' => session('error')]);
    }

    public function login(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $pass  = (string) $request->input('password', '');
        $agent = SupportAgent::whereRaw('LOWER(email) = ?', [$email])->where('active', true)->first();

        if (!$agent || !Hash::check($pass, $agent->password_hash)) {
            return back()->withInput(['email' => $email])->with('error', 'These credentials do not match our records.');
        }

        $request->session()->regenerate();
        Auth::guard('support_agent')->login($agent);

        return redirect('/superadmin/tickets');
    }

    public function logout(Request $request)
    {
        Auth::guard('support_agent')->logout();
        return redirect('/support-staff/login');
    }

    // =========================================================================
    // UNIFIED INBOX & BULK ACTIONS
    // =========================================================================
    public function inbox(Request $request)
    {
        $staff = $this->staff($request);
        $view  = trim((string) $request->query('view', 'all'));
        $q     = SupportTicket::with(['assignee', 'category'])->orderByDesc('updated_at');

        // Saved views
        if ($view === 'unassigned') {
            $q->whereNull('assigned_agent_id')->whereNotIn('status', ['resolved', 'closed']);
        } elseif ($view === 'mine' && $staff['type'] === 'agent') {
            $q->where('assigned_agent_id', $staff['id'])->whereNotIn('status', ['resolved', 'closed']);
        } elseif ($view === 'waiting_on_me') {
            $q->whereIn('status', ['new', 'open', 'reopened']);
        } elseif ($view === 'sla_breached') {
            $q->where(fn ($w) => $w->where('sla_first_response_breached', true)->orWhere('sla_resolution_breached', true));
        } elseif ($view === 'bugs') {
            $q->where('type', 'bug');
        } elseif ($view === 'sellers') {
            $q->where('requester_group', 'seller');
        } elseif ($view === 'partners') {
            $q->where('requester_group', 'partner');
        }

        // Granular filters
        foreach (['status', 'priority', 'bug_severity', 'type', 'requester_group'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->query($f));
            }
        }
        if ($request->filled('category_id')) {
            $q->where('category_id', (int) $request->query('category_id'));
        }
        if ($request->filled('assignee_id')) {
            $q->where('assigned_agent_id', (int) $request->query('assignee_id'));
        }
        if ($request->filled('tag')) {
            $q->whereJsonContains('tags', (string) $request->query('tag'));
        }
        if ($request->filled('from_date')) {
            $q->whereDate('created_at', '>=', (string) $request->query('from_date'));
        }
        if ($request->filled('to_date')) {
            $q->whereDate('created_at', '<=', (string) $request->query('to_date'));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $q->where(function ($w) use ($term) {
                $w->where('ticket_number', 'like', "%{$term}%")
                  ->orWhere('subject', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%")
                  ->orWhere('requester_name', 'like', "%{$term}%")
                  ->orWhere('requester_email', 'like', "%{$term}%")
                  ->orWhereExists(function ($sub) use ($term) {
                      $sub->select(DB::raw(1))
                          ->from('support_ticket_messages')
                          ->whereColumn('support_ticket_messages.ticket_id', 'support_tickets.id')
                          ->where('support_ticket_messages.body', 'like', "%{$term}%");
                  });
            });
        }

        $tickets    = $q->paginate(25)->withQueryString();
        $agents     = SupportAgent::where('active', true)->orderBy('name')->get();
        $categories = SupportCategory::where('active', true)->orderBy('audience')->orderBy('name')->get();

        $counts = [
            'all'           => SupportTicket::whereNotIn('status', ['closed'])->count(),
            'unassigned'    => SupportTicket::whereNull('assigned_agent_id')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'waiting_on_me' => SupportTicket::whereIn('status', ['new', 'open', 'reopened'])->count(),
            'sla_breached'  => SupportTicket::where(fn ($w) => $w->where('sla_first_response_breached', true)->orWhere('sla_resolution_breached', true))->whereNotIn('status', ['resolved', 'closed'])->count(),
            'bugs'          => SupportTicket::where('type', 'bug')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'sellers'       => SupportTicket::where('requester_group', 'seller')->whereNotIn('status', ['closed'])->count(),
            'partners'      => SupportTicket::where('requester_group', 'partner')->whereNotIn('status', ['closed'])->count(),
        ];

        $unreadNotifs = SupportNotification::where('recipient_type', $staff['type'])
            ->where('recipient_id', $staff['id'])
            ->whereNull('read_at')
            ->count();

        return view('support.staff.inbox', compact('staff', 'view', 'tickets', 'agents', 'categories', 'counts', 'unreadNotifs'));
    }

    public function bulkAction(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $ids    = array_filter(array_map('intval', (array) $request->input('ticket_ids', [])));
        $action = (string) $request->input('bulk_action', '');
        if (empty($ids) || $action === '') {
            return back()->with('support_flash', ['type' => 'warning', 'msg' => 'Select at least one ticket and an action.']);
        }

        $tickets = SupportTicket::whereIn('id', $ids)->get();
        foreach ($tickets as $t) {
            if ($action === 'assign' && $request->filled('bulk_agent_id')) {
                $t->assigned_agent_id = (int) $request->input('bulk_agent_id');
                $t->save();
            } elseif ($action === 'status' && $request->filled('bulk_status')) {
                TicketStateMachine::transition($t, (string) $request->input('bulk_status'), $staff['type'], $staff['id'], $staff['name'], 'Bulk update');
            } elseif ($action === 'priority' && $request->filled('bulk_priority')) {
                $t->priority = (string) $request->input('bulk_priority');
                $t->save();
                SupportSlaService::applyToTicket($t);
            } elseif ($action === 'tag' && $request->filled('bulk_tag')) {
                $tags = is_array($t->tags) ? $t->tags : [];
                $tag  = trim((string) $request->input('bulk_tag'));
                if ($tag !== '' && !in_array($tag, $tags, true)) {
                    $tags[] = $tag;
                    $t->tags = $tags;
                    $t->save();
                }
            } elseif ($action === 'close') {
                TicketStateMachine::transition($t, 'closed', $staff['type'], $staff['id'], $staff['name'], 'Bulk close');
            }
        }

        return back()->with('support_flash', ['type' => 'success', 'msg' => 'Bulk action applied to ' . $tickets->count() . ' ticket(s).']);
    }

    // =========================================================================
    // TICKET DETAIL, REPLIES, INTERNAL NOTES, MACROS, MERGE/SPLIT, ESCALATE
    // =========================================================================
    public function show(Request $request, string $uid)
    {
        $staff  = $this->staff($request);
        $ticket = SupportTicket::with(['assignee', 'category', 'knownIssue', 'csat'])
            ->where('public_uid', $uid)
            ->firstOrFail();

        if ($ticket->staff_unread) {
            $ticket->staff_unread = false;
            $ticket->save();
        }

        // Record collision presence
        DB::table('support_presence')->updateOrInsert(
            ['ticket_id' => $ticket->id, 'viewer_type' => $staff['type'], 'viewer_id' => $staff['id']],
            ['viewer_name' => $staff['name'], 'is_typing' => false, 'last_seen_at' => now()]
        );

        $messages    = $ticket->messages()->get();
        $attachments = $ticket->attachments()->get();
        $events      = $ticket->events()->limit(40)->get();
        $slaStatus   = SupportSlaService::getSlaStatus($ticket);
        $agents      = SupportAgent::where('active', true)->orderBy('name')->get();
        $knownIssues = SupportKnownIssue::whereIn('audience', [$ticket->requester_group, 'both'])->orderByDesc('id')->get();

        $macros = SupportCannedResponse::where('active', true)
            ->whereIn('audience', [$ticket->requester_group, 'both'])
            ->where(fn ($w) => $w->whereNull('owner_agent_id')->orWhere('owner_agent_id', $staff['id']))
            ->orderBy('title')
            ->get();

        // Requester Profile Context (strictly scoped to ticket's requester_group)
        $profile = ['past_tickets' => SupportTicket::where('requester_group', $ticket->requester_group)->where('requester_id', $ticket->requester_id)->count()];
        if ($ticket->requester_group === 'seller') {
            $v = Vendor::find($ticket->requester_id);
            $profile['store_name']   = $v?->name ?? 'Unknown Store';
            $profile['subdomain']    = $v?->subdomain ?? '';
            $profile['plan_tier']    = $v?->plan_tier ?? 'starter';
            $profile['orders_count'] = $v ? Order::where('vendor_id', $v->id)->count() : 0;
        } else {
            $r = Reseller::find($ticket->requester_id);
            $tier = $r && $r->tier_id ? Tier::find($r->tier_id) : null;
            $parent = $r && $r->parent_reseller_id ? Reseller::find($r->parent_reseller_id) : null;
            $profile['partner_code'] = $r?->reseller_code ?? '';
            $profile['business']     = $r?->business_name ?? '';
            $profile['tier_name']    = $tier?->name ?? 'Unassigned';
            $profile['parent_label'] = $parent ? "{$parent->name} ({$parent->reseller_code})" : 'Kartiora Root';
        }

        $linkedTickets = DB::table('support_ticket_links as l')
            ->join('support_tickets as t', 't.id', '=', 'l.related_ticket_id')
            ->where('l.ticket_id', $ticket->id)
            ->select('l.link_type', 't.public_uid', 't.ticket_number', 't.subject', 't.status')
            ->get();

        return view('support.staff.show', compact(
            'staff', 'ticket', 'messages', 'attachments', 'events', 'slaStatus', 'agents', 'macros', 'profile', 'linkedTickets', 'knownIssues'
        ));
    }

    public function reply(Request $request, string $uid)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $request->validate(['body' => 'required|string|min:1|max:15000']);

        $isInternal = $request->boolean('is_internal_note');
        $files = $request->file('attachments', []);
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }

        SupportTicketService::addReply(
            $ticket,
            $staff['type'],
            $staff['id'],
            $staff['name'],
            (string) $request->input('body'),
            $isInternal,
            $files
        );

        // Optional status change alongside reply (e.g. from macro or reply-and-resolve)
        if ($request->filled('set_status') && !$isInternal) {
            TicketStateMachine::transition($ticket, (string) $request->input('set_status'), $staff['type'], $staff['id'], $staff['name'], 'Updated with reply');
        }
        if ($request->filled('add_tag')) {
            $tags = is_array($ticket->tags) ? $ticket->tags : [];
            $tag = trim((string) $request->input('add_tag'));
            if ($tag !== '' && !in_array($tag, $tags, true)) {
                $tags[] = $tag;
                $ticket->tags = $tags;
                $ticket->save();
            }
        }

        return redirect('/superadmin/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => $isInternal ? 'Internal note added.' : 'Public reply sent to requester.']);
    }

    public function updateMeta(Request $request, string $uid)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();

        if ($request->filled('status') && $request->input('status') !== $ticket->status) {
            $res = TicketStateMachine::transition($ticket, (string) $request->input('status'), $staff['type'], $staff['id'], $staff['name']);
            if (!$res['ok']) {
                return back()->with('support_flash', ['type' => 'danger', 'msg' => $res['error']]);
            }
            if ($request->input('status') === 'resolved') {
                SupportNotificationService::notifyRequester($ticket, 'ticket_resolved', "Your ticket {$ticket->ticket_number} has been resolved", "Our team has marked your ticket as resolved. Please open the ticket to confirm or rate our support.");
                SupportNotificationService::dispatchWebhook('ticket.resolved', $ticket);
            }
        }

        if ($request->filled('priority') && $request->input('priority') !== $ticket->priority) {
            $oldP = $ticket->priority;
            $ticket->priority = (string) $request->input('priority');
            $ticket->save();
            SupportSlaService::applyToTicket($ticket);
            SupportTicketEvent::create([
                'ticket_id' => $ticket->id, 'actor_type' => $staff['type'], 'actor_id' => $staff['id'],
                'actor_name' => $staff['name'], 'event_type' => 'priority_changed', 'old_value' => $oldP, 'new_value' => $ticket->priority,
            ]);
        }

        if ($request->has('bug_severity')) {
            $ticket->bug_severity = $request->input('bug_severity') ?: null;
        }
        if ($request->has('assigned_agent_id')) {
            $newAid = $request->filled('assigned_agent_id') ? (int) $request->input('assigned_agent_id') : null;
            if ($newAid !== $ticket->assigned_agent_id) {
                $ticket->assigned_agent_id = $newAid;
                if ($newAid) {
                    SupportNotificationService::notifyAgent($newAid, $ticket, 'assigned', "Assigned {$ticket->ticket_number}", "Assigned to you by {$staff['name']}.");
                }
            }
        }
        if ($request->has('known_issue_id')) {
            $ticket->known_issue_id = $request->filled('known_issue_id') ? (int) $request->input('known_issue_id') : null;
        }
        if ($request->has('tags_csv')) {
            $tags = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $request->input('tags_csv', ''))))));
            $ticket->tags = $tags;
        }
        $ticket->save();

        return redirect('/superadmin/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => 'Ticket properties updated.']);
    }

    public function merge(Request $request, string $uid)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $source = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $targetNum = strtoupper(trim((string) $request->input('target_ticket_number', '')));
        $target = SupportTicket::where('ticket_number', $targetNum)->first();
        if (!$target) {
            return back()->with('support_flash', ['type' => 'danger', 'msg' => "Target ticket {$targetNum} not found."]);
        }

        $res = SupportTicketService::mergeTickets($source, $target, $staff['type'], $staff['id'], $staff['name']);
        if (!$res['ok']) {
            return back()->with('support_flash', ['type' => 'danger', 'msg' => $res['error']]);
        }

        return redirect('/superadmin/tickets/' . $target->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => "Merged {$source->ticket_number} into {$target->ticket_number}."]);
    }

    public function split(Request $request, string $uid, int $messageId)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $parent = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $msg    = SupportTicketMessage::where('id', $messageId)->where('ticket_id', $parent->id)->firstOrFail();

        $res = SupportTicketService::splitMessageToTicket($parent, $msg, $staff['type'], $staff['id'], $staff['name']);
        return redirect('/superadmin/tickets/' . $res['ticket']->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => "Split message into new ticket {$res['ticket']->ticket_number}."]);
    }

    public function linkTicket(Request $request, string $uid)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $relNum = strtoupper(trim((string) $request->input('related_ticket_number', '')));
        $rel    = SupportTicket::where('ticket_number', $relNum)->first();
        $type   = in_array($request->input('link_type'), ['parent', 'child', 'caused_by', 'related_to', 'duplicate_of'], true)
            ? (string) $request->input('link_type')
            : 'related_to';

        if (!$rel || $rel->id === $ticket->id) {
            return back()->with('support_flash', ['type' => 'danger', 'msg' => 'Enter a valid different ticket number to link.']);
        }

        DB::table('support_ticket_links')->updateOrInsert(
            ['ticket_id' => $ticket->id, 'related_ticket_id' => $rel->id, 'link_type' => $type],
            ['created_at' => now(), 'updated_at' => now()]
        );

        return back()->with('support_flash', ['type' => 'success', 'msg' => "Linked {$rel->ticket_number} ({$type})."]);
    }

    public function escalateEngineering(Request $request, string $uid)
    {
        $staff = $this->staff($request);
        $this->requireEdit($staff);

        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $res = EngineeringIssueAdapter::escalate($ticket, $staff['type'], $staff['id'], $staff['name'], (string) $request->input('summary', ''));

        return redirect('/superadmin/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => "Escalated to engineering: {$res['ref']} ({$res['provider']})."]);
    }

    public function presenceHeartbeat(Request $request, string $uid)
    {
        $staff  = $this->staff($request);
        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();

        DB::table('support_presence')->updateOrInsert(
            ['ticket_id' => $ticket->id, 'viewer_type' => $staff['type'], 'viewer_id' => $staff['id']],
            ['viewer_name' => $staff['name'], 'is_typing' => $request->boolean('is_typing'), 'last_seen_at' => now()]
        );

        $others = DB::table('support_presence')
            ->where('ticket_id', $ticket->id)
            ->where('last_seen_at', '>=', now()->subSeconds(35))
            ->where(fn ($w) => $w->where('viewer_type', '!=', $staff['type'])->orWhere('viewer_id', '!=', $staff['id']))
            ->get(['viewer_name', 'is_typing']);

        return response()->json(['others' => $others]);
    }

    public function downloadAttachment(Request $request, string $uid, int $attachmentId)
    {
        $ticket = SupportTicket::where('public_uid', $uid)->firstOrFail();
        $att = SupportTicketAttachment::where('id', $attachmentId)->where('ticket_id', $ticket->id)->firstOrFail();
        $abs = SupportAttachmentService::absolutePath($att);
        abort_unless(is_file($abs), 404);

        return response()->download($abs, $att->original_name, [
            'Content-Type'           => $att->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // =========================================================================
    // REPORTING, ANALYTICS & CSV EXPORT
    // =========================================================================
    public function reports(Request $request)
    {
        $staff = $this->staff($request);
        $days  = max(7, min(365, (int) $request->query('days', 30)));
        $since = now()->subDays($days);

        $totalCreated  = SupportTicket::where('created_at', '>=', $since)->count();
        $totalResolved = SupportTicket::whereNotNull('resolved_at')->where('resolved_at', '>=', $since)->count();
        $backlog       = SupportTicket::whereNotIn('status', ['resolved', 'closed'])->count();
        $reopened      = SupportTicket::where('created_at', '>=', $since)->where('reopen_count', '>', 0)->count();
        $reopenRate    = $totalCreated > 0 ? round(($reopened / $totalCreated) * 100, 1) : 0;

        $breachedCount = SupportTicket::where('created_at', '>=', $since)
            ->where(fn ($w) => $w->where('sla_first_response_breached', true)->orWhere('sla_resolution_breached', true))
            ->count();
        $slaCompliance = $totalCreated > 0 ? round((($totalCreated - $breachedCount) / $totalCreated) * 100, 1) : 100;

        $avgFrtMin = (int) round((float) (DB::table('support_tickets')
            ->whereNotNull('first_responded_at')
            ->where('created_at', '>=', $since)
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, first_responded_at)) as m')
            ->value('m') ?? 0));

        $avgResMin = (int) round((float) (DB::table('support_tickets')
            ->whereNotNull('resolved_at')
            ->where('created_at', '>=', $since)
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) as m')
            ->value('m') ?? 0));

        $csatTotal = SupportCsatRating::where('created_at', '>=', $since)->count();
        $csatUp    = SupportCsatRating::where('created_at', '>=', $since)->where('rating', 'up')->count();
        $csatPct   = $csatTotal > 0 ? round(($csatUp / $csatTotal) * 100, 1) : 100;
        $flaggedCsat = SupportCsatRating::where('flagged_for_lead', true)->orderByDesc('id')->limit(10)->get();

        $byType = DB::table('support_tickets')->where('created_at', '>=', $since)
            ->selectRaw('type, COUNT(*) as cnt')->groupBy('type')->orderByDesc('cnt')->get();
        $byGroup = DB::table('support_tickets')->where('created_at', '>=', $since)
            ->selectRaw('requester_group, COUNT(*) as cnt')->groupBy('requester_group')->get();
        $bySeverity = DB::table('support_tickets')->where('type', 'bug')->where('created_at', '>=', $since)
            ->selectRaw('COALESCE(bug_severity, "unset") as sev, COUNT(*) as cnt')->groupBy('sev')->get();

        // Trend spike detection: compare last 7d vs previous 7d by category
        $recent7 = DB::table('support_tickets')->where('created_at', '>=', now()->subDays(7))
            ->whereNotNull('category_id')->selectRaw('category_id, COUNT(*) as cnt')->groupBy('category_id')->pluck('cnt', 'category_id');
        $prev7 = DB::table('support_tickets')->whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])
            ->whereNotNull('category_id')->selectRaw('category_id, COUNT(*) as cnt')->groupBy('category_id')->pluck('cnt', 'category_id');
        $catNames = SupportCategory::pluck('name', 'id');
        $spikes = [];
        foreach ($recent7 as $cid => $cnt) {
            $old = (int) ($prev7[$cid] ?? 0);
            if ($cnt >= 3 && $cnt >= ($old * 2)) {
                $spikes[] = ['category' => $catNames[$cid] ?? ('Category #' . $cid), 'recent' => $cnt, 'previous' => $old];
            }
        }

        $agentWorkload = SupportAgent::where('active', true)->get()->map(function ($a) use ($since) {
            return [
                'name'     => $a->name,
                'role'     => $a->role,
                'status'   => $a->availability,
                'open'     => SupportTicket::where('assigned_agent_id', $a->id)->whereNotIn('status', ['resolved', 'closed'])->count(),
                'resolved' => SupportTicket::where('assigned_agent_id', $a->id)->whereNotNull('resolved_at')->where('resolved_at', '>=', $since)->count(),
            ];
        });

        return view('support.staff.reports', compact(
            'staff', 'days', 'totalCreated', 'totalResolved', 'backlog', 'reopenRate',
            'slaCompliance', 'avgFrtMin', 'avgResMin', 'csatPct', 'csatTotal', 'flaggedCsat',
            'byType', 'byGroup', 'bySeverity', 'spikes', 'agentWorkload'
        ));
    }

    public function exportCsv(Request $request)
    {
        $rows = SupportTicket::with(['assignee', 'category'])->orderByDesc('id')->limit(5000)->get();
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="kartiora-support-tickets-' . date('Y-m-d') . '.csv"',
        ];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Ticket #', 'Group', 'Requester', 'Email', 'Type', 'Category', 'Priority', 'Severity', 'Status', 'Assignee', 'SLA Breached', 'Created At', 'Resolved At']);
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->ticket_number, $t->requester_group, $t->requester_name, $t->requester_email,
                    $t->type, $t->category?->name ?? '', $t->priority, $t->bug_severity ?? '',
                    $t->status, $t->assignee?->name ?? 'Unassigned',
                    ($t->sla_first_response_breached || $t->sla_resolution_breached) ? 'Yes' : 'No',
                    $t->created_at?->toDateTimeString(), $t->resolved_at?->toDateTimeString() ?? '',
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }

    // =========================================================================
    // ADMIN MANAGEMENT: KB, ANNOUNCEMENTS, KNOWN ISSUES, MACROS, RULES, SETTINGS
    // =========================================================================
    public function manage(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        $section = (string) $request->query('tab', 'kb');

        return view('support.staff.manage', [
            'staff'         => $staff,
            'section'       => $section,
            'articles'      => SupportKbArticle::orderByDesc('updated_at')->get(),
            'announcements' => SupportAnnouncement::orderByDesc('id')->get(),
            'knownIssues'   => SupportKnownIssue::orderByDesc('id')->get(),
            'macros'        => SupportCannedResponse::orderBy('title')->get(),
            'rules'         => SupportAutomationRule::orderBy('priority_order')->get(),
            'ruleLogs'      => DB::table('support_automation_logs')->orderByDesc('id')->limit(25)->get(),
            'agents'        => SupportAgent::orderBy('id')->get(),
            'slaPolicies'   => SupportSlaPolicy::orderBy('requester_group')->orderBy('priority')->get(),
            'settings'      => DB::table('support_settings')->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all(),
        ]);
    }

    public function saveKbArticle(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        $request->validate([
            'title'         => 'required|string|max:200',
            'audience'      => 'required|in:seller,partner,both',
            'status'        => 'required|in:draft,published',
            'body_markdown' => 'required|string',
        ]);

        $id = (int) $request->input('id', 0);
        if ($id > 0) {
            $art = SupportKbArticle::findOrFail($id);
            $art->version = (int) $art->version + 1;
            $art->fill($request->only(['title', 'audience', 'status', 'body_markdown']));
            $art->save();
        } else {
            $slug = Str::slug((string) $request->input('title')) . '-' . substr(bin2hex(random_bytes(3)), 0, 4);
            $art = SupportKbArticle::create([
                'title'         => (string) $request->input('title'),
                'slug'          => $slug,
                'audience'      => (string) $request->input('audience'),
                'status'        => (string) $request->input('status'),
                'body_markdown' => (string) $request->input('body_markdown'),
                'version'       => 1,
                'author_name'   => $staff['name'],
            ]);
        }

        DB::table('support_kb_article_versions')->insert([
            'article_id'    => $art->id,
            'version'       => $art->version,
            'title'         => $art->title,
            'body_markdown' => $art->body_markdown,
            'edited_by'     => $staff['name'],
            'created_at'    => now(),
        ]);

        return redirect('/superadmin/tickets/manage?tab=kb')->with('support_flash', ['type' => 'success', 'msg' => "Article saved (v{$art->version})."]);
    }

    public function saveAnnouncement(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        SupportAnnouncement::create([
            'audience' => (string) $request->input('audience', 'both'),
            'severity' => (string) $request->input('severity', 'info'),
            'title'    => (string) $request->input('title'),
            'body'     => (string) $request->input('body'),
            'active'   => true,
        ]);

        return redirect('/superadmin/tickets/manage?tab=announcements')->with('support_flash', ['type' => 'success', 'msg' => 'Announcement banner published.']);
    }

    public function toggleAnnouncement(Request $request, int $id)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);
        $a = SupportAnnouncement::findOrFail($id);
        $a->active = !$a->active;
        $a->save();
        return back();
    }

    public function saveKnownIssue(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        SupportKnownIssue::create([
            'audience'        => (string) $request->input('audience', 'both'),
            'title'           => (string) $request->input('title'),
            'description'     => (string) $request->input('description'),
            'workaround'      => $request->input('workaround'),
            'status'          => (string) $request->input('status', 'investigating'),
            'engineering_ref' => $request->input('engineering_ref'),
        ]);

        return redirect('/superadmin/tickets/manage?tab=known_issues')->with('support_flash', ['type' => 'success', 'msg' => 'Known issue published.']);
    }

    public function saveMacro(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        $actions = array_filter([
            'set_status' => $request->input('action_set_status') ?: null,
            'add_tag'    => $request->input('action_add_tag') ?: null,
        ]);

        SupportCannedResponse::create([
            'title'          => (string) $request->input('title'),
            'category'       => $request->input('category'),
            'audience'       => (string) $request->input('audience', 'both'),
            'body'           => (string) $request->input('body'),
            'actions'        => !empty($actions) ? $actions : null,
            'owner_agent_id' => $request->boolean('is_personal') ? $staff['id'] : null,
            'active'         => true,
        ]);

        return redirect('/superadmin/tickets/manage?tab=macros')->with('support_flash', ['type' => 'success', 'msg' => 'Canned response macro saved.']);
    }

    public function saveRule(Request $request)
    {
        $staff = $this->staff($request);
        $this->requireManage($staff);

        $conds = array_filter([
            'type'            => $request->input('cond_type') ?: null,
            'bug_severity'    => $request->input('cond_severity') ?: null,
            'requester_group' => $request->input('cond_group') ?: null,
            'keyword'         => $request->input('cond_keyword') ?: null,
        ]);
        $actions = array_filter([
            'set_priority'      => $request->input('act_priority') ?: null,
            'assign_role'       => $request->input('act_assign_role') ?: null,
            'add_tag'           => $request->input('act_tag') ?: null,
            'notify_superadmin' => $request->boolean('act_notify_superadmin') ? true : null,
        ]);

        SupportAutomationRule::create([
            'name'           => (string) $request->input('name'),
            'trigger_event'  => (string) $request->input('trigger_event', 'ticket.created'),
            'conditions'     => $conds,
            'actions'        => $actions,
            'priority_order' => (int) $request->input('priority_order', 10),
            'active'         => true,
        ]);

        return redirect('/superadmin/tickets/manage?tab=rules')->with('support_flash', ['type' => 'success', 'msg' => 'Automation rule created.']);
    }

    public function saveAgent(Request $request)
    {
        $staff = $this->staff($request);
        abort_unless(!empty($staff['is_super_admin']), 403, 'Super Admin required to manage support agents.');

        $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|unique:support_agents,email',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:super_admin,support_lead,support_agent,auditor',
        ]);

        SupportAgent::create([
            'name'          => (string) $request->input('name'),
            'email'         => strtolower(trim((string) $request->input('email'))),
            'password_hash' => Hash::make((string) $request->input('password')),
            'role'          => (string) $request->input('role'),
            'availability'  => 'online',
            'max_load'      => max(1, (int) $request->input('max_load', 25)),
            'active'        => true,
        ]);

        return redirect('/superadmin/tickets/manage?tab=settings')->with('support_flash', ['type' => 'success', 'msg' => 'Support agent account created.']);
    }

    public function saveSettings(Request $request)
    {
        $staff = $this->staff($request);
        abort_unless(!empty($staff['is_super_admin']), 403);

        $pairs = [
            'reopen_window_days'   => ['days' => max(1, (int) $request->input('reopen_window_days', 7))],
            'auto_close_days'      => ['days' => max(1, (int) $request->input('auto_close_days', 5))],
            'pending_resolve_days' => ['days' => max(1, (int) $request->input('pending_resolve_days', 4))],
            'weekly_digest_email'  => ['enabled' => $request->boolean('weekly_digest_enabled'), 'to' => (string) $request->input('weekly_digest_to', 'connect@kartiora.com')],
            'outbound_webhook'     => [
                'enabled' => $request->boolean('webhook_enabled'),
                'url'     => trim((string) $request->input('webhook_url', '')),
                'secret'  => trim((string) $request->input('webhook_secret', '')),
            ],
            'inbound_email'        => [
                'enabled'        => $request->boolean('inbound_email_enabled'),
                'webhook_secret' => trim((string) $request->input('inbound_email_secret', '')),
            ],
            'engineering_adapter'  => [
                'enabled'   => $request->boolean('eng_enabled'),
                'provider'  => (string) $request->input('eng_provider', 'internal'),
                'base_url'  => trim((string) $request->input('eng_base_url', '')),
                'api_token' => trim((string) $request->input('eng_api_token', '')),
            ],
        ];

        foreach ($pairs as $k => $v) {
            DB::table('support_settings')->updateOrInsert(
                ['key' => $k],
                ['value' => json_encode($v), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return redirect('/superadmin/tickets/manage?tab=settings')->with('support_flash', ['type' => 'success', 'msg' => 'Support system settings saved.']);
    }
}
