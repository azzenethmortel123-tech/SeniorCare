<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { margin: 0; background: #f1f5f1; color: #0f172a; }
        .hr-bar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 16px; border-bottom: 3px solid #c9a227; background: #17381a; color: #fff; }
        .hr-bar img { width: 36px; height: 36px; border-radius: 50%; background: #fff; }
        .hr-bar h1 { margin: 0; font-size: 1.05rem; font-weight: 700; }
        .hr-bar h1 small { display: block; color: #cfe3d1; font-size: .78rem; font-weight: 400; }
        .hr-bar .spacer { flex: 1 1 auto; }
        .hr-bar .btn { border-color: rgba(255,255,255,.4); color: #fff; }
        .hr-bar .btn:hover { background: rgba(255,255,255,.12); }
        main { max-width: 1180px; margin: 0 auto; padding: 18px 16px 40px; }
    </style>
</head>
<body>
    <header class="hr-bar">
        <img src="{{ osca_logo() }}" alt="">
        <h1>@yield('heading')<small>@yield('subheading')</small></h1>
        <span class="spacer"></span>
        <div data-profile-slot></div>
        @yield('bar_actions')
    </header>
    <main>
        @yield('content')
    </main>
</body>
</html>
