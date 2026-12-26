@extends('admin.encoder.layout')

@section('title', 'Announcements')

@section('page_title', 'Announcements')

@section('page_subtitle', 'Create and track notices for seniors and officers.')

@section('styles')
<style>
        :root {
            --enc-primary: var(--os-forest-2, #1B4A35);
            --enc-primary-strong: var(--os-forest-2, #1B4A35);
            --enc-soft-bg: #f4f8f1;
            --enc-panel: #ffffff;
            --enc-panel-2: #edf5e8;
            --enc-border: #dfead9;
            --enc-text: var(--os-text, #1f2937);
            --enc-muted: var(--os-text-2, #64748b);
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
            font-size: .78rem;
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
            font-size: .78rem;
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
            background: var(--os-ivory-2, #f8faf9);
            color: var(--os-text-soft, #334155);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 12px;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 10px 12px;
            border: 1px solid var(--os-forest-soft, #e5efe7);
            vertical-align: middle;
            color: var(--os-text, #1e293b);
        }

        .custom-table tbody tr:nth-child(even) {
            background: var(--os-ivory-2, #fafdfb);
        }

        .custom-table tbody tr:hover {
            background: var(--os-forest-soft, #f3faf4);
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
            background: var(--os-ivory-2, #fbfdfb);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(47, 109, 74, 0.5);
            box-shadow: 0 0 0 0.2rem rgba(47, 109, 74, 0.12);
        }

        .btn-success,
        .btn-primary {
            font-weight: 700;
        }

        .btn-outline-secondary,
        .btn-outline-success,
        .btn-outline-danger {
            border-radius: 4px;
            font-weight: 600;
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
            background: var(--os-forest-soft, #f3faf4);
            border-bottom: 1px solid var(--enc-border);
        }

        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 12px 16px; }
            .dashboard-container { padding: 16px; }
        }
    </style>
@endsection

@section('content')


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
                    <span class="osca-stat-label d-block">Active</span>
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
                    <span class="osca-stat-label d-block">Today</span>
                </span>
            </a>
            <a href="{{ $link(['period' => 'upcoming']) }}" class="osca-stat tone-green {{ $currentPeriod === 'upcoming' ? 'is-active' : '' }}">
                <span class="osca-stat-icon"><i class="bi bi-calendar-event-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['upcoming'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Upcoming</span>
                </span>
            </a>
            <a href="{{ route('admin.encoder.archived') }}" class="osca-stat tone-slate">
                <span class="osca-stat-icon"><i class="bi bi-archive-fill"></i></span>
                <span>
                    <span class="osca-stat-value d-block">{{ number_format($stats['archived'] ?? 0) }}</span>
                    <span class="osca-stat-label d-block">Archived</span>
                </span>
            </a>
        </section>

        <section class="osca-panel">
            <div class="osca-panel-head">
                <div class="osca-panel-title">
                    <span class="osca-panel-icon"><i class="bi bi-megaphone-fill"></i></span>
                    <div>
                        <h2>Active Announcements</h2>
                        <p>New announcements go to the Head Admin for review before seniors can see them.</p>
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
                        <input type="search" id="annSearch" name="q" value="{{ $query ?? '' }}" placeholder="Title, purpose, or place" class="form-control">
                    </div>
                </div>
                <div>
                    <label for="annPeriod">Schedule</label>
                    <select id="annPeriod" name="period" class="form-select">
                        <option value="">All dates</option>
                        <option value="today" @selected($currentPeriod === 'today')>Today</option>
                        <option value="upcoming" @selected($currentPeriod === 'upcoming')>Upcoming</option>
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
                        <option value="General" @selected(($filters['audience'] ?? '') === 'General')>General Public</option>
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
                    <span>Showing <strong>{{ number_format($announcements->total()) }}</strong> announcement{{ $announcements->total() === 1 ? '' : 's' }}</span>
                    @if($hasFilters)
                        <span class="osca-active-filter"><i class="bi bi-funnel-fill"></i> Filter applied</span>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:70px;">Date</th>
                                <th>Announcement</th>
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
                                        default => [($a->audience && $a->audience !== 'Panglahatan' && $a->audience !== 'General') ? $a->audience : 'General Public', 'bg-secondary-subtle text-secondary-emphasis'],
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
                                        <span class="badge bg-warning-subtle text-warning-emphasis mb-1">{{ $categoryLabel }}</span>
                                        <span class="osca-row-title d-block">{{ $a->title }}</span>
                                        <span class="osca-row-sub" style="max-width:240px;" title="{{ $a->purpose }}">#{{ $a->id }} · {{ $a->purpose }}</span>
                                    </td>
                                    <td class="small" style="min-width:150px;">
                                        <div class="text-truncate" style="max-width:200px;" title="{{ $a->place }}"><i class="bi bi-geo-alt-fill me-1" style="color:var(--osca-gold);"></i>{{ $a->place }}</div>
                                        <div class="text-muted text-nowrap"><i class="bi bi-clock me-1"></i>{{ $annTime }}</div>
                                    </td>
                                    <td><span class="badge {{ $audienceLabel[1] }}">{{ $audienceLabel[0] }}</span></td>
                                    <td class="text-nowrap">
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
                                    <td colspan="6" class="text-center">
                                        <i class="bi bi-megaphone fs-1"></i>
                                        {{ $hasFilters ? 'No announcement matches the filter.' : 'No active announcements yet.' }}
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
@endsection

@section('scripts')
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

<script>
    @if($errors->any())
        const announceModal = new bootstrap.Modal(document.getElementById('createAnnouncementModal'));
        announceModal.show();
    @endif
</script>
@include('partials.confirm-modal')
@endsection
