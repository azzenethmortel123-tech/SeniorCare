@extends('admin.head.layout')

@section('title', 'View Event Details')

@section('page_title', 'View Event Details')

@section('page_subtitle', 'Details, venue and attendance of the event')

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-4.css') }}?v=1">
<style>

</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-6.css') }}?v=1">
<style>

        /* Table Card & Structure */
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-3.css') }}?v=1">
<style>

        /* Buttons consistent with dashboard */
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-5.css') }}?v=1">
<style>

        .badge {
            border-radius: 3px;
            font-weight: 600;
        }

        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 15px; }
            .workspace-banner { padding: 12px 15px; }
        }

        @if(request('embed'))
            body { background: #fff; }
            .sidebar-panel, .workspace-banner { display: none !important; }
            .main-workspace { margin-left: 0; min-height: 0; }
            .workspace-container, html body main.main-workspace > .dashboard-container { padding: 0 !important; }
            .form-card { display: none !important; }
            .event-preview { display: block !important; }
            .float-chat-btn, .float-chat-window { display: none !important; }
        @endif

        .event-preview { display: none; }
        .event-preview-hero {
            border-left: 5px solid var(--primary-green);
            padding: 13px 16px;
            background: #f3f8f1;
        }
        .event-preview-title { margin: 2px 0 0; color: var(--primary-green); font-size: 1.15rem; font-weight: 800; }
        .event-preview-kicker { color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .event-preview-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border: 1px solid var(--card-border); border-top: 0; }
        .event-preview-meta { padding: 9px 12px; background: #fff; border-right: 1px solid var(--card-border); }
        .event-preview-meta:last-child { border-right: 0; }
        .event-preview-label { display: block; color: var(--text-muted); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
        .event-preview-value { display: block; margin-top: 2px; color: var(--text-dark); font-size: .82rem; font-weight: 700; }
        .event-preview-section { margin-top: 8px; border: 1px solid var(--card-border); background: #fff; }
        .event-preview-section-title { padding: 7px 10px; border-bottom: 1px solid var(--card-border); background: var(--os-ivory-2, #f8fafc); color: var(--text-dark); font-size: .76rem; font-weight: 800; }
        .event-preview-section-body { padding: 9px 10px; color: var(--os-text-soft, #475569); font-size: .82rem; line-height: 1.45; }
        .event-preview-tag { display: inline-block; margin: 1px 3px 1px 0; padding: 3px 6px; border: 1px solid var(--os-border-strong, #cbd5e1); background: var(--os-ivory-2, #f8fafc); color: var(--os-text-soft, #334155); font-size: .78rem; font-weight: 700; }
        .event-preview-coverage { display: flex; flex-wrap: wrap; gap: 5px; }
        @media (max-width: 600px) { .event-preview-grid { grid-template-columns: 1fr; } .event-preview-meta { border-right: 0; border-bottom: 1px solid var(--card-border); } }
    </style>
@endpush

@section('content')
<div class="workspace-container">
            @if(request('embed'))
                @php
                    $previewAudiences = array_filter(array_map('trim', explode(',', $event->target_audience ?? '')));
                @endphp
                <div class="event-preview">
                    <div class="event-preview-hero">
                        <span class="event-preview-kicker">Event Details</span>
                        <h1 class="event-preview-title">{{ $event->title }}</h1>
                    </div>
                    <div class="event-preview-grid">
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Event Type</span>
                            <span class="event-preview-value">{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Scheduled Date</span>
                            <span class="event-preview-value"><i class="bi bi-calendar3 text-success me-1"></i>{{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Audience</span>
                            <span class="event-preview-value">{{ count($previewAudiences) }} group(s)</span>
                        </div>
                        <div class="event-preview-meta">
                            <span class="event-preview-label">Barangay Coverage</span>
                            <span class="event-preview-value">{{ count($assignedIds ?? []) }} barangay(s)</span>
                        </div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-card-text me-1 text-success"></i> Description</div>
                        <div class="event-preview-section-body">{{ $event->description ?: 'No description provided.' }}</div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-people me-1 text-success"></i> Target Audience</div>
                        <div class="event-preview-section-body">
                            @forelse($previewAudiences as $audience)
                                <span class="event-preview-tag">{{ $audience }}</span>
                            @empty
                                <span class="text-muted">No audience specified.</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="event-preview-section">
                        <div class="event-preview-section-title"><i class="bi bi-geo-alt me-1 text-success"></i> Barangay Coverage</div>
                        <div class="event-preview-section-body event-preview-coverage">
                            @forelse($barangays->whereIn('id', $assignedIds ?? []) as $barangay)
                                <span class="event-preview-tag">{{ $barangay->name }}</span>
                            @empty
                                <span class="text-muted">No barangay coverage assigned.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
            <!-- Centralized Form Entry Block -->
            <div class="card form-card">
                <div class="card-body p-4 p-md-5">
                    <div>
                        <div class="mb-4">
                        <label class="form-label">Event Type</label>
                        <input type="text" value="{{ config('portal_content.event_categories.' . ($event->category ?? ''), 'Other') }}" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-4">
                            <label class="form-label">Event Title</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-type"></i></span>
                                <input type="text" value="{{ old('title', $event->title) }}" class="form-control bg-light border-start-0 ps-0" readonly>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Scheduled Date</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-calendar-event"></i></span>
                                <input type="date" value="{{ old('date', $event->date) }}" class="form-control bg-light border-start-0 ps-0" readonly>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Description / Details</label>
                            <textarea class="form-control bg-light" rows="4" readonly>{{ old('description', $event->description) }}</textarea>
                        </div>

                        <!-- Target Audience Checklist (multi-select) -->
                        @php
                            $currentAudience = old('target_audience', explode(',', $event->target_audience ?? ''));
                        @endphp
                        <div class="mb-4">
                            <label class="form-label">Target Audience</label>
                            <small class="d-block text-muted mb-2" style="font-size: 0.82rem; text-transform:none; letter-spacing:normal; font-weight:500;">You can choose more than one.</small>
                            <div class="d-flex flex-wrap gap-2">
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Officers" disabled
                                        {{ in_array('Officers', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-person-badge-fill me-1 text-primary"></i>Officers</span>
                                </label>
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Seniors" disabled
                                        {{ in_array('Seniors', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-heart-fill me-1 text-info"></i>Seniors</span>
                                </label>
                                <label class="check-pill flex-fill">
                                    <input type="checkbox" class="form-check-input m-0" value="Panglahatan" disabled
                                        {{ in_array('Panglahatan', $currentAudience) ? 'checked' : '' }}>
                                    <span><i class="bi bi-people-fill me-1 text-secondary"></i>General Public</span>
                                </label>
                            </div>
                        </div>

                        <!-- Barangay Coverage Checklist -->
                        <div class="mb-4">
                            <label class="form-label">Barangay Coverage</label>
                            <small class="d-block text-muted mb-2" style="font-size: 0.82rem; text-transform:none; letter-spacing:normal; font-weight:500;">Choose which barangay(s) this event covers.</small>

                            <div class="barangay-scroll">
                                <div class="barangay-toolbar">
                                    <span class="text-muted small fw-semibold">{{ $barangays->count() }} barangay(s) covered</span>
                                </div>
                                <div class="row g-2">
                                    @php $currentBrgy = old('barangay_ids', $assignedIds ?? []); @endphp
                                    @foreach($barangays as $b)
                                        <div class="col-md-6">
                                            <label class="check-pill">
                                                <input type="checkbox" class="form-check-input m-0 brgy-check" value="{{ $b->id }}" disabled
                                                    {{ in_array($b->id, $currentBrgy) ? 'checked' : '' }}>
                                                <span>{{ $b->name }}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-2 pt-2">
                            <a href="{{ route('admin.head.events') }}" class="btn btn-light border fw-semibold px-4 py-2" style="border-radius: 4px;">
                                <i class="bi bi-arrow-left me-1"></i> Back to Events
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));

    document.getElementById('selectAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = true);
    });
    document.getElementById('clearAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = false);
    });
</script>
@endpush
