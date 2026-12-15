{{--
    Seniors whose health needs action now: an untreated illness that may be contagious or still has to be
    assessed (SeniorHealthFlags "urgent"). Needs $urgentHealth = ['count' => int, 'items' => Collection] from
    HeadDashboardData::urgentHealth() and $urgentHealthUrl, the full list. The Barangay passes only its own seniors.
--}}
@once
<style>
    .uh-card { margin-bottom: 20px; padding: 22px 26px; border: 1px solid rgba(184, 58, 58, .3); border-left: 6px solid var(--os-danger, #B83A3A); border-radius: 20px; background: #FDF4F3; }
    .uh-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .uh-head h2 { display: flex; gap: 10px; align-items: center; margin: 0; color: var(--os-danger-ink, #8E2A2A); font-size: 1.25rem; font-weight: 700; }
    .uh-count { display: inline-grid; min-width: 32px; height: 32px; padding: 0 8px; place-items: center; border-radius: 999px; background: var(--os-danger, #B83A3A); color: #fff; font-size: .95rem; }
    .uh-note { margin: 0 0 10px; color: #6b4a44; font-size: .9rem; }
    .uh-row { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; justify-content: space-between; padding: 10px 0; border-top: 1px solid #f3d8d2; }
    .uh-row strong { color: var(--os-text, #1e2b22); }
    .uh-row small { display: block; color: #6b4a44; }
    .uh-btn { display: inline-flex; gap: 6px; align-items: center; padding: 9px 16px; border-radius: 999px; background: var(--os-forest, #123B2A); color: #fff !important; font-weight: 700; text-decoration: none; }
    .uh-btn:hover { background: var(--os-forest-hover, #0C2C1F); }
    .uh-empty { margin: 0; color: var(--os-forest-2, #1f4d33); }
</style>
@endonce

<section class="uh-card" aria-labelledby="urgentHealthTitle">
    <div class="uh-head">
        <h2 id="urgentHealthTitle"><i class="bi bi-exclamation-triangle-fill"></i> Health: needs action now <span class="uh-count">{{ $urgentHealth['count'] }}</span></h2>
        <a href="{{ $urgentHealthUrl }}" class="uh-btn"><i class="bi bi-list-ul"></i> View the list</a>
    </div>
    @if($urgentHealth['count'] > 0)
        <p class="uh-note">Untreated illness that may be contagious, or that a health professional still has to assess. Please arrange a check-up.</p>
        @foreach($urgentHealth['items'] as $item)
            <div class="uh-row">
                <span>
                    <strong>{{ $item->name }}</strong>
                    <small>{{ $item->age }} yrs old · {{ $item->barangay_name }}</small>
                </span>
                {{-- Illness names are not shown here (some, like HIV, are confidential); the list has the details. --}}
                <small>{{ $item->recommendation }}</small>
            </div>
        @endforeach
        @if($urgentHealth['count'] > $urgentHealth['items']->count())
            <p class="uh-note mt-2 mb-0">+ {{ $urgentHealth['count'] - $urgentHealth['items']->count() }} more in the list.</p>
        @endif
    @else
        <p class="uh-empty"><i class="bi bi-check-circle-fill"></i> No senior needs urgent health action right now.</p>
    @endif
</section>
