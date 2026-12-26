{{--
    Centralized calendar (App\Services\CalendarFeed): everything with a date, for this viewer only.
    Params: $calendarFor = 'senior' (uses session senior) or 'admin' (default, uses session role/barangay).
    Month from ?cal=YYYY-MM. Filter chips hide or show each kind; tap a day to see its items.
--}}
@php
    $calIsSenior = ($calendarFor ?? 'admin') === 'senior';
    $calMonth = \App\Services\CalendarFeed::month(request('cal'));
    $calStart = $calMonth->copy()->startOfMonth();
    $calEnd = $calMonth->copy()->endOfMonth();
    $calItems = collect();
    if ($calIsSenior) {
        $calSenior = session('senior_id') ? \Illuminate\Support\Facades\DB::table('seniors')->where('id', session('senior_id'))->first() : null;
        $calItems = $calSenior ? \App\Services\CalendarFeed::forSenior($calSenior, $calStart, $calEnd) : collect();
    } else {
        $calRole = (string) session('role');
        $calBarangay = $calRole === 'barangay_admin'
            ? (int) \Illuminate\Support\Facades\DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id')
            : null;
        $calItems = \App\Services\CalendarFeed::forAdmin($calRole, $calBarangay, $calStart, $calEnd);
    }
    $calByDay = $calItems->groupBy('date');
    $calTypes = \App\Services\CalendarFeed::TYPES;
    $calPresent = $calItems->pluck('type')->unique()->values()->all();
    $calLabel = fn ($en, $tl) => $calIsSenior && app()->getLocale() === 'tl' ? $tl : $en;
    $calTypeTl = ['event' => 'Mga event', 'announcement' => 'Mga anunsyo', 'release' => 'Release at payout', 'interview' => 'Interview', 'meeting' => 'Pulong at paunawa', 'report' => 'Deadline ng report', 'birthday' => 'Kaarawan'];
    // Same page, other month (a path, so it works on any host name).
    $calLink = fn (\Carbon\Carbon $month) => '/' . ltrim(request()->path(), '/') . '?' . http_build_query(array_merge(request()->query(), ['cal' => $month->format('Y-m')])) . '#oscaCalendar';
    $calFirstDow = $calStart->dayOfWeek; // 0 = Sunday
    $calToday = today()->toDateString();
    $calSelected = $calByDay->has($calToday) && $calMonth->isSameMonth(today()) ? $calToday : ($calByDay->keys()->filter(fn ($d) => $d >= $calToday)->first() ?? $calByDay->keys()->first());
