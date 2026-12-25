<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Channel Partner Hierarchy &amp; Commissions — Kartiora Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .hc-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .tree-node { border-left: 2px dashed #CBD5E1; margin-left: 16px; padding-left: 14px; margin-top: 4px; }
        .tree-pill {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 8px 12px; border-radius: 12px; border: 1px solid #E2E8F0;
            background: #FFFFFF; cursor: pointer; transition: all .15s ease;
        }
        .tree-pill:hover { border-color: #2563EB; background: #F8FAFF; transform: translateX(2px); }
        .tree-pill.selected { border-color: #2563EB; background: #EEF4FF; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .tier-badge-1 { background: #EDE9FE; color: #5B21B6; }
        .tier-badge-2 { background: #CCFBF1; color: #0F766E; }
        .tier-badge-3 { background: #F1F5F9; color: #334155; }
        .tree-exp-btn {
            width: 24px; height: 24px; border-radius: 7px; border: 1px solid #CBD5E1;
            background: #F8FAFC; color: #0F172A; font-weight: 700; display: inline-flex;
            align-items: center; justify-content: center; flex-shrink: 0; transition: all .15s;
        }
        .tree-exp-btn:hover { background: #2563EB; color: #fff; border-color: #2563EB; }

        /* Visual Org-Chart Matrix (Kartiora -> A -> B1..B14 -> C1..C25) */
        .org-canvas {
            background: #14161A;
            border-radius: 16px;
            padding: 20px 14px;
            overflow-x: auto;
            color: #E2E8F0;
        }
        .org-box-root {
            background: #3E3A8F; border: 1.5px solid #6366F1; color: #FFFFFF;
            border-radius: 10px; padding: 8px 28px; font-weight: 700; font-size: 0.88rem;
            display: inline-block; min-width: 150px; text-align: center;
        }
        .org-box-a {
            background: #3E3A8F; border: 1.5px solid #6366F1; color: #FFFFFF;
            border-radius: 10px; padding: 8px 24px; font-weight: 700; font-size: 0.86rem;
            cursor: pointer; transition: all .15s; min-width: 150px; text-align: center;
        }
        .org-box-a:hover, .org-box-a.selected { background: #4F46E5; box-shadow: 0 0 0 3px rgba(99,102,241,.4); }
        .org-vline { width: 2px; height: 22px; background: #64748B; margin: 0 auto; }
        .org-b-row {
            display: flex; justify-content: flex-start; gap: 6px;
            border-top: 2px solid #64748B; padding-top: 10px; min-width: max-content; margin: 0 auto;
        }
        .org-b-col { display: flex; flex-direction: column; align-items: center; width: 58px; flex-shrink: 0; }
        .org-b-stem { width: 2px; height: 10px; background: #64748B; margin-top: -10px; margin-bottom: 4px; }
        .org-box-b {
            width: 100%; background: #0E6251; border: 1.5px solid #1ABC9C; color: #FFFFFF;
            border-radius: 7px; padding: 5px 2px; font-weight: 700; font-size: 0.72rem;
            text-align: center; cursor: pointer; transition: all .15s; margin-bottom: 6px;
        }
        .org-box-b:hover, .org-box-b.selected { background: #148F77; box-shadow: 0 0 0 2px rgba(26,188,156,.5); }
        .org-c-panel {
            width: 100%; margin-top: 14px; padding: 12px;
            background: #1C2026; border: 1px solid #334155; border-radius: 12px;
        }
        .org-c-grid {
            display: flex; flex-wrap: wrap; gap: 6px; justify-content: center;
        }
        .org-box-c {
            min-width: 58px; background: #2D3138; border: 1px solid #4B5563; color: #CBD5E1;
            border-radius: 6px; padding: 5px 8px; font-size: 0.72rem; font-weight: 600;
            text-align: center; cursor: pointer; transition: all .12s;
        }
        .org-box-c:hover, .org-box-c.selected { background: #2563EB; border-color: #60A5FA; color: #FFFFFF; }
    </style>
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="/superadmin/overview" class="btn btn-sm btn-light border rounded-pill"><i class="bi bi-arrow-left me-1"></i>Super Admin</a>
            <span class="fw-bold">Channel Partner Hierarchy &amp; Commissions</span>
        </div>
        <a href="/superadmin/hierarchy/export-csv" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">
            <i class="bi bi-download me-1"></i>Export Commissions CSV
        </a>
    </div>
</header>

<main class="container py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 border-0 shadow-sm small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif
    @if(!empty($newPlainCode))
        <div class="alert alert-warning rounded-4 border shadow-sm">
            <div class="fw-bold small mb-1"><i class="bi bi-key-fill me-1"></i>New Invite Code (shown once — copy now!):</div>
            <div class="font-monospace fs-5 fw-bold text-dark">{{ $newPlainCode }}</div>
            <div class="small text-muted mt-1">Share link: <code>{{ url('/join?code=' . $newPlainCode) }}</code></div>
        </div>
    @endif

    <!-- Earnings by Tier -->
    <div class="row g-3 mb-4">
        @foreach($tierEarnings as $te)
            <div class="col-6 col-md-3">
                <div class="hc-card p-3">
                    <div class="small text-muted fw-semibold">{{ $te->name }} (Level {{ $te->level }})</div>
                    <div class="h5 fw-bold text-primary mb-0">₹{{ number_format(((int) $te->total_paise) / 100, 2) }}</div>
                    <div class="small text-muted">{{ $te->entries }} ledger rows</div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Quick Open Any Tier Dashboard -->
    <div class="hc-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2 fw-bold"><i class="bi bi-speedometer2 me-1"></i>Open Tier Dashboards</span>
            <span class="small text-muted d-none d-md-inline">Preview any tier's scoped channel partner dashboard with one click:</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @foreach($tierSamples as $ts)
                @if($ts['reseller'])
                    <a href="/superadmin/hierarchy/reseller/{{ $ts['reseller']->id }}/impersonate" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i>{{ $ts['tier']->name }} Dashboard
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    <!-- Interactive Lazy-Loaded Hierarchy Tree + Live Node Inspector -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="hc-card p-4 h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Interactive Hierarchy Tree</h2>
                        <div class="text-muted" style="font-size:0.74rem;">Click <strong>+</strong> to expand downline tiers, or click any card to inspect details.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-primary" id="btnModeOrg">Org Chart</button>
                            <button type="button" class="btn btn-outline-primary" id="btnModeList">List Tree</button>
                        </div>
                        <input type="search" id="treeQuickSearch" class="form-control form-control-sm rounded-pill" style="width:160px;" placeholder="Filter nodes…">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btnCollapseTree">Collapse</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="btnLoadRootTree">Refresh</button>
                        <a href="/superadmin/hierarchy/tree" class="btn btn-sm btn-dark rounded-pill fw-semibold" title="Open Full-Screen Hierarchy Tree">
                            <i class="bi bi-arrows-fullscreen me-1"></i>Full Screen
                        </a>
                    </div>
                </div>
                <div id="orgChartWrap" class="org-canvas">
                    <div class="text-center text-secondary small py-4"><span class="spinner-border spinner-border-sm me-2"></span>Building visual org chart…</div>
                </div>
                <div id="listTreeWrap" class="d-none">
                    <div class="p-2 px-3 rounded-3 mb-2 text-white fw-bold small d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#003B95,#1E3A8A);">
                        <span><i class="bi bi-building-fill me-2"></i>Kartiora (Platform Root · Level 0)</span>
                        <span class="badge bg-white text-primary rounded-pill">100% Network</span>
                    </div>
                    <div id="hierarchyTreeRoot" class="small" style="max-height:460px;overflow-y:auto;">Loading root nodes…</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="hc-card p-4 h-100" id="treeInspectorCard">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-person-badge me-2 text-primary"></i>Node Inspector</h2>
                <div id="treeInspectorBody" class="text-muted small py-4 text-center">
                    <i class="bi bi-hand-index-thumb fs-2 d-block mb-2 opacity-50"></i>
                    Click any channel partner node in the tree to view their tier, downline stats, and quick actions.
                </div>
            </div>
        </div>
    </div>

    <!-- Tier Settings & 100% Validation -->
    <div class="hc-card p-4 mb-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-sliders me-2 text-primary"></i>Tier Commission Settings (Active Tiers Must Sum to 100%)</h2>
        <form method="POST" action="/superadmin/hierarchy/tiers">
            @csrf
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Level</th><th>Name</th><th>Share %</th><th>Max Children (blank = unlimited)</th><th>Active</th></tr></thead>
                    <tbody>
                        @foreach($tiers as $idx => $t)
                            <tr>
                                <td class="fw-bold">L{{ $t->level }}<input type="hidden" name="tiers[{{ $idx }}][level]" value="{{ $t->level }}"></td>
                                <td><input type="text" name="tiers[{{ $idx }}][name]" class="form-control form-control-sm" value="{{ $t->name }}" required></td>
                                <td><input type="number" step="0.01" name="tiers[{{ $idx }}][share_percent]" class="form-control form-control-sm" value="{{ $t->share_percent }}" required></td>
                                <td><input type="number" name="tiers[{{ $idx }}][max_children]" class="form-control form-control-sm" value="{{ $t->max_children }}" placeholder="Unlimited"></td>
                                <td><input type="checkbox" class="form-check-input" name="tiers[{{ $idx }}][active]" value="1" {{ $t->active ? 'checked' : '' }}></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="row g-3 mb-3 small">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Unused Lower-Tier Share Rule</label>
                    <select name="unused_share_rule" class="form-select form-select-sm">
                        <option value="seller_keeps" {{ ($settings['unused_share_rule'] ?? '') === 'seller_keeps' ? 'selected' : '' }}>Seller keeps unused share (Default)</option>
                        <option value="immediate_upline" {{ ($settings['unused_share_rule'] ?? '') === 'immediate_upline' ? 'selected' : '' }}>Goes to immediate upline</option>
                        <option value="kartiora" {{ ($settings['unused_share_rule'] ?? '') === 'kartiora' ? 'selected' : '' }}>Goes to Kartiora</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Default Profit Margin %</label>
                    <input type="number" step="0.5" name="default_profit_margin_pct" class="form-control form-control-sm" value="{{ $settings['default_profit_margin_pct'] ?? 20 }}">
                </div>
                <div class="col-md-5 d-flex flex-column justify-content-end gap-1">
                    <label class="form-check"><input type="checkbox" class="form-check-input" name="resellers_can_recruit" value="1" {{ !empty($settings['resellers_can_recruit']) ? 'checked' : '' }}> <span class="form-check-label">Allow channel partners to recruit downline</span></label>
                    <label class="form-check"><input type="checkbox" class="form-check-input" name="require_reseller_approval" value="1" {{ !empty($settings['require_reseller_approval']) ? 'checked' : '' }}> <span class="form-check-label">Require approval for new invite signups</span></label>
                </div>
            </div>
            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">Save Tiers &amp; Settings</button>
        </form>
    </div>

    <!-- Hierarchy Sales & Revenue Targets -->
    <div class="hc-card p-4 mb-4">
        <h2 class="h6 fw-bold mb-1"><i class="bi bi-bullseye me-2 text-primary"></i>Set Sales &amp; Revenue Targets (Super Admin → A-Tier / Partners)</h2>
        <div class="small text-muted mb-3">Assign storekeeper sales or revenue targets to A-Tier (or any partner). Each tier can then set targets for their own downline from their Targets dashboard.</div>
        <form method="POST" action="/superadmin/hierarchy/targets/assign" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Partner / Group</label>
                <select name="target_reseller_id" class="form-select form-select-sm" required>
                    <option value="ALL_A">ALL A-Tier Partners</option>
                    @foreach($allActiveResellers as $ar)
                        <option value="{{ $ar->id }}">{{ $ar->reseller_code }} — {{ $ar->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sales Target (#)</label>
                <input type="number" name="target_sales" class="form-control form-control-sm" min="0" value="100" placeholder="e.g. 100">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Revenue Target (₹)</label>
                <input type="number" step="100" name="target_revenue" class="form-control form-control-sm" min="0" value="200000" placeholder="e.g. 200000">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Period</label>
                <select name="period_type" class="form-select form-select-sm">
                    <option value="monthly">This Month</option>
                    <option value="quarterly">This Quarter</option>
                    <option value="yearly">This Year</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <button type="submit" class="btn btn-sm btn-success w-100 rounded-pill fw-semibold"><i class="bi bi-check2-circle me-1"></i>Assign Target</button>
            </div>
        </form>

        @if(!empty($activeTargets))
        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Code</th><th>Partner</th><th>Sales Progress</th><th>Revenue Progress</th><th>Period</th></tr></thead>
                <tbody>
                    @foreach($activeTargets as $at)
                        @php $r = $at['row']; $p = $at['progress']; @endphp
                        <tr>
                            <td class="font-monospace fw-bold">{{ $r->reseller_code }}</td>
                            <td><strong>{{ $r->reseller_name }}</strong> <span class="text-muted">({{ $r->tier_name ?: 'Partner' }})</span></td>
                            <td><strong>{{ $p['team_sales'] }}</strong> / {{ $p['target_sales'] }} <span class="badge bg-primary-subtle text-primary ms-1">{{ $p['sales_pct'] }}%</span></td>
                            <td><strong>₹{{ number_format($p['team_revenue'], 0) }}</strong> / ₹{{ number_format($p['target_revenue'], 0) }} <span class="badge bg-success-subtle text-success ms-1">{{ $p['revenue_pct'] }}%</span></td>
                            <td class="text-muted">{{ $p['period_start'] }} → {{ $p['period_end'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <!-- Invite Code Generator & List -->
    <div class="hc-card p-4 mb-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-ticket-perforated me-2 text-primary"></i>Generate Invite Code</h2>
        <form method="POST" action="/superadmin/hierarchy/invites/generate" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tier</label>
                <select name="tier_id" class="form-select form-select-sm" required>
                    @foreach($tiers->where('level', '>=', 1) as $t)
                        <option value="{{ $t->id }}">{{ $t->name }} (L{{ $t->level }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Parent (blank for L1)</label>
                <select name="parent_id" class="form-select form-select-sm">
                    <option value="">Kartiora (Root)</option>
                    @foreach($allActiveResellers as $ar)
                        <option value="{{ $ar->id }}">{{ $ar->name }} ({{ $ar->reseller_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Lock to Email (optional)</label>
                <input type="email" name="bound_email" class="form-control form-control-sm" placeholder="optional@email.com">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Max Uses</label>
                <input type="number" name="max_uses" class="form-control form-control-sm" value="1" min="1">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Days</label>
                <input type="number" name="expiry_days" class="form-control form-control-sm" value="7" min="1">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold">Generate</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm small mb-0">
                <thead><tr><th>Prefix</th><th>Tier</th><th>Parent</th><th>Uses</th><th>Status</th><th>Expires</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($invites as $inv)
                        <tr>
                            <td class="font-monospace">{{ $inv->code_prefix }}*****</td>
                            <td>{{ $inv->tier_name }}</td>
                            <td>{{ $inv->parent_name ?: 'Kartiora' }}</td>
                            <td>{{ $inv->used_count }}/{{ $inv->max_uses }}</td>
                            <td><span class="badge bg-secondary">{{ $inv->status }}</span></td>
                            <td>{{ $inv->expires_at }}</td>
                            <td>
                                @if($inv->status === 'active')
                                    <form method="POST" action="/superadmin/hierarchy/invites/{{ $inv->id }}/revoke" class="d-inline">@csrf<button class="btn btn-xs btn-outline-danger py-0 px-2" style="font-size:0.7rem;">Revoke</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginated Reseller Directory -->
    <div class="hc-card p-4 mb-4">
        <form method="GET" action="/superadmin/hierarchy" class="row g-2 mb-3">
            <div class="col-md-5"><input type="search" name="q" class="form-control form-control-sm" value="{{ $search }}" placeholder="Search channel partner name, email, code…"></div>
            <div class="col-md-3">
                <select name="tier_id" class="form-select form-select-sm">
                    <option value="">All Tiers</option>
                    @foreach($tiers->where('level', '>=', 1) as $t)
                        <option value="{{ $t->id }}" {{ $tierFilt == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" {{ $statFilt === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="pending" {{ $statFilt === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="suspended" {{ $statFilt === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm small align-middle">
                <thead><tr><th>Code</th><th>Name</th><th>Tier</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($resellers as $r)
                        <tr>
                            <td class="font-monospace">{{ $r->reseller_code }}</td>
                            <td><strong>{{ $r->name }}</strong><div class="text-muted" style="font-size:0.72rem;">{{ $r->email }}</div></td>
                            <td>{{ $r->tier_name ?: 'Unassigned' }}</td>
                            <td><span class="badge bg-{{ $r->status === 'active' ? 'success' : ($r->status === 'pending' ? 'warning text-dark' : 'danger') }}">{{ $r->status }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="/superadmin/hierarchy/reseller/{{ $r->id }}/impersonate" class="btn btn-sm btn-outline-success rounded-pill py-0 px-2 me-1" title="Open {{ $r->tier_name ?: 'Channel Partner' }} Dashboard"><i class="bi bi-box-arrow-up-right me-1"></i>Dashboard</a>
                                <a href="/superadmin/hierarchy/reseller/{{ $r->id }}" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-3">Details</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $resellers->links() }}
    </div>

    <!-- Audit Log -->
    <div class="hc-card p-4">
        <h2 class="h6 fw-bold mb-2"><i class="bi bi-journal-text me-2 text-primary"></i>Recent Hierarchy Audit Log</h2>
        <div class="table-responsive">
            <table class="table table-sm small mb-0">
                <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Target</th></tr></thead>
                <tbody>
                    @foreach($auditLogs as $al)
                        <tr>
                            <td class="text-muted">{{ $al->created_at }}</td>
                            <td>{{ $al->actor_type }} {{ $al->actor_id ? '#' . $al->actor_id : '' }}</td>
                            <td class="fw-semibold">{{ $al->action }}</td>
                            <td>{{ $al->target_type }} {{ $al->target_id ? '#' . $al->target_id : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
let selectedPill = null;

function inspectNode(n, pillEl) {
    if (selectedPill) selectedPill.classList.remove('selected');
    selectedPill = pillEl;
    pillEl.classList.add('selected');

    const statusClr = n.status === 'active' ? 'success' : (n.status === 'pending' ? 'warning text-dark' : 'danger');
    document.getElementById('treeInspectorBody').innerHTML = `
        <div class="text-start">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="fw-bold fs-6 text-dark">${n.name}</div>
                    <div class="font-monospace text-muted" style="font-size:0.76rem;">${n.code}</div>
                </div>
                <span class="badge rounded-pill bg-${statusClr}">${n.status}</span>
            </div>
            <div class="mb-3">
                <span class="badge rounded-pill tier-badge-${Math.min(3, n.tier_level || 3)} px-2 py-1">${n.tier_name} (Level ${n.tier_level})</span>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="text-muted" style="font-size:0.7rem;">Direct Children</div>
                        <div class="fw-bold fs-5 text-primary">${n.direct_count}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-2 rounded-3 bg-light border text-center">
                        <div class="text-muted" style="font-size:0.7rem;">Total Downline</div>
                        <div class="fw-bold fs-5 text-dark">${n.total_downline}</div>
                    </div>
                </div>
            </div>
            <a href="/superadmin/hierarchy/reseller/${n.id}/impersonate" class="btn btn-sm btn-warning w-100 rounded-pill fw-bold text-dark mb-2">
                <i class="bi bi-speedometer2 me-1"></i>Open ${n.tier_name} Dashboard
            </a>
            <a href="/superadmin/hierarchy/reseller/${n.id}" class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold mb-2">
                <i class="bi bi-box-arrow-up-right me-1"></i>Open Full Profile, Ledger &amp; Move
            </a>
        </div>
    `;
}

async function loadChildren(parentId, container) {
    container.innerHTML = '<div class="text-muted small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Loading…</div>';
    const res = await fetch('/superadmin/hierarchy/children/' + (parentId || 0), { credentials: 'same-origin' });
    const data = await res.json();
    if (!data.ok || !data.nodes.length) {
        container.innerHTML = '<div class="text-muted small py-1">No child resellers.</div>';
        return;
    }
    container.innerHTML = '';
    data.nodes.forEach(n => {
        const div = document.createElement('div');
        div.className = 'py-1 tree-row';
        div.dataset.search = (n.name + ' ' + n.code + ' ' + n.tier_name).toLowerCase();
        const badgeCls = 'tier-badge-' + Math.min(3, n.tier_level || 3);
        div.innerHTML = `
            <div class="tree-pill">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    ${n.direct_count > 0
                        ? `<button type="button" class="tree-exp-btn" data-expand="${n.id}" aria-label="Expand">+</button>`
                        : `<span class="text-muted px-2">•</span>`}
                    <span class="badge rounded-pill ${badgeCls}">${n.tier_name}</span>
                    <span class="fw-semibold text-dark text-truncate">${n.name}</span>
                    <span class="text-muted font-monospace d-none d-sm-inline" style="font-size:0.72rem;">${n.code}</span>
                </div>
                <span class="badge bg-light text-dark border rounded-pill flex-shrink-0">${n.direct_count} direct · ${n.total_downline} total</span>
            </div>
            <div class="tree-node d-none" id="treeChild_${n.id}"></div>
        `;
        const pill = div.querySelector('.tree-pill');
        pill.addEventListener('click', (e) => {
            if (e.target.closest('[data-expand]')) return;
            inspectNode(n, pill);
        });
        div.querySelector('[data-expand]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            const box = div.querySelector('#treeChild_' + n.id);
            const open = !box.classList.contains('d-none');
            box.classList.toggle('d-none', open);
            e.target.textContent = open ? '+' : '−';
            if (!open && !box.dataset.loaded) {
                box.dataset.loaded = '1';
                loadChildren(n.id, box);
            }
        });
        container.appendChild(div);
    });
}

document.getElementById('btnLoadRootTree').addEventListener('click', () => {
    loadChildren(0, document.getElementById('hierarchyTreeRoot'));
    buildOrgChart();
});
document.getElementById('btnCollapseTree').addEventListener('click', () => {
    document.querySelectorAll('#hierarchyTreeRoot .tree-node').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('#hierarchyTreeRoot [data-expand]').forEach(btn => btn.textContent = '+');
});
document.getElementById('treeQuickSearch').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#hierarchyTreeRoot .tree-row, #orgChartWrap [data-search]').forEach(row => {
        row.classList.toggle('d-none', q !== '' && !(row.dataset.search || '').includes(q));
    });
});

// Toggle Org Chart vs List Tree
const btnModeOrg  = document.getElementById('btnModeOrg');
const btnModeList = document.getElementById('btnModeList');
const orgWrap     = document.getElementById('orgChartWrap');
const listWrap    = document.getElementById('listTreeWrap');

btnModeOrg.addEventListener('click', () => {
    btnModeOrg.className = 'btn btn-primary';
    btnModeList.className = 'btn btn-outline-primary';
    orgWrap.classList.remove('d-none');
    listWrap.classList.add('d-none');
});
btnModeList.addEventListener('click', () => {
    btnModeList.className = 'btn btn-primary';
    btnModeOrg.className = 'btn btn-outline-primary';
    listWrap.classList.remove('d-none');
    orgWrap.classList.add('d-none');
});

// Build Visual Org-Chart (Kartiora -> A -> B1..Bn -> C1..Cn)
async function buildOrgChart() {
    orgWrap.innerHTML = '<div class="text-center text-secondary small py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading hierarchy diagram…</div>';
    const rootRes = await fetch('/superadmin/hierarchy/children/0', { credentials: 'same-origin' });
    const rootData = await rootRes.json();
    const aNodes = (rootData.ok && rootData.nodes) ? rootData.nodes : [];

    if (!aNodes.length) {
        orgWrap.innerHTML = '<div class="text-center text-secondary small py-4">No resellers in hierarchy yet.</div>';
        return;
    }

    const aNode = aNodes.find(n => n.tier_level === 1 && n.direct_count > 0)
        || aNodes.find(n => n.tier_level === 1)
        || aNodes[0];
    const bRes  = await fetch('/superadmin/hierarchy/children/' + aNode.id, { credentials: 'same-origin' });
    const bData = await bRes.json();
    const bNodes = (bData.ok && bData.nodes) ? bData.nodes : [];

    orgWrap.innerHTML = `
        <div class="d-flex flex-column align-items-center">
            <div class="org-box-root">Kartiora</div>
            <div class="org-vline"></div>
            <div class="org-box-a" id="orgNodeA" data-search="${(aNode.name + ' ' + aNode.code).toLowerCase()}">${aNode.code || aNode.tier_name}</div>
            <div class="org-vline"></div>
            <div class="org-b-row" id="orgBRow"></div>
            <div class="org-c-panel d-none" id="orgActiveCPanel"></div>
        </div>
    `;

    const aEl = document.getElementById('orgNodeA');
    aEl.addEventListener('click', () => inspectNode(aNode, aEl));

    const bRow = document.getElementById('orgBRow');
    const cPanel = document.getElementById('orgActiveCPanel');
    let activeBId = null;

    async function openBBranch(bNode, bLabel, bBtn) {
        if (activeBId === bNode.id && !cPanel.classList.contains('d-none')) {
            cPanel.classList.add('d-none');
            activeBId = null;
            return;
        }
        activeBId = bNode.id;
        cPanel.classList.remove('d-none');
        cPanel.innerHTML = `<div class="text-center text-secondary small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Loading ${bLabel} C-Tier resellers…</div>`;

        const cRes  = await fetch('/superadmin/hierarchy/children/' + bNode.id, { credentials: 'same-origin' });
        const cData = await cRes.json();
        const cNodes = (cData.ok && cData.nodes) ? cData.nodes : [];

        cPanel.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="small fw-bold text-white"><span class="badge bg-success me-2">${bLabel}</span>${bNode.name} — ${cNodes.length} C-Tier Resellers</div>
                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 rounded-pill" id="btnCloseCPanel" style="font-size:0.7rem;">Collapse ×</button>
            </div>
            <div class="org-c-grid" id="orgCGrid"></div>
        `;
        cPanel.querySelector('#btnCloseCPanel').addEventListener('click', () => {
            cPanel.classList.add('d-none');
            activeBId = null;
        });

        const grid = cPanel.querySelector('#orgCGrid');
        if (!cNodes.length) {
            grid.innerHTML = '<div class="text-secondary small">No C-Tier resellers under this branch yet.</div>';
            return;
        }
        cNodes.forEach((cNode, cIdx) => {
            const cBtn = document.createElement('div');
            cBtn.className = 'org-box-c';
            cBtn.dataset.search = (cNode.name + ' ' + cNode.code).toLowerCase();
            cBtn.title = cNode.name + ' (' + cNode.code + ')';
            cBtn.textContent = cNode.code || ('KBA-' + String(cIdx + 1).padStart(2, '0'));
            cBtn.addEventListener('click', () => inspectNode(cNode, cBtn));
            grid.appendChild(cBtn);
        });
    }

    bNodes.forEach((bNode, bIdx) => {
        const bLabel = bNode.code || ('KCP-' + String(bIdx + 1).padStart(2, '0'));
        const col = document.createElement('div');
        col.className = 'org-b-col';
        col.style.width = '76px';
        col.innerHTML = `
            <div class="org-b-stem"></div>
            <div class="org-box-b" data-search="${(bNode.name + ' ' + bNode.code).toLowerCase()}" title="${bNode.name} (${bNode.direct_count} KBA)">
                ${bLabel}
                <div style="font-size:0.58rem;opacity:0.85;font-weight:500;">${bNode.direct_count} KBA</div>
            </div>
        `;
        bRow.appendChild(col);

        const bBtn = col.querySelector('.org-box-b');
        bBtn.addEventListener('click', () => {
            inspectNode(bNode, bBtn);
            openBBranch(bNode, bLabel, bBtn);
        });
    });
}

loadChildren(0, document.getElementById('hierarchyTreeRoot'));
buildOrgChart();
</script>
</body>
</html>
