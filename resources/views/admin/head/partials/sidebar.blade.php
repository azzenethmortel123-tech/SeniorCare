<link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}?v=20261216c">
<link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216c">
@if(session('role') === 'head_admin')
    <link rel="stylesheet" href="{{ asset('assets/css/head-admin-ui.css') }}?v=20261216c">
@endif
<style>
    #sidebarPanel.sidebar-panel {
        --head-sidebar-bg: #244b30;
        --head-sidebar-hover: var(--os-forest-2, #315f3b);
        --head-sidebar-active: #477f50;
        --head-sidebar-active-text: #fff;
    }
    #sidebarPanel.sidebar-panel[data-sidebar-role="federation_president"] {
        --head-sidebar-bg: #245e69;
        --head-sidebar-hover: #317481;
        --head-sidebar-active: #3c8995;
        --head-sidebar-active-text: #fff;
    }
    #sidebarPanel.sidebar-panel {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1040;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        width: 260px;
        height: 100vh;
        height: 100dvh;
        overflow-x: hidden;
        overflow-y: auto;
        background: var(--head-sidebar-bg);
        box-shadow: 2px 0 8px rgba(0, 0, 0, .1);
    }

    #sidebarPanel.sidebar-panel > div:first-child {
        display: flex;
        flex: 0 0 auto;
        flex-direction: column;
    }

    #sidebarPanel .sidebar-logo-area {
        flex: 0 0 auto;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
    }

    #sidebarPanel .sidebar-brand-title {
        margin: 0;
        color: #fff;
        font-size: 1rem;
        font-weight: 700;
        letter-spacing: .5px;
    }

    #sidebarPanel .sidebar-nav {
        display: flex !important;
        flex: 0 0 auto;
        flex-flow: column nowrap !important;
        align-items: stretch !important;
        padding: 8px;
    }

    #sidebarPanel .sidebar-nav > .nav-link {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 9px;
        width: 100%;
        box-sizing: border-box;
        margin-bottom: 2px;
        padding: 8px 11px;
        border-radius: 6px;
        color: #e8f1e9;
        font-size: .82rem;
        font-weight: 600;
        text-decoration: none;
        white-space: normal;
        transition: color .15s ease, background .15s ease;
    }

    #sidebarPanel .sidebar-nav > .nav-link:hover {
        color: #fff;
        background: var(--head-sidebar-hover);
    }

    #sidebarPanel .sidebar-nav > .nav-link.active {
        background: var(--head-sidebar-active);
        color: var(--head-sidebar-active-text) !important;
    }

    #sidebarPanel .sidebar-nav {
        gap: 1px;
    }

    #sidebarPanel .sidebar-nav-group {
        width: 100%;
        margin: 0 0 1px;
    }

    #sidebarPanel .sidebar-nav-group > summary {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 36px;
        padding: 7px 11px;
        border-radius: 6px;
        color: #e8f1e9;
        cursor: pointer;
        font-size: .82rem;
        font-weight: 650;
        list-style: none;
        transition: color .15s ease, background .15s ease;
    }

    #sidebarPanel .sidebar-nav-group > summary::-webkit-details-marker {
        display: none;
    }

    #sidebarPanel .sidebar-nav-group > summary::marker {
        content: "";
    }

    #sidebarPanel .sidebar-nav-group > summary:hover,
    #sidebarPanel .sidebar-nav-group[open] > summary {
        color: #fff;
        background: var(--head-sidebar-hover);
    }

    #sidebarPanel .sidebar-nav-group > summary > i:first-child {
        width: 18px;
        font-size: 1rem;
        text-align: center;
    }

    #sidebarPanel .sidebar-nav-group > summary .sidebar-group-chevron {
        margin-left: auto;
        font-size: .75rem;
        transition: transform .15s ease;
    }

    #sidebarPanel .sidebar-nav-group[open] > summary .sidebar-group-chevron {
        transform: rotate(180deg);
    }

    #sidebarPanel .sidebar-nav-group.has-active > summary {
        color: #fff;
    }

    #sidebarPanel .sidebar-nav-group-links {
        display: flex;
        flex-direction: column;
        gap: 1px;
        margin: 1px 0 4px 20px;
        padding-left: 7px;
        border-left: 1px solid var(--head-sidebar-hover);
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 31px;
        margin: 0;
        padding: 5px 8px;
        border-radius: 5px;
        color: #dce8dd;
        font-size: .77rem;
        font-weight: 550;
        text-decoration: none;
        transition: color .15s ease, background .15s ease;
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link:hover {
        color: #fff;
        background: var(--head-sidebar-hover);
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link.active {
        background: var(--head-sidebar-active);
        color: var(--head-sidebar-active-text) !important;
        font-weight: 700;
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link i {
        width: 16px;
        flex: 0 0 16px;
        font-size: .9rem;
        font-style: normal;
        font-weight: 400;
        line-height: 1;
        text-align: center;
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link.is-disabled {
        color: rgba(220, 232, 221, .58);
        cursor: not-allowed;
    }

    #sidebarPanel .sidebar-nav-group-links > .nav-link.is-disabled:hover {
        background: transparent;
        color: rgba(220, 232, 221, .58);
    }

    #sidebarPanel .sidebar-footer {
        flex: 0 0 auto;
        padding: 10px 12px;
        border-top: 1px solid var(--head-sidebar-hover);
    }

    #sidebarPanel .btn-logout {
        display: flex;
        justify-content: center;
        gap: 8px;
        padding: 8px 12px;
        border: 1px solid var(--os-danger, #b71c1c);
        border-radius: 5px;
        background: var(--os-danger, #c62828);
        color: #fff;
        font-weight: 700;
        text-decoration: none;
    }

    #sidebarPanel .btn-logout:hover {
        background: #a91f1f;
        color: #fff;
    }

    @media (max-width: 991.98px) {
        #sidebarPanel.sidebar-panel {
            left: 0;
            height: 100vh;
            height: 100dvh;
            margin-left: calc(-1 * 260px);
            transition: margin-left .2s ease;
        }

        #sidebarPanel.sidebar-panel.show,
        #sidebarPanel.sidebar-panel.mobile-show {
            margin-left: 0;
        }
    }
