<?php

namespace App\Services;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Payout date of a quarterly pension roster.
 *  - LGU-funded (municipal, provincial, ...): the MSWDO sets the date.
 *  - DSWD / national: the MSWDO or the LGU proposes a date, the other side accepts it or proposes another.
 * A date is never today or in the past. Once agreed, the OSCA Head schedules the release on that date,
 * and the Treasurer's Office (payroll and funds) is told.
 */
class PensionPayoutSchedule
{
    /** Funding levels paid by the national government (DSWD). */
    public const DSWD_LEVELS = ['national', 'government_agency'];

    /** Quarterly releases happen in these months; the reminder goes out in the 2nd week of the month before. */
    public const RELEASE_MONTHS = [3, 6, 9, 12];

    public const REMINDER_DAY = 8;

    public static function ready(): bool
    {
        return Schema::hasTable('social_pension_roster_imports')
            && Schema::hasColumn('social_pension_roster_imports', 'payout_date');
    }

    public static function isDswd(?string $fundingLevel): bool
    {
        return in_array((string) $fundingLevel, self::DSWD_LEVELS, true);
    }

    public static function sourceLabel(?string $fundingLevel): string
    {
        return self::isDswd($fundingLevel) ? 'DSWD / National' : 'LGU';
    }

    /** Roles that may set or propose the date of this roster. */
    public static function setters(object $batch): array
    {
        return self::isDswd($batch->funding_level ?? null) ? ['mswdo_president', 'lgu_admin'] : ['mswdo_president'];
    }

    public static function roleLabel(?string $role): string
    {
        return ['mswdo_president' => 'MSWDO', 'lgu_admin' => 'LGU', 'head_admin' => 'OSCA Head'][(string) $role] ?? 'Admin';
    }

