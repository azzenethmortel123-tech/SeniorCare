@extends('admin.federation.layout')

@section('title', 'Federation Dashboard')
@section('page_title', 'Federation Dashboard')

@section('content')
@include('partials.dash_styles')
    <div class="dh-hello">
        <span class="dh-kicker">Magandang araw</span>
        <h1>Barangay Coordination Overview</h1>
        <p class="text-muted mb-0 mt-2">Coordinate information, review reports from Barangays, and relay approved changes to OSCA Head.</p>
    </div>

    <div class="dh-stats">
        <div class="dh-stat is-dark"><span>Barangays</span><strong>{{ number_format($summary['barangays']) }}</strong><small>Under the Federation</small></div>
        <a href="{{ route('admin.federation.archive_reports') }}" class="dh-stat"><span>Reports to Review</span><strong>{{ number_format($summary['incoming_reports']) }}</strong><small>From Barangays</small></a>
        <a href="{{ route('admin.federation.archive_reports') }}" class="dh-stat"><span>Reports Forwarded</span><strong>{{ number_format($summary['forwarded_reports']) }}</strong><small>Sent to OSCA Head</small></a>
        <div class="dh-stat"><span>IDs Awaiting Pickup Readiness</span><strong>{{ number_format($summary['pending_id_handoffs']) }}</strong><small>OSCA IDs</small></div>
    </div>

@include('partials.admin_todo')

    <div class="dh-action-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
        <a href="{{ route('admin.federation.service_applications.index') }}" class="dh-action is-dark">
            <span class="dh-action-icon"><i class="bi bi-file-earmark-text"></i></span>
            <strong>Review Senior Applications</strong>
            <small>Accept or reject service applications, track processing stages, and notify seniors of status updates.</small>
        </a>
        <a href="{{ route('admin.federation.archive_reports') }}" class="dh-action">
            <span class="dh-action-icon"><i class="bi bi-inbox"></i></span>
            <strong>Barangay Reports</strong>
            <small>Review death and transfer reports, then forward them to OSCA Head. Federation does not directly change senior records.</small>
        </a>
        <a href="{{ route('admin.federation.broadcasts') }}" class="dh-action">
            <span class="dh-action-icon"><i class="bi bi-broadcast"></i></span>
            <strong>Share Information with Barangays</strong>
            <small>Send an announcement notification to Barangay Admins and review past Federation broadcasts.</small>
        </a>
    </div>

    <section class="dh-card mb-4">
        <div class="dh-card-head">
            <h2>Recent Registration Activities</h2>
            <p>Barangay approval and rejection decisions with remarks.</p>
        </div>
        @if($recentRegistrationActivities->isNotEmpty())
            <div class="table-responsive">
                <table class="dh-table">
                    <thead><tr><th>Date</th><th>Senior</th><th>Barangay</th><th>Decision</th><th>Remarks</th></tr></thead>
                    <tbody>
                        @foreach($recentRegistrationActivities as $activity)
                            <tr>
                                <td class="text-nowrap">{{ $activity->created_at ? \Carbon\Carbon::parse($activity->created_at)->format('M d, Y g:i A') : '—' }}</td>
                                <td class="fw-semibold">{{ $activity->last_name }}, {{ $activity->first_name }} {{ $activity->middle_name }}</td>
                                <td>{{ $activity->barangay_name ?? '—' }}</td>
                                <td><x-status-badge :status="$activity->new_status" /></td>
                                <td>{{ $activity->reason ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="dh-empty mb-0">No registration decisions recorded yet.</p>
        @endif
    </section>

@include('partials.dashboard_analytics', ['analytics' => \App\Services\DashboardAnalytics::build()])
@include('partials.calendar', ['calendarFor' => 'admin'])
@endsection
