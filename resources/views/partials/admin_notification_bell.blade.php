@php
    app(\App\Services\FederationBroadcastReminders::class)->sendDueOncePerDay();
    app(\App\Services\DailyAutomation::class)->runAfterResponseOncePerDay();
    $notificationInbox = app(\App\Services\AdminNotificationInbox::class);
    $recentNotifications = $notificationInbox->recent(8);
    $unreadCount = $notificationInbox->unreadCount();
    $newToasts = $notificationInbox->takeNewToasts(3);
    $bellMenuId = 'adminBellMenu' . \Illuminate\Support\Str::random(6); // a page can show the bell twice (sidebar + header)

    $todaysBirthdays = rescue(fn () => \Illuminate\Support\Facades\DB::table('seniors as s')
        ->whereMonth('s.birthdate', now()->month)
        ->whereDay('s.birthdate', now()->day)
        ->where('s.active', 1)
        ->select('s.id', 's.first_name', 's.last_name', 's.birthdate')
        ->orderBy('s.last_name')
        ->get(), collect(), false);
    $badgeCount = $unreadCount + $todaysBirthdays->count();
@endphp

<div class="osca-bell ms-auto" data-osca-bell>
    <button class="osca-bell-btn" type="button" id="adminBellBtn" data-osca-bell-toggle aria-haspopup="true" aria-controls="{{ $bellMenuId }}"
            aria-expanded="false" aria-label="Notifications{{ $badgeCount ? ', ' . $badgeCount . ' new' : '' }}">
        <i class="bi bi-bell-fill"></i>
        @if($badgeCount > 0)
            <span class="osca-bell-badge">{{ $badgeCount > 99 ? '99+' : $badgeCount }}</span>
        @endif
    </button>

    <div class="osca-bell-menu" id="{{ $bellMenuId }}" role="dialog" aria-label="Notifications" hidden>
        <div class="osca-bell-head">
            <div>
                <strong>Notifications</strong>
                <span>{{ $unreadCount > 0 ? $unreadCount . ' unread' : 'All caught up' }}</span>
            </div>
            @if($unreadCount > 0)
                <form action="{{ route('admin.notifications.mark_read') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="osca-bell-link"><i class="bi bi-check2-all"></i> Mark all read</button>
                </form>
            @endif
        </div>

        @if($todaysBirthdays->isNotEmpty())
            <div class="osca-bell-birthdays">
                <div class="osca-bell-section-title"><i class="bi bi-cake2-fill"></i> Birthdays today ({{ $todaysBirthdays->count() }})</div>
                @foreach($todaysBirthdays->take(4) as $birthday)
                    <div class="osca-bell-birthday">
                        <span>{{ $birthday->last_name }}, {{ $birthday->first_name }}
                            @if($birthday->birthdate)<small>· {{ \Carbon\Carbon::parse($birthday->birthdate)->age }} yrs</small>@endif
                        </span>
                    </div>
                @endforeach
                @if($todaysBirthdays->count() > 4)
                    <div class="osca-bell-more">+{{ $todaysBirthdays->count() - 4 }} more</div>
                @endif
            </div>
        @endif

        <div class="osca-bell-list">
            @forelse($recentNotifications as $notification)
                <a href="{{ route('admin.notifications.open', $notification->id) }}" class="osca-bell-item {{ $notification->is_read ? '' : 'is-unread' }}">
                    <span class="osca-bell-icon tone-{{ $notification->tone }}"><i class="bi {{ $notification->icon }}"></i></span>
                    <span class="osca-bell-text">
                        <span class="osca-bell-title">{{ $notification->title }}</span>
                        @if($notification->message)<span class="osca-bell-message">{{ $notification->message }}</span>@endif
                        <span class="osca-bell-time">{{ $notification->type_label }} · {{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</span>
                    </span>
                    @unless($notification->is_read)<span class="osca-bell-dot" aria-label="Unread"></span>@endunless
                </a>
            @empty
                @if($todaysBirthdays->isEmpty())
                    <div class="osca-bell-empty"><i class="bi bi-bell-slash"></i>No notifications yet.</div>
                @endif
            @endforelse
        </div>

        <button type="button" class="osca-bell-push" data-push-toggle hidden><i class="bi bi-phone-vibrate"></i> <span data-push-label>Turn on notifications</span></button>
        <a href="{{ route('admin.notifications.index') }}" class="osca-bell-footer">View all notifications <i class="bi bi-arrow-right"></i></a>
    </div>
</div>

@if($newToasts->isNotEmpty())
    <div class="osca-toasts" aria-live="polite" aria-label="New notifications">
        @foreach($newToasts as $toast)
            <div class="osca-toast" data-osca-toast>
                <span class="osca-bell-icon tone-{{ $toast->tone }}"><i class="bi {{ $toast->icon }}"></i></span>
                <div class="osca-toast-body">
                    <span class="osca-toast-kicker">New notification · {{ $toast->type_label }}</span>
                    <strong>{{ $toast->title }}</strong>
                    @if($toast->message)<span class="osca-toast-message">{{ $toast->message }}</span>@endif
                    <a href="{{ route('admin.notifications.open', $toast->id) }}" class="osca-toast-open">Open <i class="bi bi-arrow-right"></i></a>
                </div>
                <button type="button" class="osca-toast-close" aria-label="Close" data-osca-toast-close>&times;</button>
            </div>
        @endforeach
    </div>
@endif

@once
<style>
    .osca-bell { position: relative; display: inline-flex; }
    .osca-bell-btn { position: relative; display: grid; width: 40px; height: 40px; place-items: center; padding: 0; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 12px; background: var(--os-forest-soft, #eaf5ec); color: var(--os-forest-2, #1e4d23); font-size: 1.1rem; transition: background .15s ease, transform .15s ease; }
    .osca-bell-btn:hover { background: #dcefe0; transform: translateY(-1px); }
    .osca-bell-btn:focus-visible { outline: 3px solid var(--os-amber, #f5b83d); outline-offset: 2px; }
    /* Inside the dark sidebars (encoder, staff) */
    .enc-sidebar .osca-bell-btn, .sidebar-panel .osca-bell-btn, .sa-sidebar .osca-bell-btn, .fed-sidebar .osca-bell-btn { border-color: rgba(255,255,255,.18); background: rgba(255,255,255,.1); color: #fff; }
    .osca-bell-badge { position: absolute; top: -6px; right: -6px; min-width: 20px; height: 20px; padding: 0 5px; border: 2px solid #fff; border-radius: 999px; background: var(--os-danger, #b42318); color: #fff; font-size: .78rem; font-weight: 800; line-height: 16px; text-align: center; }

    /* Opened by our own script (no Bootstrap needed), positioned fixed so sidebars and headers never clip it. */
    .osca-bell-menu { position: fixed; z-index: 12000; width: min(380px, calc(100vw - 24px)); max-height: calc(100vh - 24px); display: flex; flex-direction: column; padding: 0; overflow: hidden; background: #fff; text-align: left; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 14px; box-shadow: 0 18px 44px rgba(13, 36, 15, .2); }
    .osca-bell-head { display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid var(--os-beige, #e6ede7); background: linear-gradient(135deg, var(--os-forest-2, #1e4d23), var(--os-forest, #123015)); color: #fff; }
    .osca-bell-head strong { display: block; font-size: .98rem; }
    .osca-bell-head span { color: rgba(255,255,255,.75); font-size: .76rem; }
    .osca-bell-link { padding: 4px 10px; border: 1px solid rgba(255,255,255,.3); border-radius: 999px; background: rgba(255,255,255,.1); color: #fff; font-size: .78rem; font-weight: 700; }
    .osca-bell-link:hover { background: rgba(255,255,255,.2); }

    .osca-bell-birthdays { padding: 10px 16px; border-bottom: 1px solid #f3e3bf; background: #fffbf0; }
    .osca-bell-section-title { margin-bottom: 6px; color: var(--os-warning-ink, #92400e); font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
    .osca-bell-birthday { display: flex; gap: 8px; align-items: center; justify-content: space-between; padding: 3px 0; color: var(--os-text, #1f2937); font-size: .82rem; }
    .osca-bell-birthday small { color: var(--os-text-2, #64748b); }
    .osca-bell-chip { padding: 1px 8px; border-radius: 999px; background: var(--os-warning-soft, #fef3c7); color: var(--os-warning-ink, #92400e); font-size: .78rem; font-weight: 700; }
    .osca-bell-chip.is-done { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
    .osca-bell-more { color: var(--os-warning-ink, #92400e); font-size: .78rem; font-weight: 700; }

    .osca-bell-menu[hidden] { display: none; }
    .osca-bell-list { flex: 1 1 auto; max-height: 360px; overflow-y: auto; }
    .osca-bell-item { position: relative; display: flex; gap: 11px; align-items: flex-start; padding: 12px 16px; border-bottom: 1px solid #f0f4f1; color: var(--os-text, #0f172a); text-decoration: none; transition: background .12s ease; }
    .osca-bell-item:hover { background: var(--os-forest-soft, #f3f8f3); color: var(--os-text, #0f172a); }
    .osca-bell-item.is-unread { background: #f7fbf7; }
    .osca-bell-icon { display: grid; flex: 0 0 36px; width: 36px; height: 36px; place-items: center; border-radius: 10px; font-size: .95rem; }
    .osca-bell-icon.tone-green { background: var(--os-success-soft, #e7f4e9); color: var(--os-success, #2f7d3a); }
    .osca-bell-icon.tone-gold { background: var(--os-warning-soft, #fef3c7); color: var(--os-warning, #b45309); }
    .osca-bell-icon.tone-teal { background: var(--os-info-soft, #e0f2f5); color: var(--os-info, #0e7490); }
    .osca-bell-icon.tone-red { background: var(--os-danger-soft, #fdecea); color: var(--os-danger, #b42318); }
    .osca-bell-icon.tone-slate { background: var(--os-neutral-soft, #eef2f0); color: var(--os-text-2, #475569); }
    .osca-bell-text { display: flex; flex: 1 1 auto; min-width: 0; flex-direction: column; gap: 2px; }
    .osca-bell-title { font-size: .85rem; font-weight: 600; line-height: 1.3; }
    .osca-bell-item.is-unread .osca-bell-title { font-weight: 800; }
    .osca-bell-message { display: -webkit-box; overflow: hidden; color: var(--os-text-2, #475569); font-size: .78rem; line-height: 1.4; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
    .osca-bell-time { color: var(--os-text-3, #94a3b8); font-size: .78rem; }
    .osca-bell-dot { flex: 0 0 9px; width: 9px; height: 9px; margin-top: 6px; border-radius: 50%; background: var(--os-warning, #d97706); }
    .osca-bell-empty { padding: 34px 16px; color: var(--os-text-2, #64748b); font-size: .86rem; text-align: center; }
    .osca-bell-empty i { display: block; margin-bottom: 6px; color: var(--os-text-3, #94a3b8); font-size: 1.6rem; }
    .osca-bell-push { display: flex; width: 100%; gap: 8px; align-items: center; justify-content: center; padding: 10px 16px; border: 0; border-top: 1px solid var(--os-beige, #e6ede7); background: #fffaf0; color: #7a5a00; font-size: .82rem; font-weight: 700; cursor: pointer; }
    .osca-bell-push[hidden] { display: none; }
    .osca-bell-push:hover { background: #fdf1d6; }
    .osca-bell-push.is-on { background: var(--os-forest-soft, #f3faf4); color: var(--os-forest-2, #1e4d23); }
    .osca-bell-push:disabled { cursor: default; opacity: .75; }
    .osca-bell-footer { display: block; padding: 11px 16px; background: var(--os-ivory-2, #f8faf8); color: var(--os-forest-2, #1e4d23); font-size: .82rem; font-weight: 700; text-align: center; text-decoration: none; }
    .osca-bell-footer:hover { background: var(--os-forest-soft, #eaf5ec); color: var(--os-forest, #123015); }

    .osca-toasts { position: fixed; top: 84px; right: 20px; z-index: 12010; display: grid; gap: 10px; width: min(370px, calc(100vw - 28px)); pointer-events: none; }
    .osca-toast { display: flex; gap: 11px; align-items: flex-start; padding: 13px 12px 13px 14px; border: 1px solid var(--os-beige, #dbe5dc); border-left: 4px solid var(--os-warning, #d97706); border-radius: 12px; background: #fff; box-shadow: 0 14px 34px rgba(13, 36, 15, .2); color: var(--os-text, #0f172a); pointer-events: auto; animation: osca-toast-in .25s ease-out; transition: opacity .2s ease, transform .2s ease; }
    .osca-toast.is-leaving { opacity: 0; transform: translateX(18px); }
    .osca-toast-body { display: flex; flex: 1 1 auto; min-width: 0; flex-direction: column; gap: 2px; }
    .osca-toast-kicker { color: var(--os-warning, #b45309); font-size: .78rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; }
    .osca-toast-body strong { font-size: .88rem; }
    .osca-toast-message { display: -webkit-box; overflow: hidden; color: var(--os-text-2, #475569); font-size: .8rem; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
    .osca-toast-open { margin-top: 4px; color: var(--os-forest-2, #1e4d23); font-size: .78rem; font-weight: 700; text-decoration: none; }
    .osca-toast-open:hover { text-decoration: underline; }
    .osca-toast-close { flex: 0 0 auto; width: 26px; height: 26px; padding: 0; border: 0; border-radius: 50%; background: #f1f5f2; color: var(--os-text-2, #475569); font-size: 1rem; line-height: 1; }
    @keyframes osca-toast-in { from { opacity: 0; transform: translateX(18px); } to { opacity: 1; transform: none; } }
    @media (max-width: 575.98px) { .osca-toasts { top: 70px; right: 12px; } }
    @media (prefers-reduced-motion: reduce) { .osca-toast { animation: none; transition: none; } }
</style>
<script>
    const initOscaBell = (bell) => {
        const button = bell.querySelector('[data-osca-bell-toggle]');
        const menu = bell.querySelector('.osca-bell-menu');
        if (!button || !menu) return;
        document.body.appendChild(menu); // escape sidebars/headers that clip or stack above it

        const place = () => {
            const rect = button.getBoundingClientRect();
            const width = menu.offsetWidth;
            const gap = 12;
            let left = rect.right - width;                        // right-aligned under the bell
            if (left < gap) left = Math.min(rect.left, window.innerWidth - width - gap); // bell on the left (sidebar)
            menu.style.left = Math.max(gap, left) + 'px';
            const top = rect.bottom + 8;
            menu.style.top = top + 'px';
            menu.style.maxHeight = (window.innerHeight - top - gap) + 'px';
        };
        const setOpen = (open) => {
            menu.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
            if (open) place();
        };

        button.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            setOpen(menu.hidden);
        });
        document.addEventListener('click', (event) => {
            if (!menu.hidden && !menu.contains(event.target) && !button.contains(event.target)) setOpen(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !menu.hidden) { setOpen(false); button.focus(); }
        });
        window.addEventListener('resize', () => { if (!menu.hidden) place(); });
        window.addEventListener('scroll', () => { if (!menu.hidden) place(); }, true);
    };
    const initOscaBells = () => document.querySelectorAll('[data-osca-bell]').forEach(initOscaBell);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOscaBells);
    } else {
        initOscaBells();
    }

    document.querySelectorAll('[data-osca-toast]').forEach((toast, index) => {
        let timer;
        const dismiss = () => {
            clearTimeout(timer);
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 220);
        };
        const start = () => { timer = setTimeout(dismiss, 7000 + index * 800); };
        start();
        toast.addEventListener('mouseenter', () => clearTimeout(timer));
        toast.addEventListener('mouseleave', start);
        toast.querySelector('[data-osca-toast-close]')?.addEventListener('click', dismiss);
    });
</script>
@endonce