    /** Rosters the LGU submitted that have no release yet: these need a payout date. */
    public static function open(): \Illuminate\Support\Collection
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('social_pension_roster_imports')
            ->where('status', 'submitted')
            ->orderBy('payout_date')
            ->orderByDesc('id')
            ->get();
    }

    /** What the given role can do now: set | propose | accept | wait | none. */
    public static function actionFor(object $batch, string $role): string
    {
        if (($batch->status ?? null) !== 'submitted' || !in_array($role, self::setters($batch), true)) {
            return 'none';
        }
        if (!self::isDswd($batch->funding_level ?? null)) {
            return 'set';
        }
        if (($batch->payout_status ?? null) === 'proposed' && $batch->payout_proposed_by_role !== $role) {
            return 'accept';
        }
        if (($batch->payout_status ?? null) === 'proposed') {
            return 'wait';
        }

        return 'propose';
    }

    /**
     * Sets (LGU-funded) or proposes (DSWD) a date. A DSWD date proposed again by the other side is a counter-proposal.
     * Returns the new status: agreed | proposed.
     */
    public static function propose(int $batchId, string $role, int $adminId, array $data): string
    {
        return DB::transaction(function () use ($batchId, $role, $adminId, $data) {
            $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->lockForUpdate()->first();
            abort_unless($batch && $batch->status === 'submitted', 409, 'This roster can no longer be scheduled.');
            abort_unless(in_array($role, self::setters($batch), true), 403);
            abort_unless(Carbon::parse($data['payout_date'])->gt(today()), 422, 'The payout date must be tomorrow or later.');

            $status = self::isDswd($batch->funding_level) ? 'proposed' : 'agreed';
            DB::table('social_pension_roster_imports')->where('id', $batchId)->update([
                'payout_date' => $data['payout_date'],
                'payout_time' => $data['payout_time'] ?? null,
                'payout_venue' => $data['payout_venue'] ?? null,
                'payout_note' => $data['payout_note'] ?? null,
                'payout_status' => $status,
                'payout_proposed_by_role' => $role,
                'payout_proposed_by' => $adminId,
                'payout_proposed_at' => now(),
                'payout_agreed_at' => $status === 'agreed' ? now() : null,
                'updated_at' => now(),
            ]);

            $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
            DB::afterCommit(fn () => $status === 'agreed' ? self::tellAgreed($batch) : self::tellProposed($batch, $role));

            return $status;
        });
    }

    /** The other side accepts the proposed DSWD date. */
    public static function accept(int $batchId, string $role): bool
    {
        return DB::transaction(function () use ($batchId, $role) {
            $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->lockForUpdate()->first();
            if (!$batch || self::actionFor($batch, $role) !== 'accept') {
                return false;
            }
            abort_unless(Carbon::parse($batch->payout_date)->gt(today()), 422, 'The proposed date has passed. Propose a new date.');

            DB::table('social_pension_roster_imports')->where('id', $batchId)->update([
                'payout_status' => 'agreed',
                'payout_agreed_at' => now(),
                'updated_at' => now(),
            ]);
            $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
            DB::afterCommit(fn () => self::tellAgreed($batch));

            return true;
        });
    }

    /** The agreed date the Head must use, or null when there is none yet (or it already passed). */
    public static function agreedDate(object $batch): ?string
    {
        if (!self::ready() || ($batch->payout_status ?? null) !== 'agreed' || empty($batch->payout_date)) {
            return null;
        }

        return Carbon::parse($batch->payout_date)->gt(today()) ? Carbon::parse($batch->payout_date)->toDateString() : null;
    }

    public static function when(object $batch): string
    {
        return Carbon::parse($batch->payout_date)->format('F d, Y')
            . (!empty($batch->payout_time) ? ', ' . $batch->payout_time : '')
            . (!empty($batch->payout_venue) ? ' at ' . $batch->payout_venue : '');
    }

    private static function tellProposed(object $batch, string $byRole): void
    {
        $other = $byRole === 'lgu_admin' ? 'mswdo_president' : 'lgu_admin';
        Notification::notifyAdminsForRole(
            $other,
            'pension_payout_proposed',
            'Pension payout date proposed',
            self::roleLabel($byRole) . " proposed " . self::when($batch) . " for \"{$batch->release_title}\" (DSWD). Accept it or propose another date.",
            self::linkFor($other)
        );
    }

    private static function tellAgreed(object $batch): void
    {
        $when = self::when($batch);
        Notification::notifyAdminsForRole(
            'head_admin',
            'pension_payout_agreed',
            'Pension payout date set',
            "Payout of \"{$batch->release_title}\" is on {$when}. Review the roster and schedule the release.",
            Route::has('admin.head.allowances.create') ? route('admin.head.allowances.create', ['roster_import_id' => $batch->id]) : null
        );
        Notification::notifyAdminsForRole(
            'treasurer',
            'pension_payout_agreed',
            'Upcoming pension payout',
            "Prepare the payroll and funds for \"{$batch->release_title}\" on {$when}.",
            Route::has('admin.treasurer.index') ? route('admin.treasurer.index') : null
        );
        foreach (['mswdo_president', 'lgu_admin'] as $role) {
            Notification::notifyAdminsForRole($role, 'pension_payout_agreed', 'Pension payout date set',
                "Payout of \"{$batch->release_title}\" is on {$when}.", self::linkFor($role));
        }
    }

    private static function linkFor(string $role): ?string
    {
        $name = $role === 'lgu_admin' ? 'admin.lgu.payouts' : 'admin.mswdo.payouts';

        return Route::has($name) ? route($name) : null;
    }

    /**
     * 2nd week of Feb, May, Aug and Nov: reminds the MSWDO and the LGU, in the OSCA Head's name,
     * of the quarterly pension release in the following month. Once per quarter.
     */
    public static function quarterlyReminder(?Carbon $today = null): string
    {
        $today = $today ?: today();
        $releaseMonth = $today->copy()->addMonthNoOverflow()->startOfMonth();
        if (!in_array($releaseMonth->month, self::RELEASE_MONTHS, true)) {
            return 'skipped: no release next month';
        }
        if ($today->day < self::REMINDER_DAY) {
            return 'skipped: before the 2nd week';
        }
        $key = 'pension_quarter_reminder_sent';
        $quarter = $releaseMonth->format('Y-m');
        if (SystemSettingsService::get($key) === $quarter) {
            return 'skipped: already reminded';
        }

        $month = $releaseMonth->format('F Y');
        Notification::notifyAdminsForRole('lgu_admin', 'pension_quarter_reminder',
            "OSCA Head: {$month} pension release",
            "The quarterly pension release is in {$month}. Submit the roster or list of beneficiaries. LGU-funded: the MSWDO sets the payout date. DSWD: agree on the date with the MSWDO. The date must be tomorrow or later.",
            Route::has('admin.lgu.rosters') ? route('admin.lgu.rosters') : null);
        Notification::notifyAdminsForRole('mswdo_president', 'pension_quarter_reminder',
            "OSCA Head: {$month} pension release",
            "The quarterly pension release is in {$month}. Once the LGU submits the roster, set the payout date (LGU-funded) or agree on it with the LGU (DSWD).",
            self::linkFor('mswdo_president'));
        Notification::notifyAdminsForRole('head_admin', 'pension_quarter_reminder',
            "Reminder sent: {$month} pension release",
            'The MSWDO and the LGU were reminded of the quarterly pension release.', null);
        SystemSettingsService::set($key, $quarter);

        return "reminded MSWDO and LGU for {$month}";
    }
}
