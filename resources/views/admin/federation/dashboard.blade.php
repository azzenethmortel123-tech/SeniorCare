@extends('admin.federation.layout')

@section('title', 'Federation Dashboard')
@section('page_title', 'Federation Dashboard')

@section('content')
    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1">Barangay Coordination Overview</h2>
        <p class="text-muted mb-0">Coordinate information, review reports from Barangays, and relay approved changes to OSCA Head.</p>
    </div>
@include('partials.admin_todo')
@include('partials.calendar', ['calendarFor' => 'admin'])
    <div class="row g-3 mb-4">
        @foreach([
            ['label' => 'Barangays', 'value' => $summary['barangays'], 'color' => 'primary'],
            ['label' => 'Reports to Review', 'value' => $summary['incoming_reports'], 'color' => 'warning'],
            ['label' => 'Reports Forwarded', 'value' => $summary['forwarded_reports'], 'color' => 'success'],
            ['label' => 'IDs Awaiting Pickup Readiness', 'value' => $summary['pending_id_handoffs'], 'color' => 'info'],
        ] as $card)
            <div class="col-6 col-xl-3">
                <div class="card metric-card h-100"><div class="card-body">
                    <div class="small text-muted fw-semibold">{{ $card['label'] }}</div>
                    <div class="fs-3 fw-bold text-{{ $card['color'] }}">{{ number_format($card['value']) }}</div>
                </div></div>
            </div>
        @endforeach
    </div>
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <a href="{{ route('admin.federation.service_applications.index') }}" class="card h-100 border-0 shadow-sm text-decoration-none text-dark">
                <div class="card-body p-4">
                    <i class="bi bi-file-earmark-text-fill fs-3 text-warning"></i>
                    <h3 class="h5 fw-bold mt-3">Review Senior Applications</h3>
                    <p class="text-muted mb-0">Accept or reject service applications, track processing stages, and notify seniors of status updates.</p>
                </div>
            </a>
        </div>
        <div class="col-12 col-lg-6">
            <a href="{{ route('admin.federation.archive_reports') }}" class="card h-100 border-0 shadow-sm text-decoration-none text-dark">
                <div class="card-body p-4">
                    <i class="bi bi-inbox-fill fs-3 text-primary"></i>
                    <h3 class="h5 fw-bold mt-3">Barangay Reports</h3>
                    <p class="text-muted mb-0">Review death and transfer reports, then forward them to OSCA Head. Federation does not directly change senior records.</p>
                </div>
            </a>
        </div>
        <div class="col-12 col-lg-6">
            <a href="{{ route('admin.federation.broadcasts') }}" class="card h-100 border-0 shadow-sm text-decoration-none text-dark">
                <div class="card-body p-4">
                    <i class="bi bi-broadcast fs-3 text-success"></i>
                    <h3 class="h5 fw-bold mt-3">Share Information with Barangays</h3>
                    <p class="text-muted mb-0">Send an announcement notification to Barangay Admins and review past Federation broadcasts.</p>
                </div>
            </a>
        </div>
    </div>
    <section class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-1">Recent Registration Activities</h2>
            <p class="text-muted small mb-0">Barangay approval and rejection decisions with remarks.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Senior</th><th>Barangay</th><th>Decision</th><th>Remarks</th></tr></thead>
                <tbody>
                    @forelse($recentRegistrationActivities as $activity)
                        <tr>
                            <td>{{ $activity->created_at ? \Carbon\Carbon::parse($activity->created_at)->format('M d, Y g:i A') : '—' }}</td>
                            <td class="fw-semibold">{{ $activity->last_name }}, {{ $activity->first_name }} {{ $activity->middle_name }}</td>
                            <td>{{ $activity->barangay_name ?? '—' }}</td>
                            <td><span class="badge {{ $activity->new_status === 'Approved' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $activity->new_status }}</span></td>
                            <td>{{ $activity->reason ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No registration decisions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
