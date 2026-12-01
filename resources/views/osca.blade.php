@include('includes.header')

<style>
    :root {
        --brand-green: #1e4d23;
        --brand-green-dark: #123015;
        --brand-green-soft: #eaf5ec;
        --brand-gold: #d97706;
        --brand-surface: #f8faf8;
        --brand-text: #0f172a;
        --brand-muted: #334155;
        --brand-border: #d1dcd5;
    }

    body {
        background: var(--brand-surface);
        color: var(--brand-text);
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        font-size: 1rem;
        line-height: 1.6;
    }

    .page-hero {
        background: linear-gradient(180deg, #ffffff 0%, #f1f7f2 100%);
        border-bottom: 1px solid var(--brand-border);
        padding: 52px 0 40px;
        text-align: center;
    }

    .portal-chip {
        background: var(--brand-green-soft);
        color: var(--brand-green-dark);
        border: 1px solid rgba(30,77,35,0.2);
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
        margin: 1.75rem 0 0.9rem;
    }

    .tier-label span {
        background: #edf3ee;
        color: var(--brand-green-dark);
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 5px 12px;
        border-radius: 999px;
    }

    .pyramid-level {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .pyramid-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid var(--brand-border);
        box-shadow: 0 8px 22px rgba(15,23,42,.04);
        padding: 1rem;
        text-align: center;
        transition: border-color 0.15s ease, background 0.15s ease;
    }

    .pyramid-card:hover {
        border-color: var(--brand-green);
        background: #fbfdfb;
    }

    .card-top-tier {
        flex: 0 1 300px;
        border-top: 4px solid var(--brand-gold);
        background: #fff;
    }

    .card-top-tier h5 {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--brand-green-dark);
        margin-bottom: 4px;
    }

    .card-exec-tier {
        flex: 1 1 180px;
        max-width: 220px;
        border-top: 3px solid var(--brand-green);
    }

    .card-exec-tier h6 {
        font-weight: 700;
        color: var(--brand-green-dark);
        margin-bottom: 2px;
        font-size: 0.95rem;
    }

    .card-staff-tier {
        flex: 1 1 160px;
        max-width: 200px;
    }

    .card-staff-tier h6 {
        font-weight: 700;
        font-size: 0.9rem;
        margin-bottom: 2px;
    }

    .barangay-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 0.9rem;
    }

    .card-barangay-tier {
        text-align: left;
        padding: 0.8rem 1rem;
        background: #fff;
        border: 1px solid var(--brand-border);
        border-left: 4px solid var(--brand-gold);
        border-radius: 14px;
        box-shadow: 0 8px 22px rgba(15,23,42,.04);
    }

    .card-barangay-tier h6 {
        font-size: 0.92rem;
        font-weight: 700;
        margin-bottom: 2px;
        color: #0f172a;
    }

    .role-badge {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
        display: block;
    }

    .avatar-placeholder {
        width: 52px;
        height: 52px;
        background: rgba(34,80,38,0.08);
        color: var(--brand-green);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        font-size: 1.35rem;
        overflow: hidden;
    }

    .avatar-placeholder img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .barangay-member-photo {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        float: right;
        margin-left: 10px;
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

    @forelse($officeMembers->get('executive', collect()) as $member)
        <div class="pyramid-level mb-3">
            <div class="pyramid-card card-top-tier">
                <div class="avatar-placeholder">
                    @if($member->photo_path)
                        <img src="{{ asset('storage/' . $member->photo_path) }}" alt="Larawan ni {{ $member->member_name }}">
                    @else
                        <i class="bi bi-person-badge-fill"></i>
                    @endif
                </div>
                <h5>{{ $member->member_name }}</h5>
                <span class="role-badge text-uppercase fw-bold" style="color: var(--brand-green);">{{ $member->position }}</span>
            </div>
        </div>
    @empty
        <p class="text-muted text-center">Wala pang nakatalagang Local Chief Executive.</p>
    @endforelse

    <div class="tier-label"><span>Municipal Leadership</span></div>
    <div class="pyramid-level">
        @forelse($officeMembers->get('office_leader', collect()) as $officer)
            <div class="pyramid-card card-exec-tier">
                <div class="avatar-placeholder">
                    @if($officer->photo_path)
                        <img src="{{ asset('storage/' . $officer->photo_path) }}" alt="Larawan ni {{ $officer->member_name }}">
                    @else
                        <i class="bi bi-person-fill"></i>
                    @endif
                </div>
                <h6>{{ $officer->member_name }}</h6>
                <span class="role-badge">{{ $officer->position }}</span>
            </div>
        @empty
            <p class="text-muted">Wala pang nakatalagang opisyal.</p>
        @endforelse
    </div>

    <div class="tier-label"><span>Support Staff</span></div>
    <div class="pyramid-level">
        @forelse($officeMembers->get('office_staff', collect()) as $staff)
            <div class="pyramid-card card-staff-tier">
                <div class="avatar-placeholder">
                    @if($staff->photo_path)
                        <img src="{{ asset('storage/' . $staff->photo_path) }}" alt="Larawan ni {{ $staff->member_name }}">
                    @else
                        <i class="bi bi-person-circle"></i>
                    @endif
                </div>
                <h6>{{ $staff->member_name }}</h6>
                <span class="role-badge">{{ $staff->position }}</span>
            </div>
        @empty
            <p class="text-muted">Wala pang nakatalagang kawani.</p>
        @endforelse
    </div>

    <div class="tier-label"><span>Barangay Level</span></div>
    <div class="barangay-grid">
        @forelse($barangayPresidents as $president)
            <div class="card-barangay-tier">
                @if($president->photo_path)
                    <img class="barangay-member-photo" src="{{ asset('storage/' . $president->photo_path) }}" alt="Larawan ng kinatawan ng {{ $president->barangay }}">
                @else
                    <span class="barangay-member-photo" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                @endif
                <div>
                    <h6>{{ $president->name ?: 'Hindi pa nakatalaga' }}</h6>
                    <span class="role-badge"><i class="bi bi-geo-alt-fill me-1" style="color:var(--public-gold);"></i>{{ $president->barangay }} President</span>
                </div>
            </div>
        @empty
            <p class="text-muted">Wala pang nakatalagang kinatawan ng barangay.</p>
        @endforelse
    </div>
</div>

@include('includes.footer')
