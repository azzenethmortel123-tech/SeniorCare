@extends('layouts.staff')

@section('title', 'Senior Records')
@section('page_title', 'Senior Records')

@section('content')
<style>
    .sr-filters { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 8px; align-items: end; }
    .sr-filters .btn { width: auto !important; white-space: nowrap; }
    .sr-actions .btn { display: inline-flex !important; gap: 5px; align-items: center; width: auto !important; height: auto !important; padding: 4px 10px !important; white-space: nowrap; }
    .sr-status { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: .74rem; font-weight: 700; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; }
    .sr-status.is-Approved { border-color: #b9d8bd; background: #eef7ef; color: #225026; }
    .sr-status.is-Pending, .sr-status.is-Interview { border-color: #e7d48f; background: #fdf8e6; color: #7a5c00; }
    .sr-status.is-Rejected, .sr-status.is-Returned { border-color: #e6b8b8; background: #fdf0f0; color: #a12626; }
    @media (max-width: 767px) {
        .sr-filters { grid-template-columns: 1fr 1fr; }
        .sr-filters > :first-child { grid-column: 1 / -1; }
        .sr-stack thead { display: none; }
        .sr-stack, .sr-stack tbody, .sr-stack tr, .sr-stack td { display: block; width: 100%; }
        .sr-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
        .sr-stack td { padding: 3px 0 !important; border: 0 !important; }
        .sr-stack td[data-label]::before { content: attr(data-label) ': '; color: #64748b; font-size: .74rem; font-weight: 700; text-transform: uppercase; }
    }
</style>

<div class="alert alert-light border small mb-3"><i class="bi bi-eye me-1"></i> View only. Changes to a record are made by the Encoder or the Barangay.</div>

<div class="content-card">
    <form method="GET" action="{{ route('staff.seniors') }}" class="sr-filters mb-3">
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="srSearch">Search</label>
            <input type="search" id="srSearch" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Name or OSCA ID">
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="srBarangay">Barangay</label>
            <select id="srBarangay" name="barangay" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($barangays as $barangay)
                    <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="srStatus">Status</label>
            <select id="srStatus" name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="srGender">Sex</label>
            <select id="srGender" name="gender" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach(['Male', 'Female'] as $gender)
                    <option value="{{ $gender }}" @selected(request('gender') === $gender)>{{ $gender }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-funnel"></i> Filter</button>
            @if($canPrint)
                <a href="{{ route('staff.seniors.print', request()->query()) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Print</a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0 sr-stack">
            <thead><tr><th>Name</th><th>OSCA ID</th><th>Age</th><th>Sex</th><th>Barangay</th><th>Status</th><th><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
                @forelse($seniors as $senior)
                    <tr>
                        <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
                        <td data-label="OSCA ID">{{ $senior->osca_id_no ?: '—' }}</td>
                        <td data-label="Age">{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : ($senior->age ?? '—') }}</td>
                        <td data-label="Sex">{{ $senior->gender ?: '—' }}</td>
                        <td data-label="Barangay">{{ $senior->barangay_name ?: '—' }}</td>
                        <td data-label="Status"><span class="sr-status is-{{ $senior->status }}">{{ $senior->status }}</span></td>
                        <td class="text-end sr-actions"><a href="{{ route('staff.seniors.show', $senior->id) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-eye"></i> View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No seniors match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $seniors->links() }}</div>
</div>
@endsection
