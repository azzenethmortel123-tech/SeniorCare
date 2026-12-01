{{-- Compact notifications button for portals with a simple header (LGU). --}}
@php $notificationUnread = app(\App\Services\AdminNotificationInbox::class)->unreadCount(); @endphp
<a href="{{ route('admin.notifications.index') }}" class="btn btn-sm {{ $btnClass ?? 'btn-outline-secondary' }} position-relative" aria-label="Notifications{{ $notificationUnread ? ', ' . $notificationUnread . ' bago' : '' }}">
    <i class="bi bi-bell-fill"></i> Notifications
    @if($notificationUnread > 0)
        <span class="badge rounded-pill bg-danger ms-1">{{ $notificationUnread > 99 ? '99+' : $notificationUnread }}</span>
    @endif
</a>
