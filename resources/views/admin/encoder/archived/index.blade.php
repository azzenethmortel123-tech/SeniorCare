<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Records | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --green:var(--os-forest-2, #225026); --bg:var(--os-ivory, #f4f6f9); --border:var(--os-border-strong, #cbd5e1); --muted:var(--os-text-2, #64748b); --width:260px; }
        body { margin:0; background:var(--bg); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.86rem; }
        .main-workspace { margin-left:var(--width); min-height:100vh; }
        .workspace-banner { display:flex; justify-content:space-between; align-items:center; padding:14px 28px; border-bottom:1px solid var(--border); background:#fff; }
        .dashboard-container { padding:20px 28px; }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body>
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner"><div class="d-flex align-items-center gap-2"><button class="btn btn-light d-lg-none border" id="sidebarToggle"><i class="bi bi-list fs-5"></i></button><div><h5 class="fw-bold mb-0">Archives</h5><small class="text-muted">Archived Records: historical content and program records</small></div></div><span class="text-muted small">Read-only archive</span></header>
    <div class="dashboard-container">
        @include('partials.archive_tabs', ['active' => 'records'])
        @php
            $archiveRecords = collect($archivedRecords)->map(fn ($record) => [
                'type' => $record->type,
                'title' => $record->title,
                'details' => $record->details ?? null,
                'location' => $record->location ?? null,
                'date' => $record->date ?? null,
                'status' => $record->status ?? 'Archived',
                'extra' => (array) ($record->extra ?? []),
                'links' => [],
            ]);
        @endphp
        @include('partials.archive_browser', [
            'records' => $archiveRecords,
            'intro' => 'Records past their coverage date, including the history of archived seniors.',
            'filters' => [
                ['key' => 'all', 'label' => 'All Archived', 'count' => $archiveRecords->count(), 'icon' => 'bi-archive-fill', 'tone' => 'green'],
                ['key' => 'Announcement', 'label' => 'Announcements', 'count' => $archiveRecords->where('type', 'Announcement')->count(), 'icon' => 'bi-megaphone-fill', 'tone' => 'gold'],
                ['key' => 'Event', 'label' => 'Events', 'count' => $archiveRecords->where('type', 'Event')->count(), 'icon' => 'bi-calendar-event-fill', 'tone' => 'teal'],
                ['key' => 'Senior', 'label' => 'Senior Records', 'count' => $archiveRecords->where('type', 'Senior')->count(), 'icon' => 'bi-person-vcard-fill', 'tone' => 'green'],
                ['key' => 'Allowance Release', 'label' => 'Allowance Releases', 'count' => $archiveRecords->where('type', 'Allowance Release')->count(), 'icon' => 'bi-cash-stack', 'tone' => 'slate'],
                ['key' => 'Deceased', 'label' => 'Deceased', 'count' => $archiveRecords->where('status', 'Deceased')->count(), 'icon' => 'bi-person-x-fill', 'tone' => 'red'],
                ['key' => 'Transferred', 'label' => 'Transferred', 'count' => $archiveRecords->where('status', 'Transferred')->count(), 'icon' => 'bi-arrow-left-right', 'tone' => 'slate'],
            ],
        ])
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
