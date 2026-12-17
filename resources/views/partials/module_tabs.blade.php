{{--
    Tabs inside one sidebar module (e.g. Health Monitoring, Pensions & Allowances).
    Needs $label (for screen readers) and $tabs: list of
    ['url' => ..., 'icon' => 'bi-...', 'label' => ..., 'active' => bool, 'pills' => [[text, tone (''|'red'|'gold'), title], ...]]
--}}
@once
<style>
    .module-tabs { display: flex; flex-wrap: wrap; gap: 6px; padding: 5px; margin-bottom: 16px; border: 1px solid #dfe8df; border-radius: 10px; background: #f4f8f3; }
    .module-tabs a { display: inline-flex; flex: 1 1 200px; align-items: center; justify-content: center; gap: 8px; padding: 9px 14px; border-radius: 7px; color: #2f4f33; font-weight: 700; font-size: .92rem; text-decoration: none; }
    .module-tabs a:hover { background: #e7f0e6; color: #1f4023; }
    .module-tabs a.active { background: #225026; color: #fff; box-shadow: 0 2px 6px rgba(34, 80, 38, .25); }
    .module-tabs .mt-pill { display: inline-flex; align-items: center; gap: 3px; padding: 1px 8px; border-radius: 999px; font-size: .74rem; font-weight: 800; background: #fff; color: #2f4f33; border: 1px solid #cfdccf; }
    .module-tabs .mt-pill.mt-red { background: #b42318; border-color: #b42318; color: #fff; }
    .module-tabs .mt-pill.mt-gold { background: #e0a800; border-color: #e0a800; color: #2b2100; }
    @media (max-width: 575.98px) {
        .module-tabs { flex-wrap: nowrap; }
        .module-tabs a { flex: 1 1 0; min-width: 0; flex-direction: column; gap: 3px; padding: 8px 4px; font-size: .8rem; line-height: 1.15; text-align: center; }
        .module-tabs a > span:first-child i { display: none; }
        .module-tabs .mt-pills { display: inline-flex; flex-wrap: wrap; justify-content: center; gap: 3px; }
    }
    @media print { .module-tabs { display: none !important; } }
</style>
@endonce
<nav class="module-tabs no-print" aria-label="{{ $label }}">
    @foreach($tabs as $tab)
        <a href="{{ $tab['url'] }}" class="{{ $tab['active'] ? 'active' : '' }}" @if($tab['active']) aria-current="page" @endif>
            <span><i class="bi {{ $tab['icon'] }}"></i> {{ $tab['label'] }}</span>
            @if(!empty($tab['pills']))
                <span class="mt-pills d-inline-flex gap-1">
                    @foreach($tab['pills'] as [$text, $tone, $title])
                        <span class="mt-pill {{ $tone ? 'mt-' . $tone : '' }}" title="{{ $title }}">{{ $text }}</span>
                    @endforeach
                </span>
            @endif
        </a>
    @endforeach
</nav>