@endphp
<section class="ocal" id="oscaCalendar" aria-label="Calendar">
    <div class="ocal-head">
        <div>
            <h2><i class="bi bi-calendar3"></i> Calendar</h2>
            <small>{{ $calIsSenior ? $calLabel('Events, notices and your schedules', 'Mga event, paunawa at iyong mga schedule') : 'Everything with a date, for you and your barangay' }}</small>
        </div>
        <div class="ocal-nav">
            <a href="{{ $calLink($calMonth->copy()->subMonth()) }}" class="ocal-btn" aria-label="{{ $calLabel('Previous month', 'Nakaraang buwan') }}" data-no-loader><i class="bi bi-chevron-left"></i></a>
            <strong>{{ $calMonth->translatedFormat('F Y') }}</strong>
            <a href="{{ $calLink($calMonth->copy()->addMonth()) }}" class="ocal-btn" aria-label="{{ $calLabel('Next month', 'Susunod na buwan') }}" data-no-loader><i class="bi bi-chevron-right"></i></a>
            @unless($calMonth->isSameMonth(today()))
                <a href="{{ $calLink(today()->startOfMonth()) }}" class="ocal-btn ocal-today" data-no-loader>{{ $calLabel('Today', 'Ngayon') }}</a>
            @endunless
        </div>
    </div>

    @if($calPresent)
        <div class="ocal-filters" role="group" aria-label="{{ $calLabel('Show', 'Ipakita') }}">
            @foreach($calTypes as $type => [$label, $color, $icon])
                @if(in_array($type, $calPresent, true))
                    <button type="button" class="ocal-chip is-on" data-ocal-filter="{{ $type }}" aria-pressed="true" style="--c: {{ $color }}">
                        <i class="bi {{ $icon }}"></i> {{ $calIsSenior && app()->getLocale() === 'tl' ? $calTypeTl[$type] : $label }}
                    </button>
                @endif
            @endforeach
        </div>
    @endif

    <div class="ocal-grid" role="grid">
        @foreach(($calIsSenior && app()->getLocale() === 'tl') ? ['Lin', 'Lun', 'Mar', 'Miy', 'Huw', 'Biy', 'Sab'] : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dow)
            <div class="ocal-dow" role="columnheader">{{ $dow }}</div>
        @endforeach
        @for($blank = 0; $blank < $calFirstDow; $blank++)<div class="ocal-day is-blank" aria-hidden="true"></div>@endfor
        @for($d = 1; $d <= $calMonth->daysInMonth; $d++)
            @php
                $calDate = $calMonth->copy()->day($d)->toDateString();
                $calDayItems = $calByDay->get($calDate, collect());
            @endphp
            <button type="button" class="ocal-day {{ $calDate === $calToday ? 'is-today' : '' }} {{ $calDate === $calSelected ? 'is-selected' : '' }} {{ $calDayItems->isEmpty() ? 'is-empty' : '' }}"
                    data-ocal-day="{{ $calDate }}" role="gridcell" aria-label="{{ \Carbon\Carbon::parse($calDate)->translatedFormat('F j') }}: {{ $calDayItems->count() }}">
                <span class="ocal-num">{{ $d }}</span>
                <span class="ocal-pills">
                    @foreach($calDayItems->take(3) as $item)
                        <span class="ocal-pill" data-type="{{ $item['type'] }}" style="--c: {{ $calTypes[$item['type']][1] }}">{{ \Illuminate\Support\Str::limit($item['title'], 22) }}</span>
                    @endforeach
                    @if($calDayItems->count() > 3)<span class="ocal-more">+{{ $calDayItems->count() - 3 }}</span>@endif
                </span>
                <span class="ocal-dots">@foreach($calDayItems->pluck('type')->unique() as $type)<i data-type="{{ $type }}" style="--c: {{ $calTypes[$type][1] }}"></i>@endforeach</span>
            </button>
        @endfor
    </div>

    {{-- Details of the chosen day (and the next items of the month when it has none). --}}
    <div class="ocal-details" aria-live="polite">
        @foreach($calByDay as $date => $dayItems)
            <div class="ocal-list" data-ocal-list="{{ $date }}" @if($date !== $calSelected) hidden @endif>
                <h3>{{ \Carbon\Carbon::parse($date)->translatedFormat('l, F j, Y') }}</h3>
                @foreach($dayItems as $item)
                    <div class="ocal-entry" data-type="{{ $item['type'] }}" style="--c: {{ $calTypes[$item['type']][1] }}">
                        <i class="bi {{ $calTypes[$item['type']][2] }}"></i>
                        <div>
                            <strong>{{ $item['title'] }}</strong>
                            @if($item['time'] || $item['detail'])<small>{{ trim(($item['time'] ? $item['time'] . ' · ' : '') . ($item['detail'] ?? ''), ' ·') }}</small>@endif
                        </div>
                        @if(!$calIsSenior && $item['audience'])<span class="ocal-aud">{{ $item['audience'] }}</span>@endif
                    </div>
                @endforeach
            </div>
        @endforeach
        <p class="ocal-none" data-ocal-none @if($calSelected) hidden @endif>{{ $calLabel('Nothing scheduled on this day.', 'Walang naka-schedule sa araw na ito.') }}</p>
    </div>
</section>

