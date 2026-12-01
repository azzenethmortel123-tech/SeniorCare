@extends('layouts.staff')

@section('title', 'Applications Monitoring')
@section('page_title', 'Applications Monitoring')

@section('content')
<style>
    .am-filters { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 8px; align-items: end; }
    .am-filters .btn { width: auto !important; }
    .am-sub { display: block; color: #64748b; font-size: .78rem; }
    @media (max-width: 767px) {
        .am-filters { grid-template-columns: 1fr 1fr; }
        .am-filters > :first-child { grid-column: 1 / -1; }
        .am-stack thead { display: none; }
        .am-stack, .am-stack tbody, .am-stack tr, .am-stack td { display: block; width: 100%; }
        .am-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
        .am-stack td { padding: 3px 0 !important; border: 0 !important; }
        .am-stack td[data-label]::before { content: attr(data-label) ': '; color: #64748b; font-size: .74rem; font-weight: 700; text-transform: uppercase; }
    }
</style>

<div class="alert alert-light border small mb-3"><i class="bi bi-eye me-1"></i> For monitoring only. Services are processed by the Federation President, and incentives by the Head Admin.</div>

<div class="content-card">
    <form method="GET" action="{{ route('staff.applications') }}" class="am-filters mb-3">
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="amSearch">Search</label>
            <input type="search" id="amSearch" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Senior or service">
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="amKind">Type</label>
            <select id="amKind" name="kind" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="services" @selected(request('kind') === 'services')>Services</option>
                <option value="incentives" @selected(request('kind') === 'incentives')>Incentives</option>
            </select>
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="amStatus">Status</label>
            <select id="amStatus" name="status" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label small fw-bold text-muted mb-1" for="amBarangay">Barangay</label>
            <select id="amBarangay" name="barangay" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($barangays as $barangay)
                    <option value="{{ $barangay->id }}" @selected((string) request('barangay') === (string) $barangay->id)>{{ $barangay->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-funnel"></i> Filter</button>
    </form>

    <div class="table-responsive">
        <table class="table align-middle mb-0 am-stack">
            <thead><tr><th>Senior</th><th>Application</th><th>Barangay</th><th>Status</th><th>Applied</th><th>Last update</th></tr></thead>
            <tbody>
                @forelse($applications as $application)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('staff.seniors.show', $application->senior_id) }}" class="text-decoration-none">{{ $application->last_name }}, {{ $application->first_name }}</a></td>
                        <td data-label="Application">{{ $application->service_name }}</td>
                        <td data-label="Barangay">{{ $application->barangay_name ?: '—' }}</td>
                        <td data-label="Status"><span class="badge bg-light text-dark border">{{ $application->step_status }}</span></td>
                        <td data-label="Applied">{{ \Carbon\Carbon::parse($application->applied_at)->format('M d, Y') }}</td>
                        <td data-label="Last update">{{ \Carbon\Carbon::parse($application->updated_at)->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No applications match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $applications->links() }}</div>
</div>
@endsection
