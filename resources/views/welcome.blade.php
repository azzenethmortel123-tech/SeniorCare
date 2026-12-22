@include('includes.header')
@php
    // Real services from the database, grouped by classification (only the ones seniors can see).
    $landingServices = collect(\App\Services\ServiceCatalog::all());
    $landingClasses = collect(\App\Services\ServiceCatalog::classifications())
        ->map(fn ($class) => $class + ['services' => $landingServices->where('classification_id', $class['id'])->pluck('title')->values()])
        ->filter(fn ($class) => $class['services']->isNotEmpty())
        ->values();
    $landingFeatures = [
        ['01', 'Senior Registration', 'Register new members and keep personal details and OSCA IDs up to date.'],
        ['02', 'E-Services', 'Apply for incentives, the Social Pension and other services online, and track each request.'],
        ['03', 'Quarterly Health Records', 'Track check-ups every quarter so care is never missed.'],
        ['04', 'Assistance History', 'See every benefit received, with dates and status, in one timeline.'],
        ['05', 'Decision Support', 'Helps OSCA prioritize who needs assistance most, based on clear criteria.'],
        ['06', 'Chatbot Support', 'Quick answers to common questions, any time of day.'],
    ];
    $landingSteps = [
        ['1', 'Register', 'Create a senior profile at the OSCA office or online with your barangay.'],
        ['2', 'Request', 'Apply for assistance or services and upload the needed documents.'],
        ['3', 'Receive', 'Get updates on your request and claim your assistance on schedule.'],
    ];
    // Helpful Links: set by the System Admin in System Settings → Helpful Links.
    $helpfulLinks = rescue(fn () => \App\Services\PublicLinks::all(), [], false);
    // Vision and Mission: written by the System Admin (General Settings); hidden until filled in.
    $officeVision = trim((string) \App\Services\SystemSettingsService::get('office_vision'));
    $officeMission = trim((string) \App\Services\SystemSettingsService::get('office_mission'));
    // OSCA leaders (System Admin → About OSCA Members), shown as polaroids.
    $landingLeaders = rescue(function () {
        $members = \App\Services\OscaDirectory::officeMembers();

        return $members->get('executive', collect())->concat($members->get('office_leader', collect()))->values();
    }, collect(), false);
@endphp

