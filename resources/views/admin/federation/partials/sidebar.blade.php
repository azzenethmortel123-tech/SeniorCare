<aside class="fed-sidebar" id="fedSidebar">
    <div class="fed-brand">
        <img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo">
        <div>
            <h2 class="fed-brand-name">SENIORCARE</h2>
            <span class="fed-brand-role">FEDERATION PRESIDENT</span>
        </div>
    </div>
    <nav class="fed-nav" aria-label="Federation navigation">
        <a class="fed-link {{ request()->routeIs('admin.federation.dashboard') ? 'active' : '' }}" href="{{ route('admin.federation.dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
        @php
            $reportsActive = request()->routeIs('admin.federation.archive_reports');
            $idHandoffsActive = request()->routeIs('admin.federation.id_handoffs');
            // Tracking lives inside Service Applications.
            $applicationsActive = request()->routeIs('admin.federation.service_applications.*', 'admin.applications.track*');
            $pensionsActive = request()->routeIs('admin.federation.pension_no_show_schedules*', 'admin.federation.pension_releases*');
            $formsActive = request()->routeIs('admin.forms.library*');
            $incentivesActive = request()->routeIs('admin.federation.incentives');
            $servicesActive = $applicationsActive || $incentivesActive || $pensionsActive || $formsActive;
            $coordinationActive = $reportsActive || $idHandoffsActive;
            $communicationActive = request()->routeIs('admin.federation.broadcasts', 'admin.federation.announcements', 'admin.federation.events');
        @endphp
        <details class="fed-nav-group" {{ $servicesActive ? 'open' : '' }}>
            <summary><i class="bi bi-heart-pulse-fill"></i> Services &amp; Benefits <i class="bi bi-chevron-down fed-chevron"></i></summary>
            <div class="fed-subnav">
                <a class="fed-link {{ $applicationsActive ? 'active' : '' }}" href="{{ route('admin.federation.service_applications.index') }}">
                    <i class="bi bi-file-earmark-text-fill"></i> Service Applications
                </a>
                <a class="fed-link {{ $incentivesActive ? 'active' : '' }}" href="{{ route('admin.federation.incentives') }}">
                    <i class="bi bi-gift-fill"></i> Financial Incentives
                </a>
                <a class="fed-link {{ $pensionsActive ? 'active' : '' }}" href="{{ route('admin.federation.pension_releases') }}">
                    <i class="bi bi-cash-stack"></i> Pensions &amp; Allowances
                </a>
                <a class="fed-link {{ $formsActive ? 'active' : '' }}" href="{{ route('admin.forms.library') }}">
                    <i class="bi bi-printer-fill"></i> Forms Library
                </a>
            </div>
        </details>
        <details class="fed-nav-group" {{ $coordinationActive ? 'open' : '' }}>
            <summary><i class="bi bi-arrow-left-right"></i> Barangay Coordination <i class="bi bi-chevron-down fed-chevron"></i></summary>
            <div class="fed-subnav">
                <a class="fed-link {{ $reportsActive ? 'active' : '' }}" href="{{ route('admin.federation.archive_reports') }}">
                    <i class="bi bi-inbox-fill"></i> Incoming Reports
                </a>
                <a class="fed-link {{ $idHandoffsActive ? 'active' : '' }}" href="{{ route('admin.federation.id_handoffs') }}">
                    <i class="bi bi-person-vcard-fill"></i> OSCA ID Handoffs
                </a>
            </div>
        </details>
        <details class="fed-nav-group" {{ $communicationActive ? 'open' : '' }}>
            <summary><i class="bi bi-megaphone-fill"></i> Information Sharing <i class="bi bi-chevron-down fed-chevron"></i></summary>
            <div class="fed-subnav">
                <a class="fed-link {{ request()->routeIs('admin.federation.broadcasts') ? 'active' : '' }}" href="{{ route('admin.federation.broadcasts') }}">
                    <i class="bi bi-broadcast"></i> Barangay Broadcasts
                </a>
                <a class="fed-link {{ request()->routeIs('admin.federation.announcements') ? 'active' : '' }}" href="{{ route('admin.federation.announcements') }}">
                    <i class="bi bi-megaphone"></i> Announcements
                </a>
                <a class="fed-link {{ request()->routeIs('admin.federation.events') ? 'active' : '' }}" href="{{ route('admin.federation.events') }}">
                    <i class="bi bi-calendar-event"></i> Events
                </a>
            </div>
        </details>
        <a class="fed-link {{ request()->routeIs('admin.federation.reports') ? 'active' : '' }}" href="{{ route('admin.federation.reports') }}">
            <i class="bi bi-bar-chart-line-fill"></i> Reports
        </a>
    </nav>
    <div class="fed-footer">
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="fed-logout"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</button>
        </form>
    </div>
</aside>
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
