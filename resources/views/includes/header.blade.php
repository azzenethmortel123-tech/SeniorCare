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
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-tokens.css') }}?v=20261216a">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216a">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216a">

    <style>
        :root {
            /* Public pages use the shared palette (assets/css/osca-tokens.css). */
            --pub-cream: var(--os-ivory);
            --pub-card: #fff;
            --pub-green: var(--os-forest);
            --pub-green-2: var(--os-forest-2);
            --pub-gold: var(--os-amber);
            --pub-gold-text: var(--os-gold);
            --pub-line: var(--os-beige);
            --pub-ink: var(--os-text);
            --pub-muted: var(--os-text-2);
            --pub-serif: 'Atkinson Hyperlegible', Arial, sans-serif;
        }
        body {
            margin: 0;
            background: var(--pub-cream);
            color: var(--pub-ink);
            font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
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
        .sc-navbar .nav-link { padding: .85rem 1.2rem !important; border-radius: 10px; color: #EAE3D2 !important; font-size: .8rem; font-weight: 600; letter-spacing: .12em; }
        .sc-navbar .nav-link:hover, .sc-navbar .nav-link.active { background: rgba(247, 241, 227, .12); color: var(--pub-cream) !important; }
        .sc-navbar .navbar-toggler { border: 1px solid rgba(247, 241, 227, .3); }
        .sc-navbar .navbar-toggler:focus { box-shadow: 0 0 0 3px rgba(212, 154, 58, .45); }
        @media (max-width: 991.98px) {
            .sc-navbar .container { flex-wrap: wrap; }
            .sc-navbar .navbar-brand { max-width: calc(100% - 64px); margin-right: 0; font-size: 1.15rem; }
            .sc-navbar .brand-icon { flex-basis: 38px; width: 38px; height: 38px; border-radius: 10px; }
        }
        .sc-navbar .nav-cta { display: inline-flex; gap: 8px; align-items: center; min-height: 44px; padding: .55rem 1.1rem; border: 1px solid rgba(247, 243, 233, .45); border-radius: 10px; color: var(--pub-cream); font-size: .85rem; font-weight: 700; letter-spacing: .04em; text-decoration: none; white-space: nowrap; }
        .sc-navbar .nav-cta:hover { border-color: var(--pub-cream); background: rgba(247, 243, 233, .1); color: #fff; }
        .sc-navbar .nav-cta.is-solid { border-color: var(--pub-cream); background: var(--pub-cream); color: var(--pub-green); }
        .sc-navbar .nav-cta.is-solid:hover { background: #fff; color: var(--pub-green); }
        @media (max-width: 991.98px) { .sc-navbar .nav-ctas { justify-content: center; padding-bottom: .75rem; } }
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
            {{-- The home page has these in its hero; the other public pages get them here. --}}
            @unless(request()->is('/'))
                <div class="nav-ctas d-flex gap-2 ms-lg-3">
                    <a class="nav-cta" href="{{ route('login.choice') }}"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Log In</a>
                    <a class="nav-cta is-solid" href="{{ route('senior.register') }}"><i class="bi bi-person-plus" aria-hidden="true"></i>Register</a>
                </div>
            @endunless
        </div>
    </div>
</nav>

<main>
</main>
