@unless($isAdmin)
    @include('senior.health_profile')
@else
@php $frame = request()->boolean('frame'); @endphp
@if($frame)
{{-- Opened inside the senior profile pop-up: no sidebar, with a way back to the profile. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Health Profile · {{ $senior->last_name }}, {{ $senior->first_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261218f">
    <style>
        html, body { background: var(--os-ivory, #F7F3E9); }
        body { padding: 16px; font-family: var(--os-font, Arial, sans-serif); color: var(--os-text, #26372D); }
        .hp-head { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
        .hp-head .hp-title { font-weight: 800; font-size: 1.1rem; color: var(--os-forest, #18371b); line-height: 1.2; }
        .hp-head small { color: var(--os-text-2, #64748b); }
        .profile-card { background: #fff; border: 1px solid #e3e8e1; border-radius: 14px; padding: 18px; margin-bottom: 14px; }
        .profile-card h2 { font-size: 1rem; color: var(--os-forest-2, #225026); font-weight: 700; margin-bottom: 12px; }
        .illness-row { display: grid; grid-template-columns: minmax(200px, 1.3fr) minmax(140px, .7fr) minmax(220px, 1.4fr); gap: 12px; align-items: center; border-bottom: 1px solid #edf1ee; padding: 10px 0; }
        .illness-row:last-child { border-bottom: 0; }
        .illness-note { color: var(--os-text-2, #64748b); font-size: .82rem; }
        .illness-note[data-level="yes"] { color: var(--os-danger, #b91c1c); }
        .illness-note[data-level="review"] { color: var(--os-warning-ink, #92400e); }
        .required-mark { color: var(--os-danger, #dc2626); }
        .form-label { font-weight: 600; }
        .assistance-table th, .assistance-table td { vertical-align: middle; text-align: center; }
        .assistance-table th:first-child, .assistance-table td:first-child { text-align: left; }
        .section-note { color: var(--os-text-2, #64748b); font-size: .9rem; }
        @media (max-width: 680px) {
            body { padding: 10px; }
            .illness-row { grid-template-columns: 1fr; gap: 6px; }
            .assistance-table { min-width: 640px; }
            .profile-card { padding: 14px; }
        }
    </style>
</head>
<body>
    <div class="hp-head">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.seniors.profile', $senior->id) }}" title="Back to profile"><i class="bi bi-arrow-left"></i></a>
        <div class="flex-grow-1 min-w-0">
            <div class="hp-title"><i class="bi bi-clipboard2-pulse me-1"></i> Health Profile</div>
            <small>{{ $senior->first_name }} {{ $senior->last_name }}</small>
        </div>
    </div>
    @include('health.partials.health_profile_content')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Health Profile - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f3f6f4; color: var(--os-text, #1e293b); font-family: Arial, Helvetica, sans-serif; }
        .main-workspace { min-height: 100vh; margin-left: 260px; }
        .topbar { position: sticky; top: 0; z-index: 20; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; background: #fff; border-bottom: 1px solid #dbe4dd; }
        .page { max-width: 1100px; margin: auto; padding: 24px; }
        .profile-card { background: #fff; border: 1px solid #dbe4dd; border-radius: 10px; padding: 22px; margin-bottom: 18px; box-shadow: 0 5px 18px rgba(15, 23, 42, .04); }
        .profile-card h2 { font-size: 1.08rem; color: var(--os-forest-2, #225026); font-weight: 700; margin-bottom: 16px; }
        .illness-row { display: grid; grid-template-columns: minmax(220px, 1.3fr) minmax(145px, .7fr) minmax(260px, 1.4fr); gap: 14px; align-items: center; border-bottom: 1px solid var(--os-forest-soft, #edf1ee); padding: 12px 0; }
        .illness-row:last-child { border-bottom: 0; }
        .illness-note { color: var(--os-text-2, #64748b); font-size: .82rem; }
        .illness-note[data-level="yes"] { color: var(--os-danger, #b91c1c); }
        .illness-note[data-level="review"] { color: var(--os-warning-ink, #92400e); }
        .required-mark { color: var(--os-danger, #dc2626); }
        .form-label { font-weight: 600; }
        .assistance-table th, .assistance-table td { vertical-align: middle; text-align: center; }
        .assistance-table th:first-child, .assistance-table td:first-child { text-align: left; }
        .section-note { color: var(--os-text-2, #64748b); font-size: .9rem; }
        @media (max-width: 991px) {
            .main-workspace { margin-left: 0; }
            .topbar { padding: 12px 14px 12px 68px; flex-wrap: wrap; }
            .page { padding: 16px 12px 30px; }
            .profile-card { padding: 16px; }
        }
        @media (max-width: 680px) {
            .illness-row { grid-template-columns: 1fr; gap: 8px; }
            .assistance-table { min-width: 700px; }
        }
        @if($isAdmin)
            @if(session('role') === 'head_admin')
                .sidebar-panel { background: var(--os-forest, #18371b); height: 100vh; width: 260px; position: fixed; inset: 0 auto 0 0; display: flex; flex-direction: column; justify-content: space-between; z-index: 1040; overflow: hidden; }
                .sidebar-logo-area { padding: 18px 20px; border-bottom: 1px solid rgba(255,255,255,.1); }
                .sidebar-brand-title { color: #fff; font-size: 1.15rem; font-weight: 700; margin: 0; }
                .sidebar-nav { padding: 12px 10px; }
                .sidebar-nav .nav-link { display: flex; align-items: center; gap: 10px; padding: 10px 14px; margin-bottom: 4px; color: rgba(255,255,255,.8); font-size: .88rem; font-weight: 600; text-decoration: none; }
                .sidebar-nav .nav-link:hover { color: #fff; background: var(--os-forest-2, #295b2e); }
                .sidebar-nav .nav-link.active { color: var(--os-forest, #18371b) !important; background: #fff; }
                .sidebar-footer { padding: 14px 16px; border-top: 1px solid rgba(255,255,255,.1); }
                @media (max-width: 991px) { .sidebar-panel { margin-left: -260px; } }
            @else
                @include('admin.encoder.partials.sidebar-styles')
            @endif
        @endif
    </style>
</head>
<body>
<div class="container-fluid p-0">
    @if($isAdmin)
        @if(session('role') === 'head_admin')
            @include('admin.head.partials.sidebar')
        @else
            @include('admin.encoder.partials.sidebar')
        @endif
    @else
        @include('partials.senior_sidebar')
    @endif

    <main class="main-workspace">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                @if($isAdmin)
                    <button class="btn btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-4"></i></button>
                @endif
                <div>
                    <div class="fw-bold">{{ $isAdmin ? 'Interview Health Profile' : 'Health Profile' }}</div>
                    <small class="text-muted">{{ $senior->first_name }} {{ $senior->last_name }}@if($isAdmin) · Record #{{ $senior->id }}@endif</small>
                </div>
            </div>
            @if($isAdmin)
                <a class="btn btn-outline-secondary btn-sm" href="{{ session('role') === 'head_admin' ? route('admin.seniors.show', $senior->id) : route('admin.encoder.senior_management.application.show', $senior->id) }}">
                    <i class="bi bi-arrow-left me-1"></i> {{ session('role') === 'head_admin' ? 'Senior Details' : 'Application' }}
                </a>
            @elseif($hasSubmittedProfile && !$isEditing)
                <a class="btn btn-success btn-sm" href="{{ $isAdmin ? route('admin.health-profile.show', $senior->id) . '?edit=1' : route('senior.health_profile', ['edit' => 1]) }}">
                    <i class="bi bi-pencil-square me-1"></i> {{ $isAdmin ? 'Edit Review' : 'Edit Health Profile' }}
                </a>
            @endif
        </header>

        <div class="page">
            @include('health.partials.health_profile_content')
        </div>
    </main>
</div>
<script>
@if($isAdmin)
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.querySelector('.sidebar-panel')?.classList.toggle('show');
});
@endif
</script>
</body>
</html>
@endif
@endunless
