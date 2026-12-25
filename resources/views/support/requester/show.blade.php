<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $ticket->ticket_number }} â€” {{ $req['brand_title'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', -apple-system, sans-serif; }
        .sup-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .msg-bubble { border-radius: 14px; padding: 14px 16px; }
        .msg-requester { background: #EEF4FF; border: 1px solid #C7DAFF; }
        .msg-staff { background: #FFFFFF; border: 1px solid #E2E8F0; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $req['base_path'] }}" class="btn btn-sm btn-light border rounded-pill">â† My Tickets</a>
            <span class="font-monospace fw-bold text-primary">{{ $ticket->ticket_number }}</span>
            <span class="badge rounded-pill bg-primary">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
        </div>
        <div class="d-flex gap-2">
            @if(!in_array($ticket->status, ['resolved', 'closed'], true))
                <form method="POST" action="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/close" class="d-inline">
                    @csrf
                    <input type="hidden" name="solved" value="1">
                    <button class="btn btn-sm btn-success rounded-pill fw-semibold"><i class="bi bi-check2-circle me-1"></i>This Solved My Problem</button>
                </form>
                <form method="POST" action="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/close" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary rounded-pill">Close Ticket</button>
                </form>
            @elseif($canReopen)
                <form method="POST" action="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/reopen" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-warning rounded-pill fw-semibold"><i class="bi bi-arrow-counterclockwise me-1"></i>Reopen Ticket</button>
                </form>
            @endif
        </div>
    </div>
</header>

<main class="container py-4">
    @if(session('support_flash'))
        <div class="alert alert-{{ session('support_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="sup-card p-4 mb-3">
                <h1 class="h5 fw-bold mb-1">{{ $ticket->subject }}</h1>
                <div class="small text-muted mb-3">
                    Opened {{ $ticket->created_at->format('M j, Y Â· H:i') }} Â· Type: <strong>{{ ucfirst($ticket->type) }}</strong> Â· Priority: <strong>{{ ucfirst($ticket->priority) }}</strong>
                    @if($ticket->bug_severity) Â· Severity: <strong>{{ strtoupper($ticket->bug_severity) }}</strong>@endif
                </div>

                @if($ticket->type === 'bug' && ($ticket->affected_url || $ticket->steps_to_reproduce))
                    <div class="p-3 rounded-4 bg-light border small mb-3">
                        @if($ticket->affected_url)<div><strong>Affected URL:</strong> <code>{{ $ticket->affected_url }}</code></div>@endif
                        @if($ticket->steps_to_reproduce)<div class="mt-1"><strong>Steps:</strong> {{ $ticket->steps_to_reproduce }}</div>@endif
                        @if($ticket->expected_result)<div class="mt-1"><strong>Expected:</strong> {{ $ticket->expected_result }}</div>@endif
                        @if($ticket->actual_result)<div class="mt-1"><strong>Actual:</strong> {{ $ticket->actual_result }}</div>@endif
                    </div>
                @endif

                <div class="d-flex flex-column gap-3 mb-4">
                    @foreach($messages as $m)
                        <div class="msg-bubble {{ $m->sender_type === 'requester' ? 'msg-requester' : 'msg-staff' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <strong class="text-dark">
                                    {{ $m->sender_name }}
                                    @if($m->sender_type !== 'requester')
                                        <span class="badge bg-primary-subtle text-primary ms-1">Support Team</span>
                                    @endif
                                </strong>
                                <span class="text-muted">{{ $m->created_at->format('M j, H:i') }}</span>
                            </div>
                            <div class="small">{!! \App\Services\Support\SupportMarkdownService::toSafeHtml($m->body) !!}</div>
                        </div>
                    @endforeach
                </div>

                @if($attachments->isNotEmpty())
                    <div class="mb-4">
                        <div class="small fw-bold mb-2"><i class="bi bi-paperclip me-1"></i>Attachments</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($attachments as $att)
                                <a href="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/attachments/{{ $att->id }}" class="btn btn-sm btn-light border rounded-pill">
                                    <i class="bi bi-download me-1"></i>{{ $att->original_name }} ({{ round($att->size_bytes / 1024) }} KB)
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- CSAT Survey when Resolved / Closed -->
                @if(in_array($ticket->status, ['resolved', 'closed'], true))
                    <div class="p-3 rounded-4 border mb-4" style="background:#F0FDF4;border-color:#BBF7D0 !important;">
                        <div class="fw-bold small mb-2"><i class="bi bi-emoji-smile text-success me-1"></i>How was our support on this ticket?</div>
                        @if($csat)
                            <div class="small text-success fw-semibold">
                                Thank you! You rated this ticket: <strong>{{ $csat->rating === 'up' ? 'ðŸ‘ Helpful' : 'ðŸ‘Ž Needs Improvement' }}</strong>
                                @if($csat->comment) â€” "{{ $csat->comment }}"@endif
                            </div>
                        @else
                            <form method="POST" action="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/csat" class="row g-2 align-items-center">
                                @csrf
                                <div class="col-auto">
                                    <div class="btn-group" role="group">
                                        <input type="radio" class="btn-check" name="rating" id="csatUp" value="up" checked>
                                        <label class="btn btn-sm btn-outline-success" for="csatUp">ðŸ‘ Good</label>
                                        <input type="radio" class="btn-check" name="rating" id="csatDown" value="down">
                                        <label class="btn btn-sm btn-outline-danger" for="csatDown">ðŸ‘Ž Poor</label>
                                    </div>
                                </div>
                                <div class="col">
                                    <input type="text" name="comment" class="form-control form-control-sm" placeholder="Optional feedback commentâ€¦">
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Submit</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif

                <!-- Reply Form -->
                @if($ticket->status !== 'closed')
                    <form method="POST" action="{{ $req['base_path'] }}/tickets/{{ $ticket->public_uid }}/reply" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small fw-semibold">Add a Reply</label>
                        <textarea name="body" rows="3" class="form-control mb-2" required placeholder="Type your replyâ€¦"></textarea>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <input type="file" name="attachments[]" multiple class="form-control form-control-sm" style="max-width:300px;" accept=".png,.jpg,.jpeg,.webp,.gif,.pdf,.txt,.log,.csv,.mp4,.webm">
                            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold"><i class="bi bi-send me-1"></i>Send Reply</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-3">
            <div class="sup-card p-3 small">
                <div class="fw-bold mb-2">Ticket Details</div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Ticket #</span><strong class="font-monospace">{{ $ticket->ticket_number }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Status</span><strong>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</strong></div>
                <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Priority</span><strong>{{ ucfirst($ticket->priority) }}</strong></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">SLA Status</span><span class="badge {{ $slaStatus['badge'] }}">{{ $slaStatus['label'] }}</span></div>
            </div>

            @if($suggestedArticles->isNotEmpty())
                <div class="sup-card p-3 small">
                    <div class="fw-bold mb-2"><i class="bi bi-book text-primary me-1"></i>Related Help Articles</div>
                    @foreach($suggestedArticles as $art)
                        <a href="{{ $req['base_path'] }}/kb/{{ $art->slug }}" class="d-block text-decoration-none py-1 text-dark">{{ $art->title }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</main>
</body>
</html>
