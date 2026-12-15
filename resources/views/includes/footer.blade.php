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
                <span class="pub-footer-label">PORTALS</span>
                <a href="{{ route('senior.login.form') }}">Senior Login</a>
                <a href="{{ route('admin.login') }}">Admin Login</a>
                <a href="{{ route('senior.register') }}">Register</a>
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
<style>
    .pub-footer { background: #12271b; color: #d9d2be; }
    .pub-footer-inner { display: flex; flex-direction: column; gap: 32px; max-width: 1200px; margin: 0 auto; padding: 64px 32px 32px; }
    .pub-footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 32px; }
    .pub-footer-col { display: flex; flex-direction: column; gap: 10px; font-size: 14px; line-height: 1.6; }
    .pub-footer-col a { color: #d9d2be; text-decoration: underline; text-underline-offset: 3px; }
    .pub-footer-col a:hover { color: #f7f1e3; }
    .pub-footer-brand { color: #f7f1e3; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 26px; font-weight: 600; }
    .pub-footer-label { color: #c9a24a; font-size: 12px; letter-spacing: 2px; }
    .pub-footer-privacy { max-width: 820px; margin: 0; color: #a9a38f; font-size: 13px; line-height: 1.6; }
    .pub-footer-privacy strong { color: #c9a24a; font-weight: 600; }
    .pub-footer-rule { height: 1px; background: rgba(201, 162, 74, .3); }
    .pub-footer-copy { color: #a9a38f; font-size: 13px; }
    @media (max-width: 575px) { .pub-footer-inner { padding: 48px 16px 28px; } }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.help_widget', ['helpSource' => 'landing'])
</body>
</html>
