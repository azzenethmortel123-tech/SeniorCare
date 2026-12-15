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
        @foreach([['executive', 'Local Chief Executive', 'bi-person-badge'], ['office_leader', 'Office Leaders', 'bi-person'], ['office_staff', 'Office Staff', 'bi-person']] as [$group, $label, $icon])
            <div class="sc-org-tier {{ $group === 'executive' ? 'is-top' : '' }}">
                <h3 class="sc-org-label">{{ __($label) }}</h3>
                @php $people = $officeMembers->get($group, collect()); @endphp
                @if($people->isEmpty())
                    <p class="text-muted mb-0">{{ __('No members assigned yet.') }}</p>
                @else
                    <div class="osca-polaroid-grid {{ $group === 'executive' ? 'is-center' : 'is-small' }}">
                        @foreach($people as $member)
                            @include('partials.osca_polaroid', ['name' => $member->member_name, 'role' => $member->position, 'photo' => $member->photo_url, 'icon' => $icon, 'featured' => $group === 'executive'])
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
        <div class="sc-org-tier">
            <h3 class="sc-org-label">{{ __('Barangay Presidents') }}</h3>
            @if($barangayMembers->isEmpty())
                <p class="text-muted mb-0">{{ __('No barangay representatives assigned yet.') }}</p>
            @else
                <div class="osca-polaroid-grid is-small">
                    @foreach($barangayMembers as $member)
                        @include('partials.osca_polaroid', ['name' => $member->name ?: __('Not assigned yet'), 'role' => $member->barangay, 'photo' => $member->photo_url, 'icon' => 'bi-person-fill'])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
