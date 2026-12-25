<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>{{ $req['brand_title'] }} â€” Help &amp; Tickets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', -apple-system, sans-serif; }
        .sup-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .sup-unread-dot { width: 8px; height: 8px; border-radius: 50%; background: #FF7A00; display: inline-block; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ $req['back_url'] }}" class="btn btn-sm btn-light border rounded-pill">â† {{ $req['back_label'] }}</a>
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:24px;width:auto;">
            <span class="fw-bold">{{ $req['brand_title'] }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $req['base_path'] }}/kb" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-book me-1"></i>Help Center</a>
            <div class="dropdown">
                <button class="btn btn-sm btn-light border rounded-pill position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    @if($unreadNotifs > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">{{ $unreadNotifs }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-3 shadow border-0 rounded-4" style="width:320px;max-height:380px;overflow-y:auto;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small">Notifications</strong>
                        <form method="POST" action="{{ $req['base_path'] }}/notifications/read">@csrf<button class="btn btn-link btn-sm p-0 text-decoration-none">Mark all read</button></form>
                    </div>
                    @forelse($notifications as $n)
                        <a href="{{ $n->url ?: '#' }}" class="d-block text-decoration-none p-2 rounded-3 mb-1 {{ $n->read_at ? 'text-muted' : 'bg-light text-dark fw-semibold' }}" style="font-size:0.78rem;">
                            <div>{{ $n->title }}</div>
                            <div class="text-muted" style="font-size:0.7rem;">{{ $n->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <div class="text-muted small text-center py-2">No notifications yet.</div>
                    @endforelse
                    <hr class="my-2">
                    <form method="POST" action="{{ $req['base_path'] }}/preferences" class="small">
                        @csrf
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="email_enabled" value="1" id="prefEmail" {{ !$pref || $pref->email_enabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="prefEmail">Email alerts</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="in_app_enabled" value="1" id="prefApp" {{ !$pref || $pref->in_app_enabled ? 'checked' : '' }}>
                            <label class="form-check-label" for="prefApp">In-app notifications</label>
                        </div>
                        <button type="submit" class="btn btn-xs btn-outline-primary rounded-pill py-0 px-2" style="font-size:0.72rem;">Save Preferences</button>
                    </form>
                </div>
            </div>
            <a href="{{ $req['base_path'] }}/new?type=bug" class="btn btn-sm btn-outline-danger rounded-pill fw-semibold"><i class="bi bi-bug me-1"></i>Report Bug</a>
            <a href="{{ $req['base_path'] }}/new" class="btn btn-sm btn-primary rounded-pill fw-semibold"><i class="bi bi-plus-lg me-1"></i>New Ticket</a>
        </div>
    </div>
</header>

<main class="container py-4">
    @if(session('support_flash'))
        <div class="alert alert-{{ session('support_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif

    <!-- Active Status / Announcement Banners -->
    @foreach($announcements as $ann)
        @php $cls = $ann->severity === 'critical' ? 'alert-danger' : ($ann->severity === 'warning' ? 'alert-warning' : 'alert-info'); @endphp
        <div class="alert {{ $cls }} rounded-4 border-0 shadow-sm d-flex align-items-start gap-2 mb-3">
            <i class="bi bi-megaphone-fill mt-1"></i>
            <div>
                <div class="fw-bold">{{ $ann->title }}</div>
                <div class="small">{{ $ann->body }}</div>
            </div>
        </div>
    @endforeach

    <!-- Knowledge Base Quick Search -->
    <div class="sup-card p-4 mb-4" style="background:linear-gradient(135deg,#003B95,#1E3A8A);color:#fff;">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <h1 class="h4 fw-bold mb-1">How can we help you today?</h1>
                <p class="small opacity-75 mb-3">Search our self-service guides before opening a ticket, or track your active requests below.</p>
                <form method="GET" action="{{ $req['base_path'] }}/kb" class="input-group">
                    <input type="search" name="q" class="form-control border-0 rounded-start-pill ps-3" placeholder="Search help articles (e.g. domain setup, invoices, orders)â€¦">
                    <button class="btn btn-warning fw-bold rounded-end-pill px-4" type="submit">Search</button>
                </form>
            </div>
            <div class="col-lg-5 text-lg-end">
                <a href="{{ $req['base_path'] }}/new" class="btn btn-light fw-bold rounded-pill px-4 me-2"><i class="bi bi-ticket-detailed me-1"></i>Submit Ticket</a>
                <a href="{{ $req['base_path'] }}/new?type=bug" class="btn btn-outline-light fw-semibold rounded-pill px-3"><i class="bi bi-bug me-1"></i>Report a Bug</a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- My Tickets List -->
        <div class="col-lg-8">
            <div class="sup-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-inbox me-2 text-primary"></i>My Support Tickets</h2>
                    <form method="GET" class="d-flex gap-2">
                        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm rounded-pill" placeholder="Search ticket # or subjectâ€¦">
                        <select name="status" class="form-select form-select-sm rounded-pill" onchange="this.form.submit()">
                            <option value="all">All Status</option>
                            @foreach(['new','open','in_progress','pending','on_hold','resolved','reopened','closed'] as $st)
                                <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle small mb-0">
                        <thead>
                            <tr><th>Ticket #</th><th>Subject</th><th>Status</th><th>Priority</th><th>Updated</th></tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $t)
                                @php
                                    $stCls = match($t->status) {
                                        'resolved' => 'bg-success',
                                        'closed'   => 'bg-secondary',
                                        'pending'  => 'bg-warning text-dark',
                                        'reopened' => 'bg-danger',
                                        default    => 'bg-primary',
                                    };
                                    $prCls = match($t->priority) {
                                        'urgent' => 'bg-danger',
                                        'high'   => 'bg-warning text-dark',
                                        'low'    => 'bg-light text-dark border',
                                        default  => 'bg-info text-dark',
                                    };
                                @endphp
                                <tr style="cursor:pointer;" onclick="window.location='{{ $req['base_path'] }}/tickets/{{ $t->public_uid }}'">
                                    <td class="font-monospace fw-bold text-primary text-nowrap">
                                        @if($t->requester_unread)<span class="sup-unread-dot me-1" title="Unread reply"></span>@endif
                                        {{ $t->ticket_number }}
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $t->subject }}</div>
                                        <div class="text-muted" style="font-size:0.72rem;">{{ ucfirst($t->type) }}</div>
                                    </td>
                                    <td><span class="badge rounded-pill {{ $stCls }}">{{ ucfirst(str_replace('_', ' ', $t->status)) }}</span></td>
                                    <td><span class="badge rounded-pill {{ $prCls }}">{{ ucfirst($t->priority) }}</span></td>
                                    <td class="text-muted text-nowrap">{{ $t->updated_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">You haven't raised any tickets yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $tickets->links() }}</div>
            </div>
        </div>

        <!-- Right Column: Known Issues & Popular Articles -->
        <div class="col-lg-4 d-flex flex-column gap-3">
            @if($knownIssues->isNotEmpty())
                <div class="sup-card p-3">
                    <h3 class="h6 fw-bold mb-2"><i class="bi bi-exclamation-diamond text-warning me-2"></i>Known Issues</h3>
                    @foreach($knownIssues as $ki)
                        <div class="p-2 rounded-3 bg-light border mb-2 small">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <strong class="text-dark">{{ $ki->title }}</strong>
                                <span class="badge bg-warning text-dark">{{ ucfirst($ki->status) }}</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size:0.76rem;">{{ \Illuminate\Support\Str::limit($ki->description, 110) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="sup-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0"><i class="bi bi-journal-bookmark text-primary me-2"></i>Popular Help Articles</h3>
                    <a href="{{ $req['base_path'] }}/kb" class="small text-decoration-none">View all</a>
                </div>
                @forelse($kbArticles as $art)
                    <a href="{{ $req['base_path'] }}/kb/{{ $art->slug }}" class="d-block text-decoration-none py-2 border-bottom text-dark small fw-semibold">
                        <i class="bi bi-file-text text-muted me-1"></i>{{ $art->title }}
                    </a>
                @empty
                    <div class="text-muted small py-2">Help articles coming soon.</div>
                @endforelse
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
