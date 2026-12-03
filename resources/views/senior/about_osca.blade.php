@extends('layouts.senior')

@section('title', __('About OSCA'))
@section('page_title', __('About OSCA'))
@section('page_subtitle', __('About OSCA and its leaders'))

@section('content')
    <div class="mb-3">@include('partials.event_carousel', ['events' => \App\Services\EventGallery::recent()])</div>
    <div class="sc-grid-2">
        <section class="sc-card mb-0">
            <div class="sc-card-head">
                <h2><i class="bi bi-building"></i> {{ __('OSCA in General') }}</h2>
                <p>{{ __('The role of the Office for Senior Citizens Affairs') }}</p>
            </div>
            <p class="mb-0">{{ __('The Office for Senior Citizens Affairs (OSCA) is a local government office that coordinates and supports programs for the welfare of senior citizens. Its duties include helping with registration and the OSCA ID, giving information about available benefits and services, and connecting seniors with the right offices for help. These duties follow the laws and policies for senior citizens.') }}</p>
        </section>
        <section class="sc-card mb-0">
            <div class="sc-card-head">
                <h2><i class="bi bi-geo-alt"></i> {{ __('OSCA in Bansud') }}</h2>
                <p>{{ __('Services for the senior citizens of Bansud') }}</p>
            </div>
            <p class="fw-semibold mb-1">Office of the Senior Citizens Affairs</p>
            <p class="text-muted mb-2"><i class="bi bi-geo-alt-fill"></i> Municipal Hall Compound, Poblacion, Bansud, Oriental Mindoro</p>
            <p class="mb-0">{{ __('In Bansud, OSCA helps plan and run local programs for senior citizens. This includes processing the OSCA ID and booklet, guidance on health services and financial help, and coordination with barangays and other offices. Benefits with separate criteria require verification and follow the rules of the program concerned.') }}</p>
        </section>
    </div>

    <section class="sc-card mt-3">
        <div class="sc-card-head">
            <h2><i class="bi bi-diagram-3"></i> {{ __('Organizational Structure') }}</h2>
            <p>{{ __('OSCA leaders and staff') }}</p>
        </div>
        <div class="sc-grid-2">
            @foreach([['executive', 'Local Chief Executive'], ['office_leader', 'Office Leaders'], ['office_staff', 'Office Staff']] as [$group, $label])
                <div>
                    <h3 class="h6 fw-semibold text-uppercase text-muted mb-1" style="letter-spacing:.06em;font-size:.8rem;">{{ __($label) }}</h3>
                    <ul class="sc-list">
                        @forelse($officeMembers->get($group, collect()) as $member)
                            <li><span class="sc-list-icon"><i class="bi bi-person"></i></span><span class="sc-list-body"><strong>{{ $member->member_name }}</strong><span>{{ $member->position }}</span></span></li>
                        @empty
                            <li class="text-muted">{{ __('No members assigned yet.') }}</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
            <div>
                <h3 class="h6 fw-semibold text-uppercase text-muted mb-1" style="letter-spacing:.06em;font-size:.8rem;">{{ __('Barangay Presidents') }}</h3>
                <ul class="sc-list">
                    @forelse($barangayMembers as $member)
                        <li><span class="sc-list-icon"><i class="bi bi-geo"></i></span><span class="sc-list-body"><strong>{{ $member->member_name ?: __('Not assigned yet') }}</strong><span>{{ $member->barangay_name }}</span></span></li>
                    @empty
                        <li class="text-muted">{{ __('No barangay representatives assigned yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>
@endsection
