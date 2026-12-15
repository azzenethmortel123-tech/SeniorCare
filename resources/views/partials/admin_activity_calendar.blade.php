@php
    use Illuminate\Support\Facades\DB;
    use Carbon\Carbon;

    $calendarToday = now()->startOfDay();
    $calendarMonthStart = $calendarToday->copy()->startOfMonth();
    $calendarMonthEnd = $calendarToday->copy()->endOfMonth();
    $calendarRole = session('role');
    $calendarBarangayId = session('barangay_id');

    $calendarEventsQuery = DB::table('events')
        ->where('archived', 0)
        ->whereBetween('date', [$calendarMonthStart->toDateString(), $calendarMonthEnd->toDateString()]);

    if ($calendarRole === 'barangay_admin' && $calendarBarangayId) {
        $calendarEventsQuery->where(function ($query) use ($calendarBarangayId) {
            $query->whereNotExists(function ($subQuery) {
                $subQuery->select(DB::raw(1))
                    ->from('event_barangays as global_event_barangay')
                    ->whereColumn('global_event_barangay.event_id', 'events.id');
            })->orWhereExists(function ($subQuery) use ($calendarBarangayId) {
                $subQuery->select(DB::raw(1))
                    ->from('event_barangays as scoped_event_barangay')
                    ->whereColumn('scoped_event_barangay.event_id', 'events.id')
                    ->where('scoped_event_barangay.barangay_id', $calendarBarangayId);
            });
        });
    }

    $calendarItems = collect();

    foreach ($calendarEventsQuery->orderBy('date')->get() as $event) {
        $calendarItems->push((object) [
            'type' => 'Event',
            'icon' => 'bi-calendar-event-fill',
            'tone' => 'event',
            'date' => Carbon::parse($event->date)->toDateString(),
            'title' => $event->title,
            'detail' => $event->description ?: ($event->target_audience ?: 'OSCA event'),
        ]);
    }

    $calendarAllowancesQuery = DB::table('allowance_releases')
        ->where('archived', 0)
        ->whereBetween('date_released', [$calendarMonthStart->toDateString(), $calendarMonthEnd->toDateString()]);

    if ($calendarRole === 'barangay_admin' && $calendarBarangayId) {
        $calendarAllowancesQuery->where(function ($query) use ($calendarBarangayId) {
            $query->whereNull('barangay_id')->orWhere('barangay_id', $calendarBarangayId);
        });
    }

    foreach ($calendarAllowancesQuery->orderBy('date_released')->get() as $allowance) {
        $calendarItems->push((object) [
            'type' => 'Allowance',
            'icon' => 'bi-cash-stack',
            'tone' => 'allowance',
            'date' => Carbon::parse($allowance->date_released)->toDateString(),
            'title' => $allowance->title,
            'detail' => $allowance->remarks ?: 'Allowance release',
        ]);
    }

    $calendarAnnouncementsQuery = DB::table('announcements')
        ->where('archived', 0)
        ->whereBetween('date', [$calendarMonthStart->toDateString(), $calendarMonthEnd->toDateString()]);

    if ($calendarRole === 'barangay_admin' && $calendarBarangayId) {
        $calendarAnnouncementsQuery->where(function ($query) use ($calendarBarangayId) {
            $query->whereNull('barangay_ids')
                ->orWhereJsonLength('barangay_ids', 0)
                ->orWhereJsonContains('barangay_ids', (int) $calendarBarangayId);
        });
    }

    foreach ($calendarAnnouncementsQuery->orderBy('date')->get() as $announcement) {
        $calendarItems->push((object) [
            'type' => 'Announcement',
            'icon' => 'bi-megaphone-fill',
            'tone' => 'announcement',
            'date' => Carbon::parse($announcement->date)->toDateString(),
            'title' => $announcement->title ?: 'OSCA Announcement',
            'detail' => $announcement->purpose ?: ($announcement->place ?: 'Announcement'),
        ]);
    }

    $calendarItems = $calendarItems->sortBy(['date', 'type'])->values();
    $calendarByDate = $calendarItems->groupBy('date');
    $calendarFirstWeekday = (int) $calendarMonthStart->format('w');
    $calendarDaysInMonth = (int) $calendarMonthEnd->format('d');
    $calendarCells = (int) ceil(($calendarFirstWeekday + $calendarDaysInMonth) / 7) * 7;
@endphp

<div class="admin-activity-calendar mb-4">
    <div class="admin-calendar-header">
        <div>
            <h6><i class="bi bi-calendar3 me-2"></i>{{ $calendarToday->format('F Y') }}</h6>
            <p>Events, allowance releases, and announcements on the admin calendar.</p>
        </div>
        <span class="admin-calendar-today"><i class="bi bi-clock me-1"></i>Today: {{ $calendarToday->format('M d, Y') }}</span>
    </div>

    <div class="admin-calendar-grid admin-calendar-weekdays">
        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
            <div>{{ $weekday }}</div>
        @endforeach
    </div>

    <div class="admin-calendar-grid admin-calendar-days">
        @for($cell = 0; $cell < $calendarCells; $cell++)
            @php
                $dayNumber = $cell - $calendarFirstWeekday + 1;
                $isCurrentMonth = $dayNumber >= 1 && $dayNumber <= $calendarDaysInMonth;
                $cellDate = $isCurrentMonth ? $calendarMonthStart->copy()->day($dayNumber)->toDateString() : null;
                $dayItems = $cellDate ? ($calendarByDate->get($cellDate, collect())) : collect();
            @endphp
            <div class="admin-calendar-day {{ $isCurrentMonth ? '' : 'is-empty' }} {{ $cellDate === $calendarToday->toDateString() ? 'is-today' : '' }}">
                @if($isCurrentMonth)
                    <div class="admin-calendar-day-number">{{ $dayNumber }}</div>
                    @foreach($dayItems->take(3) as $item)
                        <div class="admin-calendar-dot admin-calendar-dot-{{ $item->tone }}" title="{{ $item->type }}: {{ $item->title }}">
                            <i class="bi {{ $item->icon }}"></i><span>{{ $item->title }}</span>
                        </div>
                    @endforeach
                    @if($dayItems->count() > 3)
                        <div class="admin-calendar-more">+{{ $dayItems->count() - 3 }} more</div>
                    @endif
                @endif
            </div>
        @endfor
    </div>

    <div class="admin-calendar-today-table">
        <div class="admin-calendar-table-title"><i class="bi bi-list-check me-2"></i>Today's Schedule</div>
        @forelse($calendarByDate->get($calendarToday->toDateString(), collect()) as $item)
            <div class="admin-calendar-row">
                <span class="admin-calendar-type admin-calendar-type-{{ $item->tone }}"><i class="bi {{ $item->icon }}"></i>{{ $item->type }}</span>
                <strong>{{ $item->title }}</strong>
                <span class="admin-calendar-detail">{{ $item->detail }}</span>
            </div>
        @empty
            <div class="admin-calendar-empty">No event, allowance release, or announcement today.</div>
        @endforelse
    </div>
