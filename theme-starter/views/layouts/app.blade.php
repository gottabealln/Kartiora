<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $kt->page['title'] ?? $kt->store['name'] }}</title>
    <link rel="stylesheet" href="{{ theme_asset('theme.css') }}">
</head>
<body class="kt kt-{{ $kt->theme['slug'] ?? 'starter' }}" data-theme="{{ e($kt->theme['slug'] ?? 'starter') }}" style="{{ $kt->cssVars() }}">
    @if($kt->setting('show_announcement_bar', true))
        <div class="kt-announcement">{{ $kt->setting('announcement_text', $kt->store['shipping_note']) }}</div>
    @endif

    <header class="kt-header">
        <div class="kt-container kt-header-inner">
            <a href="/store/{{ $kt->store['slug'] }}" class="kt-brand">{{ $kt->store['name'] }}</a>
            <nav class="kt-nav">
                @foreach($kt->menu as $navItem)
                    <a href="{{ $navItem['url'] }}" class="kt-nav-link">{{ $navItem['label'] }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="kt-container kt-main">
        @yield('kt_content')
    </main>

    <footer class="kt-footer">
        <div class="kt-container">{{ $kt->store['name'] }} · {{ $kt->store['tagline'] }}</div>
    </footer>

    <script src="{{ theme_asset('theme.js') }}" defer></script>
</body>
</html>
