<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Support Reports &amp; SLA Analytics â€” Kartiora</title>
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
            <span class="fw-bold">Support Reports &amp; SLA Analytics</span>
        </div>
        <div class="d-flex gap-2">
            @foreach([7, 30, 90] as $d)
                <a href="/superadmin/tickets/reports?days={{ $d }}" class="btn btn-sm {{ $days === $d ? 'btn-primary' : 'btn-outline-secondary' }} rounded-pill">{{ $d }}d</a>
            @endforeach
            <a href="/superadmin/tickets/export-csv" class="btn btn-sm btn-dark rounded-pill"><i class="bi bi-download me-1"></i>Export CSV</a>
        </div>
    </div>
</header>

<main class="container py-4">
    @if(!empty($spikes))
        <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-4">
            <div class="fw-bold small mb-1"><i class="bi bi-graph-up-arrow me-1"></i>Regression / Trend Spike Detected (Last 7d vs Previous 7d)</div>
            @foreach($spikes as $sp)
                <div class="small"><strong>{{ $sp['category'] }}:</strong> jumped from {{ $sp['previous'] }} to <strong>{{ $sp['recent'] }}</strong> tickets.</div>
            @endforeach
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="sd-card p-3"><div class="small text-muted">Created ({{ $days }}d)</div><div class="h3 fw-bold text-primary mb-0">{{ $totalCreated }}</div><div class="small text-muted">{{ $totalResolved }} resolved Â· {{ $backlog }} backlog</div></div></div>
        <div class="col-6 col-lg-3"><div class="sd-card p-3"><div class="small text-muted">SLA Compliance</div><div class="h3 fw-bold text-success mb-0">{{ $slaCompliance }}%</div><div class="small text-muted">Reopen rate: {{ $reopenRate }}%</div></div></div>
        <div class="col-6 col-lg-3"><div class="sd-card p-3"><div class="small text-muted">Avg First Response</div><div class="h3 fw-bold mb-0">{{ $avgFrtMin }}m</div><div class="small text-muted">Avg resolution: {{ $avgResMin }}m</div></div></div>
        <div class="col-6 col-lg-3"><div class="sd-card p-3"><div class="small text-muted">CSAT Score</div><div class="h3 fw-bold text-success mb-0">{{ $csatPct }}%</div><div class="small text-muted">{{ $csatTotal }} ratings received</div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="sd-card p-3 h-100 small">
                <h2 class="h6 fw-bold mb-2">Tickets by Type</h2>
                @foreach($byType as $r)<div class="d-flex justify-content-between py-1 border-bottom"><span>{{ ucfirst($r->type) }}</span><strong>{{ $r->cnt }}</strong></div>@endforeach
            </div>
        </div>
        <div class="col-md-4">
            <div class="sd-card p-3 h-100 small">
                <h2 class="h6 fw-bold mb-2">Tickets by Requester Group</h2>
                @foreach($byGroup as $r)<div class="d-flex justify-content-between py-1 border-bottom"><span>{{ $r->requester_group === 'partner' ? 'Channel Partners' : 'Sellers' }}</span><strong>{{ $r->cnt }}</strong></div>@endforeach
            </div>
        </div>
        <div class="col-md-4">
            <div class="sd-card p-3 h-100 small">
                <h2 class="h6 fw-bold mb-2">Bug Reports by Severity</h2>
                @foreach($bySeverity as $r)<div class="d-flex justify-content-between py-1 border-bottom"><span>{{ strtoupper($r->sev) }}</span><strong>{{ $r->cnt }}</strong></div>@endforeach
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="sd-card p-3 small">
                <h2 class="h6 fw-bold mb-2">Agent Workload &amp; Performance</h2>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Agent</th><th>Role</th><th>Status</th><th>Open</th><th>Resolved ({{ $days }}d)</th></tr></thead>
                    <tbody>
                        @forelse($agentWorkload as $aw)
                            <tr><td><strong>{{ $aw['name'] }}</strong></td><td>{{ $aw['role'] }}</td><td><span class="badge bg-light text-dark border">{{ $aw['status'] }}</span></td><td>{{ $aw['open'] }}</td><td class="fw-bold text-success">{{ $aw['resolved'] }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-2">No support agents configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="sd-card p-3 small">
                <h2 class="h6 fw-bold mb-2 text-danger">Flagged Negative CSAT Ratings</h2>
                @forelse($flaggedCsat as $fc)
                    <div class="py-2 border-bottom">
                        <div class="fw-semibold">Ticket #{{ $fc->ticket_id }} ({{ $fc->requester_group }})</div>
                        <div class="text-muted">{{ $fc->comment ?: 'No comment left.' }}</div>
                    </div>
                @empty
                    <div class="text-muted py-2">No negative CSAT ratings flagged.</div>
                @endforelse
            </div>
        </div>
    </div>
</main>
</body>
</html>
