<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | Encoder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --enc-primary: #9bbd7d;
            --enc-primary-strong: #7ea664;
            --enc-soft-bg: #f4f8f1;
            --enc-panel: #ffffff;
            --enc-panel-2: #edf5e8;
            --enc-border: #dfead9;
            --enc-text: #1f2937;
            --enc-muted: #64748b;
            --enc-width: 260px;
        }

        body {
            background: var(--enc-soft-bg);
            font-family: Arial, Helvetica, sans-serif;
            color: var(--enc-text);
        }

        .main-workspace {
            margin-left: var(--enc-width);
            min-height: 100vh;
        }

        .workspace-banner {
            background: #fff;
            border-bottom: 1px solid var(--enc-border);
            padding: 16px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .dashboard-container {
            padding: 22px 28px 28px;
        }

        .stat-mini-card {
            background: #fff;
            border: 1px solid var(--enc-border);
            border-left: 4px solid var(--enc-primary);
            border-radius: 4px;
            padding: 12px 14px;
            min-height: 82px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .stat-mini-icon {
            width: 42px;
            height: 42px;
            border-radius: 4px;
            display: grid;
            place-items: center;
            background: var(--enc-panel-2);
            color: var(--enc-primary-strong);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-mini-value {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--enc-text);
        }

        .stat-mini-label {
            margin-top: 4px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--enc-muted);
        }

        .filter-container,
        .table-card,
        .content-card {
            background: var(--enc-panel);
            border: 1px solid var(--enc-border);
            border-radius: 4px;
        }

        .filter-container {
            padding: 16px;
            margin-bottom: 16px;
        }

        .filter-label {
            display: block;
            font-size: 0.72rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: var(--enc-muted);
            margin-bottom: 6px;
        }

        .table-card {
            padding: 16px;
        }

        .table-card h6 {
            color: var(--enc-primary-strong);
            font-size: 1.05rem;
            font-weight: 800;
            margin: 0;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }

        .custom-table th {
            background: #f8faf9;
            color: #334155;
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 12px;
            border: 1px solid #e5efe7;
            white-space: nowrap;
        }

        .custom-table td {
            padding: 10px 12px;
            border: 1px solid #e5efe7;
            vertical-align: middle;
            color: #1e293b;
        }

        .custom-table tbody tr:nth-child(even) {
            background: #fafdfb;
        }

        .custom-table tbody tr:hover {
            background: #f3faf4;
        }

        .form-control,
        .form-select,
        .btn,
        .input-group-text {
            border-radius: 4px;
        }

        .form-control,
        .form-select {
            border-color: var(--enc-border);
            font-size: 0.875rem;
            background: #fbfdfb;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(47, 109, 74, 0.5);
            box-shadow: 0 0 0 0.2rem rgba(47, 109, 74, 0.12);
        }

        .btn-success,
        .btn-primary {
            background-color: var(--enc-primary) !important;
            border-color: var(--enc-primary) !important;
            font-weight: 700;
        }

        .btn-success:hover,
        .btn-primary:hover {
            background-color: var(--enc-primary-strong) !important;
            border-color: var(--enc-primary-strong) !important;
        }

        .btn-outline-secondary,
        .btn-outline-success,
        .btn-outline-danger {
            border-radius: 4px;
            font-weight: 600;
        }

        .btn-outline-success {
            color: var(--enc-primary-strong);
            border-color: rgba(47, 109, 74, 0.35);
            background: #f6fbf7;
        }

        .badge {
            border-radius: 3px;
            font-weight: 700;
        }

        .alert {
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .modal-content {
            border: 0;
            border-radius: 4px;
            overflow: hidden;
        }

        .modal-header {
            background: #f3faf4;
            border-bottom: 1px solid var(--enc-border);
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 12px 16px; }
            .dashboard-container { padding: 16px; }
        }

        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body class="encoder-module">
@include('admin.encoder.partials.sidebar')
<main class="main-workspace">
    <header class="workspace-banner">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0">Announcements</h4>
                <small class="text-muted">Create and track notices for seniors and officers.</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div id="headBellWrap">
                @include('partials.admin_notification_bell')
            </div>
            <div class="text-end d-none d-sm-block">
                <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Encoder</span>
                <small class="text-success fw-semibold">
                    <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Online
                </small>
            </div>
            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width:44px; height:44px;">
                <i class="bi bi-person-fill fs-4"></i>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-3">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @php
            $filters = $filters ?? [];
            $baseParams = request()->except(['page']);
            $link = fn (array $changes) => route('admin.encoder.announcements', array_filter(
                array_merge($baseParams, $changes),
                fn ($value) => $value !== null && $value !== ''
            ));
            $currentStatus = $filters['status'] ?? '';
            $currentPeriod = $filters['period'] ?? '';
            $hasFilters = collect(['q', 'status', 'period', 'audience', 'category'])->contains(fn ($key) => filled(request($key)));
        @endphp

        <section class="osca-stat-grid" aria-label="Announcement summary">
            <a href="{{ route('admin.encoder.announcements') }}" class="osca-stat {{ ! $hasFilters ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-megaphone-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['total'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Aktibo</span>
                </span>
            </a>
            <a href="{{ $link(['status' => 'pending']) }}" class="osca-stat tone-gold {{ $currentStatus === 'pending' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['pending'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Awaiting Review</span>
                </span>
            </a>
            <a href="{{ $link(['period' => 'today']) }}" class="osca-stat tone-teal {{ $currentPeriod === 'today' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-calendar-day-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['today'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Ngayong Araw</span>
                </span>
            </a>
            <a href="{{ $link(['period' => 'upcoming']) }}" class="osca-stat tone-green {{ $currentPeriod === 'upcoming' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-calendar-event-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['upcoming'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Paparating</span>
                </span>
            </a>
            <a href="{{ route('admin.encoder.archived') }}" class="osca-stat tone-slate">
                <span class="osca-stat-icon"><i class="bi bi-archive-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['archived'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Naka-archive</span>
                </span>
            </a>
        </section>

        <section class="osca-panel">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-megaphone-fill"></i></span>
                    <div>
                        <h2>Active Announcements</h2>
                        <p>Ang bagong announcement ay ipapasa muna sa Head Admin bago makita ng mga senior.</p>
                    </div>
                </div>
                <div class="osca-panel-actions">
                    <a href="{{ route('admin.encoder.archived') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-archive"></i> Archived ({{ number_format($stats['archived'] ?? 0) }})
                    </a>
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
                        <i class="bi bi-plus-circle"></i> Add New Announcement
                    </button>
                </div>
            </div>

            <nav class="osca-chips" aria-label="Filter by review status">
                @foreach([
                    '' => ['All', $stats['total'] ?? 0, ''],
                    'pending' => ['Pending Review', $stats['pending'] ?? 0, 'tone-gold'],
                    'approved' => ['Published', $stats['approved'] ?? 0, 'tone-green'],
                    'rejected' => ['Rejected', $stats['rejected'] ?? 0, 'tone-red'],
                ] as $statusKey => [$statusLabel, $statusCount, $statusTone])
                    <a href="{{ $link(['status' => $statusKey]) }}" class="osca-chip {{ $statusTone }} {{ $currentStatus === $statusKey ? 'active' : '' }}">
                        {{ $statusLabel }} <span class="count">{{ number_format($statusCount) }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.encoder.announcements') }}" class="osca-filterbar mt-3" role="search">
                @if($currentStatus)
                    <input type="hidden" name="status" value="{{ $currentStatus }}">
                @endif
                <div>
                    <label for="annSearch">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="annSearch" name="q" value="{{ $query ?? '' }}" placeholder="Title, purpose, o lugar" class="form-control">
                    </div>
                </div>
                <div>
                    <label for="annPeriod">Schedule</label>
                    <select id="annPeriod" name="period" class="form-select">
                        <option value="">All dates</option>
                        <option value="today" @selected($currentPeriod === 'today')>Ngayong araw</option>
                        <option value="upcoming" @selected($currentPeriod === 'upcoming')>Paparating</option>
                        <option value="past" @selected($currentPeriod === 'past')>Nakaraan</option>
                    </select>
                </div>
                <div>
                    <label for="annCategoryFilter">Type</label>
                    <select id="annCategoryFilter" name="category" class="form-select">
                        <option value="">All types</option>
                        @foreach(config('portal_content.announcement_categories', []) as $categoryKey => $categoryLabel)
                            <option value="{{ $categoryKey }}" @selected(($filters['category'] ?? '') === $categoryKey)>{{ $categoryLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="annAudience">Audience</label>
                    <select id="annAudience" name="audience" class="form-select">
                        <option value="">All audiences</option>
                        <option value="Seniors" @selected(($filters['audience'] ?? '') === 'Seniors')>Seniors</option>
                        <option value="Officers" @selected(($filters['audience'] ?? '') === 'Officers')>Officers</option>
                        <option value="General" @selected(($filters['audience'] ?? '') === 'General')>Panglahatan</option>
                    </select>
                </div>
                <div class="osca-filter-actions">
                    <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
                    @if($hasFilters)
                        <a href="{{ route('admin.encoder.announcements') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>

            <div class="osca-panel-body">
                <div class="osca-result-meta">
                    <span>Ipinapakita ang <strong>{{ number_format($announcements->total()) }}</strong> announcement{{ $announcements->total() === 1 ? '' : 's' }}</span>
                    @if($hasFilters)
                        <span class="osca-active-filter"><i class="bi bi-funnel-fill"></i> May naka-apply na filter</span>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:70px;">Date</th>
                                <th>Announcement</th>
                                <th>Type</th>
                                <th>Place &amp; Time</th>
                                <th>Audience</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($announcements as $a)
                                @php
                                    $annDate = \Carbon\Carbon::parse($a->date);
                                    $annTime = \Carbon\Carbon::parse($a->time)->format('g:i A');
                                    $categoryLabel = config('portal_content.announcement_categories.' . ($a->category ?? ''), 'General Advisory');
                                    $audienceLabel = match ($a->audience) {
                                        'Officers' => ['Officers', 'bg-primary-subtle text-primary-emphasis'],
                                        'Seniors' => ['Seniors', 'bg-success-subtle text-success-emphasis'],
                                        default => [$a->audience ?: 'Panglahatan', 'bg-secondary-subtle text-secondary-emphasis'],
                                    };
                                    $statusLabel = match ($a->approval_status) {
                                        'pending' => 'Pending review',
                                        'rejected' => 'Rejected',
                                        default => 'Published',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <span class="osca-date-tile {{ $annDate->isToday() ? 'is-today' : ($annDate->isPast() ? 'is-past' : '') }}">
                                            <span class="m">{{ $annDate->format('M') }}</span>
                                            <span class="d">{{ $annDate->format('d') }}</span>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="osca-row-title">{{ $a->title }}</span>
                                        <span class="osca-row-sub" title="{{ $a->purpose }}">#{{ $a->id }} · {{ $a->purpose }}</span>
                                    </td>
                                    <td><span class="badge bg-warning-subtle text-warning-emphasis">{{ $categoryLabel }}</span></td>
                                    <td class="small">
                                        <div><i class="bi bi-geo-alt-fill me-1" style="color:var(--osca-gold);"></i>{{ $a->place }}</div>
                                        <div class="text-muted"><i class="bi bi-clock me-1"></i>{{ $annTime }} · {{ $annDate->format('Y') }}</div>
                                    </td>
                                    <td><span class="badge {{ $audienceLabel[1] }}">{{ $audienceLabel[0] }}</span></td>
                                    <td>
                                        @if($a->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i> Pending review</span>
                                        @elseif($a->approval_status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-circle"></i> Rejected</span>
                                            @if(!empty($a->review_note))
                                                <small class="d-block text-danger-emphasis mt-1" style="max-width:240px;white-space:normal;"><strong>Reason:</strong> {{ $a->review_note }}</small>
                                            @endif
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-check-circle"></i> Published</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="osca-row-actions">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="View details"
                                                    data-bs-toggle="modal" data-bs-target="#announcementDetailsModal"
                                                    data-title="{{ $a->title }}"
                                                    data-date="{{ $annDate->format('l, F d, Y') }} · {{ $annTime }}"
                                                    data-place="{{ $a->place }}"
                                                    data-category="{{ $categoryLabel }}"
                                                    data-audience="{{ $audienceLabel[0] }}"
                                                    data-status="{{ $statusLabel }}"
                                                    data-purpose="{{ $a->purpose }}">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.encoder.announcements.archive', $a->id) }}" data-confirm="Archive this announcement?">
                                                @csrf
                                                <button class="btn btn-outline-secondary btn-sm" type="submit" title="Archive"><i class="bi bi-archive"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <i class="bi bi-megaphone fs-1"></i>
                                        {{ $hasFilters ? 'Walang tumugmang announcement sa filter.' : 'Wala pang aktibong announcement.' }}
                                        <div class="mt-2 d-flex justify-content-center gap-2">
                                            @if($hasFilters)
                                                <a href="{{ route('admin.encoder.announcements') }}" class="btn btn-sm btn-outline-secondary">Clear filters</a>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal"><i class="bi bi-plus-circle"></i> Add New Announcement</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($announcements->hasPages())
                    <div class="mt-3 d-flex justify-content-end">{{ $announcements->links() }}</div>
                @endif
            </div>
        </section>

        <div class="modal fade" id="announcementDetailsModal" tabindex="-1" aria-labelledby="announcementDetailsTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="announcementDetailsTitle">Announcement Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="osca-reg-grid p-0">
                            <div class="span-all"><dt>Schedule</dt><dd data-field="date"></dd></div>
                            <div><dt>Place</dt><dd data-field="place"></dd></div>
                            <div><dt>Type</dt><dd data-field="category"></dd></div>
                            <div><dt>Audience</dt><dd data-field="audience"></dd></div>
                            <div><dt>Status</dt><dd data-field="status"></dd></div>
                            <div class="span-all"><dt>Purpose</dt><dd data-field="purpose" style="white-space:pre-line;"></dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.getElementById('announcementDetailsModal').addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger) return;
                const modal = event.currentTarget;
                modal.querySelector('.modal-title').textContent = trigger.dataset.title;
                modal.querySelectorAll('[data-field]').forEach((field) => {
                    field.textContent = trigger.dataset[field.dataset.field] || '—';
                });
            });
        </script>
    </div>
</main>
<div class="modal fade" id="createAnnouncementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-megaphone me-2 text-success"></i>Post Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                @include('admin.partials.announcement_form', ['action' => route('admin.encoder.announcements.store'), 'barangays' => $barangays])
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));
    @if($errors->any())
        const announceModal = new bootstrap.Modal(document.getElementById('createAnnouncementModal'));
        announceModal.show();
    @endif
</script>
@include('partials.confirm-modal')
</body>
</html>
