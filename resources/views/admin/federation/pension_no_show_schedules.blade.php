@extends('admin.federation.layout')

@section('title', 'Pensions & Allowances')
@section('page_title', 'Pensions & Allowances')
@section('page_subtitle', 'Follow-up collections for seniors who did not show up')

@section('content')
    @include('admin.federation.partials.pension_tabs', ['active' => 'noshow'])
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <p class="text-muted small mb-3">Follow-up collections for seniors who did not show up. Review the schedule prepared by the OSCA Head, then notify the affected Barangays. Each Barangay sees only its own no-show beneficiaries.</p>
    <section class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Release</th><th>Follow-up collection</th><th>Affected Barangays / reports</th><th>Coordination status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        @php($barangays = $barangaysBySchedule[$schedule->id] ?? collect())
                        <tr>
                            <td><strong>{{ $schedule->release_title }}</strong><br><span class="badge text-bg-light border">Cycle {{ $schedule->cycle_number }}</span><br><small class="text-muted">Original release: {{ \Carbon\Carbon::parse($schedule->date_released)->format('M d, Y') }}</small></td>
                            <td>
                                <strong>{{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}</strong>
                                @if($schedule->scheduled_time) · {{ \Carbon\Carbon::parse($schedule->scheduled_time)->format('g:i A') }} @endif
                                <br>{{ $schedule->venue }}
                                @if($schedule->notes)<br><small class="text-muted">{{ $schedule->notes }}</small>@endif
                            </td>
                            <td>
                                @forelse($barangays as $barangay)
                                    <div>
                                        {{ $barangay->name }} <span class="text-muted">({{ $barangay->no_show_count }})</span>
                                        @if($barangay->report_submitted_at)
                                            <span class="badge text-bg-success">Report submitted</span>
                                            <small class="d-block text-muted">{{ $barangay->follow_up_claimed_count }} claimed · {{ $barangay->no_show_count - $barangay->follow_up_claimed_count }} still not claimed</small>
                                        @else
                                            <span class="badge text-bg-warning">Report pending</span>
                                        @endif
                                    </div>
                                @empty
                                    <span class="text-muted">No current beneficiaries</span>
                                @endforelse
                            </td>
                            <td>
                                @if($schedule->federation_forwarded_at)
                                    <span class="badge text-bg-success">Sent to Barangays</span><br>
                                    <small class="text-muted">{{ \Carbon\Carbon::parse($schedule->federation_forwarded_at)->format('M d, Y g:i A') }}</small>
                                @else
                                    <span class="badge text-bg-warning">Awaiting Federation</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if(!$schedule->federation_forwarded_at && $barangays->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.federation.pension_no_show_schedules.notify_barangays', $schedule->id) }}" data-confirm="Notify all Barangays with current no-show beneficiaries?">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">Notify Barangays</button>
                                    </form>
                                @endif
                                @if($consolidations->get($schedule->id))
                                    <span class="badge text-bg-success">Consolidated {{ \Carbon\Carbon::parse($consolidations->get($schedule->id)->consolidated_at)->format('M d, Y') }}</span>
                                @elseif($schedule->federation_forwarded_at && $barangays->isNotEmpty() && $barangays->filter(fn ($barangay) => $barangay->report_submitted_at !== null)->count() === $barangays->count())
                                    <form method="POST" action="{{ route('admin.federation.pension_no_show_schedules.consolidate', $schedule->id) }}" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Consolidate all reports</button>
                                    </form>
                                @elseif($schedule->federation_forwarded_at)
                                    <small class="d-block text-muted mt-1">{{ $barangays->filter(fn ($barangay) => $barangay->report_submitted_at !== null)->count() }} / {{ $barangays->count() }} reports submitted</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No follow-up schedules have been prepared by OSCA Head.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
