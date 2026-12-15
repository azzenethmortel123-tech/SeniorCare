<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216c">
    <style>
        body { background: var(--osca-surface); }
        .notif-page { max-width: 1040px; margin: 0 auto; padding: 24px 18px 40px; }
        .notif-hero { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; justify-content: space-between; margin-bottom: 18px; padding: 20px 22px; border-radius: var(--osca-radius); background: linear-gradient(135deg, var(--osca-green), var(--osca-green-dark)); color: #fff; box-shadow: var(--osca-shadow-lg); }
        .notif-hero h1 { margin: 0; font-size: 1.4rem; font-weight: 800; }
        .notif-hero p { margin: 4px 0 0; color: rgba(255,255,255,.8); }
        .notif-row { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--osca-border); border-radius: 12px; background: #fff; }
        .notif-row + .notif-row { margin-top: 8px; }
        .notif-row.is-unread { border-left: 4px solid var(--osca-gold); background: #fffdf8; }
        .notif-row:hover { border-color: rgba(30, 77, 35, .35); }
        .notif-check { margin-top: 10px; }
        .notif-icon { display: grid; flex: 0 0 42px; width: 42px; height: 42px; place-items: center; border-radius: 12px; font-size: 1.05rem; }
        .notif-icon.tone-green { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
        .notif-icon.tone-gold { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning, #b45309); }
        .notif-icon.tone-teal { background: var(--os-info-soft, #e0f2f5); color: var(--os-info, #0e7490); }
        .notif-icon.tone-red { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
        .notif-icon.tone-slate { background: #eef2f0; color: var(--os-text-soft, #475569); }
        .notif-body { flex: 1 1 auto; min-width: 0; }
        .notif-title { color: var(--osca-green-dark); font-weight: 700; }
        .notif-row.is-unread .notif-title { font-weight: 800; }
        .notif-message { margin-top: 2px; color: var(--os-text-soft, #475569); font-size: .88rem; }
        .notif-meta { display: flex; flex-wrap: wrap; gap: 4px 12px; margin-top: 6px; color: var(--osca-muted); font-size: .76rem; }
        .notif-actions { display: flex; flex: 0 0 auto; flex-direction: column; gap: 6px; align-items: flex-end; }
        .notif-bulkbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        @media (max-width: 575.98px) { .notif-row { flex-wrap: wrap; } .notif-actions { flex-direction: row; width: 100%; justify-content: flex-end; } }
        .notif-push.is-on { background: var(--os-forest-soft, #eaf5ec); border-color: var(--os-forest-soft, #eaf5ec); color: var(--os-forest-2, #1e4d23); }
        .notif-push:disabled { opacity: .85; }
    </style>
</head>
<body>
<main class="notif-page">
    <header class="notif-hero">
        <div>
            <div class="small fw-bold text-uppercase" style="color:var(--osca-gold-bright);letter-spacing:.08em;">OSCA SeniorCare</div>
            <h1><i class="bi bi-bell-fill me-1"></i> Notifications</h1>
            <p>{{ $unreadCount > 0 ? $unreadCount . ' unread' : 'All caught up' }} · {{ number_format($totalCount) }} in total</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            {{-- Push notifications on this phone / computer (assets/js/osca-pwa.js shows it when the browser supports it). --}}
            <button type="button" class="btn btn-warning btn-sm notif-push" data-push-toggle hidden><i class="bi bi-phone-vibrate"></i> <span data-push-label>Turn on notifications</span></button>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.mark_read') }}">
                    @csrf
                    <button class="btn btn-light btn-sm"><i class="bi bi-check2-all"></i> Mark all read</button>
                </form>
            @endif
            <a href="{{ route($dashboardRoute) }}" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Back to dashboard</a>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
    @endif

    <section class="osca-panel">
        <nav class="osca-chips" aria-label="Filter by read status">
            @foreach(['' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $statusKey => $statusLabel)
                <a href="{{ route('admin.notifications.index', array_filter(array_merge(request()->except(['page', 'status']), ['status' => $statusKey]))) }}"
                   class="osca-chip {{ $statusKey === 'unread' ? 'tone-gold' : '' }} {{ ($filters['status'] ?? '') === $statusKey ? 'active' : '' }}">
                    {{ $statusLabel }}
                    @if($statusKey === 'unread')<span class="count">{{ number_format($unreadCount) }}</span>@endif
                </a>
            @endforeach
        </nav>

        <form method="GET" class="osca-filterbar mt-3" role="search">
            @if(filled($filters['status'] ?? null))
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <div>
                <label for="notifSearch">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" id="notifSearch" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Title or message">
                </div>
            </div>
            <div>
                <label for="notifType">Type</label>
                <select id="notifType" name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach($typeOptions as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected(($filters['type'] ?? '') === $typeKey)>{{ $typeLabel }} ({{ str_replace('_', ' ', $typeKey) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="osca-filter-actions">
                <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
                @if(collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="osca-panel-body">
            @if($notifications->isNotEmpty())
                <form method="POST" action="{{ route('admin.notifications.mark_selected_read') }}" id="bulkReadForm">
                    @csrf
                    <div class="notif-bulkbar">
                        <label class="form-check m-0 small fw-semibold">
                            <input type="checkbox" class="form-check-input" id="selectAllNotifications"> Select all on this page
                        </label>
                        <button type="submit" class="btn btn-outline-secondary btn-sm" id="markSelectedBtn" disabled><i class="bi bi-check2"></i> Mark selected as read</button>
                    </div>
                </form>
            @endif

            @forelse($notifications as $notification)
                <article class="notif-row {{ $notification->is_read ? '' : 'is-unread' }}">
                    <input type="checkbox" class="form-check-input notif-check" name="ids[]" value="{{ $notification->id }}" form="bulkReadForm"
                           aria-label="Select: {{ $notification->title }}" @disabled($notification->is_read)>
                    <span class="notif-icon tone-{{ $notification->tone }}"><i class="bi {{ $notification->icon }}"></i></span>
                    <div class="notif-body">
                        <div class="notif-title">{{ $notification->title }}</div>
                        @if($notification->message)<div class="notif-message">{{ $notification->message }}</div>@endif
                        <div class="notif-meta">
                            <span><i class="bi bi-tag"></i> {{ $notification->type_label }}</span>
                            <span title="{{ \Carbon\Carbon::parse($notification->created_at)->format('M d, Y g:i A') }}"><i class="bi bi-clock"></i> {{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</span>
                            <span>{{ $notification->is_read ? 'Read' : 'Unread' }}</span>
                        </div>
                    </div>
                    <div class="notif-actions">
                        @if($notification->target)
                            <a href="{{ route('admin.notifications.open', $notification->id) }}" class="btn btn-success btn-sm"><i class="bi bi-box-arrow-up-right"></i> Open</a>
                        @elseif(! $notification->is_read)
                            <a href="{{ route('admin.notifications.open', $notification->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2"></i> Mark read</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center py-5 text-muted fw-semibold">
                    <span class="osca-empty-icon"><i class="bi bi-bell-slash"></i></span>
                    {{ collect($filters)->filter()->isNotEmpty() ? 'No notifications match the filter.' : 'No notifications yet.' }}
                </div>
            @endforelse

            @if($notifications->hasPages())
                <div class="mt-3 d-flex justify-content-end">{{ $notifications->links() }}</div>
            @endif
        </div>
    </section>
</main>
<script>
    (() => {
        const boxes = Array.from(document.querySelectorAll('.notif-check:not(:disabled)'));
        const selectAll = document.getElementById('selectAllNotifications');
        const button = document.getElementById('markSelectedBtn');
        if (!button) return;
        const refresh = () => { button.disabled = !boxes.some((box) => box.checked); };
        boxes.forEach((box) => box.addEventListener('change', refresh));
        selectAll?.addEventListener('change', () => { boxes.forEach((box) => { box.checked = selectAll.checked; }); refresh(); });
    })();
</script>
@include('partials.confirm-modal')
</body>
</html>
