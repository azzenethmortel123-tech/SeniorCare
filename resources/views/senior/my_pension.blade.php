@extends('layouts.senior')

@section('title', __('My Pension'))
@section('page_title', __('My Pension'))
@section('page_subtitle', __('Your Social Pension and aid: payout dates, amounts and claims'))

@use('App\Services\SeniorPensionHistory', 'H')

@section('content')
    @php
        $fmtDate = fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->format('M d, Y') : '—';
        $fmtTime = fn ($time) => $time ? \Illuminate\Support\Carbon::parse($time)->format('g:i A') : null;
        $waiting = $entries->whereIn('state', H::WAITING);
        $history = $entries->whereNotIn('state', H::WAITING);
        $badge = [
            H::UPCOMING => ['tone-teal', 'bi-calendar-event', __('Upcoming payout')],
            H::FOLLOW_UP => ['tone-gold', 'bi-arrow-repeat', __('No Show · follow-up set')],
            H::HELD => ['tone-gold', 'bi-safe2', __('Held at the OSCA Office')],
            H::CLAIMED => ['', 'bi-check-circle-fill', __('Claimed')],
            H::NO_SHOW => ['tone-red', 'bi-x-circle', __('No Show')],
            H::NOT_CLAIMED => ['tone-slate', 'bi-dash-circle', __('Not claimed')],
        ];
    @endphp
    <style>
        .mp-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .mp-summary .sc-stat { min-width: 0; }
        .mp-item { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px 16px; padding: 14px 0; border-top: 1px solid var(--sc-line); }
        .mp-item:first-of-type { border-top: 0; padding-top: 4px; }
        .mp-item h3 { margin: 0 0 4px; font-size: 1.02rem; font-weight: 700; color: var(--sc-ink); }
        .mp-item .mp-meta { color: var(--sc-muted); font-size: .95rem; }
        .mp-amount { font-size: 1.2rem; font-weight: 800; color: var(--sc-ink); white-space: nowrap; text-align: right; }
        .mp-note { margin-top: 8px; padding: 9px 12px; border-radius: 8px; background: var(--sc-green-tint); font-size: .95rem; }
        .mp-note.is-gold { background: var(--os-warning-soft); }
        @media (max-width: 575.98px) {
            .mp-summary { grid-template-columns: 1fr; }
            .mp-amount { text-align: left; }
        }
    </style>

    @if($entries->isEmpty())
        <section class="sc-card text-center py-5">
            <i class="bi bi-megaphone fs-1 d-block mb-2" style="color: var(--sc-green);" aria-hidden="true"></i>
            <h2 class="h5 fw-bold mb-0">{{ __('No pension release announced yet') }}</h2>
        </section>
    @else
    <div class="mp-summary">
        <div class="sc-stat"><i class="bi bi-wallet2"></i><div><b>₱{{ number_format($summary['claimed_total'], 2) }}</b><span>{{ __('Total claimed') }} ({{ $summary['claimed_count'] }})</span></div></div>
        <div class="sc-stat"><i class="bi bi-hourglass-split"></i><div><b>{{ $summary['waiting'] }}</b><span>{{ __('Waiting to be claimed') }}</span></div></div>
        <div class="sc-stat"><i class="bi bi-calendar-check"></i><div><b>{{ $summary['last_claimed'] ? $fmtDate($summary['last_claimed']['claimed_at']) : '—' }}</b><span>{{ __('Last claimed') }}</span></div></div>
    </div>

    @if($waiting->isNotEmpty())
    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-calendar-event"></i> {{ __('To claim') }}</h2>
        </div>
        @foreach($waiting as $entry)
            @php [$tone, $icon, $label] = $badge[$entry['state']]; @endphp
            <div class="mp-item">
                <div>
                    <h3>{{ $entry['title'] }}</h3>
                    <span class="sc-pill {{ $tone }}"><i class="bi {{ $icon }}"></i> {{ $label }}</span>
                    @if($entry['state'] === H::UPCOMING)
                        <div class="mp-note">
                            <i class="bi bi-calendar3 me-1"></i> {{ __('Payout') }}: <strong>{{ $fmtDate($entry['payout_date']) }}{{ $fmtTime($entry['payout_time']) ? ', ' . $fmtTime($entry['payout_time']) : '' }}</strong>
                            @if($entry['venue']) · {{ $entry['venue'] }}@endif
                            <span class="d-block">{{ __('Bring your OSCA ID. If someone will claim for you, give them the signed form and their ID.') }}</span>
                        </div>
                    @elseif($entry['state'] === H::FOLLOW_UP)
                        <div class="mp-note is-gold">
                            {{ __('You missed the first payout. Follow-up payout') }}:
                            <strong>{{ $fmtDate($entry['follow_up']['date']) }}{{ $fmtTime($entry['follow_up']['time']) ? ', ' . $fmtTime($entry['follow_up']['time']) : '' }}</strong>
                            @if($entry['follow_up']['venue']) · {{ $entry['follow_up']['venue'] }}@endif
                        </div>
                    @elseif($entry['state'] === H::NO_SHOW)
                        <div class="mp-note is-gold">
                            {{ __('You did not claim on the payout day. Please wait for the announcement on when you can claim it.') }}
                        </div>
                    @else
                        <div class="mp-note is-gold">
                            {{ __('Still not claimed after the follow-up, so it is held at the OSCA Office. Claim it there on any office day. Bring your OSCA ID.') }}
                        </div>
                    @endif
                </div>
                <div>
                    <div class="mp-amount">₱{{ number_format($entry['amount'], 2) }}</div>
                    <a class="sc-btn outline small mt-2" href="{{ route('senior.allowances.authorization_form', $entry['id']) }}"><i class="bi bi-file-earmark-word" aria-hidden="true"></i> {{ __('Representative form') }}</a>
                </div>
            </div>
        @endforeach
    </section>
    @endif

    @if($history->isNotEmpty())
    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-clock-history"></i> {{ __('Claim history') }}</h2>
        </div>
        @foreach($history as $entry)
            @php [$tone, $icon, $label] = $badge[$entry['state']]; @endphp
            <div class="mp-item">
                <div>
                    <h3>{{ $entry['title'] }}</h3>
                    <span class="sc-pill {{ $tone }}"><i class="bi {{ $icon }}"></i> {{ $label }}</span>
                    <span class="mp-meta ms-1">{{ $entry['type'] === 'pension' ? __('Social Pension') : __('Aid') }}</span>
                    <div class="mp-meta mt-1">
                        @if($entry['state'] === H::CLAIMED)
                            {{ __('Claimed on') }} <strong>{{ $entry['claimed_at'] ? \Illuminate\Support\Carbon::parse($entry['claimed_at'])->format('M d, Y, g:i A') : '—' }}</strong>
                            @if($entry['late']) · {{ __('at the follow-up / OSCA Office') }}@endif
                            @if($entry['representative']) · {{ __('claimed by representative') }}: {{ $entry['representative'] }}@endif
                        @else
                            {{ __('Payout on') }} {{ $fmtDate($entry['payout_date']) }}
                        @endif
                    </div>
                </div>
                <div class="mp-amount">₱{{ number_format($entry['amount'], 2) }}</div>
            </div>
        @endforeach
    </section>
    @endif
    @endif
@endsection