</style>

<aside class="sidebar-panel" id="sidebarPanel" data-sidebar-role="{{ session('role') }}">
    <div>
        <div class="sidebar-logo-area d-flex align-items-center gap-3">
            <img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo" style="width:42px;height:42px;object-fit:contain;border-radius:50%;">
            <div>
                <h5 class="sidebar-brand-title">SENIORCARE</h5>
                <span class="text-white-50 d-block" style="font-size: .78rem; font-weight: 600;">
                    {{ session('role') === 'federation_president' ? 'FEDERATION PRESIDENT' : 'OSCA HEAD ADMIN' }}
                </span>
            </div>
        </div>

        <nav class="nav sidebar-nav flex-column">
            @if(session('role') === 'head_admin')
                {{-- Five groups by kind of work. Every page and permission is the same as before; only the menu is regrouped. --}}
                @php
                    $recordsActive = request()->routeIs('admin.head.seniors*', 'admin.seniors.show', 'admin.health-profile.show', 'admin.head.senior_id_issuance', 'admin.senior_account_claims.*', 'admin.head.archive_requests*', 'admin.head.validation*', 'admin.head.archived', 'admin.reports.health', 'admin.health_referrals.*');
                    $benefitsActive = request()->routeIs('admin.head.services*', 'admin.head.allowances*', 'admin.allowances.*', 'admin.head.pension_no_show_schedules', 'admin.reports.incentives*', 'admin.applications.track*');
                    $communityActive = request()->routeIs('admin.head.events*', 'admin.events.*', 'admin.head.announcements*', 'admin.announcements*', 'admin.chat.*');
                    $reportsActive = !request()->routeIs('admin.reports.health', 'admin.reports.incentives*')
                        && request()->routeIs('admin.head.reports*', 'admin.reports.*', 'admin.head.beneficiary_ranking*', 'admin.head.dss_policy*', 'admin.head.dss_reports');
                    $navLink = fn (bool $active) => 'nav-link' . ($active ? ' active' : '');
                @endphp

                <a class="{{ $navLink(request()->routeIs('admin.head.dashboard')) }}" href="{{ route('admin.head.dashboard') }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>

                <details class="sidebar-nav-group {{ $recordsActive ? 'has-active' : '' }}" {{ $recordsActive ? 'open' : '' }}>
                    <summary><i class="bi bi-people-fill"></i> Senior Records <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="{{ $navLink(request()->routeIs('admin.head.seniors', 'admin.head.seniors.*', 'admin.seniors.show')) }}" href="{{ route('admin.head.seniors') }}"><i class="bi bi-list-ul"></i> Masterlist</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.senior_id_issuance')) }}" href="{{ route('admin.head.senior_id_issuance') }}"><i class="bi bi-person-vcard-fill"></i> OSCA ID Issuance</a>
                        @if(config('osca_features.manual_account_verification'))
                        <a class="{{ $navLink(request()->routeIs('admin.senior_account_claims.*')) }}" href="{{ route('admin.senior_account_claims.index') }}"><i class="bi bi-person-check-fill"></i> Account Verification</a>
                        @endif
                        <a class="{{ $navLink(request()->routeIs('admin.head.archive_requests*')) }}" href="{{ route('admin.head.archive_requests') }}"><i class="bi bi-inbox-fill"></i> Archive / Restore Requests</a>
                        @if(\Illuminate\Support\Facades\Route::has('admin.head.validation'))
                        <a class="{{ $navLink(request()->routeIs('admin.head.validation*')) }}" href="{{ route('admin.head.validation') }}"><i class="bi bi-clipboard2-check-fill"></i> Yearly Validation</a>
                        @endif
                        <a class="{{ $navLink(request()->routeIs('admin.reports.health', 'admin.health-profile.show')) }}" href="{{ route('admin.reports.health') }}"><i class="bi bi-heart-pulse-fill"></i> Health Monitoring</a>
                        <a class="{{ $navLink(request()->routeIs('admin.health_referrals.*')) }}" href="{{ route('admin.health_referrals.index') }}"><i class="bi bi-clipboard2-pulse-fill"></i> Health Referrals</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.archived')) }}" href="{{ route('admin.head.archived') }}"><i class="bi bi-archive-fill"></i> Archived Records</a>
                    </div>
                </details>

                <details class="sidebar-nav-group {{ $benefitsActive ? 'has-active' : '' }}" {{ $benefitsActive ? 'open' : '' }}>
                    <summary><i class="bi bi-cash-coin"></i> Services &amp; Benefits <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="{{ $navLink(request()->routeIs('admin.head.services*', 'admin.reports.incentives*')) }}" href="{{ route('admin.head.services') }}"><i class="bi bi-clipboard2-check-fill"></i> Service Applications</a>
                        <a class="{{ $navLink(request()->routeIs('admin.applications.track*')) }}" href="{{ route('admin.applications.track') }}"><i class="bi bi-search"></i> Track Application</a>
                        <a class="{{ $navLink(request()->routeIs('admin.forms.library')) }}" href="{{ route('admin.forms.library') }}"><i class="bi bi-printer-fill"></i> Forms Library</a>
                        <span class="sidebar-nav-sublabel">Pensions</span>
                        <a class="{{ $navLink(request()->routeIs('admin.head.allowances.create')) }}" href="{{ route('admin.head.allowances.create') }}"><i class="bi bi-building"></i> Roster &amp; Release Setup</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.allowances', 'admin.head.allowances.view', 'admin.allowances.*')) }}" href="{{ route('admin.head.allowances') }}"><i class="bi bi-people"></i> Barangay Beneficiaries</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.pension_no_show_schedules')) }}" href="{{ route('admin.head.pension_no_show_schedules') }}"><i class="bi bi-calendar2-week"></i> Release Schedules</a>
                    </div>
                </details>

                <details class="sidebar-nav-group {{ $communityActive ? 'has-active' : '' }}" {{ $communityActive ? 'open' : '' }}>
                    <summary><i class="bi bi-megaphone-fill"></i> Community <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="{{ $navLink(request()->routeIs('admin.head.events*', 'admin.events.*')) }}" href="{{ route('admin.head.events') }}"><i class="bi bi-calendar-event-fill"></i> Programs and Events</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.announcements*', 'admin.announcements*')) }}" href="{{ route('admin.head.announcements') }}"><i class="bi bi-megaphone"></i> Announcements</a>
                        <a class="{{ $navLink(request()->routeIs('admin.chat.*')) }}" href="{{ route('admin.chat.inbox') }}"><i class="bi bi-chat-dots-fill"></i> Messages</a>
                    </div>
                </details>

                <details class="sidebar-nav-group {{ $reportsActive ? 'has-active' : '' }}" {{ $reportsActive ? 'open' : '' }}>
                    <summary><i class="bi bi-bar-chart-line-fill"></i> Reports &amp; Analysis <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="{{ $navLink(request()->routeIs('admin.head.reports*', 'admin.reports.*') && !request()->routeIs('admin.reports.health', 'admin.reports.incentives*')) }}" href="{{ route('admin.head.reports') }}"><i class="bi bi-file-earmark-bar-graph"></i> Reports</a>
                        <span class="sidebar-nav-sublabel">Decision Support (DSS)</span>
                        <a class="{{ $navLink(request()->routeIs('admin.head.beneficiary_ranking*')) }}" href="{{ route('admin.head.beneficiary_ranking') }}"><i class="bi bi-speedometer2"></i> DSS Assessment</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.dss_policy*')) }}" href="{{ route('admin.head.dss_policy') }}"><i class="bi bi-sliders"></i> Policy &amp; Criteria</a>
                        <a class="{{ $navLink(request()->routeIs('admin.head.dss_reports')) }}" href="{{ route('admin.head.dss_reports') }}"><i class="bi bi-clipboard-data"></i> DSS Reports</a>
                    </div>
                </details>

            @else
                @php
                    $federationServicesActive = request()->routeIs('admin.federation.service_applications.*', 'admin.federation.pension_no_show_schedules*', 'admin.federation.pension_releases*', 'admin.applications.track*', 'admin.forms.library*');
                    $federationCoordinationActive = request()->routeIs('admin.federation.archive_reports', 'admin.federation.id_handoffs');
                    $federationSharingActive = request()->routeIs('admin.federation.broadcasts', 'admin.federation.announcements', 'admin.federation.events');
                @endphp
                <a class="nav-link {{ request()->routeIs('admin.federation.dashboard') ? 'active' : '' }}" href="{{ route('admin.federation.dashboard') }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
                <details class="sidebar-nav-group {{ $federationServicesActive ? 'has-active' : '' }}" {{ $federationServicesActive ? 'open' : '' }}>
                    <summary><i class="bi bi-heart-pulse-fill"></i> Services &amp; Benefits <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="nav-link {{ request()->routeIs('admin.federation.service_applications.*') ? 'active' : '' }}" href="{{ route('admin.federation.service_applications.index') }}"><i class="bi bi-file-earmark-text-fill"></i> Service Applications</a>
                        <a class="nav-link {{ request()->routeIs('admin.federation.pension_no_show_schedules*', 'admin.federation.pension_releases*') ? 'active' : '' }}" href="{{ route('admin.federation.pension_releases') }}"><i class="bi bi-cash-stack"></i> Pensions &amp; Allowances</a>
                        <a class="nav-link {{ request()->routeIs('admin.applications.track*') ? 'active' : '' }}" href="{{ route('admin.applications.track') }}"><i class="bi bi-search"></i> Track Application</a>
                        <a class="nav-link {{ request()->routeIs('admin.forms.library*') ? 'active' : '' }}" href="{{ route('admin.forms.library') }}"><i class="bi bi-printer-fill"></i> Forms Library</a>
                    </div>
                </details>
                <details class="sidebar-nav-group {{ $federationCoordinationActive ? 'has-active' : '' }}" {{ $federationCoordinationActive ? 'open' : '' }}>
                    <summary><i class="bi bi-arrow-left-right"></i> Barangay Coordination <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="nav-link {{ request()->routeIs('admin.federation.archive_reports') ? 'active' : '' }}" href="{{ route('admin.federation.archive_reports') }}"><i class="bi bi-inbox-fill"></i> Incoming Reports</a>
                        <a class="nav-link {{ request()->routeIs('admin.federation.id_handoffs') ? 'active' : '' }}" href="{{ route('admin.federation.id_handoffs') }}"><i class="bi bi-person-vcard-fill"></i> OSCA ID Handoffs</a>
                    </div>
                </details>
                <details class="sidebar-nav-group {{ $federationSharingActive ? 'has-active' : '' }}" {{ $federationSharingActive ? 'open' : '' }}>
                    <summary><i class="bi bi-megaphone-fill"></i> Information Sharing <i class="bi bi-chevron-down sidebar-group-chevron"></i></summary>
                    <div class="sidebar-nav-group-links">
                        <a class="nav-link {{ request()->routeIs('admin.federation.broadcasts') ? 'active' : '' }}" href="{{ route('admin.federation.broadcasts') }}"><i class="bi bi-broadcast"></i> Barangay Broadcasts</a>
                        <a class="nav-link {{ request()->routeIs('admin.federation.announcements') ? 'active' : '' }}" href="{{ route('admin.federation.announcements') }}"><i class="bi bi-megaphone"></i> Announcements</a>
                        <a class="nav-link {{ request()->routeIs('admin.federation.events') ? 'active' : '' }}" href="{{ route('admin.federation.events') }}"><i class="bi bi-calendar-event"></i> Events</a>
                    </div>
                </details>
                <a class="nav-link {{ request()->routeIs('admin.federation.reports') ? 'active' : '' }}" href="{{ route('admin.federation.reports') }}">
                    <i class="bi bi-bar-chart-line-fill"></i> Reports
                </a>
            @endif

        </nav>
    </div>

    <div class="sidebar-footer">
        <a href="{{ route('head.logout') }}" class="btn-logout"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="bi bi-box-arrow-right fs-5"></i> Sign Out
        </a>
        <form id="logout-form" action="{{ route('head.logout') }}" method="POST" style="display: none;">
            @csrf
        </form>
    </div>
