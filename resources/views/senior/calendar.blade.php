@extends('layouts.senior')

@section('title', __('My Calendar'))
@section('page_title', __('My Calendar'))
@section('page_subtitle', __('Payouts, events, pickups and deadlines in one place'))
@section('page_actions')
    <a href="{{ route('senior.calendar.ics') }}" class="sc-btn outline small"><i class="bi bi-calendar-plus"></i> {{ __('Add to my phone calendar') }}</a>
@endsection

@php
    $kinds = \App\Services\SeniorCalendar::KINDS;
    $isTl = app()->getLocale() === 'tl';
    $monthName = $isTl ? ucfirst($month->copy()->locale('tl')->translatedFormat('F Y')) : $month->format('F Y');
    $weekdays = $isTl ? ['Lin', 'Lun', 'Mar', 'Miy', 'Huw', 'Biy', 'Sab'] : ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    $dayTitle = fn ($date) => $isTl ? ucfirst(\Illuminate\Support\Carbon::parse($date)->locale('tl')->translatedFormat('l, F j')) : \Illuminate\Support\Carbon::parse($date)->format('l, F j');
@endphp

@section('content')
    <style>
        .sc-cal-nav { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
        .sc-cal-nav h2 { margin: 0; font-size: 1.35rem; color: var(--sc-ink); }
        .sc-cal-nav a { display: inline-grid; width: 48px; height: 48px; place-items: center; border: 2px solid var(--sc-green); border-radius: 12px; color: var(--sc-green); font-size: 1.3rem; text-decoration: none; }
        .sc-cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; }
        .sc-cal-grid .wd { padding: 4px 0; color: var(--sc-muted); font-size: .8rem; font-weight: 700; text-align: center; text-transform: uppercase; }
        .sc-cal-day { position: relative; min-height: 84px; padding: 6px; border: 1px solid var(--sc-line); border-radius: 8px; background: #fff; color: var(--sc-ink); text-decoration: none; }
        .sc-cal-day.is-out { background: transparent; border-color: transparent; color: #b5b0a2; }
        .sc-cal-day.is-today { border: 2px solid var(--sc-gold, #c9a24a); background: #fffbf0; }
        .sc-cal-day .num { font-weight: 700; }
        .sc-cal-day .chip { display: -webkit-box; margin-top: 3px; padding: 1px 5px; overflow: hidden; border-radius: 4px; font-size: .72rem; font-weight: 600; line-height: 1.3; overflow-wrap: anywhere; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .sc-cal-day a.chip, a.sc-cal-day { cursor: pointer; }
        .k-payout { background: var(--sc-green-soft); color: var(--sc-green); }
        .k-event { background: var(--sc-teal-soft); color: var(--sc-teal); }
        .k-pickup { background: #ede7f6; color: #4a2f86; }
        .k-deadline { background: #fdecec; color: #9b1c1c; }
        .k-birthday { background: var(--sc-gold-soft); color: var(--sc-gold-dark); }
        .sc-cal-dots { display: none; }
        .sc-cal-legend { display: flex; flex-wrap: wrap; gap: 8px 14px; margin-top: 12px; font-size: .9rem; color: var(--sc-muted); }
        .sc-cal-legend span { display: inline-flex; gap: 6px; align-items: center; }
        .sc-cal-legend i { display: inline-grid; width: 26px; height: 26px; place-items: center; border-radius: 6px; font-size: .9rem; }
        .sc-agenda { margin: 0; padding: 0; list-style: none; }
        .sc-agenda > li { padding: 12px 0; border-bottom: 1px solid var(--os-forest-soft); scroll-margin-top: 90px; }
        .sc-agenda > li:last-child { border-bottom: 0; }
        .sc-agenda h3 { margin: 0 0 8px; font-size: 1.05rem; color: var(--sc-ink); }
        .sc-agenda-item { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 8px; color: inherit; text-decoration: none; }
        .sc-agenda-item > i { display: grid; flex: 0 0 44px; height: 44px; place-items: center; border-radius: 10px; font-size: 1.2rem; }
        .sc-agenda-item strong { display: block; color: var(--sc-ink); overflow-wrap: anywhere; }
        .sc-agenda-item span { display: block; color: var(--sc-muted); font-size: .92rem; }
        .sc-agenda-item .ans { display: inline-block; margin-top: 2px; padding: 1px 8px; border-radius: 999px; background: var(--sc-green-soft); color: var(--sc-green); font-size: .8rem; font-weight: 700; }
        .sc-agenda-item .ans.no { background: #f3f5f7; color: #64748b; }
        .sc-cal-layout { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 16px; align-items: start; }
        @media (max-width: 991.98px) { .sc-cal-layout { grid-template-columns: 1fr; } }
        @media (max-width: 700px) {
            .sc-cal-day { min-height: 54px; padding: 4px; text-align: center; }
            .sc-cal-day .chip { display: none; }
            .sc-cal-dots { display: flex; flex-wrap: wrap; justify-content: center; gap: 3px; margin-top: 4px; }
            .sc-cal-dots b { width: 9px; height: 9px; border-radius: 50%; }
            .sc-cal-dots .k-payout { background: var(--sc-green); }
            .sc-cal-dots .k-event { background: var(--sc-teal); }
            .sc-cal-dots .k-pickup { background: #6a4bb0; }
            .sc-cal-dots .k-deadline { background: #c62828; }
            .sc-cal-dots .k-birthday { background: var(--sc-gold, #c9a24a); }
        }
    </style>

    <div class="sc-cal-layout">
        <section class="sc-card">
            <div class="sc-cal-nav">
                <a href="{{ route('senior.calendar', ['month' => $prev]) }}" aria-label="{{ __('Previous month') }}"><i class="bi bi-chevron-left"></i></a>
                <h2>{{ $monthName }}</h2>
                <a href="{{ route('senior.calendar', ['month' => $next]) }}" aria-label="{{ __('Next month') }}"><i class="bi bi-chevron-right"></i></a>
            </div>
            <div class="sc-cal-grid" role="grid" aria-label="{{ $monthName }}">
                @foreach($weekdays as $wd)<div class="wd" role="columnheader">{{ $wd }}</div>@endforeach
                @foreach($weeks as $week)
                    @foreach($week as $day)
                        @php
                            $classes = 'sc-cal-day' . ($day['in_month'] ? '' : ' is-out') . ($day['date']->isToday() ? ' is-today' : '');
                            $has = $day['in_month'] && $day['entries']->isNotEmpty();
                        @endphp
                        @if($has)
                            <a href="#day-{{ $day['date']->toDateString() }}" class="{{ $classes }}" role="gridcell"
                               aria-label="{{ $dayTitle($day['date']) }}: {{ $day['entries']->pluck('title')->implode('; ') }}">
                                <span class="num">{{ $day['date']->day }}</span>
                                @foreach($day['entries']->take(3) as $item)<span class="chip k-{{ $item['kind'] }}">{{ $item['title'] }}</span>@endforeach
                                @if($day['entries']->count() > 3)<span class="chip">+{{ $day['entries']->count() - 3 }}</span>@endif
                                <span class="sc-cal-dots" aria-hidden="true">@foreach($day['entries']->take(4) as $item)<b class="k-{{ $item['kind'] }}"></b>@endforeach</span>
                            </a>
                        @else
                            <div class="{{ $classes }}" role="gridcell" @if($day['date']->isToday()) aria-current="date" @endif><span class="num">{{ $day['date']->day }}</span></div>
                        @endif
                    @endforeach
                @endforeach
            </div>
            <div class="sc-cal-legend">
                @foreach($kinds as $kind => [$icon, $label])
                    <span><i class="bi {{ $icon }} k-{{ $kind }}" aria-hidden="true"></i>{{ __($label) }}</span>
                @endforeach
            </div>
        </section>

        <div>
            <section class="sc-card" data-sc-read>
                <div class="sc-card-head"><h2><i class="bi bi-list-check"></i> {{ __('This month') }}</h2></div>
                @if($monthEntries->isEmpty())
                    @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-calendar3', 'title' => __('Nothing scheduled this month.'), 'text' => __('New payouts, events and pickup days will show here.')])
                @else
                    <ul class="sc-agenda">
                        @foreach($monthEntries as $date => $items)
                            <li id="day-{{ $date }}">
                                <h3>{{ $dayTitle($date) }}@if(\Illuminate\Support\Carbon::parse($date)->isToday()) · {{ __('Today') }}@endif</h3>
                                @foreach($items as $item)
                                    @php $tag = $item['link'] ? 'a' : 'div'; @endphp
                                    <{{ $tag }} class="sc-agenda-item" @if($item['link']) href="{{ $item['link'] }}" @endif>
                                        <i class="bi {{ $kinds[$item['kind']][0] }} k-{{ $item['kind'] }}" aria-hidden="true"></i>
                                        <div>
                                            <strong>{{ $item['title'] }}</strong>
                                            @if($item['time'] || $item['where'])<span>{{ collect([$item['time'], $item['where']])->filter()->implode(' · ') }}</span>@endif
                                            @if($item['answer'] === 'going')<span class="ans">{{ __('You will attend') }}</span>@elseif($item['answer'] === 'not_going')<span class="ans no">{{ __('You cannot attend') }}</span>@endif
                                        </div>
                                    </{{ $tag }}>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if($upcoming->isNotEmpty())
                <section class="sc-card mt-3">
                    <div class="sc-card-head"><h2><i class="bi bi-clock-history"></i> {{ __('Coming up') }}</h2></div>
                    <ul class="sc-agenda">
                        @foreach($upcoming as $item)
                            <li>
                                <a class="sc-agenda-item" href="{{ route('senior.calendar', ['month' => substr($item['date'], 0, 7)]) }}#day-{{ $item['date'] }}">
                                    <i class="bi {{ $kinds[$item['kind']][0] }} k-{{ $item['kind'] }}" aria-hidden="true"></i>
                                    <div><strong>{{ $item['title'] }}</strong><span>{{ $dayTitle($item['date']) }}</span></div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="sc-help mt-3">{{ __('"Add to my phone calendar" downloads the next 6 months. Open the file to save the dates in your phone; download it again when there are new dates.') }}</p>
        </div>
    </div>
@endsection
