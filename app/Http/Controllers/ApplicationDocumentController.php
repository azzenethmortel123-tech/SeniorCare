<?php

namespace App\Http\Controllers;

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
        $originals = RequirementDocuments::originalsToFollowUp($requirements);

        $documents = [];
        foreach ($files as $index => $file) {
            $documents[] = [
                'url' => route('admin.applications.documents.file', ['id' => $application->id, 'index' => $index]),
                'label' => $file['label'],
                'name' => $file['name'],
                'pdf' => str_ends_with(strtolower($file['path']), '.pdf'),
            ];
        }

        $backUrl = url()->previous() !== url()->current() ? url()->previous() : $this->homeFor(session('role'));

        return view('admin.applications.documents', compact('application', 'documents', 'requirements', 'originals', 'backUrl'));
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
            default => route('admin.reports.incentives'),
        };
    }
}
