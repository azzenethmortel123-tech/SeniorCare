{{-- Layout for signed-in senior pages. Sections: title, page_title, page_subtitle, content, scripts. --}}
@php
    $layoutSenior = \Illuminate\Support\Facades\DB::table('seniors')->where('id', session('senior_id'))->first();
    $layoutName = $layoutSenior ? trim($layoutSenior->first_name . ' ' . ($layoutSenior->middle_name ?? '') . ' ' . $layoutSenior->last_name) : __('Senior Citizen');
    $layoutName = preg_replace('/\s+/', ' ', $layoutName);
    $layoutNotifications = \Illuminate\Support\Facades\Schema::hasTable('notifications')
        ? \App\Models\Notification::where('recipient_type', 'senior')->where('recipient_id', session('senior_id'))->orderByDesc('created_at')->limit(8)->get()
        : collect();
    $layoutUnread = $layoutNotifications->where('is_read', false)->count();
    $layoutPhoto = \Illuminate\Support\Facades\Schema::hasTable('senior_documents') ? \App\Models\Senior::profilePhotoPath(session('senior_id')) : null;
    $layoutInitials = collect(explode(' ', $layoutName))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'tl' ? 'fil' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('Senior Citizen Portal')) - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/senior-ui.css') }}?v={{ @filemtime(public_path('assets/css/senior-ui.css')) ?: 1 }}">
    @include('senior.partials.text_size_boot')
    @stack('styles')
</head>
<body class="sc-body">
<a href="#main" class="sc-skip">{{ __('Skip to content') }}</a>

@include('senior.partials.nav')

<div class="sc-main">
    <header class="sc-topbar">
        <button type="button" class="sc-icon-btn sc-menu-btn" data-sc-menu aria-controls="seniorSidebar" aria-expanded="false" aria-label="{{ __('Open menu') }}"><i class="bi bi-list"></i></button>
        <div class="sc-topbar-title">
            <h1>@yield('page_title', __('Home'))</h1>
            @hasSection('page_subtitle')<p>@yield('page_subtitle')</p>@endif
        </div>

        <div class="dropdown">
            <button type="button" class="sc-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Notifications') }}{{ $layoutUnread ? ' (' . $layoutUnread . ')' : '' }}">
                <i class="bi bi-bell-fill"></i>
                @if($layoutUnread)<span class="sc-dot">{{ $layoutUnread > 9 ? '9+' : $layoutUnread }}</span>@endif
            </button>
            <div class="dropdown-menu dropdown-menu-end sc-notif-menu">
                <div class="sc-notif-head">
                    <span><i class="bi bi-bell-fill me-1"></i> {{ __('Notifications') }}</span>
                    @if($layoutUnread)
                        <form action="{{ route('senior.notifications.mark_read') }}" method="POST" class="m-0">@csrf<button type="submit">{{ __('Mark all read') }}</button></form>
                    @endif
                </div>
                @forelse($layoutNotifications as $notification)
                    <a href="{{ $notification->link ?: route('senior.dashboard') }}" class="sc-notif-item {{ $notification->is_read ? '' : 'unread' }}">
                        <strong>{{ $notification->title }}</strong>
                        @if($notification->message)<span>{{ $notification->message }}</span>@endif
                        <small>{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</small>
                    </a>
                @empty
                    <div class="sc-empty"><i class="bi bi-bell-slash"></i>{{ __('No new notifications.') }}</div>
                @endforelse
            </div>
        </div>

        <a href="{{ route('senior.profile') }}" class="sc-user" aria-label="{{ __('My Profile') }}">
            <span class="sc-user-name">{{ $layoutName }}<small>{{ \App\Services\SeniorFamilyAccess::isFamilySession() ? __('Family member: :name', ['name' => session('family_name')]) : __('Senior Citizen') }}</small></span>
            @if($layoutPhoto)
                <img src="{{ \App\Services\SeniorFiles::url($layoutPhoto) }}" alt="" class="sc-avatar" width="48" height="48" style="width:48px;height:48px;">
            @else
                <span class="sc-avatar" style="width:48px;height:48px;" aria-hidden="true">{{ $layoutInitials ?: 'SC' }}</span>
            @endif
        </a>
    </header>

    <main id="main" class="sc-content">
        {{-- The main button of the page, always in the same place. --}}
        @if(\App\Services\SeniorFamilyAccess::isFamilySession())
            <div class="sc-family-bar" role="note"><i class="bi bi-people-fill" aria-hidden="true"></i><span>{!! __('You are signed in as a family member (:name), for :senior. What you send is marked as sent by you.', ['name' => '<strong>' . e(session('family_name')) . '</strong>', 'senior' => '<strong>' . e($layoutName) . '</strong>']) !!}</span></div>
        @endif
        @hasSection('page_actions')<div class="sc-page-actions">@yield('page_actions')</div>@endif
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
{{-- "Basahin": reads [data-sc-read] blocks aloud with a voice on the device only. --}}
<script src="{{ asset('assets/js/osca-read-aloud.js') }}?v={{ @filemtime(public_path('assets/js/osca-read-aloud.js')) ?: 1 }}" defer></script>
@include('senior.partials.assistant')
@include('partials.flash_popup')
@if(\App\Services\SeniorHealthFlags::checkIsDue($layoutSenior))
    @include('senior.partials.health_check_popup', ['healthCheckSenior' => $layoutSenior])
@elseif(!session('incentive_popup_shown') && !request()->routeIs('senior.services', 'senior.incentives') && ($incentivePopup = \App\Services\SeniorIncentives::popupFor($layoutSenior)))
    @php session(['incentive_popup_shown' => true]); @endphp
    @include('senior.partials.incentive_popup', ['incentivePopup' => $incentivePopup])
@endif
<script>
    // Simple pop-ups for [data-sc-open="dialogId"] buttons (service details, apply, etc.).
    document.querySelectorAll('[data-sc-open]').forEach((btn) => btn.addEventListener('click', () => document.getElementById(btn.dataset.scOpen)?.showModal()));
    // Copy buttons, e.g. the tracking number of an application.
    document.querySelectorAll('[data-sc-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        const text = btn.dataset.scCopy;
        try { await navigator.clipboard.writeText(text); }
        catch (e) { const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); }
        const old = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2"></i> ' + (btn.dataset.scCopied || 'Copied');
        setTimeout(() => { btn.innerHTML = old; }, 1600);
    }));
    document.querySelectorAll('dialog.sc-dialog').forEach((dialog) => {
        dialog.querySelectorAll('[data-sc-dismiss]').forEach((btn) => btn.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => { if (event.target === dialog && !dialog.hasAttribute('data-sc-locked')) dialog.close(); });
    });
</script>
@stack('scripts')
@include('partials.help_widget', ['helpSource' => 'portal'])
</body>
</html>
