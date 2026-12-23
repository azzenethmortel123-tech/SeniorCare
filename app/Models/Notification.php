<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\SeniorEmailNotificationService;
use App\Services\SystemSettingsService;

class Notification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'recipient_type', // 'admin' (Encoder/Head/Staff — shared inbox) | 'senior'
        'recipient_role', // Admin role or senior
        'recipient_id',   // seniors.id when recipient_type = 'senior'; null for 'admin' (shared)
        'recipient_barangay_id',
        'type',           // new_application | new_registration | status_update | birthday
        'title',
        'message',
        'link',
        'is_read',
        'created_at',
    ];

    protected $casts = [
        'is_read'    => 'boolean',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Wakes the phones / computers of whoever may see this notice (push notifications).
        static::created(fn (self $notification) => \App\Services\WebPush::forNotification($notification->getAttributes()));
    }

    public static function notifyAdminsForRole(string $role, string $type, string $title, string $message, ?string $link = null): void
    {
        $data = [
            'recipient_type' => 'admin',
            'recipient_id'   => null,
            'type'           => $type,
            'title'          => $title,
            'message'        => $message,
            'link'           => $link,
            'is_read'        => SystemSettingsService::get('notifications_in_app_enabled', '1') !== '1',
            'created_at'     => now(),
        ];

        if (Schema::hasColumn('notifications', 'recipient_role')) {
            $data['recipient_role'] = $role;
        }

        static::create($data);
    }

    public static function notifyAdmins(string $type, string $title, string $message, ?string $link = null): void
    {
        static::notifyAdminsForRole('head_admin', $type, $title, $message, $link);
    }

    /**
     * In-app notice to a senior. A copy also goes to their email (in place of SMS for now);
     * pass $email = false where the caller already sends its own email.
     */
    public static function notifySenior(int $seniorId, string $type, string $title, string $message, ?string $link = null, bool $email = true): void
    {
        if ($email) {
            static::emailSeniors([$seniorId], $title, $message);
        }

        $data = [
            'recipient_type' => 'senior',
            'recipient_id'   => $seniorId,
            'type'           => $type,
            'title'          => $title,
            'message'        => $message,
            'link'           => $link,
            'is_read'        => SystemSettingsService::get('notifications_in_app_enabled', '1') !== '1',
            'created_at'     => now(),
        ];

        if (Schema::hasColumn('notifications', 'recipient_role')) {
            $data['recipient_role'] = 'senior';
        }

        static::create($data);
    }

    /** Same notice for many seniors at once (e.g. a newly published announcement), inserted in batches. */
    /** $sms false: the caller sends its own SMS, so the "Other notices" text is not sent too. */
    public static function notifySeniors(iterable $seniorIds, string $type, string $title, string $message, ?string $link = null, bool $email = false, bool $sms = true): int
    {
        if ($email) {
            static::emailSeniors($seniorIds, $title, $message, $sms);
        }
        $isRead = SystemSettingsService::get('notifications_in_app_enabled', '1') !== '1';
        $hasRole = Schema::hasColumn('notifications', 'recipient_role');
        $rows = collect($seniorIds)->map(fn ($id) => (int) $id)->filter()->unique()->map(fn (int $id) => array_merge([
            'recipient_type' => 'senior',
            'recipient_id' => $id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => $isRead,
            'created_at' => now(),
        ], $hasRole ? ['recipient_role' => 'senior'] : []));

        foreach ($rows->chunk(500) as $chunk) {
            static::query()->insert($chunk->values()->all());
        }
        if (!$isRead) {
            \App\Services\WebPush::forSeniors($rows->pluck('recipient_id'));
        }

        return $rows->count();
    }

    /** Emails the notice once the current database transaction (if any) is saved. A mail problem is only logged. */
    private static function emailSeniors(iterable $seniorIds, string $title, string $message, bool $sms = true): void
    {
        $ids = collect($seniorIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty() || !Schema::hasTable('seniors')) {
            return;
        }

        DB::afterCommit(function () use ($ids, $title, $message, $sms) {
            $columns = Schema::hasColumn('seniors', 'phone') ? ['id', 'first_name', 'email', 'phone'] : ['id', 'first_name', 'email'];
            $seniors = DB::table('seniors')->whereIn('id', $ids)->get($columns);
            // Seniors who turned off email or SMS notices in Account Settings still see it in the portal.
            $emailTo = \App\Services\SeniorNoticeSettings::keep($seniors, 'email');
            app(SeniorEmailNotificationService::class)->sendToSeniors($emailTo->filter(fn ($senior) => filled($senior->email ?? null))->values(), $title, $message);
            // The same notice by SMS, when the "Other notices" SMS is turned on.
            if ($sms) {
                \App\Services\SmsService::toSeniors(\App\Services\SeniorNoticeSettings::keep($seniors, 'sms'), 'notice', ['title' => $title, 'message' => $message]);
            }
        });
    }

    public static function notifyBarangayAdmins(int $barangayId, string $type, string $title, string $message, ?string $link = null): self
    {
        $data = [
            'recipient_type' => 'admin',
            'recipient_id' => null,
            'recipient_barangay_id' => $barangayId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => SystemSettingsService::get('notifications_in_app_enabled', '1') !== '1',
            'created_at' => now(),
        ];

        if (Schema::hasColumn('notifications', 'recipient_role')) {
            $data['recipient_role'] = 'barangay_admin';
        }

        return static::create($data);
    }
}
