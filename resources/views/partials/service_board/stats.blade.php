{{-- Processing / Claimed / Rejected totals. Needs $totals. --}}
<div class="sb-stats" id="svcStats">
    <div class="stat-banner-card warning">
        <div><p class="stat-banner-value">{{ number_format($totals['processing'] ?? 0) }}</p><p class="stat-banner-label">Processing</p></div>
        <div class="stat-banner-icon"><i class="bi bi-hourglass-split"></i></div>
    </div>
    <div class="stat-banner-card success">
        <div><p class="stat-banner-value">{{ number_format($totals['claimed'] ?? 0) }}</p><p class="stat-banner-label">Claimed</p></div>
        <div class="stat-banner-icon"><i class="bi bi-check-circle-fill"></i></div>
    </div>
    <div class="stat-banner-card">
        <div><p class="stat-banner-value">{{ number_format($totals['rejected'] ?? 0) }}</p><p class="stat-banner-label">Rejected</p></div>
        <div class="stat-banner-icon"><i class="bi bi-x-circle-fill"></i></div>
    </div>
</div>
