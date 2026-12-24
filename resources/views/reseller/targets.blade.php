<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Targets &amp; Seller Invites — {{ $me->name }} ({{ $me->reseller_code }})</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', sans-serif; }
        .hc-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .progress { height: 10px; border-radius: 999px; background: #E2E8F0; }
        .progress-bar { border-radius: 999px; }
        .code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            background: #EEF4FF;
            color: #003B95;
            border: 1px solid #C7DAFF;
            border-radius: 8px;
            padding: 3px 10px;
            font-weight: 700;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
@if(session('superadmin_auth') && session('superadmin_impersonating_reseller_id'))
<div class="text-white py-2 px-3" style="background:linear-gradient(90deg,#0F172A,#1E3A8A);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>
            <strong>Super Admin View:</strong> Viewing <strong>{{ $me->name }}</strong> ({{ $myTier?->name ?? 'Channel Partner' }} · {{ $me->reseller_code }})
        </div>
        <div class="d-flex gap-2">
            <a href="/reseller/overview" class="btn btn-sm btn-outline-light rounded-pill py-0 px-3">Console</a>
            <a href="/superadmin/hierarchy/stop-impersonate" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill py-0 px-3">← Back to Super Admin</a>
        </div>
    </div>
</div>
@endif

<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/reseller/overview" class="btn btn-sm btn-light border rounded-pill">← Console</a>
            <a href="/reseller/network" class="btn btn-sm btn-outline-primary rounded-pill"><i class="bi bi-diagram-3 me-1"></i>Hierarchy</a>
            <span class="fw-bold">Targets &amp; Seller Invites</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill bg-primary-subtle text-primary">{{ $myTier?->name ?? 'Channel Partner' }}</span>
            <span class="badge rounded-pill bg-light text-dark border font-monospace">{{ $me->reseller_code }}</span>
        </div>
    </div>
</header>

<main class="container py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold border-0 shadow-sm">{{ $flash['msg'] ?? '' }}</div>
    @endif

    @if(!empty($newSellerCode))
        @php
            $shareUrl = url('/login?mode=signup&activation=' . $newSellerCode);
        @endphp
        <div class="alert alert-success rounded-4 border shadow-sm">
            <div class="fw-bold small mb-1"><i class="bi bi-check-circle-fill me-1"></i>New Storekeeper Invite Code Ready!</div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="code-pill fs-5">{{ $newSellerCode }}</span>
                <button type="button" class="btn btn-sm btn-dark rounded-pill copy-btn" data-copy="{{ $newSellerCode }}">
                    <i class="bi bi-clipboard me-1"></i>Copy Code
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill copy-btn" data-copy="{{ $shareUrl }}">
                    <i class="bi bi-link-45deg me-1"></i>Copy Storekeeper Signup Link
                </button>
            </div>
            <div class="small text-muted">When a storekeeper signs up or logs in using this link/code, the sale and plan revenue are automatically credited to your target.</div>
        </div>
    @endif

    <!-- SECTION 1: MY TARGET PROGRESS -->
    <div class="hc-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h1 class="h5 fw-bold mb-0"><i class="bi bi-bullseye me-2 text-primary"></i>My Target Progress</h1>
                <div class="small text-muted">
                    @if($progress['target'])
                        Assigned by <strong>{{ $progress['assigned_by_label'] }}</strong> · Period:
                        <strong>{{ $progress['period_start'] }}</strong> to <strong>{{ $progress['period_end'] }}</strong>
                        ({{ ucfirst($progress['target']->period_type) }})
                    @else
                        No active target assigned by your upline yet. Showing current month performance ({{ $progress['period_start'] }} – {{ $progress['period_end'] }}).
                    @endif
                </div>
            </div>
            @if($progress['target'] && !empty($progress['target']->notes))
                <span class="badge rounded-pill bg-light text-dark border px-3 py-2 fw-normal">{{ $progress['target']->notes }}</span>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-4 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="small fw-semibold text-muted">Storekeeper Sales Target (Team Rollup)</span>
                        <span class="fw-bold text-primary">{{ $progress['sales_pct'] }}%</span>
                    </div>
                    <div class="h3 fw-bold mb-2">
                        {{ number_format($progress['team_sales']) }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $progress['target_sales'] > 0 ? number_format($progress['target_sales']) . ' sales' : 'No target set' }}</span>
                    </div>
                    <div class="progress mb-2">
                        <div class="progress-bar bg-primary" style="width: {{ $progress['sales_pct'] }}%;"></div>
                    </div>
                    <div class="small text-muted">
                        Direct by you: <strong>{{ number_format($progress['direct_sales']) }}</strong> ·
                        Full hierarchy total: <strong>{{ number_format($progress['team_sales']) }}</strong>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-3 rounded-4 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="small fw-semibold text-muted">Revenue Target (Team Rollup)</span>
                        <span class="fw-bold text-success">{{ $progress['revenue_pct'] }}%</span>
                    </div>
                    <div class="h3 fw-bold mb-2">
                        ₹{{ number_format($progress['team_revenue'], 2) }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $progress['target_revenue'] > 0 ? '₹' . number_format($progress['target_revenue'], 2) : 'No target set' }}</span>
                    </div>
                    <div class="progress mb-2">
                        <div class="progress-bar bg-success" style="width: {{ $progress['revenue_pct'] }}%;"></div>
                    </div>
                    <div class="small text-muted">
                        Direct by you: <strong>₹{{ number_format($progress['direct_revenue'], 2) }}</strong> ·
                        Full hierarchy total: <strong>₹{{ number_format($progress['team_revenue'], 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 2: GENERATE SELLER INVITE CODES (INVITE STOREKEEPERS) -->
    <div class="hc-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-shop-window me-2 text-primary"></i>Storekeeper Invite Codes</h2>
                <div class="small text-muted">Generate a unique invite code for storekeepers. Every seller who signs up or logs in under your code counts as a sale toward your target.</div>
            </div>
        </div>

        <form method="POST" action="/reseller/targets/seller-invites/generate" class="row g-2 align-items-end mb-4">
            @csrf
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Campaign / Market Label (Optional)</label>
                <input type="text" name="label" class="form-control form-control-sm" placeholder="e.g. MG Road Retailers, Kochi Market Drive">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Max Uses (Blank = ∞)</label>
                <input type="number" name="max_uses" class="form-control form-control-sm" min="1" placeholder="Unlimited">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Expiry Days (Blank = None)</label>
                <input type="number" name="expiry_days" class="form-control form-control-sm" min="1" placeholder="Never">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-primary w-100 rounded-pill fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i>Generate Seller Invite Code
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Label</th>
                        <th>Storekeepers Onboarded</th>
                        <th>Status</th>
                        <th>Expires</th>
                        <th class="text-end">Share / Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sellerInvites as $si)
                        @php $link = url('/login?mode=signup&activation=' . $si->code); @endphp
                        <tr>
                            <td><span class="code-pill">{{ $si->code }}</span></td>
                            <td>{{ $si->label ?: '—' }}</td>
                            <td class="fw-bold">{{ $si->used_count }}{{ $si->max_uses ? ' / ' . $si->max_uses : '' }}</td>
                            <td>
                                <span class="badge bg-{{ $si->status === 'active' ? 'success' : 'secondary' }}">{{ $si->status }}</span>
                            </td>
                            <td class="text-muted">{{ $si->expires_at ? \Carbon\Carbon::parse($si->expires_at)->format('M j, Y') : 'Never' }}</td>
                            <td class="text-end text-nowrap">
                                @if($si->status === 'active')
                                    <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2 rounded-pill copy-btn me-1" data-copy="{{ $si->code }}" style="font-size:0.72rem;">Copy Code</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 rounded-pill copy-btn me-1" data-copy="{{ $link }}" style="font-size:0.72rem;">Copy Link</button>
                                    <form method="POST" action="/reseller/targets/seller-invites/{{ $si->id }}/revoke" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-2 rounded-pill" style="font-size:0.72rem;">Revoke</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No storekeeper invite codes generated yet. Click <strong>Generate Seller Invite Code</strong> above to start inviting sellers.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 3: SET TARGETS FOR MY DOWNLINE (A -> KCP, KCP -> KBA) -->
    @if($directChildren->isNotEmpty() || $childTier)
    <div class="hc-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>Set Targets for My Downline ({{ $childTier?->name ?? 'Direct Team' }})</h2>
                <div class="small text-muted">Assign storekeeper sales count and/or revenue targets (₹) to individual partners or your entire direct team.</div>
            </div>
        </div>

        @if($directChildren->isNotEmpty())
        <form method="POST" action="/reseller/targets/assign" class="row g-2 align-items-end mb-4 p-3 rounded-4 bg-light border">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Assign To *</label>
                <select name="target_reseller_id" class="form-select form-select-sm" required>
                    <option value="ALL">ALL Direct Partners ({{ $directChildren->count() }})</option>
                    @foreach($directChildren as $dc)
                        <option value="{{ $dc->id }}">{{ $dc->reseller_code }} — {{ $dc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sales Target (#)</label>
                <input type="number" name="target_sales" class="form-control form-control-sm" min="0" placeholder="e.g. 100" value="15">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Revenue Target (₹)</label>
                <input type="number" step="100" name="target_revenue" class="form-control form-control-sm" min="0" placeholder="e.g. 200000" value="0">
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
                <button type="submit" class="btn btn-sm btn-success w-100 rounded-pill fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i>Save Target
                </button>
            </div>
            <div class="col-12">
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional note (e.g. Q1 district onboarding target)">
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Partner</th>
                        <th>Sales Target Progress</th>
                        <th>Revenue Target Progress</th>
                        <th>Period</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($directChildren as $dc)
                        @php $cp = $childProgress[(int) $dc->id] ?? null; @endphp
                        <tr>
                            <td class="font-monospace fw-bold">{{ $dc->reseller_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $dc->name }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $dc->tier_name }}</div>
                            </td>
                            <td style="min-width:190px;">
                                <div class="d-flex justify-content-between">
                                    <span><strong>{{ $cp['team_sales'] ?? 0 }}</strong> / {{ ($cp['target_sales'] ?? 0) > 0 ? $cp['target_sales'] : '—' }}</span>
                                    <span class="text-primary fw-bold">{{ $cp['sales_pct'] ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-1" style="height:6px;">
                                    <div class="progress-bar bg-primary" style="width:{{ $cp['sales_pct'] ?? 0 }}%;"></div>
                                </div>
                            </td>
                            <td style="min-width:210px;">
                                <div class="d-flex justify-content-between">
                                    <span><strong>₹{{ number_format($cp['team_revenue'] ?? 0, 0) }}</strong> / {{ ($cp['target_revenue'] ?? 0) > 0 ? '₹' . number_format($cp['target_revenue'], 0) : '—' }}</span>
                                    <span class="text-success fw-bold">{{ $cp['revenue_pct'] ?? 0 }}%</span>
                                </div>
                                <div class="progress mt-1" style="height:6px;">
                                    <div class="progress-bar bg-success" style="width:{{ $cp['revenue_pct'] ?? 0 }}%;"></div>
                                </div>
                            </td>
                            <td class="text-muted">
                                @if(!empty($cp['target']))
                                    {{ $cp['period_start'] }} → {{ $cp['period_end'] }}
                                @else
                                    No target set
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
            <div class="text-muted small py-2">Once you onboard direct partners under your hierarchy, you can set their sales and revenue targets here.</div>
        @endif
    </div>
    @endif

    <!-- SECTION 4: MY CREDITED STOREKEEPER SALES -->
    <div class="hc-card p-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-bag-check-fill me-2 text-success"></i>My Credited Storekeeper Sales</h2>
        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Store / Seller</th>
                        <th>Invite Code Used</th>
                        <th>Plan</th>
                        <th class="text-end">Revenue Credited</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mySales as $sale)
                        <tr>
                            <td class="text-muted">{{ \Carbon\Carbon::parse($sale->credited_at)->format('M j, Y · H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $sale->vendor_name ?: 'Store #' . $sale->vendor_id }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $sale->vendor_email }}</div>
                            </td>
                            <td><span class="code-pill">{{ $sale->seller_invite_code }}</span></td>
                            <td>{{ ucfirst((string) $sale->plan_tier) }} ({{ ucfirst((string) $sale->billing_cycle) }})</td>
                            <td class="text-end fw-bold text-success">₹{{ number_format((float) $sale->amount_inr, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No storekeeper sales credited yet. Share your seller invite code above to start recording sales!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
document.querySelectorAll('.copy-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
        const text = btn.dataset.copy || '';
        try {
            await navigator.clipboard.writeText(text);
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
            setTimeout(() => { btn.innerHTML = orig; }, 1600);
        } catch (e) {
            prompt('Copy this:', text);
        }
    });
});
</script>
</body>
</html>
