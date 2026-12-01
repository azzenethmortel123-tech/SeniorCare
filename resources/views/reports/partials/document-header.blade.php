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
<header class="print-document-header">
    <p>Republic of the Philippines</p>
    <p>Province of Oriental Mindoro</p>
    <p>Municipality of Bansud</p>
    <p class="print-document-office">Office of Senior Citizens Affairs (OSCA)</p>
    <h1>{{ $title }}</h1>
    @if(!empty($period))
        <p class="print-document-period">{{ $period }}</p>
    @endif
    @if($appliedFilters)
        <p class="print-document-period">Applied filters: {{ implode('; ', $appliedFilters) }}</p>
    @endif
    <p class="print-document-generated">Date generated: {{ now()->format('F d, Y g:i A') }}</p>
</header>
