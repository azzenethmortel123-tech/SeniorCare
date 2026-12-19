{{-- OSCA Head "Financial Incentives": open a batch, then process who applied. Needs $active ('batches'|'applications'). --}}
@php $openBatches = \App\Services\IncentiveBatches::open()->count(); @endphp
@include('partials.module_tabs', ['label' => 'Financial incentives', 'tabs' => [
    [
        'url' => route('admin.head.incentive_batches'), 'icon' => 'bi-calendar-range', 'label' => '1. Application Batches', 'active' => $active === 'batches',
        'pills' => $openBatches ? [[$openBatches . ' open', 'gold', 'Batches accepting applications now']] : [],
    ],
    ['url' => route('admin.reports.incentives'), 'icon' => 'bi-person-check', 'label' => '2. Applicants & Payout', 'active' => $active === 'applications'],
]])
