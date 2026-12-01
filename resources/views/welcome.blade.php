@include('includes.header')

@include('includes.public-page-theme')

<style>
    :root {
        /* OSCA palette — high contrast for senior readability */
        --landing-green: #1e4d23;
        --landing-green-dark: #123015;
        --landing-green-deep: #0d240f;
        --landing-green-soft: #eaf5ec;
        --landing-gold: #d97706;
        --landing-gold-bright: #f5b83d;
        --landing-gold-soft: #fef3c7;
        --landing-surface: #f5f8f4;
        --landing-border: #d5e0d6;
        --landing-text: #0f172a;
        --landing-muted: #334155;
        --landing-radius: 18px;
        --landing-shadow: 0 10px 28px rgba(18, 48, 21, .07);
        --landing-shadow-lg: 0 22px 48px rgba(18, 48, 21, .14);
    }

    body {
        background: var(--landing-surface);
        color: var(--landing-text);
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        font-size: 1rem;
        line-height: 1.6;
    }

    a:focus-visible,
    button:focus-visible,
    input:focus-visible {
        outline: 3px solid var(--landing-gold) !important;
        outline-offset: 3px !important;
    }

    .landing-shell {
        overflow: hidden;
        background: var(--landing-surface);
    }

    .landing-accent {
        height: 5px;
        background: linear-gradient(90deg, var(--landing-gold) 0%, #f59e0b 26%, var(--landing-green) 74%, var(--landing-green-dark) 100%);
    }

    /* ── Shared type ──────────────────────────────────────────────── */
    .landing-section-label {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        color: #a65b08;
        font-size: .8rem;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
    }

    .landing-section-label::before {
        width: 22px;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
        content: "";
    }

    .landing-section-heading {
        max-width: 700px;
        margin: 0 0 2.25rem;
    }

    .landing-section-heading.center {
        margin-inline: auto;
        text-align: center;
    }

    .landing-section-title {
        position: relative;
        margin: .5rem 0 .75rem;
        padding: 0;
        color: var(--landing-green-dark);
        font-size: clamp(1.7rem, 3vw, 2.25rem);
        font-weight: 800;
        letter-spacing: -.03em;
        line-height: 1.2;
    }

    .landing-section-title::after {
        display: none;
    }

    .landing-section-copy {
        max-width: 640px;
        margin: 0;
        color: var(--landing-muted);
        font-size: 1.05rem;
        line-height: 1.7;
    }

    .landing-section-heading.center .landing-section-copy {
        margin-inline: auto;
    }

    /* ── Buttons (min 50px tall for touch) ────────────────────────── */
    .landing-primary,
    .landing-secondary {
        display: inline-flex;
        min-height: 52px;
        align-items: center;
        justify-content: center;
        gap: .6rem;
        padding: .8rem 1.35rem;
        border-radius: 12px;
        font-size: 1.02rem;
        font-weight: 700;
        text-decoration: none;
        transition: transform .18s ease, box-shadow .18s ease, background .18s ease, border-color .18s ease;
    }

    .landing-primary {
        border: 1px solid var(--landing-green);
        background: var(--landing-green);
        box-shadow: 0 10px 22px rgba(30, 77, 35, .24);
        color: #fff;
    }

    .landing-primary:hover {
        transform: translateY(-2px);
        border-color: var(--landing-green-dark);
        background: var(--landing-green-dark);
        box-shadow: 0 14px 26px rgba(30, 77, 35, .28);
        color: #fff;
    }

    .landing-secondary {
        border: 1.5px solid rgba(30, 77, 35, .28);
        background: #fff;
        color: var(--landing-green-dark);
    }

    .landing-secondary:hover {
        transform: translateY(-2px);
        border-color: var(--landing-green);
        background: var(--landing-green-soft);
        color: var(--landing-green-dark);
    }

    /* ── Hero ─────────────────────────────────────────────────────── */
    .landing-hero {
        position: relative;
        overflow: hidden;
        padding-block: clamp(3rem, 6vw, 5.5rem) clamp(4.5rem, 8vw, 7rem) !important;
        border: 0;
        background:
            radial-gradient(ellipse at 92% 6%, rgba(217, 119, 6, .12), transparent 30%),
            radial-gradient(ellipse at 0% 100%, rgba(30, 77, 35, .07), transparent 40%),
            linear-gradient(135deg, #fbfdfa 0%, #eef5ef 60%, #e4eee5 100%);
    }

    .landing-hero::before,
    .landing-hero::after {
        position: absolute;
        border-radius: 50%;
        content: "";
        pointer-events: none;
    }

    .landing-hero::before {
        top: -240px;
        right: 8%;
        width: 420px;
        height: 420px;
        border: 1px solid rgba(30, 77, 35, .08);
        box-shadow: 0 0 0 44px rgba(30, 77, 35, .025), 0 0 0 88px rgba(30, 77, 35, .018);
    }

    .landing-hero::after {
        right: -260px;
        bottom: -300px;
        width: 420px;
        height: 420px;
        border: 1px solid rgba(217, 119, 6, .18);
        box-shadow: 0 0 0 38px rgba(217, 119, 6, .035);
    }

    .landing-hero > .container {
        position: relative;
        z-index: 1;
    }

    .landing-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: .55rem;
        padding: .5rem .95rem;
        border: 1px solid rgba(30, 77, 35, .16);
        border-radius: 999px;
        background: #fff;
        box-shadow: 0 6px 16px rgba(18, 48, 21, .06);
        color: var(--landing-green-dark);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .06em;
    }

    .landing-eyebrow i {
        color: var(--landing-gold);
    }

    .landing-title {
        position: relative;
        isolation: isolate;
        max-width: 720px;
        color: var(--landing-green-dark);
        font-size: clamp(2.6rem, 5.2vw, 4.4rem);
        font-weight: 800;
        letter-spacing: -.045em;
        line-height: 1.06;
    }

    .landing-title span {
        position: relative;
        color: var(--landing-green);
        white-space: nowrap;
    }

    .landing-title span::after {
        position: absolute;
        right: 0;
        bottom: .04em;
        left: 0;
        z-index: -1;
        height: .26em;
        border-radius: 4px;
        background: rgba(245, 184, 61, .55);
        content: "";
    }

    .landing-lead {
        max-width: 580px;
        color: var(--landing-muted);
        font-size: clamp(1.05rem, 1.6vw, 1.2rem);
        line-height: 1.7;
    }

    .landing-trust {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem 1.5rem;
        margin-top: 1.75rem;
        padding-top: 1.25rem;
        border-top: 1px solid rgba(30, 77, 35, .14);
        color: var(--landing-muted);
        font-size: .92rem;
        font-weight: 600;
    }

    .landing-trust i {
        color: var(--landing-green);
    }

    .landing-visual {
        position: relative;
        border-radius: 200px 200px 22px 22px;
        background: #dce9de;
        box-shadow: var(--landing-shadow-lg);
    }

    .landing-visual::before {
        position: absolute;
        inset: -12px -12px auto auto;
        z-index: -1;
        width: 120px;
        height: 120px;
        border-radius: 24px;
        background:
            radial-gradient(circle, rgba(217, 119, 6, .35) 1.5px, transparent 2px) 0 0 / 14px 14px;
        content: "";
    }

    .landing-visual img {
        display: block;
        width: 100%;
        height: 440px;
        border-radius: inherit;
        object-fit: cover;
    }

    .landing-visual-caption {
        position: absolute;
        right: 1rem;
        bottom: 1rem;
        left: 1rem;
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: .85rem 1rem;
        border: 1px solid rgba(255, 255, 255, .6);
        border-radius: 14px;
        background: rgba(255, 255, 255, .94);
        box-shadow: 0 10px 24px rgba(13, 36, 15, .18);
        color: var(--landing-text);
        backdrop-filter: blur(6px);
    }

    .landing-visual-caption .landing-icon {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        margin: 0;
        background: var(--landing-green);
        color: var(--landing-gold-bright);
    }

    .landing-visual-caption strong {
        display: block;
        color: var(--landing-green-dark);
        font-size: .98rem;
    }

    .landing-visual-caption small {
        color: var(--landing-muted);
    }

    /* ── Benefits strip (overlaps hero) ───────────────────────────── */
    .landing-benefits {
        position: relative;
        z-index: 2;
        width: min(1140px, calc(100% - 2rem));
        margin: -3rem auto 0;
        padding: 1.25rem 1.1rem !important;
        border: 1px solid var(--landing-border);
        border-radius: var(--landing-radius);
        background: #fff;
        box-shadow: var(--landing-shadow-lg);
    }

    .landing-benefits .row > div + div {
        border-left: 1px solid #e2e9e3;
    }

    .landing-benefits .fw-bold {
        color: var(--landing-green-dark);
    }

    .landing-benefits small {
        color: var(--landing-muted) !important;
    }

    /* ── Icons ────────────────────────────────────────────────────── */
    .landing-icon {
        display: inline-flex;
        flex: 0 0 52px;
        width: 52px;
        height: 52px;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.1rem;
        border-radius: 14px;
        background: var(--landing-green-soft);
        color: var(--landing-green);
        font-size: 1.35rem;
    }

    .landing-benefits .landing-icon {
        margin-bottom: 0;
    }

    /* ── Services ─────────────────────────────────────────────────── */
    #landing-services {
        padding-block: 5.5rem 4.5rem !important;
    }

    .landing-service-card {
        position: relative;
        display: flex;
        height: 100%;
        flex-direction: column;
        overflow: hidden;
        padding: 1.75rem;
        border: 1px solid var(--landing-border);
        border-radius: var(--landing-radius);
        background: #fff;
        box-shadow: var(--landing-shadow);
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .landing-service-card::before {
        position: absolute;
        inset: 0 0 auto;
        height: 4px;
        background: linear-gradient(90deg, var(--landing-green), var(--landing-gold));
        content: "";
        opacity: 0;
        transition: opacity .2s ease;
    }

    .landing-service-card:hover {
        transform: translateY(-5px);
        border-color: rgba(30, 77, 35, .32);
        box-shadow: var(--landing-shadow-lg);
    }

    .landing-service-card:hover::before {
        opacity: 1;
    }

    .landing-service-step {
        position: absolute;
        top: 1.25rem;
        right: 1.5rem;
        color: rgba(30, 77, 35, .1);
        font-size: 2.6rem;
        font-weight: 800;
        letter-spacing: -.04em;
        line-height: 1;
    }

    .landing-service-card h3,
    .landing-value-card h3 {
        margin-bottom: .5rem;
        color: var(--landing-green-dark);
        font-size: 1.2rem;
        font-weight: 800;
    }

    .landing-service-card p,
    .landing-value-card p {
        margin-bottom: 1.35rem;
        color: var(--landing-muted);
        font-size: 1rem;
        line-height: 1.65;
    }

    .landing-service-link {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        margin-top: auto;
        color: var(--landing-green);
        font-size: .98rem;
        font-weight: 700;
        text-decoration: none;
    }

    .landing-service-link i {
        transition: transform .18s ease;
    }

    .landing-service-link:hover {
        color: var(--landing-green-dark);
        text-decoration: underline;
        text-underline-offset: .2em;
    }

    .landing-service-link:hover i,
    .landing-service-card:hover .landing-service-link i {
        transform: translateX(4px);
    }

    /* ── Events ───────────────────────────────────────────────────── */
    .landing-events-section {
        padding-block: 4.5rem !important;
        border-color: var(--landing-border) !important;
        background: #fff;
    }

    .landing-event-card {
        height: 100%;
        overflow: hidden;
        border: 1px solid var(--landing-border);
        border-radius: var(--landing-radius);
        background: #fff;
        box-shadow: var(--landing-shadow);
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .landing-event-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--landing-shadow-lg);
    }

    .landing-event-photo {
        display: block;
        width: 100%;
        height: 220px;
        object-fit: cover;
    }

    .landing-event-content {
        padding: 1.25rem 1.35rem 1.4rem;
    }

    .landing-event-date {
        display: inline-flex;
        align-items: center;
        margin-bottom: .65rem;
        padding: .3rem .7rem;
        border-radius: 999px;
        background: var(--landing-gold-soft);
        color: #92400e;
        font-size: .85rem;
        font-weight: 700;
    }

    .landing-event-title {
        margin-bottom: .4rem;
        color: var(--landing-green-dark);
        font-size: 1.12rem;
        font-weight: 800;
    }

    /* ── Purpose ──────────────────────────────────────────────────── */
    .landing-purpose-section {
        position: relative;
        overflow: hidden;
        padding-block: 5rem !important;
        background:
            radial-gradient(ellipse at 100% 0%, rgba(245, 184, 61, .14), transparent 35%),
            linear-gradient(135deg, var(--landing-green) 0%, var(--landing-green-dark) 60%, var(--landing-green-deep) 100%);
    }

    .landing-purpose-section::before {
        position: absolute;
        top: -190px;
        right: -80px;
        width: 400px;
        height: 400px;
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 50%;
        box-shadow: 0 0 0 42px rgba(255, 255, 255, .025), 0 0 0 84px rgba(255, 255, 255, .02);
        content: "";
        pointer-events: none;
    }

    .landing-purpose-section > .container {
        position: relative;
        z-index: 1;
    }

    .landing-purpose-section .landing-section-label {
        color: var(--landing-gold-bright);
    }

    .landing-purpose-section .landing-section-title {
        color: #fff;
    }

    .landing-value-card {
        height: 100%;
        padding: 2rem;
        border: 0;
        border-top: 4px solid var(--landing-green);
        border-radius: var(--landing-radius);
        background: #fff;
        box-shadow: 0 16px 34px rgba(5, 23, 8, .22);
    }

    .landing-value-card.gold {
        border-top-color: var(--landing-gold);
    }

    .landing-value-card.gold .landing-icon {
        background: var(--landing-gold-soft);
        color: var(--landing-gold);
    }

    .landing-value-kicker {
        display: block;
        margin-bottom: .35rem;
        color: #64748b;
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .landing-value-card h3 {
        font-size: 1.45rem;
    }

    /* ── Chat ─────────────────────────────────────────────────────── */
    .landing-chat-section {
        padding-block: 5rem !important;
        background: var(--landing-surface);
    }

    .landing-chat-section > .container {
        max-width: 1200px;
        padding: clamp(1rem, 3vw, 2.5rem);
        border: 1px solid var(--landing-border);
        border-radius: 24px;
        background: #fff;
        box-shadow: var(--landing-shadow);
    }

    .landing-chat-intro {
        padding: clamp(1rem, 2vw, 1.75rem);
    }

    .landing-chat-shell {
        overflow: hidden;
        border: 1px solid var(--landing-border);
        border-radius: var(--landing-radius);
        background: #fff;
        box-shadow: 0 14px 32px rgba(18, 48, 21, .1);
    }

    .landing-chat-header {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1rem 1.15rem;
        background: linear-gradient(135deg, var(--landing-green-dark), var(--landing-green));
        color: #fff;
    }

    .landing-chat-avatar {
        display: grid;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        place-items: center;
        border: 1px solid rgba(245, 184, 61, .6);
        border-radius: 50%;
        background: rgba(245, 184, 61, .16);
        color: var(--landing-gold-bright);
        font-size: 1.2rem;
    }

    .landing-chat-status {
        margin-top: .15rem;
        color: #e2f1e4;
        font-size: .8rem;
    }

    .landing-chat-body {
        display: flex;
        height: 340px;
        flex-direction: column;
        gap: .85rem;
        overflow-y: auto;
        padding: 1.15rem;
        background: #f8faf8;
    }

    .landing-chat-message {
        max-width: 88%;
        padding: .8rem 1rem;
        border: 1px solid #d5dfd7;
        border-radius: 14px 14px 14px 4px;
        background: #fff;
        color: var(--landing-text);
        font-size: .95rem;
        line-height: 1.6;
    }

    .landing-chat-message.user {
        align-self: flex-end;
        border-color: var(--landing-green);
        border-radius: 14px 14px 4px 14px;
        background: var(--landing-green);
        color: #fff;
    }

    .landing-chat-questions {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        padding: .75rem 1rem;
        border-top: 1px solid #edf1ed;
        background: #fff;
    }

    .landing-chat-question {
        min-height: 42px;
        padding: .5rem 1rem;
        border: 1px solid #b2c8b6;
        border-radius: 999px;
        background: #fff;
        color: var(--landing-green-dark);
        font-size: .875rem;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s ease, border-color .15s ease;
    }

    .landing-chat-question:hover,
    .landing-chat-question:focus-visible {
        border-color: var(--landing-green);
        background: var(--landing-green-soft);
    }

    .landing-chat-form {
        display: flex;
        gap: .5rem;
        padding: .85rem 1rem;
        border-top: 1px solid #edf1ed;
        background: #fff;
    }

    .landing-chat-form input {
        min-width: 0;
        min-height: 48px;
        border-color: #c5d4c7;
        border-radius: 10px;
        font-size: .95rem;
    }

    .landing-chat-form input:focus {
        border-color: var(--landing-green);
        box-shadow: 0 0 0 .2rem rgba(30, 77, 35, .15);
    }

    .landing-chat-form button {
        flex: 0 0 auto;
        min-height: 48px;
        border: 0;
        border-radius: 10px;
        background: var(--landing-green);
        color: #fff;
        font-size: .95rem;
        font-weight: 700;
    }

    .landing-chat-form button:hover {
        background: var(--landing-green-dark);
    }

    /* ── Responsive ───────────────────────────────────────────────── */
    @media (max-width: 991.98px) {
        .landing-visual {
            max-width: 460px;
            margin-inline: auto;
        }
    }

    @media (max-width: 767.98px) {
        .landing-hero {
            padding-block: 2.75rem 4rem !important;
        }

        .landing-title {
            font-size: clamp(2.3rem, 10vw, 3.2rem);
        }

        .landing-title span {
            white-space: normal;
        }

        .landing-visual {
            margin: .5rem .5rem 0;
            border-radius: 140px 140px 18px 18px;
        }

        .landing-visual img {
            height: 320px;
        }

        .landing-benefits {
            width: calc(100% - 1.5rem);
            margin-top: -2rem;
        }

        .landing-benefits .row > div + div {
            padding-top: .9rem;
            border-top: 1px solid #e2e9e3;
            border-left: 0;
        }

        #landing-services,
        .landing-events-section,
        .landing-purpose-section {
            padding-block: 3.25rem !important;
        }

        .landing-section-heading {
            margin-bottom: 1.5rem;
        }

        .landing-chat-section {
            padding-block: 2.5rem !important;
        }

        .landing-chat-section > .container {
            padding: .75rem;
            border-radius: 16px;
        }

        .landing-chat-intro {
            padding: 1rem .5rem;
        }

        .landing-chat-body {
            height: 280px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .landing-service-card,
        .landing-event-card,
        .landing-primary,
        .landing-secondary,
        .landing-service-link i {
            transition: none;
        }
    }
</style>

<div class="landing-shell">
    <div class="landing-accent"></div>

    <section class="landing-hero py-5">
        <div class="container py-lg-3">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7 text-center text-lg-start">
                    <span class="landing-eyebrow mb-3">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        OSCA BANSUD · BANSUD, ORIENTAL MINDORO
                    </span>
                    <h1 class="landing-title mx-auto mx-lg-0 mb-3">
                        SeniorCare <span>E-Services</span> System.
                    </h1>
                    <p class="landing-lead mx-auto mx-lg-0 mb-4">
                        Mag-register, alamin ang mga serbisyo, at makipag-ugnayan sa OSCA sa iisang ligtas at madaling gamiting portal.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-2">
                        <a href="{{ route('senior.register') }}" class="landing-primary">
                            <i class="bi bi-person-plus-fill" aria-hidden="true"></i> Register Now
                        </a>
                        <a href="{{ route('login.choice') }}" class="landing-secondary">
                            <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Log In
                        </a>
                        <a href="#landing-chat" class="landing-secondary">
                            <i class="bi bi-chat-dots" aria-hidden="true"></i> Ask a Question
                        </a>
                    </div>
                    <div class="landing-trust justify-content-center justify-content-lg-start">
                        <span><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i> Official OSCA Portal</span>
                        <span><i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Data Privacy Protected</span>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="landing-visual">
                        <img src="{{ asset('assets/img/osca_office.jpg') }}" alt="Opisina ng OSCA sa Bansud, Oriental Mindoro">
                        <div class="landing-visual-caption">
                            <span class="landing-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                            <div>
                                <strong>OSCA Bansud Office</strong>
                                <small>Poblacion, Bansud, Oriental Mindoro</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-benefits">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3 h-100">
                        <span class="landing-icon mb-0" aria-hidden="true"><i class="bi bi-card-checklist"></i></span>
                        <div>
                            <div class="fw-bold fs-6">Online Registration</div>
                            <small class="text-secondary">Simulan ang aplikasyon kahit saan.</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3 h-100">
                        <span class="landing-icon mb-0" aria-hidden="true"><i class="bi bi-heart-pulse"></i></span>
                        <div>
                            <div class="fw-bold fs-6">Services &amp; Benefits</div>
                            <small class="text-secondary">Tingnan ang mga programang para sa senior.</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3 h-100">
                        <span class="landing-icon mb-0" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
                        <div>
                            <div class="fw-bold fs-6">Quick Help</div>
                            <small class="text-secondary">Magtanong sa OSCA chatbot sa ibaba.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="landing-services" class="py-5">
        <div class="container">
            <div class="landing-section-heading">
                <div class="landing-section-label">OSCA ONLINE SERVICES</div>
                <h2 class="landing-section-title">How can we help you?</h2>
                <p class="landing-section-copy">Piliin ang susunod na hakbang. Para sa personal na impormasyon o aplikasyon, mag-log in muna sa iyong account.</p>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <article class="landing-service-card">
                        <span class="landing-service-step" aria-hidden="true">01</span>
                        <span class="landing-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
                        <h3>Senior Citizen Registration</h3>
                        <p>Isumite ang iyong detalye at sundin ang mga hakbang para sa OSCA interview.</p>
                        <a class="landing-service-link" href="{{ route('senior.register') }}">Start Registration <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="landing-service-card">
                        <span class="landing-service-step" aria-hidden="true">02</span>
                        <span class="landing-icon" aria-hidden="true"><i class="bi bi-grid"></i></span>
                        <h3>OSCA Services</h3>
                        <p>Alamin ang mga programa, serbisyo, at impormasyong inilaan para sa mga senior citizen.</p>
                        <a class="landing-service-link" href="{{ url('services') }}">Explore Services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="landing-service-card">
                        <span class="landing-service-step" aria-hidden="true">03</span>
                        <span class="landing-icon" aria-hidden="true"><i class="bi bi-person-lock"></i></span>
                        <h3>Account &amp; Applications</h3>
                        <p>I-access ang iyong profile, application status, at mga feature para sa senior.</p>
                        <a class="landing-service-link" href="{{ route('login.choice') }}">Go to Login <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>
                </div>
            </div>
        </div>
    </section>

    @if(isset($eventHistory) && $eventHistory->isNotEmpty())
        <section class="landing-events-section py-5 bg-white border-top border-bottom" aria-labelledby="event-history-title">
            <div class="container">
                <div class="landing-section-heading">
                    <div class="landing-section-label">COMMUNITY HIGHLIGHTS</div>
                    <h2 id="event-history-title" class="landing-section-title">Recent OSCA Events</h2>
                    <p class="landing-section-copy">Mga larawan at kuwento mula sa mga nagdaang programa ng OSCA.</p>
                </div>
                <div class="row g-3">
                    @foreach($eventHistory as $event)
                        <div class="col-md-6 col-lg-4">
                            <article class="landing-event-card">
                                <img
                                    class="landing-event-photo"
                                    src="{{ asset('storage/' . $event->photo_path) }}"
                                    alt="Larawan mula sa event na {{ $event->title }}"
                                    loading="lazy"
                                >
                                <div class="landing-event-content">
                                    <h3 class="landing-event-title">{{ $event->title }}</h3>
                                    <div class="landing-event-date">
                                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                                        {{ \Carbon\Carbon::parse($event->date)->format('F d, Y') }}
                                    </div>
                                    @if($event->description)
                                        <p class="mb-0 text-secondary">{{ $event->description }}</p>
                                    @endif
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="landing-purpose-section py-5">
        <div class="container">
            <div class="landing-section-heading center">
                <div class="landing-section-label">OUR PURPOSE</div>
                <h2 class="landing-section-title">Dignified Service. Compassionate Care.</h2>
            </div>
            <div class="row g-3">
                <div class="col-lg-6">
                    <article class="landing-value-card">
                        <span class="landing-icon" aria-hidden="true"><i class="bi bi-eye"></i></span>
                        <span class="landing-value-kicker">01 / Our Vision</span>
                        <h3>Vision</h3>
                        <p class="mb-0">Isang samahan ng nakatatandang mamamayan na nagkakaisa, may dangal, paggalang, pagmamahal, paglilingkod, pangangalaga at pagmamalasakit sa kapwa.</p>
                    </article>
                </div>
                <div class="col-lg-6">
                    <article class="landing-value-card gold">
                        <span class="landing-icon" aria-hidden="true"><i class="bi bi-compass"></i></span>
                        <span class="landing-value-kicker">02 / Our Mission</span>
                        <h3>Mission</h3>
                        <p class="mb-0">Mabigyan ng tamang pagkalinga at gabayan ang mga nakatatanda upang mapahalagahan ang kanilang karapatan at mga biyayang dapat nilang tamasahin mula sa pamahalaan.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section id="landing-chat" class="landing-chat-section py-5">
        <div class="container">
            <div class="row align-items-center justify-content-center g-4">
                <div class="col-lg-4 landing-chat-intro">
                    <div class="landing-section-label">OSCA ASSISTANT</div>
                    <h2 class="landing-section-title">Need help? Ask our assistant.</h2>
                    <p class="landing-section-copy mx-0 mb-3">Magtanong tungkol sa registration, requirements, serbisyo, o account. Para sa sensitibong impormasyon gaya ng application status, mag-log in sa iyong account.</p>
                    <a href="{{ route('login.choice') }}" class="landing-service-link fs-6">Log In for Account Details <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="col-lg-7">
                    <div class="landing-chat-shell" aria-label="OSCA chatbot">
                        <div class="landing-chat-header">
                            <span class="landing-chat-avatar"><i class="bi bi-robot" aria-hidden="true"></i></span>
                            <div>
                                <div class="fw-bold fs-6">OSCA SeniorCare Assistant</div>
                                <div class="landing-chat-status"><i class="bi bi-circle-fill text-success me-1" style="font-size:.5rem;" aria-hidden="true"></i> Automated general help</div>
                            </div>
                        </div>
                        <div class="landing-chat-body" id="landingChatMessages" aria-live="polite" aria-atomic="false">
                            <div class="landing-chat-message">Kumusta! Maaari kitang gabayan sa registration, requirements, at mga serbisyo ng OSCA. Ano ang maitutulong ko?</div>
                        </div>
                        <div class="landing-chat-questions" aria-label="Common questions">
                            <button type="button" class="landing-chat-question" data-question="How do I register?">How do I register?</button>
                            <button type="button" class="landing-chat-question" data-question="What are the requirements?">Requirements</button>
                            <button type="button" class="landing-chat-question" data-question="What services are available?">Available Services</button>
                            <button type="button" class="landing-chat-question" data-question="How do I check my application status?">Application Status</button>
                        </div>
                        <form id="landingChatForm" class="landing-chat-form">
                            <input id="landingChatInput" class="form-control" type="text" maxlength="500" placeholder="Type your question..." aria-label="Type your question" required>
                            <button class="px-3" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i> Send</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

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
                anchor.style.color = 'var(--landing-green-dark)';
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

        // Form Submit Handler
        form.addEventListener('submit', event => {
            event.preventDefault();
            const question = input.value.trim();
            if (!question) return;

            addMessage(question, true);
            input.value = '';
            answerQuestion(question);
        });

        // Quick Question Chip Click Handlers
        document.querySelectorAll('.landing-chat-question').forEach(button => {
            button.addEventListener('click', () => {
                const question = button.dataset.question || button.textContent.trim();
                addMessage(question, true);
                answerQuestion(question);
            });
        });
    })();
</script>

@include('includes.footer')
