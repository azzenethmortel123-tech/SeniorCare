<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Records - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --sidebar-green: var(--os-forest, #18371b);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --border: var(--os-border-strong, #cbd5e1);
            --sidebar-width: 260px;
        }
        body { margin: 0; background: var(--light-bg); color: var(--text-dark); font-family: Arial, Helvetica, sans-serif; font-size: .86rem; }
        .main-workspace { margin-left: var(--sidebar-width); min-height: 100vh; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--border); }
        .dashboard-container { padding:20px 28px; }
        .sidebar-panel { background:var(--sidebar-green); height:100vh; width:var(--sidebar-width); position:fixed; top:0; left:0; display:flex; flex-direction:column; justify-content:space-between; z-index:1040; overflow:hidden; }
        .sidebar-logo-area { padding:18px 20px; border-bottom:1px solid rgba(255,255,255,.1); }
        .sidebar-brand-title { margin:0; color:#fff; font-size:1.15rem; font-weight:700; }
        .sidebar-nav { padding:12px 10px; }
        .sidebar-nav .nav-link { display:flex; align-items:center; gap:10px; margin-bottom:4px; padding:10px 14px; border-radius:4px; color:rgba(255,255,255,.8); font-size:.88rem; font-weight:600; text-decoration:none; }
        .sidebar-nav .nav-link:hover { color:#fff; background:var(--os-forest-2, #295b2e); }
        .sidebar-nav .nav-link.active { background:#fff; color:var(--sidebar-green)!important; }
        .sidebar-footer { padding:14px 16px; border-top:1px solid rgba(255,255,255,.1); }
        .btn-logout { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:8px 12px; border:1px solid rgba(239,68,68,.3); border-radius:4px; background:rgba(239,68,68,.1); color:var(--os-danger-soft, #fca5a5); font-size:.85rem; font-weight:600; text-decoration:none; }
        .btn-logout:hover { background:var(--os-danger, #ef4444); color:#fff; }
        @media (max-width:991px) { .main-workspace { margin-left:0; } .dashboard-container { padding:15px; } .workspace-banner { padding:12px 15px; } }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-5"></i></button>
                <div><h5 class="fw-bold mb-0">Archives</h5><small class="text-secondary">Archived Records: historical announcements, events, and allowance releases</small></div>
            </div>
            <div class="d-flex align-items-center gap-3"><div id="headBellWrap">@include('partials.admin_notification_bell')</div><span class="text-muted small d-none d-sm-inline">Read-only archive</span></div>
        </header>
        <div class="dashboard-container">
            @include('partials.archive_tabs', ['active' => 'records'])
            @php
                $archiveRecords = collect()
                    ->concat($archivedAnnouncements->map(fn ($item) => [
                        'type' => 'Announcement',
                        'title' => $item->title,
                        'details' => $item->purpose,
                        'location' => $item->place,
                        'date' => $item->date,
                        'status' => 'Archived',
                        'extra' => ['Audience' => $item->audience],
                        'links' => [],
                    ]))
                    ->concat($archivedEvents->map(fn ($item) => [
                        'type' => 'Event',
                        'title' => $item->title,
                        'details' => $item->description,
                        'location' => $item->target_audience ?? null,
                        'date' => $item->date,
                        'status' => 'Archived',
                        'extra' => ['Audience' => $item->target_audience ?? '—'],
                        'links' => [],
                    ]))
                    ->concat($archivedAllowances->map(fn ($item) => [
                        'type' => 'Allowance Release',
                        'title' => $item->title,
                        'details' => $item->remarks,
                        'location' => $item->barangay_name ?? 'All barangays',
                        'date' => $item->date_released,
                        'status' => 'Archived',
                        'extra' => ['Release type' => $item->category ?? 'General', 'Funding Agency' => $item->funding_agency ?? '—'],
                        'links' => [
                            ['View', route('admin.head.allowances.view', $item->id), 'bi-box-arrow-up-right'],
                            ['Print', route('admin.head.allowances.print_release', $item->id), 'bi-printer'],
                        ],
                    ]));
            @endphp
            @include('partials.archive_browser', [
                'records' => $archiveRecords,
                'filters' => [
                    ['key' => 'all', 'label' => 'All Archived', 'count' => $archiveRecords->count(), 'icon' => 'bi-archive-fill', 'tone' => 'green'],
                    ['key' => 'Announcement', 'label' => 'Announcements', 'count' => $archivedAnnouncements->count(), 'icon' => 'bi-megaphone-fill', 'tone' => 'gold'],
                    ['key' => 'Event', 'label' => 'Events', 'count' => $archivedEvents->count(), 'icon' => 'bi-calendar-event-fill', 'tone' => 'teal'],
                    ['key' => 'Allowance Release', 'label' => 'Allowance Releases', 'count' => $archivedAllowances->count(), 'icon' => 'bi-cash-stack', 'tone' => 'green'],
                ],
            ])
        </div>
    </main>
</div>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle && sidebarPanel) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
</body>
</html>
