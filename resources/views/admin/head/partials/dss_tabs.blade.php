{{-- OSCA Head "Decision Support (DSS)": one sidebar link, four tabs. Needs $active ('assessment'|'policy'|'reports'|'budget'); keeps the chosen program. --}}
@php $dssProgram = array_filter(['program_key' => request('program_key')]); @endphp
@include('partials.module_tabs', ['label' => 'Decision support', 'tabs' => [
    ['url' => route('admin.head.beneficiary_ranking', $dssProgram), 'icon' => 'bi-speedometer2', 'label' => 'DSS Assessment', 'active' => $active === 'assessment', 'pills' => []],
    ['url' => route('admin.head.dss_policy'), 'icon' => 'bi-sliders', 'label' => 'Policy & Criteria', 'active' => $active === 'policy', 'pills' => []],
    ['url' => route('admin.head.dss_reports', $dssProgram), 'icon' => 'bi-clipboard-data', 'label' => 'DSS Reports', 'active' => $active === 'reports', 'pills' => []],
    ['url' => route('admin.head.budget_projection'), 'icon' => 'bi-cash-stack', 'label' => 'Budget Projection', 'active' => $active === 'budget', 'pills' => []],
]])
