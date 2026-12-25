<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Customize {{ $theme->name }} â€” {{ $vendor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<header class="bg-white border-bottom py-2 px-3 sticky-top">
    <div class="container-xl d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <a href="/admin/themes" class="btn btn-sm btn-light border rounded-pill px-3">â† Themes</a>
            <span class="fw-bold">Customize {{ $theme->name }}</span>
        </div>
        <a href="/store/{{ urlencode($vendor->subdomain) }}" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3">View Live Store</a>
    </div>
</header>

<main class="container-xl py-4">
    @if(!empty($flash))
        <div class="alert alert-{{ $flash['type'] ?? 'info' }} rounded-4 small fw-semibold">{{ $flash['msg'] ?? '' }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h6 fw-bold mb-3">Theme Settings</h2>
                <form method="POST" action="/admin/themes/{{ $theme->id }}/customize">
                    @csrf
                    @foreach($theme->settingsSchema() as $field)
                        @php
                            $k = $field['key'];
                            $type = $field['type'] ?? 'text';
                            $val = $settings[$k] ?? ($field['default'] ?? '');
                        @endphp
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ $field['label'] ?? $k }}</label>
                            @if($type === 'color')
                                <input type="color" name="settings[{{ $k }}]" value="{{ $val }}" class="form-control form-control-color">
                            @elseif($type === 'boolean')
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="settings[{{ $k }}]" value="1" class="form-check-input" {{ $val ? 'checked' : '' }}>
                                </div>
                            @elseif($type === 'textarea')
                                <textarea name="settings[{{ $k }}]" rows="3" class="form-control form-control-sm">{{ $val }}</textarea>
                            @elseif($type === 'number')
                                <input type="number" name="settings[{{ $k }}]" value="{{ $val }}" class="form-control form-control-sm">
                            @elseif($type === 'select')
                                <select name="settings[{{ $k }}]" class="form-select form-select-sm">
                                    @foreach(($field['options'] ?? []) as $opt)
                                        <option value="{{ $opt }}" {{ $val === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="settings[{{ $k }}]" value="{{ $val }}" class="form-control form-control-sm">
                            @endif
                        </div>
                    @endforeach
                    <button class="btn btn-primary rounded-pill w-100 fw-semibold">Save Customizations</button>
                </form>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="height:680px;">
                <iframe src="/admin/themes/{{ $theme->id }}/preview" sandbox="allow-same-origin allow-scripts" style="width:100%;height:100%;border:0;"></iframe>
            </div>
        </div>
    </div>
</main>
</body>
</html>
