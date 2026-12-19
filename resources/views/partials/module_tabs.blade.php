{{--
    Tabs inside one sidebar module (e.g. Health Monitoring, Pensions & Allowances).
    Needs $label (for screen readers) and $tabs: list of
    ['url' => ..., 'icon' => 'bi-...', 'label' => ..., 'active' => bool, 'pills' => [[text, tone (''|'red'|'gold'), title], ...]]
--}}
@once
<style>
    .module-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .module-tabs a { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid #cbd5c9; border-radius: 999px; background: #fff; color: #2f4f33; font-weight: 700; font-size: .85rem; text-decoration: none; }
    .module-tabs a:hover { border-color: #225026; color: #225026; }
    .module-tabs a.active { border-color: #225026; background: #225026; color: #fff; }
    .module-tabs .mt-pill { display: inline-flex; align-items: center; gap: 3px; padding: 0 7px; border-radius: 999px; font-size: .74rem; font-weight: 800; background: rgba(15, 23, 42, .08); color: inherit; }
    .module-tabs a.active .mt-pill:not(.mt-red):not(.mt-gold) { background: rgba(255, 255, 255, .2); }
    .module-tabs a .mt-pill.mt-red { background: #b42318; color: #fff; }
    .module-tabs a .mt-pill.mt-gold { background: #e0a800; color: #2b2100; }
    @media (max-width: 575.98px) {
        .module-tabs a { flex: 1 1 auto; justify-content: center; }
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
