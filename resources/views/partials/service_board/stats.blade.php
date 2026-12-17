{{-- Processing / Claimed / Rejected totals. Needs $totals; optional $stageUrl (fn (string $stage) => url) makes each card open that list, and $stage marks the open one. --}}
@php
    $statCards = [
        ['processing', 'warning', 'Processing', 'bi-hourglass-split'],
        ['claimed', 'success', 'Claimed', 'bi-check-circle-fill'],
        ['rejected', '', 'Rejected', 'bi-x-circle-fill'],
    ];
@endphp
<div class="sb-stats" id="svcStats">
    @foreach($statCards as [$key, $tone, $label, $icon])
        @php $href = isset($stageUrl) ? $stageUrl($key) : null; @endphp
        <{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" title="Show {{ strtolower($label) }} applications" @endif
            class="stat-banner-card {{ $tone }} {{ $href ? 'is-link' : '' }} {{ ($stage ?? null) === $key ? 'is-current' : '' }}">
            <div><p class="stat-banner-value">{{ number_format($totals[$key] ?? 0) }}</p><p class="stat-banner-label">{{ $label }}</p></div>
            <div class="stat-banner-icon"><i class="bi {{ $icon }}"></i></div>
        </{{ $href ? 'a' : 'div' }}>
    @endforeach
</div>
