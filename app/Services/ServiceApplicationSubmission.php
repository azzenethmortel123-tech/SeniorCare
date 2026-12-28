<?php

namespace App\Services;

use App\Mail\ServiceApplicationUpdateMail;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Sends a service or incentive application, by the senior or by an office for the senior
 * (the Barangay or the OSCA Office/Encoder, for seniors with or without an online account):
 * the same requirements, files, batch, notices and status log either way.
 */
class ServiceApplicationSubmission
{
    /**
     * Needs the catalog entry of the service, already checked to be open to this senior.
     * $submittedBy names who applied for the senior, e.g. "Barangay Poblacion", "the OSCA Office"
     * or "Family member Ana Mendoza (Daughter)".
     * Returns {id, tracking_no, bring_originals}, or null when the senior has an active application for it.
     * Missing or wrong requirements throw a ValidationException before anything is saved.
     */
    public static function submit(Request $request, int $seniorId, string $slug, array $service, ?string $submittedBy = null): ?object
    {
        $isIncentive = SeniorIncentives::isIncentive($slug);
        // A used incentive stays used, even after it is claimed.
        $doneStatuses = $isIncentive ? ['Rejected'] : ['Rejected', 'Ready for Pickup', 'Claimed'];
        $hasActive = fn () => DB::table('service_applications')
            ->where('senior_id', $seniorId)
            ->where('service_slug', $slug)
            ->whereNotIn('step_status', $doneStatuses)
            ->exists();
        if ($hasActive()) {
            return null;
        }
        // Checked before anything is stored; new IDs and certificates also go to the library.
        [$storedFiles, $storedNames, $documentFlags] = RequirementDocuments::collect($request, $seniorId, $service['requirements'] ?? [], $service['requirement_rows'] ?? null);

        $applicationId = DB::transaction(function () use ($seniorId, $slug, $service, $hasActive, $submittedBy) {
            // Locked so a double submit cannot send the same application twice.
            DB::table('seniors')->where('id', $seniorId)->lockForUpdate()->first();

            return $hasActive() ? null : DB::table('service_applications')->insertGetId([
                'senior_id' => $seniorId,
                'service_slug' => $slug,
                'service_name' => $service['title'],
                'status' => 'Pending',
                'step_status' => 'Pending',
                'applied_at' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ] + ($submittedBy && Schema::hasColumn('service_applications', 'submitted_by') ? ['submitted_by' => $submittedBy] : []));
        });
        if (!$applicationId) {
            return null;
        }

        // Required originals are handed in at the office; each stays on the list until received.
        $officeOriginals = RequirementDocuments::officeOriginals($service['requirements'] ?? [], $service['requirement_rows'] ?? null);
        $update = [
            'requirement_file_path' => count($storedFiles) === 1 ? $storedFiles[0] : json_encode($storedFiles),
            'requirement_file_name' => count($storedNames) === 1 ? $storedNames[0] : json_encode($storedNames),
            'updated_at' => now(),
        ];
        if ($isIncentive && IncentiveBatches::ready()) {
            $update['application_batch_id'] = IncentiveBatches::openFor(SeniorIncentives::programOf($slug))?->id;
        }
        // What the upload check could not confirm, for the admin who checks the files.
        if ($documentFlags && DocumentFlags::ready()) {
            $update['document_flags'] = json_encode($documentFlags);
        }
        if ($officeOriginals && Schema::hasColumn('service_applications', 'original_documents')) {
            $update['original_documents'] = json_encode(array_map(
                fn ($label) => ['label' => $label, 'received_at' => null, 'received_by' => null],
                $officeOriginals
            ));
            $update['originals_pending'] = count($officeOriginals);
        }
        DB::table('service_applications')->where('id', $applicationId)->update($update);
        // Due date from the service's processing time (if the Head set one).
        ApplicationDeadlines::stamp((int) $applicationId);

        DB::table('service_application_status_logs')->insert([
            'application_id' => $applicationId,
            'from_step_status' => null,
            'to_step_status' => 'Pending',
            'changed_by' => $submittedBy && session('admin_id') ? session('admin_id') : $seniorId,
            'note' => $submittedBy ? "Submitted by {$submittedBy} for the senior" : 'Application submitted by senior',
            'created_at' => now(),
        ]);
        ApplicationRouting::audit((int) $applicationId, null, 'Pending', $submittedBy ? "Submitted by {$submittedBy} for the senior" : null);

        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        // Incentives and OSCA Office services are checked by the Encoder;
        // the other services by the Federation President.
        $isOscaOffice = ApplicationRouting::isOscaOffice($slug);
        Notification::notifyAdminsForRole(
            $isIncentive || $isOscaOffice ? 'encoder' : 'federation_president',
            'new_application',
            $isIncentive ? 'New incentive application' : ($isOscaOffice ? 'New OSCA Office service application' : 'Bagong Aplikasyon sa Serbisyo'),
            ($senior ? "{$senior->last_name}, {$senior->first_name}" : 'Isang senior') . " ay nag-apply para sa \"{$service['title']}\".",
            $isIncentive
                ? route('admin.encoder.incentives')
                : ($isOscaOffice
                    ? route('admin.encoder.service_applications.service', ['service' => $slug, 'step' => 'Pending'])
                    : route('admin.federation.service_applications.index'))
        );
        if ($submittedBy) {
            Notification::notifySenior($seniorId, 'status_update', 'Naipasa na ang aplikasyon mo',
                "Ipinasa ng {$submittedBy} para sa iyo ang \"{$service['title']}\".", route($isIncentive ? 'senior.incentives' : 'senior.services'), email: false);
        }

        // Requirements the OSCA Head marked "original": the senior brings the paper to the office.
        $originals = array_values(array_unique(array_merge(ServiceCatalog::originalsOf($service['requirement_rows'] ?? []), $officeOriginals)));
        $bringOriginals = $originals ? ' ' . EmailTemplates::text('service_steps', 'msg_originals', ['documents' => implode(', ', $originals)]) : '';
        self::tellSenior($senior, $service, EmailTemplates::text('service_steps', $isIncentive ? 'msg_submitted_incentive' : ($isOscaOffice ? 'msg_submitted_osca' : 'msg_submitted')) . $bringOriginals);

        return (object) [
            'id' => (int) $applicationId,
            'tracking_no' => ApplicationTracking::number((object) ['id' => $applicationId, 'applied_at' => now()]),
            'bring_originals' => $bringOriginals,
        ];
    }

