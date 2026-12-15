<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue OSCA IDs | SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @include('admin.encoder.partials.sidebar-styles')
        body { margin: 0; background: var(--os-ivory, #f4f6f9); color: var(--os-text, #0f172a); font-family: Arial, Helvetica, sans-serif; font-size: .9rem; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; padding: 14px 28px; border-bottom: 1px solid var(--os-border-strong, #cbd5e1); background: #fff; }
        .dashboard-container { padding: 22px 28px; }
        .workflow-card { border: 1px solid var(--os-border-strong, #cbd5e1); background: #fff; }
        .workflow-card th { background: var(--os-ivory-2, #f8fafc); color: var(--os-text-soft, #334155); font-size: .75rem; text-transform: uppercase; }
        @media(max-width:991px) { .main-workspace { margin-left: 0; } .dashboard-container { padding: 16px; } .workspace-banner { padding: 12px 16px; } }
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle navigation"><i class="bi bi-list fs-5"></i></button>
                <div>
                    <h1 class="h5 fw-bold mb-0">Issue OSCA IDs</h1>
                    <small class="text-muted">Issue numeric IDs and mark completed cards ready for pickup</small>
                </div>
            </div>
            <span class="badge text-bg-success">{{ $seniors->total() }} waiting</span>
        </header>
        <div class="dashboard-container">
            @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
            <section class="workflow-card">
                <div class="p-3 border-bottom">
                    <h2 class="h6 fw-bold mb-1">Waiting for an OSCA ID</h2>
                    <p class="text-muted small mb-0">New and transfer registrations enter this list automatically once the Barangay approves them (members from the OSCA records already have their ID). Tick several seniors to generate their IDs at once; the Federation is notified.</p>
                </div>
                <div class="px-3 pt-3">
                    @include('partials.bulk_actions', [
                        'formId' => 'issueIdsForm',
                        'action' => route('admin.head.seniors.issue_ids'),
                        'noun' => 'senior(s)',
                        'actions' => [[
                            'name' => 'bulk', 'value' => 'issue', 'label' => 'Generate OSCA IDs', 'icon' => 'bi-person-vcard-fill',
                            'confirm' => 'Generate the next numeric OSCA ID for each selected senior and notify the Federation?',
                        ]],
                    ])
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th style="width:42px"><input type="checkbox" class="form-check-input" data-bulk-all="issueIdsForm" aria-label="Select all"></th><th>Senior</th><th>Type</th><th>Barangay</th><th>Interview</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($seniors as $senior)
                                <tr>
                                    <td><input type="checkbox" class="form-check-input osca-bulk-check" name="senior_ids[]" value="{{ $senior->id }}" form="issueIdsForm" aria-label="Select {{ $senior->first_name }} {{ $senior->last_name }}"></td>
                                    <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
                                    <td><span class="badge {{ $senior->registration_type === 'transfer' ? 'text-bg-info' : 'text-bg-light border' }}">{{ $senior->registration_type === 'transfer' ? 'Transfer' : 'New' }}</span></td>
                                    <td>{{ $senior->barangay_name ?? '—' }}</td>
                                    <td>{{ $senior->interview_at ? \Carbon\Carbon::parse($senior->interview_at)->format('M d, Y') : '—' }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.head.seniors.issue_id', $senior->id) }}" data-confirm="Generate the next numeric OSCA ID and notify Federation?">
                                            @csrf
                                            <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-person-vcard-fill me-1"></i>Generate ID</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5">No new or transfer senior is waiting for an OSCA ID.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($seniors->hasPages()) <div class="p-3">{{ $seniors->links() }}</div> @endif
            </section>
            <section class="workflow-card mt-4">
                <div class="p-3 border-bottom">
                    <h2 class="h6 fw-bold mb-1">Generated IDs: mark ready for pickup</h2>
                    <p class="text-muted small mb-0">When the printed cards are ready, tick them (several at once if they are released together). Each senior is notified right away, together with their Barangay Admin and the Federation.</p>
                </div>
                <div class="px-3 pt-3">
                    @include('partials.bulk_actions', [
                        'formId' => 'readyIdsForm',
                        'action' => route('admin.head.seniors.ids_ready'),
                        'noun' => 'ID(s)',
                        'actions' => [[
                            'name' => 'bulk', 'value' => 'ready', 'label' => 'Mark ready for pickup', 'icon' => 'bi-bell-fill',
                            'confirm' => 'Mark the selected IDs ready for pickup and notify each senior and their Barangay Admin?',
                        ]],
                    ])
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th style="width:42px"><input type="checkbox" class="form-check-input" data-bulk-all="readyIdsForm" aria-label="Select all"></th><th>Senior</th><th>OSCA ID</th><th>Barangay</th><th>Generated</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($issuedIds as $issued)
                                <tr>
                                    <td><input type="checkbox" class="form-check-input osca-bulk-check" name="senior_ids[]" value="{{ $issued->senior_id }}" form="readyIdsForm" aria-label="Select {{ $issued->first_name }} {{ $issued->last_name }}"></td>
                                    <td class="fw-semibold">{{ $issued->last_name }}, {{ $issued->first_name }} {{ $issued->middle_name }}</td>
                                    <td class="fw-bold">{{ $issued->osca_id_no }}</td>
                                    <td>{{ $issued->barangay_name ?? '—' }}</td>
                                    <td>{{ $issued->issued_at ? \Carbon\Carbon::parse($issued->issued_at)->format('M d, Y') : '—' }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.head.seniors.id_ready', $issued->senior_id) }}" data-confirm="Mark this ID ready for pickup and notify the Barangay Admin and senior?">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-bell me-1"></i>Mark Ready for Pickup</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No generated ID is waiting to be marked ready.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($issuedIds->hasPages()) <div class="p-3">{{ $issuedIds->links() }}</div> @endif
            </section>
        </div>
    </main>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
        });
    </script>
</body>
</html>
