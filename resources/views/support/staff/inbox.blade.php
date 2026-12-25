<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Support Desk Inbox — Kartiora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .sd-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .sd-view-link { display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; border-radius: 10px; text-decoration: none; color: #334155; font-weight: 600; font-size: 0.85rem; }
        .sd-view-link:hover, .sd-view-link.active { background: #EEF4FF; color: #003B95; }
    </style>
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if($staff['is_super_admin'])
                <a href="/superadmin/overview" class="btn btn-sm btn-light border rounded-pill">← Super Admin</a>
            @endif
            <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:24px;">
            <span class="fw-bold">Support Desk</span>
            <span class="badge rounded-pill bg-primary-subtle text-primary">{{ ucfirst(str_replace('_', ' ', $staff['role'])) }}</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/superadmin/tickets" class="btn btn-sm btn-primary rounded-pill fw-semibold"><i class="bi bi-inbox me-1"></i>Inbox</a>
            <a href="/superadmin/tickets/reports" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold"><i class="bi bi-bar-chart me-1"></i>Reports</a>
            @if($staff['can_manage'])
                <a href="/superadmin/tickets/manage" class="btn btn-sm btn-outline-dark rounded-pill fw-semibold"><i class="bi bi-sliders me-1"></i>KB, Macros &amp; Rules</a>
            @endif
            <a href="/superadmin/tickets/export-csv" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-download me-1"></i>CSV</a>
            @if($staff['type'] === 'agent')
                <a href="/support-staff/logout" class="btn btn-sm btn-outline-danger rounded-pill">Sign Out</a>
            @endif
        </div>
    </div>
</header>

<main class="container-fluid py-3 px-3 px-lg-4">
    @if(session('support_flash'))
        <div class="alert alert-{{ session('support_flash.type', 'info') }} rounded-4 border-0 shadow-sm small fw-semibold">{{ session('support_flash.msg') }}</div>
    @endif

    <div class="row g-3">
        <!-- Saved Views Sidebar -->
        <div class="col-lg-2">
            <div class="sd-card p-3">
                <div class="small text-uppercase fw-bold text-muted mb-2" style="font-size:0.7rem;">Saved Views</div>
                <div class="d-flex flex-column gap-1 sd-views-nav">
                    <a href="/superadmin/tickets?view=all" class="sd-view-link {{ $view === 'all' ? 'active' : '' }}"><span>All Tickets</span><span class="badge bg-light text-dark border">{{ $counts['all'] }}</span></a>
                    <a href="/superadmin/tickets?view=unassigned" class="sd-view-link {{ $view === 'unassigned' ? 'active' : '' }}"><span>Unassigned</span><span class="badge bg-warning text-dark">{{ $counts['unassigned'] }}</span></a>
                    @if($staff['type'] === 'agent')
                        <a href="/superadmin/tickets?view=mine" class="sd-view-link {{ $view === 'mine' ? 'active' : '' }}"><span>My Tickets</span></a>
                    @endif
                    <a href="/superadmin/tickets?view=waiting_on_me" class="sd-view-link {{ $view === 'waiting_on_me' ? 'active' : '' }}"><span>Waiting on Staff</span><span class="badge bg-primary">{{ $counts['waiting_on_me'] }}</span></a>
                    <a href="/superadmin/tickets?view=sla_breached" class="sd-view-link {{ $view === 'sla_breached' ? 'active' : '' }}"><span>SLA Breached</span><span class="badge bg-danger">{{ $counts['sla_breached'] }}</span></a>
                    <a href="/superadmin/tickets?view=bugs" class="sd-view-link {{ $view === 'bugs' ? 'active' : '' }}"><span>Bug Reports</span><span class="badge bg-danger-subtle text-danger">{{ $counts['bugs'] }}</span></a>
                    <hr class="my-1">
                    <a href="/superadmin/tickets?view=sellers" class="sd-view-link {{ $view === 'sellers' ? 'active' : '' }}"><span>Sellers</span><span class="badge bg-light text-dark border">{{ $counts['sellers'] }}</span></a>
                    <a href="/superadmin/tickets?view=partners" class="sd-view-link {{ $view === 'partners' ? 'active' : '' }}"><span>Channel Partners</span><span class="badge bg-light text-dark border">{{ $counts['partners'] }}</span></a>
                </div>
            </div>
        </div>

        <!-- Unified Inbox Table -->
        <div class="col-lg-10">
            <div class="sd-card p-3 mb-3">
                <form method="GET" action="/superadmin/tickets" class="row g-2 align-items-center">
                    <input type="hidden" name="view" value="{{ $view }}">
                    <div class="col-md-3">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm rounded-pill" placeholder="Search KT-#, subject, text, email…">
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            @foreach(\App\Services\Support\TicketStateMachine::STATUSES as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="priority" class="form-select form-select-sm">
                            <option value="">All Priority</option>
                            @foreach(['urgent','high','normal','low'] as $pr)
                                <option value="{{ $pr }}" {{ request('priority') === $pr ? 'selected' : '' }}>{{ ucfirst($pr) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="requester_group" class="form-select form-select-sm">
                            <option value="">All Groups</option>
                            <option value="seller" {{ request('requester_group') === 'seller' ? 'selected' : '' }}>Sellers</option>
                            <option value="partner" {{ request('requester_group') === 'partner' ? 'selected' : '' }}>Channel Partners</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="assignee_id" class="form-select form-select-sm">
                            <option value="">All Assignees</option>
                            @foreach($agents as $ag)
                                <option value="{{ $ag->id }}" {{ (string) request('assignee_id') === (string) $ag->id ? 'selected' : '' }}>{{ $ag->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-sm btn-primary w-100 rounded-pill">Filter</button>
                    </div>
                </form>
            </div>

            <form method="POST" action="/superadmin/tickets/bulk">
                @csrf
                <div class="sd-card p-3">
                    @if($staff['can_edit'])
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 pb-2 border-bottom small">
                        <span class="fw-semibold text-muted">Bulk Actions:</span>
                        <select name="bulk_action" class="form-select form-select-sm" style="width:auto;">
                            <option value="">Choose action…</option>
                            <option value="assign">Assign Agent</option>
                            <option value="status">Change Status</option>
                            <option value="priority">Change Priority</option>
                            <option value="tag">Add Tag</option>
                            <option value="close">Close Selected</option>
                        </select>
                        <select name="bulk_agent_id" class="form-select form-select-sm" style="width:auto;">
                            <option value="">Agent…</option>
                            @foreach($agents as $ag)<option value="{{ $ag->id }}">{{ $ag->name }}</option>@endforeach
                        </select>
                        <select name="bulk_status" class="form-select form-select-sm" style="width:auto;">
                            <option value="">Status…</option>
                            @foreach(\App\Services\Support\TicketStateMachine::STATUSES as $st)<option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>@endforeach
                        </select>
                        <select name="bulk_priority" class="form-select form-select-sm" style="width:auto;">
                            <option value="">Priority…</option>
                            @foreach(['urgent','high','normal','low'] as $pr)<option value="{{ $pr }}">{{ ucfirst($pr) }}</option>@endforeach
                        </select>
                        <input type="text" name="bulk_tag" class="form-control form-control-sm" style="width:120px;" placeholder="Tag name">
                        <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3">Apply</button>
                    </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.tk-chk').forEach(c => c.checked = this.checked)"></th>
                                    <th>Ticket #</th>
                                    <th>Subject &amp; Requester</th>
                                    <th>Group</th>
                                    <th>Priority / Sev</th>
                                    <th>Status</th>
                                    <th>SLA</th>
                                    <th>Assignee</th>
                                    <th>Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tickets as $t)
                                    @php $sla = \App\Services\Support\SupportSlaService::getSlaStatus($t); @endphp
                                    <tr>
                                        <td><input type="checkbox" name="ticket_ids[]" value="{{ $t->id }}" class="tk-chk"></td>
                                        <td class="font-monospace fw-bold text-nowrap">
                                            <a href="/superadmin/tickets/{{ $t->public_uid }}" class="text-decoration-none">
                                                @if($t->staff_unread)<span class="badge bg-warning rounded-circle p-1 me-1"> </span>@endif
                                                {{ $t->ticket_number }}
                                            </a>
                                        </td>
                                        <td>
                                            <a href="/superadmin/tickets/{{ $t->public_uid }}" class="fw-semibold text-dark text-decoration-none d-block">{{ $t->subject }}</a>
                                            <span class="text-muted" style="font-size:0.74rem;">{{ $t->requester_name }} ({{ $t->requester_email }}) · {{ ucfirst($t->type) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill {{ $t->requester_group === 'partner' ? 'bg-info text-dark' : 'bg-light text-dark border' }}">
                                                {{ $t->requester_group === 'partner' ? 'Channel Partner' : 'Seller' }}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge bg-{{ $t->priority === 'urgent' ? 'danger' : ($t->priority === 'high' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($t->priority) }}</span>
                                            @if($t->bug_severity)<span class="badge bg-dark ms-1">{{ strtoupper($t->bug_severity) }}</span>@endif
                                        </td>
                                        <td><span class="badge rounded-pill bg-primary-subtle text-primary">{{ ucfirst(str_replace('_', ' ', $t->status)) }}</span></td>
                                        <td><span class="badge rounded-pill {{ $sla['badge'] }}">{{ $sla['label'] }}</span></td>
                                        <td class="text-muted">{{ $t->assignee?->name ?? 'Unassigned' }}</td>
                                        <td class="text-muted text-nowrap">{{ $t->updated_at->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted py-5">No tickets match the current view and filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $tickets->links() }}</div>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
