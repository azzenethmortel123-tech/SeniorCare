<link rel="stylesheet" href="{{ asset('assets/css/dashboard-summary-cards.css') }}?v=20261216c">
<style>
    #sidebarPanel.theme-encoder .enc-nav {
        padding: 8px;
    }

    #sidebarPanel.theme-encoder .enc-nav > .enc-link {
        min-height: 36px;
        margin-bottom: 2px;
        padding: 7px 10px;
        gap: 9px;
        font-size: .82rem;
    }

    #sidebarPanel.theme-encoder .enc-nav-group {
        margin-bottom: 2px;
    }

    #sidebarPanel.theme-encoder .enc-nav-group > summary {
        min-height: 36px;
        padding: 7px 10px;
        gap: 9px;
        font-size: .82rem;
    }

    #sidebarPanel.theme-encoder .enc-nav-group-links {
        gap: 1px;
        margin: 1px 0 4px 19px;
        padding-left: 6px;
    }

    #sidebarPanel.theme-encoder .enc-nav-group-links .enc-link {
        min-height: 31px;
        padding: 5px 8px;
        font-size: .77rem;
    }

    /* A closed group shows how many items wait inside; the count hides once the group is open. */
    #sidebarPanel.theme-encoder .enc-group-count { margin-right: 2px; font-size: .7rem; }
    #sidebarPanel.theme-encoder .enc-group-count + .enc-chevron { margin-left: 0 !important; }
    #sidebarPanel.theme-encoder .enc-nav-group[open] > summary .enc-group-count { display: none; }

    .enc-nav .enc-link.is-disabled {
        color: rgba(255, 255, 255, .56);
        cursor: not-allowed;
    }

    .enc-nav .enc-link.is-disabled:hover {
        background: transparent;
        color: rgba(255, 255, 255, .56);
    }
