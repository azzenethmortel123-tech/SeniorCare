{{-- OSCA Head dashboard (SeniorCare design). Needs $head from App\Services\HeadDashboardData::build(). --}}
@include('partials.dash_styles')
@php $stats = $head['stats']; @endphp

<div class="dh-stats">
    <a href="{{ route('admin.head.seniors') }}" class="dh-stat is-dark">
        <span>All seniors</span>
        <strong>{{ number_format($stats['all']) }}</strong>
        <small>Every status, all barangays</small>
    </a>
    <a href="{{ route('admin.head.seniors', ['status' => 'Pending']) }}" class="dh-stat">
        <span>Pending</span>
        <strong>{{ number_format($stats['pending']) }}</strong>
        <small>Pending or for interview</small>
    </a>
    <a href="{{ route('admin.head.seniors', ['status' => 'Approved']) }}" class="dh-stat">
        <span>Approved</span>
        <strong>{{ number_format($stats['approved']) }}</strong>
        <small>Registered members</small>
    </a>
    <a href="{{ route('admin.head.seniors', ['status' => 'Rejected']) }}" class="dh-stat">
        <span>Rejected</span>
        <strong>{{ number_format($stats['rejected']) }}</strong>
        <small>Returned or not approved</small>
    </a>
</div>

<div class="dh-grid is-even">
    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Incoming events</h2>
            <a href="{{ route('admin.head.events') }}" class="dh-link">View all →</a>
        </div>
        @forelse($head['events'] as $event)
            <div class="dh-row">
                <span><strong>{{ $event->title }}</strong><small>{{ $event->category ?: 'Event' }}</small></span>
                <span class="dh-pill is-green">{{ \Carbon\Carbon::parse($event->date)->format('M d, Y') }}</span>
            </div>
        @empty
            @include('partials.empty_state', ['icon' => 'bi-calendar-event', 'compact' => true, 'title' => 'No upcoming events.'])
        @endforelse
    </section>

    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Incoming pension releases</h2>
            <a href="{{ route('admin.head.allowances') }}" class="dh-link">View all →</a>
        </div>
        @forelse($head['releases'] as $release)
            <div class="dh-row">
                <span>
                    <strong>{{ $release->title }}</strong>
                    <small>{{ \App\Services\IncentivePayouts::typeLabel($release->release_type, 'Allowance') }} · {{ number_format((int) $release->beneficiary_slots) }} senior(s)</small>
                </span>
                <span class="dh-actions">
                    <span class="dh-pill is-green">{{ \Carbon\Carbon::parse($release->date_released)->format('M d, Y') }}</span>
                    <a href="{{ route('admin.head.allowances.view', $release->id) }}" class="dh-btn is-light">Details</a>
                </span>
            </div>
        @empty
            @include('partials.empty_state', ['icon' => 'bi-cash-coin', 'compact' => true, 'title' => 'No upcoming pension releases.'])
        @endforelse
    </section>
</div>

@include('partials.urgent_health_card', [
    'urgentHealth' => $head['urgent_health'],
    'urgentHealthUrl' => route('admin.reports.health', ['level' => 'urgent']) . '#flagged',
])

@include('partials.dashboard_analytics', ['analytics' => \App\Services\DashboardAnalytics::build()])

@include('partials.illness_trends', [
    'trends' => \App\Services\IllnessTrends::build(request()),
    'trendsLink' => route('admin.reports.health'),
])

@include('partials.admin_todo')

