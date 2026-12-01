<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events | Encoder</title>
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
                <h4 class="fw-bold mb-0">Events</h4>
                <small class="text-muted">Create and track programs and activities for seniors.</small>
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
            $link = fn (array $changes) => route('admin.encoder.events', array_filter(
                array_merge($baseParams, $changes),
                fn ($value) => $value !== null && $value !== ''
            ));
            $currentStatus = $filters['status'] ?? '';
            $currentPeriod = $filters['period'] ?? '';
            $currentCoverage = $filters['coverage'] ?? '';
            $hasFilters = collect(['q', 'status', 'period', 'audience', 'category', 'coverage'])->contains(fn ($key) => filled(request($key)));
        @endphp

        <section class="osca-stat-grid" aria-label="Event summary">
            <a href="{{ route('admin.encoder.events') }}" class="osca-stat {{ ! $hasFilters ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-calendar-event-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['total'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Active Events</span>
                </span>
            </a>
            <a href="{{ $link(['period' => 'upcoming']) }}" class="osca-stat tone-gold {{ $currentPeriod === 'upcoming' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-hourglass-split"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['upcoming'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Paparating</span>
                </span>
            </a>
            <a href="{{ $link(['period' => 'today']) }}" class="osca-stat tone-teal {{ $currentPeriod === 'today' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-calendar-day-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['today'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Ngayong Araw</span>
                </span>
            </a>
            <a href="{{ $link(['coverage' => 'unassigned']) }}" class="osca-stat tone-red {{ $currentCoverage === 'unassigned' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-geo-alt-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['unassigned'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">No Barangay</span>
                    @if(($stats['unassigned'] ?? 0) > 0)
                        <span class="osca-stat-hint">Para sa lahat ng barangay</span>
                    @endif
                </span>
            </a>
        </section>

        <section class="osca-panel">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-calendar-event-fill"></i></span>
                    <div>
                        <h2>Scheduled Events</h2>
                        <p>Mga aktibong event. Ang bagong event ay ipapasa muna sa Head Admin para ma-review.</p>
                    </div>
                </div>
                <div class="osca-panel-actions">
                    <a href="{{ route('admin.encoder.archived') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-archive"></i> Archived ({{ number_format($stats['archived'] ?? 0) }})
                    </a>
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createEventModal">
                        <i class="bi bi-plus-circle"></i> Add New Event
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

            <form method="GET" action="{{ route('admin.encoder.events') }}" class="osca-filterbar mt-3" role="search">
                @if($currentStatus)
                    <input type="hidden" name="status" value="{{ $currentStatus }}">
                @endif
                <div>
                    <label for="eventSearch">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" id="eventSearch" name="q" value="{{ $query ?? '' }}" placeholder="Event title o description" class="form-control">
                    </div>
                </div>
                <div>
                    <label for="eventPeriod">Schedule</label>
                    <select id="eventPeriod" name="period" class="form-select">
                        <option value="">All dates</option>
                        <option value="today" @selected($currentPeriod === 'today')>Ngayong araw</option>
                        <option value="upcoming" @selected($currentPeriod === 'upcoming')>Paparating</option>
                        <option value="past" @selected($currentPeriod === 'past')>Nakaraan</option>
                    </select>
                </div>
                <div>
                    <label for="eventCategory">Type</label>
                    <select id="eventCategoryFilter" name="category" class="form-select">
                        <option value="">All types</option>
                        @foreach(config('portal_content.event_categories', []) as $categoryKey => $categoryLabel)
                            <option value="{{ $categoryKey }}" @selected(($filters['category'] ?? '') === $categoryKey)>{{ $categoryLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="eventAudience">Audience</label>
                    <select id="eventAudience" name="audience" class="form-select">
                        <option value="">All audiences</option>
                        <option value="Seniors" @selected(($filters['audience'] ?? '') === 'Seniors')>Seniors</option>
                        <option value="Officers" @selected(($filters['audience'] ?? '') === 'Officers')>Officers</option>
                        <option value="Panglahatan" @selected(($filters['audience'] ?? '') === 'Panglahatan')>Panglahatan</option>
                    </select>
                </div>
                <div>
                    <label for="eventCoverage">Barangay Coverage</label>
                    <select id="eventCoverage" name="coverage" class="form-select">
                        <option value="">Lahat</option>
                        <option value="assigned" @selected($currentCoverage === 'assigned')>May piniling barangay</option>
                        <option value="unassigned" @selected($currentCoverage === 'unassigned')>Lahat ng barangay</option>
                    </select>
                </div>
                <div class="osca-filter-actions">
                    <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
                    @if($hasFilters)
                        <a href="{{ route('admin.encoder.events') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>

            <div class="osca-panel-body">
                <div class="osca-result-meta">
                    <span>Ipinapakita ang <strong>{{ number_format($events->total()) }}</strong> event{{ $events->total() === 1 ? '' : 's' }}</span>
                    @if($hasFilters)
                        <span class="osca-active-filter"><i class="bi bi-funnel-fill"></i> May naka-apply na filter</span>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:70px;">Date</th>
                                <th>Event</th>
                                <th>Type</th>
                                <th>Audience</th>
                                <th>Barangay Coverage</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $e)
                                @php
                                    $eventDate = \Carbon\Carbon::parse($e->date);
                                    $barangayList = $e->barangays ?? collect();
                                    $categoryLabel = config('portal_content.event_categories.' . ($e->category ?? ''), 'Other');
                                    $statusLabel = match ($e->approval_status) {
                                        'pending' => 'Pending review',
                                        'rejected' => 'Rejected',
                                        default => 'Published',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <span class="osca-date-tile {{ $eventDate->isToday() ? 'is-today' : ($eventDate->isPast() ? 'is-past' : '') }}">
                                            <span class="m">{{ $eventDate->format('M') }}</span>
                                            <span class="d">{{ $eventDate->format('d') }}</span>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="osca-row-title">{{ $e->title }}</span>
                                        <span class="osca-row-sub" title="{{ $e->description }}">#{{ $e->id }} · {{ $eventDate->format('l, F d, Y') }}</span>
                                    </td>
                                    <td><span class="badge bg-warning-subtle text-warning-emphasis">{{ $categoryLabel }}</span></td>
                                    <td>
                                        @if($e->target_audience === 'Officers')
                                            <span class="badge bg-primary-subtle text-primary-emphasis">Officers</span>
                                        @elseif($e->target_audience === 'Seniors')
                                            <span class="badge bg-success-subtle text-success-emphasis">Seniors</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary-emphasis">Panglahatan</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($barangayList->isNotEmpty())
                                            <span title="{{ $barangayList->pluck('name')->join(', ') }}">
                                                <i class="bi bi-geo-alt-fill me-1" style="color:var(--osca-gold);"></i>{{ $barangayList->pluck('name')->take(2)->join(', ') }}@if($barangayList->count() > 2) <span class="text-muted">+{{ $barangayList->count() - 2 }} pa</span>@endif
                                            </span>
                                        @else
                                            <span class="text-muted"><i class="bi bi-globe2 me-1"></i>Lahat ng barangay</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($e->approval_status === 'pending')
                                            <span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i> Pending review</span>
                                        @elseif($e->approval_status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger-emphasis"><i class="bi bi-x-circle"></i> Rejected</span>
                                            @if(!empty($e->review_note))
                                                <small class="d-block text-danger-emphasis mt-1" style="max-width:240px;white-space:normal;"><strong>Reason:</strong> {{ $e->review_note }}</small>
                                            @endif
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-check-circle"></i> Published</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="osca-row-actions">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" title="View details"
                                                    data-bs-toggle="modal" data-bs-target="#eventDetailsModal"
                                                    data-title="{{ $e->title }}"
                                                    data-date="{{ $eventDate->format('l, F d, Y') }}"
                                                    data-category="{{ $categoryLabel }}"
                                                    data-audience="{{ $e->target_audience ?: 'Panglahatan' }}"
                                                    data-coverage="{{ $barangayList->isNotEmpty() ? $barangayList->pluck('name')->join(', ') : 'Lahat ng barangay' }}"
                                                    data-status="{{ $statusLabel }}"
                                                    data-description="{{ $e->description ?: 'Walang description.' }}">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.encoder.events.delete', $e->id) }}" data-confirm="Delete this event?">
                                                @csrf
                                                <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete event"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <i class="bi bi-calendar-event fs-1"></i>
                                        {{ $hasFilters ? 'Walang tumugmang event sa filter.' : 'Wala pang naka-schedule na event.' }}
                                        <div class="mt-2 d-flex justify-content-center gap-2">
                                            @if($hasFilters)
                                                <a href="{{ route('admin.encoder.events') }}" class="btn btn-sm btn-outline-secondary">Clear filters</a>
                                            @endif
                                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createEventModal"><i class="bi bi-plus-circle"></i> Add New Event</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($events->hasPages())
                    <div class="mt-3 d-flex justify-content-end">{{ $events->links() }}</div>
                @endif
            </div>
        </section>

        <div class="modal fade" id="eventDetailsModal" tabindex="-1" aria-labelledby="eventDetailsTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="eventDetailsTitle">Event Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <dl class="osca-reg-grid p-0">
                            <div class="span-all"><dt>Date</dt><dd data-field="date"></dd></div>
                            <div><dt>Type</dt><dd data-field="category"></dd></div>
                            <div><dt>Audience</dt><dd data-field="audience"></dd></div>
                            <div><dt>Status</dt><dd data-field="status"></dd></div>
                            <div><dt>Barangay Coverage</dt><dd data-field="coverage"></dd></div>
                            <div class="span-all"><dt>Description</dt><dd data-field="description" style="white-space:pre-line;"></dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.getElementById('eventDetailsModal').addEventListener('show.bs.modal', (event) => {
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
<div class="modal fade" id="createEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-3">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-event me-2 text-success"></i>Create Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form method="POST" action="{{ route('admin.encoder.events.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="eventCategory">Event Type <span class="text-danger">*</span></label>
                        <select id="eventCategory" name="category" class="form-select" required>
                            <option value="">-- Select event type --</option>
                            @foreach(config('portal_content.event_categories') as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Title</label>
                        <input type="text" name="title" class="form-control" maxlength="255" required value="{{ old('title') }}" placeholder="Specific event title">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required value="{{ old('date') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Audience</label>
                        <select name="target_audience" class="form-select" required>
                            <option value="Seniors" {{ old('target_audience', 'Seniors') === 'Seniors' ? 'selected' : '' }}>Seniors</option>
                            <option value="Officers" {{ old('target_audience') === 'Officers' ? 'selected' : '' }}>Officers</option>
                            <option value="Panglahatan" {{ old('target_audience') === 'Panglahatan' ? 'selected' : '' }}>Panglahatan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Barangays (optional)</label>
                        <div class="border rounded p-2" style="max-height:140px;overflow-y:auto;">
                            @foreach($barangays as $b)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="barangay_ids[]" value="{{ $b->id }}" id="brgy{{ $b->id }}"
                                        {{ is_array(old('barangay_ids')) && in_array($b->id, old('barangay_ids')) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="brgy{{ $b->id }}">{{ $b->name }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">Save Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));
    @if($errors->any())
        const eventModal = new bootstrap.Modal(document.getElementById('createEventModal'));
        eventModal.show();
    @endif
</script>
@include('partials.confirm-modal')
</body>
</html>
