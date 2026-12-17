{{-- Health Monitoring tabs (OSCA Head and Barangay). Needs $active ('checkups'|'referrals'), $checkupsUrl, $referralsUrl; $forBarangay true on Barangay pages. --}}
@php
    $healthCounts = !empty($forBarangay)
        ? \App\Services\HealthMonitoringCounts::forCurrentBarangay()
        : \App\Services\HealthMonitoringCounts::for(null);
    $referralsReady = \App\Services\HealthReferrals::ready();
@endphp
@once
<style>
    .health-tabs { display: flex; flex-wrap: wrap; gap: 6px; padding: 5px; margin-bottom: 16px; border: 1px solid #dfe8df; border-radius: 10px; background: #f4f8f3; }
    .health-tabs a { display: inline-flex; flex: 1 1 200px; align-items: center; justify-content: center; gap: 8px; padding: 9px 14px; border-radius: 7px; color: #2f4f33; font-weight: 700; font-size: .92rem; text-decoration: none; }
    .health-tabs a:hover { background: #e7f0e6; color: #1f4023; }
    .health-tabs a.active { background: #225026; color: #fff; box-shadow: 0 2px 6px rgba(34, 80, 38, .25); }
    .health-tabs .ht-pill { display: inline-flex; align-items: center; gap: 3px; padding: 1px 8px; border-radius: 999px; font-size: .74rem; font-weight: 800; background: #fff; color: #2f4f33; border: 1px solid #cfdccf; }
    .health-tabs .ht-pill.ht-red { background: #b42318; border-color: #b42318; color: #fff; }
    .health-tabs .ht-pill.ht-gold { background: #e0a800; border-color: #e0a800; color: #2b2100; }
    @media (max-width: 575.98px) {
        .health-tabs { flex-wrap: nowrap; }
        .health-tabs a { flex: 1 1 0; min-width: 0; flex-wrap: wrap; gap: 4px 6px; padding: 8px 6px; font-size: .86rem; }
    }
    @media print { .health-tabs { display: none !important; } }
</style>
@endonce
<nav class="health-tabs no-print" aria-label="Health Monitoring">
    <a href="{{ $checkupsUrl }}" class="{{ $active === 'checkups' ? 'active' : '' }}" @if($active === 'checkups') aria-current="page" @endif>
        <i class="bi bi-heart-pulse-fill"></i> Check-ups
        @if($healthCounts['urgent'] > 0)
            <span class="ht-pill ht-red" title="Needs action now">{{ $healthCounts['urgent'] }} urgent</span>
        @endif
        <span class="ht-pill" title="Seniors with an illness that is not treated">{{ $healthCounts['flagged'] }}</span>
    </a>
    @if($referralsReady)
        <a href="{{ $referralsUrl }}" class="{{ $active === 'referrals' ? 'active' : '' }}" @if($active === 'referrals') aria-current="page" @endif>
            <i class="bi bi-clipboard2-pulse-fill"></i> Referrals
            @if($healthCounts['referred'] > 0)
                <span class="ht-pill ht-gold" title="Referral issued, no follow-up yet">{{ $healthCounts['referred'] }} new</span>
            @endif
            <span class="ht-pill" title="Referrals still open">{{ $healthCounts['open'] }} open</span>
        </a>
    @endif
</nav>
