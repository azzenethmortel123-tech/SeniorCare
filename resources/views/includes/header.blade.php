<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SeniorCare E-Services System')</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">

    {{-- CSS Libraries --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}">

    <style>
        :root {
            --pub-cream: #f7f1e3;
            --pub-card: #fffdf7;
            --pub-green: #183324;
            --pub-green-2: #1f4d33;
            --pub-gold: #c9a24a;
            --pub-gold-text: #7a5c1c;
            --pub-line: #e8dec4;
            --pub-ink: #1e2b22;
            --pub-muted: #55604f;
            --pub-serif: 'Cormorant Garamond', Georgia, 'Times New Roman', serif;
        }
        body {
            margin: 0;
            background: var(--pub-cream);
            color: var(--pub-ink);
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        h1, h2, h3 { font-family: var(--pub-serif); font-weight: 600; }
        a { color: var(--pub-gold-text); }
        a:hover { color: var(--pub-green); }

        .sc-navbar { background: var(--pub-green); border-bottom: 4px solid var(--pub-gold); padding: .85rem 0; }
        .sc-navbar .container { max-width: 1240px; }
        .sc-navbar .navbar-brand { display: flex; gap: 14px; align-items: center; color: var(--pub-cream) !important; font-family: var(--pub-serif); font-size: clamp(1.25rem, 1rem + 1vw, 1.75rem); font-weight: 600; white-space: normal; line-height: 1.1; }
        .sc-navbar .navbar-brand em { color: var(--pub-gold); font-style: normal; }
        .sc-navbar .brand-icon { display: grid; flex: 0 0 46px; width: 46px; height: 46px; place-items: center; overflow: hidden; border: 2px solid var(--pub-gold); border-radius: 12px; background: var(--pub-cream); }
        .sc-navbar .brand-icon img { width: 100%; height: 100%; object-fit: contain; }
        .sc-navbar .nav-link { padding: .85rem 1.2rem !important; border-radius: 10px; color: #e9e1cc !important; font-size: .8rem; font-weight: 600; letter-spacing: .12em; }
        .sc-navbar .nav-link:hover, .sc-navbar .nav-link.active { background: rgba(247, 241, 227, .12); color: var(--pub-cream) !important; }
        .sc-navbar .navbar-toggler { border: 1px solid rgba(247, 241, 227, .3); }
        .sc-navbar .navbar-toggler:focus { box-shadow: 0 0 0 3px rgba(201, 162, 74, .45); }
        @media (max-width: 991.98px) {
            .sc-navbar .container { flex-wrap: wrap; }
            .sc-navbar .navbar-brand { max-width: calc(100% - 64px); margin-right: 0; font-size: 1.15rem; }
            .sc-navbar .brand-icon { flex-basis: 38px; width: 38px; height: 38px; border-radius: 10px; }
        }
        a:focus-visible, button:focus-visible, input:focus-visible { outline: 3px solid var(--pub-gold) !important; outline-offset: 3px !important; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sc-navbar sticky-top" aria-label="Main">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">
            <span class="brand-icon"><img src="{{ osca_logo() }}" alt=""></span>
            <span>SeniorCare <em>E-Services</em> System</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1 text-center py-3 py-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">HOME</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('services') ? 'active' : '' }}" href="{{ url('services') }}">SERVICES</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('osca') ? 'active' : '' }}" href="{{ url('osca') }}">OSCA</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('about') ? 'active' : '' }}" href="{{ url('about') }}">ABOUT</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
</main>
