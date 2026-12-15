{{--
    Page with the OSCA Head or Encoder sidebar, for pages shared by several roles (see layouts.admin_role).
    Sections: title, page_title, page_subtitle, topbar_actions, content.
--}}
@php $isEncoder = session('role') === 'encoder'; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; background: #f4f6f1; color: var(--os-text, #0f172a); font-family: Arial, Helvetica, sans-serif; }
        .main-workspace { min-height: 100vh; margin-left: 260px; padding-bottom: 24px; }
        .workspace-banner { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 28px; border-bottom: 1px solid #dfe6dc; background: #fff; }
        .workspace-banner h4 { margin: 0; color: var(--os-forest-2, #1f4d33); font-size: 1.35rem; font-weight: 700; }
        .dashboard-container { padding: 20px 28px; }
        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 12px 15px; }
            .dashboard-container { padding: 15px; }
        }
        @if($isEncoder)
            @include('admin.encoder.partials.sidebar-styles')
        @endif
    </style>
    @stack('styles')
</head>
<body class="{{ $isEncoder ? 'encoder-module' : '' }}">
    @include($isEncoder ? 'admin.encoder.partials.sidebar' : 'admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list fs-5"></i></button>
                <div>
                    <h4>@yield('page_title')</h4>
                    <small class="text-muted">@yield('page_subtitle')</small>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @yield('topbar_actions')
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
        });
    </script>
    @stack('scripts')
</body>
</html>