<style>
    .lp { overflow: hidden; }
    .lp-wrap { max-width: 1240px; margin: 0 auto; padding-left: 32px; padding-right: 32px; }
    .lp-kicker { color: var(--pub-gold-text); font-size: 12px; letter-spacing: 3px; text-transform: uppercase; }
    .lp-h2 { margin: 0; color: var(--pub-green); font-size: clamp(2.1rem, 1.4rem + 2.4vw, 3.25rem); line-height: 1.05; }

    /* Hero: the office photo fills the band; a forest-green gradient from the upper left keeps the text readable */
    .lp-hero { position: relative; isolation: isolate; overflow: hidden; background: var(--pub-green); }
    .lp-hero-bg { position: absolute; inset: 0; z-index: -2; width: 100%; height: 100%; object-fit: cover; object-position: center 40%; }
    .lp-hero::before { position: absolute; inset: 0; z-index: -1; content: "";
        background:
            linear-gradient(160deg, rgba(12, 44, 31, .96) 0%, rgba(18, 59, 42, .88) 32%, rgba(18, 59, 42, .55) 58%, rgba(18, 59, 42, .12) 85%, rgba(18, 59, 42, 0) 100%),
            linear-gradient(0deg, rgba(12, 44, 31, .55) 0%, rgba(12, 44, 31, 0) 35%); }
    .lp-hero-inner { position: relative; display: flex; min-height: clamp(560px, 78vh, 760px); align-items: center; padding-top: 72px; padding-bottom: 88px; }
    .lp-hero-text { display: flex; max-width: 640px; flex-direction: column; gap: 24px; min-width: 0; }
    .lp-badge { display: flex; align-self: flex-start; gap: 10px; align-items: center; padding: 10px 18px; border: 1px solid rgba(247, 243, 233, .35); border-radius: 999px; background: rgba(12, 44, 31, .45); color: var(--pub-cream); font-size: 12px; font-weight: 700; letter-spacing: 2px; backdrop-filter: blur(4px); }
    .lp-badge i { color: var(--pub-gold); }
    .lp-hero h1 { margin: 0; color: #fff; font-size: clamp(2.4rem, 1.4rem + 3.6vw, 4.2rem); line-height: 1.06; letter-spacing: 0; text-shadow: 0 2px 18px rgba(0, 0, 0, .25); }
    .lp-hero h1 span { white-space: nowrap; color: var(--pub-gold); }
    .lp-lead { max-width: 540px; margin: 0; color: #EAE3D2; font-size: 19px; line-height: 1.65; }
    .lp-actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .lp-btn { display: inline-flex; gap: 10px; align-items: center; min-height: 56px; padding: 0 26px; border: 1px solid #D6CFBE; border-radius: 14px; background: var(--pub-card); color: var(--pub-green); font-size: 16px; font-weight: 700; text-decoration: none; }
    .lp-btn:hover { border-color: var(--pub-gold); color: var(--pub-green); }
    .lp-btn.is-primary { border-color: var(--pub-green); background: var(--pub-green); color: var(--pub-cream); }
    .lp-btn.is-primary i { color: var(--pub-gold); }
    .lp-btn.is-primary:hover { background: var(--os-forest-hover); color: var(--pub-cream); }
    .lp-hero .lp-btn { border-color: rgba(247, 243, 233, .55); background: rgba(12, 44, 31, .35); color: #fff; backdrop-filter: blur(4px); }
    .lp-hero .lp-btn:hover { border-color: #fff; background: rgba(12, 44, 31, .6); color: #fff; }
    .lp-hero .lp-btn.is-primary { border-color: var(--pub-cream); background: var(--pub-cream); color: var(--pub-green); }
    .lp-hero .lp-btn.is-primary i { color: var(--pub-green-2); }
    .lp-hero .lp-btn.is-primary:hover { background: #fff; color: var(--pub-green); }
    .lp-btn[hidden] { display: none !important; }
    button.lp-btn { font-family: inherit; cursor: pointer; }
    .lp-trust { display: flex; flex-wrap: wrap; gap: 24px; padding-top: 18px; border-top: 1px solid rgba(247, 243, 233, .2); color: #EAE3D2; font-size: 15px; font-weight: 600; }
    .lp-trust span { display: flex; gap: 8px; align-items: center; }
    .lp-trust i { color: var(--pub-gold); }
    .lp-place { position: absolute; right: 32px; bottom: 24px; display: flex; gap: 10px; align-items: center; padding: 10px 16px; border-radius: 12px; background: rgba(12, 44, 31, .6); color: #fff; font-size: 14px; backdrop-filter: blur(4px); }
    .lp-place i { color: var(--pub-gold); }
    .lp-place strong { display: block; font-size: 15px; }
    .lp-place small { color: #EAE3D2; }

    /* Sections */
    .lp-section { padding-top: 112px; padding-bottom: 96px; }
    .lp-section-head { display: flex; flex-wrap: wrap; gap: 24px; align-items: flex-end; justify-content: space-between; margin-bottom: 48px; }
    .lp-section-head > div { display: flex; flex-direction: column; gap: 12px; max-width: 620px; }
    .lp-section-head p { max-width: 380px; margin: 0; color: var(--pub-muted); font-size: 16px; line-height: 1.6; }
    .lp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr)); gap: 20px; }
    .lp-card { display: flex; flex-direction: column; gap: 14px; padding: 32px; border: 1px solid var(--pub-line); border-radius: 20px; background: var(--pub-card); }
    .lp-card-num { color: var(--pub-gold-text); font-family: var(--pub-serif); font-size: 34px; line-height: 1; }
    .lp-card h3 { margin: 0; color: var(--pub-green); font-size: 26px; }
    .lp-card p { margin: 0; color: var(--pub-muted); font-size: 15px; line-height: 1.6; }

    /* Helpful links */
    #links { scroll-margin-top: 96px; }
    .lp-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(320px, 100%), 1fr)); gap: 16px; }
    .lp-linkcard { display: flex; gap: 18px; align-items: flex-start; padding: 24px 26px; border: 1px solid var(--pub-line); border-radius: 18px; background: var(--pub-card); color: inherit; text-decoration: none; transition: border-color .15s ease, transform .15s ease; }
    .lp-linkcard:hover, .lp-linkcard:focus-visible { border-color: var(--pub-gold); color: inherit; transform: translateY(-2px); }
    .lp-linkcard .lp-class-icon { width: 52px; height: 52px; }
    .lp-linkcard strong { display: block; color: var(--pub-green); font-family: var(--pub-serif); font-size: 24px; font-weight: 600; line-height: 1.15; }
    .lp-linkcard p { margin: 6px 0 10px; color: var(--pub-muted); font-size: 16px; line-height: 1.55; }
    .lp-linkcard small { display: inline-flex; gap: 6px; align-items: center; color: var(--pub-gold-text); font-size: 15px; font-weight: 600; word-break: break-all; }

    /* Real services */
    .lp-services { margin-top: 56px; }
    .lp-services-title { display: flex; flex-wrap: wrap; gap: 12px; align-items: baseline; justify-content: space-between; margin-bottom: 20px; }
    .lp-services-title h3 { margin: 0; color: var(--pub-green); font-size: 30px; }
    .lp-class { gap: 16px; }
    .lp-class-head { display: flex; gap: 14px; align-items: center; }
    .lp-class-icon { display: grid; flex: none; width: 48px; height: 48px; place-items: center; border-radius: 14px; background: var(--pub-green); color: var(--pub-gold); font-size: 22px; }
    .lp-class ul { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; list-style: none; }
    .lp-class li { display: flex; gap: 8px; color: var(--os-text); font-size: 15px; }
    .lp-class li::before { content: ''; flex: none; width: 6px; height: 6px; margin-top: 9px; border-radius: 50%; background: var(--pub-gold); }
    .lp-link { display: inline-flex; gap: 6px; align-items: center; color: var(--pub-gold-text); font-weight: 600; text-decoration: underline; text-underline-offset: 4px; }

    /* How it works */
    .lp-how { border-top: 1px solid var(--os-beige); border-bottom: 1px solid var(--os-beige); background: var(--os-beige); }
    .lp-how-inner { display: flex; flex-direction: column; gap: 48px; padding-top: 96px; padding-bottom: 96px; }
    .lp-center { display: flex; flex-direction: column; gap: 12px; align-items: center; text-align: center; }
    .lp-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr)); gap: 40px; }
    .lp-step { display: flex; flex-direction: column; gap: 14px; align-items: center; text-align: center; }
    .lp-step-num { display: grid; width: 64px; height: 64px; place-items: center; border-radius: 50%; background: var(--pub-green); color: var(--pub-gold); font-family: var(--pub-serif); font-size: 28px; }
    .lp-step h3 { margin: 0; color: var(--pub-green); font-size: 26px; }
    .lp-step p { max-width: 320px; margin: 0; color: var(--pub-muted); font-size: 15px; line-height: 1.6; }
    .lp-events { padding-top: 64px; }
    .lp-events .osca-ev { margin: 0; }

    /* Assistant */
    .lp-assist { display: flex; flex-wrap: wrap; gap: 48px; align-items: center; padding: 64px; border-radius: 32px; background: var(--pub-green); }
    .lp-assist-text { display: flex; flex: 1 1 380px; flex-direction: column; gap: 20px; min-width: 0; }
    .lp-assist-text .lp-kicker { color: var(--pub-gold); }
    .lp-assist-text h2 { margin: 0; color: var(--pub-cream); font-size: clamp(2rem, 1.4rem + 2vw, 3rem); line-height: 1.08; }
    .lp-assist-text p { margin: 0; color: #E2DCCB; font-size: 16px; line-height: 1.65; }
    .lp-assist-text a { align-self: flex-start; padding: 16px 28px; border-radius: 999px; background: var(--pub-cream); color: var(--pub-green); font-size: 15px; font-weight: 600; text-decoration: none; }
    .lp-chat { display: flex; flex: 1 1 360px; flex-direction: column; gap: 12px; min-width: 0; padding: 24px; border-radius: 20px; background: var(--pub-cream); }
    .landing-chat-message { align-self: flex-start; max-width: 88%; padding: 12px 16px; border: 1px solid var(--pub-line); border-radius: 16px 16px 16px 4px; background: var(--pub-card); color: var(--pub-ink); font-size: 14px; line-height: 1.5; }
    .landing-chat-message.user { align-self: flex-end; border-color: var(--pub-green); border-radius: 16px 16px 4px 16px; background: var(--pub-green); color: var(--pub-cream); }
    .landing-chat-message a { color: var(--pub-gold-text) !important; }
    .lp-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .landing-chat-question { padding: 7px 12px; border: 1px solid #D6CFBE; border-radius: 999px; background: var(--pub-card); color: var(--pub-green); font-size: 13px; font-weight: 500; }
    .landing-chat-question:hover { border-color: var(--pub-gold); }
    .lp-chat-label { margin-top: 4px; color: var(--pub-muted); font-size: 13px; font-weight: 700; }
    .lp-chat-open { display: flex; gap: 8px; align-items: center; width: 100%; min-height: 50px; padding: 0 16px; border: 1px solid #D6CFBE; border-radius: 999px; background: #fff; color: var(--pub-muted); font: inherit; font-size: 15px; text-align: left; cursor: text; }
    .lp-chat-open:hover { border-color: var(--pub-gold); }
    .lp-chat-open i { color: var(--pub-green); }

    /* Vision and Mission */
    .lp-vm { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(340px, 100%), 1fr)); gap: 20px; }
    .lp-vm-card { display: flex; flex-direction: column; gap: 14px; padding: 40px; border: 1px solid var(--pub-line); border-radius: 24px; background: var(--pub-card); }
    .lp-vm-card.is-dark { border-color: var(--pub-green); background: var(--pub-green); }
    .lp-vm-card .lp-vm-icon { display: grid; width: 56px; height: 56px; place-items: center; border-radius: 16px; background: var(--os-gold-soft); color: var(--pub-gold-text); font-size: 26px; }
    .lp-vm-card.is-dark .lp-vm-icon { background: rgba(247, 243, 233, .12); color: var(--pub-gold); }
    .lp-vm-card h3 { margin: 0; color: var(--pub-green); font-size: 28px; }
    .lp-vm-card.is-dark h3 { color: var(--pub-cream); }
    .lp-vm-card p { margin: 0; color: var(--pub-ink); font-size: 18px; line-height: 1.7; }
    .lp-vm-card.is-dark p { color: #EAE3D2; }

    /* Leaders (polaroids) */
    .lp-leaders { border-top: 1px solid var(--os-beige); background: #fff; }
    .lp-leaders-inner { display: flex; flex-direction: column; gap: 48px; padding-top: 96px; padding-bottom: 96px; }
    .lp-leaders .osca-polaroid-grid { max-width: 1040px; margin: 0 auto; }

    /* Closing */
    .lp-closing { display: flex; flex-direction: column; gap: 20px; align-items: center; max-width: 900px; margin: 0 auto; padding: 0 32px 112px; text-align: center; }
    .lp-closing .lp-line { width: 64px; height: 1px; background: var(--pub-gold); }
    .lp-closing p { max-width: 600px; margin: 0; color: var(--pub-muted); font-size: 17px; line-height: 1.6; }
    .lp-pill { padding: 16px 30px; border: 1px solid var(--pub-green); border-radius: 999px; color: var(--pub-green); font-size: 15px; font-weight: 500; text-decoration: none; }
    .lp-pill.is-solid { background: var(--pub-green); color: var(--pub-cream); font-weight: 600; }

    @media (max-width: 767px) {
        .lp-wrap { padding-left: 16px; padding-right: 16px; }
        .lp-hero::before { background: linear-gradient(180deg, rgba(12, 44, 31, .94) 0%, rgba(18, 59, 42, .86) 55%, rgba(18, 59, 42, .55) 100%); }
        .lp-hero-inner { min-height: 0; padding-top: 48px; padding-bottom: 96px; }
        .lp-hero .lp-btn { min-height: 52px; padding: 0 20px; }
        .lp-place { right: 16px; bottom: 16px; left: 16px; }
        .lp-section { padding-top: 72px; padding-bottom: 64px; }
        .lp-how-inner { padding-top: 64px; padding-bottom: 64px; }
        .lp-assist { padding: 32px 20px; border-radius: 24px; }
        .lp-card { padding: 24px; }
        .lp-btn { padding: 15px 20px; }
        .lp-closing { padding: 0 16px 80px; }
        .lp-vm-card { padding: 28px 24px; }
        .lp-vm-card p { font-size: 17px; }
        .lp-leaders-inner { padding-top: 64px; padding-bottom: 64px; }
    }
</style>

<div class="lp">
    <section id="top" class="lp-hero">
        {{-- The photo is set by the System Admin (General Settings → Home Page Photo). --}}
        <img class="lp-hero-bg" src="{{ \App\Services\SystemSettingsService::landingHeroUrl() }}" alt="" fetchpriority="high">
        <div class="lp-wrap lp-hero-inner">
            <div class="lp-hero-text">
                <span class="lp-badge"><i class="bi bi-shield-check" aria-hidden="true"></i>OSCA BANSUD · BANSUD, ORIENTAL MINDORO</span>
                <h1>SeniorCare <span>E-Services</span> System.</h1>
                <p class="lp-lead">Mag-register, alamin ang mga serbisyo, at makipag-ugnayan sa OSCA sa iisang ligtas at madaling gamiting portal.</p>
                <div class="lp-actions">
                    <a href="{{ route('senior.register') }}" class="lp-btn is-primary"><i class="bi bi-person-plus" aria-hidden="true"></i>Register Now</a>
                    <a href="{{ route('login.choice') }}" class="lp-btn"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>Log In</a>
                    <a href="#assist" class="lp-btn" data-assistant-ask=""><i class="bi bi-chat-dots" aria-hidden="true"></i>Ask a Question</a>
                    {{-- Shown only when this phone or computer can install the site as an app (assets/js/osca-pwa.js). --}}
                    <button type="button" class="lp-btn" data-pwa-install hidden><i class="bi bi-phone" aria-hidden="true"></i>Install the App</button>
                    <a href="#" class="lp-btn" data-pwa-apk hidden><i class="bi bi-android2" aria-hidden="true"></i>Install the App</a>
                </div>
                <div class="lp-trust">
                    <span><i class="bi bi-check-circle" aria-hidden="true"></i>Official OSCA Portal</span>
                    <span><i class="bi bi-lock" aria-hidden="true"></i>Data Privacy Protected</span>
                </div>
            </div>
        </div>
        <div class="lp-place"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span><strong>OSCA Bansud Office</strong><small>Poblacion, Bansud, Oriental Mindoro</small></span></div>
    </section>

    @if($officeVision !== '' || $officeMission !== '')
        <section id="vision-mission" class="lp-wrap lp-section" aria-labelledby="vmTitle">
            <div class="lp-section-head">
                <div>
                    <span class="lp-kicker">OSCA Bansud</span>
                    <h2 class="lp-h2" id="vmTitle">Vision and Mission</h2>
                </div>
                <p>Ang layunin at direksyon ng Office for Senior Citizens Affairs ng Bansud.</p>
            </div>
            <div class="lp-vm">
                @if($officeVision !== '')
                    <article class="lp-vm-card is-dark">
                        <span class="lp-vm-icon" aria-hidden="true"><i class="bi bi-eye"></i></span>
                        <h3>Vision</h3>
                        <p>{!! nl2br(e($officeVision)) !!}</p>
                    </article>
                @endif
                @if($officeMission !== '')
                    <article class="lp-vm-card">
                        <span class="lp-vm-icon" aria-hidden="true"><i class="bi bi-flag"></i></span>
                        <h3>Mission</h3>
                        <p>{!! nl2br(e($officeMission)) !!}</p>
                    </article>
                @endif
            </div>
        </section>
    @endif

    <section id="services" class="lp-wrap lp-section">
        <div class="lp-section-head">
            <div>
                <span class="lp-kicker">Services</span>
                <h2 class="lp-h2">Everything OSCA offers, in one trusted place.</h2>
            </div>
            <p>Designed for seniors, their families, and the staff who serve them across every barangay.</p>
        </div>
        <div class="lp-grid">
            @foreach($landingFeatures as [$num, $title, $text])
                <div class="lp-card">
                    <span class="lp-card-num">{{ $num }}</span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </div>
            @endforeach
        </div>

        @if($landingClasses->isNotEmpty())
            <div class="lp-services">
                <div class="lp-services-title">
                    <h3>Services you can apply for</h3>
                    <a href="{{ url('services') }}" class="lp-link">See all services and requirements <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="lp-grid">
                    @foreach($landingClasses as $class)
                        <div class="lp-card lp-class">
                            <div class="lp-class-head">
                                <span class="lp-class-icon" aria-hidden="true"><i class="bi {{ $class['icon'] }}"></i></span>
                                <h3>{{ $class['name'] }}</h3>
                            </div>
                            @if($class['description'])<p>{{ $class['description'] }}</p>@endif
                            <ul>
                                @foreach($class['services']->take(5) as $serviceTitle)<li>{{ $serviceTitle }}</li>@endforeach
                            </ul>
                            @if($class['services']->count() > 5)<small class="text-muted">and {{ $class['services']->count() - 5 }} more</small>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <section id="how" class="lp-how">
        <div class="lp-wrap lp-how-inner">
            <div class="lp-center">
                <span class="lp-kicker">How it works</span>
                <h2 class="lp-h2">Three simple steps</h2>
            </div>
            <div class="lp-steps">
                @foreach($landingSteps as [$num, $title, $text])
                    <div class="lp-step">
                        <span class="lp-step-num">{{ $num }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if($landingLeaders->isNotEmpty())
        <section id="leaders" class="lp-leaders" aria-labelledby="leadersTitle">
            <div class="lp-wrap lp-leaders-inner">
                <div class="lp-center">
                    <span class="lp-kicker">Our OSCA</span>
                    <h2 class="lp-h2" id="leadersTitle">Ang ating mga namumuno</h2>
                    <a href="{{ url('osca') }}" class="lp-link">Tingnan ang lahat ng opisyal at kawani <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="osca-polaroid-grid is-center">
                    @foreach($landingLeaders as $leader)
                        @include('partials.osca_polaroid', ['name' => $leader->member_name, 'role' => $leader->position, 'photo' => $leader->photo_url, 'icon' => $leader->group_key === 'executive' ? 'bi-person-badge-fill' : 'bi-person-fill', 'featured' => $leader->group_key === 'executive'])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if(isset($eventHistory) && $eventHistory->isNotEmpty())
        <section class="lp-wrap lp-events" aria-label="Events">
            @include('partials.event_carousel', ['events' => $eventHistory])
        </section>
    @endif

    <section id="assist" class="lp-wrap lp-section">
        <div class="lp-assist">
            <div class="lp-assist-text">
                <span class="lp-kicker">SeniorCare Assistant</span>
                <h2>Questions? Ask anytime — in English or Tagalog.</h2>
                <p>Our assistant answers common OSCA Bansud questions using the current office directory, service list, and published office information.</p>
                <a href="#assist" data-assistant-ask="">Start a conversation</a>
            </div>
            {{-- One assistant for the whole site: these open the SeniorCare Assistant (partials/help_widget). --}}
            <div class="lp-chat" aria-label="SeniorCare Assistant">
                <div class="landing-chat-message">Magandang araw po! Ako ang SeniorCare Assistant. Puwede kayong magtanong tungkol sa registration, mga serbisyo at requirements, status ng request, OSCA ID, at oras at lokasyon ng OSCA Office.</div>
                <span class="lp-chat-label">Subukang itanong:</span>
                <div class="lp-chips" aria-label="Common questions">
                    <button type="button" class="landing-chat-question" data-assistant-ask="Paano magparehistro?">Paano magparehistro?</button>
                    <button type="button" class="landing-chat-question" data-assistant-ask="Sino ang puwedeng magparehistro?">Sino ang puwedeng magparehistro?</button>
                    <button type="button" class="landing-chat-question" data-assistant-ask="Service requirements">Service requirements</button>
                    <button type="button" class="landing-chat-question" data-assistant-ask="Status ng aking request">Status ng aking request</button>
                    <button type="button" class="landing-chat-question" data-assistant-ask="Nakalimutan ko ang password">Nakalimutan ang password</button>
                    <button type="button" class="landing-chat-question" data-assistant-ask="Saan ang OSCA Office at anong oras bukas?">Oras at lokasyon ng OSCA</button>
                </div>
                <button type="button" class="lp-chat-open" data-assistant-ask=""><i class="bi bi-chat-dots" aria-hidden="true"></i> I-type ang inyong tanong…</button>
                <small class="text-muted">Mga sagot mula sa OSCA system data, hindi sa external AI. Huwag maglagay ng password, ID number, o sensitibong personal na detalye.</small>
            </div>
        </div>
    </section>

    @if(!empty($helpfulLinks))
        <section id="links" class="lp-wrap lp-section" aria-labelledby="helpfulLinksTitle">
            <div class="lp-section-head">
                <div>
                    <span class="lp-kicker">Helpful Links</span>
                    <h2 class="lp-h2" id="helpfulLinksTitle">Mga babasahin para sa senior</h2>
                </div>
                <p>Mga opisyal na website ng gobyerno at iba pang ahensya. Magbubukas ang bawat link sa bagong tab.</p>
            </div>
            <div class="lp-links">
                @foreach($helpfulLinks as $helpfulLink)
                    <a class="lp-linkcard" href="{{ $helpfulLink['url'] }}" target="_blank" rel="noopener noreferrer">
                        <span class="lp-class-icon" aria-hidden="true"><i class="bi bi-book"></i></span>
                        <span>
                            <strong>{{ $helpfulLink['title'] }}</strong>
                            @if(filled($helpfulLink['description'] ?? null))<p>{{ $helpfulLink['description'] }}</p>@endif
                            <small>{{ \App\Services\PublicLinks::host($helpfulLink['url']) }} <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="visually-hidden"> (bubukas sa bagong tab)</span></small>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="lp-closing">
        <span class="lp-line"></span>
        <h2 class="lp-h2">Serving the seniors of Bansud with respect.</h2>
        <p>Visit the OSCA office or register online to get started. Family members may assist with the application.</p>
        <div class="lp-actions justify-content-center">
            <a href="{{ route('senior.register') }}" class="lp-pill is-solid">Register online</a>
            <a href="#contact" class="lp-pill">Visit the office</a>
        </div>
    </section>
</div>


@include('includes.footer')
