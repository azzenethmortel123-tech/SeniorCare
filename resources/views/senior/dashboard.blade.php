@extends('layouts.senior')

@section('title', __('Home'))
@section('page_title', __('Home'))
@section('page_subtitle', __('Senior Citizen Portal'))

@section('content')
    <section class="sc-hello" aria-labelledby="helloTitle">
        <h2 id="helloTitle">{{ __('Good day, :name', ['name' => $senior->first_name ?? $full_name]) }}</h2>
        <p>{{ __('Welcome to your personal portal for OSCA Bansud services and benefits.') }}</p>
        <div class="sc-hello-meta">
            <span><i class="bi bi-geo-alt-fill"></i> {{ __('Barangay') }} {{ $barangay_name }}</span>
            <span><i class="bi bi-person-vcard-fill"></i> {{ __('OSCA ID No.') }} {{ ($senior->osca_id_no ?? null) ?: __('None yet') }}</span>
        </div>
    </section>

    {{-- What the senior has to do comes first. --}}
    @include('senior.partials.todo', ['todo' => $progress['todo'] ?? []])

    @include('senior.partials.progress', ['progress' => $progress ?? null])
    @include('senior.partials.philhealth_advice')
    @include('partials.calendar', ['calendarFor' => 'senior'])

    <h2 class="visually-hidden">{{ __('Quick Access') }}</h2>
    <div class="sc-tiles">
        <a href="{{ route('senior.services') }}" class="sc-tile">
            <div class="d-flex align-items-start"><i class="bi bi-gift-fill"></i>@if($total_services)<span class="sc-tile-count">{{ $total_services }}</span>@endif</div>
            <strong>{{ __('Apply for a Service') }}</strong>
            <span>{{ __('Services and help you can receive') }}</span>
        </a>
        <a href="{{ route('senior.my_applications') }}" class="sc-tile tone-teal">
            <div class="d-flex align-items-start"><i class="bi bi-list-check"></i>@if($total_applications)<span class="sc-tile-count">{{ $total_applications }}</span>@endif</div>
            <strong>{{ __('My Applications') }}</strong>
            <span>{{ __('Track all your service applications here') }}</span>
        </a>
        <a href="{{ route('senior.announcements') }}" class="sc-tile tone-gold">
            <div class="d-flex align-items-start"><i class="bi bi-megaphone-fill"></i>@if($total_announcements)<span class="sc-tile-count">{{ $total_announcements }}</span>@endif</div>
            <strong>{{ __('Announcements') }}</strong>
            <span>{{ __('The latest news and notices from your barangay') }}</span>
        </a>
        <a href="{{ route('senior.profile') }}" class="sc-tile">
            <div class="d-flex align-items-start"><i class="bi bi-person-fill"></i></div>
            <strong>{{ __('My Profile') }}</strong>
            <span>{{ __('View and update your personal information') }}</span>
        </a>
    </div>

    <div class="sc-grid-2">
        <section class="sc-card">
            <div class="sc-card-head">
                <h2><i class="bi bi-megaphone-fill"></i> {{ __('Latest Notice') }}</h2>
                <a href="{{ route('senior.announcements') }}" class="sc-btn outline small">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            @if($latest_ann)
                <h3 class="h5 mb-2">{{ $latest_ann->purpose ?? $latest_ann->title ?? '' }}</h3>
                <ul class="sc-list">
                    <li><span class="sc-list-icon"><i class="bi bi-calendar-event"></i></span><span class="sc-list-body"><strong>{{ \Carbon\Carbon::parse($latest_ann->date)->format('l, F d, Y') }}</strong>@if(!empty($latest_ann->time))<span>{{ $latest_ann->time }}</span>@endif</span></li>
                    @if(!empty($latest_ann->place))<li><span class="sc-list-icon"><i class="bi bi-geo-alt"></i></span><span class="sc-list-body"><strong>{{ $latest_ann->place }}</strong><span>{{ __('Place') }}</span></span></li>@endif
                </ul>
            @else
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-megaphone', 'title' => __('No new announcements'), 'text' => __('There are no new announcements for your barangay right now.')])
            @endif
        </section>

        <section class="sc-card">
            <div class="sc-card-head">
                <h2><i class="bi bi-clock-history"></i> {{ __('Recent History') }}</h2>
            </div>
            @if(!empty($historyItems) && count($historyItems))
                <ul class="sc-list">
                    @foreach(collect($historyItems)->take(5) as $item)
                        @php
                            $icon = ['Health' => 'bi-heart-pulse', 'Events' => 'bi-calendar-event', 'Announcements' => 'bi-megaphone', 'Allowances' => 'bi-cash-coin'][$item['type']] ?? 'bi-dot';
                        @endphp
                        <li>
                            <span class="sc-list-icon"><i class="bi {{ $icon }}"></i></span>
                            <span class="sc-list-body">
                                <strong>{{ $item['title'] }}</strong>
                                <span>{{ \Illuminate\Support\Str::limit($item['detail'], 90) }}</span>
                                <small>{{ __($item['type']) }} · {{ \Carbon\Carbon::parse($item['date'])->format('M d, Y') }}</small>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-clock-history', 'title' => __('No history yet'), 'text' => __('No recent health, event, announcement, or allowance history yet.')])
            @endif
        </section>
    </div>
@endsection
