@include('includes.header')

<style>
    :root {
        --brand-green: var(--os-forest-2);
        --brand-green-dark: var(--os-forest);
        --brand-green-soft: var(--os-forest-soft);
        --brand-gold: var(--os-gold);
        --brand-surface: var(--os-ivory);
        --brand-text: var(--os-text);
        --brand-muted: var(--os-text-2);
        --brand-border: var(--os-beige);
    }

    body {
        background: var(--brand-surface);
        color: var(--brand-text);
        font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
        font-size: 1rem;
        line-height: 1.6;
    }

    .page-hero {
        background: linear-gradient(180deg, #ffffff 0%, var(--os-ivory) 100%);
        border-bottom: 1px solid var(--brand-border);
        padding: 52px 0 40px;
        text-align: center;
    }

    .portal-chip {
        background: var(--brand-green-soft);
        color: var(--brand-green-dark);
        border: 1px solid rgba(18,59,42,0.2);
        border-radius: 999px;
        padding: 0.7rem 1rem;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .page-hero h1 {
        font-weight: 800;
        color: var(--brand-text);
        font-size: clamp(2rem, 4vw, 2.75rem);
        letter-spacing: -0.03em;
        margin-bottom: 8px;
    }

    .section-title {
        color: var(--brand-green-dark);
        position: relative;
        padding-bottom: 12px;
        font-weight: 800;
    }

    .section-title::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 52px;
        height: 3px;
        background: var(--brand-gold);
        border-radius: 999px;
    }

    .tier-label {
        text-align: center;
        margin: 2.75rem 0 1.4rem;
    }

    .tier-label span {
        background: var(--os-forest-soft);
        color: var(--brand-green-dark);
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 6px 16px;
        border-radius: 999px;
    }

</style>

@include('includes.public-page-theme')

<section class="page-hero">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}"><i class="bi bi-house-door-fill" style="font-size:.85rem;color:inherit;"></i> Home</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">OSCA</span>
        </nav>
        <span class="portal-chip d-inline-flex align-items-center gap-2 mb-3">
            <i class="bi bi-diagram-3-fill"></i>
            Organizational Chart
        </span>
        <h1>OSCA Organizational Structure</h1>
        <p class="mb-0 mx-auto">
            Ang mga opisyal at kawani ng OSCA Bansud, mula sa munisipyo hanggang sa bawat barangay.
        </p>
    </div>
</section>

<div class="container py-5">
    <div class="text-center mb-4">
        <h2 class="section-title d-inline-block mb-2">
            <i class="bi bi-diagram-3-fill me-2"></i>Leadership &amp; Structure
        </h2>
        <p class="text-muted mb-0">Municipal to barangay-level officers supporting senior citizen programs.</p>
    </div>

    @php
        $groups = [
            ['executive', 'Local Chief Executive', 'bi-person-badge-fill', 'Wala pang nakatalagang Local Chief Executive.'],
            ['office_leader', 'Municipal Leadership', 'bi-person-fill', 'Wala pang nakatalagang opisyal.'],
            ['office_staff', 'Support Staff', 'bi-person-fill', 'Wala pang nakatalagang kawani.'],
        ];
    @endphp

    @foreach($groups as [$group, $label, $icon, $empty])
        <div class="tier-label"><span>{{ $label }}</span></div>
        @php $people = $officeMembers->get($group, collect()); @endphp
        @if($people->isEmpty())
            <p class="text-muted text-center">{{ $empty }}</p>
        @else
            <div class="osca-polaroid-grid is-center mb-2">
                @foreach($people as $person)
                    @include('partials.osca_polaroid', ['name' => $person->member_name, 'role' => $person->position, 'photo' => $person->photo_url, 'icon' => $icon, 'featured' => $group === 'executive'])
                @endforeach
            </div>
        @endif
    @endforeach

    <div class="tier-label"><span>Barangay Level</span></div>
    @if($barangayPresidents->isEmpty())
        <p class="text-muted text-center">Wala pang nakatalagang kinatawan ng barangay.</p>
    @else
        <div class="osca-polaroid-grid is-small">
            @foreach($barangayPresidents as $president)
                @include('partials.osca_polaroid', ['name' => $president->name ?: 'Hindi pa nakatalaga', 'role' => $president->barangay . ' President', 'photo' => $president->photo_url, 'icon' => 'bi-person-fill'])
            @endforeach
        </div>
    @endif
</div>

@include('includes.footer')
