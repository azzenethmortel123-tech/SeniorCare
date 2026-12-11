<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Yearly validation round: each Barangay confirms that its approved seniors are living and still
 * live in the barangay. Deceased and moved seniors become archive requests (same flow as before),
 * so the Encoder still implements them and the Federation still sees them.
 */
class SeniorValidation
{
    public const RESULTS = [
        'living' => 'Living, still here',
        'deceased' => 'Deceased',
        'transferred' => 'Moved out',
        'not_found' => 'Not found',
    ];

    /** Days before the deadline when barangays that are not done get a reminder. */
    public const REMIND_DAYS = 3;

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('senior_validation_rounds') && Schema::hasTable('senior_validations');
        } catch (Throwable) {
            return false;
        }
    }

    public static function openRound(): ?object
    {
        return self::ready()
            ? DB::table('senior_validation_rounds')->where('status', 'open')->orderByDesc('id')->first()
            : null;
    }

    /** The seniors a Barangay must validate: approved and active. */
    public static function seniors(int $barangayId)
    {
        return DB::table('seniors')
            ->where('barangay_id', $barangayId)
            ->where('active', 1)
            ->where('status', 'Approved');
    }

    /** Seniors of this barangay not yet checked in the round. */
    public static function remaining(object $round, int $barangayId)
    {
        return self::seniors($barangayId)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('senior_validations')
                ->whereColumn('senior_validations.senior_id', 'seniors.id')
                ->where('senior_validations.round_id', $round->id));
    }

    public static function remainingCount(int $barangayId): int
    {
        $round = self::openRound();

        return $round ? self::remaining($round, $barangayId)->count() : 0;
    }

    /** One row per barangay: total, checked, each result, left. */
    public static function progress(object $round): array
    {
        $checked = DB::table('senior_validations')
            ->where('round_id', $round->id)
            ->select('barangay_id', 'result', DB::raw('count(*) as total'))
            ->groupBy('barangay_id', 'result')
            ->get()
            ->groupBy('barangay_id');

        $left = DB::table('seniors')
            ->where('active', 1)
            ->where('status', 'Approved')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('senior_validations')
                ->whereColumn('senior_validations.senior_id', 'seniors.id')
                ->where('senior_validations.round_id', $round->id))
            ->select('barangay_id', DB::raw('count(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $rows = [];
        foreach (DB::table('barangays')->orderBy('name')->get(['id', 'name']) as $barangay) {
            $counts = array_fill_keys(array_keys(self::RESULTS), 0);
            foreach ($checked->get($barangay->id, collect()) as $row) {
                $counts[$row->result] = (int) $row->total;
            }
            $done = array_sum($counts);
            $remaining = (int) ($left[$barangay->id] ?? 0);
            if ($done + $remaining === 0) {
                continue;
            }
            $rows[] = ['id' => $barangay->id, 'name' => $barangay->name, 'total' => $done + $remaining, 'checked' => $done, 'left' => $remaining] + $counts;
        }

        return $rows;
    }

    public static function record(object $round, object $senior, string $result, ?string $note = null, ?string $eventDate = null, ?int $archiveRequestId = null): void
    {
        $actorId = (int) session('admin_id');
        DB::table('senior_validations')->updateOrInsert(
            ['round_id' => $round->id, 'senior_id' => $senior->id],
            [
                'barangay_id' => $senior->barangay_id,
                'result' => $result,
                'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 255) : null,
                'event_date' => $eventDate,
                'archive_request_id' => $archiveRequestId,
                'checked_by' => $actorId ?: null,
                'checked_by_name' => $actorId ? DocumentAccessLog::viewerName((string) session('role'), $actorId) : null,
                'checked_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    /** Tells every barangay with seniors to validate that a round started. */
    public static function announce(object $round): int
    {
        $sent = 0;
        foreach (DB::table('seniors')->where('active', 1)->where('status', 'Approved')->whereNotNull('barangay_id')->distinct()->pluck('barangay_id') as $barangayId) {
            Notification::notifyBarangayAdmins(
                (int) $barangayId,
                'senior_validation',
                'Yearly validation: ' . $round->title,
                'Confirm that each of your seniors is living and still lives in the barangay. Deadline: ' . \Carbon\Carbon::parse($round->deadline)->format('M j, Y') . '.',
                route('barangay.validation')
            );
            $sent++;
        }

        return $sent;
    }

    /** Daily: a reminder a few days before the deadline to barangays that are not done. */
    public static function remindDue(): string
    {
        $round = self::openRound();
        if (!$round || $round->reminded_at || now()->startOfDay()->lt(\Carbon\Carbon::parse($round->deadline)->subDays(self::REMIND_DAYS))) {
            return 'nothing to remind';
        }

        $sent = 0;
        foreach (self::progress($round) as $row) {
            if ($row['left'] > 0) {
                Notification::notifyBarangayAdmins(
                    (int) $row['id'],
                    'senior_validation',
                    'Validation deadline is near',
                    $row['left'] . ' senior(s) are not yet checked for ' . $round->title . '. Deadline: ' . \Carbon\Carbon::parse($round->deadline)->format('M j, Y') . '.',
                    route('barangay.validation')
                );
                $sent++;
            }
        }
        DB::table('senior_validation_rounds')->where('id', $round->id)->update(['reminded_at' => now(), 'updated_at' => now()]);

        return $sent . ' barangay reminder(s) sent';
    }
}
