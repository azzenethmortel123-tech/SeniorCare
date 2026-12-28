<?php

namespace App\Http\Controllers;

use App\Services\DocumentFlags;
use App\Services\RequirementDocuments;
use App\Services\SeniorFiles;
use App\Services\SeniorIncentives;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The uploaded requirements of one application, laid out on printable pages.
 * Each ID or document starts centered on its own page; the admin can resize, turn, move,
 * add notes and then print. Open to the admins who handle applications; a Barangay only
 * sees the seniors of its own barangay.
 */
class ApplicationDocumentController extends Controller
{
    public function show(int $id)
    {
        $application = $this->application($id);
        $files = RequirementDocuments::filesOf($application->requirement_file_path, $application->requirement_file_name);
        $service = SeniorIncentives::service($application->service_slug) ?? \App\Services\ServiceCatalog::find($application->service_slug) ?? [];
        $requirements = $service['requirements'] ?? [];
        $originals = RequirementDocuments::originalsToFollowUp($requirements, $service['requirement_rows'] ?? null);
        // Required originals handed in at the office, with the date each was received (followed up until then).
        $officeOriginals = self::officeOriginals($application);

        $documents = [];
        $flags = DocumentFlags::of($application);
        foreach ($files as $index => $file) {
            $documents[] = [
                'url' => route('admin.applications.documents.file', ['id' => $application->id, 'index' => $index]),
                'key' => 'f' . $index . ':' . $file['name'],
                'label' => $file['label'],
                'name' => $file['name'],
                'pdf' => str_ends_with(strtolower($file['path']), '.pdf'),
            ];
        }
        // Each file with what the upload check was unsure of and the admin's own flag.
        $flagRows = DocumentFlags::ready() ? array_map(fn ($file, $index) => [
            'index' => $index,
            'name' => $file['name'],
            'auto' => array_values(array_filter(array_map(fn ($code) => DocumentFlags::AUTO[$code] ?? null, $flags[(string) $index]['auto'] ?? []))),
            'admin' => $flags[(string) $index]['admin'] ?? null,
        ], $files, array_keys($files)) : [];

        $backUrl = url()->previous() !== url()->current() ? url()->previous() : $this->homeFor(session('role'));

        $savedLayout = \App\Services\DocumentPrintLayouts::get('application', (int) $application->id);
        $layoutSaveUrl = \App\Services\DocumentPrintLayouts::ready() ? route('admin.applications.documents.layout', $application->id) : null;

        return view('admin.applications.documents', compact('application', 'documents', 'requirements', 'originals', 'officeOriginals', 'backUrl', 'flagRows', 'savedLayout', 'layoutSaveUrl'));
    }

    /** Saves how the documents page is arranged (sizes, order, copies, notes) for the next time it is opened. */
    public function saveLayout(\Illuminate\Http\Request $request, int $id)
    {
        $application = $this->application($id);
        $error = \App\Services\DocumentPrintLayouts::save('application', (int) $application->id, (string) $request->input('layout', ''));

        return $error
            ? response()->json(['message' => $error], 422)
            : response()->json(['saved_at' => now()->format('M j, Y g:i A')]);
    }

    /** @return array<int, array{label: string, received_at: ?string, received_by: ?int}> */
    public static function officeOriginals(object $application): array
    {
        $list = json_decode((string) ($application->original_documents ?? ''), true);

        // Papers the Head marked "original" (older records list only those); the rest of the checklist is not asked as an original.
        return is_array($list) ? array_values(array_filter($list, fn ($row) => is_array($row) && isset($row['label']) && ($row['original'] ?? true))) : [];
    }

