@include('includes.header')

<style>
    :root {
        --brand-green: var(--os-forest-2, #1e4d23);
        --brand-green-dark: var(--os-forest-hover, #123015);
        --brand-green-soft: var(--os-forest-soft, #eaf5ec);
        --brand-gold: var(--os-warning, #d97706);
        --brand-border: var(--os-border-strong, #d1dcd5);
        --brand-text: var(--os-text, #0f172a);
    }

    body {
        background: linear-gradient(180deg, var(--os-ivory-2, #f7faf7) 0%, var(--os-forest-soft, #eef5ef) 100%);
        color: var(--brand-text);
        font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
        font-size: 1rem;
        line-height: 1.6;
    }

    .page-hero {
        background: linear-gradient(180deg, #fff 0%, var(--os-forest-soft, #f1f7f2) 100%);
        border-bottom: 1px solid var(--brand-border);
        padding: 52px 0 40px;
        text-align: center;
    }

    .page-hero h1 {
        color: var(--brand-text);
        font-size: clamp(2rem, 4vw, 2.75rem);
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.2;
    }

    .portal-chip {
        background: var(--brand-green-soft);
        color: var(--brand-green-dark);
        border: 1px solid rgba(30, 77, 35, .2);
        border-radius: 999px;
        padding: .7rem 1rem;
        font-size: .8rem;
        font-weight: 700;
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

    .info-card, .sidebar-card {
        background: #fff;
        border: 1px solid var(--brand-border);
        border-radius: 14px;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
    }

    .info-card {
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15, 23, 42, .08);
    }

    .sidebar-card {
        border-top: 4px solid var(--brand-green);
    }

    .ra-badge {
        display: inline-block;
        background: rgba(30, 77, 35, .12);
        color: var(--brand-green);
        border: 1px solid rgba(30, 77, 35, .2);
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: .8rem;
    }

    .info-point {
        height: 100%;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 15px 16px;
        background: var(--os-ivory-2, #f8faf9);
        border: 1px solid #eaf0eb;
        border-radius: 14px;
        color: var(--os-text-soft, #334155);
        font-size: .9rem;
        line-height: 1.65;
    }

    .info-point i {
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

    .contact-row {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        font-size: .9rem;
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

    .about-link {
        color: var(--brand-green);
        font-weight: 700;
        text-decoration: none;
    }

    .about-link:hover {
        color: var(--brand-green-dark);
        text-decoration: underline;
    }
</style>

@include('includes.public-page-theme')

<section class="page-hero">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}"><i class="bi bi-house-door-fill" style="font-size:.85rem;color:inherit;"></i> Home</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">About</span>
        </nav>
        <div class="mb-2">
            <span class="portal-chip d-inline-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill"></i>
                About OSCA
            </span>
        </div>
        <h1 class="fw-extrabold text-dark tracking-tight mb-2">About OSCA</h1>
        <p class="text-secondary mb-0 mx-auto" style="max-width: 620px; font-size: 1rem;">
            Impormasyon tungkol sa Office for Senior Citizens Affairs at sa paglilingkod nito sa mga senior citizen ng Bansud.
        </p>
    </div>
</section>

<div class="container pt-4">
    @include('partials.event_carousel', ['events' => \App\Services\EventGallery::recent()])
</div>

<main class="container py-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <h2 class="section-title d-flex align-items-center gap-2">
                <i class="bi bi-building text-success"></i> About the Office
            </h2>

            <section class="info-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 bg-success bg-opacity-10 text-success">
                            <i class="bi bi-people-fill fs-5" style="color:var(--brand-green);"></i>
                        </span>
                        <h3 class="fw-bold text-dark m-0 fs-5">OSCA in General</h3>
                    </div>
                    <span class="ra-badge">Serbisyo publiko</span>
                </div>
                <p class="text-secondary mb-3" style="line-height:1.8;">
                    Ang Office for Senior Citizens Affairs (OSCA) ay tanggapan ng lokal na pamahalaan na nag-uugnay at tumutulong sa mga programa para sa kapakanan ng senior citizens. Bahagi ng tungkulin nito ang magbigay ng impormasyon tungkol sa mga karapatan, benepisyo, at serbisyong maaaring lapitan ng mga nakatatanda.
                </p>
                <p class="text-secondary mb-0" style="line-height:1.8;">
                    Nakikipag-ugnayan ang OSCA sa mga senior citizen, pamilya, barangay, at iba pang tanggapan upang maiparating ang mga programa at gabay. Isinasagawa ang mga tungkuling ito alinsunod sa mga umiiral na batas, pambansang patakaran, at mga programang ipinatutupad ng lokal na pamahalaan.
                </p>
            </section>

            <h2 class="section-title d-flex align-items-center gap-2 mt-5">
                <i class="bi bi-geo-alt-fill text-success"></i> OSCA in Bansud
            </h2>

            <section class="info-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2 rounded-3 bg-success bg-opacity-10 text-success">
                            <i class="bi bi-geo-alt-fill fs-5" style="color:var(--brand-green);"></i>
                        </span>
                        <h3 class="fw-bold text-dark m-0 fs-5">Serving the People of Bansud</h3>
                    </div>
                    <span class="ra-badge">OSCA Bansud</span>
                </div>
                <p class="text-secondary mb-4" style="line-height:1.8;">
                    Sa Bansud, nagsisilbing ugnayan ang OSCA sa pagitan ng mga senior citizen, mga barangay, at lokal na pamahalaan. Nagbibigay ito ng gabay tungkol sa pagpaparehistro at OSCA ID, nagbabahagi ng mga anunsyo ukol sa mga programa at aktibidad, at tumutulong magturo sa mga residente sa tanggapang maaaring lapitan para sa kanilang mga katanungan.
                </p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="info-point">
                            <i class="bi bi-person-vcard-fill"></i>
                            <span><strong class="d-block text-dark">Pagpaparehistro</strong>Gabay sa proseso ng pagpaparehistro at pag-aasikaso ng OSCA ID at booklet.</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-point">
                            <i class="bi bi-megaphone-fill"></i>
                            <span><strong class="d-block text-dark">Anunsyo at aktibidad</strong>Pagbabahagi ng impormasyon tungkol sa mga iskedyul, programa, at kinakailangang dokumento.</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-point">
                            <i class="bi bi-heart-pulse-fill"></i>
                            <span><strong class="d-block text-dark">Gabay sa serbisyo</strong>Pagturo sa angkop na tanggapan para sa mga katanungan tungkol sa benepisyo at serbisyong pangkalusugan.</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-point">
                            <i class="bi bi-diagram-3-fill"></i>
                            <span><strong class="d-block text-dark">Ugnayan sa barangay</strong>Pakikipag-ugnayan sa mga barangay at lokal na katuwang upang maihatid ang impormasyon sa komunidad.</span>
                        </div>
                    </div>
                </div>
            </section>

            <h2 class="section-title d-flex align-items-center gap-2 mt-5">
                <i class="bi bi-journal-text text-success"></i> Laws Supporting Senior Citizens
            </h2>

            <section class="info-card p-4 mb-4">
                <div class="mb-3">
                    <span class="ra-badge">Mahahalagang batas</span>
                </div>
                <div class="info-point mb-3">
                    <i class="bi bi-file-earmark-text-fill"></i>
                    <span><strong class="d-block text-dark">Republic Act No. 7432</strong>Nagtataguyod ng mga benepisyo para sa senior citizens at nagtakda ng pagkakaroon ng OSCA sa mga lokal na pamahalaan.</span>
                </div>
                <div class="info-point mb-3">
                    <i class="bi bi-file-earmark-text-fill"></i>
                    <span><strong class="d-block text-dark">Republic Act No. 9994</strong>Expanded Senior Citizens Act of 2010, na nagpalawak at nagtakda ng mga benepisyo at pribilehiyo ng senior citizens.</span>
                </div>
                <div class="info-point">
                    <i class="bi bi-file-earmark-text-fill"></i>
                    <span><strong class="d-block text-dark">Republic Act No. 10645</strong>Nagtakda ng mandatory PhilHealth coverage para sa senior citizens alinsunod sa mga patakaran ng programa.</span>
                </div>
                <a class="about-link d-inline-flex align-items-center gap-2 mt-4" href="{{ url('services') }}">
                    Tingnan ang mga batas, benepisyo, at pribilehiyo <i class="bi bi-arrow-right"></i>
                </a>
            </section>

            <div class="notice-box">
                <div class="d-flex align-items-start gap-2 small text-secondary">
                    <i class="bi bi-info-circle-fill mt-1 fs-6 text-success"></i>
                    <span>Ang impormasyong ito ay pangkalahatang gabay. May sariling eligibility requirements, dokumento, beripikasyon, pondo, at proseso ng pag-apruba ang bawat programa. Hindi awtomatikong nangangahulugan ng pag-apruba sa lahat ng tulong ang pagpaparehistro o pagkakaroon ng OSCA ID.</span>
                </div>
            </div>
        </div>

        <aside class="col-lg-4">
            <h2 class="section-title d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill text-success"></i> Important Reminders
            </h2>

            <section class="sidebar-card p-4 mb-4">
                <h3 class="fw-bold text-uppercase mb-3 d-flex align-items-center gap-2" style="color:var(--brand-green);font-size:.88rem;letter-spacing:.5px;">
                    <i class="bi bi-check2-circle"></i> Before Accessing Services
                </h3>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-card-checklist"></i></div>
                    <div>Ihanda ang OSCA ID o iba pang hinihinging patunay ng pagkakakilanlan.</div>
                </div>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-file-earmark-text"></i></div>
                    <div>Suriin ang anunsyo para sa iskedyul, lugar, pamantayan, at mga dokumentong kailangan.</div>
                </div>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-chat-dots"></i></div>
                    <div>Magtanong sa OSCA o sa barangay kung kailangan ng paglilinaw tungkol sa proseso o aplikasyon.</div>
                </div>
            </section>

            <section class="sidebar-card p-4 mb-4">
                <h3 class="fw-bold text-uppercase mb-3 d-flex align-items-center gap-2" style="color:var(--brand-green);font-size:.88rem;letter-spacing:.5px;">
                    <i class="bi bi-telephone-inbound-fill"></i> Contact OSCA
                </h3>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-geo-alt-fill"></i></div>
                    <div><strong class="text-dark d-block mb-1">Office</strong>Municipal Hall Compound, Poblacion, Bansud, Oriental Mindoro</div>
                </div>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-envelope-fill"></i></div>
                    <div><strong class="text-dark d-block mb-1">Email</strong><a class="about-link" href="mailto:osca.bansud@gmail.com">osca.bansud@gmail.com</a></div>
                </div>
                <div class="contact-row">
                    <div class="contact-icon"><i class="bi bi-clock-fill"></i></div>
                    <div><strong class="text-dark d-block mb-1">Office Hours</strong>Lunes–Biyernes<br>8:00 AM–5:00 PM</div>
                </div>
            </section>

            <section class="info-card p-4">
                <h3 class="fw-bold text-dark fs-6 mb-2"><i class="bi bi-link-45deg text-success me-1"></i> More Information</h3>
                <p class="text-secondary small mb-3" style="line-height:1.7;">Tingnan ang mas detalyadong buod ng mga benepisyo at pribilehiyo para sa senior citizens.</p>
                <a class="about-link d-inline-flex align-items-center gap-2" href="{{ url('services') }}">
                    View Services <i class="bi bi-arrow-right"></i>
                </a>
            </section>
        </aside>
    </div>
</main>

@include('includes.footer')
