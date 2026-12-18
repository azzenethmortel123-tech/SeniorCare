<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A senior's choice (Account Settings) to also get general notices, announcements and events by
 * email or SMS. Important messages (codes, pension releases, application status, Help Desk replies)
 * are always sent, and every notice still shows in the portal.
 */
class SeniorNoticeSettings
{
    public const CHANNELS = ['email' => 'notify_email', 'sms' => 'notify_sms'];

    public static function ready(): bool
    {
        return Schema::hasTable('seniors') && Schema::hasColumn('seniors', 'notify_email') && Schema::hasColumn('seniors', 'notify_sms');
    }

    /** The seniors in the list who still want general notices by this channel (email or sms). */
    public static function keep(iterable $seniors, string $channel): Collection
    {
        $seniors = collect($seniors);
        $column = self::CHANNELS[$channel] ?? null;
        if (!$column || $seniors->isEmpty() || !self::ready()) {
            return $seniors->values();
        }

        $optedOut = [];
        foreach ($seniors->pluck('id')->filter()->unique()->chunk(1000) as $ids) {
            foreach (DB::table('seniors')->whereIn('id', $ids->values())->where($column, 0)->pluck('id') as $id) {
                $optedOut[(int) $id] = true;
            }
        }

        return $seniors->reject(fn ($senior) => isset($optedOut[(int) ($senior->id ?? 0)]))->values();
    }

    /** ['email' => bool, 'sms' => bool] for one senior. */
    public static function of(?object $senior): array
    {
        return [
            'email' => !isset($senior->notify_email) || (bool) $senior->notify_email,
            'sms' => !isset($senior->notify_sms) || (bool) $senior->notify_sms,
        ];
    }
}
