{{--
    Illness trends card for a dashboard: the illnesses most seniors have, by quarter, year or all records.
    $trends: App\Services\IllnessTrends::build(request(), $barangayId)
    $trendsLink (optional): where "View list" goes (Health Monitoring).
--}}
@php
    $maxCount = max(1, collect($trends['rows'])->max('count') ?? 1);
@endphp
<section class="dh-card osca-trends" id="illness-trends" data-illness-trends>
    <div class="dh-card-head osca-trends-head">
        <div>
            <h2>Illness Trends</h2>
            <p class="osca-trends-sub">{{ $trends['label'] }} · {{ number_format($trends['seniors']) }} {{ \Illuminate\Support\Str::plural('senior', $trends['seniors']) }} with a recorded illness</p>
        </div>
        <form method="GET" action="{{ url()->current() }}#illness-trends" class="osca-trends-form" data-trends-form>
            @foreach(request()->except(['trend', 'trend_year', 'trend_q']) as $key => $value)
                @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <select name="trend" aria-label="Period">
                <option value="quarter" @selected($trends['period'] === 'quarter')>Quarterly</option>
                <option value="year" @selected($trends['period'] === 'year')>Yearly</option>
                <option value="all" @selected($trends['period'] === 'all')>All records</option>
            </select>
            @if($trends['period'] === 'quarter')
                <select name="trend_q" aria-label="Quarter">
                    @foreach([1 => '1st Quarter', 2 => '2nd Quarter', 3 => '3rd Quarter', 4 => '4th Quarter'] as $q => $text)
                        <option value="{{ $q }}" @selected($trends['quarter'] === $q)>{{ $text }}</option>
                    @endforeach
                </select>
            @endif
            @if($trends['period'] !== 'all')
                <select name="trend_year" aria-label="Year">
                    @foreach($trends['years'] as $y)
                        <option value="{{ $y }}" @selected($trends['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            @endif
            <noscript><button type="submit" class="dh-btn is-light">Show</button></noscript>
        </form>
    </div>

    @forelse($trends['rows'] as $index => $row)
        <div class="osca-trend-row">
            <div class="osca-trend-top">
                <span class="osca-trend-name">
                    @if($index === 0)<i class="bi bi-arrow-up-circle-fill text-danger me-1" title="Highest"></i>@endif
                    {{ $row['name'] }}
                </span>
                <span class="osca-trend-count">
                    {{ number_format($row['count']) }}
                    @if($row['change'] !== null)
                        <span class="osca-trend-change {{ $row['change'] > 0 ? 'is-up' : ($row['change'] < 0 ? 'is-down' : '') }}"
                              title="Compared with {{ $trends['previousLabel'] }}">
                            {{ $row['change'] > 0 ? '▲ ' . $row['change'] : ($row['change'] < 0 ? '▼ ' . abs($row['change']) : '—') }}
                        </span>
                    @endif
                </span>
            </div>
            <div class="osca-trend-bar" role="img" aria-label="{{ $row['name'] }}: {{ $row['count'] }} seniors, {{ $row['treated'] }} being treated">
                <span class="is-treated" style="width: {{ round($row['treated'] / $maxCount * 100, 1) }}%"></span>
                <span class="is-untreated" style="width: {{ round(($row['count'] - $row['treated']) / $maxCount * 100, 1) }}%"></span>
            </div>
        </div>
    @empty
        @include('partials.empty_state', ['icon' => 'bi-heart-pulse', 'compact' => true, 'title' => 'No illnesses recorded for ' . (strtolower($trends['label']) === 'all records' ? 'any senior yet' : $trends['label']) . '.'])
    @endforelse

    @if(!empty($trends['rows']))
        <div class="osca-trend-legend">
            <span><i class="is-treated"></i> Being treated</span>
            <span><i class="is-untreated"></i> Not yet treated</span>
            @if($trends['previousLabel'])<span class="ms-auto">▲▼ compared with {{ $trends['previousLabel'] }}</span>@endif
            @if($trends['others'] > 0)<span>+{{ $trends['others'] }} other illness(es)</span>@endif
            @if(!empty($trendsLink))<a href="{{ $trendsLink }}" class="dh-link">View list →</a>@endif
        </div>
    @endif
</section>

@once
<style>
    .osca-trends-head { flex-wrap: wrap; gap: 10px; align-items: flex-start; }
    .osca-trends-sub { margin: 2px 0 0; color: #5b6b5e; font-size: .84rem; }
    .osca-trends-form { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; }
    .osca-trends-form select { height: 34px; padding: 2px 28px 2px 10px; border: 1px solid #c9d3ca; border-radius: 9px; background-color: #fff; color: #17381a; font-size: .84rem; font-weight: 600; }
    .osca-trend-row { padding: 7px 0; }
    .osca-trend-top { display: flex; gap: 10px; justify-content: space-between; align-items: baseline; margin-bottom: 5px; font-size: .9rem; }
    .osca-trend-name { min-width: 0; color: #17381a; font-weight: 600; }
    .osca-trend-count { flex: none; color: #17381a; font-weight: 700; }
    .osca-trend-change { margin-left: 6px; color: #5b6b5e; font-size: .76rem; font-weight: 600; }
    .osca-trend-change.is-up { color: #a61f14; }
    .osca-trend-change.is-down { color: #1f6b3d; }
    .osca-trend-bar { display: flex; height: 10px; overflow: hidden; border-radius: 999px; background: #eef2ef; }
    .osca-trend-bar .is-treated, .osca-trend-legend .is-treated { background: #225026; }
    .osca-trend-bar .is-untreated, .osca-trend-legend .is-untreated { background: #d4a72c; }
    .osca-trend-legend { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; margin-top: 10px; padding-top: 10px; border-top: 1px solid #edf0ed; color: #5b6b5e; font-size: .8rem; }
    .osca-trend-legend i { display: inline-block; width: 10px; height: 10px; margin-right: 4px; border-radius: 3px; vertical-align: -1px; }
    [data-illness-trends].is-loading { opacity: .6; transition: opacity .15s; }
    @media (max-width: 575.98px) { .osca-trends-form { width: 100%; } .osca-trends-form select { flex: 1 1 0; min-width: 0; } }
</style>
<script>
    // A new period refreshes only this card (no page reload, no blinking).
    document.addEventListener('change', function (event) {
        const form = event.target.closest('[data-trends-form]');
        if (!form) return;
        const card = form.closest('[data-illness-trends]');
        const url = new URL(form.action, location.href);
        url.hash = '';
        new FormData(form).forEach((value, key) => url.searchParams.set(key, value));
        if (event.target.name === 'trend') { url.searchParams.delete('trend_q'); }
        card.classList.add('is-loading');
        fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' })
            .then((response) => response.ok ? response.text() : Promise.reject())
            .then((html) => {
                const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-illness-trends]');
                if (!fresh) throw new Error('missing');
                card.replaceWith(document.importNode(fresh, true));
                history.replaceState(null, '', url.pathname + url.search + '#illness-trends');
            })
            .catch(() => { form.submit(); });
    });
</script>
@endonce
