<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DSS Policy Review - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: var(--os-forest, #18371b); --green-soft: var(--os-forest-soft, #edf7ee); --border: var(--os-border-strong, #cbd5e1); --muted: var(--os-text-2, #64748b); --width: 260px; }
        body { margin: 0; background: var(--os-ivory, #f4f6f9); color: var(--os-text, #0f172a); font: .9rem Arial, Helvetica, sans-serif; }
        .sidebar-panel { background: var(--green); min-height: 100vh; width: var(--width); position: fixed; inset: 0 auto 0 0; display: flex; flex-direction: column; justify-content: space-between; z-index: 1040; overflow-y: auto; box-shadow: 2px 0 8px rgba(0,0,0,.1); }
        .sidebar-logo-area { padding: 18px 20px; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sidebar-brand-title { color: #fff; font-size: 1.15rem; font-weight: 700; letter-spacing: .5px; margin: 0; }
        .sidebar-nav { padding: 12px 10px; }
        .sidebar-nav .nav-link { color: rgba(255,255,255,.8); display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 6px; margin-bottom: 4px; font-size: .88rem; font-weight: 600; text-decoration: none; transition: color .15s ease, background .15s ease; }
        .sidebar-nav .nav-link:hover { color: #fff; background: var(--os-forest-2, #295b2e); }
        .sidebar-nav .nav-link.active { background: #fff; color: var(--green) !important; }
        .sidebar-footer { padding: 14px 16px; border-top: 1px solid rgba(255,255,255,.1); }
        .btn-logout { color: var(--os-danger-soft, #fca5a5); display: flex; justify-content: center; gap: 8px; padding: 8px 12px; text-decoration: none; }
        .btn-logout:hover { color: #fff; }
        .main-workspace { margin-left: var(--width); min-height: 100vh; }
        .workspace-banner { background: #fff; border-bottom: 1px solid var(--border); padding: 16px 28px; position: sticky; top: 0; z-index: 1020; }
        .dashboard-container { padding: 22px 28px; }
        .policy-card { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 18px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(15,23,42,.03); }
        .policy-card h2 { color: var(--green); font-size: 1rem; font-weight: 700; }
        .rule-weight { min-width: 48px; }
        .list-group-item { background: transparent; }
        @media (max-width: 991px) { .sidebar-panel { margin-left: calc(-1 * var(--width)); transition: margin-left .2s ease; } .sidebar-panel.show { margin-left: 0; } .main-workspace { margin-left: 0; } .workspace-banner { padding: 12px 16px; } .dashboard-container { padding: 16px; } }
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle menu"><i class="bi bi-list fs-4"></i></button>
                <div><h4 class="fw-bold mb-0">DSS Policy Review</h4><small class="text-secondary">Review and approve the effective ruleset by aid program.</small></div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.head.beneficiary_ranking') }}" class="btn btn-outline-success btn-sm">Beneficiary Ranking</a>
                <a href="{{ route('admin.head.dss_reports') }}" class="btn btn-outline-success btn-sm">DSS Reports</a>
            </div>
        </header>
        <div class="dashboard-container">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <div class="alert alert-warning">
                <strong>Human approval required.</strong> This screen records OSCA Head approval of the displayed ruleset only. It does not change the rules. If scoring logic or configuration changes, its ruleset hash changes and approval is required again. DSS remains advisory.
            </div>
            <section class="policy-card">
                <h2>Program eligibility is separate from priority ranking</h2>
                <p class="mb-1">DSS does not determine program eligibility. The ranking list is limited to active, approved OSCA records that are not marked deceased; this is an administrative record scope, <strong>not an assistance eligibility decision</strong>.</p>
                <p class="text-muted mb-0">No program eligibility criteria are configured here. Verify the published requirements separately. Missing or unverified data is disclosed and must not be treated as “No” or as an automatic rejection.</p>
            </section>
            @foreach($programs as $programKey => $program)
                @php
                    $effectiveRules = $activeRulesets[$programKey]['payload'] ?? $proposedRulesets[$programKey];
                    $isCurrentForm = old('program_key') === $programKey;
                @endphp
                <section class="policy-card">
                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div>
                            <h2 class="mb-1">{{ $program['label'] }}</h2>
                            <small class="text-muted">
                                @if($activeRulesets[$programKey])
                                    Active approved ruleset {{ $activeRulesets[$programKey]['version'] }}
                                    · {{ $activeRulesets[$programKey]['hash'] }}
                                @else
                                    Proposed ruleset · not approved for official assessments
                                @endif
                            </small>
                        </div>
                        @if($policyStatuses[$programKey] === 'approved')
                            <span class="badge bg-success-subtle text-success-emphasis border">Approved by OSCA Head</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border">Review required</span>
                        @endif
                    </div>
                    <hr>
                    <div class="row g-3">
                        <div class="col-lg-7">
                            <h3 class="h6 fw-bold">Scoring criteria</h3>
                            <ul class="list-group list-group-flush">
                                @foreach([
                                    'low_income' => 'Low reported annual income',
                                    'no_recorded_pension' => 'No recorded pension / regular benefit',
                                    'unmet_program_assistance' => 'Unmet assistance matching the selected program',
                                    'untreated_illness' => 'Illness without confirmed treatment',
                                    'pwd' => 'PWD status recorded',
                                    'age_minimum' => 'Age cutoff',
                                    'application_waiting' => 'Active application wait',
                                ] as $key => $label)
                                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                        {{ $label }} <span class="badge bg-light text-dark border rule-weight">+{{ $effectiveRules['weights'][$key] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <small class="text-muted d-block mt-2">Age factor starts at {{ $effectiveRules['thresholds']['age_minimum'] }} years; application-wait factor starts at {{ $effectiveRules['thresholds']['application_waiting_days'] }} days. These are priority thresholds, not program eligibility conditions.</small>
                            <small class="text-muted d-block mt-2">Scores are capped at 100. High ≥ {{ $effectiveRules['priority_bands']['high'] }}, Medium ≥ {{ $effectiveRules['priority_bands']['medium'] }}, otherwise Low.</small>
                            <small class="text-muted d-block mt-2"><strong>Assistance matching terms:</strong> {{ $effectiveRules['assistance_terms'] ? implode(', ', $effectiveRules['assistance_terms']) : 'None (general program)' }}.</small>
                        </div>
                        <div class="col-lg-5">
                            <h3 class="h6 fw-bold">Configure and approve a new version</h3>
                            <form method="POST" action="{{ route('admin.head.dss_policy.approve') }}">
                                @csrf
                                <input type="hidden" name="program_key" value="{{ $programKey }}">
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small mb-1" for="age-minimum-{{ $programKey }}">Age priority cutoff</label>
                                        <input class="form-control form-control-sm" id="age-minimum-{{ $programKey }}" type="number" name="thresholds[age_minimum]" min="0" max="120" value="{{ $isCurrentForm ? old('thresholds.age_minimum', $effectiveRules['thresholds']['age_minimum']) : $effectiveRules['thresholds']['age_minimum'] }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small mb-1" for="wait-days-{{ $programKey }}">Application waiting days</label>
                                        <input class="form-control form-control-sm" id="wait-days-{{ $programKey }}" type="number" name="thresholds[application_waiting_days]" min="0" max="3650" value="{{ $isCurrentForm ? old('thresholds.application_waiting_days', $effectiveRules['thresholds']['application_waiting_days']) : $effectiveRules['thresholds']['application_waiting_days'] }}" required>
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                            @foreach($effectiveRules['weights'] as $key => $weight)
                                <div class="col-6">
                                    <label class="form-label small mb-1" for="weight-{{ $programKey }}-{{ $key }}">{{ str_replace('_', ' ', ucfirst($key)) }} weight</label>
                                    <input class="form-control form-control-sm" id="weight-{{ $programKey }}-{{ $key }}" type="number" name="weights[{{ $key }}]" min="0" max="100" value="{{ $isCurrentForm ? old("weights.{$key}", $weight) : $weight }}" required>
                                </div>
                            @endforeach
                                </div>
                                <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small mb-1" for="high-{{ $programKey }}">High priority starts at</label>
                                <input class="form-control form-control-sm" id="high-{{ $programKey }}" type="number" name="priority_bands[high]" min="1" max="100" value="{{ $isCurrentForm ? old('priority_bands.high', $effectiveRules['priority_bands']['high']) : $effectiveRules['priority_bands']['high'] }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1" for="medium-{{ $programKey }}">Medium priority starts at</label>
                                <input class="form-control form-control-sm" id="medium-{{ $programKey }}" type="number" name="priority_bands[medium]" min="0" max="99" value="{{ $isCurrentForm ? old('priority_bands.medium', $effectiveRules['priority_bands']['medium']) : $effectiveRules['priority_bands']['medium'] }}" required>
                            </div>
                                </div>
                                <label class="form-label small mb-1" for="assistance-terms-{{ $programKey }}">Assistance-type matching terms (comma separated)</label>
                                <input class="form-control form-control-sm mb-2" id="assistance-terms-{{ $programKey }}" name="assistance_terms_csv" value="{{ $isCurrentForm ? old('assistance_terms_csv', implode(', ', $effectiveRules['assistance_terms'])) : implode(', ', $effectiveRules['assistance_terms']) }}">
                                <label class="form-label small mb-1" for="income-low-{{ $programKey }}">Low-income record labels / terms</label>
                                <input class="form-control form-control-sm mb-2" id="income-low-{{ $programKey }}" name="low_income_terms_csv" value="{{ $isCurrentForm ? old('low_income_terms_csv', implode(', ', $effectiveRules['low_income_terms'])) : implode(', ', $effectiveRules['low_income_terms']) }}" required>
                                <label class="form-label small mb-1" for="income-other-{{ $programKey }}">Other recognized income labels / terms</label>
                                <input class="form-control form-control-sm mb-2" id="income-other-{{ $programKey }}" name="other_income_terms_csv" value="{{ $isCurrentForm ? old('other_income_terms_csv', implode(', ', $effectiveRules['other_income_terms'])) : implode(', ', $effectiveRules['other_income_terms']) }}" required>
                                <label class="form-label" for="notes-{{ $programKey }}">Approval basis / notes</label>
                                <textarea class="form-control mb-3" id="notes-{{ $programKey }}" name="notes" rows="3" minlength="10" maxlength="2000" required>{{ old('program_key') === $programKey ? old('notes') : '' }}</textarea>
                                <label class="form-label" for="reference-{{ $programKey }}">Approval reference (resolution / minutes / memo)</label>
                                <input class="form-control mb-3" id="reference-{{ $programKey }}" name="approval_reference" maxlength="255" value="{{ $isCurrentForm ? old('approval_reference') : '' }}" required>
                                <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="reviewed-{{ $programKey }}" name="policy_reviewed" value="1" required>
                            <label class="form-check-label" for="reviewed-{{ $programKey }}">I reviewed this proposed version against the cited OSCA approval reference.</label>
                                </div>
                                <button class="btn btn-success btn-sm" type="submit">
                            Approve new version as Head Admin
                                </button>
                            </form>
                        </div>
                    </div>
                </section>
            @endforeach
            <section class="policy-card">
                <h2>Recent policy approval history</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Program</th><th>Ruleset</th><th>Approver</th><th>Approval reference</th><th>Approval basis</th><th>Approved at</th></tr></thead>
                        <tbody>
                            @forelse($policyApprovals as $approval)
                                <tr>
                                    <td>{{ $programs[$approval->program_key]['label'] ?? $approval->program_key }}</td>
                                    <td>{{ $approval->ruleset_version }}<div class="small text-muted">{{ \Illuminate\Support\Str::limit($approval->ruleset_hash, 14) }}</div></td>
                                    <td>{{ $approval->approver_name ?? ('Admin #' . ($approval->approved_by ?? 'unknown')) }}</td>
                                    <td>{{ $approval->approval_reference ?: 'Legacy approval' }}</td>
                                    <td>{{ $approval->notes }}</td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($approval->approved_at ?: $approval->created_at)->format('M d, Y g:i A') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted text-center py-3">No policy approval recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));
    </script>
</body>
</html>
