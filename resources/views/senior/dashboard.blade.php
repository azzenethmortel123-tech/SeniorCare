@extends('layouts.senior')

@section('title', __('Home'))
@section('page_title', __('Home'))
@section('page_subtitle', __('Senior Citizen Portal'))

@section('content')
    @php
        $sex = strtolower((string) ($senior->gender ?? ''));
        $honorific = in_array($sex, ['female', 'babae'], true) ? 'Lola ' : (in_array($sex, ['male', 'lalaki'], true) ? 'Lolo ' : '');
        $isActive = ($senior->status ?? null) === 'Approved' && (int) ($senior->active ?? 1) === 1;
        $stageOf = function ($application) {
            $step = (string) ($application->step_status ?? 'Pending');

            return match (true) {
                $step === 'Claimed' => 3,
                in_array($step, ['Ready for Pickup', 'Approved', 'Verified'], true) => 2,
                default => 1,
            };
        };
        $stages = [__('Submitted'), __('Under review'), __('Approved'), __('Released')];
    @endphp

    <section class="sh-hello">
        <span class="sh-kicker">{{ __('Magandang araw po') }}</span>
        <h1>{{ __('Kumusta po') }}, {{ $honorific }}{{ $senior->first_name ?? $full_name }}!</h1>
    </section>

    {{-- The senior's OSCA ID card. --}}
    <section class="sh-id" aria-label="{{ __('My OSCA ID') }}">
        <div class="sh-id-photo">@include('partials.senior_avatar', ['seniorId' => $senior->id, 'name' => $full_name, 'size' => 112])</div>
        <div class="sh-id-body">
            <span class="sh-id-kicker">OSCA BANSUD · SENIOR CITIZEN ID</span>
            <strong class="sh-id-name">{{ $full_name }}</strong>
            <span class="sh-id-meta">
                <span>OSCA ID: <b>{{ ($senior->osca_id_no ?? null) ?: __('None yet') }}</b></span>
                <span>Barangay: <b>{{ $barangay_name }}</b></span>
            </span>
            @if(!empty($progress['id']['message']) && ($progress['id']['current'] ?? 4) < 4)
                <span class="sh-id-note"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __($progress['id']['message']) }}</span>
            @endif
        </div>
        <span class="sh-id-status {{ $isActive ? '' : 'is-wait' }}">{{ $isActive ? __('Active') : __($senior->status ?? 'Pending') }}</span>
    </section>

    @include('senior.partials.philhealth_advice')

    <nav class="sh-actions" aria-label="{{ __('Quick Access') }}">
        <a href="{{ route('senior.services') }}" class="sh-action is-gold">
            <span class="sh-action-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span>
            <strong>{{ __('Humingi ng tulong') }}</strong>
        </a>
        <a href="{{ route('senior.my_applications') }}" class="sh-action">
            <span class="sh-action-icon"><i class="bi bi-list-ul" aria-hidden="true"></i></span>
            <strong>{{ __('Status ng request') }}</strong>
        </a>
        <a href="{{ route('senior.health_profile') }}" class="sh-action">
            <span class="sh-action-icon"><i class="bi bi-activity" aria-hidden="true"></i></span>
            <strong>{{ __('Health record') }}</strong>
        </a>
        <button type="button" class="sh-action" data-open-assistant>
            <span class="sh-action-icon"><i class="bi bi-chat" aria-hidden="true"></i></span>
            <strong>{{ __('Magtanong sa chatbot') }}</strong>
        </button>
    </nav>

    <div class="sh-grid">
        <section class="sh-card">
            <div class="sh-card-head">
                <h2>{{ __('Aking mga request') }}</h2>
                <a href="{{ route('senior.my_applications') }}" class="sh-link">{{ __('View all') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            @forelse($progress['applications'] ?? [] as $application)
                @php $stage = $stageOf($application); @endphp
                <div class="sh-request">
                    <div class="sh-request-top">
                        <div>
                            <strong>{{ $application->service_name }}</strong>
                            <span>{{ __('Ipinasa noong') }} {{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->format('M d, Y') }}</span>
                        </div>
                        @include('senior.partials.status_badge', ['status' => \App\Services\SeniorApplicationProgress::for($application, [])['label'], 'label' => null])
                    </div>
                    <ol class="sh-steps" aria-label="{{ __('Progress') }}">
                        @foreach($stages as $index => $label)
                            <li class="{{ $index <= $stage ? 'is-done' : '' }}"><span></span>{{ $label }}</li>
                        @endforeach
                    </ol>
                </div>
            @empty
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-inbox', 'title' => __('You have no active applications.'), 'actionUrl' => route('senior.services'), 'actionLabel' => __('Apply for a Service')])
            @endforelse
        </section>

        <div class="sh-side">
            <section class="sh-next">
                @if($nextSchedule)
                    @php $nextDate = \Carbon\Carbon::parse($nextSchedule['date']); @endphp
                    <span class="sh-date"><small>{{ strtoupper($nextDate->format('M')) }}</small>{{ $nextDate->format('d') }}</span>
                    <span class="sh-next-body">
                        <span class="sh-kicker">{{ __('Susunod na schedule') }}</span>
                        <strong>{{ $nextDate->format('l') }}{{ $nextSchedule['time'] ? ', ' . $nextSchedule['time'] : '' }}</strong>
                        <span>{{ $nextSchedule['title'] }}@if($nextSchedule['detail']) · {{ \Illuminate\Support\Str::limit($nextSchedule['detail'], 60) }}@endif</span>
                    </span>
                @else
                    <span class="sh-date is-empty"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                    <span class="sh-next-body">
                        <span class="sh-kicker">{{ __('Susunod na schedule') }}</span>
                        <strong>{{ __('Wala pang schedule') }}</strong>
                        <span>{{ __('Makikita rito ang susunod na event, payout o interview mo.') }}</span>
                    </span>
                @endif
            </section>

            <section class="sh-card">
                <div class="sh-card-head">
                    <h2>{{ __('Balita mula sa OSCA') }}</h2>
                    <a href="{{ route('senior.announcements') }}" class="sh-link">{{ __('View all') }}</a>
                </div>
                @forelse($latestAnnouncements as $notice)
                    <article class="sh-news">
                        <span class="sh-news-date">{{ \Carbon\Carbon::parse($notice->date)->format('M d, Y') }}</span>
                        <strong>{{ $notice->title ?: $notice->purpose }}</strong>
                        @if(!empty($notice->purpose) && $notice->purpose !== $notice->title)<span>{{ \Illuminate\Support\Str::limit($notice->purpose, 110) }}</span>@endif
                    </article>
                @empty
                    <p class="sh-muted mb-0">{{ __('There are no new announcements for your barangay right now.') }}</p>
                @endforelse
            </section>
        </div>
    </div>

    <section class="sh-card">
        <div class="sh-card-head"><h2>{{ __('Mga natanggap na tulong') }}</h2></div>
        @if($receivedAid->isNotEmpty())
            <div class="table-responsive">
                <table class="sh-table">
                    <thead><tr><th>{{ __('Uri ng tulong') }}</th><th>{{ __('Petsa') }}</th><th>{{ __('Tala') }}</th></tr></thead>
                    <tbody>
                        @foreach($receivedAid as $aid)
                            <tr>
                                <td class="fw-semibold">{{ $aid['type'] }}</td>
                                <td>{{ $aid['date'] ? \Carbon\Carbon::parse($aid['date'])->format('M d, Y') : '—' }}</td>
                                <td>{{ $aid['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="sh-muted mb-0">{{ __('Wala pang naitalang natanggap na tulong.') }}</p>
        @endif
    </section>

    @include('partials.calendar', ['calendarFor' => 'senior'])

    <style>
        .sh-kicker { display: block; color: #7a5c1c; font-size: 12px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; }
        .sh-hello { margin-bottom: 22px; }
        .sh-hello h1 { margin: 6px 0 0; color: #183324; font-size: clamp(1.8rem, 1.3rem + 1.8vw, 2.6rem); line-height: 1.15; }
        .sh-id { display: flex; flex-wrap: wrap; gap: 22px; align-items: center; margin-bottom: 18px; padding: 26px 28px; border-radius: 26px; background: #183324; color: #f7f1e3; }
        .sh-id-photo .osca-avatar { border: 3px solid #c9a24a; border-radius: 18px !important; background: #f3e7c6; color: #183324; object-fit: cover; }
        .sh-id-body { display: flex; flex: 1 1 280px; flex-direction: column; gap: 6px; min-width: 0; }
        .sh-id-kicker { color: #c9a24a; font-size: 12px; font-weight: 600; letter-spacing: 3px; }
        .sh-id-name { font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: clamp(1.5rem, 1.1rem + 1.2vw, 2.1rem); font-weight: 700; line-height: 1.15; }
        .sh-id-meta { display: flex; flex-wrap: wrap; gap: 6px 26px; color: #e9e1cc; font-size: 16px; }
        .sh-id-meta b { color: #c9a24a; font-weight: 600; }
        .sh-id-note { color: #d9d2be; font-size: 14px; }
        .sh-id-status { margin-left: auto; padding: 8px 18px; border-radius: 999px; background: #e7f0e2; color: #1f4d33; font-weight: 600; }
        .sh-id-status.is-wait { background: #f3e7c6; color: #7a5c1c; }
        .sh-actions { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 18px 0; }
        .sh-action { display: flex; min-height: 170px; flex-direction: column; justify-content: space-between; gap: 18px; padding: 24px; border: 1px solid #e8dec4; border-radius: 22px; background: #fffdf7; color: #183324; font: inherit; text-align: left; text-decoration: none; transition: transform .15s, box-shadow .15s; }
        .sh-action:hover { color: #183324; box-shadow: 0 16px 30px -22px rgba(24, 51, 36, .6); transform: translateY(-2px); }
        .sh-action strong { font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.4rem; font-weight: 700; line-height: 1.2; }
        .sh-action-icon { display: grid; width: 52px; height: 52px; place-items: center; border-radius: 14px; background: #efe6d0; font-size: 1.35rem; }
        .sh-action.is-gold { border-color: #c9a24a; background: #c9a24a; }
        .sh-action.is-gold .sh-action-icon { background: #fffdf7; }
        .sh-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; align-items: start; }
        .sh-side { display: flex; flex-direction: column; gap: 18px; }
        .sh-card { margin-bottom: 18px; padding: 26px 28px; border: 1px solid #e8dec4; border-radius: 24px; background: #fffdf7; }
        .sh-side .sh-card { margin-bottom: 0; }
        .sh-card-head { display: flex; gap: 12px; align-items: baseline; justify-content: space-between; margin-bottom: 14px; }
        .sh-card-head h2 { margin: 0; color: #183324; font-size: clamp(1.3rem, 1.1rem + .6vw, 1.65rem); }
        .sh-link { color: #7a5c1c; font-weight: 600; text-decoration: underline; text-underline-offset: 4px; white-space: nowrap; }
        .sh-request { padding: 16px 0; border-bottom: 1px solid #efe6d0; }
        .sh-request:last-child { border-bottom: 0; }
        .sh-request-top { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; }
        .sh-request-top strong { display: block; color: #1e2b22; font-size: 1.1rem; }
        .sh-request-top span { color: #55604f; font-size: .92rem; }
        .sh-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 0; padding: 0; list-style: none; color: #55604f; font-size: .85rem; }
        .sh-steps span { display: block; height: 8px; margin-bottom: 8px; border-radius: 999px; background: #efe6d0; }
        .sh-steps .is-done span { background: #1f4d33; }
        .sh-steps .is-done { color: #1e2b22; }
        .sh-next { display: flex; gap: 16px; align-items: center; padding: 22px; border: 1px solid #e2d6b8; border-radius: 24px; background: #efe6d0; }
        .sh-date { display: grid; flex: none; width: 78px; height: 86px; place-content: center; border-radius: 16px; background: #183324; color: #f7f1e3; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 2.2rem; line-height: 1; text-align: center; }
        .sh-date small { color: #c9a24a; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: .72rem; letter-spacing: 2px; }
        .sh-date.is-empty { color: #c9a24a; font-size: 1.8rem; }
        .sh-next-body { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .sh-next-body strong { color: #183324; font-size: 1.1rem; }
        .sh-next-body > span:last-child { color: #55604f; font-size: .92rem; }
        .sh-news { display: flex; flex-direction: column; gap: 4px; padding: 12px 0; border-bottom: 1px solid #efe6d0; }
        .sh-news:last-child { border-bottom: 0; }
        .sh-news-date { color: #7a5c1c; font-size: .82rem; font-weight: 600; }
        .sh-news strong { color: #1e2b22; }
        .sh-news span:not(.sh-news-date) { color: #55604f; font-size: .92rem; }
        .sh-muted { color: #55604f; }
        .sh-table { width: 100%; border-collapse: collapse; font-size: 1rem; }
        .sh-table th { padding: 10px 14px; border-bottom: 1px solid #e8dec4; color: #55604f; font-size: .85rem; font-weight: 600; text-align: left; }
        .sh-table td { padding: 14px; border-bottom: 1px solid #efe6d0; }
        @media (max-width: 991.98px) {
            .sh-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sh-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            /* Phone: a compact ID card (photo beside the name) and short action buttons in two rows. */
            .sh-hello { margin-bottom: 12px; }
            .sh-hello h1 { font-size: 1.5rem; }
            .sh-kicker { font-size: 11px; letter-spacing: 2px; }
            .sh-id { position: relative; flex-wrap: nowrap; gap: 14px; align-items: center; margin-bottom: 12px; padding: 16px; border-radius: 16px; }
            .sh-id-photo .osca-avatar { width: 68px !important; height: 68px !important; font-size: 1.3rem !important; border-radius: 14px !important; }
            .sh-id-kicker { padding-right: 62px; font-size: 10px; letter-spacing: 1.5px; }
            .sh-grid, .sh-side { gap: 12px; }
            .sh-id-name { font-size: 1.2rem; }
            .sh-id-meta { flex-direction: column; gap: 2px; font-size: .9rem; }
            .sh-id-note { font-size: .82rem; }
            .sh-id-status { position: absolute; top: 12px; right: 12px; margin: 0; padding: 3px 10px; font-size: .78rem; }
            .sh-actions { gap: 10px; margin: 12px 0; }
            .sh-action { min-height: 0; flex-direction: row; justify-content: flex-start; align-items: center; gap: 10px; padding: 12px; border-radius: 14px; }
            .sh-action strong { font-size: .98rem; line-height: 1.2; }
            .sh-action-icon { width: 38px; height: 38px; flex: none; border-radius: 10px; font-size: 1.05rem; }
            .sh-card { padding: 16px 14px; border-radius: 14px; }
            .sh-next { padding: 14px; border-radius: 14px; gap: 12px; }
            .sh-date { width: 58px; height: 64px; font-size: 1.6rem; border-radius: 12px; }
            .sh-steps { font-size: .74rem; }
        }
    </style>
    <script>
        document.querySelectorAll('[data-open-assistant]').forEach((button) => button.addEventListener('click', () => document.getElementById('seniorAssistantToggle')?.click()));
    </script>
@endsection
