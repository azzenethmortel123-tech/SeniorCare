{{-- OSCA Head "Pensions & Allowances": the three steps of a release, in order. Needs $active ('setup'|'releases'|'review'). --}}
@php
    $pensionCounts = \App\Services\PensionModuleCounts::forHead();
    $pensionTabs = [
        [
            'url' => route('admin.head.allowances.create'), 'icon' => 'bi-file-earmark-arrow-up', 'label' => '1. Masterlist & Setup', 'active' => $active === 'setup',
            'pills' => $pensionCounts['checking'] > 0 ? [[$pensionCounts['checking'] . ' to check', 'gold', 'Masterlists still being checked']] : [],
        ],
        [
            'url' => route('admin.head.allowances'), 'icon' => 'bi-cash-stack', 'label' => '2. Releases & Claims', 'active' => $active === 'releases',
            'pills' => [[$pensionCounts['active'] . ' active', '', 'Active releases']],
        ],
        [
            'url' => route('admin.head.pension_no_show_schedules'), 'icon' => 'bi-calendar2-check', 'label' => '3. Follow-up & Review', 'active' => $active === 'review',
            'pills' => array_values(array_filter([
                $pensionCounts['follow_up'] > 0 ? [$pensionCounts['follow_up'] . ' to schedule', 'red', 'Releases with no-shows and no follow-up schedule yet'] : null,
                $pensionCounts['held'] > 0 ? [$pensionCounts['held'] . ' held', 'gold', 'Pensions held at the OSCA Office, not yet claimed'] : null,
            ])),
        ],
    ];
@endphp
@include('partials.module_tabs', ['label' => 'Pensions and allowances', 'tabs' => $pensionTabs])
