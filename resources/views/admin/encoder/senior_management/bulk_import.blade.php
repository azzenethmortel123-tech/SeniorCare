<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import - Encoder | OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-green:#3f6212; --hover-green:#4d7c0f; --light-bg:#f4f6f9; --text-dark:#0f172a; --card-border:#cbd5e1; --sidebar-width:260px; }
        body { background:var(--light-bg); color:var(--text-dark); font-family:Arial,Helvetica,sans-serif; font-size:.9rem; }
        .main-workspace { margin-left:var(--sidebar-width); min-height:100vh; }
        .workspace-banner { background:#fff; padding:14px 28px; border-bottom:1px solid var(--card-border); display:flex; justify-content:space-between; align-items:center; }
        .dashboard-container { padding:20px 28px; }
        .content-card { background:#fff; border:1px solid var(--card-border); border-radius:4px; overflow:hidden; }
        .form-control { border-radius:4px; border-color:var(--card-border); }
        .btn-primary { background:var(--primary-green)!important; border-color:var(--primary-green)!important; }
        .btn-primary:hover { background:var(--hover-green)!important; border-color:var(--hover-green)!important; }
        .import-icon { width:52px; height:52px; display:grid; place-items:center; border-radius:4px; background:#ecfccb; color:var(--primary-green); font-size:1.5rem; }
        .template-panel { background:linear-gradient(135deg,#f7fee7 0%,#f0fdf4 100%); border:1px solid #d9f0bd; border-radius:8px; padding:20px; }
        .template-panel h6 { color:#365314; font-weight:800; margin-bottom:6px; }
        .template-panel p { color:#4d6331; font-size:.84rem; margin-bottom:0; }
        .field-group { background:#fff; border:1px solid #e2e8d5; border-radius:6px; padding:12px; height:100%; }
        .field-group-title { color:#3f6212; font-size:.74rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; margin-bottom:8px; }
        .field-chip { display:inline-block; background:#f1f5e9; border:1px solid #dce8c8; border-radius:4px; color:#52653a; font-family:Consolas,monospace; font-size:.72rem; margin:2px; padding:3px 6px; }
        .sample-table { font-size:.78rem; white-space:nowrap; }
        .sample-table th { background:#3f6212; color:#fff; font-size:.7rem; letter-spacing:.03em; padding:9px; }
        .sample-table td { padding:9px; color:#475569; }
        .download-card { border:1px solid #d9e2d1; border-radius:8px; padding:14px; background:#fff; }
        @media (max-width:991px) { .main-workspace{margin-left:0;} .dashboard-container{padding:15px;} .workspace-banner{padding:12px 15px;} }
        @include('admin.encoder.partials.sidebar-styles')
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.encoder.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
                <div>
                    <h5 class="fw-bold mb-0">Bulk Import</h5>
                    <small class="text-secondary">Encoder Portal | Senior Management</small>
                </div>
            </div>
            <div class="bg-secondary text-white rounded-1 d-flex align-items-center justify-content-center" style="width:36px;height:36px;"><i class="bi bi-person-fill fs-5"></i></div>
        </header>

        <div class="dashboard-container">
            @if(session('status'))
                <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}</div>
            @endif
            @if(session('import_summary'))
                @php($importSummary = session('import_summary'))
                <div class="alert alert-success">
                    <strong>Import summary</strong>
                    <div class="row g-2 mt-1">
                        <div class="col-6 col-md-3">Imported: <strong>{{ $importSummary['counts']['imported'] }}</strong></div>
                        <div class="col-6 col-md-3">Duplicates: <strong>{{ $importSummary['counts']['duplicates'] }}</strong></div>
                        <div class="col-6 col-md-3">Invalid: <strong>{{ $importSummary['counts']['invalid'] }}</strong></div>
                        <div class="col-6 col-md-3">Skipped: <strong>{{ $importSummary['counts']['skipped'] }}</strong></div>
                    </div>
                    @if($importSummary['results'])
                        <details class="mt-2"><summary>Row details</summary><ul class="mb-0 mt-2">@foreach($importSummary['results'] as $row)<li>Row {{ $row['row'] }}: {{ ucfirst($row['result']) }}@if(!empty($row['reason'])) — {{ $row['reason'] }}@endif</li>@endforeach</ul></details>
                    @endif
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger"><strong>The file was not imported.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @if(session('import_errors'))
                <div class="alert alert-danger"><strong>The file has errors. No records were saved.</strong><ul class="mb-0 mt-2">@foreach(session('import_errors') as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <div class="content-card p-4">
                <div class="d-flex align-items-start gap-3 mb-4">
                    <div class="import-icon"><i class="bi bi-file-earmark-spreadsheet"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1">Import Existing Senior Reference Records</h5>
                        <p class="text-muted mb-0">CSV at XLSX files are supported. Imported records come from the OSCA database, so they are saved as <strong>Approved</strong> (verified). They have no login account yet: the senior creates it with "Already have an OSCA Record". Rows marked as <strong>transfer</strong> stay <strong>Pending</strong> for the Barangay interview.</p>
                    </div>
                </div>

                <div class="template-panel mb-4">
                    <div class="d-flex align-items-start gap-3">
                        <i class="bi bi-magic fs-4 text-success"></i>
                        <div>
                            <h6>Prepare your import file</h6>
                            <p>Download the header-only CSV, keep the column names unchanged, and add records from the official OSCA masterlist. Do not add passwords or account credentials.</p>
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-md-4">
                            <div class="field-group">
                                <div class="field-group-title">Required identity</div>
                                <span class="field-chip">first_name</span>
                                <span class="field-chip">middle_name</span>
                                <span class="field-chip">last_name</span>
                                <span class="field-chip">birthdate</span>
                                <span class="field-chip">osca_id_no</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="field-group">
                                <div class="field-group-title">Address and contact</div>
                                <span class="field-chip">address_line</span>
                                <span class="field-chip">barangay</span>
                                <span class="field-chip">barangay_id</span>
                                <span class="field-chip">sitio_zone_id</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="field-group">
                                <div class="field-group-title">Transfers (optional)</div>
                                <span class="field-chip">transfer</span>
                                <span class="field-chip">transferred_from</span>
                                <div class="small text-muted mt-1">Put <strong>yes</strong> in <em>transfer</em> for seniors who moved from another town. If their OSCA ID is already in the system, the row is still imported and flagged for checking instead of skipped.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="download-card mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <div class="fw-bold"><i class="bi bi-file-earmark-spreadsheet text-success me-1"></i> CSV template</div>
                            <div class="small text-muted">Header-only UTF-8 template. One of barangay or barangay_id is required.</div>
                        </div>
                        <a href="{{ route('admin.encoder.senior_management.bulk.template') }}" class="btn btn-outline-success">
                            <i class="bi bi-download me-1"></i> Download Template
                        </a>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="fw-bold mb-2"><i class="bi bi-shield-check me-1 text-success"></i> Import only official reference records</div>
                    <p class="small text-muted mb-0">Use a real full name, date of birth, recorded address, existing Bansud barangay, and OSCA ID when available. Imported information is checked against existing records and does not create an account.</p>
                </div>

                <div class="alert alert-light border mb-4">
                    <div class="fw-bold mb-2"><i class="bi bi-info-circle me-1"></i> Before importing</div>
                    <ul class="mb-0 ps-3">
                        <li>Required: <code>first_name</code>, <code>last_name</code>, <code>birthdate</code>, <code>address_line</code>, and a matching <code>barangay</code> name or <code>barangay_id</code>.</li>
                        <li>Do not include account passwords. Imported rows have no username or password and need Head Admin approval before account claims are permitted.</li>
                        <li>Duplicate and invalid rows are reported individually; valid rows are saved in a transaction.</li>
                        <li>Maximum 1,000 rows per file. XLSX files use the first worksheet.</li>
                    </ul>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="{{ route('admin.encoder.senior_management.search.records') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to Masterlist
                    </a>
                </div>

                <form action="{{ route('admin.encoder.senior_management.bulk.import.submit') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label for="import_file" class="form-label fw-semibold">CSV or Excel workbook (.xlsx)</label>
                    <input type="file" id="import_file" name="import_file" class="form-control mb-3" accept=".csv,.txt,.xlsx" required>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Validate and Import</button>
                </form>
            </div>
            <section class="content-card p-4 mt-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Recent authorized import log</h2>
                    @if(config('osca_features.manual_account_verification'))
                        <a href="{{ route('admin.senior_account_claims.index') }}" class="btn btn-sm btn-outline-warning">Account verification queue</a>
                    @endif
                </div>
                <div class="table-responsive"><table class="table table-sm table-striped align-middle mb-0">
                    <thead><tr><th>Date</th><th>File</th><th>By</th><th>Imported</th><th>Duplicates</th><th>Invalid</th><th>Skipped</th></tr></thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr><td>{{ $log->created_at }}</td><td>{{ $log->file_name }}</td><td>{{ ucfirst(str_replace('_', ' ', $log->actor_role)) }} #{{ $log->actor_id }}</td><td>{{ $log->imported_count }}</td><td>{{ $log->duplicate_count }}</td><td>{{ $log->invalid_count }}</td><td>{{ $log->skipped_count }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No imports recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                <div class="mt-3">{{ $logs->links() }}</div>
            </section>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle && sidebarPanel) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
</body>
</html>
