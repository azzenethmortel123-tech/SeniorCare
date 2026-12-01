<?php

namespace App\Http\Controllers;

use App\Services\AdminNotificationInbox;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function __construct(private AdminNotificationInbox $inbox)
    {
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:unread,read',
            'type' => 'nullable|string|max:60',
            'q' => 'nullable|string|max:100',
        ]);

        $notifications = $this->inbox->query()
            ->when(($filters['status'] ?? null) === 'unread', fn ($q) => $q->where('is_read', 0))
            ->when(($filters['status'] ?? null) === 'read', fn ($q) => $q->where('is_read', 1))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($sub) => $sub
                ->where('title', 'like', "%{$term}%")
                ->orWhere('message', 'like', "%{$term}%")))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
        $notifications->setCollection($this->inbox->decorate($notifications->getCollection()));

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'filters' => $filters,
            'unreadCount' => $this->inbox->unreadCount(),
            'totalCount' => $this->inbox->query()->count(),
            'typeOptions' => AdminNotificationInbox::typeOptions(),
            'dashboardRoute' => AdminNotificationInbox::dashboardRoute(),
        ]);
    }

    /** Marks the notification read and goes to what it is about. */
    public function open(int $id)
    {
        $notification = $this->inbox->find($id);
        abort_if(!$notification, 404);

        $this->inbox->markRead([$notification->id]);
        $target = $this->inbox->safeLink($notification->link ?? null);

        return $target
            ? redirect($target)
            : redirect()->route('admin.notifications.index')->with('success', 'Notification marked as read.');
    }

    public function markAllRead()
    {
        $count = $this->inbox->markRead();

        return back()->with('success', $count > 0 ? "{$count} notification(s) marked as read." : 'No unread notifications left.');
    }

    public function markSelectedRead(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        $count = $this->inbox->markRead($ids);

        return back()->with('success', "{$count} notification(s) marked as read.");
    }
}
