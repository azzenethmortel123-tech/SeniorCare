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
        ['02', 'E-Services', 'Request pensions, aid and certificates online without a long queue.'],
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
@endphp

<style>
    .lp { overflow: hidden; }
    .lp-wrap { max-width: 1240px; margin: 0 auto; padding-left: 32px; padding-right: 32px; }
    .lp-kicker { color: var(--pub-gold-text); font-size: 12px; letter-spacing: 3px; text-transform: uppercase; }
    .lp-h2 { margin: 0; color: var(--pub-green); font-size: clamp(2.1rem, 1.4rem + 2.4vw, 3.25rem); line-height: 1.05; }

    /* Hero */
    .lp-hero { position: relative; }
    .lp-hero-ring { position: absolute; top: -220px; right: -180px; width: 760px; height: 760px; border: 90px solid rgba(201, 162, 74, .10); border-radius: 50%; pointer-events: none; }
    .lp-hero-inner { position: relative; display: flex; flex-wrap: wrap; gap: 56px; align-items: center; padding-top: 88px; padding-bottom: 104px; }
    .lp-hero-text { display: flex; flex: 1 1 520px; flex-direction: column; gap: 26px; min-width: 0; }
    .lp-badge { display: flex; align-self: flex-start; gap: 10px; align-items: center; padding: 10px 18px; border: 1px solid #e2d6b8; border-radius: 999px; background: var(--pub-card); color: var(--pub-green); font-size: 12px; font-weight: 600; letter-spacing: 2px; }
    .lp-hero h1 { margin: 0; color: var(--pub-green); font-size: clamp(3rem, 1.6rem + 5vw, 5.75rem); line-height: .98; letter-spacing: -1px; }
    .lp-hero h1 span { background: linear-gradient(transparent 68%, rgba(201, 162, 74, .45) 68%); color: var(--pub-green-2); font-style: italic; }
    .lp-lead { max-width: 560px; margin: 0; color: #4a5547; font-size: 19px; line-height: 1.65; }
    .lp-actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .lp-btn { display: inline-flex; gap: 10px; align-items: center; padding: 18px 26px; border: 1px solid #d8cba9; border-radius: 14px; background: var(--pub-card); color: var(--pub-green); font-size: 16px; font-weight: 600; text-decoration: none; }
    .lp-btn:hover { border-color: var(--pub-gold); color: var(--pub-green); }
    .lp-btn.is-primary { border-color: var(--pub-green); background: var(--pub-green); color: var(--pub-cream); }
    .lp-btn.is-primary i { color: var(--pub-gold); }
    .lp-btn.is-primary:hover { background: #12271b; color: var(--pub-cream); }
    .lp-btn[hidden] { display: none !important; }
    button.lp-btn { font-family: inherit; cursor: pointer; }
    .lp-rule { height: 1px; margin-top: 8px; background: #e2d6b8; }
    .lp-trust { display: flex; flex-wrap: wrap; gap: 28px; color: #3a463c; font-size: 15px; font-weight: 500; }
    .lp-trust span { display: flex; gap: 8px; align-items: center; }
    .lp-trust i { color: var(--pub-green-2); }
    .lp-photo { position: relative; flex: 1 1 400px; min-width: 0; padding-bottom: 48px; }
    .lp-photo img { display: block; box-sizing: border-box; width: 100%; height: 540px; border: 6px solid var(--pub-card); border-radius: 300px 300px 28px 28px; box-shadow: 0 30px 60px -30px rgba(24, 51, 36, .5); object-fit: cover; object-position: center bottom; }
    .lp-photo-card { position: absolute; right: 24px; bottom: 0; left: 24px; display: flex; gap: 16px; align-items: center; padding: 20px 22px; border: 1px solid var(--pub-line); border-radius: 18px; background: var(--pub-card); box-shadow: 0 16px 40px -20px rgba(24, 51, 36, .4); }
    .lp-photo-card .lp-pin { display: grid; flex: none; width: 52px; height: 52px; place-items: center; border-radius: 14px; background: var(--pub-green); color: var(--pub-gold); font-size: 22px; }
    .lp-photo-card strong { display: block; color: var(--pub-green); font-family: var(--pub-serif); font-size: 24px; font-weight: 600; }
    .lp-photo-card small { color: var(--pub-muted); font-size: 15px; }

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
    .lp-class li { display: flex; gap: 8px; color: #3a463c; font-size: 15px; }
    .lp-class li::before { content: ''; flex: none; width: 6px; height: 6px; margin-top: 9px; border-radius: 50%; background: var(--pub-gold); }
    .lp-link { display: inline-flex; gap: 6px; align-items: center; color: var(--pub-gold-text); font-weight: 600; text-decoration: underline; text-underline-offset: 4px; }

    /* How it works */
    .lp-how { border-top: 1px solid #e2d6b8; border-bottom: 1px solid #e2d6b8; background: #efe6d0; }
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
    .lp-assist-text p { margin: 0; color: #d9d2be; font-size: 16px; line-height: 1.65; }
    .lp-assist-text a { align-self: flex-start; padding: 16px 28px; border-radius: 999px; background: var(--pub-gold); color: var(--pub-green); font-size: 15px; font-weight: 600; text-decoration: none; }
    .lp-chat { display: flex; flex: 1 1 360px; flex-direction: column; gap: 12px; min-width: 0; padding: 24px; border-radius: 20px; background: var(--pub-cream); }
    .lp-chat-log { display: flex; flex-direction: column; gap: 12px; max-height: 320px; overflow-y: auto; }
    .landing-chat-message { align-self: flex-start; max-width: 88%; padding: 12px 16px; border: 1px solid var(--pub-line); border-radius: 16px 16px 16px 4px; background: var(--pub-card); color: var(--pub-ink); font-size: 14px; line-height: 1.5; }
    .landing-chat-message.user { align-self: flex-end; border-color: var(--pub-green); border-radius: 16px 16px 4px 16px; background: var(--pub-green); color: var(--pub-cream); }
    .landing-chat-message a { color: var(--pub-gold-text) !important; }
    .lp-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .landing-chat-question { padding: 7px 12px; border: 1px solid #d8cba9; border-radius: 999px; background: var(--pub-card); color: var(--pub-green); font-size: 13px; font-weight: 500; }
    .landing-chat-question:hover { border-color: var(--pub-gold); }
    .lp-chat label { margin-top: 8px; color: var(--pub-muted); font-size: 12px; }
    .lp-chat form { display: flex; gap: 8px; }
    .lp-chat input { flex: 1; min-width: 0; padding: 12px 14px; border: 1px solid #d8cba9; border-radius: 12px; background: var(--pub-card); font: inherit; font-size: 14px; }
    .lp-chat button[type="submit"] { min-height: 44px; padding: 0 18px; border: 0; border-radius: 12px; background: var(--pub-green); color: var(--pub-cream); font-size: 14px; font-weight: 600; }

    /* Closing */
    .lp-closing { display: flex; flex-direction: column; gap: 20px; align-items: center; max-width: 900px; margin: 0 auto; padding: 0 32px 112px; text-align: center; }
    .lp-closing .lp-line { width: 64px; height: 1px; background: var(--pub-gold); }
    .lp-closing p { max-width: 600px; margin: 0; color: var(--pub-muted); font-size: 17px; line-height: 1.6; }
    .lp-pill { padding: 16px 30px; border: 1px solid var(--pub-green); border-radius: 999px; color: var(--pub-green); font-size: 15px; font-weight: 500; text-decoration: none; }
    .lp-pill.is-solid { background: var(--pub-green); color: var(--pub-cream); font-weight: 600; }

    @media (max-width: 767px) {
        .lp-wrap { padding-left: 16px; padding-right: 16px; }
        .lp-hero-inner { gap: 36px; padding-top: 48px; padding-bottom: 64px; }
        .lp-photo img { height: 380px; }
        .lp-section { padding-top: 72px; padding-bottom: 64px; }
        .lp-how-inner { padding-top: 64px; padding-bottom: 64px; }
        .lp-assist { padding: 32px 20px; border-radius: 24px; }
        .lp-card { padding: 24px; }
        .lp-btn { padding: 15px 20px; }
        .lp-closing { padding: 0 16px 80px; }
    }
</style>

<div class="lp">
    <section id="top" class="lp-hero">
        <div class="lp-hero-ring" aria-hidden="true"></div>
        <div class="lp-wrap lp-hero-inner">
            <div class="lp-hero-text">
                <span class="lp-badge"><i class="bi bi-shield" style="color:#7a5c1c" aria-hidden="true"></i>OSCA BANSUD · BANSUD, ORIENTAL MINDORO</span>
                <h1>SeniorCare <span>E-Services</span> System.</h1>
                <p class="lp-lead">Mag-register, alamin ang mga serbisyo, at makipag-ugnayan sa OSCA sa iisang ligtas at madaling gamiting portal.</p>
                <div class="lp-actions">
                    <a href="{{ route('senior.register') }}" class="lp-btn is-primary"><i class="bi bi-person-plus" aria-hidden="true"></i>Register Now</a>
                    <a href="{{ route('login.choice') }}" class="lp-btn">Log In</a>
                    <a href="#assist" class="lp-btn">Ask a Question</a>
                    {{-- Shown only when this phone or computer can install the site as an app (assets/js/osca-pwa.js). --}}
                    <button type="button" class="lp-btn" data-pwa-install hidden><i class="bi bi-phone" aria-hidden="true"></i>Install the App</button>
                    <a href="#" class="lp-btn" data-pwa-apk hidden><i class="bi bi-android2" aria-hidden="true"></i>Android App (APK)</a>
                </div>
                <div class="lp-rule"></div>
                <div class="lp-trust">
                    <span><i class="bi bi-check-circle" aria-hidden="true"></i>Official OSCA Portal</span>
                    <span><i class="bi bi-lock" aria-hidden="true"></i>Data Privacy Protected</span>
                </div>
            </div>
            <div class="lp-photo">
                <img src="{{ asset('assets/img/osca_office.jpg') }}" alt="Bansud Municipal Hall with the Philippine flag">
                <div class="lp-photo-card">
                    <span class="lp-pin" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
                    <span><strong>OSCA Bansud Office</strong><small>Poblacion, Bansud, Oriental Mindoro</small></span>
                </div>
            </div>
        </div>
    </section>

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
                <p>Our chatbot shows the requirements of each service and the status of your own requests, straight from the system.</p>
                <a href="#landingChatInput">Start a conversation</a>
            </div>
            <div class="lp-chat" aria-label="OSCA chatbot">
                <div class="lp-chat-log" id="landingChatMessages" aria-live="polite" aria-atomic="false">
                    <div class="landing-chat-message">Magandang araw po! Maaari kitang gabayan sa registration, requirements, at mga serbisyo ng OSCA. Ano ang maitutulong ko?</div>
                </div>
                <div class="lp-chips" aria-label="Common questions">
                    <button type="button" class="landing-chat-question" data-question="How do I register?">How do I register?</button>
                    <button type="button" class="landing-chat-question" data-guide="requirements">Service requirements</button>
                    <button type="button" class="landing-chat-question" data-guide="status">My request status</button>
                    <button type="button" class="landing-chat-question" data-guide="archived">Archived account</button>
                </div>
                <label for="landingChatInput">Type your question</label>
                <form id="landingChatForm">
                    <input id="landingChatInput" type="text" maxlength="500" placeholder="e.g. Kailan ang next payout?" required>
                    <button type="submit">Send</button>
                </form>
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

<link rel="stylesheet" href="{{ asset('assets/css/osca-guide.css') }}?v=1">
<script src="{{ asset('assets/js/osca-guide.js') }}?v=1"></script>
<script>
    (() => {
        const form = document.getElementById('landingChatForm');
        const input = document.getElementById('landingChatInput');
        const messagesContainer = document.getElementById('landingChatMessages');

        if (!form || !input || !messagesContainer) return;

        // Knowledge base for automated answers
        const answers = [
            {
                keywords: ['register', 'registration', 'mag-register', 'mag register', 'apply', 'application form'],
                text: 'Pindutin ang “Register Now” sa itaas at kumpletuhin ang bawat hakbang. Kailangan ay 60 taong gulang pataas at ihanda ang iyong detalye at dokumento para sa OSCA interview.',
                link: { label: 'Open Registration', url: @json(route('senior.register')) }
            },
            {
                keywords: ['requirement', 'requirements', 'document', 'dokumento', 'valid id', 'interview'],
                text: 'Para sa interview, magdala ng kahit isang valid ID o dokumentong may petsa ng kapanganakan. Tumatanggap ng Philippine National ID/ePhilID, Passport, Driver’s License, Voter’s ID/Certification, UMID/SSS/GSIS ID, Postal ID, PRC ID, NBI Clearance, o Police Clearance. Sundin ang anumang karagdagang tagubilin ng OSCA.',
                link: { label: 'View Registration Steps', url: @json(route('senior.register')) }
            },
            {
                keywords: ['service', 'services', 'serbisyo', 'benefit', 'benepisyo'],
                text: 'Tingnan ang Services page para sa impormasyon tungkol sa mga serbisyo at programang inilaan ng OSCA.',
                link: { label: 'Explore Services', url: @json(url('services')) }
            },
            {
                keywords: ['status', 'pending', 'approved', 'application status', 'application'],
                text: 'Para maprotektahan ang iyong impormasyon, tingnan ang personal na application status pagkatapos mag-log in sa iyong account.',
                link: { label: 'Go to Login', url: @json(route('login.choice')) }
            },
            {
                keywords: ['health profile', 'health', 'kalusugan', 'medical'],
                text: 'Maaaring ilagay at i-update ng naka-login na senior ang Health Profile. Pumunta sa OSCA portal at mag-log in para buksan ito.',
                link: { label: 'Go to Login', url: @json(route('login.choice')) }
            },
            {
                keywords: ['contact', 'office', 'address', 'saan', 'lokasyon'],
                text: 'Matatagpuan ang OSCA sa Poblacion, Bansud, Oriental Mindoro. Para sa kumpirmadong contact details at oras ng opisina, bisitahin ang OSCA information page.',
                link: { label: 'OSCA Information', url: @json(url('osca')) }
            }
        ];

        /**
         * Smoothly scrolls the chat log to the latest message.
         * Respects user preferences for reduced motion.
         */
        function scrollToBottom() {
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            messagesContainer.scrollTo({
                top: messagesContainer.scrollHeight,
                behavior: prefersReducedMotion ? 'auto' : 'smooth'
            });
        }

        /**
         * Creates and appends a chat message bubble with accessible ARIA semantics.
         */
        function addMessage(text, isUser = false, link = null) {
            const bubble = document.createElement('div');
            bubble.className = `landing-chat-message${isUser ? ' user' : ''}`;

            // Set ARIA attributes for screen reader announcing
            bubble.setAttribute('aria-live', isUser ? 'off' : 'polite');

            const textParagraph = document.createElement('p');
            textParagraph.className = 'mb-0';
            textParagraph.textContent = text;
            bubble.appendChild(textParagraph);

            if (link && !isUser) {
                const anchor = document.createElement('a');
                anchor.href = link.url;
                anchor.className = 'd-inline-flex align-items-center gap-1 mt-2 fw-bold text-decoration-underline';
                
                anchor.innerHTML = `${link.label} <i class="bi bi-arrow-right-short" aria-hidden="true"></i>`;
                bubble.appendChild(anchor);
            }

            messagesContainer.appendChild(bubble);
            scrollToBottom();
        }

        /**
         * Displays a temporary visual "typing indicator" before the assistant responds.
         */
        function showTypingIndicator() {
            const indicator = document.createElement('div');
            indicator.id = 'chatTypingIndicator';
            indicator.className = 'landing-chat-message text-muted fst-italic';
            indicator.setAttribute('aria-hidden', 'true');
            indicator.textContent = 'Nagsusulat ang assistant...';
            messagesContainer.appendChild(indicator);
            scrollToBottom();
        }

        function removeTypingIndicator() {
            const indicator = document.getElementById('chatTypingIndicator');
            if (indicator) indicator.remove();
        }

        /**
         * Evaluates user input against the knowledge base and delivers an accessible response.
         */
        function answerQuestion(question) {
            showTypingIndicator();

            // Simulate natural delay for senior reading pace
            setTimeout(() => {
                removeTypingIndicator();
                const normalized = question.toLocaleLowerCase();
                const match = answers.find(answer =>
                    answer.keywords.some(keyword => normalized.includes(keyword))
                );

                if (match) {
                    addMessage(match.text, false, match.link);
                } else {
                    addMessage(
                        'Pasensya na, hindi ko pa masasagot ang tiyak na tanong na iyan. ' +
                        'Maaari kang magtanong tungkol sa registration, requirements, serbisyo, application status, o OSCA office.'
                    );
                }
            }, 500);
        }

        // Guided answers from the system's own data: service requirements, my request status, archived account.
        const guide = window.OscaGuide ? window.OscaGuide({
            log: messagesContainer,
            bubble: who => {
                const el = document.createElement('div');
                el.className = 'landing-chat-message' + (who === 'user' ? ' user' : '');
                return { el: el, body: el };
            },
            urls: {
                services: @json(route('assistant.services', [], false)),
                service: @json(route('assistant.service', ['slug' => '__ID__'], false)),
                requests: @json(route('assistant.requests', [], false)),
                request: @json(route('assistant.request', ['id' => 0], false)).replace(/0$/, '__ID__'),
                login: @json(route('senior.login.form', [], false)),
                myApplications: @json(route('senior.my_applications', [], false)),
                servicesPage: @json(url('/services')),
            },
        }) : null;
        function runGuide(flow) {
            if (!guide || !guide[flow]) return false;
            guide[flow]();
            return true;
        }

        // Form Submit Handler
        form.addEventListener('submit', event => {
            event.preventDefault();
            const question = input.value.trim();
            if (!question) return;

            addMessage(question, true);
            input.value = '';
            const asked = question.toLowerCase();
            if (/(requirement|kailangan|dokumento|document|dalhin)/.test(asked) && runGuide('requirements')) return;
            if (/(status|my request|application|pending|nasaan)/.test(asked) && runGuide('status')) return;
            if (/(archive|na-archive|hindi makapasok|ticket)/.test(asked) && runGuide('archived')) return;
            answerQuestion(question);
        });

        // Quick Question Chip Click Handlers
        document.querySelectorAll('.landing-chat-question').forEach(button => {
            button.addEventListener('click', () => {
                addMessage(button.textContent.trim(), true);
                if (button.dataset.guide && runGuide(button.dataset.guide)) return;
                answerQuestion(button.dataset.question || button.textContent.trim());
            });
        });
    })();
</script>

@include('includes.footer')
