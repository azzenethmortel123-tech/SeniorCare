<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Things a senior can do online instead of going to the office, and the admin side of each:
 *  - upload a document that Federation asked for on a service application
 *  - request a change of contact details (email, phone, barangay, sitio), approved by the Encoder
 */
class SeniorSelfServiceController extends Controller
{
    /** Contact fields that need approval before they change. */
    public const CONTACT_FIELDS = [
        'email' => 'Email',
        'phone' => 'Phone',
        'barangay_id' => 'Barangay',
        'sitio_zone_id' => 'Sitio / Zone',
    ];

    // ── Senior ─────────────────────────────────────────────────────

    public function uploadRequestedDocument(Request $request, int $id)
    {
        $seniorId = (int) session('senior_id');
        $application = DB::table('service_applications')->where('id', $id)->where('senior_id', $seniorId)->first();
        abort_if(!$application, 404);
        if (!\App\Services\ServiceApplicationSubmission::isWaitingForFiles($application)) {
            return back()->with('error', __('There is no pending document request for this application.'));
        }

        \App\Services\ServiceApplicationSubmission::addRequestedFiles($request, $application);
        $oscaOffice = \App\Services\ApplicationRouting::isOscaOffice($application->service_slug);
        $incentive = \App\Services\SeniorIncentives::isIncentive($application->service_slug);

        return back()->with('success', $oscaOffice || $incentive
            ? __('Your document was sent. The OSCA Office will review it.')
            : __('Your document was sent. Federation will review it.'));
    }

