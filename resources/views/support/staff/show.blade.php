<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $ticket->ticket_number }} â€” Kartiora Support Desk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .sd-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .msg-pub { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; padding: 14px 16px; }
        .msg-req { background: #EEF4FF; border: 1px solid #C7DAFF; border-radius: 14px; padding: 14px 16px; }
        .msg-note { background: #FFFBEB; border: 1.5px dashed #F59E0B; border-radius: 14px; padding: 14px 16px; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/superadmin/tickets" class="btn btn-sm btn-light border rounded-pill">â† Inbox</a>
            <span class="font-monospace fw-bold text-primary">{{ $ticket->ticket_number }}</span>
            <span class="badge rounded-pill {{ $ticket->requester_group === 'partner' ? 'bg-info text-dark' : 'bg-light text-dark border' }}">
                {{ $ticket->requester_group === 'partner' ? 'Channel Partner' : 'Seller' }}
            </span>
            <span class="badge rounded-pill {{ $slaStatus['badge'] }}">{{ $slaStatus['label'] }}</span>
        </div>
        <div id="collisionBanner" class="d-none badge bg-warning text-dark px-3 py-2 rounded-pill"></div>
    </div>
</header>

<main class="container-fluid py-3 px-3 px-lg-4">
    @if(session('support_flash'))
        <div class="alert alert-{{ session('support_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif

    <div class="row g-3">
        <!-- Left: Conversation & Composer -->
        <div class="col-lg-8">
            <div class="sd-card p-4 mb-3">
                <h1 class="h5 fw-bold mb-1">{{ $ticket->subject }}</h1>
                <div class="small text-muted mb-3">
                    Opened {{ $ticket->created_at->format('M j, Y H:i') }} by <strong>{{ $ticket->requester_name }}</strong> ({{ $ticket->requester_email }}) Â· Type: <strong>{{ ucfirst($ticket->type) }}</strong>
                    @if($ticket->engineering_issue_ref)
                        Â· <span class="badge bg-dark">Engineering: {{ $ticket->engineering_issue_ref }} ({{ $ticket->engineering_issue_status }})</span>
                    @endif
                </div>

                @if($ticket->type === 'bug' && ($ticket->affected_url || $ticket->steps_to_reproduce))
                    <div class="p-3 rounded-4 bg-light border small mb-3">
                        <div class="fw-bold text-danger mb-1"><i class="bi bi-bug-fill me-1"></i>Bug Report Details (Severity: {{ strtoupper($ticket->bug_severity ?? 'N/A') }}, Frequency: {{ $ticket->frequency ?? 'N/A' }})</div>
                        @if($ticket->affected_url)<div><strong>URL:</strong> <code>{{ $ticket->affected_url }}</code></div>@endif
                        @if($ticket->steps_to_reproduce)<div><strong>Steps:</strong> {{ $ticket->steps_to_reproduce }}</div>@endif
                        @if($ticket->expected_result)<div><strong>Expected:</strong> {{ $ticket->expected_result }}</div>@endif
                        @if($ticket->actual_result)<div><strong>Actual:</strong> {{ $ticket->actual_result }}</div>@endif
                    </div>
                @endif

                <div class="d-flex flex-column gap-3 mb-4">
                    @foreach($messages as $m)
                        <div class="{{ $m->is_internal_note ? 'msg-note' : ($m->sender_type === 'requester' ? 'msg-req' : 'msg-pub') }}">
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <div>
                                    <strong>{{ $m->sender_name }}</strong>
                                    @if($m->is_internal_note)
                                        <span class="badge bg-warning text-dark ms-1"><i class="bi bi-lock-fill me-1"></i>Internal Note (Private)</span>
                                    @elseif($m->sender_type !== 'requester')
                                        <span class="badge bg-primary-subtle text-primary ms-1">Staff Reply</span>
                                    @endif
                                    <span class="text-muted ms-1">via {{ $m->channel }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-muted">{{ $m->created_at->format('M j, H:i') }}</span>
                                    @if($staff['can_edit'] && !$m->is_internal_note)
                                        <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/split/{{ $m->id }}" class="d-inline" onsubmit="return confirm('Split this message into a new linked ticket?')">
                                            @csrf
                                            <button class="btn btn-link btn-sm p-0 text-muted text-decoration-none" title="Split into new ticket"><i class="bi bi-scissors"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <div class="small">{!! \App\Services\Support\SupportMarkdownService::toSafeHtml($m->body) !!}</div>
                        </div>
                    @endforeach
                </div>

                @if($attachments->isNotEmpty())
                    <div class="mb-4">
                        <div class="small fw-bold mb-2"><i class="bi bi-paperclip me-1"></i>Attachments ({{ $attachments->count() }})</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($attachments as $att)
                                <a href="/superadmin/tickets/{{ $ticket->public_uid }}/attachments/{{ $att->id }}" class="btn btn-sm btn-light border rounded-pill">
                                    <i class="bi bi-download me-1"></i>{{ $att->original_name }} ({{ round($att->size_bytes / 1024) }} KB)
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($staff['can_edit'])
                <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/reply" enctype="multipart/form-data" class="border-top pt-3">
                    @csrf
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="is_internal_note" id="modePublic" value="0" checked>
                            <label class="btn btn-outline-primary" for="modePublic"><i class="bi bi-reply me-1"></i>Public Reply</label>
                            <input type="radio" class="btn-check" name="is_internal_note" id="modeInternal" value="1">
                            <label class="btn btn-outline-warning text-dark" for="modeInternal"><i class="bi bi-lock me-1"></i>Internal Note (@mention)</label>
                        </div>

                        <select id="macroSelect" class="form-select form-select-sm" style="max-width:260px;">
                            <option value="">Insert Canned Response / Macroâ€¦</option>
                            @foreach($macros as $mac)
                                <option value="{{ $mac->id }}"
                                        data-body="{{ e($mac->body) }}"
                                        data-status="{{ $mac->actions['set_status'] ?? '' }}"
                                        data-tag="{{ $mac->actions['add_tag'] ?? '' }}">
                                    {{ $mac->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <textarea name="body" id="replyBody" rows="4" class="form-control mb-2" required placeholder="Write a public reply or internal note (use @name to mention a teammate)â€¦"></textarea>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <input type="file" name="attachments[]" multiple class="form-control form-control-sm" style="max-width:240px;">
                            <select name="set_status" id="macroSetStatus" class="form-select form-select-sm" style="width:auto;">
                                <option value="">Keep current status</option>
                                <option value="pending">Set Pending (Waiting on Requester)</option>
                                <option value="in_progress">Set In Progress</option>
                                <option value="resolved">Set Resolved</option>
                            </select>
                            <input type="hidden" name="add_tag" id="macroAddTag" value="">
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-send-fill me-1"></i>Send</button>
                    </div>
                </form>
                @endif
            </div>

            <!-- Activity Timeline -->
            <div class="sd-card p-3">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-clock-history me-1 text-primary"></i>Activity Timeline</h2>
                <div class="small" style="max-height:240px;overflow-y:auto;">
                    @foreach($events as $ev)
                        <div class="py-1 border-bottom d-flex justify-content-between gap-2">
                            <span><strong>{{ $ev->actor_name }}</strong> Â· {{ str_replace('_', ' ', $ev->event_type) }} @if($ev->old_value)<span class="text-muted">{{ $ev->old_value }} â†’</span>@endif <strong>{{ $ev->new_value }}</strong></span>
                            <span class="text-muted text-nowrap">{{ $ev->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Requester Profile, Properties, Escalation, Technical Context -->
        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="sd-card p-3 small">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-person-badge me-1 text-primary"></i>Requester Profile</h2>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Name</span><strong>{{ $ticket->requester_name }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Email</span><span>{{ $ticket->requester_email }}</span></div>
                @if($ticket->requester_group === 'seller')
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Store</span><strong>{{ $profile['store_name'] }}</strong></div>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Plan</span><span class="badge bg-light text-dark border">{{ ucfirst($profile['plan_tier']) }}</span></div>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Total Orders</span><strong>{{ $profile['orders_count'] }}</strong></div>
                @else
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Partner Code</span><strong class="font-monospace">{{ $profile['partner_code'] }}</strong></div>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Tier</span><strong>{{ $profile['tier_name'] }}</strong></div>
                    <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Upline</span><span>{{ $profile['parent_label'] }}</span></div>
                @endif
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Total Past Tickets</span><strong>{{ $profile['past_tickets'] }}</strong></div>
            </div>

            @if($staff['can_edit'])
            <div class="sd-card p-3 small">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-sliders me-1 text-primary"></i>Ticket Properties</h2>
                <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/meta" class="d-flex flex-column gap-2">
                    @csrf
                    <div>
                        <label class="form-label mb-1 fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            @foreach(\App\Services\Support\TicketStateMachine::STATUSES as $st)
                                <option value="{{ $st }}" {{ $ticket->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label mb-1 fw-semibold">Priority</label>
                            <select name="priority" class="form-select form-select-sm">
                                @foreach(['low','normal','high','urgent'] as $pr)
                                    <option value="{{ $pr }}" {{ $ticket->priority === $pr ? 'selected' : '' }}>{{ ucfirst($pr) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label mb-1 fw-semibold">Bug Severity</label>
                            <select name="bug_severity" class="form-select form-select-sm">
                                <option value="">None</option>
                                @foreach(['s1','s2','s3','s4'] as $sv)
                                    <option value="{{ $sv }}" {{ $ticket->bug_severity === $sv ? 'selected' : '' }}>{{ strtoupper($sv) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label mb-1 fw-semibold">Assignee</label>
                        <select name="assigned_agent_id" class="form-select form-select-sm">
                            <option value="">Unassigned</option>
                            @foreach($agents as $ag)
                                <option value="{{ $ag->id }}" {{ (int) $ticket->assigned_agent_id === (int) $ag->id ? 'selected' : '' }}>{{ $ag->name }} ({{ $ag->availability }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label mb-1 fw-semibold">Private Tags (comma-separated)</label>
                        <input type="text" name="tags_csv" class="form-control form-control-sm" value="{{ implode(', ', (array) ($ticket->tags ?? [])) }}">
                    </div>
                    <div>
                        <label class="form-label mb-1 fw-semibold">Linked Known Issue</label>
                        <select name="known_issue_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach($knownIssues as $ki)
                                <option value="{{ $ki->id }}" {{ (int) $ticket->known_issue_id === (int) $ki->id ? 'selected' : '' }}>{{ $ki->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill fw-semibold mt-1">Save Properties</button>
                </form>
            </div>

            <div class="sd-card p-3 small">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-wrench-adjustable me-1 text-danger"></i>Engineering Escalation &amp; Links</h2>
                <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/escalate" class="mb-3">
                    @csrf
                    <input type="text" name="summary" class="form-control form-control-sm mb-2" placeholder="Optional engineering summaryâ€¦">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100 rounded-pill fw-semibold">
                        <i class="bi bi-bug me-1"></i>Create Engineering Issue
                    </button>
                </form>

                <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/merge" class="input-group input-group-sm mb-2">
                    @csrf
                    <input type="text" name="target_ticket_number" class="form-control" placeholder="Merge into KT-000001">
                    <button class="btn btn-outline-secondary" type="submit">Merge</button>
                </form>

                <form method="POST" action="/superadmin/tickets/{{ $ticket->public_uid }}/link" class="row g-1">
                    @csrf
                    <div class="col-6"><input type="text" name="related_ticket_number" class="form-control form-control-sm" placeholder="Link KT-..."></div>
                    <div class="col-4">
                        <select name="link_type" class="form-select form-select-sm">
                            <option value="related_to">Related</option>
                            <option value="caused_by">Caused by</option>
                            <option value="parent">Parent</option>
                            <option value="child">Child</option>
                        </select>
                    </div>
                    <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100">Link</button></div>
                </form>

                @if($linkedTickets->isNotEmpty())
                    <div class="mt-2 pt-2 border-top">
                        @foreach($linkedTickets as $lt)
                            <div><span class="badge bg-light text-dark border me-1">{{ $lt->link_type }}</span><a href="/superadmin/tickets/{{ $lt->public_uid }}">{{ $lt->ticket_number }}</a> â€” {{ \Illuminate\Support\Str::limit($lt->subject, 30) }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
            @endif

            @if(!empty($ticket->technical_context))
                <div class="sd-card p-3 small">
                    <h2 class="h6 fw-bold mb-2"><i class="bi bi-cpu me-1 text-primary"></i>Captured Technical Context</h2>
                    <pre class="bg-light border rounded-3 p-2 mb-0" style="max-height:180px;overflow:auto;font-size:0.72rem;">{{ json_encode($ticket->technical_context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            @endif
        </div>
    </div>
</main>

<script>
// Macro variable interpolation & multi-step prefill
const macroVars = {
    '@{{requester_name}}': @json($ticket->requester_name),
    '@{{ticket_number}}': @json($ticket->ticket_number),
    '@{{store_name}}': @json($profile['store_name'] ?? $profile['business'] ?? '')
};
document.getElementById('macroSelect')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (!opt || !opt.value) return;
    let body = opt.dataset.body || '';
    Object.keys(macroVars).forEach(k => { body = body.split(k).join(macroVars[k]); });
    const ta = document.getElementById('replyBody');
    ta.value = (ta.value ? ta.value + "\n\n" : "") + body;
    if (opt.dataset.status) document.getElementById('macroSetStatus').value = opt.dataset.status;
    if (opt.dataset.tag) document.getElementById('macroAddTag').value = opt.dataset.tag;
});

// Collision detection heartbeat
let isTyping = false;
document.getElementById('replyBody')?.addEventListener('input', () => { isTyping = true; });
async function pingPresence() {
    try {
        const res = await fetch('/superadmin/tickets/{{ $ticket->public_uid }}/presence', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ is_typing: isTyping })
        });
        const data = await res.json();
        isTyping = false;
        const banner = document.getElementById('collisionBanner');
        if (data.others && data.others.length) {
            banner.textContent = data.others.map(o => o.viewer_name + (o.is_typing ? ' is typingâ€¦' : ' is viewing')).join(', ');
            banner.classList.remove('d-none');
        } else {
            banner.classList.add('d-none');
        }
    } catch (e) {}
}
setInterval(pingPresence, 15000);
</script>
</body>
</html>
