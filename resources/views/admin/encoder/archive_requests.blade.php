<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archive Requests | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body class="encoder-module">
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0">Archives</h4>
                <small class="text-muted">Archive / Restore Requests: Barangay reports about deceased, transferred or restored seniors. You implement them in the system.</small>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        @include('partials.archive_tabs', ['active' => 'requests'])
        @if(session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}</div>
        @endif

        @include('partials.archive_requests_table', [
            'requests' => $requests,
            'canDecide' => true,
            'approveRoute' => 'admin.encoder.archive_requests.approve',
            'rejectRoute' => 'admin.encoder.archive_requests.reject',
        ])
    </div>
</main>
</body>
</html>
