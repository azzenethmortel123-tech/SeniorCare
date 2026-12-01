<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SeniorCare E-Services System')</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/osca-logo.png') }}">

    {{-- CSS Libraries --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}">

    <style>
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #0f172a;
        }

        .sc-navbar {
            background: linear-gradient(135deg, #123015 0%, #1e4d23 100%);
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            padding: 0.75rem 0;
        }

        .sc-navbar .navbar-brand {
            font-weight: 800;
            letter-spacing: -0.2px;
            font-size: 1.25rem;
            color: #ffffff !important;
        }

        .sc-navbar .brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(217, 119, 6, 0.2);
            border: 1px solid rgba(217, 119, 6, 0.45);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #f59e0b;
            font-size: 1.15rem;
        }

        .sc-navbar .brand-icon img { width: 100%; height: 100%; object-fit: contain; border-radius: inherit; }

        .sc-navbar .nav-link {
            color: rgba(255,255,255,0.85) !important;
            font-weight: 600;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.2s ease-in-out;
        }

        .sc-navbar .nav-link:hover,
        .sc-navbar .nav-link.active {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.12);
        }

        .sc-navbar .btn-logout {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fecaca !important;
            font-weight: 600;
            font-size: 0.82rem;
            padding: 0.45rem 1rem !important;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .sc-navbar .btn-logout:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        }

        .sc-navbar .navbar-toggler {
            border: 1px solid rgba(255,255,255,0.2);
            padding: 0.4rem 0.6rem;
        }

        .sc-navbar .navbar-toggler:focus {
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.35);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sc-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span class="brand-icon shadow-sm"><img src="{{ asset('assets/img/osca-logo.png') }}" alt="SeniorCare E-Services System logo"></span>
            <span>SeniorCare E-Services System</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1 text-center py-3 py-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">HOME</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('services') ? 'active' : '' }}" href="{{ url('services') }}">SERVICES</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('osca') ? 'active' : '' }}" href="{{ url('osca') }}">OSCA</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('about') ? 'active' : '' }}" href="{{ url('about') }}">ABOUT</a>
                </li>

            </ul>
        </div>
    </div>
</nav>

<main>
