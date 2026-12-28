{{-- One senior as a card, shown instead of the wide masterlist row on phones (hidden on computers).
     Needs $senior, $barangayName and optional $viewHref and $applyHref. --}}
@php
    $cardBirth = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null;
    $cardSex = $senior->gender === 'Babae' ? 'Female' : ($senior->gender === 'Lalaki' ? 'Male' : ($senior->gender ?: null));
    $cardStatus = $senior->status ?? 'Pending';
    $cardTone = match ($cardStatus) {
        'Approved' => 'bg-success-subtle text-success border-success-subtle',
        'Rejected' => 'bg-danger-subtle text-danger border-danger-subtle',
        'Interview' => 'bg-info-subtle text-info-emphasis border-info-subtle',
        default => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
    };
    $cardName = trim($senior->last_name . ', ' . $senior->first_name . ' ' . ($senior->middle_name ?? ''));
@endphp
<td class="osca-mcard">
    <div class="osca-mcard-head">
        <div>
            <div class="osca-mcard-name">{{ $cardName }}</div>
            <div class="osca-mcard-id">{{ $senior->osca_id_no ?? 'No OSCA ID yet' }}</div>
        </div>
        <span class="badge border {{ $cardTone }}">{{ $cardStatus }}</span>
    </div>
    <div class="osca-mcard-facts">
        <span><i class="bi bi-person"></i> {{ $senior->age ?? '—' }} yrs{{ $cardSex ? ' · ' . $cardSex : '' }}</span>
        <span><i class="bi bi-geo-alt"></i> {{ $barangayName ?: '—' }}</span>
        @if($cardBirth)
            <span><i class="bi bi-calendar3"></i> {{ $cardBirth->format('M j, Y') }}</span>
        @endif
    </div>
    @php
        $cardFlags = array_filter([
            $senior->is_pwd ? 'PWD' : null,
            ($senior->ip_status ?? 'No') === 'Yes' ? 'IP' : null,
            ($senior->social_pensioner ?? 'No') === 'Yes' ? 'Social pensioner' : null,
            ($senior->sss_gsis_pvao ?? 'No') === 'Yes' ? 'SSS / GSIS / PVAO' : null,
            !empty($senior->is_deceased) ? 'Deceased' : null,
            empty($senior->is_validated) ? 'Not validated' : null,
            empty($senior->active) ? 'Inactive' : null,
        ]);
    @endphp
    <div class="osca-mcard-foot">
        <div class="osca-mcard-flags">
            @foreach($cardFlags as $flag)
                <span class="badge bg-light text-dark border">{{ $flag }}</span>
            @endforeach
        </div>
        <div class="d-flex gap-2">
        @if(!empty($applyHref) && $cardStatus === 'Approved' && !empty($senior->active) && empty($senior->is_deceased))
            <a href="{{ $applyHref }}" class="btn-view" title="Apply for this senior"><i class="bi bi-clipboard2-plus"></i> Apply</a>
        @endif
        @if(!empty($viewHref))
            <a href="{{ $viewHref }}" class="btn-view" data-senior-view="{{ route('admin.seniors.profile', $senior->id, false) }}">View</a>
        @else
            <button type="button" class="btn-view senior-view-btn" data-senior-view="{{ route('admin.seniors.profile', $senior->id, false) }}">View</button>
        @endif
        </div>
    </div>
</td>
