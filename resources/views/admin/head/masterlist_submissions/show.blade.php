<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $submission->reference_no }} - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; top: 0; z-index: 1020; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list"></i></button>
                <div>
                    <h1>Masterlist Submission</h1>
                    <p>{{ $submission->reference_no }} · monitoring lamang; ang LGU ang magtatala ng acknowledgment.</p>
                </div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="dashboard-container">
            @include('partials.masterlist.detail', [
                'downloadRoute' => 'admin.head.masterlists.download',
                'backRoute' => 'admin.head.masterlists',
            ])
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        document.getElementById('sidebarPanel')?.classList.toggle('show');
        document.getElementById('sidebarMobileBackdrop')?.classList.toggle('show');
    });
</script>
</body>
</html>
