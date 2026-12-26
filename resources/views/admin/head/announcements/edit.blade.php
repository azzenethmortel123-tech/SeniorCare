@extends('admin.head.layout')

@section('title', 'View Announcement')

@section('page_title', 'View Announcement')

@section('page_subtitle', 'Review the announcement details.')

@section('body_class')
{{ request('embed') ? 'embed' : '' }}
@endsection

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
            .container { max-width: none !important; padding: 0 !important; }
        @endif
    </style>
@endpush

@section('content')
<div class="content-card">
        <div class="card-body p-0">
            <div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Title</label>
                        <input type="text" value="{{ $announcement->title }}" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Purpose</label>
                        <input type="text" value="{{ $announcement->purpose }}" class="form-control" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Place</label>
                        <input type="text" value="{{ $announcement->place }}" class="form-control" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" value="{{ $announcement->date }}" class="form-control" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Time</label>
                        <input type="time" value="{{ $announcement->time }}" class="form-control" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Audience</label>
                        <select class="form-select" disabled>
                            <option value="Officers" {{ $announcement->audience=='Officers'?'selected':'' }}>Officers</option>
                            <option value="Seniors" {{ $announcement->audience=='Seniors'?'selected':'' }}>Seniors</option>
                            <option value="Panglahatan" {{ $announcement->audience=='Panglahatan'?'selected':'' }}>General Public</option>
                        </select>
                    </div>
                    <div class="col-md-3 align-self-end">
                        <a href="{{ route('admin.head.announcements') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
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
    if (sidebarToggle) sidebarToggle.addEventListener('click', function () {
        const sidebar = document.getElementById('sidebarPanel');
        const backdrop = document.getElementById('sidebarMobileBackdrop');
        if (sidebar) sidebar.classList.toggle('show');
        if (backdrop) backdrop.classList.toggle('show');
    });
</script>
@endpush
