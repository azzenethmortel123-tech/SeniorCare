<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appoint Barangay Admin - OSCA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f4f6f5; font-family: Arial, Helvetica, sans-serif; }
        .appointment-card { max-width: 680px; }
        .appointment-card { padding: 16px; }
        .appointment-card .form-label { margin-bottom: 4px; font-size: .76rem; font-weight: 600; }
        .appointment-card .form-control { min-height: 36px; border-radius: 5px; font-size: .82rem; }
        .appointment-card .mb-3 { margin-bottom: 11px !important; }
        .appointment-card .alert { padding: 9px 11px; font-size: .8rem; }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @include('admin.head.partials.sidebar')

    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button" aria-label="Open navigation">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1>Appoint Barangay Admin</h1>
                    <p>Assign an administrator to the selected barangay.</p>
                </div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>

        <div class="dashboard-container">
            <div class="content-card appointment-card">
                <p class="text-muted mb-3">Barangay: <strong>{{ $barangay->name ?? 'N/A' }}</strong></p>

                @if($currentAdmin)
                    <div class="alert alert-warning">
                        Ang kasalukuyang appointee na si <strong>{{ $currentAdmin->brgy_staff_name }}</strong>
                        ay ililipat sa archive at madi-deactivate kapag naitalaga ang bagong admin.
                    </div>
                @else
                    <div class="alert alert-info">There is no active appointee. Appoint a new Barangay Admin.</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

            <form method="POST" action="{{ route('admin.barangay_admin.store', $barangay->id ?? 0) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="brgy_staff_name" value="{{ old('brgy_staff_name') }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" value="{{ old('username') }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Kumpirmahin ang Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="6" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="form-control">
                </div>
                <button type="submit" class="btn btn-success" data-confirm="Record the new admin and archive the previous account?"><i class="bi bi-check-circle"></i> Appoint</button>
                <a href="{{ route('admin.head.barangay_admin') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            </form>
        </div>
        </div>
    </main>
</div>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) sidebarToggle.addEventListener('click', function () {
        const sidebar = document.getElementById('sidebarPanel');
        const backdrop = document.getElementById('sidebarMobileBackdrop');
        if (sidebar) sidebar.classList.toggle('show');
        if (backdrop) backdrop.classList.toggle('show');
    });
</script>
</body>
</html>