</div>

<style>
    .admin-activity-calendar { background:#fff; border:1px solid var(--card-border, var(--os-border-strong, #cbd5e1)); border-radius:4px; overflow:hidden; }
    .admin-calendar-header { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 16px; border-bottom:1px solid var(--card-border, var(--os-border-strong, #cbd5e1)); }
    .admin-calendar-header h6 { margin:0; font-weight:800; color:var(--text-dark, var(--os-text, #0f172a)); }
    .admin-calendar-header p { margin:3px 0 0; color:var(--text-muted, var(--os-text-2, #64748b)); font-size:.76rem; }
    .admin-calendar-today { color:#166534; background:var(--os-forest-soft, #ecfdf5); border:1px solid #bbf7d0; border-radius:3px; padding:5px 8px; font-size:.78rem; font-weight:700; white-space:nowrap; }
    .admin-calendar-grid { display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); }
    .admin-calendar-weekdays { background:var(--os-ivory-2, #f8fafc); border-bottom:1px solid var(--os-beige, #e2e8f0); }
    .admin-calendar-weekdays div { padding:7px 8px; color:var(--os-text-2, #64748b); font-size:.78rem; font-weight:800; text-transform:uppercase; text-align:right; }
    .admin-calendar-day { min-height:76px; padding:6px; border-right:1px solid #eef2f5; border-bottom:1px solid #eef2f5; overflow:hidden; }
    .admin-calendar-day:nth-child(7n) { border-right:0; }
    .admin-calendar-day.is-empty { background:var(--os-ivory-2, #fafbfc); }
    .admin-calendar-day.is-today { background:var(--os-success-soft, #f0fdf4); box-shadow:inset 0 0 0 2px #86efac; }
    .admin-calendar-day-number { text-align:right; color:var(--os-text-soft, #334155); font-size:.75rem; font-weight:800; margin-bottom:3px; }
    .admin-calendar-dot { display:flex; align-items:center; gap:4px; max-width:100%; margin-top:2px; padding:2px 4px; border-radius:2px; font-size:.78rem; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .admin-calendar-dot span { overflow:hidden; text-overflow:ellipsis; }
    .admin-calendar-dot-event { color:var(--os-info, #1d4ed8); background:var(--os-info-soft, #eff6ff); }
    .admin-calendar-dot-allowance { color:var(--os-warning-ink, #a16207); background:var(--os-warning-soft, #fffbeb); }
    .admin-calendar-dot-announcement { color:var(--os-info, #7e22ce); background:var(--os-info-soft, #faf5ff); }
    .admin-calendar-more { color:var(--os-text-2, #64748b); font-size:.78rem; margin-top:2px; }
    .admin-calendar-today-table { border-top:1px solid var(--card-border, var(--os-border-strong, #cbd5e1)); }
    .admin-calendar-table-title { padding:10px 14px; color:var(--text-dark, var(--os-text, #0f172a)); font-size:.8rem; font-weight:800; background:var(--os-ivory-2, #f8fafc); }
    .admin-calendar-row { display:grid; grid-template-columns:110px minmax(130px, .7fr) minmax(160px, 1.3fr); gap:10px; align-items:center; padding:9px 14px; border-top:1px solid #eef2f5; font-size:.78rem; }
    .admin-calendar-type { display:inline-flex; align-items:center; gap:5px; width:max-content; padding:3px 6px; border-radius:3px; font-size:.78rem; font-weight:800; }
    .admin-calendar-type-event { color:var(--os-info, #1d4ed8); background:var(--os-info-soft, #eff6ff); }.admin-calendar-type-allowance { color:var(--os-warning-ink, #a16207); background:var(--os-warning-soft, #fffbeb); }.admin-calendar-type-announcement { color:var(--os-info, #7e22ce); background:var(--os-info-soft, #faf5ff); }
    .admin-calendar-detail { color:var(--os-text-2, #64748b); overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
    .admin-calendar-empty { padding:16px 14px; color:var(--os-text-2, #64748b); font-size:.78rem; }
    @media (max-width:700px) { .admin-calendar-header { align-items:flex-start; flex-direction:column; }.admin-calendar-day { min-height:62px; padding:4px; }.admin-calendar-dot { font-size:.78rem; }.admin-calendar-dot span { display:none; }.admin-calendar-row { grid-template-columns:90px 1fr; }.admin-calendar-detail { grid-column:2; } }
</style>
