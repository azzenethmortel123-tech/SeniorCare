{{-- A page opened inside a side panel (?preview=1): content only, no sidebar or page header. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | OSCA Head</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    {{-- The sidebar normally loads the shared admin styles; the panel needs them without the sidebar. --}}
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216c">
    @if(session('role') === 'head_admin')
        <link rel="stylesheet" href="{{ asset('assets/css/head-admin-ui.css') }}?v=20261216c">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261226a">
    @stack('styles')
    <style>
        body { margin: 0; }
        .dashboard-container { padding: 12px 15px 20px; }
    </style>
</head>
<body class="is-preview @yield('body_class')">
    <main class="main-workspace">
        <div class="dashboard-container">
            @yield('content')
        </div>
    </main>
    @stack('scripts')
</body>
</html>
