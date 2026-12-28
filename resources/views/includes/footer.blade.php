@php
    $office = \App\Services\SystemSettingsService::class;
    $officeAddress = $office::get('office_address');
    $officeHours = $office::get('office_hours');
    $officePhone = $office::get('office_phone');
    $officeEmail = $office::get('office_email');
@endphp
<footer id="contact" class="pub-footer mt-auto">
    <div class="pub-footer-inner">
        <div class="pub-footer-grid">
            <div class="pub-footer-col">
                <span class="pub-footer-brand">SeniorCare</span>
                <span>A Decision Support System for Senior Citizens Assistance Services of OSCA Bansud.</span>
            </div>
            <div class="pub-footer-col">
                <span class="pub-footer-label">OFFICE</span>
                @if($officeAddress)<span>{{ $officeAddress }}</span>@endif
                @if($officeHours)<span>{{ $officeHours }}</span>@endif
            </div>
            <div class="pub-footer-col">
                <span class="pub-footer-label">CONTACT</span>
                @if($officePhone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $officePhone) }}">{{ $officePhone }}</a>@endif
                @if($officeEmail)<a href="mailto:{{ $officeEmail }}">{{ $officeEmail }}</a>@endif
                @if(!$officePhone && !$officeEmail)<span>Visit the OSCA office at the Municipal Hall.</span>@endif
            </div>
            <div class="pub-footer-col">
                <span class="pub-footer-label">PAGES</span>
                <a href="{{ url('services') }}">Services</a>
                <a href="{{ url('osca') }}">OSCA Officials</a>
                <a href="{{ url('about') }}">About</a>
                <a href="{{ route('privacy.notice') }}">Data Privacy Notice</a>
            </div>
            <div class="pub-footer-col">
                <span class="pub-footer-label">PORTALS</span>
                <a href="{{ route('senior.login.form') }}">Senior Login</a>
                <a href="{{ route('admin.login') }}">Admin Login</a>
                <a href="{{ route('senior.register') }}">Register</a>
                @if(\Illuminate\Support\Facades\Route::has('public.track'))<a href="{{ route('public.track') }}">Check an Application</a>@endif
            </div>
        </div>
        <p class="pub-footer-privacy">
            <strong>Data Privacy Notice (RA 10173):</strong> In compliance with the Data Privacy Act of 2012, all personal and sensitive
            information gathered during registration is kept confidential and used only for senior citizen programs.
        </p>
        <div class="pub-footer-rule"></div>
        <span class="pub-footer-copy">© {{ date('Y') }} SeniorCare – OSCA Bansud. All rights reserved.</span>
    </div>
</footer>
<aside id="privacyNoticeBanner" class="privacy-notice-banner" aria-label="Data privacy notice" hidden>
    <div class="privacy-notice-message">
        <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
        <p>
            SeniorCare uses an essential cookie to keep you signed in and secure forms. We do not use tracking or advertising cookies.
            Read our <a href="{{ route('privacy.notice') }}">Data Privacy Notice</a>.
        </p>
    </div>
    <button type="button" class="privacy-notice-dismiss" id="privacyNoticeDismiss">OK</button>
</aside>
<style>
    .pub-footer { background: var(--os-forest, #123B2A); color: #E2DCCB; }
    .pub-footer-inner { display: flex; flex-direction: column; gap: 32px; max-width: 1200px; margin: 0 auto; padding: 64px 32px 32px; }
    .pub-footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 32px; }
    .pub-footer-col { display: flex; flex-direction: column; gap: 10px; font-size: 14px; line-height: 1.6; }
    .pub-footer-col a { color: #E2DCCB; text-decoration: underline; text-underline-offset: 3px; }
    .pub-footer-col a:hover { color: var(--os-ivory, #F7F3E9); }
    .pub-footer-brand { color: var(--os-ivory, #F7F3E9); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 26px; font-weight: 600; }
    .pub-footer-label { color: var(--os-amber, #D49A3A); font-size: 12px; letter-spacing: 2px; }
    .pub-footer-privacy { max-width: 820px; margin: 0; color: #B9B39F; font-size: 13px; line-height: 1.6; }
    .pub-footer-privacy strong { color: var(--os-amber, #D49A3A); font-weight: 600; }
    .pub-footer-rule { height: 1px; background: rgba(201, 162, 74, .3); }
    .pub-footer-copy { color: #B9B39F; font-size: 13px; }
    @media (max-width: 575px) { .pub-footer-inner { padding: 48px 16px 28px; } }
    .privacy-notice-banner {
        position: fixed;
        z-index: 2100;
        right: 16px;
        bottom: max(16px, env(safe-area-inset-bottom));
        left: 16px;
        width: min(620px, calc(100% - 32px));
        max-height: calc(100vh - 32px);
        max-height: calc(100dvh - 32px - env(safe-area-inset-top));
        overflow-y: auto;
        margin: 0 auto;
        padding: 18px;
        border: 1px solid rgba(201, 162, 74, .65);
        border-radius: 20px;
        background: rgba(18, 39, 27, .97);
        box-shadow: 0 12px 36px rgba(0, 0, 0, .35);
        color: var(--os-ivory, #F7F3E9);
    }
    .privacy-notice-banner[hidden] { display: none !important; }
    .privacy-notice-message { display: flex; gap: 14px; align-items: flex-start; }
    .privacy-notice-message > i { flex: none; margin-top: 3px; color: var(--os-amber, #D49A3A); font-size: 1.35rem; }
    .privacy-notice-message p { margin: 0; color: var(--os-ivory, #F7F3E9); font-size: 15px; line-height: 1.55; }
    .privacy-notice-message a { color: var(--os-amber, #D49A3A); font-weight: 700; text-underline-offset: 3px; }
    .privacy-notice-message a:hover { color: #fff; }
    .privacy-notice-dismiss {
        width: 100%;
        min-height: 48px;
        margin-top: 16px;
        border: 0;
        border-radius: 999px;
        background: var(--os-ivory, #F7F3E9);
        color: var(--os-forest, #123B2A);
        font: inherit;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
    }
    .privacy-notice-dismiss:hover { background: #fff; }
    .privacy-notice-dismiss:focus-visible { outline: 3px solid #fff !important; outline-offset: 3px !important; }
    @media (max-width: 575px) {
        .privacy-notice-banner { right: 10px; bottom: max(12px, env(safe-area-inset-bottom)); left: 10px; width: calc(100% - 20px); padding: 16px; }
        .privacy-notice-message p { font-size: 14px; }
        .privacy-notice-dismiss { min-height: 46px; }
    }
</style>

<script>
    (() => {
        const banner = document.getElementById('privacyNoticeBanner');
        const dismiss = document.getElementById('privacyNoticeDismiss');
        if (!banner || !dismiss) return;

        const storageKey = 'seniorcare_privacy_notice_acknowledged_v1';
        try {
            if (window.localStorage.getItem(storageKey) !== '1') banner.hidden = false;
        } catch (error) {
            console.warn('Could not read the privacy notice preference.', error);
            banner.hidden = false;
        }

        dismiss.addEventListener('click', () => {
            banner.hidden = true;
            try {
                window.localStorage.setItem(storageKey, '1');
            } catch (error) {
                console.warn('Could not save the privacy notice preference.', error);
            }
        });
    })();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.login_modal')
@include('partials.help_widget', ['helpSource' => 'landing'])
</body>
</html>
