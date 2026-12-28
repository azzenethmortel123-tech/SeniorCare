{{-- OSCA Head "Decision Support (DSS)": one sidebar link, seven tabs. Needs $active ('assessment'|'policy'|'reports'|'budget'|'completeness'|'home_visits'|'not_reached'); keeps the chosen program. --}}
@php $dssProgram = array_filter(['program_key' => request('program_key')]); @endphp
@include('partials.module_tabs', ['label' => 'Decision support', 'tabs' => [
    ['url' => route('admin.head.beneficiary_ranking', $dssProgram), 'icon' => 'bi-speedometer2', 'label' => 'DSS Assessment', 'active' => $active === 'assessment', 'pills' => []],
    ['url' => route('admin.head.dss_policy'), 'icon' => 'bi-sliders', 'label' => 'Policy & Criteria', 'active' => $active === 'policy', 'pills' => []],
    ['url' => route('admin.head.dss_reports', $dssProgram), 'icon' => 'bi-clipboard-data', 'label' => 'DSS Reports', 'active' => $active === 'reports', 'pills' => []],
    ['url' => route('admin.head.budget_projection'), 'icon' => 'bi-cash-stack', 'label' => 'Budget Projection', 'active' => $active === 'budget', 'pills' => []],
    ['url' => route('admin.head.data_completeness'), 'icon' => 'bi-clipboard-check', 'label' => 'Data Completeness', 'active' => $active === 'completeness', 'pills' => []],
    ['url' => route('admin.head.home_visits'), 'icon' => 'bi-house-heart', 'label' => 'Home Visits', 'active' => $active === 'home_visits', 'pills' => []],
    ['url' => route('admin.head.not_reached'), 'icon' => 'bi-person-exclamation', 'label' => 'Not Yet Reached', 'active' => $active === 'not_reached', 'pills' => []],
]])
