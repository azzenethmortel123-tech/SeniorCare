<?php

namespace App\Services;

use App\Http\Controllers\PayoutDayController;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saved representatives (kinatawan) of a senior: added by the senior on My Profile, or by the
 * Barangay / Encoder for seniors without an account. Picked at payouts and printed on the
 * authorization letter, so the name is not typed again every time.
 */
class SeniorRepresentatives
{
    public const MAX = 3;

    public static function ready(): bool
    {
        return Schema::hasTable('senior_representatives');
    }

    /** Same list as the payout claim form, so a saved relation always matches. */
    public static function relations(): array
    {
        return PayoutDayController::relations();
    }

    /** @return Collection<int, object> oldest first (the first one is the main representative) */
    public static function for(int $seniorId): Collection
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('senior_representatives')->where('senior_id', $seniorId)->orderBy('id')->get();
    }

    /** @return Collection<int, Collection> keyed by senior id */
    public static function forMany(iterable $seniorIds): Collection
    {
        $ids = collect($seniorIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if (!self::ready() || $ids->isEmpty()) {
            return collect();
        }

        return DB::table('senior_representatives')->whereIn('senior_id', $ids)->orderBy('id')->get()->groupBy('senior_id');
    }

    public static function first(int $seniorId): ?object
    {
        return self::for($seniorId)->first();
    }

    public static function isFull(int $seniorId): bool
    {
        return self::for($seniorId)->count() >= self::MAX;
    }

    /** Validation rules shared by the senior and staff forms. */
    public static function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'relation' => ['required', \Illuminate\Validation\Rule::in(self::relations())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function add(int $seniorId, array $data, string $byType, ?string $byName): int
    {
        return (int) DB::table('senior_representatives')->insertGetId([
            'senior_id' => $seniorId,
            'full_name' => trim(preg_replace('/\s+/', ' ', $data['full_name'])),
            'relation' => $data['relation'],
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            'added_by_type' => $byType,
            'added_by_name' => $byName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Removes one representative of this senior; null when it is not theirs. */
    public static function remove(int $seniorId, int $id): ?object
    {
        $row = DB::table('senior_representatives')->where('id', $id)->where('senior_id', $seniorId)->first();
        if ($row) {
            DB::table('senior_representatives')->where('id', $id)->delete();
        }

        return $row;
    }

    /** "Maria Cruz (Daughter)" */
    public static function label(object $rep): string
    {
        return $rep->full_name . ' (' . $rep->relation . ')';
    }
}
