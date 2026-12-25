<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Full-Screen Hierarchy Tree — Kartiora Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            overflow: hidden;
            background: #0F1115;
            color: #E2E8F0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        .fs-shell {
            display: flex;
            flex-direction: column;
            height: 100vh;
            width: 100vw;
        }
        .fs-topbar {
            background: #FFFFFF;
            color: #0F172A;
            border-bottom: 1px solid #E2E8F0;
            padding: 8px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-shrink: 0;
            z-index: 20;
        }
        .fs-workspace {
            position: relative;
            flex: 1 1 auto;
            display: flex;
            min-height: 0;
            overflow: hidden;
        }
        .fs-canvas-stage {
            flex: 1 1 auto;
            overflow: auto;
            background: #14161A;
            position: relative;
            cursor: grab;
            padding: 28px 24px 64px;
        }
        .fs-canvas-stage.dragging {
            cursor: grabbing;
            user-select: none;
        }
        .fs-zoom-layer {
            transform-origin: top center;
            transition: transform .12s ease;
            min-width: max-content;
            margin: 0 auto;
        }

        /* Org Chart Nodes */
        .org-box-root {
            background: #3E3A8F; border: 1.5px solid #6366F1; color: #FFFFFF;
            border-radius: 10px; padding: 10px 32px; font-weight: 700; font-size: 0.94rem;
            display: inline-block; min-width: 170px; text-align: center;
        }
        .org-box-a {
            background: #3E3A8F; border: 1.5px solid #6366F1; color: #FFFFFF;
            border-radius: 10px; padding: 9px 26px; font-weight: 700; font-size: 0.9rem;
            cursor: pointer; transition: all .15s; min-width: 170px; text-align: center;
        }
        .org-box-a:hover, .org-box-a.selected {
            background: #4F46E5;
            box-shadow: 0 0 0 3px rgba(99,102,241,.45);
        }
        .org-vline { width: 2px; height: 26px; background: #64748B; margin: 0 auto; }
        .org-b-row {
            display: flex; justify-content: center; gap: 8px;
            border-top: 2px solid #64748B; padding-top: 12px;
            min-width: max-content; margin: 0 auto;
        }
        .org-b-col {
            display: flex; flex-direction: column; align-items: center;
            width: 82px; flex-shrink: 0;
        }
        .org-b-stem { width: 2px; height: 12px; background: #64748B; margin-top: -12px; margin-bottom: 5px; }
        .org-box-b {
            width: 100%; background: #0E6251; border: 1.5px solid #1ABC9C; color: #FFFFFF;
            border-radius: 8px; padding: 7px 4px; font-weight: 700; font-size: 0.78rem;
            text-align: center; cursor: pointer; transition: all .15s; margin-bottom: 6px;
        }
        .org-box-b:hover, .org-box-b.selected {
            background: #148F77;
            box-shadow: 0 0 0 2.5px rgba(26,188,156,.55);
        }
        .org-c-panel {
            width: 100%;
            max-width: 1200px;
            margin: 18px auto 0;
            padding: 16px;
            background: #1C2026;
            border: 1px solid #334155;
            border-radius: 14px;
        }
        .org-c-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
        }
        .org-box-c {
            min-width: 66px;
            background: #2D3138;
            border: 1px solid #4B5563;
            color: #CBD5E1;
            border-radius: 7px;
            padding: 7px 10px;
            font-size: 0.76rem;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all .12s;
        }
        .org-box-c:hover, .org-box-c.selected {
            background: #2563EB;
            border-color: #60A5FA;
            color: #FFFFFF;
        }

        /* List Tree Mode */
        .fs-list-stage {
            flex: 1 1 auto;
            overflow-y: auto;
            background: #F4F7FC;
            color: #0F172A;
            padding: 20px 24px 64px;
        }
        .tree-node { border-left: 2px dashed #CBD5E1; margin-left: 16px; padding-left: 14px; margin-top: 4px; }
        .tree-pill {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 9px 14px; border-radius: 12px; border: 1px solid #E2E8F0;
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

        /* Slide-over Node Inspector Drawer */
        .fs-inspector {
            width: 340px;
            max-width: 90vw;
            background: #FFFFFF;
            color: #0F172A;
            border-left: 1px solid #E2E8F0;
            padding: 18px;
            overflow-y: auto;
            flex-shrink: 0;
            transition: margin-right .2s ease;
            z-index: 15;
        }
        .fs-inspector.collapsed {
            display: none;
        }
        @media (max-width: 991.98px) {
            .fs-inspector {
                position: absolute;
                top: 0;
                right: 0;
                bottom: 0;
                box-shadow: -8px 0 30px rgba(0,0,0,0.35);
            }
        }
        @media (max-width: 767.98px) {
            .fs-topbar {
                padding: 6px 10px;
                gap: 6px;
            }
            .fs-topbar > div {
                overflow-x: auto;
                flex-wrap: nowrap !important;
                max-width: 100%;
                scrollbar-width: none;
            }
            .fs-topbar > div::-webkit-scrollbar { display: none; }
            .fs-canvas-stage { padding: 16px 12px 48px; }
        }
    </style>
</head>
<body>
<div class="fs-shell">
    <!-- Compact Full-Screen Toolbar -->
    <header class="fs-topbar">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/superadmin/hierarchy" class="btn btn-sm btn-light border rounded-pill fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>Back to Hierarchy
            </a>
            <div class="fw-bold d-flex align-items-center gap-2">
                <i class="bi bi-diagram-3 text-primary"></i>
                <span>Interactive Hierarchy Tree</span>
                <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size:0.7rem;">Full Screen</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-primary" id="btnModeOrg">Org Chart</button>
                <button type="button" class="btn btn-outline-primary" id="btnModeList">List Tree</button>
            </div>

            <div class="btn-group btn-group-sm" id="zoomControls" role="group" aria-label="Zoom">
                <button type="button" class="btn btn-outline-secondary" id="btnZoomOut" title="Zoom Out"><i class="bi bi-dash"></i></button>
                <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnZoomReset" title="Reset Zoom">100%</button>
                <button type="button" class="btn btn-outline-secondary" id="btnZoomIn" title="Zoom In"><i class="bi bi-plus"></i></button>
            </div>

            <input type="search" id="treeQuickSearch" class="form-control form-control-sm rounded-pill" style="width:180px;" placeholder="Filter nodes…">
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btnCollapseTree">Collapse</button>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="btnLoadRootTree"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</button>
            <button type="button" class="btn btn-sm btn-dark rounded-pill" id="btnToggleInspector">
                <i class="bi bi-layout-sidebar-inset-reverse me-1"></i>Inspector
            </button>
        </div>
    </header>

    <!-- Full-Viewport Workspace -->
    <div class="fs-workspace">
        <!-- Org Chart Stage -->
        <div id="orgChartStage" class="fs-canvas-stage">
            <div id="aTierSwitcher" class="d-none justify-content-center gap-2 flex-wrap mb-3"></div>
            <div id="orgZoomLayer" class="fs-zoom-layer">
                <div id="orgChartWrap">
                    <div class="text-center text-secondary small py-5"><span class="spinner-border spinner-border-sm me-2"></span>Building full-screen org chart…</div>
                </div>
            </div>
        </div>

        <!-- List Tree Stage -->
        <div id="listTreeWrap" class="fs-list-stage d-none">
            <div class="container-fluid" style="max-width: 1200px;">
                <div class="p-2 px-3 rounded-3 mb-2 text-white fw-bold small d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#003B95,#1E3A8A);">
                    <span><i class="bi bi-building-fill me-2"></i>Kartiora (Platform Root · Level 0)</span>
                    <span class="badge bg-white text-primary rounded-pill">100% Network</span>
                </div>
                <div id="hierarchyTreeRoot" class="small">Loading root nodes…</div>
            </div>
        </div>

        <!-- Collapsible Node Inspector Panel -->
        <aside class="fs-inspector collapsed" id="treeInspectorDrawer">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Node Inspector</h2>
                <button type="button" class="btn btn-sm btn-light rounded-circle" id="btnCloseInspector" aria-label="Close inspector">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div id="treeInspectorBody" class="text-muted small py-4 text-center">
                <i class="bi bi-hand-index-thumb fs-2 d-block mb-2 opacity-50"></i>
                Click any channel partner node in the tree to view their tier, downline stats, and quick actions.
            </div>
        </aside>
    </div>
</div>

<script>
let selectedPill = null;
let currentZoom = 1;
const inspectorDrawer = document.getElementById('treeInspectorDrawer');
const orgZoomLayer    = document.getElementById('orgZoomLayer');
const orgChartStage   = document.getElementById('orgChartStage');
const orgWrap         = document.getElementById('orgChartWrap');
const listWrap        = document.getElementById('listTreeWrap');
const zoomControls    = document.getElementById('zoomControls');

function setZoom(z) {
    currentZoom = Math.min(1.8, Math.max(0.45, Math.round(z * 100) / 100));
    orgZoomLayer.style.transform = `scale(${currentZoom})`;
    document.getElementById('btnZoomReset').textContent = Math.round(currentZoom * 100) + '%';
}

document.getElementById('btnZoomIn').addEventListener('click', () => setZoom(currentZoom + 0.15));
document.getElementById('btnZoomOut').addEventListener('click', () => setZoom(currentZoom - 0.15));
document.getElementById('btnZoomReset').addEventListener('click', () => setZoom(1));

document.getElementById('btnToggleInspector').addEventListener('click', () => {
    inspectorDrawer.classList.toggle('collapsed');
});
document.getElementById('btnCloseInspector').addEventListener('click', () => {
    inspectorDrawer.classList.add('collapsed');
});

// Click-and-drag + Touch panning on the Org Chart stage
let isPanning = false, panStartX = 0, panStartY = 0, panScrollLeft = 0, panScrollTop = 0;
orgChartStage.addEventListener('mousedown', (e) => {
    if (e.target.closest('.org-box-a, .org-box-b, .org-box-c, button, a')) return;
    isPanning = true;
    orgChartStage.classList.add('dragging');
    panStartX = e.pageX - orgChartStage.offsetLeft;
    panStartY = e.pageY - orgChartStage.offsetTop;
    panScrollLeft = orgChartStage.scrollLeft;
    panScrollTop = orgChartStage.scrollTop;
});
window.addEventListener('mouseup', () => {
    isPanning = false;
    orgChartStage.classList.remove('dragging');
});
orgChartStage.addEventListener('mousemove', (e) => {
    if (!isPanning) return;
    e.preventDefault();
    const x = e.pageX - orgChartStage.offsetLeft;
    const y = e.pageY - orgChartStage.offsetTop;
    orgChartStage.scrollLeft = panScrollLeft - (x - panStartX);
    orgChartStage.scrollTop  = panScrollTop - (y - panStartY);
});
orgChartStage.addEventListener('touchstart', (e) => {
    if (e.touches.length !== 1 || e.target.closest('.org-box-a, .org-box-b, .org-box-c, button, a')) return;
    isPanning = true;
    panStartX = e.touches[0].pageX - orgChartStage.offsetLeft;
    panStartY = e.touches[0].pageY - orgChartStage.offsetTop;
    panScrollLeft = orgChartStage.scrollLeft;
    panScrollTop = orgChartStage.scrollTop;
}, { passive: true });
orgChartStage.addEventListener('touchmove', (e) => {
    if (!isPanning || e.touches.length !== 1) return;
    const x = e.touches[0].pageX - orgChartStage.offsetLeft;
    const y = e.touches[0].pageY - orgChartStage.offsetTop;
    orgChartStage.scrollLeft = panScrollLeft - (x - panStartX);
    orgChartStage.scrollTop  = panScrollTop - (y - panStartY);
}, { passive: true });
orgChartStage.addEventListener('touchend', () => { isPanning = false; });

function inspectNode(n, pillEl) {
    if (selectedPill) selectedPill.classList.remove('selected');
    selectedPill = pillEl;
    pillEl.classList.add('selected');
    inspectorDrawer.classList.remove('collapsed');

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
        container.innerHTML = '<div class="text-muted small py-1">No child channel partners.</div>';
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
    const cPanel = document.getElementById('orgActiveCPanel');
    if (cPanel) cPanel.classList.add('d-none');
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

btnModeOrg.addEventListener('click', () => {
    btnModeOrg.className = 'btn btn-primary';
    btnModeList.className = 'btn btn-outline-primary';
    orgChartStage.classList.remove('d-none');
    zoomControls.classList.remove('d-none');
    listWrap.classList.add('d-none');
});
btnModeList.addEventListener('click', () => {
    btnModeList.className = 'btn btn-primary';
    btnModeOrg.className = 'btn btn-outline-primary';
    listWrap.classList.remove('d-none');
    orgChartStage.classList.add('d-none');
    zoomControls.classList.add('d-none');
});

async function renderOrgForANode(aNode) {
    orgWrap.innerHTML = '<div class="text-center text-secondary small py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading hierarchy branch…</div>';
    const bRes   = await fetch('/superadmin/hierarchy/children/' + aNode.id, { credentials: 'same-origin' });
    const bData  = await bRes.json();
    const bNodes = (bData.ok && bData.nodes) ? bData.nodes : [];

    orgWrap.innerHTML = `
        <div class="d-flex flex-column align-items-center">
            <div class="org-box-root">Kartiora</div>
            <div class="org-vline"></div>
            <div class="org-box-a" id="orgNodeA" data-search="${(aNode.name + ' ' + aNode.code).toLowerCase()}">
                <div>${aNode.code || aNode.tier_name}</div>
                <div style="font-size:0.72rem;opacity:0.85;font-weight:500;">${aNode.name}</div>
            </div>
            <div class="org-vline"></div>
            <div class="org-b-row" id="orgBRow"></div>
            <div class="org-c-panel d-none" id="orgActiveCPanel"></div>
        </div>
    `;

    const aEl = document.getElementById('orgNodeA');
    aEl.addEventListener('click', () => inspectNode(aNode, aEl));

    const bRow   = document.getElementById('orgBRow');
    const cPanel = document.getElementById('orgActiveCPanel');
    let activeBId = null;

    async function openBBranch(bNode, bLabel) {
        if (activeBId === bNode.id && !cPanel.classList.contains('d-none')) {
            cPanel.classList.add('d-none');
            activeBId = null;
            return;
        }
        activeBId = bNode.id;
        cPanel.classList.remove('d-none');
        cPanel.innerHTML = `<div class="text-center text-secondary small py-2"><span class="spinner-border spinner-border-sm me-2"></span>Loading ${bLabel} C-Tier channel partners…</div>`;

        const cRes   = await fetch('/superadmin/hierarchy/children/' + bNode.id, { credentials: 'same-origin' });
        const cData  = await cRes.json();
        const cNodes = (cData.ok && cData.nodes) ? cData.nodes : [];

        cPanel.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="small fw-bold text-white"><span class="badge bg-success me-2">${bLabel}</span>${bNode.name} — ${cNodes.length} C-Tier Channel Partners</div>
                <button type="button" class="btn btn-sm btn-outline-light py-0 px-2 rounded-pill" id="btnCloseCPanel" style="font-size:0.72rem;">Collapse ×</button>
            </div>
            <div class="org-c-grid" id="orgCGrid"></div>
        `;
        cPanel.querySelector('#btnCloseCPanel').addEventListener('click', () => {
            cPanel.classList.add('d-none');
            activeBId = null;
        });

        const grid = cPanel.querySelector('#orgCGrid');
        if (!cNodes.length) {
            grid.innerHTML = '<div class="text-secondary small">No C-Tier channel partners under this branch yet.</div>';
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

    if (!bNodes.length) {
        bRow.innerHTML = '<div class="text-secondary small px-4 py-2">No B-Tier channel partners under this branch yet.</div>';
        return;
    }

    bNodes.forEach((bNode, bIdx) => {
        const bLabel = bNode.code || ('KCP-' + String(bIdx + 1).padStart(2, '0'));
        const col = document.createElement('div');
        col.className = 'org-b-col';
        col.innerHTML = `
            <div class="org-b-stem"></div>
            <div class="org-box-b" data-search="${(bNode.name + ' ' + bNode.code).toLowerCase()}" title="${bNode.name} (${bNode.direct_count} KBA)">
                ${bLabel}
                <div style="font-size:0.62rem;opacity:0.85;font-weight:500;">${bNode.direct_count} KBA</div>
            </div>
        `;
        bRow.appendChild(col);

        const bBtn = col.querySelector('.org-box-b');
        bBtn.addEventListener('click', () => {
            inspectNode(bNode, bBtn);
            openBBranch(bNode, bLabel);
        });
    });
}

async function buildOrgChart() {
    orgWrap.innerHTML = '<div class="text-center text-secondary small py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading hierarchy diagram…</div>';
    const rootRes  = await fetch('/superadmin/hierarchy/children/0', { credentials: 'same-origin' });
    const rootData = await rootRes.json();
    const aNodes   = (rootData.ok && rootData.nodes) ? rootData.nodes : [];

    if (!aNodes.length) {
        orgWrap.innerHTML = '<div class="text-center text-secondary small py-5">No channel partners in hierarchy yet.</div>';
        return;
    }

    const defaultA = aNodes.find(n => n.tier_level === 1 && n.direct_count > 0)
        || aNodes.find(n => n.tier_level === 1)
        || aNodes[0];

    const switcher = document.getElementById('aTierSwitcher');
    if (aNodes.length > 1) {
        switcher.classList.remove('d-none');
        switcher.classList.add('d-flex');
        switcher.innerHTML = '';
        aNodes.forEach((node) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm rounded-pill ' + (node.id === defaultA.id ? 'btn-primary' : 'btn-outline-light');
            btn.textContent = `${node.name} (${node.direct_count})`;
            btn.addEventListener('click', () => {
                switcher.querySelectorAll('button').forEach(b => b.className = 'btn btn-sm rounded-pill btn-outline-light');
                btn.className = 'btn btn-sm rounded-pill btn-primary';
                renderOrgForANode(node);
            });
            switcher.appendChild(btn);
        });
    } else {
        switcher.classList.add('d-none');
    }

    await renderOrgForANode(defaultA);
}

loadChildren(0, document.getElementById('hierarchyTreeRoot'));
buildOrgChart();
</script>
</body>
</html>
