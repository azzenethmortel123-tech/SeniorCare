<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | OSCA Head</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin:0; background:var(--os-ivory, #f4f6f9); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.88rem; }
        .main-workspace { margin-left:260px; min-height:100vh; padding-bottom:24px; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 28px; background:#fff; border-bottom:1px solid var(--os-border-strong, #cbd5e1); }
        .dashboard-container { padding:20px 28px; }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
        /* Phones: the title and the bell stay on the first row; the page buttons go on a row under them. */
        @media (max-width: 575.98px) {
            html body header.workspace-banner:has(.osca-page-actions) { flex-wrap: wrap !important; row-gap: 8px; }
            html body header.workspace-banner:has(.osca-page-actions) > :first-child { flex: 1 1 0 !important; }
            html body header.workspace-banner:has(.osca-page-actions) > :last-child { display: contents !important; }
            html body header.workspace-banner .osca-page-actions { order: 2; flex: 1 1 100%; }
        }
    </style>
    @stack('styles')
</head>
<body class="@yield('body_class')">
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list fs-5"></i></button>
                <div><h5 class="fw-bold mb-0">@yield('page_title')</h5><small class="text-muted">@yield('page_subtitle')</small></div>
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
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @yield('content')
        </div>
    </main>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
        });
    </script>
    @stack('scripts')
</body>
</html>
