<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archive Requests | OSCA Head</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin:0; background:var(--os-ivory, #f4f6f9); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.88rem; }
        .main-workspace { margin-left:260px; min-height:100vh; padding-bottom:24px; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--os-border-strong, #cbd5e1); }
        .dashboard-container { padding:20px 28px; }
        .request-card { border:1px solid var(--os-border-strong, #cbd5e1); background:#fff; }
        .request-table { width:100%; border-collapse:collapse; font-size:.8rem; }
        .request-table th,.request-table td { padding:9px; border:1px solid var(--os-beige, #e2e8f0); vertical-align:middle; }
        .request-table th { background:var(--os-ivory-2, #f8fafc); color:var(--os-text-soft, #334155); font-size:.78rem; text-transform:uppercase; white-space:nowrap; }
        .request-table tbody tr:nth-child(even) { background:var(--os-ivory-2, #fafafa); }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-5"></i></button>
                <div><h5 class="fw-bold mb-0">Archives</h5><small class="text-muted">Archive / Restore Requests: monitoring; the Encoder implements Barangay reports</small></div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="dashboard-container">
            @include('partials.archive_tabs', ['active' => 'requests'])
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @include('partials.archive_requests_table', ['requests' => $requests, 'canDecide' => false])
        </div>
    </main>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
        });
    </script>
</body>
</html>