    /** The senior rates a claimed application once (1 to 5 stars, optional comment). */
    public function sendFeedback(Request $request, int $id)
    {
        $seniorId = (int) session('senior_id');
        $application = DB::table('service_applications')->where('id', $id)->where('senior_id', $seniorId)->first();
        abort_if(!$application, 404);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:' . \App\Services\ServiceFeedback::COMMENT_MAX],
        ], [
            'rating.required' => __('Choose from 1 to 5 stars.'),
        ]);

        if (!\App\Services\ServiceFeedback::save($application, (int) $data['rating'], $data['comment'] ?? null)) {
            return redirect()->to(route('senior.services') . '#application-' . $id)->with('error', __('Feedback can be given once, after the application is claimed.'));
        }

        return redirect()->to(route('senior.services') . '#application-' . $id)->with('success', __('Thank you for your feedback.'));
    }

    /** Called from the profile form: contact fields become a request; returns what changed. */
    public static function queueContactChanges(int $seniorId, array $requested): array
    {
        if (!Schema::hasTable('senior_profile_change_requests')) {
            return [];
        }

        $current = DB::table('seniors')->where('id', $seniorId)->first(array_keys(self::CONTACT_FIELDS));
        $changes = [];
        foreach (array_keys(self::CONTACT_FIELDS) as $field) {
            $old = $current->{$field} ?? null;
            $new = $requested[$field] ?? null;
            if ((string) $old !== (string) $new) {
                $changes[$field] = ['from' => $old, 'to' => $new];
            }
        }
        if (!$changes) {
            return [];
        }

        $pending = DB::table('senior_profile_change_requests')->where('senior_id', $seniorId)->where('status', 'pending')->first();
        if ($pending) {
            DB::table('senior_profile_change_requests')->where('id', $pending->id)->update(['changes' => json_encode($changes), 'updated_at' => now()]);
        } else {
            DB::table('senior_profile_change_requests')->insert([
                'senior_id' => $seniorId,
                'changes' => json_encode($changes),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $senior = DB::table('seniors')->where('id', $seniorId)->first(['first_name', 'last_name']);
            Notification::notifyAdminsForRole(
                'encoder',
                'profile_change_request',
                'Contact details change to approve',
                ($senior ? "{$senior->last_name}, {$senior->first_name}" : 'A senior') . ' asked to update: ' . implode(', ', array_map(fn ($f) => self::CONTACT_FIELDS[$f], array_keys($changes))) . '.',
                route('admin.encoder.profile_changes')
            );
        }

        return $changes;
    }

    // ── Encoder ────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $status = in_array($request->input('status'), ['pending', 'approved', 'rejected'], true) ? $request->input('status') : 'pending';
        $requests = DB::table('senior_profile_change_requests as r')
            ->join('seniors', 'r.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('r.status', $status)
            ->orderByDesc('r.updated_at')
            ->select('r.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay_name')
            ->paginate(20)
            ->withQueryString();

        $barangays = DB::table('barangays')->pluck('name', 'id');
        $sitios = Schema::hasTable('sitio_zones') ? DB::table('sitio_zones')->pluck('name', 'id') : collect();
        $requests->getCollection()->transform(function ($row) use ($barangays, $sitios) {
            $row->changes = collect(json_decode($row->changes, true) ?: [])->map(function ($change, $field) use ($barangays, $sitios) {
                $label = fn ($value) => match ($field) {
                    'barangay_id' => $barangays[$value] ?? '—',
                    'sitio_zone_id' => $sitios[$value] ?? '—',
                    default => $value ?: '—',
                };

                return ['label' => self::CONTACT_FIELDS[$field] ?? $field, 'from' => $label($change['from'] ?? null), 'to' => $label($change['to'] ?? null)];
            })->all();

            return $row;
        });

        $counts = DB::table('senior_profile_change_requests')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return view('admin.encoder.profile_changes', compact('requests', 'status', 'counts'));
    }

    public function approve(int $id)
    {
        $result = DB::transaction(function () use ($id) {
            $change = DB::table('senior_profile_change_requests')->where('id', $id)->lockForUpdate()->first();
            if (!$change || $change->status !== 'pending') {
                return 'not_pending';
            }

            $updates = collect(json_decode($change->changes, true) ?: [])
                ->only(array_keys(self::CONTACT_FIELDS))
                ->map(fn ($value) => $value['to'] ?? null)
                ->all();
            if (isset($updates['email']) && $updates['email']
                && DB::table('seniors')->where('email', $updates['email'])->where('id', '!=', $change->senior_id)->exists()) {
                return 'email_taken';
            }

            DB::table('seniors')->where('id', $change->senior_id)->update($updates + ['updated_at' => now()]);
            DB::table('senior_profile_change_requests')->where('id', $id)->update([
                'status' => 'approved',
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
            Notification::notifySenior((int) $change->senior_id, 'profile_change_approved', 'Na-update ang iyong contact details', 'Inaprubahan ng OSCA ang hiniling mong pagbabago sa iyong contact details.');
            $this->announceAddressChange((int) $change->senior_id, json_decode($change->changes, true) ?: []);

            return 'ok';
        });

        return match ($result) {
            'ok' => back()->with('success', 'Change approved and the senior record was updated.'),
            'email_taken' => back()->with('error', 'Another senior already uses that email address. Reject the request with a note.'),
            default => back()->with('error', 'This request is no longer pending.'),
        };
    }

    /**
     * Keeps the Barangays in the loop when an approved change moves a senior:
     * a new barangay tells the old one, the new one and Federation; a new sitio tells the senior's Barangay.
     */
    private function announceAddressChange(int $seniorId, array $changes): void
    {
        $fromBarangay = (int) ($changes['barangay_id']['from'] ?? 0);
        $toBarangay = (int) ($changes['barangay_id']['to'] ?? 0);
        $sitioChanged = array_key_exists('sitio_zone_id', $changes)
            && (int) ($changes['sitio_zone_id']['from'] ?? 0) !== (int) ($changes['sitio_zone_id']['to'] ?? 0);
        $barangayChanged = $toBarangay > 0 && $fromBarangay !== $toBarangay;
        if (!$barangayChanged && !$sitioChanged) {
            return;
        }

        $senior = DB::table('seniors')->where('id', $seniorId)->first(['first_name', 'last_name', 'barangay_id', 'sitio_zone_id']);
        if (!$senior) {
            return;
        }
        $name = trim($senior->first_name . ' ' . $senior->last_name);
        $barangayName = fn (int $id) => $id ? (DB::table('barangays')->where('id', $id)->value('name') ?? 'another barangay') : 'no barangay';
        $sitioName = fn ($id) => $id ? (DB::table('sitio_zones')->where('id', $id)->value('name') ?? '') : '';

        if ($barangayChanged) {
            $from = $barangayName($fromBarangay);
            $to = $barangayName($toBarangay);
            $sitio = $sitioName($senior->sitio_zone_id);
            if ($fromBarangay) {
                Notification::notifyBarangayAdmins($fromBarangay, 'senior_moved_out', 'Senior moved to another barangay',
                    "{$name} moved from {$from} to {$to}. The OSCA Encoder approved the change, so the senior is no longer on your list.",
                    route('barangay.seniors'));
            }
            Notification::notifyBarangayAdmins($toBarangay, 'senior_moved_in', 'New senior in your barangay',
                "{$name} moved to {$to}" . ($sitio ? " ({$sitio})" : '') . " from {$from}. The OSCA Encoder approved the change.",
                route('barangay.seniors'));
            Notification::notifyAdminsForRole('federation_president', 'senior_moved_barangay', 'Senior moved to another barangay',
                "{$name} moved from {$from} to {$to} (approved by the Encoder from the senior's own request).");

            return;
        }

        $sitioFrom = $sitioName($changes['sitio_zone_id']['from'] ?? null) ?: 'none';
        $sitioTo = $sitioName($changes['sitio_zone_id']['to'] ?? null) ?: 'none';
        Notification::notifyBarangayAdmins((int) $senior->barangay_id, 'senior_sitio_changed', 'Senior changed sitio / zone',
            "{$name} changed sitio / zone from {$sitioFrom} to {$sitioTo}. The OSCA Encoder approved the change.",
            route('barangay.seniors'));
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validate(['review_notes' => 'required|string|max:500'], ['review_notes.required' => 'Enter the reason.']);
        $change = DB::table('senior_profile_change_requests')->where('id', $id)->where('status', 'pending')->first();
        if (!$change) {
            return back()->with('error', 'This request is no longer pending.');
        }

        DB::table('senior_profile_change_requests')->where('id', $id)->update([
            'status' => 'rejected',
            'reviewed_by' => session('admin_id'),
            'reviewed_at' => now(),
            'review_notes' => $data['review_notes'],
            'updated_at' => now(),
        ]);
        Notification::notifySenior((int) $change->senior_id, 'profile_change_rejected', 'Hindi na-update ang iyong contact details', 'Dahilan: ' . $data['review_notes']);

        return back()->with('success', 'Change request rejected. The senior will be notified.');
    }

    // ── Federation ─────────────────────────────────────────────────

    public function requestDocument(Request $request, int $id)
    {
        $data = $request->validate(['document_request' => 'required|string|max:500'], ['document_request.required' => 'Describe the document the senior needs to upload.']);
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        // Only the role that handles the application asks for documents (OSCA Office services: the Encoder).
        abort_unless(
            \App\Services\ApplicationRouting::isOscaOffice($application->service_slug) === (session('role') === 'encoder'),
            403,
            'This application is handled by another office.'
        );
        if (in_array($application->step_status, ['Claimed', 'Rejected'], true)) {
            return back()->with('error', 'This application is already closed.');
        }

        DB::table('service_applications')->where('id', $id)->update([
            'document_request' => $data['document_request'],
            'document_requested_at' => now(),
            'document_request_fulfilled_at' => null,
            'updated_at' => now(),
        ]);
        Notification::notifySenior(
            (int) $application->senior_id,
            'document_requested',
            "May kailangang dokumento: {$application->service_name}",
            'Kailangan ng karagdagang dokumento: ' . $data['document_request'] . '. I-upload ito sa My Applications.',
            route('senior.my_applications')
        );
        app(AuditLogService::class)->log('requested_document', 'service_application', $id, $application->service_name, 'Asked the senior for: ' . $data['document_request']);

        return back()->with('success', 'Document requested. The senior can upload it from My Applications.');
    }

    /** The office ticks the documents the senior has handed in (OSCA Office services: the Encoder). */
    public function saveChecklist(Request $request, int $id)
    {
        $application = $this->handledApplication($id);
        $result = \App\Services\ApplicationChecklist::save($application, (array) $request->input('received', []));
        if ($result['received']) {
            app(AuditLogService::class)->log('application_documents_received', 'service_application', $id, $application->service_name,
                'Received at the office: ' . implode(', ', $result['received']));
        }

        return redirect()->to(url()->previous() . '#documents-checklist')->with('success', $result['pending']
            ? "Saved. {$result['pending']} document(s) still to be handed in."
            : 'Saved. All needed documents are received.');
    }

    /** Reminds the senior of the documents the office has not received yet. */
    public function remindDocuments(int $id)
    {
        $application = $this->handledApplication($id);
        $back = redirect()->to(url()->previous() . '#documents-checklist');
        if (in_array($application->step_status, ['Claimed', 'Rejected'], true)) {
            return $back->with('error', 'This application is already closed.');
        }
        if (\App\Services\ApplicationChecklist::remindedRecently($application)) {
            return $back->with('warning', 'A reminder was already sent today. Try again tomorrow.');
        }
        $missing = \App\Services\ApplicationChecklist::remind($application);
        if (!$missing) {
            return $back->with('warning', 'Nothing is missing, so no reminder was sent.');
        }
        app(AuditLogService::class)->log('application_documents_reminded', 'service_application', $id, $application->service_name,
            'Reminded the senior of: ' . implode(', ', $missing));

        return $back->with('success', 'Reminder sent to the senior (portal and SMS): ' . implode(', ', $missing) . '.');
    }

    /** Only the role that handles the application (OSCA Office services: the Encoder; the rest: the Federation). */
    private function handledApplication(int $id): object
    {
        abort_unless(\App\Services\ApplicationChecklist::ready(), 404);
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        abort_unless(
            \App\Services\ApplicationRouting::isOscaOffice($application->service_slug) === (session('role') === 'encoder'),
            403,
            'This application is handled by another office.'
        );

        return $application;
    }
}
