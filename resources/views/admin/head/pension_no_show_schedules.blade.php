<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pensions & Allowances | OSCA Head</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin:0; background:var(--os-ivory, #f4f6f9); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.88rem; }
        .main-workspace { margin-left:260px; min-height:100vh; padding-bottom:24px; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--os-border-strong, #cbd5e1); }
        .dashboard-container { padding:20px 28px; }
        .schedule-card { border:1px solid var(--os-border-strong, #cbd5e1); background:#fff; }
        .schedule-table { width:100%; border-collapse:collapse; font-size:.8rem; }
        .schedule-table th,.schedule-table td { padding:9px; border:1px solid var(--os-beige, #e2e8f0); vertical-align:middle; }
        .schedule-table th { background:var(--os-ivory-2, #f8fafc); color:var(--os-text-soft, #334155); font-size:.78rem; text-transform:uppercase; white-space:nowrap; }
        .schedule-table tbody tr:nth-child(even) { background:var(--os-ivory-2, #fafafa); }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-5"></i></button>
                <div><h5 class="fw-bold mb-0">Pensions &amp; Allowances</h5><small class="text-muted">Follow-up &amp; Review: schedule the no-shows, review outcomes and print the final reports</small></div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="dashboard-container">
            @include('admin.head.partials.pension_tabs', ['active' => 'review'])
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            <div class="alert alert-info">For releases with no original no-shows, the OSCA Head reviews the original claim report. For releases with no-shows, the OSCA Head sets a follow-up date and venue, the Federation coordinates the Barangays, and the OSCA Head reviews the consolidated outcomes. Print the reviewed report when it is needed.</div>
            @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            @include('admin.head.partials.pension_held_at_office')
            <section class="schedule-card">
                <div class="table-responsive">
                    <table class="schedule-table">
                        <thead>
                            <tr><th>Pension release</th><th>Release date</th><th>Funding agency</th><th>No-show beneficiaries</th><th>Follow-up schedule</th><th>Outcome report</th></tr>
                        </thead>
                        <tbody>
                            @forelse($releases as $release)
                                @php($releaseSchedules = $schedulesByRelease->get($release->id, collect()))
                                @php($releaseSubmission = $releaseSubmissions->get($release->id))
                                @php($reviewRows = $reviewRowsByRelease->get($release->id, collect()))
                                <tr>
                                    <td class="fw-semibold">{{ $release->title }}</td>
                                    <td>{{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('M d, Y') : '—' }}</td>
                                    <td>{{ $release->funding_agency ?: '—' }}</td>
                                    <td>{{ $release->no_show_count }}</td>
                                    <td>
                                        @if((int) $release->no_show_count === 0)
                                            <span class="text-muted small">No separate follow-up required.</span>
                                        @elseif($releaseSchedules->isNotEmpty())
                                            @foreach($releaseSchedules as $schedule)
                                                <div class="mb-2">
                                                    <strong>Cycle {{ $schedule->cycle_number }} · {{ \Carbon\Carbon::parse($schedule->scheduled_date)->format('M d, Y') }}</strong>
                                                    @if($schedule->scheduled_time) · {{ \Carbon\Carbon::parse($schedule->scheduled_time)->format('g:i A') }} @endif
                                                    <div>{{ $schedule->venue }}</div>
                                                    @if($schedule->federation_forwarded_at)
                                                        <span class="badge text-bg-success mt-1">Forwarded to Federation</span>
                                                    @else
                                                        <span class="badge text-bg-warning mt-1">Awaiting Federation coordination</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                            @php($lastConsolidation = $consolidations->get($releaseSchedules->last()->id))
                                            @if($lastConsolidation && $lastConsolidation->reviewed_at)
                                            <form method="POST" action="{{ route('admin.head.pension_no_show_schedules.create') }}" class="border rounded p-2 mt-1">
                                                @csrf
                                                <input type="hidden" name="allowance_release_id" value="{{ $release->id }}">
                                                <div class="small fw-semibold mb-1">Schedule another follow-up cycle</div>
                                                <input type="date" name="scheduled_date" min="{{ today()->addDay()->toDateString() }}" class="form-control form-control-sm mb-1" required aria-label="Follow-up date">
                                                <input type="time" name="scheduled_time" class="form-control form-control-sm mb-1" aria-label="Follow-up time">
                                                <input type="text" name="venue" maxlength="255" class="form-control form-control-sm mb-1" placeholder="Venue" required>
                                                <textarea name="notes" maxlength="1000" class="form-control form-control-sm mb-1" rows="2" placeholder="Notes (optional)"></textarea>
                                                <button type="submit" class="btn btn-sm btn-success">Send to Federation</button>
                                            </form>
                                            @endif
                                        @else
                                            <form method="POST" action="{{ route('admin.head.pension_no_show_schedules.create') }}" class="border rounded p-2 mt-1">
                                                @csrf
                                                <input type="hidden" name="allowance_release_id" value="{{ $release->id }}">
                                                <div class="small fw-semibold mb-1">Set the follow-up date and venue</div>
                                                <input type="date" name="scheduled_date" min="{{ today()->addDay()->toDateString() }}" class="form-control form-control-sm mb-1" required aria-label="Follow-up date">
                                                <input type="time" name="scheduled_time" class="form-control form-control-sm mb-1" aria-label="Follow-up time">
                                                <input type="text" name="venue" maxlength="255" class="form-control form-control-sm mb-1" placeholder="Venue" required>
                                                <textarea name="notes" maxlength="1000" class="form-control form-control-sm mb-1" rows="2" placeholder="Notes (optional)"></textarea>
                                                <button type="submit" class="btn btn-sm btn-success">Send to Federation</button>
                                            </form>
                                        @endif
                                    </td>
                                    <td>
                                        @if((int) $release->no_show_count === 0)
                                            @if($release->beneficiary_count > 0 && (int) $release->claimed_count === (int) $release->beneficiary_count)
                                                <details class="mb-2">
                                                    <summary>Review itemized original claims ({{ $reviewRows->count() }})</summary>
                                                    <div class="table-responsive mt-2">
                                                        <table class="schedule-table">
                                                            <thead><tr><th>OSCA ID</th><th>Beneficiary</th><th>Barangay</th><th>Amount</th><th>Claimed at</th><th>Representative</th></tr></thead>
                                                            <tbody>
                                                            @foreach($reviewRows as $row)
                                                                <tr>
                                                                    <td>{{ $row->osca_id_no ?: '—' }}</td>
                                                                    <td>{{ $row->last_name }}, {{ $row->first_name }} {{ $row->middle_name }}</td>
                                                                    <td>{{ $row->barangay_name ?: 'Unassigned' }}</td>
                                                                    <td>₱{{ number_format((float) $row->amount, 2) }}</td>
                                                                    <td>{{ $row->claimed_at ? \Carbon\Carbon::parse($row->claimed_at)->format('M d, Y g:i A') : '—' }}</td>
                                                                    <td>{{ $row->representative_name ?: 'Self' }}</td>
                                                                </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </details>
                                                @if(!$releaseSubmission)
                                                    <span class="badge text-bg-info">Ready for OSCA Head review</span>
                                                    <form method="POST" action="{{ route('admin.head.pension_releases.review', $release->id) }}" class="mt-2">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-primary">Mark reviewed</button>
                                                    </form>
                                                @else
                                                    <span class="badge text-bg-success">Reviewed</span>
                                                    <small class="d-block text-muted mt-1">{{ \Carbon\Carbon::parse($releaseSubmission->reviewed_at)->format('M d, Y g:i A') }}</small>
                                                @endif
                                            @else
                                                <span class="text-muted">This release does not have a complete all-claimed outcome for no-show-free review.</span>
                                            @endif
                                        @elseif($releaseSchedules->isNotEmpty())
                                            @foreach($releaseSchedules as $schedule)
                                                @php($consolidation = $consolidations->get($schedule->id))
                                                <div class="border rounded p-2 mb-2">
                                                    <strong>Cycle {{ $schedule->cycle_number }}</strong><br>
                                                    @if(!$consolidation)
                                                        <span class="badge text-bg-warning">Awaiting Federation consolidation</span>
                                                    @elseif(!$consolidation->reviewed_at)
                                                        <span class="badge text-bg-info">Ready for OSCA Head review</span>
                                                        @include('admin.head.partials.pension_no_show_consolidated_report', ['snapshot' => $consolidation->report_snapshot, 'scheduleId' => $schedule->id])
                                                        <form method="POST" action="{{ route('admin.head.pension_no_show_schedules.review', $schedule->id) }}" class="mt-2">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-primary">Mark reviewed</button>
                                                        </form>
                                                    @else
                                                        <span class="badge text-bg-success">Reviewed</span>
                                                        @include('admin.head.partials.pension_no_show_consolidated_report', ['snapshot' => $consolidation->report_snapshot, 'scheduleId' => $schedule->id])
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-muted">Set the schedule first</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">No pension no-show beneficiaries are waiting for a follow-up schedule.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <script>document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));</script>
</body>
</html>
