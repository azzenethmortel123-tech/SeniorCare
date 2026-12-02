@php
    $filterLabels = [
        'status' => 'Status',
        'barangay' => 'Barangay',
        'barangay_id' => 'Barangay ID',
        'year' => 'Year',
        'month' => 'Month',
        'quarter' => 'Quarter',
        'event_id' => 'Event ID',
        'service_name' => 'Service',
        'condition' => 'Condition',
        'illness' => 'Illness',
        'from_date' => 'From',
        'to_date' => 'To',
        'age_group' => 'Age group',
        'type' => 'Type',
    ];
    $appliedFilters = collect(request()->only(array_keys($filterLabels)))
        ->filter(fn ($value) => is_scalar($value) && filled($value))
        ->map(fn ($value, $key) => $filterLabels[$key].': '.$value)
        ->values()
        ->all();
@endphp
{{-- Printed reports start with a cover page (reports/partials/cover); the tables follow on the next page. --}}
@include('reports.partials.cover', [
    'title' => $title,
    'period' => $period ?? null,
    'description' => $description ?? null,
    'filters' => $appliedFilters,
])
