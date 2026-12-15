{{--
    Shared styling for the public pages (Services, About, OSCA).
    Included after each page's own <style>, so these rules are the final word
    and the pages match the welcome page.
--}}
<style>
    html { font-variant-numeric: lining-nums; }
    :root {
        --public-green: var(--os-forest-2, #1f4d33);
        --public-green-dark: var(--os-forest, #183324);
        --public-green-soft: var(--os-forest-soft, #ebf0e3);
        --public-gold: var(--os-gold, #a8822f);
        --public-gold-bright: var(--os-amber, #c9a24a);
        --public-gold-soft: var(--os-gold-soft, #f3e7c6);
        --public-surface: var(--os-ivory, #f7f1e3);
        --public-border: var(--os-beige, #e8dec4);
        --public-text: var(--os-text, #1e2b22);
        --public-muted: var(--os-text-2, #55604f);
        --public-radius: 20px;
        --public-shadow: 0 10px 28px rgba(18, 48, 21, .07);
        --public-shadow-lg: 0 22px 48px rgba(18, 48, 21, .14);
    }

    body {
        background: var(--public-surface);
        color: var(--public-text);
        font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
        line-height: 1.65;
    }

    /* ── Hero ─────────────────────────────────────────────────────── */
    .page-hero {
        position: relative;
        overflow: hidden;
        padding: clamp(3rem, 6vw, 4.75rem) 0 clamp(4rem, 7vw, 5.5rem);
        border: 0;
        background:
            radial-gradient(ellipse at 92% 6%, rgba(217, 119, 6, .12), transparent 30%),
            radial-gradient(ellipse at 0% 100%, rgba(30, 77, 35, .07), transparent 40%),
            linear-gradient(135deg, #fbf7ec 0%, #f3ead6 60%, #efe6d0 100%);
        text-align: center;
    }

    .page-hero::before,
    .page-hero::after {
        position: absolute;
        border-radius: 50%;
        content: "";
        pointer-events: none;
    }

    .page-hero::before {
        top: -240px;
        right: 6%;
        width: 400px;
        height: 400px;
        border: 1px solid rgba(30, 77, 35, .08);
        box-shadow: 0 0 0 44px rgba(30, 77, 35, .025), 0 0 0 88px rgba(30, 77, 35, .018);
    }

    .page-hero::after {
        bottom: -300px;
        left: -240px;
        width: 420px;
        height: 420px;
        border: 1px solid rgba(217, 119, 6, .18);
        box-shadow: 0 0 0 38px rgba(217, 119, 6, .035);
    }

    .page-hero .container {
        position: relative;
        z-index: 1;
    }

    .page-breadcrumb {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
        color: var(--public-muted);
        font-size: .85rem;
        font-weight: 600;
    }

    .page-breadcrumb a {
        color: var(--public-green);
        text-decoration: none;
    }

    .page-breadcrumb a:hover {
        text-decoration: underline;
    }

    .page-breadcrumb i {
        color: var(--public-gold);
        font-size: .78rem;
    }

    .portal-chip {
        display: inline-flex;
        gap: .5rem;
        align-items: center;
        margin-bottom: 1rem !important;
        padding: .5rem .95rem;
        border: 1px solid rgba(30, 77, 35, .16);
        border-radius: 999px;
        background: #fff;
        box-shadow: 0 6px 16px rgba(18, 48, 21, .06);
        color: var(--public-green-dark);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .portal-chip i {
        color: var(--public-gold);
    }

    .page-hero h1 {
        margin-bottom: .75rem !important;
        color: var(--public-green-dark) !important;
        font-size: clamp(2.1rem, 4.6vw, 3.4rem);
        font-weight: 800;
        letter-spacing: -.04em;
        line-height: 1.1;
    }

    .page-hero p {
        max-width: 620px;
        color: var(--public-muted) !important;
        font-size: 1.08rem !important;
    }

    /* ── Highlights strip that overlaps the hero ──────────────────── */
    .page-highlights {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 0;
        width: min(1140px, calc(100% - 2rem));
        margin: -2.5rem auto 0;
        overflow: hidden;
        border: 1px solid var(--public-border);
        border-radius: var(--public-radius);
        background: #fff;
        box-shadow: var(--public-shadow-lg);
    }

    .page-highlight {
        display: flex;
        gap: .85rem;
        align-items: center;
        padding: 1.1rem 1.25rem;
    }

    .page-highlight + .page-highlight {
        border-left: 1px solid #e2e9e3;
    }

    .page-highlight-icon {
        display: grid;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        place-items: center;
        border-radius: 13px;
        background: var(--public-green-soft);
        color: var(--public-green);
        font-size: 1.25rem;
    }

    .page-highlight strong {
        display: block;
        color: var(--public-green-dark);
        font-size: 1.15rem;
        font-weight: 800;
        line-height: 1.15;
    }

    .page-highlight span {
        color: var(--public-muted);
        font-size: .84rem;
    }

    /* ── Content ──────────────────────────────────────────────────── */
    .page-hero + .container,
    .page-hero + main.container,
    .page-highlights + .container,
    .page-highlights + main.container {
        padding-top: clamp(2.75rem, 5vw, 4rem) !important;
        padding-bottom: clamp(2.75rem, 5vw, 4rem) !important;
    }

    .section-title {
        position: relative;
        margin-bottom: 1.25rem !important;
        padding-bottom: .8rem;
        color: var(--public-green-dark) !important;
        font-size: clamp(1.25rem, 2.2vw, 1.55rem);
        font-weight: 800;
        letter-spacing: -.02em;
    }

    .section-title i {
        color: var(--public-gold) !important;
    }

    .section-title::after {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 48px;
        height: 4px;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--public-gold), var(--public-gold-bright));
        content: "";
    }

    .text-center > .section-title::after {
        left: 50%;
        transform: translateX(-50%);
    }

    .info-card,
    .sidebar-card {
        overflow: hidden;
        border: 1px solid var(--public-border) !important;
        border-radius: var(--public-radius) !important;
        background: #fff !important;
        box-shadow: var(--public-shadow) !important;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .info-card:hover {
        transform: translateY(-3px);
        border-color: rgba(30, 77, 35, .3) !important;
        box-shadow: var(--public-shadow-lg) !important;
    }

    .sidebar-card {
        border-top: 4px solid var(--public-gold) !important;
    }

    .info-card h3,
    .info-card h5,
    .sidebar-card h3,
    .sidebar-card h6 {
        color: var(--public-green-dark) !important;
    }

    .info-card .bg-success.bg-opacity-10 {
        display: inline-grid;
        width: 44px;
        height: 44px;
        place-items: center;
        border-radius: 12px !important;
        background: var(--public-green-soft) !important;
    }

    .info-card p,
    .sidebar-card p {
        color: var(--public-muted) !important;
    }

    .ra-badge,
    .tier-label span {
        display: inline-flex;
        align-items: center;
        padding: .35rem .8rem;
        border: 1px solid rgba(217, 119, 6, .25);
        border-radius: 999px;
        background: var(--public-gold-soft);
        color: var(--os-warning-ink, #92400e);
        font-size: .75rem;
        font-weight: 800;
        letter-spacing: .03em;
    }

    .benefit-card,
    .info-point {
        display: flex;
        gap: .75rem;
        align-items: flex-start;
        height: 100%;
        padding: .9rem 1rem;
        border: 1px solid #e2eae3;
        border-radius: 12px;
        background: var(--os-ivory-2, #f8faf8);
        color: var(--public-muted);
        font-size: .95rem;
        transition: background .15s ease, border-color .15s ease;
    }

    .benefit-card:hover,
    .info-point:hover {
        border-color: rgba(30, 77, 35, .3);
        background: var(--public-green-soft);
    }

    .benefit-card i,
    .info-point > i {
        display: grid;
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        place-items: center;
        border-radius: 9px;
        background: var(--public-green);
        color: var(--public-gold-bright);
        font-size: .95rem;
    }

    .notice-box {
        padding: 1rem 1.1rem;
        border: 1px solid #f5d9a8;
        border-left: 4px solid var(--public-gold);
        border-radius: 12px;
        background: #fffbf3;
    }

    .contact-row {
        display: flex;
        gap: .85rem;
        align-items: flex-start;
        padding: .75rem 0;
        color: var(--public-muted);
        font-size: .93rem;
    }

    .contact-row + .contact-row {
        border-top: 1px dashed #e2e9e3;
    }

    .contact-icon {
        display: grid;
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        place-items: center;
        border-radius: 11px;
        background: var(--public-green-soft);
        color: var(--public-green);
        font-size: 1.05rem;
    }

    .about-link {
        color: var(--public-green);
        font-weight: 700;
        text-decoration: none;
    }

    .about-link:hover {
        color: var(--public-green-dark);
        text-decoration: underline;
        text-underline-offset: .2em;
    }

    /* ── OSCA organizational chart ────────────────────────────────── */
    .tier-label {
        display: flex;
        gap: 14px;
        align-items: center;
        margin: 2.25rem 0 1.1rem;
    }

    .tier-label::before,
    .tier-label::after {
        flex: 1 1 auto;
        height: 1px;
        background: linear-gradient(90deg, transparent, var(--public-border), transparent);
        content: "";
    }

    .tier-label span {
        text-transform: uppercase;
    }

    .pyramid-level {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        justify-content: center;
    }

    .pyramid-card {
        position: relative;
        padding: 1.4rem 1.1rem 1.2rem;
        border: 1px solid var(--public-border) !important;
        border-radius: var(--public-radius) !important;
        background: #fff !important;
        box-shadow: var(--public-shadow) !important;
        text-align: center;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }

    .pyramid-card:hover {
        transform: translateY(-4px);
        border-color: rgba(30, 77, 35, .35) !important;
        box-shadow: var(--public-shadow-lg) !important;
    }

    .card-top-tier {
        flex: 0 1 320px;
        border-top: 4px solid var(--public-gold) !important;
        background: linear-gradient(180deg, #fff 0%, #fff 60%) !important;
    }

    .card-exec-tier {
        flex: 1 1 190px;
        max-width: 230px;
        border-top: 4px solid var(--public-green) !important;
    }

    .card-staff-tier {
        flex: 1 1 170px;
        max-width: 210px;
    }

    .pyramid-card h5,
    .pyramid-card h6 {
        color: var(--public-green-dark);
        font-weight: 800;
    }

    .avatar-placeholder {
        display: grid;
        width: 76px;
        height: 76px;
        margin: 0 auto 12px;
        overflow: hidden;
        place-items: center;
        border: 3px solid #fff;
        border-radius: 50%;
        background: var(--public-green-soft);
        box-shadow: 0 0 0 2px var(--public-border), 0 6px 14px rgba(18, 48, 21, .12);
        color: var(--public-green);
        font-size: 1.7rem;
    }

    .card-top-tier .avatar-placeholder {
        width: 92px;
        height: 92px;
        box-shadow: 0 0 0 3px var(--public-gold-bright), 0 8px 18px rgba(18, 48, 21, .15);
    }

    .avatar-placeholder img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .role-badge {
        display: block;
        color: var(--public-muted);
        font-size: .8rem;
        font-weight: 600;
    }

    .barangay-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: .9rem;
    }

    .card-barangay-tier {
        display: flex;
        gap: .85rem;
        align-items: center;
        padding: .85rem 1rem;
        border: 1px solid var(--public-border);
        border-left: 4px solid var(--public-gold);
        border-radius: 14px;
        background: #fff;
        box-shadow: var(--public-shadow);
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .card-barangay-tier:hover {
        transform: translateY(-2px);
        box-shadow: var(--public-shadow-lg);
    }

    .card-barangay-tier h6 {
        margin: 0 0 2px;
        color: var(--public-text);
        font-size: .95rem;
        font-weight: 700;
    }

    .barangay-member-photo {
        display: grid;
        flex: 0 0 48px;
        width: 48px;
        height: 48px;
        place-items: center;
        border-radius: 50%;
        background: var(--public-green-soft);
        color: var(--public-green);
        object-fit: cover;
    }

    @media (max-width: 767.98px) {
        .page-highlights {
            width: calc(100% - 1.5rem);
            margin-top: -2rem;
        }

        .page-highlight + .page-highlight {
            border-top: 1px solid #e2e9e3;
            border-left: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .info-card,
        .pyramid-card,
        .card-barangay-tier {
            transition: none;
        }
    }

    /* SeniorCare look: serif titles, calmer weights. */
    body :is(h1, h2, h3, .page-title, .section-title, .card-title) { font-family: 'Atkinson Hyperlegible', Arial, sans-serif !important; font-weight: 600 !important; letter-spacing: 0 !important; }
    body :is(h4, h5, h6, strong, b, .fw-bold) { font-weight: 600 !important; }
</style>
