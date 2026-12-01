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
        body { margin: 0; background: #f4f6f9; color: #0f172a; font-family: Arial, Helvetica, sans-serif; font-size: .9rem; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; padding: 14px 28px; border-bottom: 1px solid #cbd5e1; background: #fff; }
        .dashboard-container { padding: 22px 28px; }
        .workflow-card { border: 1px solid #cbd5e1; background: #fff; }
        .workflow-card th { background: #f8fafc; color: #334155; font-size: .75rem; text-transform: uppercase; }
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
                    <h2 class="h6 fw-bold mb-1">Validated Seniors</h2>
                    <p class="text-muted small mb-0">Approved seniors enter this queue automatically. ID issuance notifies Federation; marking an ID ready notifies the Barangay and senior.</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Senior</th><th>Barangay</th><th>Interview</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($seniors as $senior)
                                <tr>
                                    <td class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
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
                                <tr><td colspan="4" class="text-center text-muted py-5">No Barangay-validated seniors are waiting for an OSCA ID.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($seniors->hasPages()) <div class="p-3">{{ $seniors->links() }}</div> @endif
            </section>
            <section class="workflow-card mt-4">
                <div class="p-3 border-bottom">
                    <h2 class="h6 fw-bold mb-0">Generated IDs Awaiting Pickup Readiness</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Senior</th><th>OSCA ID</th><th>Barangay</th><th>Generated</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($issuedIds as $issued)
                                <tr>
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
                                <tr><td colspan="5" class="text-center text-muted py-4">No generated IDs are awaiting pickup readiness.</td></tr>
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
