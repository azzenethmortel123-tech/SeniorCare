<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beneficiary Ranking - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: var(--os-forest, #18371b); --green-soft: var(--os-forest-soft, #edf7ee); --bg: var(--os-ivory, #f4f6f9); --border: var(--os-border-strong, #cbd5e1); --muted: var(--os-text-2, #64748b); }
        body { margin: 0; background: var(--bg); color: var(--os-text, #0f172a); font-family: Arial, Helvetica, sans-serif; font-size: .9rem; }
        .sidebar-panel { background: var(--green); min-height: 100vh; width: 260px; position: fixed; inset: 0 auto 0 0; z-index: 1040; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 2px 0 8px rgba(0,0,0,.1); }
        .sidebar-logo-area { padding: 18px 20px; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sidebar-brand-title { color: #fff; font-size: 1.15rem; font-weight: 700; letter-spacing: .5px; margin: 0; }
        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav .nav-link { color: rgba(255,255,255,.8); display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 4px; margin-bottom: 4px; font-size: .88rem; font-weight: 600; text-decoration: none; }
        .sidebar-nav .nav-link:hover { color: #fff; background: var(--os-forest-2, #295b2e); } .sidebar-nav .nav-link.active { background: #fff; color: var(--green) !important; }
        .sidebar-footer { padding: 14px 16px; border-top: 1px solid rgba(255,255,255,.1); } .btn-logout { color: var(--os-danger-soft, #fca5a5); display: flex; justify-content: center; gap: 8px; padding: 8px 12px; text-decoration: none; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { background: #fff; border-bottom: 1px solid var(--border); padding: 14px 28px; position: sticky; top: 0; z-index: 1020; }
        .dashboard-container { padding: 20px 28px; }
        .summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .summary-card, .filter-card, .table-card { background: #fff; border: 1px solid var(--border); border-radius: 4px; }
        .summary-card { border-left: 4px solid var(--green); padding: 14px 16px; }
        a.summary-card { display: block; color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
        a.summary-card:hover { box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-1px); }
        .summary-card.high { border-left-color: var(--os-danger, #dc2626); } .summary-card.medium { border-left-color: var(--os-warning, #d97706); } .summary-card.low { border-left-color: var(--os-info, #2563eb); }
        .summary-value { font-size: 1.4rem; font-weight: 700; margin: 0; } .summary-label { color: var(--muted); font-size: .78rem; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; margin: 0; }
        .filter-card { padding: 16px; margin-bottom: 16px; } .filter-label { color: var(--muted); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
        .table-card { overflow: hidden; } .table-wrap { overflow-x: auto; } table { min-width: 900px; margin: 0; }
        th { background: var(--green) !important; color: #fff !important; font-size: .78rem; letter-spacing: .3px; text-transform: uppercase; white-space: nowrap; }
        td, th { padding: 10px 12px !important; vertical-align: middle; border-color: var(--os-beige, #e2e8f0); } tbody tr:nth-child(even) { background: var(--os-ivory-2, #fafafa); }
        .score { color: var(--green); font-size: 1.15rem; font-weight: 800; } .band { border-radius: 3px; font-size: .78rem; font-weight: 700; padding: 4px 8px; }
        .band-high { background: var(--os-danger-soft, #fef2f2); color: var(--os-danger, #b91c1c); } .band-medium { background: var(--os-warning-soft, #fff7ed); color: var(--os-warning, #b45309); } .band-low { background: var(--os-info-soft, #eff6ff); color: var(--os-info, #1d4ed8); }
        .btn-view { background: #fff; border: 1px solid var(--green); color: var(--green); font-size: .78rem; font-weight: 700; padding: 5px 10px; border-radius: 3px; white-space: nowrap; }
        .btn-view:hover { background: var(--green); color: #fff; }
        .priority-modal { align-items: center; background: rgba(15, 23, 42, .55); display: none; inset: 0; justify-content: center; padding: 16px; position: fixed; z-index: 2000; }
        .priority-modal.is-open { display: flex; }
        .priority-dialog { background: #fff; border: 1px solid var(--border); border-radius: 6px; box-shadow: 0 18px 50px rgba(15, 23, 42, .25); max-height: min(720px, 90vh); max-width: 620px; overflow-y: auto; width: 100%; }
        .priority-dialog-header { align-items: flex-start; background: var(--green); color: #fff; display: flex; justify-content: space-between; padding: 18px 20px; }
        .priority-dialog-header h5 { font-size: 1.05rem; margin: 0; } .priority-dialog-header small { color: rgba(255,255,255,.75); }
        .priority-dialog-close { background: transparent; border: 0; color: #fff; font-size: 1.35rem; line-height: 1; padding: 0; }
        .priority-dialog-body { padding: 20px; } .detail-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 18px; }
        .detail-item { background: var(--os-ivory-2, #f8fafc); border: 1px solid var(--os-beige, #e2e8f0); border-radius: 3px; padding: 10px; } .detail-label { color: var(--muted); display: block; font-size: .78rem; font-weight: 700; text-transform: uppercase; } .detail-value { display: block; font-weight: 700; margin-top: 3px; }
        .priority-dialog-body h6 { border-bottom: 1px solid var(--os-beige, #e2e8f0); color: var(--green); font-size: .78rem; letter-spacing: .3px; margin: 14px 0 8px; padding-bottom: 6px; text-transform: uppercase; }
        .priority-dialog-body ul { margin: 0; padding-left: 20px; } .priority-dialog-body li { margin-bottom: 5px; }
        .pagination { margin: 0; } .pagination .page-link { color: var(--green); }
        @media (max-width: 991px) { .sidebar-panel { margin-left: -260px; } .main-workspace { margin-left: 0; } .dashboard-container { padding: 15px; } .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575px) { .workspace-banner { padding: 12px 15px; } .summary-grid { gap: 8px; } .summary-card { padding: 10px; } }
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2"><button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle menu"><i class="bi bi-list fs-5"></i></button><div><h5 class="fw-bold mb-0">Beneficiary Ranking</h5><small class="text-secondary">Advisory priority by program; eligibility must be verified separately</small></div></div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.head.dss_reports', ['program_key' => $programKey]) }}" class="btn btn-sm btn-outline-success">DSS Reports</a>
                <div class="text-end d-none d-sm-block"><span class="d-block fw-bold" style="font-size:.85rem">Head Administrator</span><small class="text-secondary"><i class="bi bi-circle-fill text-success me-1" style="font-size:.45rem"></i> Online</small></div>
            </div>
        </header>
        <div class="dashboard-container">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($policyStatus === 'review_required')
                <div class="alert alert-warning">
                    <strong>No approved active ruleset is available for {{ $programs[$programKey]['label'] }}.</strong>
                    No official scores are shown or generated until the Head Admin approves a valid, versioned ruleset. Existing snapshots remain audit history only.
                    <a href="{{ route('admin.head.dss_policy') }}">Review the program rules</a>.
                </div>
            @else
                <div class="alert alert-success">Active approved ruleset {{ $activeRuleset['version'] }} is used for {{ $programs[$programKey]['label'] }}. Scores are advisory, not an approval/denial or a program eligibility decision.</div>
            @endif
            <div class="alert alert-light border small mb-3" role="note">
                <strong>Order used:</strong> verified IP seniors first, then the oldest, then the higher DSS score. This is for assistance prioritization only.
                The DSS never decides social pension eligibility and never changes the LGU pension masterlist.
            </div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="small text-muted">
                    @if($lastRankingRun)
                        Last refresh: {{ \Illuminate\Support\Carbon::parse($lastRankingRun->created_at)->format('M d, Y g:i A') }}
                        · by Admin #{{ $lastRankingRun->actor_id ?? 'unknown' }}
                        · {{ $lastRankingRun->beneficiary_count }} seniors
                        · {{ $lastRankingRun->ruleset_version }}
                    @else
                        Ranking has not been refreshed under the active approved ruleset.
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.head.beneficiary_ranking.refresh') }}">
                    @csrf
                    <input type="hidden" name="program_key" value="{{ $programKey }}">
                    <button type="submit" class="btn btn-sm btn-outline-success" @disabled($policyStatus !== 'approved') data-confirm="Recalculate and save the current scores for all active, approved seniors in this program?">
                        <i class="bi bi-arrow-repeat me-1"></i> Refresh current ranking
                    </button>
                </form>
            </div>
            <div class="summary-grid">
                @foreach([['', '', 'total', 'Scored beneficiaries'], ['High', 'high', 'high', 'High priority'], ['Medium', 'medium', 'medium', 'Medium priority'], ['Low', 'low', 'low', 'Low priority']] as [$band, $bandClass, $summaryKey, $bandLabel])
                    <a href="{{ request()->fullUrlWithQuery(['priority_band' => $band ?: null, 'page' => null]) }}" title="Show {{ strtolower($bandLabel) }}"
                       class="summary-card {{ $bandClass }} {{ (string) request('priority_band') === $band ? 'is-current' : '' }}"><p class="summary-value">{{ $summary[$summaryKey] }}</p><p class="summary-label">{{ $bandLabel }}</p></a>
                @endforeach
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" aria-label="IP priority">
                @foreach([
                    ['verified', 'Verified IP (priority)', 'bg-success', $ipCounts['verified']],
                    ['unverified', 'IP not yet verified', 'bg-warning text-dark', $ipCounts['unverified']],
                    ['unknown', 'IP status unknown', 'bg-secondary', $ipCounts['unknown']],
                ] as [$ipKey, $ipLabel, $ipClass, $ipCount])
                    <a href="{{ request()->fullUrlWithQuery(['ip' => $ipFilter === $ipKey ? null : $ipKey, 'page' => null]) }}" class="badge {{ $ipClass }} text-decoration-none fs-6 fw-semibold {{ $ipFilter && $ipFilter !== $ipKey ? 'opacity-50' : '' }}">
                        {{ $ipCount }} · {{ $ipLabel }}
                    </a>
                @endforeach
            </div>

            <div class="filter-card">
                <form method="GET" action="{{ route('admin.head.beneficiary_ranking') }}">
                    <div class="row g-2 align-items-end">
                        <div class="col-lg-2 col-md-4"><label class="filter-label">Program</label><select name="program_key" class="form-select form-select-sm">@foreach($programs as $key => $definition)<option value="{{ $key }}" @selected($programKey === $key)>{{ $definition['label'] }}</option>@endforeach</select></div>
                        <div class="col-lg-2 col-md-4"><label class="filter-label">Priority band</label><select name="priority_band" class="form-select form-select-sm"><option value="">All bands</option><option value="High" @selected(request('priority_band') === 'High')>High</option><option value="Medium" @selected(request('priority_band') === 'Medium')>Medium</option><option value="Low" @selected(request('priority_band') === 'Low')>Low</option></select></div>
                        <div class="col-lg-2 col-md-4"><label class="filter-label">Barangay</label><select name="barangay_id" class="form-select form-select-sm"><option value="">All barangays</option>@foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((string) request('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>@endforeach</select></div>
                        <div class="col-lg-2 col-md-4"><label class="filter-label">Assessment status</label><select name="assessment_status" class="form-select form-select-sm"><option value="all" @selected($assessmentStatus === 'all')>All records</option><option value="assessed" @selected($assessmentStatus === 'assessed')>Complete</option><option value="incomplete" @selected($assessmentStatus === 'incomplete')>Incomplete</option><option value="outdated" @selected($assessmentStatus === 'outdated')>Outdated</option><option value="not_assessed" @selected($assessmentStatus === 'not_assessed')>Not assessed</option></select></div>
                        <div class="col-lg-3 col-md-5"><label class="filter-label">Search</label><input name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name or OSCA ID"></div>
                        <div class="col-lg-1 col-md-3"><button class="btn btn-success btn-sm w-100" style="background:var(--green);border-color:var(--green)" aria-label="Apply filters" title="Apply filters"><i class="bi bi-funnel" aria-hidden="true"></i></button></div>
                    </div>
                </form>
            </div>

            <div class="table-card">
                <div class="p-3 border-bottom"><strong>Ranked beneficiaries</strong><span class="text-secondary ms-2">{{ $ranking->total() }} matching records</span><small class="d-block text-secondary mt-1">Verified IP seniors come first, then the oldest seniors. Unverified IP status gets no priority. DSS scores remain advisory.</small></div>
                <div class="table-wrap"><table class="table table-sm"><thead><tr><th>Rank</th><th>Beneficiary</th><th>OSCA ID</th><th>Barangay</th><th>Age</th><th>Program eligibility</th><th>Score</th><th>Band</th><th>Assessment status</th><th>Calculated</th><th>Basis / Data Quality</th><th>View</th></tr></thead><tbody>
                    @forelse($ranking as $index => $priority)
                        <tr @if(\App\Services\BeneficiaryPrioritizationService::isVerifiedIp($priority)) class="table-success" @endif><td class="fw-bold">{{ $activeRuleset ? $ranking->firstItem() + $index : '—' }}</td><td class="fw-bold" style="color:var(--green)">{{ $priority->last_name }}, {{ $priority->first_name }} {{ $priority->middle_name }} @if(\App\Services\BeneficiaryPrioritizationService::isVerifiedIp($priority))<span class="badge bg-success ms-1"><i class="bi bi-patch-check-fill"></i> Verified IP</span>@elseif(($priority->ip_status ?? null) === 'Yes')<span class="badge bg-warning text-dark ms-1">IP: not verified</span>@endif</td><td>{{ $priority->osca_id_no ?: 'Not assigned' }}</td><td>{{ $priority->barangay_name ?: 'Not set' }}</td><td>{{ $priority->age ?: '—' }}</td><td><span class="badge bg-secondary-subtle text-secondary-emphasis">Not assessed</span></td><td class="score">{{ $priority->score !== null ? $priority->score . '/100' : '—' }}</td><td>@if($priority->priority_band)<span class="band band-{{ strtolower($priority->priority_band) }}">{{ $priority->priority_band }}</span>@else — @endif</td><td><span class="badge {{ $priority->assessment_status === 'assessed' ? 'bg-success-subtle text-success-emphasis' : ($priority->assessment_status === 'incomplete' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary-emphasis') }}">{{ str_replace('_', ' ', ucfirst($priority->assessment_status)) }}</span></td><td>{{ $priority->calculated_at ? \Illuminate\Support\Carbon::parse($priority->calculated_at)->format('M d, Y') : '—' }}</td><td>{{ count($priority->reasons ?? []) }} factors · {{ count($priority->missing_data ?? []) }} missing · {{ count($priority->data_quality_flags ?? []) }} flag(s)</td><td><button type="button" class="btn-view priority-view-btn" data-name="{{ $priority->last_name }}, {{ $priority->first_name }} {{ $priority->middle_name }}" data-osca-id="{{ $priority->osca_id_no ?: 'Not assigned' }}" data-barangay="{{ $priority->barangay_name ?: 'Not set' }}" data-age="{{ $priority->age ?: '—' }}" data-score="{{ $priority->score ?? '' }}" data-band="{{ $priority->priority_band ?? '' }}" data-status="{{ $priority->senior_status }}" data-eligibility="Not assessed" data-calculated="{{ $priority->calculated_at ? \Illuminate\Support\Carbon::parse($priority->calculated_at)->format('M d, Y') : '—' }}" data-explanation="{{ $priority->explanation ?? '' }}" data-reasons="{!! e(json_encode($priority->reasons ?? [])) !!}" data-missing="{!! e(json_encode($priority->missing_data ?? [])) !!}" data-eligibility-reasons="{!! e(json_encode($priority->eligibility_reasons ?? [])) !!}" data-quality="{!! e(json_encode($priority->data_quality_flags ?? [])) !!}"><i class="bi bi-eye me-1"></i>Review</button></td></tr>
                    @empty
                        <tr><td colspan="12" class="text-center text-secondary py-5">No senior records match these filters.</td></tr>
                    @endforelse
                </tbody></table></div>
                @if($ranking->hasPages())<div class="p-3 border-top">{{ $ranking->links() }}</div>@endif
            </div>
        </div>
    </main>
    <div class="priority-modal" id="priorityModal" role="dialog" aria-modal="true" aria-labelledby="priorityModalTitle">
        <section class="priority-dialog">
            <header class="priority-dialog-header"><div><h5 id="priorityModalTitle">Beneficiary details</h5><small>Priority scoring snapshot</small></div><button type="button" class="priority-dialog-close" id="priorityModalClose" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>
            <div class="priority-dialog-body">
                <div class="detail-grid"><div class="detail-item"><span class="detail-label">Score</span><span class="detail-value score" id="modalScore"></span></div><div class="detail-item"><span class="detail-label">Priority band</span><span class="detail-value" id="modalBand"></span></div><div class="detail-item"><span class="detail-label">Eligibility</span><span class="detail-value" id="modalEligibility"></span></div><div class="detail-item"><span class="detail-label">Senior status</span><span class="detail-value" id="modalStatus"></span></div><div class="detail-item"><span class="detail-label">OSCA ID</span><span class="detail-value" id="modalOscaid"></span></div><div class="detail-item"><span class="detail-label">Barangay</span><span class="detail-value" id="modalBarangay"></span></div><div class="detail-item"><span class="detail-label">Age</span><span class="detail-value" id="modalAge"></span></div></div>
                <h6>Calculated</h6><p id="modalCalculated" class="mb-3"></p>
                <h6>Recommendation explanation</h6><p id="modalExplanation" class="mb-3"></p>
                <h6>Scoring reasons</h6><ul id="modalReasons"></ul>
                <div id="modalEligibilityWrap"><h6>Eligibility notes</h6><ul id="modalEligibilityReasons"></ul></div>
                <div id="modalMissingWrap"><h6>Missing data</h6><ul id="modalMissing"></ul></div>
                <div id="modalQualityWrap"><h6>Data quality / verification</h6><ul id="modalQuality"></ul></div>
            </div>
        </section>
    </div>
</body>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        document.getElementById('sidebarPanel')?.classList.toggle('show');
    });

    const priorityModal = document.getElementById('priorityModal');
    const closePriorityModal = () => priorityModal?.classList.remove('is-open');
    document.querySelectorAll('.priority-view-btn').forEach((button) => {
        button.addEventListener('click', () => {
            const setText = (id, value) => { document.getElementById(id).textContent = value || '—'; };
            document.getElementById('priorityModalTitle').textContent = button.dataset.name;
            setText('modalScore', `${button.dataset.score || '0'}/100`); setText('modalBand', button.dataset.band); setText('modalStatus', button.dataset.status);
            setText('modalEligibility', button.dataset.eligibility);
            setText('modalOscaid', button.dataset.oscaId); setText('modalBarangay', button.dataset.barangay); setText('modalAge', button.dataset.age); setText('modalCalculated', button.dataset.calculated);
            let reasons = []; let missing = []; let eligibilityReasons = []; let quality = [];
            try {
                reasons = JSON.parse(button.dataset.reasons || '[]');
                missing = JSON.parse(button.dataset.missing || '[]');
                eligibilityReasons = JSON.parse(button.dataset.eligibilityReasons || '[]');
                quality = JSON.parse(button.dataset.quality || '[]');
            } catch (error) { console.warn('Unable to read priority explanation data.', error); }
            const renderList = (elementId, items, emptyMessage) => {
                const list = document.getElementById(elementId); list.replaceChildren();
                (items.length ? items : [emptyMessage]).forEach((item) => { const entry = document.createElement('li'); entry.textContent = item; list.appendChild(entry); });
            };
            renderList('modalReasons', reasons, 'No scoring reasons recorded.');
            renderList('modalMissing', missing, '');
            renderList('modalEligibilityReasons', eligibilityReasons, 'Program eligibility has not been assessed.');
            setText('modalExplanation', button.dataset.explanation);
            renderList('modalQuality', quality, 'No known verification flags.');
            document.getElementById('modalMissingWrap').hidden = !missing.length;
            document.getElementById('modalEligibilityWrap').hidden = !eligibilityReasons.length;
            document.getElementById('modalQualityWrap').hidden = !quality.length;
            priorityModal.classList.add('is-open');
        });
    });
    document.getElementById('priorityModalClose')?.addEventListener('click', closePriorityModal);
    priorityModal?.addEventListener('click', (event) => { if (event.target === priorityModal) closePriorityModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closePriorityModal(); });
</script>
</html>