    /** True while the office is waiting for a document on this application. */
    public static function isWaitingForFiles(object $application): bool
    {
        return filled($application->document_request ?? null) && empty($application->document_request_fulfilled_at)
            && !in_array($application->step_status, ['Rejected', 'Claimed'], true)
            // A returned incentive can be corrected only until its correction date.
            && !SeniorIncentives::correctionClosed($application);
    }

    /** Adds the files the office asked for and tells who checks the application. */
    public static function addRequestedFiles(Request $request, object $application, ?string $barangayName = null): void
    {
        $request->validate([
            'documents' => 'required|array|min:1|max:5',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'documents.required' => __('Choose at least one file to upload.'),
            'documents.*.mimes' => __('Only PDF, JPG or PNG files are accepted.'),
            'documents.*.max' => __('Each file must be 5 MB or smaller.'),
        ]);

        $paths = self::asList($application->requirement_file_path);
        $names = self::asList($application->requirement_file_name);
        foreach ($request->file('documents') as $file) {
            $paths[] = SeniorFiles::store($file, 'service-applications');
            $names[] = $file->getClientOriginalName();
        }
        DB::table('service_applications')->where('id', $application->id)->update([
            'requirement_file_path' => json_encode(array_values($paths)),
            'requirement_file_name' => json_encode(array_values($names)),
            'document_request_fulfilled_at' => now(),
            'updated_at' => now(),
        ]);

        $senior = DB::table('seniors')->where('id', $application->senior_id)->first(['first_name', 'last_name']);
        // Incentives and OSCA Office services are handled by the Encoder; the others by the Federation.
        $oscaOffice = ApplicationRouting::isOscaOffice($application->service_slug);
        $incentive = SeniorIncentives::isIncentive($application->service_slug);
        Notification::notifyAdminsForRole(
            $incentive || $oscaOffice ? 'encoder' : 'federation_president',
            'requested_document_uploaded',
            'Requested document uploaded',
            ($barangayName ? "Barangay {$barangayName}, for " : '') . ($senior ? "{$senior->last_name}, {$senior->first_name}" : 'a senior')
                . ($barangayName ? ',' : '') . " uploaded the document you asked for on \"{$application->service_name}\".",
            $incentive
                ? route('admin.encoder.incentives')
                : route($oscaOffice ? 'admin.encoder.service_applications.show' : 'admin.federation.service_applications.show', $application->id)
        );
    }

    private static function asList(?string $value): array
    {
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? array_values($decoded) : (filled($value) ? [$value] : []);
    }

    private static function tellSenior(?object $senior, array $service, string $message): void
    {
        SmsService::toSenior($senior, 'service_update', ['service' => $service['title'], 'status' => 'Pending', 'message' => $message]);
        if (empty($senior?->email)) {
            return;
        }
        try {
            Mail::to($senior->email)->send(new ServiceApplicationUpdateMail(
                $senior->first_name, $service['title'], $service['office'], $service['requirements'] ?? [], 'Pending', $message
            ));
        } catch (\Throwable $e) {
            Log::warning('Hindi naipadala ang service application email sa senior #' . $senior->id . ': ' . $e->getMessage());
        }
    }
}
