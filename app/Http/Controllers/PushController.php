<?php

namespace App\Http\Controllers;

use App\Services\AdminNotificationInbox;
use App\Services\WebPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Phone / computer push notifications. The browser saves its subscription here, and when a push
 * arrives the app asks /push/latest (with the signed-in session) what to show.
 */
class PushController extends Controller
{
    public function subscribe(Request $request)
    {
        $owner = $this->owner();
        abort_if(!$owner || !WebPush::ready(), 403);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000', 'starts_with:https://']]);
        WebPush::subscribe($owner['type'], $owner['id'], $owner['role'], $owner['barangay_id'], $data['endpoint'], $request->userAgent());

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        if (WebPush::ready()) {
            WebPush::unsubscribe($data['endpoint']);
        }

        return response()->json(['ok' => true]);
    }

    /** The newest unread notice of whoever is signed in on this device. */
    public function latest()
    {
        $owner = $this->owner();
        $generic = [
            'title' => 'OSCA SeniorCare',
            'body' => $owner && $owner['type'] === 'senior' ? 'May bagong abiso para sa iyo.' : 'You have a new notification.',
            'url' => $owner && $owner['type'] === 'senior' ? route('senior.dashboard') : url('/'),
            'tag' => 'osca',
        ];
        if (!$owner) {
            return response()->json($generic)->header('Cache-Control', 'no-store');
        }

        if ($owner['type'] === 'senior') {
            $row = DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $owner['id'])
                ->where('is_read', 0)->orderByDesc('id')->first();
            $url = $row && $row->link ? $this->sameSite($row->link) : null;
            $url ??= route('senior.dashboard');
        } else {
            $row = app(AdminNotificationInbox::class)->query()->where('is_read', 0)->orderByDesc('id')->first();
            $url = $row ? route('admin.notifications.open', $row->id) : route('admin.notifications.index');
        }
        if (!$row) {
            return response()->json($generic)->header('Cache-Control', 'no-store');
        }

        return response()->json([
            'title' => Str::limit(strip_tags((string) $row->title), 80) ?: $generic['title'],
            'body' => Str::limit(strip_tags((string) $row->message), 180),
            'url' => $url,
            'tag' => 'osca-' . $row->id,
        ])->header('Cache-Control', 'no-store');
    }

    /** Who this device belongs to, from the session. */
    private function owner(): ?array
    {
        if (session('senior_id')) {
            return ['type' => 'senior', 'id' => (int) session('senior_id'), 'role' => 'senior', 'barangay_id' => null];
        }
        if (!session('admin_id') || !session('role')) {
            return null;
        }
        if (session('account_source') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');

            return ['type' => 'barangay_admin', 'id' => (int) session('admin_id'), 'role' => 'barangay_admin', 'barangay_id' => $barangayId ? (int) $barangayId : null];
        }
        if (session('account_source') === 'admins') {
            return ['type' => 'admin', 'id' => (int) session('admin_id'), 'role' => (string) session('role'), 'barangay_id' => null];
        }

        return null;
    }

    /** Only links inside this site are opened from a push. */
    private function sameSite(string $link): ?string
    {
        if (str_starts_with($link, '/') && !str_starts_with($link, '//')) {
            return url($link);
        }
        $host = parse_url($link, PHP_URL_HOST);

        return $host && $host === request()->getHost() ? $link : null;
    }
}