    /** The office ticks the originals it has received; the rest stay on the follow-up list. */
    public function receiveOriginals(\Illuminate\Http\Request $request, int $id)
    {
        $application = $this->application($id);
        $received = array_map('strval', (array) $request->input('received', []));

        $list = array_map(function ($row) use ($received) {
            $isReceived = in_array($row['label'], $received, true);
            return [
                'label' => $row['label'],
                'received_at' => $isReceived ? ($row['received_at'] ?: now()->toDateTimeString()) : null,
                'received_by' => $isReceived ? ($row['received_by'] ?? session('admin_id')) : null,
            ] + array_intersect_key($row, ['needed' => 1, 'original' => 1]);
        }, self::officeOriginals($application));
        $pending = count(array_filter($list, fn ($row) => $row['received_at'] === null));
        // The rest of the checklist (ticked on the application page) is kept as it is.
        $others = array_values(array_filter(json_decode((string) ($application->original_documents ?? ''), true) ?: [],
            fn ($row) => is_array($row) && isset($row['label']) && !($row['original'] ?? true)));
        $newlyReceived = array_values(array_diff(
            array_column(array_filter($list, fn ($row) => $row['received_at'] !== null), 'label'),
            array_column(array_filter(self::officeOriginals($application), fn ($row) => !empty($row['received_at'])), 'label')
        ));

        DB::table('service_applications')->where('id', $application->id)->update([
            'original_documents' => json_encode(array_merge($list, $others)),
            'originals_pending' => $pending,
            'updated_at' => now(),
        ]);
        if ($newlyReceived && \Illuminate\Support\Facades\Schema::hasTable('service_application_status_logs')) {
            DB::table('service_application_status_logs')->insert([
                'application_id' => $application->id,
                'from_step_status' => $application->step_status,
                'to_step_status' => $application->step_status,
                'changed_by' => session('admin_id'),
                'note' => 'Original received at the office: ' . implode(', ', $newlyReceived),
                'created_at' => now(),
            ]);
        }

        return back()->with('success', $pending
            ? "Saved. {$pending} original(s) still to be handed in."
            : 'All originals have been received.');
    }

    /** An admin flags a file (suspicious, wrong ID, not an ID, unclear) or clears the flag. */
    public function flag(\Illuminate\Http\Request $request, int $id, int $index)
    {
        $application = $this->application($id);
        abort_unless(DocumentFlags::ready(), 409);
        $files = RequirementDocuments::filesOf($application->requirement_file_path, $application->requirement_file_name);
        abort_unless(isset($files[$index]), 404);
        $data = $request->validate([
            'reason' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(DocumentFlags::REASONS))],
            'note' => 'nullable|string|max:300',
        ]);
        $reason = $request->boolean('clear') ? null : ($data['reason'] ?? null);
        if (!$request->boolean('clear') && !$reason) {
            return back()->withErrors(['reason' => 'Choose why the file is flagged.']);
        }
        DocumentFlags::setAdminFlag($application, $index, $reason, $data['note'] ?? null);

        if (\Illuminate\Support\Facades\Schema::hasTable('service_application_status_logs')) {
            DB::table('service_application_status_logs')->insert([
                'application_id' => $application->id,
                'from_step_status' => $application->step_status,
                'to_step_status' => $application->step_status,
                'changed_by' => session('admin_id'),
                'note' => $reason
                    ? 'File flagged (' . DocumentFlags::REASONS[$reason] . '): ' . $files[$index]['name'] . (!empty($data['note']) ? ' · ' . $data['note'] : '')
                    : 'Flag removed: ' . $files[$index]['name'],
                'created_at' => now(),
            ]);
        }

        return back()->with('success', $reason ? 'The file is flagged.' : 'The flag is removed.');
    }

    public function file(int $id, int $index)
    {
        $application = $this->application($id);
        $files = RequirementDocuments::filesOf($application->requirement_file_path, $application->requirement_file_name);
        abort_unless(isset($files[$index]), 404);

        $path = $files[$index]['path'];
        $disk = SeniorFiles::diskFor($path);
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($path, basename($path), [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function application(int $id): object
    {
        $application = DB::table('service_applications')
            ->join('seniors', 'service_applications.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('service_applications.id', $id)
            ->first([
                'service_applications.*',
                'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no',
                'seniors.birthdate', 'seniors.barangay_id', 'barangays.name as barangay_name',
            ]);
        abort_if(!$application, 404);

        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
            abort_unless((int) $barangayId === (int) $application->barangay_id, 403);
        }

        return $application;
    }

    private function homeFor(?string $role): string
    {
        return match ($role) {
            'barangay_admin' => route('barangay.applications'),
            'federation_president' => route('admin.federation.service_applications.index'),
            'encoder' => route('admin.encoder.service_applications.index'),
            default => route('admin.reports.incentives'),
        };
    }
}
