{{-- Push notifications on this phone / computer (assets/js/osca-pwa.js shows it when the browser supports it). --}}
<button type="button" class="btn btn-outline-success btn-sm notif-push" data-push-toggle hidden><i class="bi bi-phone-vibrate"></i> <span data-push-label>Turn on notifications</span></button>
@if($unreadCount > 0)
    <form method="POST" action="{{ route('admin.notifications.mark_read') }}" class="m-0">
        @csrf
        <button class="btn btn-success btn-sm"><i class="bi bi-check2-all"></i> Mark all read</button>
    </form>
@endif
