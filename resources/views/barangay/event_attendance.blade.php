@extends('layouts.barangay')
@section('title', 'Attendance Summary')

@section('page_title', 'Attendance Summary')
@section('page_subtitle')
{{ $event->title }} &middot; {{ \Carbon\Carbon::parse($event->date)->format('F d, Y') }} &middot; {{ $barangayName ?? 'your barangay' }} only
@endsection

@section('page_actions')
    <form method="POST" action="{{ route('barangay.events.attendance.sync', $event->id) }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-repeat me-1"></i> Sync eligible seniors
        </button>
    </form>
    <a href="{{ route('barangay.events') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Events
    </a>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon icon-indigo"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="fw-bold fs-4">{{ $summary['total'] }}</div>
                <div class="text-muted small">Total Rehistrado</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon icon-green"><i class="bi bi-check-circle-fill"></i></div>
            <div>
                <div class="fw-bold fs-4">{{ $summary['present'] }}</div>
                <div class="text-muted small">Present</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon icon-amber"><i class="bi bi-x-circle-fill"></i></div>
            <div>
                <div class="fw-bold fs-4">{{ $summary['absent'] }}</div>
                <div class="text-muted small">Absent</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon icon-sky"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="fw-bold fs-4">{{ $summary['registered_only'] }}</div>
                <div class="text-muted small">Registered Only</div>
            </div>
        </div>
    </div>
</div>

@if(\App\Services\SeniorRsvp::ready())
    <div class="alert alert-light border d-flex flex-wrap align-items-center gap-3 mb-3">
        <i class="bi bi-phone text-success fs-5"></i>
        <span><strong>From the senior portal:</strong> {{ $rsvpCounts['going'] }} said they will attend · {{ $rsvpCounts['not_going'] }} cannot attend</span>
        <small class="text-muted">Seniors without an account are not counted here.</small>
    </div>
@endif

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
        <h6 class="fw-bold m-0"><i class="bi bi-clipboard-check-fill me-2" style="color:var(--os-forest-2, #225026);"></i> Participant List</h6>
        <span class="badge rounded-pill px-3 py-2" style="background:var(--os-forest-soft, #edf5ee);color:var(--os-forest, #17381a);font-weight:600;">
            {{ $participants->count() }} seniors
        </span>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Name</th>
                    <th>Status</th>
                    <th class="pe-4">Marked On</th>
                    <th class="text-end pe-4">Mark attendance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $p->last_name }}, {{ $p->first_name }}
                            @php $rsvp = ($rsvps ?? collect())->get($p->senior_id); @endphp
                            @if($rsvp === 'going')<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle ms-1 fw-semibold" title="Answered in the senior portal">Will attend</span>
                            @elseif($rsvp === 'not_going')<span class="badge rounded-pill bg-secondary-subtle text-secondary border ms-1 fw-semibold" title="Answered in the senior portal">Cannot attend</span>@endif
                        </td>
                        <td>
                            @if($p->status === 'Present')
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Present</span>
                            @elseif($p->status === 'Absent')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Absent</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">Registered</span>
                            @endif
                        </td>
                        <td class="pe-4 small text-muted">
                            {{ $p->marked_at ? \Carbon\Carbon::parse($p->marked_at)->format('M d, Y g:i A') : '—' }}
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            <form action="{{ route('barangay.events.attendance.present', ['id' => $event->id, 'participant' => $p->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success" {{ !$attendanceOpen || $p->status === 'Present' ? 'disabled' : '' }}>
                                    <i class="bi bi-check-lg me-1"></i>Present
                                </button>
                            </form>
                            <form action="{{ route('barangay.events.attendance.absent', ['id' => $event->id, 'participant' => $p->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" {{ !$attendanceOpen || $p->status === 'Absent' ? 'disabled' : '' }}>
                                    <i class="bi bi-x-lg me-1"></i>Absent
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                            No seniors from this barangay are registered for this event yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="info-banner d-flex align-items-start gap-3 mt-4">
    <i class="bi bi-info-circle-fill fs-5" style="color:var(--os-forest-2, #225026);"></i>
    <div>
        <strong class="d-block">Barangay Attendance</strong>
        <span class="text-muted small">
            @if($attendanceOpen)
                Mark eligible seniors from {{ $barangayName }} as Present or Absent. Only your Barangay roster is shown.
            @else
                Attendance opens on {{ $eventStart->format('M d, Y g:i A') }}. Only eligible seniors from {{ $barangayName }} will appear here.
            @endif
        </span>
    </div>
</div>
@endsection
