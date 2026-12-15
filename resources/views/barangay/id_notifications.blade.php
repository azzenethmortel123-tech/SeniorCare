<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSCA ID Notifications | Barangay</title>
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
    @include('barangay.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Toggle navigation"><i class="bi bi-list fs-5"></i></button>
                <div>
                    <h1 class="h5 fw-bold mb-0">OSCA ID Notifications</h1>
                    <small class="text-muted">Track issued OSCA IDs and record collection</small>
                </div>
            </div>
            <span class="badge text-bg-warning">{{ $handoffs->total() }} pending</span>
        </header>
        <div class="dashboard-container">
            @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            <section class="workflow-card">
                <div class="p-3 border-bottom">
                    <h2 class="h6 fw-bold mb-0">IDs Ready for Pickup</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Senior</th><th>OSCA ID</th><th>Ready Since</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            @forelse($handoffs as $handoff)
                                <tr>
                                    <td class="fw-semibold">{{ $handoff->last_name }}, {{ $handoff->first_name }} {{ $handoff->middle_name }}</td>
                                    <td class="fw-bold">{{ $handoff->osca_id_no }}</td>
                                    <td>{{ \Carbon\Carbon::parse($handoff->id_ready_at)->format('M d, Y') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('barangay.seniors.id_collected', $handoff->senior_id) }}" data-confirm="Confirm that this senior has collected their OSCA ID?">
                                            @csrf
                                            <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check2-circle me-1"></i>Mark Collected</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-5">No OSCA IDs are awaiting pickup.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($handoffs->hasPages()) <div class="p-3">{{ $handoffs->links() }}</div> @endif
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
