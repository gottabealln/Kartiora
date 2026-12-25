<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Models\SupportAnnouncement;
use App\Models\SupportCategory;
use App\Models\SupportKbArticle;
use App\Models\SupportKnownIssue;
use App\Models\SupportNotification;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\Vendor;
use App\Services\Support\SupportAttachmentService;
use App\Services\Support\SupportSlaService;
use App\Services\Support\SupportTicketService;
use App\Services\Support\TicketStateMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RequesterSupportController extends Controller
{
    /**
     * Resolve strictly scoped requester identity from route group ('seller' or 'partner').
     */
    private function resolveRequester(Request $request): array
    {
        $group = (string) $request->route()->defaults['support_group'];

        if ($group === 'seller') {
            $vendor = null;
            $staff  = null;
            if (session('superadmin_auth') && session('superadmin_impersonating_vendor_id')) {
                $vendor = Vendor::find((int) session('superadmin_impersonating_vendor_id'));
            } elseif (Auth::guard('seller')->check()) {
                $vendor = Auth::guard('seller')->user();
            } elseif (Auth::guard('seller_staff')->check()) {
                $staff  = Auth::guard('seller_staff')->user();
                $vendor = Vendor::find((int) $staff->vendor_id);
            }
            abort_unless($vendor, 403, 'Seller authentication required.');

            return [
                'group'      => 'seller',
                'id'         => (int) $vendor->id,
                'staff_id'   => $staff ? (int) $staff->id : null,
                'name'       => $staff ? $staff->name : ($vendor->owner_name ?: $vendor->name),
                'email'      => $staff ? $staff->email : ($vendor->owner_email ?: $vendor->contact_email ?: ''),
                'org_name'   => $vendor->name,
                'role_label' => $staff ? ($staff->role_label ?: 'Staff') : 'Store Owner',
                'base_path'  => '/admin/support',
                'back_url'   => '/admin/store',
                'back_label' => 'Store Studio',
                'brand_title'=> 'Kartiora Store Support',
                'entity'     => $vendor,
            ];
        }

        // Partner group
        $partner = null;
        $pStaff  = null;
        if (session('superadmin_auth') && session('superadmin_impersonating_reseller_id')) {
            $partner = Reseller::find((int) session('superadmin_impersonating_reseller_id'));
        } elseif (Auth::guard('reseller')->check()) {
            $partner = Auth::guard('reseller')->user();
        } elseif (Auth::guard('reseller_staff')->check()) {
            $pStaff  = Auth::guard('reseller_staff')->user();
            $partner = Reseller::find((int) $pStaff->reseller_id);
        }
        abort_unless($partner, 403, 'Partner authentication required.');

        $basePath = str_starts_with('/' . ltrim($request->path(), '/'), '/support') ? '/support' : '/reseller/tickets';

        return [
            'group'       => 'partner',
            'id'          => (int) $partner->id,
            'staff_id'    => $pStaff ? (int) $pStaff->id : null,
            'name'        => $pStaff ? $pStaff->name : $partner->name,
            'email'       => $pStaff ? $pStaff->email : $partner->email,
            'org_name'    => $partner->business_name ?: $partner->name,
            'role_label'  => $partner->reseller_code ?: 'Partner',
            'base_path'   => $basePath,
            'back_url'    => '/reseller/overview',
            'back_label'  => 'Partner Console',
            'brand_title' => 'Kartiora Partner Support',
            'entity'      => $partner,
        ];
    }

    private function findOwnedTicket(array $req, string $uid): SupportTicket
    {
        $ticket = SupportTicket::where('public_uid', $uid)
            ->where('requester_group', $req['group'])
            ->where('requester_id', $req['id'])
            ->first();

        abort_unless($ticket, 404);
        return $ticket;
    }

    public function index(Request $request)
    {
        $req    = $this->resolveRequester($request);
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $q = SupportTicket::where('requester_group', $req['group'])
            ->where('requester_id', $req['id'])
            ->orderByDesc('updated_at');

        if ($status !== '' && $status !== 'all') {
            $q->where('status', $status);
        }
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $tickets = $q->paginate(15)->withQueryString();

        $announcements = SupportAnnouncement::where('active', true)
            ->whereIn('audience', [$req['group'], 'both'])
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderByDesc('id')
            ->get();

        $knownIssues = SupportKnownIssue::whereIn('audience', [$req['group'], 'both'])
            ->where('status', '!=', 'resolved')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $kbArticles = SupportKbArticle::where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->orderByDesc('helpful_yes')
            ->limit(6)
            ->get();

        $unreadNotifs = SupportNotification::where('recipient_type', $req['group'])
            ->where('recipient_id', $req['id'])
            ->whereNull('read_at')
            ->count();

        $notifications = SupportNotification::where('recipient_type', $req['group'])
            ->where('recipient_id', $req['id'])
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $pref = DB::table('support_notification_prefs')
            ->where('user_type', $req['group'])
            ->where('user_id', $req['id'])
            ->first();

        return view('support.requester.index', compact(
            'req', 'tickets', 'status', 'search', 'announcements', 'knownIssues', 'kbArticles', 'unreadNotifs', 'notifications', 'pref'
        ));
    }

    public function create(Request $request)
    {
        $req = $this->resolveRequester($request);
        $categories = SupportCategory::where('audience', $req['group'])
            ->where('active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $prefillType = $request->query('type') === 'bug' ? 'bug' : 'question';
        $prefillUrl  = trim((string) $request->query('from', ''));

        $knownIssues = SupportKnownIssue::whereIn('audience', [$req['group'], 'both'])
            ->where('status', '!=', 'resolved')
            ->orderByDesc('id')
            ->get();

        return view('support.requester.create', compact('req', 'categories', 'prefillType', 'prefillUrl', 'knownIssues'));
    }

    public function store(Request $request)
    {
        $req = $this->resolveRequester($request);

        $validated = $request->validate([
            'type'                     => 'required|in:bug,question,feature,billing,account,other',
            'category_id'              => 'nullable|integer',
            'subcategory_id'           => 'nullable|integer',
            'subject'                  => 'required|string|min:4|max:240',
            'description'              => 'required|string|min:10|max:15000',
            'user_priority_suggestion' => 'nullable|in:low,normal,high,urgent',
            'bug_severity'             => 'nullable|in:s1,s2,s3,s4',
            'affected_url'             => 'nullable|string|max:500',
            'steps_to_reproduce'       => 'nullable|string|max:5000',
            'expected_result'          => 'nullable|string|max:3000',
            'actual_result'            => 'nullable|string|max:3000',
            'frequency'                => 'nullable|in:always,sometimes,once',
            'started_after_change'     => 'nullable|boolean',
            'context_consent'          => 'nullable|boolean',
            'technical_context_json'   => 'nullable|string|max:20000',
            'idempotency_key'          => 'nullable|string|max:80',
            'known_issue_id'           => 'nullable|integer',
        ]);

        // Ensure chosen category belongs strictly to this requester's audience
        if (!empty($validated['category_id'])) {
            $catOk = SupportCategory::where('id', (int) $validated['category_id'])
                ->where('audience', $req['group'])
                ->exists();
            if (!$catOk) {
                $validated['category_id'] = null;
            }
        }

        $techCtx = null;
        if (!empty($validated['context_consent']) && !empty($validated['technical_context_json'])) {
            $decoded = json_decode((string) $validated['technical_context_json'], true);
            if (is_array($decoded)) {
                $decoded['account_id'] = $req['id'];
                $decoded['role']       = $req['role_label'];
                $decoded['app_version'] = (string) config('app.version', '1.0.0');
                $techCtx = $decoded;
            }
        }

        $files = $request->file('attachments', []);
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $res = SupportTicketService::createTicket(array_merge($validated, [
            'requester_group'    => $req['group'],
            'requester_id'       => $req['id'],
            'requester_staff_id' => $req['staff_id'],
            'requester_name'     => $req['name'],
            'requester_email'    => $req['email'],
            'technical_context'  => $techCtx,
        ]), $files);

        /** @var SupportTicket $ticket */
        $ticket = $res['ticket'];

        if (!empty($validated['known_issue_id'])) {
            $ki = SupportKnownIssue::where('id', (int) $validated['known_issue_id'])
                ->whereIn('audience', [$req['group'], 'both'])
                ->first();
            if ($ki) {
                $ticket->known_issue_id = $ki->id;
                $ticket->save();
                $ki->increment('subscribers_count');
            }
        }

        $msg = "Ticket {$ticket->ticket_number} created successfully.";
        if (!empty($res['attachment_errors'])) {
            $msg .= ' Note: ' . implode(' ', $res['attachment_errors']);
        }

        return redirect($req['base_path'] . '/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => $msg]);
    }

    public function show(Request $request, string $uid)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);

        if ($ticket->requester_unread) {
            $ticket->requester_unread = false;
            $ticket->save();
        }

        // Strictly public messages only — NEVER expose internal notes to requesters
        $messages    = $ticket->publicMessages()->get();
        $attachments = $ticket->attachments()->get();
        $slaStatus   = SupportSlaService::getSlaStatus($ticket);
        $canReopen   = TicketStateMachine::canRequesterReopen($ticket);
        $csat        = $ticket->csat()->first();

        $suggestedArticles = SupportKbArticle::where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->where('title', 'like', '%' . strtok($ticket->subject, ' ') . '%')
            ->limit(3)
            ->get();

        return view('support.requester.show', compact(
            'req', 'ticket', 'messages', 'attachments', 'slaStatus', 'canReopen', 'csat', 'suggestedArticles'
        ));
    }

    public function reply(Request $request, string $uid)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);

        $request->validate(['body' => 'required|string|min:1|max:12000']);
        $files = $request->file('attachments', []);
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $res = SupportTicketService::addReply(
            $ticket,
            'requester',
            $req['id'],
            $req['name'],
            (string) $request->input('body'),
            false,
            $files
        );

        $msg = 'Reply sent.';
        if (!empty($res['attachment_errors'])) {
            $msg .= ' ' . implode(' ', $res['attachment_errors']);
        }

        return redirect($req['base_path'] . '/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => $msg]);
    }

    public function reopen(Request $request, string $uid)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);

        $res = TicketStateMachine::transition($ticket, 'reopened', 'requester', $req['id'], $req['name'], 'Requester reopened ticket');
        return redirect($req['base_path'] . '/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? 'Ticket reopened.' : $res['error']]);
    }

    public function close(Request $request, string $uid)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);
        $solved = (bool) $request->boolean('solved');

        $targetStatus = $solved && $ticket->status !== 'resolved' ? 'resolved' : 'closed';
        $res = TicketStateMachine::transition(
            $ticket,
            $targetStatus,
            'requester',
            $req['id'],
            $req['name'],
            $solved ? 'Requester marked issue as solved' : 'Requester closed ticket'
        );

        return redirect($req['base_path'] . '/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => $res['ok'] ? 'success' : 'danger', 'msg' => $res['ok'] ? ($solved ? 'Marked as solved! Please rate our support below.' : 'Ticket closed.') : $res['error']]);
    }

    public function csat(Request $request, string $uid)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);

        $request->validate([
            'rating'  => 'required|in:up,down',
            'comment' => 'nullable|string|max:1000',
        ]);

        SupportTicketService::submitCsat($ticket, (string) $request->input('rating'), $request->input('comment'));

        return redirect($req['base_path'] . '/tickets/' . $ticket->public_uid)
            ->with('support_flash', ['type' => 'success', 'msg' => 'Thank you for your feedback!']);
    }

    public function downloadAttachment(Request $request, string $uid, int $attachmentId)
    {
        $req    = $this->resolveRequester($request);
        $ticket = $this->findOwnedTicket($req, $uid);

        $att = SupportTicketAttachment::where('id', $attachmentId)
            ->where('ticket_id', $ticket->id)
            ->firstOrFail();

        $abs = SupportAttachmentService::absolutePath($att);
        abort_unless(is_file($abs), 404);

        return response()->download($abs, $att->original_name, [
            'Content-Type'        => $att->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function suggestDuplicates(Request $request)
    {
        $req = $this->resolveRequester($request);
        $q   = trim((string) $request->query('q', ''));
        if (strlen($q) < 3) {
            return response()->json(['articles' => [], 'tickets' => []]);
        }

        $articles = SupportKbArticle::where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('body_markdown', 'like', "%{$q}%"))
            ->limit(4)
            ->get(['id', 'title', 'slug'])
            ->map(fn ($a) => ['title' => $a->title, 'url' => $req['base_path'] . '/kb/' . $a->slug]);

        $tickets = SupportTicket::where('requester_group', $req['group'])
            ->where('requester_id', $req['id'])
            ->whereNotIn('status', ['closed'])
            ->where('subject', 'like', "%{$q}%")
            ->limit(3)
            ->get(['public_uid', 'ticket_number', 'subject', 'status'])
            ->map(fn ($t) => [
                'ticket_number' => $t->ticket_number,
                'subject'       => $t->subject,
                'status'        => $t->status,
                'url'           => $req['base_path'] . '/tickets/' . $t->public_uid,
            ]);

        return response()->json(['articles' => $articles, 'tickets' => $tickets]);
    }

    public function kbIndex(Request $request)
    {
        $req = $this->resolveRequester($request);
        $q   = trim((string) $request->query('q', ''));

        $articlesQ = SupportKbArticle::where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->orderByDesc('helpful_yes');

        if ($q !== '') {
            $articlesQ->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('body_markdown', 'like', "%{$q}%"));
        }

        $articles = $articlesQ->paginate(15)->withQueryString();
        return view('support.requester.kb-index', compact('req', 'articles', 'q'));
    }

    public function kbShow(Request $request, string $slug)
    {
        $req = $this->resolveRequester($request);
        $article = SupportKbArticle::where('slug', $slug)
            ->where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->firstOrFail();

        return view('support.requester.kb-show', compact('req', 'article'));
    }

    public function kbVote(Request $request, string $slug)
    {
        $req = $this->resolveRequester($request);
        $article = SupportKbArticle::where('slug', $slug)
            ->where('status', 'published')
            ->whereIn('audience', [$req['group'], 'both'])
            ->firstOrFail();

        if ($request->input('helpful') === 'yes') {
            $article->increment('helpful_yes');
        } else {
            $article->increment('helpful_no');
        }

        return back()->with('support_flash', ['type' => 'success', 'msg' => 'Thanks for your feedback on this article!']);
    }

    public function markNotificationsRead(Request $request)
    {
        $req = $this->resolveRequester($request);
        SupportNotification::where('recipient_type', $req['group'])
            ->where('recipient_id', $req['id'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back();
    }

    public function savePreferences(Request $request)
    {
        $req = $this->resolveRequester($request);
        DB::table('support_notification_prefs')->updateOrInsert(
            ['user_type' => $req['group'], 'user_id' => $req['id']],
            [
                'email_enabled'  => $request->boolean('email_enabled'),
                'in_app_enabled' => $request->boolean('in_app_enabled'),
                'updated_at'     => now(),
                'created_at'     => now(),
            ]
        );
        return back()->with('support_flash', ['type' => 'success', 'msg' => 'Notification preferences saved.']);
    }
}
