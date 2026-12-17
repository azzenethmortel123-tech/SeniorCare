<?php

namespace App\Http\Controllers;

use App\Services\RequirementDocuments;
use App\Services\SeniorFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Every document in a senior's record (registration ID photos, valid ID front and back, documents
 * the senior saved in My Documents), on the same printable A4 pages as application requirements:
 * each one centered on its own page, then resized, turned, noted and printed by the admin.
 * Head, Encoder and Federation see all seniors; a Barangay only its own; Staff only when allowed.
 */
class SeniorDocumentController extends Controller
{
    public function show(\Illuminate\Http\Request $request, int $id)
    {
        $senior = $this->senior($id);
        $rows = $this->rows($senior->id);

        // The admin picks which documents to work on; a card's front and back come together.
        $documentGroups = [];
        foreach ($rows as $row) {
            $base = trim(preg_replace('/\s*\(back\)\s*$/i', '', (string) $row->doc_type)) ?: 'Document';
            $documentGroups[$base] ??= ['label' => $base, 'ids' => [], 'sides' => 0, 'uploaded' => null];
            $documentGroups[$base]['ids'][] = (int) $row->id;
            $documentGroups[$base]['sides']++;
            $documentGroups[$base]['uploaded'] ??= $row->uploaded_at ?? null;
        }
        $documentGroups = array_values($documentGroups);
        $picked = collect((array) $request->query('docs', []))
            ->flatMap(fn ($value) => explode('-', (string) $value))
            ->map(fn ($value) => (int) $value)
            ->filter()
            ->unique()
            ->all();
        if ($request->boolean('all')) {
            $picked = $rows->pluck('id')->map(fn ($value) => (int) $value)->all();
        }

        $documents = [];
        foreach ($rows as $row) {
            if (!in_array((int) $row->id, $picked, true)) {
                continue;
            }
            $documents[] = [
                'url' => route('admin.seniors.documents.file', ['id' => $senior->id, 'document' => $row->id]),
                'key' => 'd' . $row->id,
                // A valid ID shows the number and expiry read from it, for the office to compare with the original.
                'label' => (string) $row->doc_type
                    . (!empty($row->id_number) ? ' · ID No. ' . $row->id_number : '')
                    . (!empty($row->id_expiry) ? ' · Expires ' . \Carbon\Carbon::parse($row->id_expiry)->format('M d, Y') : ''),
                'name' => basename((string) $row->file_path),
                'pdf' => str_ends_with(strtolower((string) $row->file_path), '.pdf'),
            ];
        }

        // Same page as the application documents; it reads these fields.
        $application = (object) [
            'first_name' => $senior->first_name,
            'middle_name' => $senior->middle_name,
            'last_name' => $senior->last_name,
            'osca_id_no' => $senior->osca_id_no,
            'barangay_name' => $senior->barangay_name,
            'service_name' => 'Senior documents',
            'step_status' => $senior->status,
            'status' => $senior->status,
        ];
        $requirements = [];
        $originals = [];
        $pageTitle = 'Senior documents';
        $backUrl = url()->previous() !== url()->current() ? url()->previous() : $this->homeFor(session('role'), $senior->id);
        // Opened from the profile pop-up: going back reopens the pop-up on the masterlist.
        if (str_contains($backUrl, '/admin/seniors/' . $senior->id . '/profile')) {
            $backUrl = \App\Services\SeniorProfileData::masterlistUrl(session('role'), (int) $senior->id);
        }

        $savedLayout = \App\Services\DocumentPrintLayouts::get('senior', (int) $senior->id);
        $layoutSaveUrl = \App\Services\DocumentPrintLayouts::ready() ? route('admin.seniors.documents.layout', $senior->id) : null;

        $pickerUrl = route('admin.seniors.documents', $senior->id);

        return view('admin.applications.documents', compact('application', 'documents', 'requirements', 'originals', 'backUrl', 'pageTitle', 'savedLayout', 'layoutSaveUrl', 'documentGroups', 'picked', 'pickerUrl'));
    }

    /** Saves how this senior's documents page is arranged, for the next time it is opened. */
    public function saveLayout(\Illuminate\Http\Request $request, int $id)
    {
        $senior = $this->senior($id);
        $error = \App\Services\DocumentPrintLayouts::save('senior', (int) $senior->id, (string) $request->input('layout', ''));

        return $error
            ? response()->json(['message' => $error], 422)
            : response()->json(['saved_at' => now()->format('M j, Y g:i A')]);
    }

    public function file(int $id, int $document)
    {
        $senior = $this->senior($id);
        $row = $this->rows($senior->id)->firstWhere('id', $document);
        abort_unless($row, 404);
        $disk = SeniorFiles::diskFor($row->file_path);
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($row->file_path, basename($row->file_path), [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** A card ID's front and back together on one page, to view or print. */
    public function pair(int $id, int $document)
    {
        $senior = $this->senior($id);
        $pairs = RequirementDocuments::pairSides($this->rows($senior->id)->sortBy('id'));
        $item = $pairs->first(fn ($row) => (int) $row->id === $document || (int) ($row->back->id ?? 0) === $document);
        abort_unless($item, 404);
        $sides = array_values(array_filter([
            ['label' => 'Front', 'row' => $item],
            $item->back ? ['label' => 'Back', 'row' => $item->back] : null,
        ]));
        $title = (string) ($item->doc_type ?: 'Document');

        return view('admin.seniors.document_pair', compact('senior', 'item', 'sides', 'title'));
    }

    /** Front first, then its back, so a card's two sides sit on pages next to each other. */
    private function rows(int $seniorId)
    {
        if (!Schema::hasTable('senior_documents')) {
            return collect();
        }
        $rows = DB::table('senior_documents')->where('senior_id', $seniorId)->orderBy('id')->get()
            ->filter(fn ($row) => filled($row->file_path) && SeniorFiles::diskFor($row->file_path));

        $fronts = $rows->reject(fn ($row) => RequirementDocuments::isBack((string) $row->doc_type));
        $backs = $rows->filter(fn ($row) => RequirementDocuments::isBack((string) $row->doc_type));
        $ordered = collect();
        foreach ($fronts as $front) {
            $ordered->push($front);
            $back = $backs->first(fn ($row) => $row->doc_type === $front->doc_type . RequirementDocuments::BACK_SUFFIX && $row->id > $front->id);
            if ($back) {
                $ordered->push($back);
                $backs = $backs->reject(fn ($row) => $row->id === $back->id);
            }
        }

        return $ordered->concat($backs)->values();
    }

    private function senior(int $id): object
    {
        $senior = DB::table('seniors')->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.id', $id)
            ->first(['seniors.id', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no',
                'seniors.status', 'seniors.barangay_id', 'barangays.name as barangay_name']);
        abort_if(!$senior, 404);

        $role = session('role');
        if ($role === 'barangay_admin') {
            $barangayId = session('barangay_id') ?: DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
            abort_unless((int) $barangayId === (int) $senior->barangay_id, 403);
        }

        return $senior;
    }

    private function homeFor(?string $role, int $seniorId): string
    {
        return match ($role) {
            'barangay_admin' => route('barangay.seniors.show', $seniorId),
            'encoder' => route('admin.encoder.senior_management.show', $seniorId),
            default => route('admin.seniors.show', $seniorId),
        };
    }
}
