<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
        /* Phones: the title and the bell stay on the first row; the page buttons go on a row under them. */
        @media (max-width: 575.98px) {
            html body header.workspace-banner:has(.osca-page-actions) { flex-wrap: wrap !important; row-gap: 8px; }
            html body header.workspace-banner:has(.osca-page-actions) > :first-child { flex: 1 1 0 !important; }
            html body header.workspace-banner:has(.osca-page-actions) > :last-child { display: contents !important; }
            html body header.workspace-banner .osca-page-actions { order: 2; flex: 1 1 100%; }
        }
        @include('admin.encoder.partials.sidebar-styles')
    </style>
    @yield('styles')
</head>
<body class="encoder-module @yield('body_class')">
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0">@yield('page_title')</h4>
                <small class="text-muted">@yield('page_subtitle')</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
            @hasSection('page_actions')
                <div class="osca-page-actions d-flex align-items-center gap-2 flex-wrap">@yield('page_actions')</div>
            @endif
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </div>
    </header>

    <div class="dashboard-container">
        @if(session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}</div>
        @endif
        @yield('content')
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        const toggle = document.getElementById('sidebarToggle');
        if (!toggle) return;
        toggle.addEventListener('click', function () {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
            document.getElementById('sidebarMobileBackdrop')?.classList.toggle('show');
        });
    })();
</script>
@yield('scripts')
</body>
</html>
