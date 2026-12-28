@extends('layouts.senior')

@section('title', __('Home'))
@section('page_title', __('Home'))
@section('page_subtitle', __('Senior Citizen Portal'))

@section('content')
    @php
        $sex = strtolower((string) ($senior->gender ?? ''));
        $honorific = in_array($sex, ['female', 'babae'], true) ? 'Lola ' : (in_array($sex, ['male', 'lalaki'], true) ? 'Lolo ' : '');
        $isActive = ($senior->status ?? null) === 'Approved' && (int) ($senior->active ?? 1) === 1;
        // The same four steps and names as My Applications (Pending, requirements, ready, claimed).
    @endphp

    <section class="sh-hello">
        <span class="sh-kicker">{{ __('Magandang araw po') }}</span>
        <h1>{{ __('Kumusta po') }}, {{ $honorific }}{{ $senior->first_name ?? $full_name }}!</h1>
    </section>

    @foreach(($rsvpToday ?? collect()) as $todayItem)
        <div class="sc-notice tone-green" role="status">
            <i class="bi bi-calendar-check-fill" aria-hidden="true"></i>
            <div>
                <strong class="d-block">{{ __('Today: :title', ['title' => $todayItem['title']]) }}@if($todayItem['where']) · {{ $todayItem['where'] }}@endif</strong>
                {{ $todayItem['kind'] === 'payout' ? __('You said you will come. Bring your OSCA ID.') : __('You said you will attend. See you there.') }}
            </div>
        </div>
    @endforeach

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
            <span class="sh-id-cta">@include('senior.partials.digital_id', ['senior' => $senior, 'buttonClass' => 'sc-btn small sh-id-btn'])</span>
        </div>
        <span class="sh-id-status {{ $isActive ? '' : 'is-wait' }}">{{ $isActive ? __('Active') : __($senior->status ?? 'Pending') }}</span>
    </section>

    @include('senior.partials.philhealth_advice')

    <nav class="sh-actions" aria-label="{{ __('Quick Access') }}">
        <a href="{{ route('senior.services') }}" class="sh-action is-gold">
            <span class="sh-action-icon"><i class="bi bi-plus-lg" aria-hidden="true"></i></span>
            <strong>{{ __('Apply for a Service') }}</strong>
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
                @php $appProgress = \App\Services\SeniorApplicationProgress::for($application, []); @endphp
                <div class="sh-request">
                    <div class="sh-request-top">
                        <div>
                            <strong>{{ $application->service_name }}</strong>
                            <span>{{ __('Ipinasa noong') }} {{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->translatedFormat('M j, Y') }}</span>
                        </div>
                        @include('senior.partials.status_badge', ['status' => $appProgress['label'], 'label' => null])
                    </div>
                    @unless($appProgress['rejected'])
                        <ol class="sh-steps" aria-label="{{ __('Progress') }}">
                            @foreach($appProgress['steps'] as $index => $stepName)
                                <li class="{{ $index <= $appProgress['index'] ? 'is-done' : '' }}"><span></span>{{ __($stepName) }}</li>
                            @endforeach
                        </ol>
                    @endunless
                </div>
            @empty
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-inbox', 'title' => __('You have no active applications.'), 'actionUrl' => route('senior.services'), 'actionLabel' => __('Apply for a Service')])
            @endforelse
        </section>

        <div class="sh-side">
            <section class="sh-next">
                @if($nextSchedule)
                    @php $nextDate = \Carbon\Carbon::parse($nextSchedule['date']); @endphp
                    <span class="sh-date"><small>{{ mb_strtoupper($nextDate->translatedFormat('M')) }}</small>{{ $nextDate->format('d') }}</span>
                    <span class="sh-next-body">
                        <span class="sh-kicker">{{ __('Susunod na schedule') }}</span>
                        <strong>{{ $nextDate->translatedFormat('l') }}{{ $nextSchedule['time'] ? ', ' . $nextSchedule['time'] : '' }}</strong>
                        <span>{{ $nextSchedule['title'] }}@if($nextSchedule['detail']) · {{ \Illuminate\Support\Str::limit($nextSchedule['detail'], 60) }}@endif</span>
                        @if($nextSchedule['type'] === 'event' && \App\Services\SeniorRsvp::ready())<a href="{{ route('senior.announcements') }}#events" class="sh-link">{{ __('Will you attend?') }} →</a>@endif
                        <a href="{{ route('senior.calendar') }}" class="sh-link">{{ __('Open my calendar') }} →</a>
                    </span>
                @else
                    <span class="sh-date is-empty"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                    <span class="sh-next-body">
                        <span class="sh-kicker">{{ __('Susunod na schedule') }}</span>
                        <strong>{{ __('Wala pang schedule') }}</strong>
                        <span>{{ __('Makikita rito ang susunod na event, payout o interview mo.') }}</span>
                        <a href="{{ route('senior.calendar') }}" class="sh-link">{{ __('Open my calendar') }} →</a>
                    </span>
                @endif
            </section>

            <section class="sh-card">
                <div class="sh-card-head">
                    <h2>{{ __('Balita mula sa OSCA') }}</h2>
                    <a href="{{ route('senior.announcements') }}" class="sh-link">{{ __('View all') }}</a>
                </div>
                @forelse($latestAnnouncements as $notice)
                    <article class="sh-news" data-sc-read>
                        <span class="sh-news-date">{{ \Carbon\Carbon::parse($notice->date)->translatedFormat('M j, Y') }}</span>
                        <strong>{{ $notice->title ?: $notice->purpose }}</strong>
                        @if(!empty($notice->purpose) && $notice->purpose !== $notice->title)<span>{{ \Illuminate\Support\Str::limit($notice->purpose, 110) }}</span>@endif
                    </article>
                @empty
                    <p class="sh-muted mb-0">{{ __('There are no new announcements for your barangay right now.') }}</p>
                @endforelse
            </section>
        </div>
    </div>

    @if(($pendingPayouts ?? collect())->isNotEmpty())
        <section class="sh-card" id="payouts" data-sc-read>
            <div class="sh-card-head"><h2>{{ __('Payouts you can claim') }}</h2><a href="{{ route('senior.my_pension') }}" class="sh-link">{{ __('View all') }}</a></div>
            @foreach($pendingPayouts as $payout)
                <div class="sh-payout">
                    <div>
                        <strong>{{ $payout['title'] }}</strong>
                        @if(!empty($payout['held']))
                            <span>₱{{ number_format($payout['amount'], 2) }} · {{ __('Held at the OSCA Office. Claim it there on any office day.') }}</span>
                        @else
                            <span>₱{{ number_format($payout['amount'], 2) }} · {{ $payout['follow_up'] ? __('Follow-up na pagkuha') : __('Release') }} {{ __('sa') }} {{ \Carbon\Carbon::parse($payout['date'])->translatedFormat('M j, Y') }}@if($payout['time']), {{ \Carbon\Carbon::parse($payout['time'])->format('g:i A') }}@endif @if($payout['venue']) · {{ $payout['venue'] }}@endif</span>
                        @endif
                    </div>
                    <a class="btn btn-outline-success btn-sm" href="{{ route('senior.allowances.authorization_form', $payout['id']) }}"><i class="bi bi-file-earmark-word" aria-hidden="true"></i> {{ __('Representative form') }}</a>
                </div>
                @if(isset(($rsvpPayoutDates ?? [])[$payout['id']]) && empty($payout['held']))
                    @include('senior.partials.rsvp', ['kind' => 'payout', 'refId' => $payout['id'], 'answer' => ($rsvpAnswers ?? [])['payout:' . $payout['id']] ?? null])
                @endif
            @endforeach
            <div class="sh-payout-help">
                <p class="mb-1"><strong>{{ __('Kung ikaw mismo ang kukuha:') }}</strong> {{ __('Pumunta sa iyong Barangay sa araw ng payout at dalhin ang iyong OSCA ID.') }}</p>
                <p class="mb-0"><strong>{{ __('Kung may kinatawan:') }}</strong> {{ __('I-download at i-print ang form, pirmahan o lagyan ng thumbmark, at ipadala sa kinatawan kasama ang iyong OSCA ID at ang valid ID niya. Hindi pa ito "nakuha" hangga\'t hindi aktwal na natatanggap ng kinatawan ang halaga.') }}</p>
            </div>
        </section>
    @endif

    <section class="sh-card">
        <div class="sh-card-head"><h2>{{ __('Mga natanggap na tulong') }}</h2><a href="{{ route('senior.benefits') }}" class="sh-link">{{ __('View all') }}</a></div>
        @if($receivedAid->isNotEmpty())
            <div class="table-responsive">
                <table class="sh-table sh-aid-table">
                    <thead><tr><th>{{ __('Uri ng tulong') }}</th><th>{{ __('Petsa') }}</th><th>{{ __('Tala') }}</th></tr></thead>
                    <tbody>
                        @foreach($receivedAid as $aid)
                            <tr>
                                <td class="fw-semibold">{{ $aid['type'] }}</td>
                                <td data-label="{{ __('Petsa') }}">{{ $aid['date'] ? \Carbon\Carbon::parse($aid['date'])->translatedFormat('M j, Y') : '—' }}</td>
                                <td data-label="{{ __('Tala') }}">{{ $aid['note'] }}</td>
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
        .sh-kicker { display: block; color: var(--os-gold, #7a5c1c); font-size: 12px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; }
        .sh-hello { margin-bottom: 22px; }
        .sh-payout { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid rgba(24, 51, 36, .1); }
        .sh-payout strong { display: block; color: var(--os-forest, #183324); }
        .sh-payout span { color: #4f5b52; font-size: .95rem; }
        .sh-payout .btn { min-height: 44px; display: inline-flex; align-items: center; gap: 6px; }
        .sh-payout-help { margin-top: 12px; padding: 12px 14px; border-radius: 10px; background: #f4f8f1; font-size: .95rem; }
        .sh-hello h1 { margin: 6px 0 0; color: var(--os-forest, #183324); font-size: clamp(1.8rem, 1.3rem + 1.8vw, 2.6rem); line-height: 1.15; }
        .sh-id { display: flex; flex-wrap: wrap; gap: 22px; align-items: center; margin-bottom: 18px; padding: 26px 28px; border-radius: 26px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); }
        .sh-id-photo .osca-avatar { border: 3px solid var(--os-amber, #c9a24a); border-radius: 18px !important; background: var(--os-gold-soft, #f3e7c6); color: var(--os-forest, #183324); object-fit: cover; }
        .sh-id-body { display: flex; flex: 1 1 280px; flex-direction: column; gap: 6px; min-width: 0; }
        .sh-id-kicker { color: var(--os-amber, #c9a24a); font-size: 12px; font-weight: 600; letter-spacing: 3px; }
        .sh-id-name { font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: clamp(1.5rem, 1.1rem + 1.2vw, 2.1rem); font-weight: 700; line-height: 1.15; }
        .sh-id-meta { display: flex; flex-wrap: wrap; gap: 6px 26px; color: #EAE3D2; font-size: 16px; }
        .sh-id-meta b { color: var(--os-amber, #c9a24a); font-weight: 600; }
        .sh-id-note { color: #E2DCCB; font-size: 14px; }
        .sh-id-cta { margin-top: 6px; }
        .sh-id .sh-id-btn { background: var(--os-amber, #D49A3A); border-color: var(--os-amber, #D49A3A); color: var(--os-forest, #123B2A); font-weight: 700; }
        .sh-id .sh-id-btn:hover, .sh-id .sh-id-btn:focus-visible { background: #e3ad50; color: var(--os-forest, #123B2A); outline: 3px solid #fff; outline-offset: 2px; }
        .sh-id-status { margin-left: auto; padding: 8px 18px; border-radius: 999px; background: var(--os-success-soft, #E5F1E9); color: var(--os-success-ink, #1D5C36); font-weight: 600; }
        .sh-id-status.is-wait { background: var(--os-gold-soft, #f3e7c6); color: var(--os-gold, #7a5c1c); }
        .sh-actions { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 18px 0; }
        .sh-action { display: flex; min-height: 170px; flex-direction: column; justify-content: space-between; gap: 18px; padding: 24px; border: 1px solid var(--os-beige, #e8dec4); border-radius: 22px; background: #fff; color: var(--os-forest, #183324); font: inherit; text-align: left; text-decoration: none; transition: transform .15s, box-shadow .15s; }
        .sh-action:hover { color: var(--os-forest, #183324); box-shadow: 0 16px 30px -22px rgba(18, 59, 42, .6); transform: translateY(-2px); }
        .sh-action strong { font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.4rem; font-weight: 700; line-height: 1.2; }
        .sh-action-icon { display: grid; width: 52px; height: 52px; place-items: center; border-radius: 14px; background: var(--os-beige, #EAE6DC); font-size: 1.35rem; }
        .sh-action.is-gold { border-color: var(--os-forest-2, #1B4A35); background: var(--os-forest-2, #1B4A35); color: #fff; }
        .sh-action.is-gold:hover { color: #fff; }
        .sh-action.is-gold .sh-action-icon { background: var(--os-amber, #D49A3A); color: var(--os-forest, #123B2A); }
        .sh-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; align-items: start; }
        .sh-side { display: flex; flex-direction: column; gap: 18px; }
        .sh-card { margin-bottom: 18px; padding: 26px 28px; border: 1px solid var(--os-beige, #e8dec4); border-radius: 24px; background: #fff; }
        .sh-side .sh-card { margin-bottom: 0; }
        .sh-card-head { display: flex; gap: 12px; align-items: baseline; justify-content: space-between; margin-bottom: 14px; }
        .sh-card-head h2 { margin: 0; color: var(--os-forest, #183324); font-size: clamp(1.3rem, 1.1rem + .6vw, 1.65rem); }
        .sh-link { color: var(--os-gold, #7a5c1c); font-weight: 600; text-decoration: underline; text-underline-offset: 4px; white-space: nowrap; }
        .sh-request { padding: 16px 0; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
        .sh-request:last-child { border-bottom: 0; }
        .sh-request-top { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; }
        .sh-request-top strong { display: block; color: var(--os-text, #1e2b22); font-size: 1.1rem; }
        .sh-request-top span { color: var(--os-text-2, #55604f); font-size: .92rem; }
        .sh-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 0; padding: 0; list-style: none; color: var(--os-text-2, #55604f); font-size: .85rem; }
        .sh-steps span { display: block; height: 8px; margin-bottom: 8px; border-radius: 999px; background: var(--os-beige, #EAE6DC); }
        .sh-steps .is-done span { background: var(--os-forest-2, #1f4d33); }
        .sh-steps .is-done { color: var(--os-text, #1e2b22); }
        .sh-next { display: flex; gap: 16px; align-items: center; padding: 22px; border: 1px solid #e2d6b8; border-radius: 24px; background: var(--os-beige, #EAE6DC); }
        .sh-date { display: grid; flex: none; width: 78px; height: 86px; place-content: center; border-radius: 16px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 2.2rem; line-height: 1; text-align: center; }
        .sh-date small { color: var(--os-amber, #c9a24a); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: .78rem; letter-spacing: 2px; }
        .sh-date.is-empty { color: var(--os-amber, #c9a24a); font-size: 1.8rem; }
        .sh-next-body { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .sh-next-body strong { color: var(--os-forest, #183324); font-size: 1.1rem; }
        .sh-next-body > span:last-child { color: var(--os-text-2, #55604f); font-size: .92rem; }
        .sh-news { display: flex; flex-direction: column; gap: 4px; padding: 12px 0; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
        .sh-news:last-child { border-bottom: 0; }
        .sh-news-date { color: var(--os-gold, #7a5c1c); font-size: .82rem; font-weight: 600; }
        .sh-news strong { color: var(--os-text, #1e2b22); }
        .sh-news span:not(.sh-news-date) { color: var(--os-text-2, #55604f); font-size: .92rem; }
        .sh-muted { color: var(--os-text-2, #55604f); }
        .sh-table { width: 100%; border-collapse: collapse; font-size: 1rem; }
        .sh-table th { padding: 10px 14px; border-bottom: 1px solid var(--os-beige, #e8dec4); color: var(--os-text-2, #55604f); font-size: .85rem; font-weight: 600; text-align: left; }
        .sh-table td { padding: 14px; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
        @media (max-width: 991.98px) {
            .sh-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            /* minmax(0, 1fr): a long pill or title can't stretch the column past the screen. */
            .sh-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 575.98px) {
            /* Phone: a compact ID card (photo beside the name) and short action buttons in two rows. */
            .sh-hello { margin-bottom: 12px; }
            .sh-hello h1 { font-size: 1.5rem; }
            .sh-kicker { font-size: 12.5px; letter-spacing: 2px; }
            .sh-id { position: relative; flex-wrap: nowrap; gap: 14px; align-items: center; margin-bottom: 12px; padding: 16px; border-radius: 16px; }
            .sh-id-photo .osca-avatar { width: 68px !important; height: 68px !important; font-size: 1.3rem !important; border-radius: 14px !important; }
            .sh-id-kicker { padding-right: 62px; font-size: 12.5px; letter-spacing: 1.5px; }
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
            .sh-steps { font-size: .78rem; }
            /* Phone: the status pill goes under the request name when they don't fit side by side. */
            .sh-request-top { flex-wrap: wrap; gap: 8px; }
            .sh-request-top > div { min-width: 0; }
            .sh-request-top .sc-pill { max-width: 100%; white-space: normal; }
            /* Two steps per row, so long step names wrap between words. */
            .sh-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; overflow-wrap: normal; }
            /* Phone: received aid as a short list (name, then date and note) instead of a cramped table. */
            .sh-aid-table thead { display: none; }
            .sh-aid-table, .sh-aid-table tbody { display: block; width: 100%; }
            .sh-aid-table tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px 12px; padding: 12px 0; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
            .sh-aid-table tr:last-child { border-bottom: 0; }
            .sh-aid-table td { display: block; padding: 0 !important; border: 0 !important; }
            .sh-aid-table td:first-child { grid-column: 1 / -1; margin-bottom: 4px; font-size: 1rem; }
            .sh-aid-table td[data-label]::before { content: attr(data-label); display: block; color: var(--os-text-2, #55604f); font-size: .86rem; font-weight: 500; }
        }
    </style>
    <script>
        document.querySelectorAll('[data-open-assistant]').forEach((button) => button.addEventListener('click', () => document.getElementById('seniorAssistantToggle')?.click()));
    </script>
@endsection
