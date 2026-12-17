<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Forms Library: every printable form in one place for the admins — the forms the System Admin uploads
 * (e.g. the Senior Registration Form) and the downloadable forms of the services. PDFs and pictures open
 * in the browser so they can be printed right away; Word files are downloaded.
 * The System Admin uploads, replaces, hides and removes the uploaded forms.
 */
class FormsLibraryController extends Controller
{
    public const DISK = 'local';
    public const FOLDER = 'printable-forms';

    public const CATEGORIES = [
        'registration' => 'Registration',
        'transfer_in' => 'Transfer-in (from another town)',
        'transfer_out' => 'Transfer-out (to another town)',
        'services' => 'Services',
        'other' => 'Other',
    ];

    /** Printed together with the registration form, so seniors may open them without signing in. */
    public const PUBLIC_CATEGORIES = ['registration', 'transfer_in'];

    /** Roles that open the Forms Library. */
    public const ROLES = ['head_admin', 'encoder', 'barangay_admin', 'federation_president', 'system_admin'];

    public static function ready(): bool
    {
        return Schema::hasTable('printable_forms');
    }

    /** Uploaded forms (active ones unless $all), newest first within each category. */
    public static function uploaded(bool $all = false, ?string $category = null)
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('printable_forms')
            ->when(!$all, fn ($q) => $q->where('is_active', true))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('category')->orderBy('title')
            ->get();
    }

    /** The Senior Registration Form(s) seniors can download from the registration page. */
    public static function registrationForms()
    {
        return self::uploaded(false, 'registration');
    }

    /** Active forms of one category (e.g. transfer_in, transfer_out), for the print buttons where the work happens. */
    public static function formsFor(string $category)
    {
        return self::uploaded(false, $category);
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $match = fn (string ...$texts) => $search === '' || collect($texts)->contains(fn ($text) => mb_stripos($text, $search) !== false);

        $forms = collect();
        foreach (self::uploaded() as $row) {
            if ($match($row->title, (string) $row->description, $row->file_name)) {
                $forms->push((object) [
                    'title' => $row->title,
                    'group' => self::CATEGORIES[$row->category] ?? 'Other',
                    'note' => $row->description,
                    'file_name' => $row->file_name,
                    'open' => route('forms.file', $row->id),
                    'download' => route('forms.file', ['id' => $row->id, 'download' => 1]),
                    'printable' => self::printable($row->file_name),
                ]);
            }
        }
        if (Schema::hasTable('osca_services') && Schema::hasColumn('osca_services', 'form_path')) {
            $services = DB::table('osca_services')->whereNotNull('form_path')->where('form_path', '!=', '')->orderBy('title')->get();
            foreach ($services as $service) {
                $fileName = $service->form_name ?: basename($service->form_path);
                if ($match($service->title, $fileName)) {
                    $forms->push((object) [
                        'title' => $service->title,
                        'group' => 'Service forms',
                        'note' => $service->status === 'Active' ? 'Form of the service' : 'Form of a closed service',
                        'file_name' => $fileName,
                        'open' => route('services.form', ['id' => $service->id, 'inline' => 1]),
                        'download' => route('services.form', $service->id),
                        'printable' => self::printable($fileName),
                    ]);
                }
            }
        }

        return view('admin.forms.library', [
            'groups' => $forms->groupBy('group'),
            'search' => $search,
            'home' => self::homeRoute(),
            'canManage' => session('role') === 'system_admin',
        ]);
    }

    /** Opens (or downloads) an uploaded form. Registration and transfer-in forms are public; the others need an admin. */
    public function file(Request $request, int $id)
    {
        abort_unless(self::ready(), 404);
        $form = DB::table('printable_forms')->where('id', $id)->first();
        abort_unless($form && Storage::disk(self::DISK)->exists($form->file_path), 404);
        $isAdmin = in_array(session('role'), self::ROLES, true);
        abort_unless($isAdmin || (in_array($form->category, self::PUBLIC_CATEGORIES, true) && $form->is_active), 403);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        if ($request->boolean('download') || !self::printable($form->file_name)) {
            return Storage::disk(self::DISK)->download($form->file_path, $form->file_name, $headers);
        }

        return Storage::disk(self::DISK)->response($form->file_path, $form->file_name, $headers);
    }

    // ------------------------------------------------------------ System Admin

    public function manage()
    {
        return view('admin.system.forms', [
            'forms' => self::uploaded(true),
            'ready' => self::ready(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(self::ready(), 409, 'Run the printable forms SQL first.');
        $data = $this->validated($request, true);
        $file = $request->file('file');
        $id = DB::table('printable_forms')->insertGetId([
            'title' => trim($data['title']),
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'file_path' => $file->store(self::FOLDER, self::DISK),
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 150),
            'file_size' => (int) $file->getSize(),
            'is_active' => true,
            'uploaded_by' => session('admin_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        app(AuditLogService::class)->log('printable_form_uploaded', 'printable_form', $id, trim($data['title']), 'Uploaded a printable form.');

        return redirect()->route('admin.system.forms')->with('success', 'Form uploaded. It is now in the Forms Library of the admins.');
    }

    public function update(Request $request, int $id)
    {
        abort_unless(self::ready(), 409);
        $form = DB::table('printable_forms')->where('id', $id)->first();
        abort_if(!$form, 404);
        $data = $this->validated($request, false);
        $row = [
            'title' => trim($data['title']),
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ];
        // A new version of the file replaces the old one.
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $row += [
                'file_path' => $file->store(self::FOLDER, self::DISK),
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 150),
                'file_size' => (int) $file->getSize(),
            ];
            Storage::disk(self::DISK)->delete($form->file_path);
        }
        DB::table('printable_forms')->where('id', $id)->update($row);
        app(AuditLogService::class)->log('printable_form_updated', 'printable_form', $id, $row['title'], $request->hasFile('file') ? 'Replaced the file.' : 'Updated the details.');

        return redirect()->route('admin.system.forms')->with('success', 'Form saved.');
    }

    public function destroy(int $id)
    {
        abort_unless(self::ready(), 409);
        $form = DB::table('printable_forms')->where('id', $id)->first();
        abort_if(!$form, 404);
        Storage::disk(self::DISK)->delete($form->file_path);
        DB::table('printable_forms')->where('id', $id)->delete();
        app(AuditLogService::class)->log('printable_form_deleted', 'printable_form', $id, $form->title, 'Removed a printable form.');

        return redirect()->route('admin.system.forms')->with('success', "Form \"{$form->title}\" removed.");
    }

    private function validated(Request $request, bool $fileRequired): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:500'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ], [
            'file.required' => 'Choose the file of the form.',
            'file.mimes' => 'The form must be a PDF, Word file or picture.',
            'file.max' => 'The form can be up to 10 MB.',
        ]);
    }

    /** PDFs and pictures open in the browser for printing; Word files are downloaded. */
    public static function printable(string $fileName): bool
    {
        return in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true);
    }

    /** Back link to the admin's own dashboard. */
    public static function homeRoute(): string
    {
        $name = match (session('role')) {
            'head_admin' => 'admin.head.dashboard',
            'encoder' => 'admin.encoder.dashboard',
            'barangay_admin' => 'barangay.dashboard',
            'federation_president' => 'admin.federation.dashboard',
            'system_admin' => 'admin.system.dashboard',
            default => null,
        };

        return $name && \Illuminate\Support\Facades\Route::has($name) ? route($name) : url('/');
    }
}