</aside>

<div class="sidebar-mobile-backdrop" id="sidebarMobileBackdrop" aria-hidden="true"></div>

<script>
    (() => {
        const sidebar = document.getElementById('sidebarPanel');
        const backdrop = document.getElementById('sidebarMobileBackdrop');
        if (!sidebar || !backdrop) return;

        const closeSidebar = () => {
            sidebar.classList.remove('show', 'mobile-show');
            backdrop.classList.remove('show');
        };
        const syncBackdrop = () => {
            backdrop.classList.toggle('show', window.matchMedia('(max-width: 991.98px)').matches
                && (sidebar.classList.contains('show') || sidebar.classList.contains('mobile-show')));
        };

        backdrop.addEventListener('click', closeSidebar);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeSidebar();
        });
        document.addEventListener('click', (event) => {
            if (!window.matchMedia('(max-width: 991.98px)').matches
                || !(sidebar.classList.contains('show') || sidebar.classList.contains('mobile-show'))
                || sidebar.contains(event.target)
                || event.target.closest('#sidebarToggle')) {
                return;
            }
            closeSidebar();
        });
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeSidebar));
        new MutationObserver(syncBackdrop).observe(sidebar, { attributes: true, attributeFilter: ['class'] });
        window.addEventListener('resize', syncBackdrop);
        syncBackdrop();
    })();
</script>

<style>
    .sidebar-mobile-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1039;
        background: rgba(15, 23, 42, .48);
    }

    @media (max-width: 991.98px) {
        .sidebar-mobile-backdrop.show {
            display: block;
        }

        #sidebarPanel.sidebar-panel {
            z-index: 1040;
            transform: translateX(-100%);
            margin-left: 0;
            transition: transform .22s ease;
        }

        #sidebarPanel.sidebar-panel.show,
        #sidebarPanel.sidebar-panel.mobile-show {
            transform: translateX(0);
            margin-left: 0;
        }
    }
</style>
<link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261216c">

@include('partials.admin_floating_chat')
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
