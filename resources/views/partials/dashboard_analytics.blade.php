{{-- Dashboard "Analytics" cards. Needs $analytics from App\Services\DashboardAnalytics::build(). --}}
@php
    $an = $analytics;
    $hu = $an['health'] ?? ['answered' => 0, 'total' => 0];
    $huPct = $hu['total'] > 0 ? (int) round($hu['answered'] / $hu['total'] * 100) : 0;
    $brgyMax = max([1, ...array_values($an['barangays'] ?? [])]);
    $ageMax = max([1, ...array_values($an['ages'] ?? [])]);
    $evMax = max([1, ...array_values($an['events'] ?? [])]);
    $monthLetters = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
@endphp
<style>
    .an-title { margin: 6px 0 12px; color: var(--os-forest, #1d4a36); font-size: 1.35rem; font-weight: 700; }
    .an-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
    .an-card { padding: 16px 18px; border: 1px solid var(--os-beige, #e8e0cc); border-radius: 16px; background: #fff; min-width: 0; }
    .an-card h3 { margin: 0; color: var(--os-forest, #1d4a36); font-size: 1.02rem; font-weight: 700; }
    .an-card > p { margin: 2px 0 14px; color: var(--os-text-2, #6b7570); font-size: .84rem; }
    .an-donut-wrap { display: flex; align-items: center; gap: 18px; }
    .an-donut { --p: 0; position: relative; flex: 0 0 auto; width: 128px; height: 128px; border-radius: 50%; background: conic-gradient(var(--os-forest, #1d4a36) calc(var(--p) * 1%), #ece6d6 0); }
    .an-donut::after { content: ""; position: absolute; inset: 18px; border-radius: 50%; background: #fff; }
    .an-donut b { position: absolute; inset: 0; z-index: 1; display: grid; place-items: center; color: var(--os-forest, #1d4a36); font-size: 1.5rem; }
    .an-legend { margin: 0; padding: 0; list-style: none; font-size: .88rem; line-height: 1.7; color: var(--os-text, #1f2a24); }
    .an-legend i { display: inline-block; width: 10px; height: 10px; margin-right: 6px; border-radius: 3px; vertical-align: middle; }
    .an-hbars { display: grid; gap: 7px; max-height: 236px; overflow-y: auto; padding-right: 4px; }
    .an-hbar { display: grid; grid-template-columns: minmax(70px, 34%) 1fr 40px; align-items: center; gap: 10px; font-size: .86rem; }
    .an-hbar span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .an-track { height: 10px; border-radius: 999px; background: #ece6d6; overflow: hidden; }
    .an-track > i { display: block; height: 100%; border-radius: 999px; background: var(--os-forest, #1d4a36); transition: width .4s ease; }
    .an-hbar b { text-align: right; font-variant-numeric: tabular-nums; }
    .an-vbars { display: flex; align-items: flex-end; justify-content: space-around; gap: 8px; height: 170px; padding-top: 18px; }
    .an-vbar { display: flex; flex: 1 1 0; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; min-width: 0; font-size: .8rem; color: var(--os-text-2, #6b7570); }
    .an-vbar small { margin-bottom: 3px; color: var(--os-text, #1f2a24); font-size: .78rem; }
    .an-vbar i { display: block; width: 100%; max-width: 46px; min-height: 3px; border-radius: 6px 6px 2px 2px; background: var(--os-amber, #c9a24a); transition: height .4s ease; }
    .an-vbar span { margin-top: 5px; white-space: nowrap; }
    .an-vbars.is-months i { max-width: 22px; background: var(--os-forest, #1d4a36); }
    .an-stack { display: flex; height: 12px; border-radius: 999px; background: #ece6d6; overflow: hidden; }
    .an-stack i { display: block; height: 100%; }
    .an-inc { display: grid; gap: 12px; }
    .an-inc-row > div:first-child { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 4px; font-size: .88rem; }
    .an-inc-row b { font-variant-numeric: tabular-nums; }
    .an-empty { margin: 0; color: var(--os-text-2, #6b7570); font-size: .88rem; }
    @media (max-width: 1199.98px) { .an-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) { .an-grid { grid-template-columns: minmax(0, 1fr); } .an-donut { width: 108px; height: 108px; } }
</style>

<h2 class="an-title">Analytics</h2>
<div class="an-grid">
    @isset($an['health'])
    <section class="an-card">
        <h3>Quarterly health update</h3>
        <p>Approved seniors who answered for Q{{ $an['quarter'] }} {{ $an['year'] }}</p>
        <div class="an-donut-wrap">
            <div class="an-donut" style="--p: {{ $huPct }}" role="img" aria-label="{{ $huPct }}% answered"><b>{{ $huPct }}%</b></div>
            <ul class="an-legend">
                <li><i style="background:var(--os-forest, #1d4a36)"></i>{{ number_format($hu['answered']) }} answered</li>
                <li><i style="background:#ece6d6"></i>{{ number_format(max(0, $hu['total'] - $hu['answered'])) }} not yet</li>
                <li class="text-muted">of {{ number_format($hu['total']) }} seniors</li>
            </ul>
        </div>
    </section>
    @endisset

    @isset($an['barangays'])
    <section class="an-card">
        <h3>Seniors per barangay</h3>
        <p>Approved and active seniors</p>
        @if($an['barangays'])
            <div class="an-hbars">
                @foreach($an['barangays'] as $name => $count)
                    <div class="an-hbar"><span title="{{ $name }}">{{ $name }}</span><span class="an-track"><i style="width: {{ round($count / $brgyMax * 100) }}%"></i></span><b>{{ number_format($count) }}</b></div>
                @endforeach
            </div>
        @else
            @include('partials.empty_state', ['icon' => 'bi-people', 'compact' => true, 'title' => 'No approved seniors yet.'])
        @endif
    </section>
    @endisset

    @isset($an['ages'])
    <section class="an-card">
        <h3>Seniors per age group</h3>
        <p>Approved and active seniors</p>
        <div class="an-vbars">
            @foreach($an['ages'] as $group => $count)
                <div class="an-vbar"><small>{{ number_format($count) }}</small><i style="height: {{ round($count / $ageMax * 100) }}%"></i><span>{{ $group }}</span></div>
            @endforeach
        </div>
    </section>
    @endisset

    @isset($an['incentives'])
    <section class="an-card">
        <h3>Financial incentives, {{ $an['year'] }}</h3>
        <p>Applications this year{{ $an['scoped'] ? ' from your barangay' : '' }}</p>
        @if($an['incentives'])
            <div class="an-inc">
                @foreach($an['incentives'] as $label => $row)
                    @php $base = max(1, $row['applied']); @endphp
                    <div class="an-inc-row">
                        <div><span>{{ $label }}</span><b>{{ number_format($row['applied']) }}</b></div>
                        <div class="an-stack" role="img" aria-label="{{ $row['given'] }} given, {{ $row['in_process'] }} in process, {{ $row['rejected'] }} rejected">
                            <i style="width: {{ $row['given'] / $base * 100 }}%; background: var(--os-forest, #1d4a36)"></i>
                            <i style="width: {{ $row['in_process'] / $base * 100 }}%; background: var(--os-amber, #c9a24a)"></i>
                            <i style="width: {{ $row['rejected'] / $base * 100 }}%; background: #c2675b"></i>
                        </div>
                    </div>
                @endforeach
            </div>
            <ul class="an-legend mt-2 d-flex flex-wrap gap-3">
                <li><i style="background:var(--os-forest, #1d4a36)"></i>Given</li>
                <li><i style="background:var(--os-amber, #c9a24a)"></i>In process</li>
                <li><i style="background:#c2675b"></i>Rejected</li>
            </ul>
        @else
            @include('partials.empty_state', ['icon' => 'bi-gift', 'compact' => true, 'title' => 'No incentive is set up yet.'])
        @endif
    </section>
    @endisset

    @isset($an['events'])
    <section class="an-card">
        <h3>Events per month, {{ $an['year'] }}</h3>
        <p>All events, without rejected ones</p>
        <div class="an-vbars is-months">
            @foreach($an['events'] as $month => $count)
                <div class="an-vbar"><small>{{ $count ?: '' }}</small><i style="height: {{ round($count / $evMax * 100) }}%"></i><span>{{ $monthLetters[$month - 1] }}</span></div>
            @endforeach
        </div>
    </section>
    @endisset

    @isset($an['claims'])
    <section class="an-card">
        <h3>Pension claim rate per {{ $an['scoped'] ? 'month' : 'barangay' }}</h3>
        <p>Pensions and allowances released in {{ $an['year'] }}, claimed</p>
        @if($an['claims'])
            <div class="an-hbars">
                @foreach($an['claims'] as $name => $row)
                    @php $rate = $row['total'] > 0 ? (int) round($row['claimed'] / $row['total'] * 100) : 0; @endphp
                    <div class="an-hbar"><span title="{{ $name }}">{{ $name }}</span><span class="an-track"><i style="width: {{ $rate }}%"></i></span><b>{{ $rate }}%</b></div>
                @endforeach
            </div>
        @else
            @include('partials.empty_state', ['icon' => 'bi-cash-coin', 'compact' => true, 'title' => 'No pension or allowance released this year yet.'])
        @endif
    </section>
    @endisset
</div>
