<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Targets &amp; Analytics — {{ $me->reseller_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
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
        .kpi-tile {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 14px 16px;
            height: 100%;
        }
        .bar-chart {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            height: 140px;
            padding: 10px 4px 0;
        }
        .bar-col {
            flex: 1 1 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 24px;
            height: 100%;
            justify-content: flex-end;
        }
        .bar-fill {
            width: 100%;
            max-width: 28px;
            border-radius: 6px 6px 2px 2px;
            background: linear-gradient(180deg, #2563EB, #003B95);
            min-height: 4px;
            transition: height .2s ease;
        }
        .bar-val { font-size: 0.68rem; font-weight: 700; color: #0F172A; margin-bottom: 3px; }
        .bar-lbl { font-size: 0.64rem; color: #64748B; margin-top: 5px; white-space: nowrap; }
    </style>
</head>
<body>
@php
    $canSetDownline = $directChildren->isNotEmpty() || ($myTier && (int) $myTier->level < 3);
    $statusMap = [
        'achieved'  => ['label' => 'Target Achieved', 'cls' => 'bg-success text-white', 'icon' => 'bi-trophy-fill'],
        'on_track'  => ['label' => 'On Track',        'cls' => 'bg-primary text-white', 'icon' => 'bi-graph-up-arrow'],
        'at_risk'   => ['label' => 'Slightly Behind', 'cls' => 'bg-warning text-dark',  'icon' => 'bi-exclamation-triangle-fill'],
        'behind'    => ['label' => 'Needs Acceleration', 'cls' => 'bg-danger text-white', 'icon' => 'bi-fire'],
        'no_target' => ['label' => 'No Target Set',   'cls' => 'bg-secondary text-white', 'icon' => 'bi-dash-circle'],
    ];
    $stBadge = $statusMap[$progress['pace_status'] ?? 'no_target'] ?? $statusMap['no_target'];
    $dailySeries = $progress['daily_series'] ?? [];
    $maxDaySales = max(1, (int) (collect($dailySeries)->max('sales') ?? 1));
@endphp

@if(session('superadmin_auth') && session('superadmin_impersonating_reseller_id'))
<div class="text-white py-2 px-3" style="background:linear-gradient(90deg,#0F172A,#1E3A8A);">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <div>
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>
            <strong>Super Admin View:</strong> Viewing <strong>{{ $me->name }}</strong> ({{ $me->reseller_code }})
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
            <a href="/reseller/targets" class="btn btn-sm btn-primary rounded-pill fw-semibold"><i class="bi bi-bullseye me-1"></i>Targets &amp; Analytics</a>
            @if($canSetDownline)
                <a href="/reseller/set-targets" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold"><i class="bi bi-sliders2-vertical me-1"></i>Set Targets</a>
            @endif
            <a href="/reseller/network" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-diagram-3 me-1"></i>Hierarchy</a>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill bg-primary-subtle text-primary font-monospace px-3 py-2">{{ $me->reseller_code }}</span>
        </div>
    </div>
</header>

<main class="container py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold border-0 shadow-sm">{{ $flash['msg'] ?? '' }}</div>
    @endif

    @if(!empty($newSellerCode))
        @php $shareUrl = url('/login?mode=signup&activation=' . $newSellerCode); @endphp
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
            <div class="small text-muted">Whenever a storekeeper signs up or logs in using this link/code, the sale and plan revenue are credited to your target automatically.</div>
        </div>
    @endif

    <!-- SECTION 1: TARGET PROGRESS & PACING ANALYTICS -->
    <div class="hc-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h1 class="h5 fw-bold mb-1"><i class="bi bi-bullseye me-2 text-primary"></i>My Target &amp; Achievement Analytics</h1>
                <div class="small text-muted">
                    @if($progress['target'])
                        Assigned by <strong>{{ $progress['assigned_by_label'] }}</strong> · Period:
                        <strong>{{ $progress['period_start'] }}</strong> to <strong>{{ $progress['period_end'] }}</strong>
                        ({{ ucfirst($progress['target']->period_type) }} · Day {{ $progress['elapsed_days'] }} of {{ $progress['total_days'] }})
                    @else
                        No active target assigned yet. Showing current month performance ({{ $progress['period_start'] }} – {{ $progress['period_end'] }}).
                    @endif
                </div>
            </div>
            <span class="badge rounded-pill px-3 py-2 {{ $stBadge['cls'] }}">
                <i class="bi {{ $stBadge['icon'] }} me-1"></i>{{ $stBadge['label'] }}
            </span>
        </div>

        <!-- Primary Progress Bars -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="p-3 rounded-4 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="small fw-semibold text-muted">Storekeeper Sales Target</span>
                        <span class="fw-bold text-primary">{{ $progress['sales_pct'] }}%</span>
                    </div>
                    <div class="h3 fw-bold mb-2">
                        {{ number_format($progress['team_sales']) }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $progress['target_sales'] > 0 ? number_format($progress['target_sales']) . ' sales' : 'No target set' }}</span>
                    </div>
                    <div class="progress mb-2">
                        <div class="progress-bar bg-primary" style="width: {{ $progress['sales_pct'] }}%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Direct: <strong>{{ number_format($progress['direct_sales']) }}</strong> · Team: <strong>{{ number_format($progress['team_sales']) }}</strong></span>
                        <span>Gap: <strong class="text-danger">{{ number_format($progress['remaining_sales']) }} left</strong></span>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-3 rounded-4 border bg-light h-100">
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="small fw-semibold text-muted">Revenue Target</span>
                        <span class="fw-bold text-success">{{ $progress['revenue_pct'] }}%</span>
                    </div>
                    <div class="h3 fw-bold mb-2">
                        ₹{{ number_format($progress['team_revenue'], 2) }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $progress['target_revenue'] > 0 ? '₹' . number_format($progress['target_revenue'], 2) : 'No target set' }}</span>
                    </div>
                    <div class="progress mb-2">
                        <div class="progress-bar bg-success" style="width: {{ $progress['revenue_pct'] }}%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Direct: <strong>₹{{ number_format($progress['direct_revenue'], 0) }}</strong> · Team: <strong>₹{{ number_format($progress['team_revenue'], 0) }}</strong></span>
                        <span>Gap: <strong class="text-danger">₹{{ number_format($progress['remaining_revenue'], 0) }} left</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analytics Required to Meet Target -->
        <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing:0.06em;">Analytics Required to Meet Target</div>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="kpi-tile">
                    <div class="small text-muted fw-semibold">Days Remaining</div>
                    <div class="h4 fw-bold text-dark mb-0">{{ $progress['days_remaining'] }} <span class="fs-6 fw-normal text-muted">days</span></div>
                    <div class="text-muted" style="font-size:0.74rem;">Expected pace: {{ $progress['expected_pct'] }}% elapsed</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-tile">
                    <div class="small text-muted fw-semibold">Required Daily Sales</div>
                    <div class="h4 fw-bold text-primary mb-0">{{ number_format($progress['required_daily_sales'], 1) }} <span class="fs-6 fw-normal text-muted">/ day</span></div>
                    <div class="text-muted" style="font-size:0.74rem;">Current avg: <strong>{{ number_format($progress['current_daily_sales'], 1) }}/day</strong></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-tile">
                    <div class="small text-muted fw-semibold">Required Daily Revenue</div>
                    <div class="h4 fw-bold text-success mb-0">₹{{ number_format($progress['required_daily_revenue'], 0) }} <span class="fs-6 fw-normal text-muted">/ day</span></div>
                    <div class="text-muted" style="font-size:0.74rem;">Current avg: <strong>₹{{ number_format($progress['current_daily_revenue'], 0) }}/day</strong></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kpi-tile">
                    <div class="small text-muted fw-semibold">Projected Period Finish</div>
                    <div class="h4 fw-bold text-dark mb-0">{{ number_format($progress['projected_sales']) }} <span class="fs-6 fw-normal text-muted">sales</span></div>
                    <div class="text-muted" style="font-size:0.74rem;">Est. revenue: <strong>₹{{ number_format($progress['projected_revenue'], 0) }}</strong></div>
                </div>
            </div>
        </div>

        <!-- Daily Trend Chart + Code Breakdown -->
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="p-3 rounded-4 border h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold small"><i class="bi bi-bar-chart-fill me-1 text-primary"></i>Daily Storekeeper Sales Trend (Last {{ count($dailySeries) }} Days)</div>
                        <span class="text-muted" style="font-size:0.72rem;">Team Rollup</span>
                    </div>
                    <div class="bar-chart">
                        @forelse($dailySeries as $pt)
                            @php $hPct = $pt['sales'] > 0 ? max(10, round(($pt['sales'] / $maxDaySales) * 100)) : 4; @endphp
                            <div class="bar-col" title="{{ $pt['label'] }}: {{ $pt['sales'] }} sales (₹{{ number_format($pt['revenue'], 0) }})">
                                <div class="bar-val">{{ $pt['sales'] > 0 ? $pt['sales'] : '' }}</div>
                                <div class="bar-fill" style="height: {{ $hPct }}%; {{ $pt['sales'] === 0 ? 'background:#E2E8F0;' : '' }}"></div>
                                <div class="bar-lbl">{{ $pt['label'] }}</div>
                            </div>
                        @empty
                            <div class="text-muted small py-4 w-100 text-center">No daily data yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="p-3 rounded-4 border h-100">
                    <div class="fw-bold small mb-2"><i class="bi bi-ticket-perforated me-1 text-primary"></i>Top Performing Seller Invite Codes</div>
                    <div class="table-responsive">
                        <table class="table table-sm small mb-0">
                            <thead><tr><th>Code</th><th class="text-center">Sales</th><th class="text-end">Revenue</th></tr></thead>
                            <tbody>
                                @forelse($progress['code_breakdown'] ?? [] as $cb)
                                    <tr>
                                        <td><span class="code-pill">{{ $cb->code }}</span></td>
                                        <td class="text-center fw-bold">{{ $cb->sales_count }}</td>
                                        <td class="text-end fw-semibold text-success">₹{{ number_format((float) $cb->revenue_inr, 0) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">No code conversions recorded in this period yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 2: STOREKEEPER INVITE QR, LINK & CODE -->
    <div class="hc-card p-4 mb-4">
        <div class="mb-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-qr-code-scan me-2 text-primary"></i>Storekeeper Invite Code, Link &amp; QR</h2>
            <div class="small text-muted">Share your unique QR code, link, or code with storekeepers. When they scan or click, sign up, and enroll in a plan, 1 sale + plan revenue is automatically logged to your target.</div>
        </div>

        @if(!empty($primarySellerInvite))
            @php
                $primaryCode = $primarySellerInvite->code;
                $primaryLink = url('/login?mode=signup&activation=' . $primaryCode);
                $waMsg = rawurlencode("Launch your own branded online store on Kartiora with 0% sales commission! Sign up using my invite link: {$primaryLink} (Activation Code: {$primaryCode})");
            @endphp
            <div class="p-3 p-md-4 rounded-4 border mb-4" style="background:linear-gradient(135deg,#F8FAFF,#EEF4FF);border-color:#C7DAFF !important;">
                <div class="row g-3 align-items-center qr-invite-row">
                    <div class="col-auto">
                        <div class="bg-white p-2 rounded-4 border shadow-sm text-center" style="width:168px;">
                            <div id="primarySellerQr" class="d-flex justify-content-center align-items-center" style="width:150px;height:150px;" data-url="{{ $primaryLink }}" data-code="{{ $primaryCode }}"></div>
                            <div class="font-monospace fw-bold text-primary mt-1" style="font-size:0.75rem;">{{ $primaryCode }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <span class="badge rounded-pill bg-primary text-white mb-2">Your Permanent Storekeeper Invite</span>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="code-pill fs-5">{{ $primaryCode }}</span>
                            <span class="small text-muted fw-semibold">{{ $primarySellerInvite->used_count }} storekeepers enrolled</span>
                        </div>
                        <div class="input-group input-group-sm mb-3" style="max-width:560px;">
                            <input type="text" class="form-control bg-white font-monospace" value="{{ $primaryLink }}" readonly>
                            <button type="button" class="btn btn-primary copy-btn fw-semibold" data-copy="{{ $primaryLink }}">
                                <i class="bi bi-link-45deg me-1"></i>Copy Link
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-dark rounded-pill copy-btn" data-copy="{{ $primaryCode }}">
                                <i class="bi bi-clipboard me-1"></i>Copy Code
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold" id="btnDownloadPrimaryQr">
                                <i class="bi bi-download me-1"></i>Download QR (PNG)
                            </button>
                            <a href="https://wa.me/?text={{ $waMsg }}" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill fw-semibold">
                                <i class="bi bi-whatsapp me-1"></i>Share on WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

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
                            <td><span class="badge bg-{{ $si->status === 'active' ? 'success' : 'secondary' }}">{{ $si->status }}</span></td>
                            <td class="text-muted">{{ $si->expires_at ? \Carbon\Carbon::parse($si->expires_at)->format('M j, Y') : 'Never' }}</td>
                            <td class="text-end text-nowrap">
                                @if($si->status === 'active')
                                    <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 rounded-pill open-qr-btn me-1" data-code="{{ $si->code }}" data-url="{{ $link }}" style="font-size:0.72rem;"><i class="bi bi-qr-code me-1"></i>QR</button>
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

    <!-- SECTION 3: CREDITED STOREKEEPER SALES -->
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

<!-- QR Code Modal -->
<div class="modal fade" id="sellerQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title h6 fw-bold"><i class="bi bi-qr-code-scan me-1 text-primary"></i>Storekeeper Invite QR</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center pt-2">
                <div id="modalQrCanvasWrap" class="d-inline-flex justify-content-center p-2 bg-white border rounded-4 mb-2"></div>
                <div class="font-monospace fw-bold text-primary fs-6 mb-1" id="modalQrCodeText"></div>
                <div class="small text-muted mb-3">Storekeeper scans QR → signs up &amp; enrolls in a plan → 1 sale credited to you.</div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-sm btn-primary rounded-pill fw-semibold" id="btnDownloadModalQr">
                        <i class="bi bi-download me-1"></i>Download QR (PNG)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill copy-btn" id="btnCopyModalLink" data-copy="">
                        <i class="bi bi-link-45deg me-1"></i>Copy Signup Link
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
function downloadQrFromContainer(containerEl, filename) {
    const canvas = containerEl?.querySelector('canvas');
    const img    = containerEl?.querySelector('img');
    const dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : null);
    if (!dataUrl) return;
    const a = document.createElement('a');
    a.href = dataUrl;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
}

const primaryQrEl = document.getElementById('primarySellerQr');
if (primaryQrEl && typeof QRCode !== 'undefined') {
    new QRCode(primaryQrEl, {
        text: primaryQrEl.dataset.url || '',
        width: 148,
        height: 148,
        colorDark: '#003B95',
        colorLight: '#FFFFFF',
        correctLevel: QRCode.CorrectLevel.M
    });
    document.getElementById('btnDownloadPrimaryQr')?.addEventListener('click', () => {
        downloadQrFromContainer(primaryQrEl, 'kartiora-seller-invite-' + (primaryQrEl.dataset.code || 'qr') + '.png');
    });
}

const qrModalEl = document.getElementById('sellerQrModal');
const qrModal = qrModalEl ? new bootstrap.Modal(qrModalEl) : null;
const modalQrWrap = document.getElementById('modalQrCanvasWrap');
let activeModalCode = 'qr';

document.querySelectorAll('.open-qr-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const code = btn.dataset.code || '';
        const url  = btn.dataset.url || '';
        activeModalCode = code;
        modalQrWrap.innerHTML = '';
        if (typeof QRCode !== 'undefined') {
            new QRCode(modalQrWrap, {
                text: url,
                width: 196,
                height: 196,
                colorDark: '#003B95',
                colorLight: '#FFFFFF',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
        document.getElementById('modalQrCodeText').textContent = code;
        document.getElementById('btnCopyModalLink').dataset.copy = url;
        qrModal?.show();
    });
});
document.getElementById('btnDownloadModalQr')?.addEventListener('click', () => {
    downloadQrFromContainer(modalQrWrap, 'kartiora-seller-invite-' + activeModalCode + '.png');
});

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
