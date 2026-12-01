<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: #225026;
            --sidebar-green: #18371b;
            --hover-green: #295b2e;
            --light-bg: #f4f6f9;
            --accent-gold: #ffc107;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #e2e8f0;
            --sidebar-width: 280px;
        }
        body { background-color: var(--light-bg); font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; color: var(--text-dark); overflow-x: hidden; }
        .sidebar-panel { background-color: var(--sidebar-green); min-height: 100vh; width: var(--sidebar-width); position: fixed; top: 0; left: 0; display: flex; flex-direction: column; justify-content: space-between; z-index: 1040; box-shadow: 4px 0 15px rgba(0,0,0,0.08); transition: all 0.3s ease; }
        .sidebar-logo-area { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sidebar-brand-title { font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: 0.8px; margin: 0; }
        .sidebar-nav { padding: 20px 14px; }
        .nav-link { color: rgba(255,255,255,0.75); font-weight: 600; padding: 12px 18px; border-radius: 10px; margin-bottom: 6px; display: flex; align-items: center; gap: 12px; font-size: 0.95rem; transition: all 0.25s ease; }
        .nav-link:hover { color: #fff; background-color: var(--hover-green); transform: translateX(4px); }
        .nav-link.active { background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%); color: var(--sidebar-green) !important; font-weight: 700; box-shadow: 0 4px 10px rgba(255,193,7,0.25); }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.08); }
        .btn-logout { color: #f87171; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); padding: 10px 16px; border-radius: 8px; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600; transition: all 0.2s ease; text-decoration: none; }
        .btn-logout:hover { background: #ef4444; color: #fff; }
        .main-workspace { margin-left: var(--sidebar-width); min-height: 100vh; transition: all 0.3s ease; }
        .workspace-banner { background: #fff; padding: 18px 40px; border-bottom: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.02); position: sticky; top: 0; z-index: 1020; }
        .dashboard-container { padding: 32px 40px; }
        .filter-container { background: #fff; border: 1px solid var(--card-border); border-radius: 16px; padding: 22px 24px; margin-bottom: 24px; box-shadow: 0 2px 6px rgba(0,0,0,0.03); }
        .filter-label { font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 6px; }
        .table-card { background: #fff; border: 1px solid var(--card-border); border-radius: 16px; padding: 24px; box-shadow: 0 2px 6px rgba(0,0,0,0.03); }
        .custom-table th { background-color: #f8fafc; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--card-border); white-space: nowrap; }
        .custom-table td { padding: 14px 16px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .custom-table tbody tr:hover { background-color: #fafafa; }
        .btn-action { font-weight: 600; font-size: 0.78rem; padding: 6px 12px; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; }
        .role-stat-card { background: #fff; border: 1px solid var(--card-border); border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.03); }
        .role-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-size: 1.3rem; }
        @media (max-width: 991px) {
            .sidebar-panel { margin-left: calc(-1 * var(--sidebar-width)); }
            .sidebar-panel.show { margin-left: 0; }
            .main-workspace { margin-left: 0; }
            .dashboard-container { padding: 20px; }
            .workspace-banner { padding: 15px 20px; }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <button class="btn btn-light d-lg-none border" id="sidebarToggle"><i class="bi bi-list fs-4"></i></button>
            <div>
                <h4 class="fw-bold mb-0">Account Management</h4>
                <small class="text-muted">Monitor and create admin accounts per role</small>
            </div>
            <a href="{{ route('admin.head.accounts.create') }}" class="btn fw-bold" style="background: var(--primary-green); color:#fff;">
                <i class="bi bi-person-plus-fill me-1"></i> Bagong Account
            </a>
        </header>

        <div class="dashboard-container">
            @if(session('success'))
                <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
            @endif

            <!-- Per-role summary -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="role-stat-card">
                        <div class="role-stat-icon" style="background:#eef2ff;color:#4338ca;"><i class="bi bi-person-fill-gear"></i></div>
                        <div class="fw-bold fs-4">{{ $roleSummary['head_admin'] }}</div>
                        <div class="text-muted small">Head Admin</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="role-stat-card">
                        <div class="role-stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class="bi bi-pencil-square"></i></div>
                        <div class="fw-bold fs-4">{{ $roleSummary['encoder'] }}</div>
                        <div class="text-muted small">Encoder</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="role-stat-card">
                        <div class="role-stat-icon" style="background:#fefce8;color:#a16207;"><i class="bi bi-clipboard-check-fill"></i></div>
                        <div class="fw-bold fs-4">{{ $roleSummary['staff'] }}</div>
                        <div class="text-muted small">Staff</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="role-stat-card">
                        <div class="role-stat-icon" style="background:#fdf2f8;color:#be185d;"><i class="bi bi-person-vcard-fill"></i></div>
                        <div class="fw-bold fs-4">{{ $roleSummary['barangay_admin'] }}</div>
                        <div class="text-muted small">Barangay Admin</div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="filter-container">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <div class="filter-label">Role</div>
                        <select name="role" class="form-select">
                            <option value="">Lahat</option>
                            <option value="head_admin" {{ request('role') == 'head_admin' ? 'selected' : '' }}>Head Admin</option>
                            <option value="encoder" {{ request('role') == 'encoder' ? 'selected' : '' }}>Encoder</option>
                            <option value="staff" {{ request('role') == 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="barangay_admin" {{ request('role') == 'barangay_admin' ? 'selected' : '' }}>Barangay Admin</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <div class="filter-label">Maghanap</div>
                        <input type="text" name="q" class="form-control" placeholder="Pangalan o username..." value="{{ request('q') }}">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn w-100 fw-bold" style="background: var(--primary-green); color:#fff;">
                            <i class="bi bi-funnel-fill me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0">All Accounts</h6>
                    <span class="badge bg-success">{{ $accounts->count() }} accounts</span>
                </div>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Pangalan</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Ginawa noong</th>
                                <th class="text-end">Aksyon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($accounts as $acc)
                                <tr>
                                    <td class="fw-semibold">{{ $acc->display_name }}</td>
                                    <td class="text-muted small">{{ $acc->username }}</td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1"
                                              style="background:
                                                  @if($acc->role === 'head_admin') #eef2ff; color:#4338ca;
                                                  @elseif($acc->role === 'encoder') #f0fdf4; color:#16a34a;
                                                  @elseif($acc->role === 'staff') #fefce8; color:#a16207;
                                                  @else #fdf2f8; color:#be185d;
                                                  @endif">
                                            {{ ucwords(str_replace('_', ' ', $acc->role)) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($acc->active)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ \Carbon\Carbon::parse($acc->created_at)->format('M d, Y') }}</td>
                                    <td class="text-end">
                                        @if($acc->source_table === 'admins' && $acc->role === 'staff')
                                            @php $staffAccess = \App\Services\StaffPermissions::granted((int) $acc->id); @endphp
                                            <button type="button" class="btn btn-sm btn-outline-secondary btn-action" onclick="document.getElementById('staffAccess{{ $acc->id }}').showModal()"><i class="bi bi-shield-lock"></i> Access ({{ count($staffAccess) }})</button>
                                            <dialog class="staff-access-dialog" id="staffAccess{{ $acc->id }}" aria-labelledby="staffAccessTitle{{ $acc->id }}">
                                                <form method="POST" action="{{ route('admin.head.accounts.staff_access', $acc->id) }}">
                                                    @csrf
                                                    <h2 id="staffAccessTitle{{ $acc->id }}">Access of {{ $acc->display_name }}</h2>
                                                    <p class="small text-muted">Staff can view senior records and reports. Turn on only what this person needs. They can never approve, edit pension records or set DSS priority.</p>
                                                    @foreach(\App\Services\StaffPermissions::ALL as $permission => [$permissionLabel, $permissionHint])
                                                        <label class="d-flex gap-2 align-items-start text-start py-2 border-bottom">
                                                            <input type="checkbox" class="form-check-input mt-1" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $staffAccess, true))>
                                                            <span><strong class="d-block">{{ $permissionLabel }}</strong><small class="text-muted">{{ $permissionHint }}</small></span>
                                                        </label>
                                                    @endforeach
                                                    <div class="d-flex gap-2 justify-content-end mt-3">
                                                        <button type="button" class="btn btn-outline-secondary" onclick="this.closest('dialog').close()">Cancel</button>
                                                        <button type="submit" class="btn btn-success">Save</button>
                                                    </div>
                                                </form>
                                            </dialog>
                                        @endif
                                        @if($acc->source_table === 'admins')
                                            <form action="{{ route('admin.head.accounts.toggle', $acc->id) }}" method="POST" class="d-inline"
                                                  data-confirm="Are you sure about this action?">
                                                @csrf
                                                @if($acc->active)
                                                    <button class="btn btn-sm btn-outline-danger btn-action"><i class="bi bi-person-dash-fill"></i> Deactivate</button>
                                                @else
                                                    <button class="btn btn-sm btn-outline-success btn-action"><i class="bi bi-person-check-fill"></i> Activate</button>
                                                @endif
                                            </form>
                                        @else
                                            <a href="{{ route('admin.head.barangay_admin') }}" class="btn btn-sm btn-outline-secondary btn-action">
                                                <i class="bi bi-arrow-right-circle"></i> Pumunta sa Barangay Admins
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i> Walang nahanap na accounts.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="alert alert-light border mt-4 small text-muted">
                <i class="bi bi-info-circle-fill me-1"></i>
                Para sa Barangay Admin accounts, gamitin ang "Barangay Admins" page — doon ka rin
                pwedeng mag-appoint ng bagong barangay admin per barangay.
            </div>
        </div>
    </main>
</div>

<style>
    .staff-access-dialog { width: min(460px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 8px; box-shadow: 0 18px 50px rgba(13, 36, 15, .3); }
    .staff-access-dialog::backdrop { background: rgba(13, 36, 15, .55); }
    .staff-access-dialog form { padding: 18px 20px; }
    .staff-access-dialog h2 { margin: 0 0 6px; color: #225026; font-size: 1.05rem; font-weight: 700; }
    .staff-access-dialog .btn { width: auto !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('partials.confirm-modal')
</body>
</html>