@once
<style>
    .ocal { margin: 16px 0; padding: 16px; border: 1px solid #dfe8e1; border-radius: 14px; background: #fff; box-shadow: 0 2px 10px rgba(18, 48, 21, .05); }
    .ocal-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .ocal-head h2 { margin: 0; color: var(--os-forest, #17381a); font-size: 1.1rem; font-weight: 800; }
    .ocal-head h2 i { color: var(--os-forest-2, #225026); }
    .ocal-head small { color: var(--os-text-2, #6b7a6e); }
    .ocal-nav { display: flex; gap: 8px; align-items: center; }
    .ocal-nav strong { min-width: 130px; color: var(--os-forest, #17381a); text-align: center; }
    .ocal-btn { display: inline-grid; min-width: 36px; height: 36px; padding: 0 10px; place-items: center; border: 1px solid #cfe0d2; border-radius: 9px; background: #fff; color: var(--os-forest-2, #225026); font-weight: 700; text-decoration: none; }
    .ocal-btn:hover { background: #eef6ef; color: var(--os-forest, #17381a); }
    .ocal-filters { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
    .ocal-chip { display: inline-flex; gap: 6px; align-items: center; min-height: 32px; padding: 0 11px; border: 1px solid var(--c); border-radius: 999px; background: #fff; color: var(--c); font-size: .8rem; font-weight: 700; cursor: pointer; }
    .ocal-chip.is-on { background: var(--c); color: #fff; }
    .ocal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; }
    .ocal-dow { padding: 4px 0; color: var(--os-text-2, #6b7a6e); font-size: .78rem; font-weight: 800; text-align: center; text-transform: uppercase; }
    .ocal-day { display: flex; flex-direction: column; gap: 3px; min-height: 92px; padding: 6px; border: 1px solid #e6eee7; border-radius: 9px; background: #fff; color: var(--os-forest, #17381a); text-align: left; cursor: pointer; overflow: hidden; }
    .ocal-day:hover { border-color: #9fc2a4; }
    .ocal-day.is-blank { border: 0; background: transparent; cursor: default; }
    .ocal-day.is-empty { cursor: default; }
    .ocal-day.is-today { border-color: var(--os-amber, #c9a227); box-shadow: inset 0 0 0 1px var(--os-amber, #c9a227); }
    .ocal-day.is-selected { background: #f1f8f2; border-color: var(--os-forest-2, #225026); }
    .ocal-num { font-size: .82rem; font-weight: 800; }
    .ocal-pills { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .ocal-pill { overflow: hidden; padding: 1px 6px; border-radius: 5px; background: color-mix(in srgb, var(--c) 14%, #fff); color: var(--c); font-size: .78rem; font-weight: 700; white-space: nowrap; text-overflow: ellipsis; border-left: 3px solid var(--c); }
    .ocal-more { color: var(--os-text-2, #6b7a6e); font-size: .78rem; font-weight: 700; }
    .ocal-dots { display: none; gap: 3px; flex-wrap: wrap; }
    .ocal-dots i { width: 7px; height: 7px; border-radius: 50%; background: var(--c); }
    .ocal [data-type].is-hidden-type { display: none !important; }
    .ocal-details { margin-top: 12px; }
    .ocal-list h3 { margin: 0 0 8px; color: var(--os-forest-2, #225026); font-size: .95rem; font-weight: 800; }
    .ocal-entry { display: flex; gap: 10px; align-items: flex-start; padding: 9px 11px; border: 1px solid #e6eee7; border-left: 4px solid var(--c); border-radius: 9px; }
    .ocal-entry + .ocal-entry { margin-top: 6px; }
    .ocal-entry > i { color: var(--c); font-size: 1.05rem; margin-top: 1px; }
    .ocal-entry > div { flex: 1 1 auto; min-width: 0; }
    .ocal-entry strong { display: block; color: var(--os-forest, #17381a); font-size: .9rem; }
    .ocal-entry small { display: block; color: #5c6f60; font-size: .8rem; }
    .ocal-aud { padding: 2px 8px; border-radius: 999px; background: var(--os-neutral-soft, #eef2f0); color: #3d4f43; font-size: .78rem; font-weight: 700; white-space: nowrap; }
    .ocal-none { margin: 0; color: var(--os-text-2, #6b7a6e); font-size: .88rem; }
    @media (max-width: 767px) {
        .ocal-day { min-height: 48px; align-items: center; }
        .ocal-pills { display: none; }
        .ocal-dots { display: flex; justify-content: center; }
        .ocal-nav strong { min-width: 0; }
    }
    @media print { .ocal { display: none; } }
</style>
<script>
(function () {
    document.querySelectorAll('.ocal').forEach(function (cal) {
        var hidden = {};
        try { hidden = JSON.parse(localStorage.getItem('ocalHidden') || '{}'); } catch (e) { hidden = {}; }
        function applyFilters() {
            cal.querySelectorAll('[data-ocal-filter]').forEach(function (chip) {
                var off = !!hidden[chip.dataset.ocalFilter];
                chip.classList.toggle('is-on', !off);
                chip.setAttribute('aria-pressed', String(!off));
            });
            cal.querySelectorAll('[data-type]').forEach(function (el) {
                el.classList.toggle('is-hidden-type', !!hidden[el.dataset.type]);
            });
        }
        cal.addEventListener('click', function (event) {
            var chip = event.target.closest('[data-ocal-filter]');
            if (chip) {
                hidden[chip.dataset.ocalFilter] = !hidden[chip.dataset.ocalFilter];
                try { localStorage.setItem('ocalHidden', JSON.stringify(hidden)); } catch (e) {}
                applyFilters();
                return;
            }
            var day = event.target.closest('[data-ocal-day]');
            if (!day || day.classList.contains('is-blank')) return;
            cal.querySelectorAll('.ocal-day.is-selected').forEach(function (d) { d.classList.remove('is-selected'); });
            day.classList.add('is-selected');
            var any = false;
            cal.querySelectorAll('[data-ocal-list]').forEach(function (list) {
                var show = list.dataset.ocalList === day.dataset.ocalDay;
                list.hidden = !show;
                any = any || show;
            });
            cal.querySelector('[data-ocal-none]').hidden = any;
        });
        applyFilters();
    });
})();
</script>
@endonce
