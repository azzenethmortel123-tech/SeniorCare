<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masterlist Submissions - SeniorCare</title>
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
                    <h1>Masterlist Submissions</h1>
                    <p>Monitor the masterlists the Encoder submitted to the LGU and the LGU response.</p>
                </div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>

        <div class="dashboard-container">
            <section class="osca-stat-grid" aria-label="Submission summary">
                <div class="osca-stat">
                    <span class="osca-stat-icon"><i class="bi bi-inboxes-fill"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['total']) }}</span><span class="osca-stat-label d-block">Kabuuang submission</span></span>
                </div>
                <div class="osca-stat tone-gold">
                    <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['submitted']) }}</span><span class="osca-stat-label d-block">Waiting for LGU</span></span>
                </div>
                <div class="osca-stat tone-green">
                    <span class="osca-stat-icon"><i class="bi bi-check2-circle"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['acknowledged']) }}</span><span class="osca-stat-label d-block">Acknowledged by LGU</span></span>
                </div>
                <div class="osca-stat tone-red">
                    <span class="osca-stat-icon"><i class="bi bi-arrow-counterclockwise"></i></span>
                    <span><span class="osca-stat-value d-block">{{ number_format($stats['returned']) }}</span><span class="osca-stat-label d-block">Returned for correction</span></span>
                </div>
            </section>

            @include('partials.masterlist.history', [
                'indexRoute' => 'admin.head.masterlists',
                'showRoute' => 'admin.head.masterlists.show',
                'downloadRoute' => 'admin.head.masterlists.download',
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
