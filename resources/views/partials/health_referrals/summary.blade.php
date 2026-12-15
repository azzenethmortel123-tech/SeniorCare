{{-- One health referral: reference, status, reason. Needs $referral (with first_name/last_name/barangay_name when $showSenior). --}}
@php
    $showSenior = $showSenior ?? true;
@endphp
<div class="hr-summary">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            @if($showSenior)
                <div class="fw-bold fs-5 text-success-emphasis">{{ $referral->last_name }}, {{ $referral->first_name }}</div>
                <small class="text-muted">{{ $referral->barangay_name ?? '—' }}@if(!empty($referral->birthdate)) · {{ \Carbon\Carbon::parse($referral->birthdate)->age }} yrs old @endif</small>
            @else
                <div class="fw-bold">{{ __('Health Referral') }} {{ $referral->reference_no }}</div>
            @endif
        </div>
        @if($showSenior)<span class="badge {{ \App\Services\HealthReferrals::badge($referral->status) }} fs-6">{{ \App\Services\HealthReferrals::label($referral->status) }}</span>@endif
    </div>
    <dl class="hr-facts">
        @if($showSenior)<div><dt>Reference</dt><dd>{{ $referral->reference_no }}</dd></div>@endif
        <div><dt>Reason</dt><dd>{{ $referral->reason }}</dd></div>
        <div><dt>Referred to</dt><dd>{{ $referral->referred_to ?: '—' }}</dd></div>
        <div><dt>Issued</dt><dd>{{ $referral->issued_at ? \Carbon\Carbon::parse($referral->issued_at)->format('M d, Y') : '—' }}@if($showSenior && $referral->issued_by_name) · {{ $referral->issued_by_name }}@endif</dd></div>
        @if($referral->level)<div><dt>Flag</dt><dd>{{ $referral->level === 'urgent' ? 'Priority' : 'Check-up' }}</dd></div>@endif
    </dl>
</div>

@once
<style>
    .hr-summary { padding: 16px; border: 1px solid var(--os-beige, #dbe5dc); border-radius: 12px; background: #fff; }
    .hr-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px 16px; margin: 14px 0 0; }
    .hr-facts dt { color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .hr-facts dd { margin: 0; color: var(--os-text, #0f172a); font-weight: 600; }
</style>
@endonce
