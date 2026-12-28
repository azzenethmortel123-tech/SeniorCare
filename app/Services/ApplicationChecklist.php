<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The documents of one application, as the office receives them: the Encoder (or the Federation for
 * its services) ticks each paper the senior has handed in, and can remind the senior of the rest.
 *
 * Kept in service_applications.original_documents (label, received_at, received_by, needed, original)
 * with originals_pending = papers still missing. Missing = a needed paper the office has not received,
 * unless it was uploaded (an original asked by the Head must be handed in even if uploaded).
 * Optional requirements ("kung ...") are listed but never counted as missing.
 */
class ApplicationChecklist
{
    /** At most one reminder a day for the same application. */
    public const REMIND_EVERY_HOURS = 20;

    public static function ready(): bool
    {
        return Schema::hasColumn('service_applications', 'original_documents');
    }

    public static function canRemind(): bool
    {
        return Schema::hasColumn('service_applications', 'documents_reminded_at');
    }

    /** @return array<int, array{label:string, received_at:?string, received_by:?int, needed:bool, original:bool, uploaded:bool}> */
    public static function items(object $application): array
    {
        $service = SeniorIncentives::service($application->service_slug) ?? ServiceCatalog::find((string) $application->service_slug) ?? [];
        $stored = collect(json_decode((string) ($application->original_documents ?? ''), true) ?: [])
            ->filter(fn ($row) => is_array($row) && isset($row['label']))
            ->keyBy('label');
        $uploaded = self::uploadedNames($application);

        $items = [];
        foreach (RequirementDocuments::slots($service['requirements'] ?? [], $service['requirement_rows'] ?? null) as $slot) {
            $row = $stored->pull($slot['label']) ?? [];
            $items[] = [
                'label' => $slot['label'],
                'received_at' => $row['received_at'] ?? null,
                'received_by' => $row['received_by'] ?? null,
                'needed' => (bool) ($slot['required'] || $slot['office_original']),
                'original' => (bool) $slot['office_original'],
                'uploaded' => self::wasUploaded($uploaded, [$slot['label'], $slot['short'] ?? '']),
            ];
        }
        // Papers stored earlier under a label the service no longer lists still count.
        foreach ($stored as $label => $row) {
            $items[] = ['label' => (string) $label, 'received_at' => $row['received_at'] ?? null, 'received_by' => $row['received_by'] ?? null,
                'needed' => (bool) ($row['needed'] ?? true), 'original' => (bool) ($row['original'] ?? true), 'uploaded' => false];
        }

        return $items;
    }

    public static function isMissing(array $item): bool
    {
        return $item['needed'] && !$item['received_at'] && ($item['original'] || !$item['uploaded']);
    }

    /** Labels of the papers still missing. */
    public static function missing(object $application): array
    {
        return array_values(array_column(array_filter(self::items($application), [self::class, 'isMissing']), 'label'));
    }

    /** Names of the uploaded files ("Affidavit of Loss: scan.pdf"). */
    private static function uploadedNames(object $application): array
    {
        $raw = (string) ($application->requirement_file_name ?? '');
        $names = json_decode($raw, true);

        return array_map(fn ($name) => mb_strtolower(trim((string) $name)), is_array($names) ? $names : ($raw !== '' ? [$raw] : []));
    }

    private static function wasUploaded(array $names, array $labels): bool
    {
        foreach (array_filter(array_map(fn ($label) => mb_strtolower(trim((string) $label)), $labels)) as $label) {
            foreach ($names as $name) {
                if (str_starts_with($name, $label . ':') || str_starts_with($name, $label . ' (')) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Saves the ticks. @return array{pending:int, received:array<int,string>} the newly received labels */
    public static function save(object $application, array $receivedLabels): array
    {
        $receivedLabels = array_map('strval', $receivedLabels);
        $before = self::items($application);
        $list = array_map(function ($item) use ($receivedLabels) {
            $isReceived = in_array($item['label'], $receivedLabels, true);

            return [
                'label' => $item['label'],
                'received_at' => $isReceived ? ($item['received_at'] ?: now()->toDateTimeString()) : null,
                'received_by' => $isReceived ? ($item['received_by'] ?? session('admin_id')) : null,
                'needed' => $item['needed'],
                'original' => $item['original'],
            ];
        }, $before);
        $pending = count(array_filter($before, fn ($item) => self::isMissing(['received_at' => in_array($item['label'], $receivedLabels, true) ? 'yes' : null] + $item)));
        $newly = array_values(array_diff(
            array_column(array_filter($list, fn ($row) => $row['received_at'] !== null), 'label'),
            array_column(array_filter($before, fn ($row) => !empty($row['received_at'])), 'label')
        ));

        DB::table('service_applications')->where('id', $application->id)->update([
            'original_documents' => json_encode($list),
            'originals_pending' => $pending,
            'updated_at' => now(),
        ]);
        if ($newly) {
            self::log($application, 'Received at the office: ' . implode(', ', $newly));
        }

        return ['pending' => $pending, 'received' => $newly];
    }

    /** True when a reminder was already sent within the last REMIND_EVERY_HOURS hours. */
    public static function remindedRecently(object $application): bool
    {
        return !empty($application->documents_reminded_at)
            && Carbon::parse($application->documents_reminded_at)->gt(now()->subHours(self::REMIND_EVERY_HOURS));
    }

    /**
     * Tells the senior (portal, email and SMS) which papers are still missing. Returns the labels
     * reminded, or [] when nothing is missing.
     */
    public static function remind(object $application): array
    {
        $missing = self::missing($application);
        if (!$missing) {
            return [];
        }
        $service = SeniorIncentives::service($application->service_slug) ?? ServiceCatalog::find((string) $application->service_slug) ?? [];
        $office = $service['office'] ?? 'OSCA Office';
        $tracking = ApplicationTracking::number($application);
        $list = implode(', ', $missing);

        Notification::notifySenior((int) $application->senior_id, 'status_update', 'Kulang pang dokumento',
            "Para sa \"{$application->service_name}\" ({$tracking}), hindi pa natatanggap ng opisina ang: {$list}. Dalhin ito sa {$office} para matuloy ang iyong aplikasyon.",
            route('senior.my_applications'));
        $senior = DB::table('seniors')->where('id', $application->senior_id)->first();
        if ($senior) {
            SmsService::toSeniors(SeniorNoticeSettings::keep(collect([$senior]), 'sms'), 'missing_documents', [
                'service' => $application->service_name, 'tracking' => $tracking, 'office' => $office, 'documents' => $list,
            ]);
        }

        if (self::canRemind()) {
            DB::table('service_applications')->where('id', $application->id)->update([
                'documents_reminded_at' => now(),
                'documents_reminders' => (int) ($application->documents_reminders ?? 0) + 1,
            ]);
        }
        self::log($application, 'Reminder sent for missing documents: ' . $list);

        return $missing;
    }

    private static function log(object $application, string $note): void
    {
        if (!Schema::hasTable('service_application_status_logs')) {
            return;
        }
        DB::table('service_application_status_logs')->insert([
            'application_id' => $application->id,
            'from_step_status' => $application->step_status,
            'to_step_status' => $application->step_status,
            'changed_by' => session('admin_id'),
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
