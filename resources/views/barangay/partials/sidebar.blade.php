{{-- Pages that do not use layouts.barangay (e.g. OSCA ID Notifications) get the shared theme here. --}}
@if(!View::hasSection('content'))
<link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261226a">
@endif
<aside class="enc-sidebar theme-barangay" id="sidebarPanel">
    <div class="enc-logo-area" style="background: linear-gradient(180deg, rgba(255,255,255,0.06) 0%, rgba(255,255,255,0.02) 100%);">
        <img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo" style="width:42px;height:42px;object-fit:contain;border-radius:50%;">
        <div class="enc-logo-copy">
            <h5 class="enc-brand-title">SENIORCARE</h5>
            <span class="text-white-50 d-block" style="font-size:.78rem; font-weight:700; letter-spacing:0.08em;">BARANGAY ADMIN</span>
        </div>
        @include('partials.admin_notification_bell')
    </div>

    <nav class="enc-nav">
        <a class="enc-link {{ request()->routeIs('barangay.dashboard') ? 'active' : '' }}" href="{{ route('barangay.dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
        @php
            $peopleNavActive = request()->routeIs('barangay.health_referrals.*', 'barangay.health_flags', 'barangay.account_verifications*', 'barangay.family_access*', 'barangay.members*', 'barangay.seniors*', 'barangay.id_notifications', 'barangay.validation*');
            $programNavActive = request()->routeIs('barangay.not_reached', 'barangay.seniors.apply*', 'barangay.incentives*', 'barangay.allowances*', 'barangay.applications*', 'barangay.pension_no_show_schedules*', 'admin.applications.track*', 'admin.forms.library*');
            $communityNavActive = request()->routeIs('barangay.events*', 'barangay.announcements*', 'barangay.broadcasts*');
            $reportsNavActive = request()->routeIs('barangay.reports*');
        @endphp
        <details class="enc-nav-group" {{ $peopleNavActive ? 'open' : '' }}>
            <summary><i class="bi bi-people-fill"></i> Senior Records <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('barangay.members*', 'barangay.seniors*') ? 'active' : '' }}" href="{{ route('barangay.seniors') }}">
                    <i class="bi bi-people-fill"></i> Seniors
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.id_notifications') ? 'active' : '' }}" href="{{ route('barangay.id_notifications') }}">
                    <i class="bi bi-person-vcard-fill"></i> OSCA ID Notifications
                </a>
                @php $healthNav = \App\Services\HealthMonitoringCounts::forCurrentBarangay(); @endphp
                <a class="enc-link {{ request()->routeIs('barangay.health_flags', 'barangay.health_referrals.*') ? 'active' : '' }}" href="{{ route('barangay.health_flags') }}">
                    <i class="bi bi-heart-pulse-fill"></i> Health Monitoring
                    @if($healthNav['urgent'] > 0 || $healthNav['referred'] > 0)
                        <span class="ms-auto d-inline-flex gap-1">
                            @if($healthNav['urgent'] > 0)<span class="badge rounded-pill text-bg-danger" title="Needs urgent care">{{ $healthNav['urgent'] }}</span>@endif
                            @if($healthNav['referred'] > 0)<span class="badge rounded-pill text-bg-warning" title="New referral from OSCA, no follow-up yet">{{ $healthNav['referred'] }}</span>@endif
                        </span>
                    @endif
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.seniors.archive_requests') ? 'active' : '' }}" href="{{ route('barangay.seniors.archive_requests') }}">
                    <i class="bi bi-inbox-fill"></i> Archive Requests
                </a>
                @if(\Illuminate\Support\Facades\Route::has('barangay.validation'))
                <a class="enc-link {{ request()->routeIs('barangay.validation*') ? 'active' : '' }}" href="{{ route('barangay.validation') }}">
                    <i class="bi bi-clipboard2-check-fill"></i> Yearly Validation
                </a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('barangay.account_verifications') && config('osca_features.manual_account_verification'))
                    @php $accountRequests = \App\Services\AccountVerifications::openCountFor((int) (session('barangay_id') ?? 0)); @endphp
                    <a class="enc-link {{ request()->routeIs('barangay.account_verifications*') ? 'active' : '' }}" href="{{ route('barangay.account_verifications') }}">
                        <i class="bi bi-person-check-fill"></i> Account Verification
                        @if($accountRequests > 0)<span class="badge rounded-pill text-bg-warning ms-auto">{{ $accountRequests }}</span>@endif
                    </a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('barangay.family_access') && \App\Services\SeniorFamilyAccess::ready())
                    @php $familyRequests = \App\Services\SeniorFamilyAccess::pendingCountFor((int) (session('barangay_id') ?? 0)); @endphp
                    <a class="enc-link {{ request()->routeIs('barangay.family_access*') ? 'active' : '' }}" href="{{ route('barangay.family_access') }}">
                        <i class="bi bi-people-fill"></i> Family Access
                        @if($familyRequests > 0)<span class="badge rounded-pill text-bg-warning ms-auto">{{ $familyRequests }}</span>@endif
                    </a>
                @endif
            </div>
        </details>
        <details class="enc-nav-group" {{ $programNavActive ? 'open' : '' }}>
            <summary><i class="bi bi-heart-pulse-fill"></i> Services &amp; Benefits <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('barangay.applications*', 'admin.applications.track*') ? 'active' : '' }}" href="{{ route('barangay.applications') }}">
                    <i class="bi bi-file-earmark-text-fill"></i> Service Applications
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.incentives*') ? 'active' : '' }}" href="{{ route('barangay.incentives') }}">
                    <i class="bi bi-gift-fill"></i> Financial Incentives
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.not_reached', 'barangay.seniors.apply*') ? 'active' : '' }}" href="{{ route('barangay.not_reached') }}">
                    <i class="bi bi-person-exclamation"></i> Not Yet Reached
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.allowances*', 'barangay.pension_no_show_schedules*') ? 'active' : '' }}" href="{{ route('barangay.allowances') }}">
                    <i class="bi bi-cash-stack"></i> Pensions &amp; Allowances
                </a>
                <a class="enc-link {{ request()->routeIs('admin.forms.library*') ? 'active' : '' }}" href="{{ route('admin.forms.library') }}">
                    <i class="bi bi-printer"></i> Forms Library
                </a>
            </div>
        </details>
        <details class="enc-nav-group" {{ $communityNavActive ? 'open' : '' }}>
            <summary><i class="bi bi-megaphone-fill"></i> Community <i class="bi bi-chevron-down enc-chevron"></i></summary>
            <div class="enc-nav-group-links">
                <a class="enc-link {{ request()->routeIs('barangay.events*') ? 'active' : '' }}" href="{{ route('barangay.events') }}">
                    <i class="bi bi-calendar-event-fill"></i> Events
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.announcements*') ? 'active' : '' }}" href="{{ route('barangay.announcements') }}">
                    <i class="bi bi-megaphone-fill"></i> Announcements
                </a>
                <a class="enc-link {{ request()->routeIs('barangay.broadcasts*') ? 'active' : '' }}" href="{{ route('barangay.broadcasts') }}">
                    <i class="bi bi-broadcast"></i> Federation Broadcasts
                </a>
            </div>
        </details>
        <a class="enc-link {{ $reportsNavActive ? 'active' : '' }}" href="{{ route('barangay.reports') }}">
            <i class="bi bi-bar-chart-line-fill"></i> Reports
        </a>
    </nav>

    <div class="enc-footer">
        <form method="POST" action="{{ route('barangay.logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <i class="bi bi-box-arrow-right"></i> Sign Out
            </button>
        </form>
    </div>
</aside>

@include('partials.admin_floating_chat')
@include('partials.admin_mobile_nav')
@include('partials.confirm-modal')
