<?php

namespace App\Services;

use App\Models\SeniorIllness;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Decision support for health follow-up: finds seniors with an illness that is not being treated, and
 * recommends a check-up. An untreated illness that may be contagious comes first. This only recommends;
 * a health professional decides the diagnosis.
 */
class SeniorHealthFlags
{
    public const URGENT = 'urgent';
    public const CHECK_UP = 'check_up';

    /** @return Collection<int, object> flagged seniors, urgent first, then the oldest */
    public function flagged(array $filters = []): Collection
    {
        $rows = $this->illnessRows()
            ->when(!empty($filters['barangay_id']), fn ($q) => $q->where('seniors.barangay_id', $filters['barangay_id']))
            ->when(!empty($filters['search']), fn ($q) => $q->where(function ($sub) use ($filters) {
                $sub->where('seniors.last_name', 'like', "%{$filters['search']}%")
                    ->orWhere('seniors.first_name', 'like', "%{$filters['search']}%");
            }))
            ->get();

        $items = $rows->groupBy('senior_id')
            ->map(fn (Collection $illnesses) => $this->summarize($illnesses))
            ->filter(fn ($item) => $item->untreated->isNotEmpty());

        if (!empty($filters['level'])) {
            $items = $items->where('level', $filters['level']);
        }
        if (!empty($filters['illness'])) {
            $items = $items->filter(fn ($item) => $this->hasIllness($item, $filters['illness']));
        }

        return $items->sort(fn ($left, $right) => [$left->level !== self::URGENT, $right->age, $left->name]
                <=> [$right->level !== self::URGENT, $left->age, $right->name])
            ->values();
    }

    /** One senior's health summary, flagged or not; null when no illness is recorded. */
    public function forSenior(int $seniorId): ?object
    {
        $rows = $this->illnessRows()->where('seniors.id', $seniorId)->get();

        return $rows->isEmpty() ? null : $this->summarize($rows);
    }

    private function illnessRows()
    {
        return DB::table('senior_illnesses')
            ->join('seniors', 'senior_illnesses.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.active', 1)
            ->whereIn('seniors.status', ['Pending', 'Interview', 'Approved'])
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->select(
                'senior_illnesses.senior_id',
                'senior_illnesses.illness_name',
                'senior_illnesses.treatment_status',
                'senior_illnesses.contagious_if_untreated',
                'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.age',
                'seniors.osca_id_no', 'seniors.barangay_id',
                'barangays.name as barangay_name'
            );
    }

    private function summarize(Collection $illnesses): object
    {
        $first = $illnesses->first();
        $untreated = $illnesses->filter(fn ($illness) => $illness->treatment_status !== 'Oo')->values();
        $contagious = $untreated->filter(fn ($illness) => $illness->contagious_if_untreated !== null
            && (bool) $illness->contagious_if_untreated)->values();
        // Not assessed yet (illnesses typed under Others, for example): a professional has to rule it out.
        $toAssess = $untreated->filter(fn ($illness) => $illness->contagious_if_untreated === null)->values();
        $level = $contagious->isNotEmpty() || $toAssess->isNotEmpty() ? self::URGENT : self::CHECK_UP;

        return (object) [
            'senior_id' => (int) $first->senior_id,
            'name' => trim("{$first->last_name}, {$first->first_name} " . ($first->middle_name ?? '')),
            'full_name' => preg_replace('/\s+/', ' ', trim("{$first->first_name} " . ($first->middle_name ?? '') . " {$first->last_name}")),
            'age' => $first->birthdate ? Carbon::parse($first->birthdate)->age : (int) ($first->age ?? 0),
            'osca_id_no' => $first->osca_id_no,
            'barangay_id' => $first->barangay_id,
            'barangay_name' => $first->barangay_name ?? 'Not set',
            'illnesses' => $illnesses->pluck('illness_name')->values(),
            'untreated' => $untreated->pluck('illness_name'),
            'contagious' => $contagious->pluck('illness_name'),
            'to_assess' => $toAssess->pluck('illness_name'),
            'level' => $untreated->isEmpty() ? null : $level,
            'recommendation' => match (true) {
                $untreated->isEmpty() => 'All recorded illnesses are being treated.',
                $contagious->isNotEmpty() => 'Priority check-up: untreated and possibly contagious.',
                $level === self::URGENT => 'Priority check-up: untreated, and a health professional has to assess if it is contagious.',
                default => 'Check-up recommended: this illness is not being treated.',
            },
        ];
    }

    private function hasIllness(object $item, string $illness): bool
    {
        if ($illness === 'others') {
            $standard = array_map('mb_strtolower', array_keys(SeniorIllness::standardList()));

            return $item->illnesses->contains(fn ($name) => !in_array(mb_strtolower($name), $standard, true));
        }

        return $item->illnesses->contains(fn ($name) => mb_strtolower($name) === mb_strtolower($illness));
    }

    /** Illness names safe to print on a letter. HIV is confidential by law, so it is never named. */
    public function letterConditions(object $item): Collection
    {
        return $item->untreated->reject(fn ($name) => mb_strtolower($name) === 'hiv')->values();
    }

    /** Whether the signed-in health check is due: never answered, or not yet this quarter. */
    public static function checkIsDue(?object $senior): bool
    {
        if (!$senior || !Schema::hasColumn('seniors', 'health_check_at')) {
            return false;
        }

        // Answered once; later changes go through the quarterly Health Update.
        return empty($senior->health_check_at);
    }
}
