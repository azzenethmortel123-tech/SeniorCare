@extends('layouts.senior')

@section('title', __('My Pension'))
@section('page_title', __('My Pension'))
@section('page_subtitle', __('Ang iyong Social Pension at ayuda: petsa ng payout, magkano, at kailan mo nakuha'))

@use('App\Services\SeniorPensionHistory', 'H')

@section('content')
    @php
        $fmtDate = fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->format('M d, Y') : '—';
        $fmtTime = fn ($time) => $time ? \Illuminate\Support\Carbon::parse($time)->format('g:i A') : null;
        $waiting = $entries->whereIn('state', [H::UPCOMING, H::FOLLOW_UP, H::HELD]);
        $history = $entries->whereNotIn('state', [H::UPCOMING, H::FOLLOW_UP, H::HELD]);
        $badge = [
            H::UPCOMING => ['tone-teal', 'bi-calendar-event', __('Paparating na payout')],
            H::FOLLOW_UP => ['tone-gold', 'bi-arrow-repeat', __('No Show · may follow-up')],
            H::HELD => ['tone-gold', 'bi-safe2', __('Naka-hold sa OSCA Office')],
            H::CLAIMED => ['', 'bi-check-circle-fill', __('Nakuha na')],
            H::NO_SHOW => ['tone-red', 'bi-x-circle', __('No Show')],
            H::NOT_CLAIMED => ['tone-slate', 'bi-dash-circle', __('Hindi nakuha')],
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

    <div class="mp-summary">
        <div class="sc-stat"><i class="bi bi-wallet2"></i><div><b>₱{{ number_format($summary['claimed_total'], 2) }}</b><span>{{ __('Kabuuang nakuha') }} ({{ $summary['claimed_count'] }})</span></div></div>
        <div class="sc-stat"><i class="bi bi-hourglass-split"></i><div><b>{{ $summary['waiting'] }}</b><span>{{ __('Hinihintay mong kunin') }}</span></div></div>
        <div class="sc-stat"><i class="bi bi-calendar-check"></i><div><b>{{ $summary['last_claimed'] ? $fmtDate($summary['last_claimed']['claimed_at']) : '—' }}</b><span>{{ __('Huling nakuha') }}</span></div></div>
    </div>

    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-calendar-event"></i> {{ __('Makukuha mo pa') }}</h2>
            <p>{{ __('Ang mga payout na hindi mo pa nakukuha, kasama ang petsa at lugar.') }}</p>
        </div>
        @forelse($waiting as $entry)
            @php [$tone, $icon, $label] = $badge[$entry['state']]; @endphp
            <div class="mp-item">
                <div>
                    <h3>{{ $entry['title'] }}</h3>
                    <span class="sc-pill {{ $tone }}"><i class="bi {{ $icon }}"></i> {{ $label }}</span>
                    @if($entry['state'] === H::UPCOMING)
                        <div class="mp-note">
                            <i class="bi bi-calendar3 me-1"></i> {{ __('Payout') }}: <strong>{{ $fmtDate($entry['payout_date']) }}{{ $fmtTime($entry['payout_time']) ? ', ' . $fmtTime($entry['payout_time']) : '' }}</strong>
                            @if($entry['venue']) · {{ $entry['venue'] }}@endif
                            <span class="d-block">{{ __('Dalhin ang iyong OSCA ID. Kung may kinatawan, ipadala ang pirmadong form at ang ID niya.') }}</span>
                        </div>
                    @elseif($entry['state'] === H::FOLLOW_UP)
                        <div class="mp-note is-gold">
                            {{ __('Hindi mo nakuha sa unang payout. May follow-up na pagkuha') }}:
                            <strong>{{ $fmtDate($entry['follow_up']['date']) }}{{ $fmtTime($entry['follow_up']['time']) ? ', ' . $fmtTime($entry['follow_up']['time']) : '' }}</strong>
                            @if($entry['follow_up']['venue']) · {{ $entry['follow_up']['venue'] }}@endif
                        </div>
                    @else
                        <div class="mp-note is-gold">
                            {{ __('Hindi mo pa rin nakuha pagkatapos ng follow-up, kaya naka-hold ito sa OSCA Office. Puwede mo itong kunin doon sa anumang araw na bukas ang opisina. Dalhin ang iyong OSCA ID.') }}
                        </div>
                    @endif
                </div>
                <div>
                    <div class="mp-amount">₱{{ number_format($entry['amount'], 2) }}</div>
                    <a class="sc-btn outline small mt-2" href="{{ route('senior.allowances.authorization_form', $entry['id']) }}"><i class="bi bi-file-earmark-word" aria-hidden="true"></i> {{ __('Form ng kinatawan') }}</a>
                </div>
            </div>
        @empty
            <p class="sc-muted mb-0">{{ __('Wala kang hinihintay na payout ngayon. Aabisuhan ka kapag may bagong listahan o schedule.') }}</p>
        @endforelse
    </section>

    <section class="sc-card">
        <div class="sc-card-head">
            <h2><i class="bi bi-clock-history"></i> {{ __('History ng pagkuha') }}</h2>
            <p>{{ __('Kailan mo nakuha at magkano, ayon sa halagang itinakda ng OSCA.') }}</p>
        </div>
        @forelse($history as $entry)
            @php [$tone, $icon, $label] = $badge[$entry['state']]; @endphp
            <div class="mp-item">
                <div>
                    <h3>{{ $entry['title'] }}</h3>
                    <span class="sc-pill {{ $tone }}"><i class="bi {{ $icon }}"></i> {{ $label }}</span>
                    <span class="mp-meta ms-1">{{ $entry['type'] === 'pension' ? __('Social Pension') : __('Ayuda') }}</span>
                    <div class="mp-meta mt-1">
                        @if($entry['state'] === H::CLAIMED)
                            {{ __('Nakuha noong') }} <strong>{{ $fmtDate($entry['claimed_at']) }}</strong>
                            @if($entry['late']) · {{ __('sa follow-up / OSCA Office') }}@endif
                            @if($entry['representative']) · {{ __('kinuha ng kinatawan') }}: {{ $entry['representative'] }}@endif
                        @else
                            {{ __('Payout noong') }} {{ $fmtDate($entry['payout_date']) }}
                            @if($entry['state'] === H::NO_SHOW) · {{ __('Hinihintay pa ang follow-up na schedule.') }}@endif
                        @endif
                    </div>
                </div>
                <div class="mp-amount">₱{{ number_format($entry['amount'], 2) }}</div>
            </div>
        @empty
            <p class="sc-muted mb-0">{{ __('Wala ka pang history ng pension o ayuda.') }}</p>
        @endforelse
    </section>
@endsection
