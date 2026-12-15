@include('includes.header')

{{-- Data Privacy Notice (RA 10173): what SeniorCare collects, why, who sees it, the cookies, and the senior's rights. --}}
<style>
    .pv-wrap { max-width: 860px; margin: 0 auto; padding: 28px 16px 64px; }
    .pv-card { padding: clamp(22px, 4vw, 40px); border: 1px solid var(--os-beige, #e8dec4); border-radius: 20px; background: #fff; box-shadow: 0 10px 28px rgba(18, 48, 21, .07); }
    .pv-card h2 { margin: 28px 0 10px; color: var(--os-forest, #183324); font-size: 1.25rem; font-weight: 700; }
    .pv-card h2:first-of-type { margin-top: 0; }
    .pv-card p, .pv-card li { color: var(--os-text, #1e2b22); font-size: 1.05rem; line-height: 1.7; }
    .pv-card ul { margin: 0 0 8px; padding-left: 22px; }
    .pv-card li { margin-bottom: 4px; }
    .pv-note { margin-top: 24px; padding: 14px 16px; border-left: 4px solid var(--os-amber, #c9a24a); border-radius: 10px; background: var(--os-ivory, #f7f1e3); }
    .pv-updated { margin-top: 18px; color: var(--os-text-2, #55604f); font-size: .92rem; }
</style>

@include('includes.public-page-theme')

@php
    $settings = app(\App\Services\SystemSettingsService::class);
    $pvAddress = rescue(fn () => $settings->get('office_address'), null, false) ?: 'OSCA Office, Municipal Hall, Poblacion, Bansud, Oriental Mindoro';
    $pvPhone = rescue(fn () => $settings->get('office_phone'), null, false);
    $pvEmail = rescue(fn () => $settings->get('office_email'), null, false);
@endphp

<section class="page-hero">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}"><i class="bi bi-house-door-fill" style="font-size:.85rem;color:inherit;"></i> Home</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Data Privacy Notice</span>
        </nav>
        <div class="mb-2">
            <span class="portal-chip d-inline-flex align-items-center gap-2"><i class="bi bi-shield-lock-fill"></i> RA 10173</span>
        </div>
        <h1 class="fw-extrabold text-dark tracking-tight mb-2">Data Privacy Notice</h1>
        <p class="text-secondary mb-0 mx-auto" style="max-width: 640px; font-size: 1rem;">
            Paano kinukuha, ginagamit at iniingatan ng SeniorCare ang inyong personal na impormasyon, ayon sa Data Privacy Act of 2012.
        </p>
    </div>
</section>

<div class="pv-wrap">
    <div class="pv-card">
        <h2>Anong impormasyon ang kinukuha</h2>
        <ul>
            <li>Pangalan, kapanganakan, kasarian, civil status, address at barangay</li>
            <li>Mobile number at email (para sa mga code at abiso)</li>
            <li>Larawan o selfie, at larawan ng valid ID o OSCA ID (harap at likod)</li>
            <li>Impormasyon sa kalusugan na kayo mismo ang naglagay (Health Profile)</li>
            <li>Mga request at serbisyong in-apply ninyo, at ang mga dokumentong in-upload</li>
        </ul>

        <h2>Bakit ito kinukuha</h2>
        <ul>
            <li>Para sa registration bilang senior citizen at sa pagbibigay ng OSCA ID</li>
            <li>Para maproseso ang mga serbisyo, tulong, pension at allowance</li>
            <li>Para masuri na kayo talaga ang nagpaparehistro (ID check at selfie)</li>
            <li>Para maabisuhan kayo tungkol sa inyong request, schedule at mga anunsyo</li>
            <li>Para sa mga report ng OSCA na walang pangalan (bilang at kabuuan lang)</li>
        </ul>

        <h2>Sino ang nakakakita</h2>
        <p>Ang mga awtorisadong kawani lang ng OSCA Bansud, ang Barangay Admin ng inyong barangay, at ang Federation President para sa mga programang hawak nila. Bawat isa ay may sariling account na may PIN, at itinatala ng system ang pagbukas ng mga dokumento. Hindi ibinebenta o ibinibigay ang inyong impormasyon sa iba. Ibinabahagi lang ito sa ibang tanggapan ng pamahalaan kung kailangan para sa serbisyong in-apply ninyo.</p>

        <h2>Paano ito iniingatan</h2>
        <p>Nakatago ang mga file sa secured na server at hindi bukas sa publiko. Naka-encrypt ang password, at ang mga code ay ipinapadala lang sa inyong sariling mobile number o email. Ang ID check at selfie check ay ginagawa sa inyong sariling phone o computer.</p>

        <h2>Cookies</h2>
        <p>Isang cookie lang ang ginagamit ng SeniorCare para manatili kayong naka-sign in at para sa seguridad ng mga form. Walang tracking o advertising cookies. Ang pagtanggap sa notice na ito at ang napili ninyong laki ng letra ay sa inyong device lang naitatala.</p>

        <h2>Ang inyong mga karapatan</h2>
        <p>Ayon sa Data Privacy Act, may karapatan kayong:</p>
        <ul>
            <li>Malaman kung paano ginagamit ang inyong impormasyon</li>
            <li>Makita at makakuha ng kopya ng inyong impormasyon</li>
            <li>Ipaayos ang maling impormasyon (sa My Profile, o sa OSCA Office)</li>
            <li>Tumutol, o ipabura ang impormasyong hindi na kailangan</li>
            <li>Magreklamo sa National Privacy Commission (privacy.gov.ph)</li>
        </ul>

        <h2>Makipag-ugnayan</h2>
        <p>
            OSCA Bansud: {{ $pvAddress }}.
            @if($pvPhone) Telepono: {{ $pvPhone }}. @endif
            @if($pvEmail) Email: {{ $pvEmail }}. @endif
        </p>

        <p class="pv-note">Sa pagpaparehistro at paggamit ng SeniorCare, pumapayag kayo na gamitin ang inyong impormasyon para sa mga layuning nakasulat dito.</p>
    </div>
</div>

@include('includes.footer')
