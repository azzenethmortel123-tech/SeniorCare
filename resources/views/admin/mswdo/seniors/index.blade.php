@extends('admin.mswdo.layout')

@section('title', 'Senior Records')

@section('content')
    {{-- MSWDO monitoring: every senior record, view only. --}}
    <div class="row g-3 mb-3">
        @foreach([
            ['Total seniors', $stats['total'], 'bi-people-fill'],
            ['Approved & active', $stats['approved'], 'bi-patch-check-fill'],
            ['Pending / interview', $stats['pending'], 'bi-hourglass-split'],
            ['Social pensioners', $stats['pensioners'], 'bi-bank'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="d-grid rounded-3" style="width:44px;height:44px;place-items:center;background:#e8f3ea;color:#225026;font-size:1.25rem"><i class="bi {{ $icon }}"></i></span>
                        <div><div class="fw-bold fs-4 lh-1">{{ number_format($value) }}</div><small class="text-muted">{{ $label }}</small></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-1">Seniors per barangay</h2>
            <small class="text-muted">Tap a barangay to list its seniors.</small>
        </div>
        <div class="card-body d-flex flex-wrap gap-2">
            @foreach($byBarangay as $row)
                <a href="{{ route('admin.mswdo.seniors', ['barangay_id' => $row->id]) }}" class="btn btn-sm {{ (int) $filters['barangay_id'] === (int) $row->id ? 'btn-success' : 'btn-outline-success' }}">
                    {{ $row->name }} <span class="badge bg-light text-dark ms-1">{{ (int) $row->approved }}/{{ (int) $row->total }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h6 fw-bold mb-1">Senior Records</h2>
                <small class="text-muted">View only. The Encoder and the Barangay keep these records.</small>
            </div>
            <span class="badge text-bg-success">{{ number_format($seniors->total()) }} found</span>
        </div>
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('admin.mswdo.seniors') }}" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label small fw-semibold">Search</label><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name or OSCA ID" data-suggest="seniors"></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Barangay</label>
                    <select name="barangay_id" class="form-select"><option value="">All</option>@foreach($barangays as $b)<option value="{{ $b->id }}" @selected((int) $filters['barangay_id'] === (int) $b->id)>{{ $b->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select"><option value="">All</option>@foreach($statuses as $st)<option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Sex</label>
                    <select name="gender" class="form-select"><option value="">All</option><option value="Male" @selected($filters['gender'] === 'Male')>Male</option><option value="Female" @selected($filters['gender'] === 'Female')>Female</option></select></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-success flex-grow-1" type="submit"><i class="bi bi-funnel"></i> Filter</button>
                    @if(array_filter($filters))<a href="{{ route('admin.mswdo.seniors') }}" class="btn btn-outline-secondary" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>@endif
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>OSCA ID</th><th>Name</th><th>Age</th><th>Sex</th><th>Barangay</th><th>Status</th><th>Social Pension</th><th></th></tr></thead>
                <tbody>
                    @forelse($seniors as $senior)
                        <tr>
                            <td>{{ $senior->osca_id_no ?: '—' }}</td>
                            <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name ? mb_substr($senior->middle_name, 0, 1) . '.' : '' }}</td>
                            <td>{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : ($senior->age ?? '—') }}</td>
                            <td>{{ ['Lalaki' => 'Male', 'Babae' => 'Female'][$senior->gender] ?? ($senior->gender ?: '—') }}</td>
                            <td>{{ $senior->barangay_name ?? '—' }}</td>
                            <td><span class="badge {{ $senior->status === 'Approved' ? 'text-bg-success' : ($senior->status === 'Rejected' ? 'text-bg-danger' : 'text-bg-warning') }}">{{ $senior->status }}</span>@if(!$senior->active)<span class="badge text-bg-secondary ms-1">Inactive</span>@endif</td>
                            <td>{{ ($senior->social_pensioner ?? null) === 'Yes' ? 'Yes' : 'No' }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-success" href="{{ route('admin.mswdo.seniors.show', $senior->id) }}"><i class="bi bi-eye"></i> View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">No senior records match the filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($seniors->hasPages())<div class="card-footer bg-white">{{ $seniors->links() }}</div>@endif
    </div>
@endsection
