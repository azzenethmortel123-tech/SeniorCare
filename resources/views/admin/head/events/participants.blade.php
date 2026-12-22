@extends('admin.head.layout')

@section('title', 'Event Participants')

@section('page_title', 'Event Participants')

@section('page_subtitle')
{{ $event->title ?? 'N/A' }}
                        @if(!empty($event->date))
                            — {{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}
                        @endif
@endsection

@section('page_actions')
<div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin.head.events') }}" class="btn btn-sm btn-outline-secondary fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Back to Events
                </a>
            </div>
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
    </style>
@endpush

@section('content')
<div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">
                        <i class="bi bi-people-fill text-success me-2"></i> Participant List
                    </h6>
                    <span class="text-muted small">{{ count($participants ?? []) }} participant(s)</span>
                </div>

                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Barangay</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($participants ?? []) as $p)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $p->last_name }}, {{ $p->first_name }}</td>
                                    <td>{{ $p->barangay ?? '—' }}</td>
                                    <td>
                                        @if(($p->status ?? '') == 'Present')
                                            <span class="badge bg-success rounded-pill">Present</span>
                                        @elseif(($p->status ?? '') == 'Absent')
                                            <span class="badge bg-danger rounded-pill">Absent</span>
                                        @else
                                            <span class="badge bg-secondary rounded-pill">{{ $p->status ?? 'Registered' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">
                                        <i class="bi bi-people fs-1 d-block mb-2 text-secondary" style="opacity:0.5;"></i>
                                        No participants yet. Use <strong>Assign Barangays</strong> to register seniors.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const t = document.getElementById('sidebarToggle');
    const p = document.getElementById('sidebarPanel');
    if (t) t.addEventListener('click', () => p.classList.toggle('show'));
</script>
@endpush
