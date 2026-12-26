{{-- One Notifications page for every admin role, inside that role's own layout (side menu, bell, profile). --}}
@php
    $notificationLayout = match (session('role')) {
        'head_admin' => 'admin.head.layout',
        'encoder' => 'admin.encoder.layout',
        'barangay_admin' => 'layouts.barangay',
        'federation_president' => 'admin.federation.layout',
        'system_admin' => 'layouts.system_admin',
        default => 'admin.head.layout',
    };
    $notificationSubtitle = ($unreadCount > 0 ? number_format($unreadCount) . ' unread' : 'All caught up') . ' · ' . number_format($totalCount) . ' in total';
@endphp
@extends($notificationLayout)

@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('page_subtitle', $notificationSubtitle)

@php
    // The same page buttons go in the header of every layout (System Admin calls the slot "topbar_actions").
    $notificationActions = view('admin.notifications.partials.actions', ['unreadCount' => $unreadCount])->render();
    $notificationStyles = view('admin.notifications.partials.styles')->render();
@endphp
@section('page_actions'){!! $notificationActions !!}@endsection
@section('topbar_actions'){!! $notificationActions !!}@endsection

{{-- Layouts load page styles in different ways; each one picks the slot it knows. --}}
@push('styles'){!! $notificationStyles !!}@endpush
@section('styles'){!! $notificationStyles !!}@endsection
@section('extra_style'){!! $notificationStyles !!}@endsection

@section('content')
    <section class="osca-panel">
        <nav class="osca-chips" aria-label="Filter by read status">
            @foreach(['' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $statusKey => $statusLabel)
                <a href="{{ route('admin.notifications.index', array_filter(array_merge(request()->except(['page', 'status']), ['status' => $statusKey]))) }}"
                   class="osca-chip {{ $statusKey === 'unread' ? 'tone-gold' : '' }} {{ ($filters['status'] ?? '') === $statusKey ? 'active' : '' }}">
                    {{ $statusLabel }}
                    @if($statusKey === 'unread')<span class="count">{{ number_format($unreadCount) }}</span>@endif
                </a>
            @endforeach
        </nav>

        <form method="GET" class="osca-filterbar mt-3" role="search">
            @if(filled($filters['status'] ?? null))
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <div>
                <label for="notifSearch">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" id="notifSearch" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Title or message">
                </div>
            </div>
            <div>
                <label for="notifType">Type</label>
                <select id="notifType" name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach($typeOptions as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected(($filters['type'] ?? '') === $typeKey)>{{ $typeLabel }} ({{ str_replace('_', ' ', $typeKey) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="osca-filter-actions">
                <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
                @if(collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        <div class="osca-panel-body">
            @if($notifications->isNotEmpty())
                <form method="POST" action="{{ route('admin.notifications.mark_selected_read') }}" id="bulkReadForm">
                    @csrf
                    <div class="notif-bulkbar">
                        <label class="form-check m-0 small fw-semibold">
                            <input type="checkbox" class="form-check-input" id="selectAllNotifications"> Select all on this page
                        </label>
                        <button type="submit" class="btn btn-outline-secondary btn-sm" id="markSelectedBtn" disabled><i class="bi bi-check2"></i> Mark selected as read</button>
                    </div>
                </form>
            @endif

            @forelse($notifications as $notification)
                <article class="notif-row {{ $notification->is_read ? '' : 'is-unread' }}">
                    <input type="checkbox" class="form-check-input notif-check" name="ids[]" value="{{ $notification->id }}" form="bulkReadForm"
                           aria-label="Select: {{ $notification->title }}" @disabled($notification->is_read)>
                    <span class="notif-icon tone-{{ $notification->tone }}"><i class="bi {{ $notification->icon }}"></i></span>
                    <div class="notif-body">
                        <div class="notif-title">{{ $notification->title }}</div>
                        @if($notification->message)<div class="notif-message">{{ $notification->message }}</div>@endif
                        <div class="notif-meta">
                            <span><i class="bi bi-tag"></i> {{ $notification->type_label }}</span>
                            <span title="{{ \Carbon\Carbon::parse($notification->created_at)->format('M d, Y g:i A') }}"><i class="bi bi-clock"></i> {{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</span>
                            <span>{{ $notification->is_read ? 'Read' : 'Unread' }}</span>
                        </div>
                    </div>
                    <div class="notif-actions">
                        @if($notification->target)
                            <a href="{{ route('admin.notifications.open', $notification->id) }}" class="btn btn-success btn-sm"><i class="bi bi-box-arrow-up-right"></i> Open</a>
                        @elseif(! $notification->is_read)
                            <a href="{{ route('admin.notifications.open', $notification->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2"></i> Mark read</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center py-5 text-muted fw-semibold">
                    <span class="osca-empty-icon"><i class="bi bi-bell-slash"></i></span>
                    {{ collect($filters)->filter()->isNotEmpty() ? 'No notifications match the filter.' : 'No notifications yet.' }}
                </div>
            @endforelse

            @if($notifications->hasPages())
                <div class="mt-3 d-flex justify-content-end">{{ $notifications->links() }}</div>
            @endif
        </div>
    </section>
@endsection

@php
    $notificationScript = view('admin.notifications.partials.script')->render();
@endphp
@push('scripts'){!! $notificationScript !!}@endpush
@section('scripts'){!! $notificationScript !!}@endsection
@section('extra_script'){!! $notificationScript !!}@endsection
