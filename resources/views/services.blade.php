@include('includes.header')
@php
    $publicServiceItems = collect(\App\Services\ServiceCatalog::all());
    $publicServiceClasses = collect(\App\Services\ServiceCatalog::classifications())
        ->map(fn ($class) => $class + [
            'services' => $publicServiceItems->filter(fn ($service) => $service['classification_id'] === $class['id']),
        ])
        ->filter(fn ($class) => $class['services']->isNotEmpty())
        ->values();
@endphp

<style>
    :root {
        --brand-green: var(--os-forest-2, #1e4d23);
        --brand-green-dark: var(--os-forest-hover, #123015);
        --brand-green-soft: var(--os-forest-soft, #eaf5ec);
        --brand-gold: var(--os-warning, #d97706);
        --brand-surface: var(--os-ivory-2, #f8faf8);
        --brand-text: var(--os-text, #0f172a);
        --brand-muted: var(--os-text-soft, #334155);
        --brand-border: var(--os-border-strong, #d1dcd5);
    }

    body {
        background: linear-gradient(180deg, var(--os-ivory-2, #f7faf7) 0%, var(--os-forest-soft, #eef5ef) 100%);
        color: var(--brand-text);
        font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
        font-size: 1rem;
        line-height: 1.6;
    }

    .page-hero {
        background: linear-gradient(180deg, #ffffff 0%, var(--os-forest-soft, #f1f7f2) 100%);
        border-bottom: 1px solid var(--brand-border);
        padding: 52px 0 40px;
        text-align: center;
    }

    .portal-chip {
        background: var(--brand-green-soft);
        color: var(--brand-green-dark);
        border: 1px solid rgba(34,80,38,0.18);
        border-radius: 999px;
        padding: 0.7rem 1rem;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .page-hero h1 {
        font-weight: 800;
        color: var(--brand-text);
        letter-spacing: -0.03em;
        margin-bottom: 8px;
    }

    .section-title {
        color: var(--brand-green-dark);
        font-weight: 800;
        position: relative;
        padding-bottom: 12px;
        margin-bottom: 1.5rem;
        font-size: 1.35rem;
    }

    .section-title::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 54px;
        height: 4px;
        background: var(--brand-gold);
        border-radius: 999px;
    }

    .info-card {
        background: #ffffff;
        border: 1px solid var(--brand-border);
        border-radius: 14px;
        box-shadow: 0 8px 22px rgba(15,23,42,0.04);
    }

    .info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15,23,42,.08);
    }

    .ra-badge {
        background: rgba(34,80,38,0.12);
        color: var(--brand-green);
        border: 1px solid rgba(34,80,38,0.18);
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 0.8rem;
    }

    .benefit-card {
        background: var(--os-ivory-2, #f8faf9);
        border: 1px solid #eaf0eb;
        border-radius: 14px;
        padding: 14px 16px;
        height: 100%;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 0.9rem;
        color: var(--os-text-soft, #334155);
        line-height: 1.6;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .benefit-card:hover {
        background: #f2f7f3;
        transform: translateY(-1px);
    }

    .benefit-card i {
        color: var(--brand-green);
        font-size: 1.1rem;
        margin-top: 2px;
        flex-shrink: 0;
    }

    .notice-box {
        background: #fff9eb;
        border: 1px solid #f8e7b0;
        border-left: 4px solid var(--brand-gold);
        border-radius: 14px;
        padding: 16px 20px;
    }

    .sidebar-card {
        background: #fff;
        border: 1px solid var(--brand-border);
        border-radius: 14px;
        box-shadow: 0 8px 22px rgba(15,23,42,0.04);
        border-top: 4px solid var(--brand-green);
    }

    .contact-row {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        font-size: 0.9rem;
        color: var(--os-text-soft, #475569);
        margin-bottom: 16px;
    }

    .contact-row:last-child {
        margin-bottom: 0;
    }

    .contact-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--brand-green-soft);
        color: var(--brand-green);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1rem;
    }

    .public-services-heading { margin-bottom: 1.5rem; }
    .public-service-category { margin-bottom: 1.75rem; }
    .public-service-category-title {
        display: flex;
        gap: .75rem;
        align-items: center;
        margin: 0 0 1rem;
        color: var(--public-green-dark);
        font-size: 1.25rem;
        font-weight: 800;
    }
    .public-service-category-icon {
        display: grid;
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        place-items: center;
        border-radius: 12px;
        background: var(--public-green-dark);
        color: var(--public-gold-bright);
        font-size: 1.15rem;
    }
    .public-service-card {
        display: flex;
        height: 100%;
        flex-direction: column;
        padding: 1.2rem;
        border: 1px solid var(--public-border);
        border-radius: 16px;
        background: #fff;
        box-shadow: var(--public-shadow);
    }
    .public-service-card h4 { margin: 0 0 .45rem; color: var(--public-green-dark); font-size: 1.08rem; font-weight: 800; }
    .public-service-card p { margin: 0 0 .8rem; color: var(--public-muted); font-size: .92rem; }
    .public-service-requirements { margin: 0 0 1rem; padding-left: 1.2rem; color: var(--public-text); font-size: .88rem; }
    .public-service-requirements li + li { margin-top: .2rem; }
    .public-service-meta { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .85rem; }
    .public-service-meta span { padding: .25rem .55rem; border-radius: 999px; background: var(--public-green-soft); color: var(--public-green-dark); font-size: .78rem; font-weight: 700; }
    .public-service-apply {
        display: inline-flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        margin-top: auto;
        padding: .55rem .9rem;
        border: 1px solid var(--public-green-dark);
        border-radius: 10px;
        background: var(--public-green-dark);
        color: #fff;
        font-weight: 700;
        text-decoration: none;
    }
    .public-service-apply:hover, .public-service-apply:focus-visible { background: var(--public-green); color: #fff; }
    .public-services-empty { padding: 1rem 1.2rem; border: 1px solid var(--public-border); border-radius: 14px; background: #fff; color: var(--public-muted); }
</style>

@include('includes.public-page-theme')

<section class="page-hero">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}"><i class="bi bi-house-door-fill" style="font-size:.85rem;color:inherit;"></i> Home</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Services</span>
        </nav>
        <div class="mb-2">
            <span class="portal-chip d-inline-flex align-items-center gap-2">
                <i class="bi bi-journal-bookmark-fill"></i>
                Laws & Privileges
            </span>
        </div>
        <h1 class="fw-extrabold text-dark tracking-tight mb-2">Senior Citizen Laws &amp; Privileges</h1>
        <p class="text-secondary mb-0 mx-auto" style="max-width: 560px; font-size: 1rem;">
            Mga batas, benepisyo, at pribilehiyong para sa mga rehistradong senior citizen ng Bansud, Oriental Mindoro.
        </p>
    </div>
</section>

<section class="page-highlights" aria-label="Key privileges">
    <div class="page-highlight">
        <span class="page-highlight-icon"><i class="bi bi-percent"></i></span>
        <div><strong>20% Discount</strong><span>Gamot, pagkain, pamasahe at iba pa</span></div>
    </div>
    <div class="page-highlight">
        <span class="page-highlight-icon"><i class="bi bi-receipt-cutoff"></i></span>
        <div><strong>12% VAT Exempt</strong><span>Sa mga may 20% discount</span></div>
    </div>
    <div class="page-highlight">
        <span class="page-highlight-icon"><i class="bi bi-heart-pulse-fill"></i></span>
        <div><strong>PhilHealth</strong><span>Awtomatikong miyembro sa edad 60</span></div>
    </div>
    <div class="page-highlight">
        <span class="page-highlight-icon"><i class="bi bi-lightning-charge-fill"></i></span>
        <div><strong>5% Discount</strong><span>Tubig at kuryente (nasa pangalan ng senior)</span></div>
    </div>
</section>

<section class="container py-5" aria-labelledby="publicServicesTitle">
    <div class="public-services-heading">
        <h2 id="publicServicesTitle" class="section-title mb-2">OSCA Services</h2>
        <p class="text-secondary mb-0">Mga aktibong serbisyo at requirements na kasalukuyang nakalista sa OSCA Bansud. Mag-sign in bilang senior para makapag-apply.</p>
    </div>

    @forelse($publicServiceClasses as $class)
        <section class="public-service-category" aria-labelledby="publicServiceClass{{ $class['id'] }}">
            <h3 id="publicServiceClass{{ $class['id'] }}" class="public-service-category-title">
                <span class="public-service-category-icon" aria-hidden="true"><i class="bi {{ $class['icon'] }}"></i></span>
                {{ $class['name'] }}
            </h3>
            @if($class['description'])
                <p class="text-secondary mb-3">{{ $class['description'] }}</p>
            @endif
            <div class="row g-3">
                @foreach($class['services'] as $slug => $service)
                    <div class="col-md-6 col-xl-4">
                        <article class="public-service-card">
                            <h4>{{ $service['title'] }}</h4>
                            @if($service['description'])
                                <p>{{ $service['description'] }}</p>
                            @endif
                            <div class="public-service-meta">
                                @if(!empty($service['subclass']))<span>{{ $service['subclass'] }}</span>@endif
                                @if(!empty($service['age_label']) && $service['age_label'] !== 'All ages')<span>Edad: {{ $service['age_label'] }}</span>@endif
                            </div>
                            @if(!empty($service['requirements']))
                                <strong class="small mb-1">Requirements</strong>
                                <ul class="public-service-requirements">
                                    @foreach($service['requirements'] as $requirement)
                                        <li>{{ $requirement }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="small">Kumpirmahin sa OSCA ang requirements bago mag-apply.</p>
                            @endif
                            <a class="public-service-apply" href="{{ route('senior.login.form') }}" aria-label="Mag-log in para mag-apply sa {{ $service['title'] }}">
                                Apply <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <p class="public-services-empty">Wala pang aktibong serbisyo na nakalista. Kontakin ang OSCA Bansud para sa pinakabagong impormasyon.</p>
    @endforelse
</section>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <h3 class="section-title d-flex align-items-center gap-2">
                <i class="bi bi-journal-text text-success"></i> Republic Acts
            </h3>

            <div class="info-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 bg-success bg-opacity-10 text-success">
                            <i class="bi bi-shield-check fs-5" style="color: var(--brand-green);"></i>
                        </span>
                        <h5 class="fw-bold text-dark m-0 fs-5">Benefits & Privileges under RA 9994</h5>
                    </div>
                    <span class="ra-badge">Republic Act No. 9994</span>
                </div>

                <p class="text-secondary small mb-4">Opisyal na benepisyo at pribilehiyo para sa mga rehistradong Senior Citizens:</p>

                <div class="row g-3 mb-4">
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>Free medical/dental, diagnostic & laboratory services in government facilities</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>20% discount on medicines (no purchase booklet needed since DOH AO 2024-0017; bring your ID and prescription)</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>20% discount in hotels, restaurants & recreation centers</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>20% discount in theaters, cinemas & concert halls</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>20% discount on medical/dental services in private facilities</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>20% discount on domestic air, sea & land transport fares</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>5% discount on basic necessities & prime commodities (up to ₱125 a week; bring your purchase booklet)</span></div></div>
                    <div class="col-md-6"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>12% VAT exemption on goods & services entitled to 20% discount</span></div></div>
                    <div class="col-12"><div class="benefit-card"><i class="bi bi-check-circle-fill"></i><span>5% discount on monthly water & electricity (meter under the senior’s name, up to 100 kWh and 30 m³ a month)</span></div></div>
                </div>

                <div class="notice-box">
                    <div class="d-flex align-items-start gap-2 small text-danger fw-semibold mb-1">
                        <i class="bi bi-exclamation-triangle-fill mt-1 fs-6"></i>
                        <span>Notice: Persons and corporations violating RA 9994 shall be penalized.</span>
                    </div>
                    <div class="d-flex align-items-start gap-2 small text-secondary">
                        <i class="bi bi-info-circle-fill mt-1 fs-6"></i>
                        <span>For exclusive use of senior citizens only. Abuse of privileges is punishable by law.</span>
                    </div>
                </div>
            </div>

            <div class="info-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="fw-bold text-dark m-0 fs-5 d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text text-success"></i>
                        The Original Senior Citizens Act
                    </h5>
                    <span class="ra-badge">Republic Act No. 7432</span>
                </div>
                <p class="text-secondary small mb-0 mt-2" style="line-height: 1.6;">
                    Nagpasimula ng pagtatatag ng Office for Senior Citizens Affairs (OSCA) sa bawat munisipyo upang masiguro ang sapat na pagkalinga at tulong mula sa pamahalaan.
                </p>
            </div>

            <div class="info-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="fw-bold text-dark m-0 fs-5 d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text text-success"></i>
                        Mandatory PhilHealth Coverage Act
                    </h5>
                    <span class="ra-badge">Republic Act No. 10645</span>
                </div>
                <p class="text-secondary small mb-0 mt-2" style="line-height: 1.6;">
                    Nag-aamyenda sa RA 7432 upang awtomatikong maging miyembro ng PhilHealth ang lahat ng mamamayang Pilipino na may edad 60 pataas.
                </p>
            </div>
        </div>

        <div class="col-lg-4">
            <h3 class="section-title d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill text-success"></i> OSCA's Role
            </h3>

            <div class="sidebar-card p-4 mb-4">
                <h6 class="fw-bold text-uppercase mb-3 d-flex align-items-center gap-2" style="color: var(--brand-green); font-size: 0.85rem; letter-spacing: 0.5px;">
                    <i class="bi bi-flag-fill"></i> OSCA Bansud Mission
                </h6>
                <p class="text-secondary small mb-0" style="text-align: justify; line-height: 1.7;">
                    Ang OSCA ay nakatuon sa pagpaplano, pagpapatupad, at pagsubaybay ng mga programa para sa kapakanan ng mga senior citizen sa Bansud. Sila ang nagbibigay ng OSCA ID at purchase booklet, nag-iingat ng listahan ng mga senior, at tumutulong sa pag-apply sa mga programang pinansyal at medikal ng munisipyo, probinsya at mga ahensya gaya ng DSWD at NCSC.
                </p>
            </div>

            <div class="info-card p-4">
                <h5 class="fw-bold text-dark mb-4 fs-6 d-flex align-items-center gap-2">
                    <i class="bi bi-telephone-inbound-fill text-success"></i> Contact OSCA
                </h5>

                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-geo-alt-fill"></i></div>
                    <div>
                        <strong class="text-dark d-block mb-1">Office</strong>
                        Municipal Hall Compound, Bansud, Oriental Mindoro
                    </div>
                </div>

                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-envelope-fill"></i></div>
                    <div>
                        <strong class="text-dark d-block mb-1">Email Address</strong>
                        osca.bansud@gmail.com
                    </div>
                </div>

                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-clock-fill"></i></div>
                    <div>
                        <strong class="text-dark d-block mb-1">Office Hours</strong>
                        Lunes – Biyernes<br>8:00 AM – 5:00 PM
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('includes.footer')
