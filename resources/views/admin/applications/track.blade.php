@extends($layout)

@section('title', 'Track Application')
@section('page_title', !empty($servicesLink) ? 'Service Applications' : 'Track Application')
@section('page_subtitle', 'Find a service application by tracking number or senior name')

@section('content')
<style>
    .tr-wrap { max-width: 1000px; margin: 0 auto; display: grid; gap: 14px; }
    .tr-card { background: #fff; border: 1px solid #e2dccb; border-radius: 14px; overflow: hidden; }
    .tr-pad { padding: 16px 18px; }
    .tr-search { display: flex; gap: 8px; flex-wrap: wrap; }
    .tr-search .tr-input { position: relative; flex: 1 1 260px; }
    .tr-search .tr-input i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #7a7a6e; pointer-events: none; z-index: 1; }
    .tr-search input.form-control { padding-left: 38px !important; min-height: 46px; font-size: 1rem; }
    .tr-search .btn { min-height: 46px; font-weight: 700; padding-inline: 22px; }
    .btn-osca { background: var(--os-success, #2f7d3a); border-color: var(--os-success, #2f7d3a); color: #fff; }
    .btn-osca:hover { background: var(--os-forest-2, #256530); border-color: var(--os-forest-2, #256530); color: #fff; }
    .tr-label { font-size: .78rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--os-text-2, #6b7280); margin-bottom: 2px; }
    .tr-number { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 1.35rem; font-weight: 700; color: var(--os-forest, #183324); letter-spacing: .03em; }
    .tr-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
    .tr-status { display: inline-block; padding: 4px 12px; border-radius: 99px; font-weight: 700; font-size: .85rem; background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); }
    .tr-status.done { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
    .tr-status.bad { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .tr-timeline { list-style: none; margin: 0; padding: 0; }
    .tr-timeline li { position: relative; padding: 0 0 18px 28px; }
    .tr-timeline li::before { content: ""; position: absolute; left: 7px; top: 18px; bottom: 0; width: 2px; background: #e2dccb; }
    .tr-timeline li:last-child::before { display: none; }
    .tr-timeline li::after { content: ""; position: absolute; left: 0; top: 3px; width: 16px; height: 16px; border-radius: 50%; background: var(--os-success, #2f7d3a); border: 3px solid var(--os-success-soft, #e7f4e9); }
    .tr-timeline li.current::after { background: var(--os-amber, #c9a227); border-color: var(--os-warning-soft, #fef3c7); }
    .tr-timeline strong { color: var(--os-forest, #183324); }
    .tr-timeline small { color: var(--os-text-2, #6b7280); }
    .tr-note { margin-top: 4px; padding: 6px 10px; border-radius: 8px; background: #f8f6ef; font-size: .9em; }
    .tr-result { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; padding: 12px 18px; border-top: 1px solid #efe9da; color: inherit; text-decoration: none; }
    .tr-result:hover { background: #f8f6ef; }
    .tr-result .tr-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; color: var(--os-forest, #183324); min-width: 150px; }
    .tr-result .tr-who { flex: 1 1 220px; }
</style>

@php
    $statusTone = fn ($status) => match ($status) { 'Claimed' => 'done', 'Rejected' => 'bad', default => '' };
@endphp

<div class="tr-wrap">
    @if(!empty($servicesLink))
        <nav aria-label="Breadcrumb" class="small">
            <a href="{{ $servicesLink }}" class="text-success fw-semibold text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Service Applications</a>
            <span class="text-muted"> / Track application</span>
        </nav>
    @endif
    <form class="tr-card tr-pad tr-search" method="GET" action="{{ route('admin.applications.track') }}" role="search">
        <label class="visually-hidden" for="trackQ">Tracking number or senior name</label>
        <div class="tr-input"><i class="bi bi-search"></i>
            <input class="form-control" id="trackQ" name="q" value="{{ $search }}" placeholder="OSCA-2026-00123 or senior name" autocomplete="off" {{ $application ? '' : 'autofocus' }}>
        </div>
        <button class="btn btn-osca" type="submit">Track</button>
        @if(session('role') === 'barangay_admin')
            <small class="text-muted w-100">Only applications of seniors in your barangay are found.</small>
        @endif
    </form>

    @if(!$application)
        @if($search !== '')
            <section class="tr-card">
                <div class="tr-pad"><strong>{{ $results->count() }}</strong> application(s) found for “{{ $search }}”</div>
                @forelse($results as $row)
                    <a class="tr-result" href="{{ route('admin.applications.track.show', $row->id) }}">
                        <span class="tr-mono">{{ \App\Services\ApplicationTracking::number($row) }}</span>
                        <span class="tr-who"><strong>{{ $row->last_name }}, {{ $row->first_name }}</strong><small class="d-block text-muted">{{ $row->service_name }}@if($row->barangay_name) · {{ $row->barangay_name }}@endif</small></span>
                        <span class="tr-status {{ $statusTone($row->step_status) }}">{{ $row->step_status }}</span>
                    </a>
                @empty
                    <div class="tr-pad pt-0 text-muted">No application matches. Check the tracking number, or try the senior's surname.</div>
                @endforelse
            </section>
        @else
            <div class="tr-card tr-pad text-muted">
                <i class="bi bi-info-circle me-1"></i> The tracking number is shown to the senior on their Services page, e.g. <strong>OSCA-2026-00123</strong>. You can also type only the last digits, or the senior's name.
            </div>
        @endif
    @else
        @php $number = \App\Services\ApplicationTracking::number($application); @endphp
        <section class="tr-card tr-pad d-grid gap-3">
            <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start">
                <div>
                    <div class="tr-label">Tracking number</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="tr-number" id="trNumber">{{ $number }}</span>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-tr-copy="{{ $number }}"><i class="bi bi-copy"></i> Copy</button>
                    </div>
                </div>
                <span class="tr-status {{ $statusTone($application->step_status) }}">{{ $application->step_status }}</span>
            </div>
            <div class="tr-grid">
                <div><div class="tr-label">Service</div><strong>{{ $application->service_name }}</strong></div>
                <div><div class="tr-label">Senior</div><strong>{{ $application->last_name }}, {{ $application->first_name }}</strong>
                    <small class="d-block text-muted">{{ $application->osca_id_no ?: 'No OSCA ID yet' }}@if($application->barangay_name) · {{ $application->barangay_name }}@endif</small></div>
                <div><div class="tr-label">Filed on</div>{{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->format('M j, Y g:i A') }}</div>
                @if(!empty($application->submitted_by))
                    <div><div class="tr-label">Sent by</div>{{ $application->submitted_by }}, for the senior</div>
                @endif
                @if(($application->step_status ?? null) === 'Ready for Pickup' && !empty($application->pickup_date))
                    <div><div class="tr-label">Pickup day</div>{{ \App\Services\PickupSchedule::english($application) }}</div>
                @endif
                <div><div class="tr-label">{{ $finished ? 'Total time' : 'Time so far' }}</div><strong>{{ $totalTime }}</strong></div>
                <div><div class="tr-label">Responsible office</div>{{ $routing['office'] ?? $office ?? 'OSCA Office' }}</div>
                @if(!empty($routing) && !$routing['done'])
                    <div><div class="tr-label">Now with</div><strong>{{ $routing['with'] }}</strong>
                        @if($routing['next'])<small class="d-block text-muted">Next: {{ $routing['next'] }}</small>@endif</div>
                @endif
                @if(!empty($application->due_at))
                    <div><div class="tr-label">Due</div>{{ \Carbon\Carbon::parse($application->due_at)->format('M j, Y g:i A') }}
                        <div>@include('partials.due_badge', ['application' => $application])</div></div>
                @endif
            </div>
            @if($application->step_status === 'Rejected' && $application->reject_reason)
                <div class="tr-note"><strong>Reason:</strong> {{ $application->reject_reason }}</div>
            @endif
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-osca btn-sm" href="{{ route('admin.applications.documents', $application->id) }}"><i class="bi bi-file-earmark-text"></i> Requirement documents</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.applications.slip', $application->id) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Slip for the senior</a>
                @if($openInList)
                    <a class="btn btn-outline-secondary btn-sm" href="{{ $openInList[1] }}"><i class="bi bi-box-arrow-up-right"></i> {{ $openInList[0] }}</a>
                @endif
            </div>
        </section>

        <section class="tr-card tr-pad">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1"></i> History</h6>
            @if($history)
                <ol class="tr-timeline">
                    @foreach(array_reverse($history) as $i => $step)
                        <li class="{{ $i === 0 && !$finished ? 'current' : '' }}">
                            <strong>{{ $step['from'] ? $step['from'] . ' → ' : '' }}{{ $step['to'] }}</strong>
                            <small class="d-block">{{ $step['at']->format('M j, Y g:i A') }}@if($step['waited']) · after {{ $step['waited'] }}@endif</small>
                            @if($step['note'])<div class="tr-note">{{ $step['note'] }}</div>@endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="text-muted mb-0">No steps recorded yet.</p>
            @endif
        </section>
    @endif
</div>

<script>
document.querySelectorAll('[data-tr-copy]').forEach(btn => btn.addEventListener('click', async () => {
    const text = btn.dataset.trCopy;
    try { await navigator.clipboard.writeText(text); }
    catch (e) { const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); }
    const old = btn.innerHTML; btn.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(() => { btn.innerHTML = old; }, 1600);
}));
</script>
@endsection
