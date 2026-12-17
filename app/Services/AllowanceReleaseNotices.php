<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * What seniors are told about a pension / allowance release. Nothing goes out before the release has
 * its payout date: the release is made with the date, then announce() runs. After that the seniors who
 * have not claimed yet hear again only when the date is moved, and once more the day before the payout.
 * Each notice goes three ways: bell notice in the senior portal, email, and SMS (each SMS can be
 * turned off in System Settings → Messages).
 */
class AllowanceReleaseNotices
{
    public function __construct(private readonly SeniorEmailNotificationService $email)
    {
    }

    public static function date($date): string
    {
        return Carbon::parse($date)->format('M j, Y');
    }

    /** @return array the email report (recipients, email_sent, email_failed, ...) */
    public function announce(int $releaseId, string $emailTitle, string $emailIntro, array $details): array
    {
        $release = DB::table('allowance_releases')->where('id', $releaseId)->first();
        if (!$release) {
            return ['recipients' => 0, 'notified' => 0, 'email_sent' => 0, 'email_failed' => 0, 'email_skipped' => 0];
        }
        $seniors = $this->recipients($releaseId, false);
        $date = self::date($release->date_released);
        $amount = number_format((float) $release->equal_amount, 2);

        Notification::notifySeniors(
            $seniors->pluck('id'),
            'allowance_release',
            'May release para sa iyo: ' . $release->title,
            "₱{$amount} · Release sa {$date}. Alamin sa iyong Barangay ang oras at lugar ng pagkuha. " . self::HOW_TO_CLAIM,
            $this->payoutsLink()
        );
        $report = $this->email->sendToSeniorsWithReport($seniors, $emailTitle, $emailIntro, $details + $this->claimingDetails());
        SmsService::toSeniors($seniors, 'allowance_release', ['title' => $release->title, 'amount' => $amount, 'date' => $date]);

        return $report;
    }

    /** Tells the seniors who have not claimed yet, their Barangays and the Federation about the new date. */
    public function moved(object $release, string $oldDate, string $reason): int
    {
        $seniors = $this->recipients((int) $release->id, true);
        $date = self::date($release->date_released);
        $old = self::date($oldDate);

        Notification::notifySeniors(
            $seniors->pluck('id'),
            'allowance_release',
            'Inilipat ang petsa: ' . $release->title,
            "Mula {$old}, ang release ay sa {$date} na. Dahilan: {$reason}",
            $this->link()
        );
        $this->email->sendToSeniors($seniors, 'Inilipat ang petsa ng release', 'Inilipat ng OSCA ang petsa ng iyong release.', [
            'Release' => $release->title,
            'Dating petsa' => $old,
            'Bagong petsa' => $date,
            'Dahilan' => $reason,
        ]);
        SmsService::toSeniors($seniors, 'allowance_moved', ['title' => $release->title, 'date' => $date]);

        $officeMessage = "{$release->title}: the payout moved from {$old} to {$date}. Reason: {$reason}";
        Notification::notifyAdminsForRole('federation_president', 'pension_release', 'Payout date moved', $officeMessage,
            Route::has('admin.federation.pension_releases') ? route('admin.federation.pension_releases') : null);
        $barangayIds = DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->where('allowances.allowance_release_id', $release->id)
            ->where('allowances.status', 'Not Yet Claimed')
            ->whereNotNull('seniors.barangay_id')
            ->distinct()
            ->pluck('seniors.barangay_id');
        foreach ($barangayIds as $barangayId) {
            Notification::notifyBarangayAdmins((int) $barangayId, 'pension_release', 'Payout date moved', $officeMessage,
                Route::has('barangay.allowances') ? route('barangay.allowances', ['release_id' => $release->id]) : null);
        }

        return $seniors->count();
    }

    /** Day-before reminder for every release paid out tomorrow, once per release. */
    public function remindDue(): int
    {
        if (!Schema::hasColumn('allowance_releases', 'reminder_sent_at')) {
            return 0;
        }
        $tomorrow = today()->addDay()->toDateString();
        $releases = DB::table('allowance_releases')
            ->whereDate('date_released', $tomorrow)
            ->whereNull('reminder_sent_at')
            ->where('archived', 0)
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', 'approved'))
            ->get();

        $sent = 0;
        foreach ($releases as $release) {
            // Marked first, so a second run on the same day can never send it twice.
            $claimed = DB::table('allowance_releases')->where('id', $release->id)->whereNull('reminder_sent_at')
                ->update(['reminder_sent_at' => now()]);
            if (!$claimed) {
                continue;
            }
            $seniors = $this->recipients((int) $release->id, true);
            $date = self::date($release->date_released);
            Notification::notifySeniors(
                $seniors->pluck('id'),
                'allowance_release',
                'Paalala: bukas ang release',
                "Bukas, {$date}, ang release ng {$release->title}. Dalhin ang iyong OSCA ID.",
                $this->link()
            );
            $this->email->sendToSeniors($seniors, 'Paalala: bukas ang release', 'Bukas na ang release na nakalaan para sa iyo.', [
                'Release' => $release->title,
                'Petsa' => $date,
                'Dalhin' => 'OSCA ID',
            ]);
            SmsService::toSeniors($seniors, 'allowance_reminder', ['title' => $release->title, 'date' => $date]);
            $sent += $seniors->count();
        }

        return $sent;
    }

