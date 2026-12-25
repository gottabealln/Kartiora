<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Support Desk Admin â€” KB, Macros, Rules &amp; Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; } .sd-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }</style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/superadmin/tickets" class="btn btn-sm btn-light border rounded-pill">â† Inbox</a>
            <span class="fw-bold">Support Desk Management</span>
        </div>
        <div class="d-flex gap-1 flex-wrap">
            @foreach(['kb' => 'Knowledge Base', 'announcements' => 'Banners', 'known_issues' => 'Known Issues', 'macros' => 'Macros', 'rules' => 'Automation Rules', 'settings' => 'Agents & Settings'] as $k => $lbl)
                <a href="/superadmin/tickets/manage?tab={{ $k }}" class="btn btn-sm {{ $section === $k ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill">{{ $lbl }}</a>
            @endforeach
        </div>
    </div>
</header>

<main class="container py-4">
    @if(session('support_flash'))
        <div class="alert alert-{{ session('support_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif

    @if($section === 'kb')
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Publish / Edit Knowledge Base Article</h2>
            <form method="POST" action="/superadmin/tickets/manage/kb" class="row g-2">
                @csrf
                <div class="col-md-6"><input type="text" name="title" class="form-control form-control-sm" required placeholder="Article title"></div>
                <div class="col-md-3">
                    <select name="audience" class="form-select form-select-sm"><option value="seller">Sellers Only</option><option value="partner">Channel Partners Only</option><option value="both">Both</option></select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm"><option value="published">Published</option><option value="draft">Draft</option></select>
                </div>
                <div class="col-12"><textarea name="body_markdown" rows="4" class="form-control form-control-sm" required placeholder="Markdown article contentâ€¦"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary rounded-pill px-4">Save Article</button></div>
            </form>
        </div>
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-2">Existing Articles ({{ $articles->count() }})</h2>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Title</th><th>Audience</th><th>Status</th><th>Version</th><th>Helpful</th></tr></thead>
                <tbody>@foreach($articles as $a)<tr><td class="fw-semibold">{{ $a->title }}</td><td>{{ $a->audience }}</td><td><span class="badge bg-{{ $a->status === 'published' ? 'success' : 'secondary' }}">{{ $a->status }}</span></td><td>v{{ $a->version }}</td><td>ðŸ‘ {{ $a->helpful_yes }} / ðŸ‘Ž {{ $a->helpful_no }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    @elseif($section === 'announcements')
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Post Status / Announcement Banner</h2>
            <form method="POST" action="/superadmin/tickets/manage/announcements" class="row g-2">
                @csrf
                <div class="col-md-5"><input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. UPI verification delayed by 10 mins"></div>
                <div class="col-md-3"><select name="audience" class="form-select form-select-sm"><option value="both">Both</option><option value="seller">Sellers Only</option><option value="partner">Channel Partners Only</option></select></div>
                <div class="col-md-2"><select name="severity" class="form-select form-select-sm"><option value="info">Info</option><option value="warning">Warning</option><option value="critical">Critical</option></select></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Publish</button></div>
                <div class="col-12"><input type="text" name="body" class="form-control form-control-sm" required placeholder="Banner message bodyâ€¦"></div>
            </form>
        </div>
        <div class="sd-card p-4">
            @foreach($announcements as $an)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div><strong>{{ $an->title }}</strong> ({{ $an->audience }} Â· {{ $an->severity }}) â€” {{ $an->body }}</div>
                    <form method="POST" action="/superadmin/tickets/manage/announcements/{{ $an->id }}/toggle">@csrf<button class="btn btn-sm btn-outline-secondary rounded-pill">{{ $an->active ? 'Disable' : 'Enable' }}</button></form>
                </div>
            @endforeach
        </div>
    @elseif($section === 'known_issues')
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Publish Known Issue</h2>
            <form method="POST" action="/superadmin/tickets/manage/known-issues" class="row g-2">
                @csrf
                <div class="col-md-5"><input type="text" name="title" class="form-control form-control-sm" required placeholder="Known issue title"></div>
                <div class="col-md-3"><select name="audience" class="form-select form-select-sm"><option value="both">Both</option><option value="seller">Sellers</option><option value="partner">Partners</option></select></div>
                <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="investigating">Investigating</option><option value="identified">Identified</option><option value="monitoring">Monitoring</option><option value="resolved">Resolved</option></select></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Publish</button></div>
                <div class="col-12"><textarea name="description" rows="2" class="form-control form-control-sm" required placeholder="Description &amp; impactâ€¦"></textarea></div>
            </form>
        </div>
        <div class="sd-card p-4 small">@foreach($knownIssues as $ki)<div class="py-2 border-bottom"><strong>{{ $ki->title }}</strong> <span class="badge bg-warning text-dark">{{ $ki->status }}</span> Â· {{ $ki->subscribers_count }} linked tickets</div>@endforeach</div>
    @elseif($section === 'macros')
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Create Canned Response (Macro)</h2>
            <form method="POST" action="/superadmin/tickets/manage/macros" class="row g-2">
                @csrf
                <div class="col-md-4"><input type="text" name="title" class="form-control form-control-sm" required placeholder="Macro title"></div>
                <div class="col-md-3"><select name="audience" class="form-select form-select-sm"><option value="both">Both</option><option value="seller">Sellers</option><option value="partner">Partners</option></select></div>
                <div class="col-md-3"><select name="action_set_status" class="form-select form-select-sm"><option value="">No status change</option><option value="pending">Set Pending</option><option value="resolved">Set Resolved</option></select></div>
                <div class="col-md-2"><input type="text" name="action_add_tag" class="form-control form-control-sm" placeholder="Add tag"></div>
                <div class="col-12"><textarea name="body" rows="3" class="form-control form-control-sm" required placeholder="Use @{{requester_name}}, @{{ticket_number}}, @{{store_name}}â€¦"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary rounded-pill px-4">Save Macro</button></div>
            </form>
        </div>
        <div class="sd-card p-4 small">@foreach($macros as $m)<div class="py-2 border-bottom"><strong>{{ $m->title }}</strong> ({{ $m->audience }}) â€” {{ \Illuminate\Support\Str::limit($m->body, 120) }}</div>@endforeach</div>
    @elseif($section === 'rules')
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Create Automation Trigger Rule</h2>
            <form method="POST" action="/superadmin/tickets/manage/rules" class="row g-2">
                @csrf
                <div class="col-md-4"><input type="text" name="name" class="form-control form-control-sm" required placeholder="Rule name (e.g. Escalate S1 Bugs)"></div>
                <div class="col-md-2"><select name="cond_type" class="form-select form-select-sm"><option value="">Any Type</option><option value="bug">Bug</option><option value="billing">Billing</option><option value="account">Account</option></select></div>
                <div class="col-md-2"><select name="cond_severity" class="form-select form-select-sm"><option value="">Any Severity</option><option value="s1">S1 Critical</option><option value="s2">S2 Major</option></select></div>
                <div class="col-md-2"><select name="act_priority" class="form-select form-select-sm"><option value="">Keep Priority</option><option value="urgent">Set Urgent</option><option value="high">Set High</option></select></div>
                <div class="col-md-2"><select name="act_assign_role" class="form-select form-select-sm"><option value="">No Assign</option><option value="support_lead">Assign Lead</option><option value="support_agent">Assign Agent</option></select></div>
                <div class="col-md-4"><input type="text" name="cond_keyword" class="form-control form-control-sm" placeholder="Keyword match (optional)"></div>
                <div class="col-md-3"><input type="text" name="act_tag" class="form-control form-control-sm" placeholder="Add tag (optional)"></div>
                <div class="col-md-3 d-flex align-items-center"><label class="form-check small"><input type="checkbox" name="act_notify_superadmin" value="1" class="form-check-input"> Notify Super Admin</label></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Add Rule</button></div>
            </form>
        </div>
        <div class="sd-card p-4 small">@foreach($rules as $r)<div class="py-2 border-bottom"><strong>{{ $r->name }}</strong> Â· Fired {{ $r->times_fired }}x</div>@endforeach</div>
    @else
        @if($staff['is_super_admin'])
        <div class="sd-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Create Support Agent / Lead / Auditor</h2>
            <form method="POST" action="/superadmin/tickets/manage/agents" class="row g-2">
                @csrf
                <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" required placeholder="Full Name"></div>
                <div class="col-md-3"><input type="email" name="email" class="form-control form-control-sm" required placeholder="agent@kartiora.com"></div>
                <div class="col-md-2"><input type="password" name="password" class="form-control form-control-sm" required minlength="6" placeholder="Password"></div>
                <div class="col-md-2"><select name="role" class="form-select form-select-sm"><option value="support_agent">Support Agent</option><option value="support_lead">Support Lead</option><option value="auditor">Read-Only Auditor</option></select></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100 rounded-pill">Add Staff</button></div>
            </form>
        </div>
        <div class="sd-card p-4">
            <h2 class="h6 fw-bold mb-3">Lifecycle, Webhook, Inbound Email &amp; Engineering Adapter Settings</h2>
            <form method="POST" action="/superadmin/tickets/manage/settings" class="row g-3 small">
                @csrf
                <div class="col-md-4"><label class="form-label fw-semibold">Reopen Window (Days)</label><input type="number" name="reopen_window_days" class="form-control form-control-sm" value="{{ $settings['reopen_window_days']['days'] ?? 7 }}"></div>
                <div class="col-md-4"><label class="form-label fw-semibold">Auto-Close Resolved After (Days)</label><input type="number" name="auto_close_days" class="form-control form-control-sm" value="{{ $settings['auto_close_days']['days'] ?? 5 }}"></div>
                <div class="col-md-4"><label class="form-label fw-semibold">Auto-Resolve Pending After (Days)</label><input type="number" name="pending_resolve_days" class="form-control form-control-sm" value="{{ $settings['pending_resolve_days']['days'] ?? 4 }}"></div>
                <div class="col-md-6"><label class="form-check"><input type="checkbox" name="webhook_enabled" value="1" class="form-check-input" {{ !empty($settings['outbound_webhook']['enabled']) ? 'checked' : '' }}> Enable Outbound HMAC Webhooks</label><input type="url" name="webhook_url" class="form-control form-control-sm mt-1" value="{{ $settings['outbound_webhook']['url'] ?? '' }}" placeholder="https://hooks.example.com/kartiora"><input type="text" name="webhook_secret" class="form-control form-control-sm mt-1" value="{{ $settings['outbound_webhook']['secret'] ?? '' }}" placeholder="HMAC signing secret"></div>
                <div class="col-md-6"><label class="form-check"><input type="checkbox" name="inbound_email_enabled" value="1" class="form-check-input" {{ !empty($settings['inbound_email']['enabled']) ? 'checked' : '' }}> Enable Inbound Email-to-Ticket Webhook</label><input type="text" name="inbound_email_secret" class="form-control form-control-sm mt-1" value="{{ $settings['inbound_email']['webhook_secret'] ?? '' }}" placeholder="Inbound webhook secret"></div>
                <div class="col-12"><button class="btn btn-sm btn-success rounded-pill px-4 fw-semibold">Save Settings</button></div>
            </form>
        </div>
        @endif
    @endif
</main>
</body>
</html>
