{{-- Health Monitoring tabs (OSCA Head and Barangay). Needs $active ('checkups'|'referrals'), $checkupsUrl, $referralsUrl; $forBarangay true on Barangay pages. --}}
@php
    $healthCounts = !empty($forBarangay)
        ? \App\Services\HealthMonitoringCounts::forCurrentBarangay()
        : \App\Services\HealthMonitoringCounts::for(null);
    $healthTabs = [[
        'url' => $checkupsUrl, 'icon' => 'bi-heart-pulse-fill', 'label' => 'Check-ups', 'active' => $active === 'checkups',
        'pills' => array_values(array_filter([
            $healthCounts['urgent'] > 0 ? [$healthCounts['urgent'] . ' urgent', 'red', 'Needs action now'] : null,
            [(string) $healthCounts['flagged'], '', 'Seniors with an illness that is not treated'],
        ])),
    ]];
    if (\App\Services\HealthReferrals::ready()) {
        $healthTabs[] = [
            'url' => $referralsUrl, 'icon' => 'bi-clipboard2-pulse-fill', 'label' => 'Referrals', 'active' => $active === 'referrals',
            'pills' => array_values(array_filter([
                $healthCounts['referred'] > 0 ? [$healthCounts['referred'] . ' new', 'gold', 'Referral issued, no follow-up yet'] : null,
                [$healthCounts['open'] . ' open', '', 'Referrals still open'],
            ])),
        ];
    }
@endphp
@include('partials.module_tabs', ['label' => 'Health Monitoring', 'tabs' => $healthTabs])
