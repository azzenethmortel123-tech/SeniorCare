<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "I-report ang hindi nagbigay ng discount": a senior (or their family member) reports a business
 * that refused the senior citizen discount, VAT exemption or priority lane (RA 9994). The OSCA
 * (Encoder or Head) follows it up and writes back; the senior sees the status and the note.
 */
class DiscountReports
{
    public const BUSINESS_TYPES = [
        'pharmacy' => 'Pharmacy / Drugstore',
        'restaurant' => 'Restaurant / Eatery',
        'grocery' => 'Grocery / Supermarket',
        'transport' => 'Transport (bus, jeep, tricycle, boat)',
        'hospital' => 'Hospital / Clinic / Laboratory',
        'other' => 'Other',
    ];

    public const ISSUES = [
        'no_discount' => 'No 20% discount',
        'no_vat' => 'No VAT exemption',
        'less_discount' => 'Discount was less than 20%',
        'no_priority' => 'No priority lane / made to wait',
        'refused_id' => 'Did not accept the OSCA ID',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'submitted' => 'Received',
        'in_review' => 'Being followed up',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('discount_reports');
    }

    public static function forSenior(int $seniorId)
    {
        return self::ready()
            ? DB::table('discount_reports')->where('senior_id', $seniorId)->orderByDesc('created_at')->get()
            : collect();
    }

    public static function openCount(): int
    {
        return self::ready() ? DB::table('discount_reports')->whereIn('status', ['submitted', 'in_review'])->count() : 0;
    }

    public static function newCount(): int
    {
        return self::ready() ? DB::table('discount_reports')->where('status', 'submitted')->count() : 0;
    }

    /** Saves a report and tells the OSCA staff. Returns the tracking number. */
    public static function submit(object $senior, array $data, ?UploadedFile $receipt, ?string $submittedBy): string
    {
        $now = now();
        $id = DB::table('discount_reports')->insertGetId([
            'tracking_no' => 'TMP-' . bin2hex(random_bytes(6)),
            'senior_id' => $senior->id,
            'business_name' => trim($data['business_name']),
            'business_type' => $data['business_type'],
            'business_address' => isset($data['business_address']) ? trim($data['business_address']) : null,
            'incident_date' => $data['incident_date'],
            'issue' => $data['issue'],
            'amount' => $data['amount'] ?? null,
            'details' => isset($data['details']) ? trim($data['details']) : null,
            'receipt_path' => $receipt ? SeniorFiles::store($receipt, 'documents/discount-reports') : null,
            'submitted_by' => $submittedBy,
            'status' => 'submitted',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $tracking = 'DR-' . $now->format('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        DB::table('discount_reports')->where('id', $id)->update(['tracking_no' => $tracking]);

        $name = trim("{$senior->first_name} {$senior->last_name}");
        $message = "{$name} reported {$data['business_name']}: " . (self::ISSUES[$data['issue']] ?? $data['issue']) . '.';
        foreach (['encoder', 'head_admin'] as $role) {
            Notification::notifyAdminsForRole($role, 'discount_report', 'New discount report', $message, route('admin.discount_reports.index', ['focus' => $id]));
        }
        app(AuditLogService::class)->log('discount_report_submitted', 'senior', $senior->id, $name,
            "Discount report {$tracking} about {$data['business_name']}" . ($submittedBy ? " (sent by {$submittedBy})" : '') . '.');

        return $tracking;
    }

    /** Staff update: new status and a note the senior can read. */
    public static function update(object $report, string $status, ?string $note, string $byName): void
    {
        DB::table('discount_reports')->where('id', $report->id)->update([
            'status' => $status,
            'office_note' => $note !== null && trim($note) !== '' ? trim($note) : $report->office_note,
            'handled_by_name' => $byName,
            'handled_at' => now(),
            'updated_at' => now(),
        ]);

        $label = [
            'submitted' => 'natanggap',
            'in_review' => 'inaasikaso na',
            'resolved' => 'naresolba na',
            'closed' => 'isinara na',
        ][$status] ?? $status;
        Notification::notifySenior((int) $report->senior_id, 'discount_report', 'Update sa iyong discount report',
            "Ang iyong report ({$report->tracking_no}) tungkol sa {$report->business_name} ay {$label}." . ($note ? " Paalala ng OSCA: {$note}" : ''),
            route('senior.discount_reports.index') . '#report-' . $report->id, false);
        app(AuditLogService::class)->log('discount_report_updated', 'senior', $report->senior_id, null,
            "Discount report {$report->tracking_no} set to " . (self::STATUSES[$status] ?? $status) . " by {$byName}." . ($note ? " Note: {$note}" : ''));
    }
}
