<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Kartiora Statement')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{background:#fff;padding:24px;} .acc-card{border:1px solid #cbd5e1;border-radius:10px;}</style>
</head>
<body onload="window.print()">
    @yield('content')
</body>
</html>
