<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Dynamic Themes Manager â€” Kartiora Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-xl d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <a href="/superadmin/overview" class="btn btn-sm btn-light border rounded-pill px-3">â† Super Admin</a>
            <span class="fw-bold">Dynamic Storefront Themes</span>
        </div>
        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary">Contract v1</span>
    </div>
</header>

<main class="container-xl py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif

    <!-- Upload Theme Zip -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h2 class="h6 fw-bold mb-2"><i class="bi bi-cloud-arrow-up-fill text-primary me-2"></i>Upload Theme Package (.zip)</h2>
        <p class="small text-muted mb-3">Zip must contain <code>theme.json</code> at top level. Every upload is scanned for zip-slip, forbidden Blade/PHP directives, SVG scripts, reserved names, and test-rendered before installing as <strong>Draft</strong>.</p>
        <form method="POST" action="/superadmin/themes/upload" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-center">
            @csrf
            <input type="file" name="theme_zip" accept=".zip" class="form-control form-control-sm" style="max-width:340px;" required>
            <button class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">Validate &amp; Install Theme</button>
        </form>
    </div>

    <!-- Installed Themes -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h2 class="h6 fw-bold mb-3">Installed Themes ({{ $themes->count() }})</h2>
        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-0">
                <thead class="table-light"><tr><th>Theme</th><th>Version</th><th>Contract</th><th>Status</th><th>Stores</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($themes as $t)
                        <tr>
                            <td>
                                <strong>{{ $t->name }}</strong>
                                @if($t->is_default)<span class="badge bg-primary ms-1">Default</span>@endif
                                <div class="font-monospace text-muted" style="font-size:0.72rem;">{{ $t->slug }}</div>
                            </td>
                            <td class="font-monospace">v{{ $t->version }}</td>
                            <td>v{{ $t->contract }}</td>
                            <td><span class="badge bg-{{ $t->status === 'active' ? 'success' : ($t->status === 'draft' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($t->status) }}</span></td>
                            <td>{{ (int) ($usage[$t->id] ?? 0) }}</td>
                            <td class="text-nowrap">
                                <a href="/superadmin/themes/{{ $t->id }}/preview" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2 me-1">Preview</a>
                                @if($t->status !== 'active')
                                    <form method="POST" action="/superadmin/themes/{{ $t->id }}/activate" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-success rounded-pill py-0 px-2 me-1">Activate</button>
                                    </form>
                                @else
                                    <form method="POST" action="/superadmin/themes/{{ $t->id }}/disable" class="d-inline" onsubmit="return confirm('Disable this theme? Affected stores will move to the default theme.');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2">Disable</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-3">No dynamic themes installed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Install Logs -->
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h2 class="h6 fw-bold mb-3">Theme Install &amp; Validation Logs</h2>
        <div class="table-responsive">
            <table class="table table-sm small mb-0">
                <thead class="table-light"><tr><th>Time</th><th>Slug / Version</th><th>Result</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse($logs as $l)
                        <tr>
                            <td>{{ $l->created_at }}</td>
                            <td class="font-monospace">{{ $l->slug ?: 'â€”' }} {{ $l->version ? 'v'.$l->version : '' }}</td>
                            <td><span class="badge bg-{{ $l->result === 'success' ? 'success' : 'danger' }}">{{ $l->result }}</span></td>
                            <td class="text-muted">{{ !empty($l->errors) ? implode('; ', $l->errors) : (!empty($l->warnings) ? 'Warnings: '.implode('; ', $l->warnings) : 'Passed all security & render checks') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted text-center py-2">No install logs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>
