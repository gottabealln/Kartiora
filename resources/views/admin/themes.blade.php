<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Storefront Themes â€” {{ $vendor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-xl d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <a href="/admin/store" class="btn btn-sm btn-light border rounded-pill px-3">â† Store Studio</a>
            <span class="fw-bold">Dynamic Storefront Themes</span>
        </div>
        <a href="/store/{{ urlencode($vendor->subdomain) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">Visit Live Store</a>
    </div>
</header>

<main class="container-xl py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif

    <div class="row g-4">
        @forelse($themes as $t)
            @php $isSelected = ((int) $vendor->theme_id === (int) $t->id); @endphp
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 {{ $isSelected ? 'border border-2 border-primary' : '' }}">
                    <div style="height:180px;background:#E2E8F0;overflow:hidden;">
                        @if($t->preview_path)
                            <img src="{{ $t->preview_path }}" alt="{{ $t->name }}" class="w-100 h-100 object-fit-cover">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted small">Preview Available</div>
                        @endif
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h2 class="h6 fw-bold mb-0">{{ $t->name }}</h2>
                            @if($isSelected)<span class="badge rounded-pill bg-primary">Active</span>@endif
                        </div>
                        <div class="small text-muted mb-3 font-monospace">v{{ $t->version }} Â· {{ $t->slug }}</div>
                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="openSandboxPreview({{ $t->id }}, @json($t->name))">Preview</button>
                            @if($isSelected)
                                <a href="/admin/themes/{{ $t->id }}/customize" class="btn btn-sm btn-primary rounded-pill px-3">Customize</a>
                            @else
                                <form method="POST" action="/admin/themes/{{ $t->id }}/select" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-primary rounded-pill px-3">Select</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-info rounded-4">No active dynamic themes published yet.</div></div>
        @endforelse
    </div>
</main>

<!-- Sandboxed Iframe Preview Modal -->
<div class="modal fade" id="themePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold mb-0">Sandboxed Theme Preview â€” <span id="tpTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="height:75vh;">
                <iframe id="tpFrame" sandbox="allow-same-origin allow-scripts" style="width:100%;height:100%;border:0;"></iframe>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function openSandboxPreview(id, name) {
    document.getElementById('tpTitle').textContent = name;
    document.getElementById('tpFrame').src = '/admin/themes/' + id + '/preview';
    new bootstrap.Modal(document.getElementById('themePreviewModal')).show();
}
</script>
</body>
</html>