    private function recipients(int $releaseId, bool $unclaimedOnly): Collection
    {
        $columns = ['seniors.id', 'seniors.first_name', 'seniors.email'];
        if (Schema::hasColumn('seniors', 'phone')) {
            $columns[] = 'seniors.phone';
        }

        return DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->when($unclaimedOnly, fn ($q) => $q->where('allowances.status', 'Not Yet Claimed'))
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->distinct()
            ->get($columns);
    }

    /** Tells the No Show seniors of a forwarded follow-up collection when and where to claim. */
    public function followUp(int $scheduleId): int
    {
        $schedule = DB::table('pension_no_show_schedules')
            ->join('allowance_releases', 'allowance_releases.id', '=', 'pension_no_show_schedules.allowance_release_id')
            ->where('pension_no_show_schedules.id', $scheduleId)
            ->first(['pension_no_show_schedules.*', 'allowance_releases.title as release_title']);
        if (!$schedule) {
            return 0;
        }
        $columns = ['seniors.id', 'seniors.first_name', 'seniors.email', 'allowances.amount'];
        if (Schema::hasColumn('seniors', 'phone')) {
            $columns[] = 'seniors.phone';
        }
        $seniors = DB::table('pension_no_show_schedule_beneficiaries as members')
            ->join('allowances', 'allowances.id', '=', 'members.allowance_id')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->where('members.schedule_id', $scheduleId)
            ->where('allowances.status', 'No Show')
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->get($columns);
        if ($seniors->isEmpty()) {
            return 0;
        }
        $date = self::date($schedule->scheduled_date);
        $time = $schedule->scheduled_time ? ', ' . Carbon::parse($schedule->scheduled_time)->format('g:i A') : '';
        $title = 'Follow-up na pagkuha: ' . $schedule->release_title;

        Notification::notifySeniors(
            $seniors->pluck('id'),
            'allowance_release',
            $title,
            "Hindi mo nakuha ang {$schedule->release_title}. Maaari mo pa itong kunin sa {$date}{$time} sa {$schedule->venue}. " . self::HOW_TO_CLAIM,
            $this->payoutsLink()
        );
        $this->email->sendToSeniors($seniors, $title, 'May follow-up na pagkuha para sa release na hindi mo nakuha.', [
            'Release' => $schedule->release_title,
            'Petsa' => $date . $time,
            'Lugar' => $schedule->venue,
        ] + $this->claimingDetails());
        SmsService::toSeniors($seniors, 'allowance_release', [
            'title' => $schedule->release_title,
            'amount' => number_format((float) $seniors->first()->amount, 2),
            'date' => $date,
        ]);

        return $seniors->count();
    }

    /** One line for the bell notice: in person, or through a representative with the signed form. */
    public const HOW_TO_CLAIM = 'Dalhin ang iyong OSCA ID. Kung kinatawan ang kukuha, i-download ang Form ng kinatawan sa iyong portal, pirmahan, at ipadala kasama ang iyong OSCA ID at valid ID niya.';

    /** The same instructions for the email, with where to get the form. */
    private function claimingDetails(): array
    {
        return array_filter([
            'Kung ikaw ang kukuha' => 'Pumunta sa iyong Barangay sa araw ng payout at dalhin ang iyong OSCA ID.',
            'Kung may kinatawan' => 'I-download at i-print ang Form ng kinatawan, pirmahan o lagyan ng thumbmark, at ipadala sa kinatawan kasama ang iyong OSCA ID at ang kanyang valid ID. Itatala lang na nakuha kapag aktwal nang natanggap ng kinatawan ang halaga.',
            'Form ng kinatawan' => $this->payoutsLink(),
        ]);
    }

    /** My Pension, where each payout has its date, amount and authorization form. */
    private function payoutsLink(): ?string
    {
        return Route::has('senior.my_pension') ? route('senior.my_pension') : $this->link();
    }

    private function link(): ?string
    {
        if (Route::has('senior.my_pension')) {
            return route('senior.my_pension');
        }

        return Route::has('senior.notifications') ? route('senior.notifications') : null;
    }
}
