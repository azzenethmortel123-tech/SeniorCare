<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormsLibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Storage::fake('local');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->string('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        // The library opens inside each admin's own layout, which has the notification bell.
        Schema::create('notifications', function ($t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        (require database_path('migrations/2026_12_06_000001_create_printable_forms_table.php'))->up();
        $this->seedServiceSetup();
    }

    private function as(string $role)
    {
        return $this->withoutMiddleware()->withSession(['role' => $role, 'admin_id' => 1]);
    }

    public function test_system_admin_uploads_forms_and_admins_find_them_in_the_library(): void
    {
        $this->as('system_admin')->post(route('admin.system.forms.store'), [
            'title' => 'Senior Registration Form', 'category' => 'registration',
            'file' => UploadedFile::fake()->create('registration.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.system.forms'));
        $this->as('system_admin')->post(route('admin.system.forms.store'), [
            'title' => 'Burial Checklist', 'category' => 'other',
            'file' => UploadedFile::fake()->create('checklist.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);
        $registration = DB::table('printable_forms')->where('category', 'registration')->first();
        Storage::disk('local')->assertExists($registration->file_path);

        // A service form shows up too.
        DB::table('osca_services')->where('slug', 'id_replacement')->update(['form_path' => 'service-forms/id.pdf', 'form_name' => 'ID Replacement Form.pdf']);
        Storage::disk('local')->put('service-forms/id.pdf', 'pdf');

        $page = $this->as('encoder')->get(route('admin.forms.library'))->assertOk();
        $page->assertSee('Senior Registration Form')->assertSee('Burial Checklist')->assertSee('ID Replacement')
            ->assertSee(route('forms.file', $registration->id), false)
            ->assertSee(route('services.form', ['id' => DB::table('osca_services')->where('slug', 'id_replacement')->value('id'), 'inline' => 1]), false);
        $this->as('encoder')->get(route('admin.forms.library', ['q' => 'burial']))->assertSee('Burial Checklist')->assertDontSee('Senior Registration Form');

        // PDFs open in the browser for printing; Word files are downloaded.
        $this->as('barangay_admin')->get(route('forms.file', $registration->id))->assertOk()->assertHeader('content-disposition', 'inline; filename=registration.pdf');
        $word = DB::table('printable_forms')->where('category', 'other')->value('id');
        $this->as('barangay_admin')->get(route('forms.file', $word))->assertDownload('checklist.docx');
    }

    public function test_seniors_print_the_registration_form_but_not_the_others(): void
    {
        Storage::disk('local')->put('printable-forms/reg.pdf', 'pdf');
        Storage::disk('local')->put('printable-forms/inner.pdf', 'pdf');
        $reg = DB::table('printable_forms')->insertGetId(['title' => 'Senior Registration Form', 'category' => 'registration', 'file_path' => 'printable-forms/reg.pdf', 'file_name' => 'reg.pdf', 'is_active' => 1]);
        $inner = DB::table('printable_forms')->insertGetId(['title' => 'Office Checklist', 'category' => 'other', 'file_path' => 'printable-forms/inner.pdf', 'file_name' => 'inner.pdf', 'is_active' => 1]);

        $this->withoutMiddleware()->get(route('senior.register'))->assertOk()->assertSee(route('senior.register.printed', [], false), false);
        $this->withoutMiddleware()->get(route('senior.register.printed'))->assertOk()->assertSee('Senior Registration Form')->assertDontSee('Office Checklist');
        $this->withoutMiddleware()->get(route('forms.file', $reg))->assertOk();
        $this->withoutMiddleware()->get(route('forms.file', $inner))->assertForbidden();

        // A hidden registration form is no longer offered.
        DB::table('printable_forms')->where('id', $reg)->update(['is_active' => 0]);
        $this->withoutMiddleware()->get(route('senior.register.printed'))->assertOk()->assertSee('Wala pang naka-upload na printed form');
        $this->withoutMiddleware()->get(route('forms.file', $reg))->assertForbidden();
    }

    public function test_transfer_forms_show_where_the_transfer_is_done(): void
    {
        Storage::disk('local')->put('printable-forms/in.pdf', 'pdf');
        Storage::disk('local')->put('printable-forms/out.pdf', 'pdf');
        $in = DB::table('printable_forms')->insertGetId(['title' => 'Transfer-in Form', 'category' => 'transfer_in', 'file_path' => 'printable-forms/in.pdf', 'file_name' => 'in.pdf', 'is_active' => 1]);
        $out = DB::table('printable_forms')->insertGetId(['title' => 'Transfer-out Form', 'category' => 'transfer_out', 'file_path' => 'printable-forms/out.pdf', 'file_name' => 'out.pdf', 'is_active' => 1]);

        // Transfer-in is printed with the registration form, so seniors may open it; transfer-out is for the admins.
        $this->withoutMiddleware()->get(route('senior.register.printed'))->assertOk()->assertSee('Transfer-in Form')->assertDontSee('Transfer-out Form');
        $this->withoutMiddleware()->get(route('forms.file', $in))->assertOk();
        $this->withoutMiddleware()->get(route('forms.file', $out))->assertForbidden();
        $this->as('barangay_admin')->get(route('forms.file', $out))->assertOk();

        // The print buttons where the work is done.
        session(['role' => 'barangay_admin']);
        $html = view('partials.category_forms', ['category' => 'transfer_out'])->render();
        $this->assertStringContainsString(e(route('forms.file', $out)), $html);
        $this->assertStringContainsString('Print: Transfer-out Form', $html);

        // Nothing uploaded yet: the System Admin is pointed to Printable Forms.
        DB::table('printable_forms')->where('id', $out)->update(['is_active' => 0]);
        session(['role' => 'system_admin']);
        $this->assertStringContainsString(route('admin.system.forms'), view('partials.category_forms', ['category' => 'transfer_out'])->render());
        $this->assertSame('', trim(view('partials.category_forms', ['category' => 'transfer_out', 'compact' => true])->render()));
    }
}
