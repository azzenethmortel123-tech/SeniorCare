{{-- Senior navigation: sidebar on desktop, drawer + bottom bar on phones. Styles: assets/css/senior-ui.css.
     Works with the older pages too: the sidebar keeps id="seniorSidebar" and the "show" class that
     partials/sidebar_mobile_toggle toggles. --}}
@php
    $limited = (bool) session('senior_limited_access');
    $navItems = $limited ? [] : [
        ['senior.dashboard', 'senior.dashboard', 'bi-house-door-fill', 'Home'],
        ['senior.calendar', 'senior.calendar*', 'bi-calendar3', 'My Calendar'],
        ['senior.services', ['senior.services', 'senior.my_applications', 'senior.status_history'], 'bi-gift-fill', 'Services'],
        ['senior.incentives', 'senior.incentives', 'bi-wallet2', 'Financial Incentives'],
        ['senior.benefits', 'senior.benefits', 'bi-bag-check-fill', 'What I Received'],
        ['senior.announcements', 'senior.announcements', 'bi-megaphone-fill', 'Announcements'],
        ['senior.discount_reports.index', 'senior.discount_reports.*', 'bi-flag-fill', 'Discount Complaint'],
    ];
    $healthItems = array_values(array_filter([
        ['senior.health_profile', 'senior.health_profile*', 'bi-clipboard2-pulse-fill', 'Health Profile'],
        $limited ? null : ['senior.health_update', 'senior.health_update*', 'bi-heart-pulse', 'Health Update'],
        $limited ? null : ['senior.emergency_card', 'senior.emergency_card', 'bi-person-vcard-fill', 'Emergency Card'],
    ]));
    $accountItems = $limited ? [] : [
        ['senior.profile', 'senior.profile*', 'bi-person-fill', 'My Profile'],
        // Account Settings stay with the senior; a family member does not see them.
        \App\Services\SeniorFamilyAccess::isFamilySession() ? null : ['senior.account.settings', 'senior.account.settings*', 'bi-gear-fill', 'Account Settings'],
        ['senior.chat.index', 'senior.chat.*', 'bi-chat-dots-fill', 'Messages'],
        ['senior.about_osca', 'senior.about_osca', 'bi-building-fill', 'About OSCA'],
    ];
    $accountItems = array_values(array_filter($accountItems));
    $isActive = fn ($patterns) => request()->routeIs(...(array) $patterns);
@endphp

