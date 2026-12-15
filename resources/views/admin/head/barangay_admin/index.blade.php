<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Admins - SeniorCare</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-green: var(--os-forest-2, #225026);
            --sidebar-green: var(--os-forest, #18371b);
            --hover-green: var(--os-forest-2, #295b2e);
            --light-bg: var(--os-ivory, #f4f6f9);
            --accent-gold: #ffc107;
            --text-dark: var(--os-text, #0f172a);
            --text-muted: var(--os-text-2, #64748b);
            --card-border: var(--os-beige, #e2e8f0);
            --sidebar-width: 280px;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
            color: var(--text-dark);
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar-panel {
            background-color: var(--sidebar-green);
            min-height: 100vh;
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 1040;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .sidebar-logo-area {
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar-brand-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: 0.8px;
            margin: 0;
        }

        .sidebar-nav {
            padding: 20px 14px;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 600;
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
            transition: all 0.25s ease;
        }

        .nav-link:hover {
            color: #fff;
            background-color: var(--hover-green);
            transform: translateX(4px);
        }

        .nav-link.active {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
            color: var(--sidebar-green) !important;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(255, 193, 7, 0.25);
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .btn-logout {
            color: #f87171;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 10px 16px;
            border-radius: 8px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: var(--os-danger, #ef4444);
            color: #fff;
        }

        /* Main Workspace */
        .main-workspace {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .workspace-banner {
            background: #fff;
            padding: 18px 40px;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02);
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .dashboard-container {
            padding: 32px 40px;
        }

        /* Filter & Table Cards */
        .filter-container {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 22px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        }

        .filter-label {
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 6px;
        }

        .table-card {
            background: #fff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        }

        .custom-table th {
            background-color: var(--os-ivory-2, #f8fafc);
            color: var(--text-muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--card-border);
            white-space: nowrap;
        }

        .custom-table td {
            padding: 14px 16px;
            vertical-align: middle;
            border-bottom: 1px solid var(--os-ivory, #f1f5f9);
        }

        .custom-table tbody tr:hover {
            background-color: var(--os-ivory-2, #fafafa);
        }

        .btn-action {
            font-weight: 600;
            font-size: 0.78rem;
            padding: 6px 12px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .sidebar-panel {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            .sidebar-panel.show {
                margin-left: 0;
            }
            .main-workspace {
                margin-left: 0;
            }
            .dashboard-container {
                padding: 20px;
            }
            .workspace-banner {
                padding: 15px 20px;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <!-- Sidebar -->
    @include('admin.head.partials.sidebar')

    <!-- Main Workspace -->
    <main class="main-workspace">
        <!-- Top Banner -->
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div>
                    <h4 class="fw-bold mb-0" style="font-size: 1.35rem;">{{ $showArchived ? 'Archived Barangay Admins' : 'Barangay Admin Accounts' }}</h4>
                    <small class="text-secondary fw-semibold">Office of Senior Citizens Affairs | Bansud, Oriental Mindoro</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 0.9rem;">Head Administrator</span>
                    <small class="text-success fw-semibold"><i class="bi bi-circle-fill me-1" style="font-size: .78rem;"></i> Online</small>
                </div>
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-person-fill fs-4"></i>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="dashboard-container">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            <div class="d-flex justify-content-end mb-3">
                @if($showArchived)
                    <a href="{{ route('admin.head.barangay_admin') }}" class="btn btn-outline-success">
                        <i class="bi bi-arrow-left me-1"></i> Back to Current Admins
                    </a>
                @else
                    <a href="{{ route('admin.head.barangay_admin.archived') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-archive me-1"></i> View Archive
                    </a>
                @endif
            </div>

            <!-- Filters -->
            @unless($showArchived)
            <div class="filter-container">
                <form method="GET" action="{{ route('admin.head.barangay_admin') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="filter-label">Barangay</label>
                            <input type="text" name="barangay" value="{{ request('barangay') }}" class="form-control bg-light" placeholder="e.g. Bansud">
                        </div>
                        <div class="col-md-5">
                            <label class="filter-label">Staff Name</label>
                            <input type="text" name="brgy_staff_name" value="{{ request('brgy_staff_name') }}" class="form-control bg-light" placeholder="Search staff name">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-success w-100 fw-bold shadow-sm" style="background-color: var(--primary-green); border: none;">
                                <i class="bi bi-funnel-fill me-1"></i> Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            @endunless

            <!-- Table -->
            <div class="table-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0"><i class="bi bi-person-vcard-fill text-success me-2"></i> {{ $showArchived ? 'Former appointees' : 'Current Barangay Admins' }}</h6>
                </div>

                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 80px;">ID</th>
                                <th>Barangay</th>
                                <th>Staff Name</th>
                                <th>Role</th>
                                <th>Email Address</th>
                                <th>Phone Number</th>
                                @if($showArchived)
                                    <th>Archive Date</th>
                                @else
                                    <th class="text-center" style="width: 240px;">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($admins as $admin)
                                <tr>
                                    <td><span class="text-secondary fw-bold">#{{ $admin->id }}</span></td>
                                    <td class="fw-bold text-success">{{ $admin->barangay }}</td>
                                    <td class="fw-semibold text-dark">{{ $admin->brgy_staff_name }}</td>
                                    <td><span class="badge text-bg-light">{{ str_replace('_', ' ', $admin->role) }}</span></td>
                                    <td>{{ $admin->email }}</td>
                                    <td><i class="bi bi-telephone text-secondary me-1"></i> {{ $admin->phone }}</td>
                                    @if($showArchived)
                                    <td>{{ \Carbon\Carbon::parse($admin->archived_at)->format('M d, Y h:i A') }}</td>
                                    @else
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="{{ route('admin.barangay_admin.edit', $admin->id) }}" class="btn btn-sm btn-outline-warning btn-action">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>
                                            <a href="{{ route('admin.barangay_admin.appoint', $admin->barangay_id) }}" class="btn btn-sm btn-outline-primary btn-action">
                                                <i class="bi bi-person-plus"></i> Replace / Appoint
                                            </a>
                                        </div>
                                    </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="bi bi-person-vcard fs-1 d-block mb-2 text-secondary" style="opacity: 0.5;"></i>
                                        No barangay admins found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($admins->hasPages())
                    <div class="mt-4 d-flex justify-content-end">
                        {{ $admins->links() }}
                    </div>
                @endif
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar Toggle for Mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebarPanel.classList.toggle('show');
        });
    }
</script>
</body>
</html>
