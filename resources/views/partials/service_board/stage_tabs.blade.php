{{-- All / Processing / Claimed / Rejected tabs. Needs $totals, $stage and $tabUrl (fn (?string $stage): string). --}}
@php
    $sbTabs = ['' => ['All', $totals['total'] ?? 0], 'processing' => ['Processing', $totals['processing'] ?? 0], 'claimed' => ['Claimed', $totals['claimed'] ?? 0], 'rejected' => ['Rejected', $totals['rejected'] ?? 0]];
@endphp
<div class="outcome-tabs mb-3" role="tablist" aria-label="Stage">
    @foreach($sbTabs as $sbKey => [$sbLabel, $sbCount])
        <a href="{{ $tabUrl($sbKey ?: null) }}"
           class="outcome-tab outcome-tab--{{ ['processing' => 'pending', 'claimed' => 'completed', 'rejected' => 'rejected'][$sbKey] ?? 'all' }} {{ (string) $stage === $sbKey ? 'active' : '' }}"
           role="tab" aria-selected="{{ (string) $stage === $sbKey ? 'true' : 'false' }}">
            {{ $sbLabel }} <span class="outcome-count">{{ number_format($sbCount) }}</span>
        </a>
    @endforeach
</div>
