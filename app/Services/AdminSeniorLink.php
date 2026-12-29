<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Some admins (Barangay staff, Federation officers) are senior citizens too. From 60, their profile
 * box tells them where they stand as a senior: their own record is found by name and birthday,
 * and they are pointed to the senior portal, which has its own sign-in (work and personal records
 * stay apart).
 */
class AdminSeniorLink
{
    public const AGE = 60;

    /**
     * null when under 60 or no birthday yet; otherwise
     * ['state' => account|no_account|pending|none, 'osca_id', 'status', 'link', 'link_label'].
     */
    public static function for(?string $name, ?string $birthdate): ?array
    {
        if (!$birthdate || Carbon::parse($birthdate)->age < self::AGE) {
            return null;
        }

        $record = self::record((string) $name, $birthdate);
        $site = rtrim(SystemSettingsService::get('public_site_url', '') ?: config('app.url'), '/');

        if (!$record) {
            return ['state' => 'none', 'osca_id' => null, 'status' => null, 'link' => $site . '/senior/register', 'link_label' => 'Register as a senior'];
        }
        if (in_array($record->status, ['Pending', 'Interview'], true)) {
            return ['state' => 'pending', 'osca_id' => $record->osca_id_no, 'status' => $record->status, 'link' => $site . '/senior/login', 'link_label' => 'Senior Portal sign-in'];
        }
        $hasAccount = ($record->account_claim_status ?? 'active') === 'active' && !empty($record->username);

        return $hasAccount
            ? ['state' => 'account', 'osca_id' => $record->osca_id_no, 'status' => $record->status, 'link' => $site . '/senior/login', 'link_label' => 'Senior Portal sign-in']
            : ['state' => 'no_account', 'osca_id' => $record->osca_id_no, 'status' => $record->status, 'link' => $site . '/senior/register/record', 'link_label' => 'Open my senior account'];
    }

    /** The admin's own senior record: same birthday, and the record's first and last names are in the admin's name. */
    public static function record(string $name, string $birthdate): ?object
    {
        $words = self::words($name);
        if (!$words || !Schema::hasTable('seniors')) {
            return null;
        }
        $columns = array_values(array_filter(['id', 'first_name', 'last_name', 'osca_id_no', 'status', 'username',
            Schema::hasColumn('seniors', 'account_claim_status') ? 'account_claim_status' : null]));
        $matches = DB::table('seniors')
            ->whereDate('birthdate', Carbon::parse($birthdate)->toDateString())
            ->where('active', 1)
            ->whereNotIn('status', ['Rejected'])
            ->get($columns)
            ->filter(function ($senior) use ($words) {
                $first = self::words($senior->first_name);
                $last = self::words($senior->last_name);

                return $first && $last && !array_diff($first, $words) && !array_diff($last, $words);
            });

        // Two records that both fit are never guessed between.
        return $matches->count() === 1 ? $matches->first() : null;
    }

    private static function words(?string $text): array
    {
        $plain = Str::lower(Str::ascii((string) $text));

        return array_values(array_filter(preg_split('/[^a-z0-9]+/', $plain) ?: [], fn ($w) => $w !== ''));
    }
}