<div class="dh-grid">
    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Pending registrations</h2>
            <a href="{{ route('admin.head.seniors', ['status' => 'Pending']) }}" class="dh-link">View all →</a>
        </div>
        @if($head['pending']->isNotEmpty())
            <div class="table-responsive">
                <table class="dh-table">
                    <thead><tr><th>Name</th><th>Barangay</th><th>Encoded by</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach($head['pending'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->name }}</td>
                                <td>{{ $row->barangay }}</td>
                                <td>{{ $row->by }}</td>
                                <td><x-status-badge :status="$row->status" /></td>
                                <td class="text-end"><a href="{{ route('admin.seniors.show', $row->id) }}" class="dh-link">Review</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            @include('partials.empty_state', ['icon' => 'bi-hourglass-split', 'compact' => true, 'title' => 'No registrations are waiting for a decision.'])
        @endif
    </section>

    <section class="dh-dark">
        <span class="dh-kicker">Decision support</span>
        <h2>Priority for assistance</h2>
        <p>Ranked by age, health status, income source and living arrangement.</p>
        @forelse($head['priority'] as $index => $person)
            <div class="dh-rank">
                <b>{{ $index + 1 }}</b>
                <span><strong>{{ $person->name }}</strong><small>{{ $person->detail }}</small></span>
                <span class="dh-band {{ strtolower($person->band) === 'high' ? 'is-high' : '' }}" style="flex:none">{{ $person->band }}</span>
            </div>
        @empty
            <p class="mb-3">No ranking yet. Open the DSS report to rank the approved seniors.</p>
        @endforelse
        <a href="{{ route('admin.head.beneficiary_ranking') }}" class="dh-btn is-gold mt-2">Open DSS report</a>
    </section>
</div>

<div class="dh-grid is-even">
    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Assistance requests</h2>
            <a href="{{ route('admin.head.services') }}" class="dh-link">View all →</a>
        </div>
        @forelse($head['requests'] as $request)
            <div class="dh-row">
                <span><strong>{{ $request->service }}</strong><small>{{ $request->who }}</small></span>
                <span class="dh-actions">
                    <x-status-badge :status="$request->step" />
                    <a href="{{ route('admin.head.services', ['search' => $request->service]) }}" class="dh-btn is-light">Details</a>
                </span>
            </div>
        @empty
            @include('partials.empty_state', ['icon' => 'bi-life-preserver', 'compact' => true, 'title' => 'No open assistance requests.'])
        @endforelse
    </section>

    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Quarterly health check</h2>
            <p>Q{{ $head['quarter'] }}, {{ $head['year'] }} · completion by barangay</p>
        </div>
        @forelse($head['health'] as $barangay)
            <div class="dh-bar">
                <div class="dh-bar-top"><span>{{ $barangay->name }}</span><span>{{ $barangay->percent }}%</span></div>
                <div class="dh-bar-track"><i style="width: {{ $barangay->percent }}%"></i></div>
            </div>
        @empty
            @include('partials.empty_state', ['icon' => 'bi-people', 'compact' => true, 'title' => 'No approved seniors yet.'])
        @endforelse
        <a href="{{ route('admin.reports.health') }}" class="dh-link">Open Health Monitoring →</a>
    </section>
</div>

<div class="dh-grid is-single">
    <section class="dh-card">
        <div class="dh-card-head">
            <h2>Recent Registration Activities</h2>
            <a href="{{ route('admin.head.senior_id_issuance') }}" class="dh-link">ID Issuance Queue →</a>
            <p>Barangay approval and rejection decisions with remarks.</p>
        </div>
        @if(($recentRegistrationActivities ?? collect())->isNotEmpty())
            <div class="table-responsive">
                <table class="dh-table">
                    <thead><tr><th>Date</th><th>Senior</th><th>Barangay</th><th>Decision</th><th>Remarks</th></tr></thead>
                    <tbody>
                        @foreach($recentRegistrationActivities as $activity)
                            <tr>
                                <td class="text-nowrap">{{ $activity->created_at ? \Carbon\Carbon::parse($activity->created_at)->format('M d, g:i A') : '—' }}</td>
                                <td class="fw-semibold">{{ $activity->last_name }}, {{ $activity->first_name }}</td>
                                <td>{{ $activity->barangay_name ?? '—' }}</td>
                                <td><x-status-badge :status="$activity->new_status" /></td>
                                <td>{{ $activity->reason ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            @include('partials.empty_state', ['icon' => 'bi-clipboard-check', 'compact' => true, 'title' => 'No registration decisions recorded yet.'])
        @endif
    </section>
</div>
