<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DSS Reports - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --sidebar-green: var(--os-forest, #18371b);
            --hover-green: var(--os-forest-2, #295b2e);
            --light-bg: var(--os-ivory, #f4f6f9);
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: var(--os-border-strong, #cbd5e1);
            --sidebar-width: 260px;
        }

        * { box-sizing: border-box; }
        body { margin: 0; background: var(--light-bg); color: var(--text-dark); font: .9rem Arial, Helvetica, sans-serif; }
        .sidebar-panel {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            width: var(--sidebar-width);
            height: 100vh;
            overflow: hidden;
            background: var(--sidebar-green);
            box-shadow: 2px 0 8px rgba(0, 0, 0, .1);
        }
        .sidebar-logo-area { padding: 18px 20px; border-bottom: 1px solid rgba(255, 255, 255, .1); }
        .sidebar-brand-title { margin: 0; color: #fff; font-size: 1.15rem; font-weight: 700; letter-spacing: .5px; }
        .sidebar-nav { display: flex; flex-direction: column; padding: 12px 10px; overflow-y: auto; }
        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 4px;
            padding: 10px 14px;
            border-radius: 4px;
            color: rgba(255, 255, 255, .8);
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
        }
        .sidebar-nav .nav-link:hover { color: #fff; background: var(--hover-green); }
        .sidebar-nav .nav-link.active { color: var(--sidebar-green) !important; background: #fff; font-weight: 700; }
        .sidebar-footer { padding: 14px 16px; border-top: 1px solid rgba(255, 255, 255, .1); }
        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 8px 12px;
            border: 1px solid rgba(239, 68, 68, .3);
            border-radius: 4px;
            background: rgba(239, 68, 68, .1);
            color: var(--os-danger-soft, #fca5a5);
            font-size: .85rem;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-logout:hover { background: var(--os-danger, #ef4444); color: #fff; }
        .main-workspace { min-height: 100vh; margin-left: var(--sidebar-width); }
        .workspace-banner { position: sticky; top: 0; z-index: 1020; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 28px; border-bottom: 1px solid var(--os-border-strong, #cbd5e1); background: #fff; }
        .workspace-banner h4 { color: var(--text-dark); }
        .workspace-banner small { color: var(--text-muted); }
        .workspace-banner form { flex-shrink: 0; }
        .dashboard-container { padding: 22px 28px; }
        .report-card { background: #fff; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 8px; padding: 18px; margin-bottom: 16px; }
        .summary-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .summary-card { background: #fff; border: 1px solid var(--os-border-strong, #cbd5e1); border-left: 4px solid var(--os-forest, #18371b); padding: 14px 16px; }
        .summary-value { font-size: 1.4rem; font-weight: 700; margin: 0; }
        .summary-label { color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
        .table thead th { background: var(--os-forest, #18371b); color: #fff; }
        @media (max-width: 991px) {
            .sidebar-panel { margin-left: -260px; transition: margin-left .2s ease; }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .workspace-banner { padding: 12px 16px; }
            .dashboard-container { padding: 16px; }
            .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575px) {
            .summary-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
            .summary-card { padding: 10px; }
            .report-card { padding: 12px; }
        }
        @media print {
            .sidebar-panel, .workspace-banner, .no-print { display: none !important; }
            .main-workspace { margin-left: 0; min-height: 0; }
            .dashboard-container { padding: 0; }
        }
        @include('reports.partials.print-styles')
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle menu"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h4 class="fw-bold mb-0">Decision Support (DSS)</h4>
                    <small class="text-secondary">DSS Reports: assessment and assistance-need summaries from current records</small>
                </div>
            </div>
            <form method="GET" action="{{ route('admin.head.dss_reports') }}" class="d-none d-md-flex gap-2">
                <select name="program_key" class="form-select form-select-sm" aria-label="Assistance program">
                    @foreach($programs as $key => $program)
                        <option value="{{ $key }}" @selected($programKey === $key)>{{ $program['label'] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-success btn-sm" type="submit">View</button>
                <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()">Print</button>
            </form>
        </header>
        <div class="dashboard-container">
            @include('admin.head.partials.dss_tabs', ['active' => 'reports'])
            {{-- Phones: the program filter sits here (the header has no room). --}}
            <form method="GET" action="{{ route('admin.head.dss_reports') }}" class="d-flex d-md-none flex-wrap gap-2 mb-3 no-print">
                <select name="program_key" class="form-select" aria-label="Assistance program" style="flex: 1 1 100%;">
                    @foreach($programs as $key => $program)
                        <option value="{{ $key }}" @selected($programKey === $key)>{{ $program['label'] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-success flex-fill" type="submit">View</button>
                <button class="btn btn-outline-secondary flex-fill" type="button" onclick="window.print()">Print</button>
            </form>
            @include('reports.partials.document-header', [
                'title' => 'Decision Support System Report',
                'period' => 'Assistance program: '.$programs[$programKey]['label'],
            ])
            @if(!$activeRuleset)
                <div class="alert alert-warning">
                    No active approved ruleset exists for {{ $programs[$programKey]['label'] }}. Official DSS reports are unavailable until Head Admin approval.
                    <a href="{{ route('admin.head.dss_policy') }}">Review policy</a>.
                </div>
            @else
                <div class="alert alert-success">Active approved ruleset {{ $activeRuleset['version'] }}. The report excludes old/outdated snapshots and contains no individual health details.</div>
                <section class="summary-grid" aria-label="Assessment summary">
                    <div class="summary-card"><p class="summary-value">{{ $summary['total'] }}</p><p class="summary-label">Current assessments</p></div>
                    <div class="summary-card"><p class="summary-value">{{ $summary['high'] }}</p><p class="summary-label">High priority</p></div>
                    <div class="summary-card"><p class="summary-value">{{ $summary['medium'] }}</p><p class="summary-label">Medium priority</p></div>
                    <div class="summary-card"><p class="summary-value">{{ $summary['low'] }}</p><p class="summary-label">Low priority</p></div>
                    <div class="summary-card"><p class="summary-value">{{ $summary['incomplete'] }}</p><p class="summary-label">Incomplete / needs review</p></div>
                </section>
                <section class="report-card">
                    <h2 class="h5 fw-bold">Priority distribution by barangay</h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead><tr><th>Barangay</th><th>Assessed</th><th>High</th><th>Medium</th><th>Low</th></tr></thead>
                            <tbody>
                                @forelse($barangayDistribution as $row)
                                    <tr><td>{{ $row->barangay_name }}</td><td>{{ $row->total }}</td><td>{{ $row->high }}</td><td>{{ $row->medium }}</td><td>{{ $row->low }}</td></tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-secondary">No current assessments to report.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="report-card">
                    <h2 class="h5 fw-bold">Recorded assistance needs</h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead><tr><th>Assistance type</th><th>Seniors with a recorded need</th></tr></thead>
                            <tbody>
                                @forelse($assistanceNeeds as $need)
                                    <tr><td>{{ $need->assistance_type }}</td><td>{{ $need->senior_count }}</td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-secondary">No assistance needs recorded for assessed seniors.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
                <p class="small text-muted">Counts summarize the latest stored assessments that match the active approved ruleset for active, approved, non-deceased OSCA records. They do not establish eligibility or approve assistance.</p>
            @endif
            @include('reports.partials.document-footer')
        </div>
    </main>
@include('reports.partials.report-kit')
    <script>document.getElementById('sidebarToggle')?.addEventListener('click', () => document.getElementById('sidebarPanel')?.classList.toggle('show'));</script>
</body>
</html>
