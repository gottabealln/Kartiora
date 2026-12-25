<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>My Network &amp; Hierarchy — {{ $me->name }}</title>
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

        /* Visual Org-Chart Matrix (Same as Super Admin) */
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
        .org-vline { width: 1.5px; height: 18px; background: #64748B; margin: 0 auto; }
        .org-b-row {
            display: flex; align-items: flex-start; justify-content: flex-start;
            gap: 8px; padding-top: 12px; position: relative; min-width: max-content;
            margin: 0 auto; width: fit-content;
        }
        .org-b-row::before {
            content: ''; position: absolute; top: 0; left: 32px; right: 32px;
            height: 1.5px; background: #64748B;
        }
        .org-b-col {
            display: flex; flex-direction: column; align-items: center;
            position: relative; width: 68px; flex-shrink: 0;
        }
        .org-b-col::before {
            content: ''; position: absolute; top: -12px; left: 50%;
            width: 1.5px; height: 12px; background: #64748B;
        }
        .org-box-b {
            width: 100%; background: #0B5D4A; border: 1.5px solid #10B981; color: #ECFDF5;
            border-radius: 8px; padding: 6px 4px; font-weight: 700; font-size: 0.78rem;
            text-align: center; cursor: pointer; transition: all .15s;
        }
        .org-box-b:hover, .org-box-b.selected { background: #10B981; color: #06281E; box-shadow: 0 0 0 2px rgba(16,185,129,.45); }
        .org-c-panel {
            margin-top: 14px; padding: 14px; border-radius: 12px;
            background: rgba(255,255,255,0.04); border: 1px solid #334155;
        }
        .org-c-grid {
            display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px;
        }
        .org-box-c {
            min-width: 72px; padding: 6px 10px; background: #2D3139; border: 1px solid #4B5563; color: #D1D5DB;
            border-radius: 7px; font-size: 0.72rem; font-weight: 600;
            text-align: center; cursor: pointer; transition: all .12s;
        }
        .org-box-c:hover, .org-box-c.selected { background: #3B82F6; border-color: #60A5FA; color: #fff; }
    </style>
</head>
<body>
@php
    $__rnExpRaw = $me->subscription_expires_at ?? null;
    $__rnDaysLeft = $__rnExpRaw ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($__rnExpRaw)->startOfDay(), false) : null;
@endphp
@include('partials.subscription-renewal-alert', [
    'subDaysLeft'   => $__rnDaysLeft,
    'subExpiresAt'  => $__rnExpRaw ? \Carbon\Carbon::parse($__rnExpRaw)->format('M j, Y') : null,
    'subPlanLabel'  => 'Channel Partner Subscription',
    'subRenewUrl'   => '/reseller/payment-gateway?recharge=1',
    'subStorageKey' => 'krt_renewal_reseller_' . ($me->id ?? 0),
])
@if(session('superadmin_auth') && session('superadmin_impersonating_reseller_id'))
<div class="text-white py-2 px-3" style="background:linear-gradient(90deg,#0F172A,#1E3A8A);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>
            <strong>Super Admin View:</strong> Viewing <strong>{{ $me->name }}</strong> ({{ $myTier?->name ?? 'Reseller' }} · {{ $me->reseller_code }})
        </div>
        <div class="d-flex gap-2">
            <a href="/reseller/overview" class="btn btn-sm btn-outline-light rounded-pill py-0 px-3">Full Channel Partner Console</a>
            <a href="/superadmin/hierarchy/stop-impersonate" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill py-0 px-3">← Back to Super Admin Hierarchy</a>
        </div>
    </div>
</div>
@endif

<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/reseller/overview" class="btn btn-sm btn-light border rounded-pill">← Console</a>
            <a href="/reseller/targets" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold"><i class="bi bi-bullseye me-1"></i>Targets &amp; Analytics</a>
            @if($myTier && (int) $myTier->level < 3)
                <a href="/reseller/set-targets" class="btn btn-sm btn-outline-success rounded-pill fw-semibold"><i class="bi bi-sliders2-vertical me-1"></i>Set Targets</a>
            @endif
            <span class="fw-bold">{{ $me->name }}</span>
        </div>
        <span class="badge rounded-pill bg-light text-dark border font-monospace">{{ $me->reseller_code }}</span>
    </div>
</header>

<main class="container py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif
    @if(!empty($newPlainCode))
        <div class="alert alert-warning rounded-4 border shadow-sm">
            <div class="fw-bold small mb-1"><i class="bi bi-key-fill me-1"></i>New Invite Code (shown once — copy now!):</div>
            <div class="font-monospace fs-5 fw-bold">{{ $newPlainCode }}</div>
            <div class="small text-muted">Share signup link: <code>{{ url('/reseller/login?mode=register&code=' . $newPlainCode) }}</code></div>
        </div>
    @endif

    <!-- KPI Summary Row (Same Style as Super Admin) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="hc-card p-3">
                <div class="small text-muted fw-semibold">Direct Downline</div>
                <div class="h5 fw-bold text-primary mb-0">{{ $directCount }}</div>
                <div class="small text-muted">Immediate partners</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hc-card p-3">
                <div class="small text-muted fw-semibold">Total Subtree</div>
                <div class="h5 fw-bold text-dark mb-0">{{ $totalDownline }}</div>
                <div class="small text-muted">All tiers under you</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hc-card p-3">
                <div class="small text-muted fw-semibold">Your Earnings</div>
                <div class="h5 fw-bold text-primary mb-0">₹{{ number_format($myEarnedPaise / 100, 2) }}</div>
                <div class="small text-muted">Total approved &amp; paid</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hc-card p-3">
                <div class="small text-muted fw-semibold">Paid / Pending</div>
                <div class="h5 fw-bold text-success mb-0">₹{{ number_format($myPaidPaise / 100, 2) }}</div>
                <div class="small text-muted">Pending: ₹{{ number_format(max(0, $myEarnedPaise - $myPaidPaise) / 100, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- Interactive Lazy-Loaded Hierarchy Tree + Live Node Inspector (Strictly Scoped to Subtree) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="hc-card p-4 h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Interactive Hierarchy Tree</h2>
                        <div class="text-muted" style="font-size:0.74rem;">Click any partner card to inspect details or expand their downline branch.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-primary" id="btnModeOrg">Org Chart</button>
                            <button type="button" class="btn btn-outline-primary" id="btnModeList">List Tree</button>
                        </div>
                        <input type="search" id="treeQuickSearch" class="form-control form-control-sm rounded-pill" style="width:160px;" placeholder="Filter nodes…">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btnCollapseTree">Collapse</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="btnLoadRootTree">Refresh</button>
                    </div>
                </div>
                <div id="orgChartWrap" class="org-canvas">
                    <div class="text-center text-secondary small py-4"><span class="spinner-border spinner-border-sm me-2"></span>Building your network org chart…</div>
                </div>
                <div id="listTreeWrap" class="d-none">
                    <div class="p-2 px-3 rounded-3 mb-2 text-white fw-bold small d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#003B95,#1E3A8A);">
                        <span><i class="bi bi-person-badge-fill me-2"></i>{{ $me->name }} ({{ $myTier?->name ?? 'Reseller' }} · You)</span>
                        <span class="badge bg-white text-primary rounded-pill">{{ $totalDownline }} Downline</span>
                    </div>
                    <div id="hierarchyTreeRoot" class="small" style="max-height:460px;overflow-y:auto;">Loading downline nodes…</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="hc-card p-4 h-100" id="treeInspectorCard">
                <h2 class="h6 fw-bold mb-2"><i class="bi bi-person-badge me-2 text-primary"></i>Node Inspector</h2>
                <div id="treeInspectorBody" class="text-muted small py-4 text-center">
                    <i class="bi bi-hand-index-thumb fs-2 d-block mb-2 opacity-50"></i>
                    Click any partner node in your tree to view their tier, downline stats, and earnings summary.
                </div>
            </div>
        </div>
    </div>

    <!-- Permanent Auto-Generated Invite Link -->
    @if(!empty($permanentInvite))
        <div class="hc-card p-4 mb-4" style="border-left:4px solid #2563EB;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-link-45deg me-1 text-primary"></i>Your Permanent {{ $permanentInvite['tier_name'] }} Invite Link</h2>
                    <div class="text-muted small">Share this link — it redirects to Kartiora Channel Partner Signup with your invite code auto-filled and locked.</div>
                </div>
                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2 fw-semibold">Used {{ $permanentInvite['uses'] }} times · Never expires</span>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                <input type="text" id="permInviteLinkInput" class="form-control form-control-sm font-monospace bg-light flex-grow-1" style="min-width:240px;" value="{{ $permanentInvite['url'] }}" readonly>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" onclick="navigator.clipboard.writeText(document.getElementById('permInviteLinkInput').value);this.innerHTML='<i class=\'bi bi-check2 me-1\'></i>Copied!';setTimeout(()=>this.innerHTML='<i class=\'bi bi-clipboard me-1\'></i>Copy Link',1800);">
                    <i class="bi bi-clipboard me-1"></i>Copy Link
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#netRegenInviteModal">
                    <i class="bi bi-arrow-clockwise me-1"></i>Regenerate
                </button>
            </div>
        </div>

        <!-- Confirm Regenerate Permanent Invite Modal -->
        <div class="modal fade" id="netRegenInviteModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="/reseller/network/permanent-invite/regenerate" class="modal-content rounded-4 border-0 shadow">
                    @csrf
                    <div class="modal-header border-0 pb-1">
                        <h5 class="modal-title h6 fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Regenerate Permanent Invite Link?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body pt-1">
                        <p class="small text-muted mb-3">
                            Your current permanent invite link will be <strong>revoked immediately</strong> and anyone using the old link will no longer be able to join under your hierarchy.
                        </p>
                        <label class="form-label small fw-semibold">Type <code class="text-danger">regenerate code</code> below to confirm:</label>
                        <input type="text"
                               name="confirm_phrase"
                               id="netRegenPhraseInput"
                               class="form-control form-control-sm font-monospace"
                               placeholder="regenerate code"
                               autocomplete="off"
                               oninput="document.getElementById('netRegenSubmitBtn').disabled = (this.value.trim().toLowerCase() !== 'regenerate code');">
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="netRegenSubmitBtn" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" disabled>
                            <i class="bi bi-arrow-clockwise me-1"></i>Confirm Regenerate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Invite Code Generator (Only for immediate child tier) -->
    @if($childTier)
        <div class="hc-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-ticket-perforated me-2 text-primary"></i>Generate {{ $childTier->name }} Invite Code</h2>
            <form method="POST" action="/reseller/network/invites/generate" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Lock to Email (optional)</label>
                    <input type="email" name="bound_email" class="form-control form-control-sm" placeholder="invitee@email.com">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Max Uses</label>
                    <input type="number" name="max_uses" class="form-control form-control-sm" value="1" min="1" max="50">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Expiry (Days)</label>
                    <input type="number" name="expiry_days" class="form-control form-control-sm" value="7" min="1" max="90">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-primary rounded-pill w-100 fw-semibold">Generate Code</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead><tr><th>Prefix</th><th>Uses</th><th>Status</th><th>Expires</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($myInvites as $inv)
                            <tr>
                                <td class="font-monospace">{{ $inv->code_prefix }}•••••</td>
                                <td>{{ $inv->used_count }} / {{ $inv->max_uses }}</td>
                                <td><span class="badge bg-{{ $inv->status === 'active' ? 'success' : 'secondary' }}">{{ $inv->status }}</span></td>
                                <td>{{ $inv->expires_at?->format('M j, Y') }}</td>
                                <td>
                                    @if($inv->status === 'active')
                                        <form method="POST" action="/reseller/network/invites/{{ $inv->id }}/revoke" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-2">No invite codes generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Paginated Downline Directory (Same Style as Super Admin) -->
    <div class="hc-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Your Downline Network</h2>
        </div>
        <form method="GET" action="/reseller/network" class="row g-2 mb-3">
            <div class="col-md-7"><input type="search" name="q" class="form-control form-control-sm" value="{{ $search ?? '' }}" placeholder="Search downline name, email, code…"></div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" {{ ($statFilt ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="pending" {{ ($statFilt ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="suspended" {{ ($statFilt ?? '') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm small align-middle">
                <thead><tr><th>Code</th><th>Name</th><th>Tier</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($downline as $d)
                        <tr>
                            <td class="font-monospace">{{ $d->reseller_code }}</td>
                            <td><strong>{{ $d->name }}</strong><div class="text-muted" style="font-size:0.72rem;">{{ $d->email }}</div></td>
                            <td>{{ $d->tier_name ?: '—' }}</td>
                            <td><span class="badge bg-{{ $d->status === 'active' ? 'success' : ($d->status === 'pending' ? 'warning text-dark' : 'danger') }}">{{ $d->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted text-center py-3">No downline channel partners yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $downline->links() }}
    </div>

    <!-- Commission Ledger (No Share % Shown) -->
    <div class="hc-card p-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-journal-text me-2 text-primary"></i>Your Earnings Ledger</h2>
        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead><tr><th>Order</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    @forelse($myLedger as $row)
                        <tr>
                            <td class="font-monospace">#{{ $row->order_id }}</td>
                            <td class="fw-bold">₹{{ number_format($row->amount_paise / 100, 2) }}</td>
                            <td><span class="badge bg-{{ $row->status === 'paid' ? 'success' : ($row->status === 'reversed' ? 'danger' : 'secondary') }}">{{ $row->status }}</span></td>
                            <td>{{ $row->created_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted text-center py-3">No earnings recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $myLedger->links() }}
    </div>
</main>

<script>
const MY_ROOT_NAME = @json($me->name);
const MY_TIER_NAME = @json($myTier?->name ?? 'Reseller');
let selectedPill = null;

async function inspectNode(n, pillEl) {
    if (selectedPill) selectedPill.classList.remove('selected');
    selectedPill = pillEl;
    pillEl.classList.add('selected');

    const statusClr = n.status === 'active' ? 'success' : (n.status === 'pending' ? 'warning text-dark' : 'danger');
    let earnedHtml = '<span class="text-muted">Loading…</span>';
    document.getElementById('treeInspectorBody').innerHTML = renderInspectorHtml(n, statusClr, earnedHtml);

    try {
        const res = await fetch('/reseller/network/reseller/' + n.id);
        if (res.ok) {
            const d = await res.json();
            earnedHtml = '₹' + ((d.earned_paise || 0) / 100).toFixed(2);
            document.getElementById('treeInspectorBody').innerHTML = renderInspectorHtml(n, statusClr, earnedHtml);
        }
    } catch (e) {}
}

function renderInspectorHtml(n, statusClr, earnedHtml) {
    return `
        <div class="text-start">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="fw-bold fs-6 text-dark">${n.name}</div>
                    <div class="font-monospace text-muted" style="font-size:0.76rem;">${n.code}</div>
                </div>
                <span class="badge rounded-pill bg-${statusClr}">${n.status}</span>
            </div>
            <div class="mb-3">
                <span class="badge rounded-pill tier-badge-${Math.min(3, n.tier_level || 3)} px-2 py-1">${n.tier_name}</span>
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
            <div class="p-2 rounded-3 bg-light border text-center">
                <div class="text-muted" style="font-size:0.7rem;">Partner Earnings</div>
                <div class="fw-bold fs-5 text-success">${earnedHtml}</div>
            </div>
        </div>
    `;
}

async function loadTreeChildren(parentId, container) {
    container.innerHTML = '<div class="text-muted py-1 ps-2"><span class="spinner-border spinner-border-sm me-1"></span>Loading…</div>';
    const res = await fetch('/reseller/network/children/' + (parentId || 0));
    const data = await res.json();
    if (!data.nodes || data.nodes.length === 0) {
        container.innerHTML = '<div class="text-muted py-1 ps-2 fst-italic">No downline resellers yet.</div>';
        return;
    }
    container.innerHTML = '';
    data.nodes.forEach(n => {
        const wrap = document.createElement('div');
        wrap.className = 'mb-1 tree-item';
        wrap.dataset.searchText = (n.name + ' ' + n.code + ' ' + n.tier_name).toLowerCase();

        const pill = document.createElement('div');
        pill.className = 'tree-pill';

        const left = document.createElement('div');
        left.className = 'd-flex align-items-center gap-2 min-w-0';

        const expBtn = document.createElement('button');
        expBtn.type = 'button';
        expBtn.className = 'tree-exp-btn';
        expBtn.textContent = n.direct_count > 0 ? '+' : '·';
        expBtn.disabled = n.direct_count === 0;

        const badge = document.createElement('span');
        badge.className = 'badge rounded-pill tier-badge-' + Math.min(3, n.tier_level || 3);
        badge.textContent = n.tier_name;

        const title = document.createElement('span');
        title.className = 'fw-semibold text-truncate';
        title.textContent = n.name + ' (' + n.code + ')';

        left.append(expBtn, badge, title);

        const right = document.createElement('span');
        right.className = 'text-muted small text-nowrap';
        right.textContent = n.direct_count + ' direct';

        pill.append(left, right);
        wrap.appendChild(pill);

        const kids = document.createElement('div');
        kids.className = 'tree-node d-none';
        wrap.appendChild(kids);

        pill.addEventListener('click', (e) => {
            if (e.target === expBtn) return;
            inspectNode(n, pill);
        });

        let loaded = false;
        expBtn.addEventListener('click', async (e) => {
            e.stopPropagation();
            if (kids.classList.contains('d-none')) {
                kids.classList.remove('d-none');
                expBtn.textContent = '−';
                if (!loaded) {
                    loaded = true;
                    await loadTreeChildren(n.id, kids);
                }
            } else {
                kids.classList.add('d-none');
                expBtn.textContent = '+';
            }
        });

        container.appendChild(wrap);
    });
}

async function fetchChildrenJson(parentId) {
    const res = await fetch('/reseller/network/children/' + (parentId || 0));
    const data = await res.json();
    return data.nodes || [];
}

async function buildOrgChart() {
    const wrap = document.getElementById('orgChartWrap');
    wrap.innerHTML = '<div class="text-center text-secondary small py-4"><span class="spinner-border spinner-border-sm me-2"></span>Building visual org chart…</div>';

    const directNodes = await fetchChildrenJson(0);
    wrap.innerHTML = '';

    const top = document.createElement('div');
    top.className = 'text-center';
    top.innerHTML = `<div class="org-box-root">${MY_ROOT_NAME} <span class="opacity-75 fw-normal">(${MY_TIER_NAME})</span></div>`;
    wrap.appendChild(top);

    if (directNodes.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'text-center text-secondary small mt-3';
        empty.textContent = 'No downline partners under you yet. Share an invite code to build your network!';
        wrap.appendChild(empty);
        return;
    }

    const vLine = document.createElement('div');
    vLine.className = 'org-vline';
    wrap.appendChild(vLine);

    const bRow = document.createElement('div');
    bRow.className = 'org-b-row';
    wrap.appendChild(bRow);

    const cPanel = document.createElement('div');
    cPanel.className = 'org-c-panel d-none';
    wrap.appendChild(cPanel);

    let activeBBox = null;
    let activeBId  = null;

    async function openBranch(bNode, bBox) {
        if (activeBId === bNode.id) {
            activeBBox.classList.remove('selected');
            activeBBox = null;
            activeBId  = null;
            cPanel.classList.add('d-none');
            return;
        }
        if (activeBBox) activeBBox.classList.remove('selected');
        activeBBox = bBox;
        activeBId  = bNode.id;
        bBox.classList.add('selected');
        inspectNode(bNode, bBox);

        if (bNode.direct_count === 0) {
            cPanel.classList.add('d-none');
            return;
        }

        cPanel.classList.remove('d-none');
        cPanel.innerHTML = `<div class="small text-secondary"><span class="spinner-border spinner-border-sm me-2"></span>Loading ${bNode.name}'s downline…</div>`;

        const cNodes = await fetchChildrenJson(bNode.id);
        cPanel.innerHTML = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small fw-bold text-white">
                    <span class="badge bg-success me-2">${bNode.code}</span>${bNode.name} — Downline (${cNodes.length})
                </div>
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill py-0 px-2" id="btnCloseCPanel" style="font-size:0.7rem;">Close</button>
            </div>
            <div class="org-c-grid" id="orgCGrid"></div>
        `;
        document.getElementById('btnCloseCPanel').addEventListener('click', () => {
            if (activeBBox) activeBBox.classList.remove('selected');
            activeBBox = null;
            activeBId  = null;
            cPanel.classList.add('d-none');
        });

        const grid = document.getElementById('orgCGrid');
        cNodes.forEach((cNode, cIdx) => {
            const cBox = document.createElement('div');
            cBox.className = 'org-box-c';
            cBox.textContent = cNode.name;
            cBox.title = cNode.name + ' (' + cNode.code + ')';
            cBox.addEventListener('click', () => inspectNode(cNode, cBox));
            grid.appendChild(cBox);
        });
    }

    directNodes.forEach((bNode, idx) => {
        const bCol = document.createElement('div');
        bCol.className = 'org-b-col';

        const bBox = document.createElement('div');
        bBox.className = 'org-box-b';
        bBox.innerHTML = `<div>${bNode.code.split('-').pop() || ('#' + (idx + 1))}</div><div style="font-size:0.62rem;opacity:.82;font-weight:500;">${bNode.direct_count}</div>`;
        bBox.title = bNode.name + ' (' + bNode.code + ') — Click to inspect';
        bBox.addEventListener('click', () => openBranch(bNode, bBox));
        bCol.appendChild(bBox);
        bRow.appendChild(bCol);
    });
}

document.getElementById('btnModeOrg').addEventListener('click', () => {
    document.getElementById('btnModeOrg').classList.replace('btn-outline-primary', 'btn-primary');
    document.getElementById('btnModeList').classList.replace('btn-primary', 'btn-outline-primary');
    document.getElementById('orgChartWrap').classList.remove('d-none');
    document.getElementById('listTreeWrap').classList.add('d-none');
});
document.getElementById('btnModeList').addEventListener('click', () => {
    document.getElementById('btnModeList').classList.replace('btn-outline-primary', 'btn-primary');
    document.getElementById('btnModeOrg').classList.replace('btn-primary', 'btn-outline-primary');
    document.getElementById('listTreeWrap').classList.remove('d-none');
    document.getElementById('orgChartWrap').classList.add('d-none');
});

document.getElementById('btnLoadRootTree').addEventListener('click', () => {
    buildOrgChart();
    loadTreeChildren(0, document.getElementById('hierarchyTreeRoot'));
});
document.getElementById('btnCollapseTree').addEventListener('click', () => {
    document.querySelectorAll('#hierarchyTreeRoot .tree-node').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('#hierarchyTreeRoot .tree-exp-btn').forEach(btn => { if (!btn.disabled) btn.textContent = '+'; });
});
document.getElementById('treeQuickSearch').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#hierarchyTreeRoot .tree-item').forEach(el => {
        el.style.display = (!q || el.dataset.searchText.includes(q)) ? '' : 'none';
    });
});

buildOrgChart();
loadTreeChildren(0, document.getElementById('hierarchyTreeRoot'));
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