<aside class="sc-sidebar" id="seniorSidebar" aria-label="{{ __('Main menu') }}">
    <div class="sc-brand">
        <img src="{{ osca_logo() }}" alt="">
        <div><strong>SENIORCARE</strong><span>OSCA BANSUD</span></div>
    </div>
    <button type="button" class="sc-close" data-sc-close aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>

    {{-- Menu and settings scroll together, so the menu keeps its room on short screens. --}}
    <div class="sc-side-scroll">
    <nav class="sc-nav">
        @foreach([['', $navItems], ['My Health', $healthItems], ['My Account', $accountItems]] as [$group, $items])
            @if($items)
                @if($group)<span class="sc-nav-label">{{ __($group) }}</span>@endif
                @foreach($items as [$route, $patterns, $icon, $label])
                    <a href="{{ route($route) }}" class="{{ $isActive($patterns) ? 'active' : '' }}" @if($isActive($patterns)) aria-current="page" @endif>
                        <i class="bi {{ $icon }}" aria-hidden="true"></i> {{ __($label) }}
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="sc-sidebar-foot">
        {{-- Bigger letters for seniors who need them; kept on this device. --}}
        <span class="sc-lang-label" id="scTextLabel"><i class="bi bi-fonts" aria-hidden="true"></i> {{ __('Text size') }}</span>
        <div class="sc-lang sc-textsize" role="group" aria-labelledby="scTextLabel">
            <button type="button" data-sc-text="" aria-pressed="true" aria-label="{{ __('Normal text') }}" title="{{ __('Normal text') }}">A</button>
            <button type="button" data-sc-text="lg" aria-pressed="false" aria-label="{{ __('Large text') }}" title="{{ __('Large text') }}">A+</button>
            <button type="button" data-sc-text="xl" aria-pressed="false" aria-label="{{ __('Larger text') }}" title="{{ __('Larger text') }}">A++</button>
        </div>
        <script>
            (() => {
                const root = document.documentElement;
                const sync = () => document.querySelectorAll('[data-sc-text]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.scText === (root.dataset.scText || ''))));
                sync();
                document.querySelectorAll('[data-sc-text]').forEach((b) => b.addEventListener('click', () => {
                    if (b.dataset.scText) { root.dataset.scText = b.dataset.scText; } else { delete root.dataset.scText; }
                    try { localStorage.setItem('sc_text', b.dataset.scText); } catch (e) {}
                    sync();
                }));
            })();
        </script>
        {{-- Install as an app: shown only when the phone or computer can (assets/js/osca-pwa.js). --}}
        <div class="sc-app-install">
            <button type="button" class="sc-btn small w-100" data-pwa-install hidden><i class="bi bi-phone" aria-hidden="true"></i> {{ __('Install the app') }}</button>
            <a href="#" class="sc-btn small w-100" data-pwa-apk hidden><i class="bi bi-android2" aria-hidden="true"></i> {{ __('Install the app') }}</a>
            <button type="button" class="sc-btn outline small w-100 sc-push-toggle" data-push-toggle hidden><i class="bi bi-bell" aria-hidden="true"></i> <span data-push-label>{{ __('Turn on notifications') }}</span></button>
        </div>
        <form method="POST" action="{{ route('portal.language') }}">
            @csrf
            <span class="sc-lang-label" id="scLangLabel"><i class="bi bi-translate" aria-hidden="true"></i> {{ __('Language') }}</span>
            <div class="sc-lang" role="group" aria-labelledby="scLangLabel">
                <button type="submit" name="locale" value="tl" aria-pressed="{{ app()->getLocale() === 'tl' ? 'true' : 'false' }}">Tagalog</button>
                <button type="submit" name="locale" value="en" aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">English</button>
            </div>
        </form>
        <form method="POST" action="{{ route('senior.logout') }}">
            @csrf
            <button type="submit" class="sc-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> {{ __('Sign Out') }}</button>
        </form>
    </div>
    </div>
</aside>
<div class="sc-backdrop" data-sc-close></div>

<nav class="sc-bottomnav" aria-label="{{ __('Quick menu') }}">
    @if($limited)
        <a href="{{ route('senior.health_profile') }}" class="{{ $isActive('senior.health_profile*') ? 'active' : '' }}" style="grid-column: span 4;"><i class="bi bi-clipboard2-pulse-fill"></i>{{ __('Health Profile') }}</a>
    @else
        <a href="{{ route('senior.dashboard') }}" class="{{ $isActive('senior.dashboard') ? 'active' : '' }}"><i class="bi bi-house-door-fill"></i>{{ __('Home') }}</a>
        <a href="{{ route('senior.services') }}" class="{{ $isActive(['senior.services', 'senior.my_applications', 'senior.status_history']) ? 'active' : '' }}"><i class="bi bi-gift-fill"></i>{{ __('Services') }}</a>
        <a href="{{ route('senior.announcements') }}" class="{{ $isActive('senior.announcements') ? 'active' : '' }}"><i class="bi bi-megaphone-fill"></i>{{ __('News') }}</a>
        <a href="{{ route('senior.incentives') }}" class="{{ $isActive('senior.incentives') ? 'active' : '' }}"><i class="bi bi-wallet2"></i>{{ __('Incentives') }}</a>
    @endif
    <button type="button" data-sc-menu aria-controls="seniorSidebar" aria-expanded="false"><i class="bi bi-grid-fill"></i>{{ __('More') }}</button>
</nav>

@once
<script>
    (() => {
        const sidebar = document.getElementById('seniorSidebar');
        const backdrop = document.querySelector('.sc-backdrop');
        if (!sidebar) return;
        const setOpen = (open) => {
            sidebar.classList.toggle('show', open);
            backdrop?.classList.toggle('show', open);
            document.body.classList.toggle('sc-nav-open', open);
            document.querySelectorAll('[data-sc-menu]').forEach((btn) => btn.setAttribute('aria-expanded', String(open)));
            if (open) sidebar.querySelector('.sc-close')?.focus();
        };
        document.querySelectorAll('[data-sc-menu]').forEach((btn) => btn.addEventListener('click', () => setOpen(!sidebar.classList.contains('show'))));
        document.querySelectorAll('[data-sc-close]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && sidebar.classList.contains('show')) setOpen(false); });
        window.matchMedia('(min-width: 992px)').addEventListener('change', (event) => { if (event.matches) setOpen(false); });
    })();
</script>
@endonce
