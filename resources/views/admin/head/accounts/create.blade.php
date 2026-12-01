<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bagong Account - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-green: #225026; --light-bg: #f4f6f9; --accent-gold: #ffc107; --card-border: #e2e8f0; }
        body { background-color: var(--light-bg); font-family: Arial, Helvetica, sans-serif; }
        .form-container {
            max-width: 720px; margin: 0 auto; background: #fff; padding: 16px;
            border-radius: 6px; box-shadow: 0 1px 4px rgba(20,40,26,.06); border: 1px solid var(--card-border);
        }
        .form-header-title { color: var(--primary-green); font-size: 1.05rem; font-weight: 700; margin-bottom: 4px; }
        .subtitle { font-size: 0.78rem; color: #64748b; margin-bottom: 14px; }
        .form-group { margin-bottom: 11px; }
        .form-group label { display: block; font-size: 0.76rem; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select {
            width: 100%; min-height: 36px; padding: 7px 9px; border: 1px solid var(--card-border); border-radius: 5px;
            font-size: 0.82rem;
        }
        .role-card {
            display: block; border: 1px solid var(--card-border); border-radius: 5px; padding: 8px 10px;
            cursor: pointer; margin-bottom: 6px; font-size: .8rem;
        }
        .role-card input { width: auto; margin-right: 8px; }
        .btn-submit {
            background: var(--primary-green); color: #fff; border: none; padding: 8px 12px; border-radius: 5px;
            font-size: .8rem; font-weight: 650; margin-top: 4px;
        }
        .btn-back { color: #64748b; text-decoration: none; font-size: 0.8rem; font-weight: 600; }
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
                    <h1>New Admin Account</h1>
                    <p>Create a Head Admin, Encoder, or Staff account.</p>
                </div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="dashboard-container">
            <div class="form-container">
                <a href="{{ route('admin.head.accounts') }}" class="btn-back"><i class="bi bi-arrow-left me-1"></i> Bumalik sa Accounts</a>
                <h2 class="form-header-title mt-3">Create a New Account</h2>
                <p class="subtitle">Para sa Head Admin, Encoder, o Staff. (Para sa Barangay Admin, gamitin ang "Appoint" sa Barangay Admins page.)</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.head.accounts.store') }}" method="POST">
        @csrf
        <div class="form-group">
            <label>Buong Pangalan *</label>
            <input type="text" name="full_name" value="{{ old('full_name') }}" required>
        </div>
        <div class="form-group">
            <label>Username *</label>
            <input type="text" name="username" value="{{ old('username') }}" required>
        </div>
        <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Ulitin ang Password *</label>
            <input type="password" name="password_confirmation" required>
        </div>

        <div class="form-group">
            <label>Role *</label>
            <label class="role-card">
                <input type="radio" name="role" value="encoder" {{ old('role', 'encoder') == 'encoder' ? 'checked' : '' }}>
                <strong>Encoder</strong> — nagre-rehistro ng senior, nagpo-process ng service requests
            </label>
            <label class="role-card">
                <input type="radio" name="role" value="staff" {{ old('role') == 'staff' ? 'checked' : '' }}>
                <strong>Staff</strong> — nagma-mark ng attendance, nagpo-print ng forms, view-only ng reports
            </label>
            <label class="role-card">
                <input type="radio" name="role" value="head_admin" {{ old('role') == 'head_admin' ? 'checked' : '' }}>
                <strong>Head Admin</strong> — buong access, kasama ang paggawa ng ibang accounts
            </label>
        </div>

        <button type="submit" class="btn-submit">
            <i class="bi bi-person-plus-fill me-1"></i> Gawin ang Account
        </button>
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
