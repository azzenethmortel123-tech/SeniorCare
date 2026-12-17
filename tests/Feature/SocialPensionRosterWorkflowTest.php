<?php

namespace Tests\Feature;

use App\Services\SeniorReferenceImportService;
use App\Services\SocialPensionRosterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use ZipArchive;
use Tests\TestCase;

class SocialPensionRosterWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::disableForeignKeyConstraints();
        foreach (['social_pension_roster_entry_edits', 'social_pension_roster_entries', 'social_pension_roster_imports', 'seniors', 'barangays', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        DB::table('admins')->insert([
            ['id' => 7, 'role' => 'encoder', 'active' => 1],
            ['id' => 8, 'role' => 'head_admin', 'active' => 1],
        ]);
        // Imports, corrections and payouts are written to the audit trail.
        Schema::dropIfExists('system_activity_logs');
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('osca_id_no')->nullable();
            $table->string('osca_id_normalized')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->unsignedBigInteger('barangay_id');
            $table->string('status');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
        });
        Schema::create('social_pension_roster_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status')->default('preview');
            $table->unsignedInteger('row_count');
            $table->unsignedInteger('matched_count');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->string('release_title')->nullable();
            $table->string('funding_level', 40)->nullable();
            $table->string('funding_agency', 150)->nullable();
            $table->decimal('total_budget', 12, 2)->nullable();
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('social_pension_coverage_months')->nullable();
            $table->timestamps();
        });
        Schema::create('social_pension_roster_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('import_id');
            $table->unsignedInteger('row_number');
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->string('provided_osca_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('match_method')->nullable();
            $table->string('status');
            $table->text('reason')->nullable();
            $table->json('source_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['import_id', 'row_number']);
        });
        Schema::create('social_pension_roster_entry_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('social_pension_roster_entries');
            $table->unsignedBigInteger('edited_by');
            $table->json('before_values');
            $table->json('after_values');
            $table->timestamps();
            $table->index(['entry_id', 'created_at']);
        });

        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Alcantara'],
            ['id' => 2, 'name' => 'Bago'],
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1, 'osca_id_no' => 'OSCA-001', 'osca_id_normalized' => 'OSCA001',
                'first_name' => 'Amelia', 'middle_name' => 'Santos', 'last_name' => 'Reyes',
                'birthdate' => '1940-04-20', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
            ],
            [
                'id' => 2, 'osca_id_no' => null, 'osca_id_normalized' => null,
                'first_name' => 'Jose', 'middle_name' => 'Cruz', 'last_name' => 'Garcia',
                'birthdate' => '1942-08-11', 'barangay_id' => 2, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
            ],
        ]);
    }

    public function test_lgu_roster_matches_by_id_or_name_and_birthdate_and_requires_full_preview_resolution(): void
    {
        $service = $this->rosterService();
        $previewId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
            ['', 'Jose', 'Cruz', 'Garcia', '1942-08-11'],
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
            ['OSCA-001', 'Wrong', 'Name', 'Person', '1940-04-20'],
        ]), 7);

        $preview = $service->previewBatch($previewId);
        $this->assertSame(2, (int) $preview->matched_count);
        $this->assertSame(['matched', 'duplicate', 'identity_mismatch', 'matched'], $preview->entries->pluck('status')->all());
        $this->assertSame(['Alcantara', 'Alcantara', 'Alcantara', 'Bago'], $preview->entries->pluck('barangay_name')->all());
        $this->assertFalse($service->activate($previewId));
        $this->assertNull($service->activeRoster()['batch']);

        $activeId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
            ['', 'Jose', 'Cruz', 'Garcia', '1942-08-11'],
        ]), 7);
        $this->assertTrue($service->submitBatch($activeId, 7, $this->releaseDetails()));
        $this->assertTrue($service->activate($activeId));

        $roster = $service->activeRoster();
        $this->assertSame(2, $roster['seniors']->count());
        $this->assertSame(['Alcantara', 'Bago'], $roster['barangayCounts']->pluck('barangay_name')->all());
        $this->assertSame([1, 1], $roster['barangayCounts']->pluck('recipient_count')->map(fn ($count) => (int) $count)->all());
    }

    public function test_unresolved_replacement_does_not_deactivate_the_current_roster(): void
    {
        $service = $this->rosterService();
        $currentId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 7);
        $this->assertTrue($service->submitBatch($currentId, 7, $this->releaseDetails()));
        $this->assertTrue($service->activate($currentId));

        $unmatchedId = $service->preview($this->upload([
            ['MISSING-99', 'Unknown', '', 'Person', '1940-04-20'],
        ]), 7);
        $this->assertFalse($service->activate($unmatchedId));
        $this->assertSame($currentId, (int) $service->activeRoster()['batch']->id);

        $replacementId = $service->preview($this->upload([
            ['', 'Jose', 'Cruz', 'Garcia', '1942-08-11'],
        ]), 7);
        $this->assertTrue($service->submitBatch($replacementId, 7, $this->releaseDetails()));
        $this->assertTrue($service->activate($replacementId));
        $this->assertSame('superseded', DB::table('social_pension_roster_imports')->where('id', $currentId)->value('status'));
        $this->assertSame(2, (int) $service->activeRoster()['seniors']->first()->id);
    }

    public function test_xlsx_roster_upload_is_parsed_from_the_first_worksheet(): void
    {
        $file = $this->xlsxUpload();
        try {
            $batchId = $this->rosterService()->preview($file, 7);
        } finally {
            @unlink($file->getPathname());
        }

        $preview = $this->rosterService()->previewBatch($batchId);
        $this->assertSame(1, (int) $preview->matched_count);
        $this->assertSame('matched', $preview->entries->first()->status);
    }

    public function test_roster_template_download_has_importable_headers_and_head_role_protection(): void
    {
        $route = Route::getRoutes()->getByName('admin.head.pension_roster.template');
        $this->assertNotNull($route);
        $this->assertContains('admin.role:head_admin', $route->gatherMiddleware());

        $response = app(\App\Http\Controllers\PensionRosterController::class)->downloadTemplate();
        $this->assertStringContainsString(
            'social-pension-roster-template.xlsx',
            $response->headers->get('content-disposition')
        );

        ob_start();
        ($response->getCallback())();
        $contents = ob_get_clean();
        $this->assertNotFalse($contents);

        $path = tempnam(sys_get_temp_dir(), 'lgu-roster-template-test-');
        $this->assertNotFalse($path);

        try {
            file_put_contents($path, $contents);
            $file = new UploadedFile(
                $path,
                'lgu-social-pension-roster-template.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            [$headers, $rows] = app(SeniorReferenceImportService::class)->readSpreadsheet($file);

            $this->assertSame(['o_s_c_a_i_d_no', 'first_name', 'middle_name', 'last_name', 'birthdate'], $headers);
            $this->assertSame([], $rows);
            try {
                $this->rosterService()->preview($file, 7);
                $this->fail('A header-only template must not create a roster batch.');
            } catch (\RuntimeException $exception) {
                $this->assertSame('The roster contains no recipient rows.', $exception->getMessage());
            }
        } finally {
            unlink($path);
        }
    }

    public function test_lgu_batch_edits_preserve_upload_snapshot_and_record_change_history(): void
    {
        $service = $this->rosterService();
        $batchId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 7);
        $entry = $service->previewBatch($batchId)->entries->first();

        $this->assertFalse($service->editEntry($batchId, $entry->id, [
            'provided_osca_id' => 'OSCA-001',
            'first_name' => 'AMELIA',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'birthdate' => '1940-04-20',
        ], 8));

        $this->assertTrue($service->editEntry($batchId, $entry->id, [
            'provided_osca_id' => 'OSCA-001',
            'first_name' => 'AMELIA',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'birthdate' => '1940-04-20',
        ], 7));

        $entry = DB::table('social_pension_roster_entries')->where('id', $entry->id)->first();
        $this->assertSame('AMELIA', $entry->first_name);
        $this->assertSame('Amelia', json_decode($entry->source_snapshot, true)['first_name']);
        $this->assertSame('matched', $entry->status);

        $edit = DB::table('social_pension_roster_entry_edits')->where('entry_id', $entry->id)->first();
        $this->assertSame('Amelia', json_decode($edit->before_values, true)['first_name']);
        $this->assertSame('AMELIA', json_decode($edit->after_values, true)['first_name']);
    }

    public function test_imported_masterlists_are_kept_newest_first_and_download_as_imported(): void
    {
        Schema::dropIfExists('system_activity_logs');
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
        $service = $this->rosterService();
        $this->travelTo(now()->subMonths(3));
        $older = $service->preview($this->upload([['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20']]), 8);
        $this->travelBack();
        $newer = $service->preview($this->upload([['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20']]), 8);

        $this->assertSame([$newer, $older], $service->history()->pluck('id')->map(fn ($id) => (int) $id)->all(), 'Newest import first');
        $this->assertTrue($service->history()->every(fn ($row) => !empty($row->created_at)), 'Each import keeps its import date');

        // A correction to match an OSCA record never changes what the LGU sent.
        $entry = $service->previewBatch($newer)->entries->first();
        $this->assertTrue($service->editEntry($newer, $entry->id, [
            'provided_osca_id' => 'OSCA-001', 'first_name' => 'AMELIA', 'middle_name' => 'Santos', 'last_name' => 'Reyes', 'birthdate' => '1940-04-20',
        ], 8));
        $this->assertSame('Amelia', $service->officialRows($newer)->first()->original_first_name);

        $route = Route::getRoutes()->getByName('admin.head.pension_roster.download');
        $this->assertContains('admin.role:head_admin', $route->gatherMiddleware());

        session(['admin_id' => 8, 'role' => 'head_admin', 'account_source' => 'admins', 'full_name' => 'Gavina Cay']);
        $response = app(\App\Http\Controllers\PensionRosterController::class)->downloadImported($newer, $service);
        ob_start();
        ($response->getCallback())();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Official Social Pension masterlist', $csv);
        $this->assertStringContainsString(',Reyes,Amelia,Santos,1940-04-20,matched,', $csv);
        $this->assertStringNotContainsString('AMELIA', $csv);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_masterlist_downloaded', 'target_id' => (string) $newer]);
    }

    public function test_lgu_submission_return_and_resubmission_are_owner_scoped_and_state_guarded(): void
    {
        $service = $this->rosterService();
        $batchId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 7);
        $entry = $service->previewBatch($batchId)->entries->first();

        $this->assertFalse($service->submitBatch($batchId, 8, $this->releaseDetails()));
        $this->assertTrue($service->submitBatch($batchId, 7, $this->releaseDetails()));
        $this->assertFalse($service->editEntry($batchId, $entry->id, [
            'provided_osca_id' => 'OSCA-001',
            'first_name' => 'Amelia',
            'middle_name' => 'Santos',
            'last_name' => 'Reyes',
            'birthdate' => '1940-04-20',
        ], 7));

        $this->assertTrue($service->returnBatch($batchId, 'Please confirm the submitted data.', 99));
        $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
        $this->assertSame('returned', $batch->status);
        $this->assertSame('Please confirm the submitted data.', $batch->review_note);
        $this->assertFalse($service->submitBatch($batchId, 8, $this->releaseDetails()));
        $this->assertTrue($service->submitBatch($batchId, 7, $this->releaseDetails()));
        $this->assertTrue($service->activate($batchId));
        $this->assertSame('active', DB::table('social_pension_roster_imports')->where('id', $batchId)->value('status'));
        $this->assertSame('active', $service->previewBatch($batchId)->status);
    }

    public function test_the_heads_unfinished_roster_is_on_its_to_do_list_and_an_older_encoder_roster_can_be_set_aside(): void
    {
        Schema::dropIfExists('notifications');
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::dropIfExists('system_activity_logs');
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        // The Head's own upload waits on the Head's to-do list until the payout is sent.
        $this->rosterService()->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 8);
        session(['admin_id' => 8, 'role' => 'head_admin']);
        $this->assertSame(1, app(\App\Services\AdminTodoList::class)->forCurrentAdmin()->firstWhere('key', 'head_pension_rosters')['count'] ?? null);

        // An older roster sent by the Encoder can still be set aside; nothing is sent to the Encoder anymore.
        $encoderBatch = $this->rosterService()->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 7);
        $this->assertTrue($this->rosterService()->submitBatch($encoderBatch, 7, $this->releaseDetails()));
        $this->withSession(['admin_id' => 8, 'role' => 'head_admin'])
            ->post(route('admin.head.allowances.pension_roster.return', $encoderBatch), ['review_note' => 'Wrong quarter.'])
            ->assertRedirect();
        $this->assertSame('returned', DB::table('social_pension_roster_imports')->where('id', $encoderBatch)->value('status'));
        $this->assertSame(0, DB::table('notifications')->where('recipient_role', 'encoder')->count());
    }

    public function test_only_submitted_batches_from_an_active_head_or_encoder_account_can_be_activated_once(): void
    {
        $service = $this->rosterService();
        $batchId = $service->preview($this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
        ]), 7);
        $this->assertFalse($service->activate($batchId));

        $this->assertTrue($service->submitBatch($batchId, 7, $this->releaseDetails()));
        DB::table('admins')->where('id', 7)->update(['role' => 'system_admin']);
        $this->assertFalse($service->activate($batchId));
        DB::table('admins')->where('id', 7)->update(['role' => 'encoder']);

        $this->assertTrue($service->activate($batchId));
        $this->assertFalse($service->activate($batchId));
    }

    public function test_deceased_or_archived_seniors_on_the_lgu_list_are_flagged_kept_and_get_no_payout(): void
    {
        Schema::table('seniors', function (Blueprint $table) {
            $table->string('deactivation_reason')->nullable();
            $table->date('deactivated_at')->nullable();
        });
        DB::table('seniors')->insert([
            ['id' => 3, 'osca_id_no' => 'OSCA-003', 'osca_id_normalized' => 'OSCA003', 'first_name' => 'Pedro', 'middle_name' => null, 'last_name' => 'Lim',
                'birthdate' => '1938-01-01', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 0, 'is_deceased' => 1,
                'deactivation_reason' => 'Deceased', 'deactivated_at' => '2026-10-05'],
            ['id' => 4, 'osca_id_no' => 'OSCA-004', 'osca_id_normalized' => 'OSCA004', 'first_name' => 'Nena', 'middle_name' => null, 'last_name' => 'Tan',
                'birthdate' => '1941-03-03', 'barangay_id' => 2, 'status' => 'Approved', 'active' => 0, 'is_deceased' => 0,
                'deactivation_reason' => 'Transferred — moved to Pinamalayan', 'deactivated_at' => '2026-09-01'],
        ]);
        $head = fn () => $this->withoutMiddleware()->withSession(['admin_id' => 8, 'role' => 'head_admin', 'account_source' => 'admins']);
        $head()->post(route('admin.head.pension_roster.upload'), ['roster_file' => $this->upload([
            ['OSCA-001', 'Amelia', 'Santos', 'Reyes', '1940-04-20'],
            ['OSCA-003', 'Pedro', '', 'Lim', '1938-01-01'],
            ['OSCA-004', 'Nena', '', 'Tan', '1941-03-03'],
        ])])->assertSessionHas('success', fn ($message) => str_contains($message, '2 deceased or archived in OSCA'));

        $batchId = (int) DB::table('social_pension_roster_imports')->max('id');
        $service = $this->rosterService();
        $batch = $service->previewBatch($batchId);
        $this->assertSame(1, (int) $batch->matched_count);
        $this->assertSame([2, 0], [$batch->held_count, $batch->to_fix_count]);
        $held = $batch->entries->where('status', 'held')->keyBy('senior_id');
        $this->assertStringContainsString('Deceased in OSCA records since Oct 5, 2026', $held[3]->reason);
        $this->assertStringContainsString('Archived in OSCA records (Transferred — moved to Pinamalayan)', $held[4]->reason);
        // Reported only: the rows stay as the LGU sent them, and the import is in the audit log with the count.
        $this->assertSame(3, DB::table('social_pension_roster_entries')->where('import_id', $batchId)->count());
        $this->assertStringContainsString('2 deceased or archived', (string) DB::table('system_activity_logs')->where('action', 'pension_masterlist_imported')->value('description'));

        // Held rows do not block the release; only the living, active senior is paid.
        $this->assertTrue($service->submitBatch($batchId, 8, $this->releaseDetails()));
        $this->assertTrue($service->activate($batchId));
        $this->assertSame([1], $service->activeRoster()['seniors']->pluck('id')->map(fn ($id) => (int) $id)->all());

        $csv = $head()->get(route('admin.head.pension_roster.download', $batchId))->streamedContent();
        $this->assertStringContainsString('Deceased in OSCA records', $csv);

        // The list for the LGU: only the held rows, as the LGU sent them, printable or CSV; both logged.
        $held = $this->rosterService()->heldRows($batchId);
        $this->assertSame(['Deceased', 'Archived'], $held->pluck('osca_record')->all());
        $this->assertSame(['Lim', 'Tan'], $held->pluck('original_last_name')->all());
        $this->assertSame('Transferred — moved to Pinamalayan', $held[1]->osca_note);
        $this->assertSame(2, (int) $this->rosterService()->history()->firstWhere('id', $batchId)->held_count);

        $page = $head()->get(route('admin.head.pension_roster.report_to_lgu', $batchId))->assertOk();
        $page->assertSee('Who Are Deceased or Archived in OSCA Records', false)->assertSee('Lim, Pedro')->assertSee('Tan, Nena')
            ->assertSee('Oct 5, 2026')->assertDontSee('Reyes, Amelia')->assertSee('Total: 2');
        $lguCsv = $head()->get(route('admin.head.pension_roster.report_to_lgu', [$batchId, 'format' => 'csv']))->streamedContent();
        $this->assertStringContainsString('Lim,Pedro', $lguCsv);
        $this->assertStringContainsString('Archived', $lguCsv);
        $this->assertStringNotContainsString('Reyes', $lguCsv);
        $this->assertSame(['pension_lgu_report_downloaded', 'pension_lgu_report_printed'],
            DB::table('system_activity_logs')->where('action', 'like', 'pension_lgu_report_%')->orderBy('action')->pluck('action')->all());
        $head()->get(route('admin.head.pension_roster.report_to_lgu', 999))->assertNotFound();
    }

    private function releaseDetails(): array
    {
        return [
            'release_title' => 'Social Pension Test',
            'funding_level' => 'government_agency',
            'funding_agency' => 'DSWD',
            'total_budget' => 1000,
            'social_pension_monthly_amount' => 1000,
            'social_pension_coverage_months' => 1,
        ];
    }

    public function test_csv_files_saved_by_excel_are_read_whatever_the_separator_or_encoding(): void
    {
        DB::table('seniors')->insert([
            'id' => 9, 'osca_id_no' => null, 'osca_id_normalized' => null, 'first_name' => 'Rosa', 'middle_name' => null,
            'last_name' => 'Peña', 'birthdate' => '1945-02-02', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
        ]);
        $service = $this->rosterService();
        $rows = ['OSCA-001;Amelia;Santos;Reyes;04/20/1940', ';Rosa;;Peña;1945-02-02', ';;;;'];

        $files = [
            // Excel "CSV (semicolon)" in the Windows code page, header with dots and other names for the columns.
            'ansi-semicolon.csv' => mb_convert_encoding("OSCA ID No.;First Name;Middle Name;Surname;Date of Birth\r\n" . implode("\r\n", $rows), 'Windows-1252', 'UTF-8'),
            // Excel "CSV UTF-8": a BOM and commas.
            'utf8-bom.csv' => "\u{FEFF}OSCA ID No,First Name,Middle Name,Last Name,Birthdate\n" . str_replace(';', ',', implode("\n", $rows)) . "\n",
            // Excel "Unicode Text": UTF-16 with tabs.
            'unicode.csv' => "\xFF\xFE" . mb_convert_encoding("OSCA ID No\tFirst Name\tMiddle Name\tLast Name\tBirthdate\r\n" . str_replace(';', "\t", implode("\r\n", $rows)), 'UTF-16LE', 'UTF-8'),
        ];
        foreach ($files as $name => $content) {
            $batch = $service->previewBatch($service->preview(UploadedFile::fake()->createWithContent($name, $content), 8));
            $this->assertSame(['matched', 'matched'], $batch->entries->pluck('status')->all(), $name);
            $this->assertEqualsCanonicalizing(['Reyes', 'Peña'], $batch->entries->pluck('last_name')->all(), $name);
        }

        // The Head uploads a CSV on the page (no longer only .xlsx); other files are refused.
        $head = fn () => $this->withoutMiddleware()->withSession(['admin_id' => 8, 'role' => 'head_admin', 'account_source' => 'admins']);
        $head()->post(route('admin.head.pension_roster.upload'), ['roster_file' => UploadedFile::fake()->createWithContent('list.csv', $files['utf8-bom.csv'])])
            ->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_masterlist_imported', 'target_type' => 'pension_roster', 'target_name' => 'list.csv']);
        $head()->post(route('admin.head.pension_roster.upload'), ['roster_file' => UploadedFile::fake()->createWithContent('list.pdf', '%PDF-1.4')])
            ->assertSessionHasErrors('roster_file');

        // The CSV template opens in Excel with the same columns.
        $template = $head()->get(route('admin.head.pension_roster.template', ['format' => 'csv']))->assertOk();
        $this->assertSame("\u{FEFF}OSCA ID No,First Name,Middle Name,Last Name,Birthdate\r\n", $template->getContent());
    }

    private function rosterService(): SocialPensionRosterService
    {
        return new SocialPensionRosterService(app(SeniorReferenceImportService::class));
    }

    private function upload(array $rows): UploadedFile
    {
        $lines = ['OSCA ID No,First Name,Middle Name,Last Name,Birthdate'];
        foreach ($rows as $row) {
            $lines[] = implode(',', $row);
        }

        return UploadedFile::fake()->createWithContent('lgu-roster.csv', implode("\n", $lines));
    }

    private function xlsxUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'osca-pension-roster-');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/></Types>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Roster" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . '<row r="1"><c r="A1" t="inlineStr"><is><t>OSCA ID No</t></is></c><c r="B1" t="inlineStr"><is><t>First Name</t></is></c><c r="C1" t="inlineStr"><is><t>Middle Name</t></is></c><c r="D1" t="inlineStr"><is><t>Last Name</t></is></c><c r="E1" t="inlineStr"><is><t>Birthdate</t></is></c></row>'
            . '<row r="2"><c r="A2" t="inlineStr"><is><t>OSCA-001</t></is></c><c r="B2" t="inlineStr"><is><t>Amelia</t></is></c><c r="C2" t="inlineStr"><is><t>Santos</t></is></c><c r="D2" t="inlineStr"><is><t>Reyes</t></is></c><c r="E2" t="inlineStr"><is><t>1940-04-20</t></is></c></row>'
            . '</sheetData></worksheet>');
        $zip->close();

        return new UploadedFile($path, 'lgu-roster.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
