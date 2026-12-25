<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>New Support Ticket â€” {{ $req['brand_title'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F4F7FC; color: #0F172A; font-family: 'Inter', -apple-system, sans-serif; }
        .sup-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; }
        .drop-zone {
            border: 2px dashed #CBD5E1; border-radius: 14px; padding: 18px;
            text-align: center; background: #F8FAFC; cursor: pointer; transition: all .15s;
        }
        .drop-zone.dragover { border-color: #003B95; background: #EEF4FF; }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body>
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $req['base_path'] }}" class="btn btn-sm btn-light border rounded-pill">â† Back to Support</a>
            <span class="fw-bold">Submit a Ticket</span>
        </div>
        <span class="small text-muted" id="draftStatus"></span>
    </div>
</header>

<main class="container py-4" style="max-width: 880px;">
    @if($errors->any())
        <div class="alert alert-danger rounded-4 border-0 small">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="sup-card p-4">
        <form method="POST" action="{{ $req['base_path'] }}/tickets" enctype="multipart/form-data" id="ticketForm">
            @csrf
            <input type="hidden" name="idempotency_key" id="idempKey" value="">
            <input type="hidden" name="technical_context_json" id="techContextJson" value="">

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Request Type *</label>
                    <select name="type" id="ticketType" class="form-select" required>
                        <option value="question" {{ old('type', $prefillType) === 'question' ? 'selected' : '' }}>Question / How-to</option>
                        <option value="bug" {{ old('type', $prefillType) === 'bug' ? 'selected' : '' }}>Bug Report</option>
                        <option value="billing" {{ old('type', $prefillType) === 'billing' ? 'selected' : '' }}>Billing / Payout Issue</option>
                        <option value="account" {{ old('type', $prefillType) === 'account' ? 'selected' : '' }}>Account / Access Issue</option>
                        <option value="feature" {{ old('type', $prefillType) === 'feature' ? 'selected' : '' }}>Feature Request</option>
                        <option value="other" {{ old('type', $prefillType) === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category_id" id="categorySelect" class="form-select">
                        <option value="">Select categoryâ€¦</option>
                        @foreach($categories->whereNull('parent_id') as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Suggested Priority</label>
                    <select name="user_priority_suggestion" class="form-select">
                        <option value="normal" selected>Normal</option>
                        <option value="low">Low</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent (Blocking Work)</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Subject *</label>
                <input type="text" name="subject" id="ticketSubject" class="form-control" required minlength="4" maxlength="240"
                       placeholder="Brief summary of your issue or question" value="{{ old('subject') }}">
                <!-- Live Duplicate & KB Deflection Box -->
                <div id="suggestBox" class="d-none mt-2 p-3 rounded-4 border" style="background:#FFFBEB;border-color:#FDE68A !important;">
                    <div class="small fw-bold text-dark mb-1"><i class="bi bi-lightbulb-fill text-warning me-1"></i>Possible Matches Before You Submit</div>
                    <div id="suggestContent" class="small"></div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Description * <span class="text-muted fw-normal">(Supports Markdown: **bold**, `code`, - lists)</span></label>
                <textarea name="description" id="ticketDesc" rows="5" class="form-control" required minlength="10"
                          placeholder="Describe what you need help with in detailâ€¦">{{ old('description') }}</textarea>
            </div>

            <!-- Conditional Bug Report Fields -->
            <div id="bugFieldsWrap" class="p-3 rounded-4 border mb-3 {{ old('type', $prefillType) === 'bug' ? '' : 'd-none' }}" style="background:#FFF8F6;border-color:#FECACA !important;">
                <div class="fw-bold small text-danger mb-2"><i class="bi bi-bug-fill me-1"></i>Bug Report Details</div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Affected Page URL</label>
                        <input type="text" name="affected_url" id="affectedUrl" class="form-control form-control-sm"
                               value="{{ old('affected_url', $prefillUrl) }}" placeholder="https://...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">How Often?</label>
                        <select name="frequency" class="form-select form-select-sm">
                            <option value="always">Always</option>
                            <option value="sometimes">Sometimes</option>
                            <option value="once">Happened Once</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Impact / Severity</label>
                        <select name="bug_severity" class="form-select form-select-sm">
                            <option value="s2">Major (S2)</option>
                            <option value="s1">Cannot Work (S1)</option>
                            <option value="s3">Minor (S3)</option>
                            <option value="s4">Cosmetic (S4)</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Steps to Reproduce</label>
                    <textarea name="steps_to_reproduce" rows="2" class="form-control form-control-sm" placeholder="1. Go to...&#10;2. Click on...&#10;3. See error">{{ old('steps_to_reproduce') }}</textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Expected Result</label>
                        <textarea name="expected_result" rows="2" class="form-control form-control-sm">{{ old('expected_result') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Actual Result</label>
                        <textarea name="actual_result" rows="2" class="form-control form-control-sm">{{ old('actual_result') }}</textarea>
                    </div>
                </div>
                <div class="form-check small">
                    <input class="form-check-input" type="checkbox" name="started_after_change" value="1" id="startedAfter">
                    <label class="form-check-label" for="startedAfter">This started happening right after a recent change or update</label>
                </div>
            </div>

            @if($knownIssues->isNotEmpty())
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Related to a Known Issue? (Optional)</label>
                    <select name="known_issue_id" class="form-select form-select-sm">
                        <option value="">None</option>
                        @foreach($knownIssues as $ki)
                            <option value="{{ $ki->id }}">{{ $ki->title }} ({{ ucfirst($ki->status) }})</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Attachments (Drag & Drop + Paste Screenshot) -->
            <div class="mb-3">
                <label class="form-label small fw-semibold">Attachments <span class="text-muted fw-normal">(PNG, JPG, WebP, PDF, LOG, TXT, MP4, WebM Â· max 5 files, 10MB each)</span></label>
                <div class="drop-zone" id="dropZone">
                    <i class="bi bi-cloud-arrow-up fs-4 text-primary d-block"></i>
                    <div class="small fw-semibold">Drag &amp; drop files here, click to browse, or press <kbd>Ctrl+V</kbd> to paste a screenshot</div>
                    <input type="file" name="attachments[]" id="fileInput" multiple class="d-none" accept=".png,.jpg,.jpeg,.webp,.gif,.pdf,.txt,.log,.csv,.mp4,.webm">
                    <div id="fileList" class="small text-muted mt-2"></div>
                </div>
            </div>

            <!-- Transparent Automatic Technical Context Capture with Consent -->
            <div class="p-3 rounded-4 border bg-light mb-4">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="context_consent" value="1" id="ctxConsent" checked>
                    <label class="form-check-label small fw-semibold" for="ctxConsent">
                        Include technical diagnostics (browser, OS, screen size, current URL, timezone) to help resolve faster
                    </label>
                </div>
                <pre id="ctxPreview" class="bg-white border rounded-3 p-2 small text-muted mb-0" style="max-height:110px;overflow:auto;font-size:0.72rem;"></pre>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ $req['base_path'] }}" class="btn btn-light border rounded-pill px-4">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold" id="btnSubmitTicket">
                    <i class="bi bi-send-fill me-1"></i>Submit Ticket
                </button>
            </div>
        </form>
    </div>
</main>

<script>
// 1. Idempotency key & double-submit protection
const idempKey = 'kt_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
document.getElementById('idempKey').value = idempKey;

// 2. Toggle bug fields
const typeSel = document.getElementById('ticketType');
const bugWrap = document.getElementById('bugFieldsWrap');
typeSel.addEventListener('change', () => bugWrap.classList.toggle('d-none', typeSel.value !== 'bug'));

// 3. Automatic Technical Context Capture (no secrets/passwords/tokens)
const capturedCtx = {
    browser: navigator.userAgent,
    platform: navigator.platform || 'unknown',
    screen: window.screen.width + 'x' + window.screen.height,
    viewport: window.innerWidth + 'x' + window.innerHeight,
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
    timestamp: new Date().toISOString(),
    page_url: document.getElementById('affectedUrl').value || document.referrer || window.location.href,
    recent_js_errors: (window.__krtRecentErrors || []).slice(0, 5)
};
document.getElementById('techContextJson').value = JSON.stringify(capturedCtx);
document.getElementById('ctxPreview').textContent = JSON.stringify(capturedCtx, null, 2);

// 4. Draft Autosave
const draftKey = 'krt_support_draft_{{ $req["group"] }}_{{ $req["id"] }}';
const subEl = document.getElementById('ticketSubject');
const descEl = document.getElementById('ticketDesc');
const draftStatus = document.getElementById('draftStatus');
if (!subEl.value && !descEl.value) {
    try {
        const saved = JSON.parse(localStorage.getItem(draftKey) || 'null');
        if (saved) {
            if (saved.subject) subEl.value = saved.subject;
            if (saved.description) descEl.value = saved.description;
            draftStatus.textContent = 'Restored saved draft';
        }
    } catch (e) {}
}
function saveDraft() {
    try {
        localStorage.setItem(draftKey, JSON.stringify({ subject: subEl.value, description: descEl.value }));
        draftStatus.textContent = 'Draft saved';
    } catch (e) {}
}
subEl.addEventListener('input', saveDraft);
descEl.addEventListener('input', saveDraft);

// 5. Live Duplicate & KB Deflection
let suggestTimer = null;
subEl.addEventListener('input', () => {
    clearTimeout(suggestTimer);
    const q = subEl.value.trim();
    if (q.length < 3) { document.getElementById('suggestBox').classList.add('d-none'); return; }
    suggestTimer = setTimeout(async () => {
        try {
            const res = await fetch('{{ $req["base_path"] }}/suggest?q=' + encodeURIComponent(q), { credentials: 'same-origin' });
            const data = await res.json();
            const items = [];
            (data.articles || []).forEach(a => items.push(`<div><i class="bi bi-book text-primary me-1"></i><a href="${a.url}" target="_blank" class="fw-semibold">${a.title}</a></div>`));
            (data.tickets || []).forEach(t => items.push(`<div><i class="bi bi-ticket text-warning me-1"></i>Existing open ticket: <a href="${t.url}" class="fw-semibold">${t.ticket_number} â€” ${t.subject}</a> (${t.status})</div>`));
            const box = document.getElementById('suggestBox');
            if (items.length) {
                document.getElementById('suggestContent').innerHTML = items.join('');
                box.classList.remove('d-none');
            } else {
                box.classList.add('d-none');
            }
        } catch (e) {}
    }, 350);
});

// 6. Drag-and-drop + Paste Screenshot
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const fileList = document.getElementById('fileList');
const dt = new DataTransfer();

function renderFiles() {
    fileInput.files = dt.files;
    if (!dt.files.length) { fileList.textContent = ''; return; }
    fileList.innerHTML = Array.from(dt.files).map(f => `<span class="badge bg-white text-dark border me-1">${f.name} (${Math.round(f.size/1024)} KB)</span>`).join('');
}
dropZone.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', () => { Array.from(fileInput.files).forEach(f => dt.items.add(f)); renderFiles(); });
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
dropZone.addEventListener('drop', e => {
    e.preventDefault(); dropZone.classList.remove('dragover');
    Array.from(e.dataTransfer.files).forEach(f => dt.items.add(f)); renderFiles();
});
window.addEventListener('paste', e => {
    const items = e.clipboardData?.items || [];
    for (const it of items) {
        if (it.kind === 'file') {
            const f = it.getAsFile();
            if (f) { dt.items.add(new File([f], 'screenshot-' + Date.now() + '.png', { type: f.type || 'image/png' })); renderFiles(); }
        }
    }
});

document.getElementById('ticketForm').addEventListener('submit', () => {
    localStorage.removeItem(draftKey);
    const btn = document.getElementById('btnSubmitTicket');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submittingâ€¦';
});
</script>
</body>
</html>