</style>
<link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261226a">
<aside class="enc-sidebar theme-encoder" id="sidebarPanel">
    <div class="enc-logo-area">
        <img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo" style="width:42px;height:42px;object-fit:contain;border-radius:50%;">
        <div class="enc-logo-copy">
            <h5 class="enc-brand-title">SENIORCARE</h5>
            <span class="text-white-50 d-block" style="font-size:.78rem; font-weight:600;">ENCODER PORTAL</span>
        </div>
        @include('partials.admin_notification_bell')
    </div>

    <nav class="enc-nav">
        <a class="enc-link {{ request()->routeIs('admin.encoder.dashboard') ? 'active' : '' }}"
           href="{{ route('admin.encoder.dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        @php
            // Same group names as the other portals: Senior Records, Services & Benefits, Community, Reports.
            $seniorRecordsActive = request()->routeIs(
                'admin.encoder.senior_management.*',
                'admin.senior_account_claims.*',
                'admin.encoder.masterlist_export*',
                'admin.encoder.profile_changes*',
                'admin.encoder.archive_requests*',
                'admin.encoder.archived'
            );
            $servicesActive = request()->routeIs(
                'admin.encoder.service_applications*',
                'admin.discount_reports.*',
                'admin.encoder.incentives*',
                'admin.encoder.allowances',
                'admin.encoder.pension_held*',
                'admin.applications.track*'
            );
            $programsActive = request()->routeIs(
                'admin.encoder.announcements*',
                'admin.encoder.events*'
            );
            $reportsActive = request()->routeIs('admin.encoder.reports.*');
            $reportsGroupActive = $reportsActive || request()->routeIs('admin.forms.library');

            $encoderHeldPensions = \App\Services\PensionHeldAtOffice::count();
            // New applications of OSCA Office services (the Encoder processes them).
            $encoderNewApplications = rescue(fn () => \App\Services\ApplicationRouting::scopeOscaOffice(
                \Illuminate\Support\Facades\DB::table('service_applications')->where('step_status', 'Pending')
            )->count(), 0, false);
            $encoderIncentives = \App\Services\SeniorIncentives::toVerifyCount();
            $encoderArchivePending = rescue(fn () => \App\Models\SeniorArchiveRequest::where('status', 'Pending')->count(), 0, false);
            $servicesWaiting = $encoderHeldPensions + $encoderNewApplications + $encoderIncentives;
        @endphp

        <details class="enc-nav-group {{ $seniorRecordsActive ? 'has-active' : '' }}" {{ $seniorRecordsActive ? 'open' : '' }}>
            <summary><i class="bi bi-people-fill"></i> Senior Records
                @if($encoderArchivePending > 0)<span class="badge rounded-pill text-bg-warning ms-auto enc-group-count" title="Items waiting inside">{{ $encoderArchivePending }}</span>@endif
                <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('admin.encoder.senior_management.search.records*', 'admin.encoder.senior_management.show') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.senior_management.search.records') }}">
                    <i class="bi bi-list-ul"></i> Masterlist
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.senior_management.register*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.senior_management.register') }}">
                    <i class="bi bi-person-plus"></i> Register Senior
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.senior_management.bulk.import*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.senior_management.bulk.import') }}">
                    <i class="bi bi-upload"></i> Bulk Import
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.masterlist_export*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.masterlist_export') }}">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Masterlist Export
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.profile_changes*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.profile_changes') }}">
                    <i class="bi bi-person-lines-fill"></i> Contact Changes
                </a>
                @if(config('osca_features.manual_account_verification'))
                <a class="enc-link {{ request()->routeIs('admin.senior_account_claims.*') ? 'active' : '' }}"
                   href="{{ route('admin.senior_account_claims.index') }}">
                    <i class="bi bi-person-check"></i> Account Verification
                </a>
                @endif
                <a class="enc-link {{ request()->routeIs('admin.encoder.archive_requests*', 'admin.encoder.archived') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.archive_requests') }}">
                    <i class="bi bi-archive"></i> Archives
                    @if($encoderArchivePending > 0)<span class="badge rounded-pill text-bg-warning ms-auto" title="Barangay reports to implement">{{ $encoderArchivePending }}</span>@endif
                </a>
            </div>
        </details>

        <details class="enc-nav-group {{ $servicesActive ? 'has-active' : '' }}" {{ $servicesActive ? 'open' : '' }}>
            <summary><i class="bi bi-cash-coin"></i> Services &amp; Benefits
                @if($servicesWaiting > 0)<span class="badge rounded-pill text-bg-warning ms-auto enc-group-count" title="Items waiting inside">{{ $servicesWaiting }}</span>@endif
                <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('admin.encoder.service_applications*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.service_applications.index') }}">
                    <i class="bi bi-clipboard2-check"></i> Service Applications
                    @if($encoderNewApplications > 0)<span class="badge rounded-pill text-bg-warning ms-auto" title="New applications to receive">{{ $encoderNewApplications }}</span>@endif
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.incentives*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.incentives') }}">
                    <i class="bi bi-gift"></i> Financial Incentives
                    @if($encoderIncentives > 0)<span class="badge rounded-pill text-bg-warning ms-auto" title="Incentive applications to verify">{{ $encoderIncentives }}</span>@endif
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.allowances', 'admin.encoder.pension_held*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.allowances') }}">
                    <i class="bi bi-wallet2"></i> Allowance Releases
                    @if($encoderHeldPensions > 0)<span class="badge rounded-pill text-bg-warning ms-auto" title="Pensions held at the office">{{ $encoderHeldPensions }}</span>@endif
                </a>
                <a class="enc-link {{ request()->routeIs('admin.applications.track*') ? 'active' : '' }}"
                   href="{{ route('admin.applications.track') }}">
                    <i class="bi bi-search"></i> Track Application
                </a>
                @if(\App\Services\DiscountReports::ready())
                    @php $discountReportsNew = \App\Services\DiscountReports::newCount(); @endphp
                    <a class="enc-link {{ request()->routeIs('admin.discount_reports.*') ? 'active' : '' }}"
                       href="{{ route('admin.discount_reports.index') }}">
                        <i class="bi bi-flag"></i> Discount Reports
                        @if($discountReportsNew > 0)<span class="badge rounded-pill text-bg-warning ms-auto" title="New reports">{{ $discountReportsNew }}</span>@endif
                    </a>
                @endif
            </div>
        </details>

        <details class="enc-nav-group {{ $programsActive ? 'has-active' : '' }}" {{ $programsActive ? 'open' : '' }}>
            <summary><i class="bi bi-megaphone-fill"></i> Community <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('admin.encoder.events*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.events') }}">
                    <i class="bi bi-calendar-event"></i> Events
                </a>
                <a class="enc-link {{ request()->routeIs('admin.encoder.announcements*') ? 'active' : '' }}"
                   href="{{ route('admin.encoder.announcements') }}">
                    <i class="bi bi-megaphone"></i> Announcements
                </a>
            </div>
        </details>

        <details class="enc-nav-group {{ $reportsGroupActive ? 'has-active' : '' }}" {{ $reportsGroupActive ? 'open' : '' }}>
            <summary><i class="bi bi-bar-chart-line-fill"></i> Reports &amp; Forms <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ $reportsActive ? 'active' : '' }}"
                   href="{{ route('admin.encoder.reports.registration') }}">
                    <i class="bi bi-bar-chart-line"></i> Reports
                </a>
                <a class="enc-link {{ request()->routeIs('admin.forms.library') ? 'active' : '' }}"
                   href="{{ route('admin.forms.library') }}">
                    <i class="bi bi-printer"></i> Forms Library
                </a>
            </div>
        </details>
    </nav>

    <div class="enc-footer">
        <a href="{{ url('/encoder/logout') }}" class="btn-logout"
           onclick="event.preventDefault(); document.getElementById('enc-logout-form').submit();">
            <i class="bi bi-box-arrow-right"></i> Sign Out
        </a>
        <form id="enc-logout-form" action="{{ url('/encoder/logout') }}" method="POST" style="display:none;">@csrf</form>
    </div>
</aside>

@include('partials.admin_floating_chat')
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
