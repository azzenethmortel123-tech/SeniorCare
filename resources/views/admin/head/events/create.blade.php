@extends('admin.head.layout')

@section('title', 'Create New Event')

@section('page_title', 'Create New Event')

@section('page_subtitle', 'Set the date, venue and who can attend')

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
    </style>
@endpush

@section('content')
<div class="content-card">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-calendar-plus-fill text-success fs-4"></i>
                    <h5 class="fw-bold mb-0">Event Details</h5>
                </div>
                <form method="POST" action="{{ route('admin.head.events.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="eventCategory">Event Type <span class="text-danger">*</span></label>
                        <select id="eventCategory" name="category" class="form-select" required>
                            <option value="">-- Select event type --</option>
                            @foreach(config('portal_content.event_categories') as $key => $label)
                                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Event Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Barangay 1 General Assembly 2026" required value="{{ old('title') }}">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Scheduled Date</label>
                        <input type="date" name="date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required value="{{ old('date') }}">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Description / Details</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Write the details, location, or important reminders about the event..." required>{{ old('description') }}</textarea>
                    </div>

                    <!-- Target Audience Checklist (multi-select) -->
                    <div class="mb-4">
                        <label class="form-label">Target Audience <span class="text-danger">*</span></label>
                        <small class="d-block text-muted mb-2" style="font-size: 0.82rem;">You can choose more than one (e.g. Seniors only, or Officers and Seniors together).</small>
                        <div class="check-group d-flex flex-wrap gap-2">
                            @php $oldAudience = old('target_audience', []); @endphp
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Officers"
                                    {{ in_array('Officers', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-person-badge-fill me-1 text-primary"></i>Officers</span>
                            </label>
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Seniors"
                                    {{ in_array('Seniors', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-heart-fill me-1 text-info"></i>Seniors</span>
                            </label>
                            <label class="check-pill flex-fill">
                                <input type="checkbox" class="form-check-input m-0" name="target_audience[]" value="Panglahatan"
                                    {{ in_array('Panglahatan', $oldAudience) ? 'checked' : '' }}>
                                <span><i class="bi bi-people-fill me-1 text-secondary"></i>General Public</span>
                            </label>
                        </div>
                    </div>

                    <!-- Barangay Coverage Checklist -->
                    <div class="mb-4">
                        <label class="form-label">Barangay Coverage <span class="text-danger">*</span></label>
                        <small class="d-block text-muted mb-2" style="font-size: 0.82rem;">Choose which barangay(s) this event covers. Seniors in the chosen barangays are registered as participants automatically.</small>

                        <div class="barangay-scroll">
                            <div class="barangay-toolbar">
                                <span class="text-muted small fw-semibold">{{ $barangays->count() }} barangay(s) available</span>
                                <div class="d-flex gap-3">
                                    <button type="button" id="selectAllBrgy">Select All</button>
                                    <button type="button" id="clearAllBrgy">Clear All</button>
                                </div>
                            </div>
                            <div class="row g-2">
                                @php $oldBrgy = old('barangay_ids', []); @endphp
                                @foreach($barangays as $b)
                                    <div class="col-md-6">
                                        <label class="check-pill">
                                            <input type="checkbox" class="form-check-input m-0 brgy-check" name="barangay_ids[]" value="{{ $b->id }}"
                                                {{ in_array($b->id, $oldBrgy) ? 'checked' : '' }}>
                                            <span>{{ $b->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('admin.head.events') }}" class="btn btn-light border fw-semibold px-4">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-success fw-bold px-4">
                            <i class="bi bi-save-fill me-1"></i> Save Event
                        </button>
                    </div>
                </form>
            </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
    }
    document.getElementById('selectAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = true);
    });
    document.getElementById('clearAllBrgy')?.addEventListener('click', () => {
        document.querySelectorAll('.brgy-check').forEach(cb => cb.checked = false);
    });
</script>
@endpush
