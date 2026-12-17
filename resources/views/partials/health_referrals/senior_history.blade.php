{{-- A senior's health referrals with their history, on the Health Profile. Only the OSCA Head and the senior's Barangay see referrals. Needs $senior. --}}
@php
    $historyRole = session('role');
    $showRoute = match ($historyRole) {
        'head_admin' => 'admin.health_referrals.show',
        'barangay_admin' => 'barangay.health_referrals.show',
        default => null,
    };
    $seniorReferrals = $showRoute ? \App\Services\HealthReferrals::forSenior((int) $senior->id) : collect();
@endphp
@if($showRoute && \App\Services\HealthReferrals::ready())
    <section class="profile-card" id="health-referrals">
        <h2 class="d-flex flex-wrap align-items-center gap-2">
            <span><i class="bi bi-clipboard2-pulse me-2"></i>Health Referrals</span>
            <span class="badge text-bg-light border ms-auto">{{ $seniorReferrals->count() }}</span>
        </h2>
        @forelse($seniorReferrals as $referral)
            <details class="shr-item" @if($loop->first) open @endif>
                <summary>
                    <span class="shr-main">
                        <strong>{{ $referral->reference_no }}</strong>
                        <span class="badge {{ \App\Services\HealthReferrals::badge($referral->status) }}">{{ \App\Services\HealthReferrals::label($referral->status) }}</span>
                        @if($referral->level === 'urgent')<span class="badge text-bg-danger">Priority</span>@endif
                        <small class="shr-reason">{{ $referral->reason }}</small>
                    </span>
                    <span class="shr-side">
                        <small class="text-muted">Issued {{ $referral->issued_at ? \Carbon\Carbon::parse($referral->issued_at)->format('M d, Y') : '—' }}</small>
                        <i class="bi bi-chevron-down shr-chevron" aria-hidden="true"></i>
                    </span>
                </summary>
                <div class="shr-body">
                    @include('partials.health_referrals.timeline', ['updates' => $referral->updates])
                    <a href="{{ route($showRoute, $referral->id) }}" class="btn btn-sm btn-outline-success mt-2" @if(request()->boolean('frame')) target="_top" @endif>
                        Open referral <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </details>
        @empty
            <p class="text-muted mb-0">No health referral yet. The OSCA Head issues one from Health Monitoring when a check-up is needed.</p>
        @endforelse
    </section>
    @once
    <style>
        .shr-item { border: 1px solid #dbe4dd; border-radius: 8px; margin-bottom: 10px; background: #fff; }
        .shr-item > summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; cursor: pointer; list-style: none; }
        .shr-item > summary::-webkit-details-marker { display: none; }
        .shr-main { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0; }
        .shr-reason { flex-basis: 100%; color: #475569; }
        .shr-side { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
        .shr-chevron { transition: transform .2s ease; color: #225026; }
        .shr-item[open] .shr-chevron { transform: rotate(180deg); }
        .shr-body { padding: 4px 12px 12px; border-top: 1px solid #eef2ee; }
        @media (max-width: 575.98px) {
            .shr-item > summary { align-items: flex-start; }
            .shr-side { flex-direction: column-reverse; align-items: flex-end; gap: 4px; }
        }
    </style>
    @endonce
@endif
