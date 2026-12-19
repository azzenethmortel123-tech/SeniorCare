<?php

namespace Tests\Feature;

use App\Services\HealthReferrals;
use App\Services\SeniorHealthFlags;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HealthReferralTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Storage::fake(HealthReferrals::DISK);
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', fn ($t) => [$t->id(), $t->string('name')]);
        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->string('last_name');
            $t->string('email')->nullable();
            $t->date('birthdate')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
        });
        Schema::create('admins', function ($t) {
            $t->id();
            $t->string('username');
            $t->string('role');
            $t->boolean('active')->nullable();
        });
        Schema::create('barangay_admin_accounts', function ($t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('role');
            $t->string('status');
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->timestamp('archived_at')->nullable();
        });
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
        Schema::create('system_activity_logs', function ($t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action')->nullable();
            $t->string('target_type')->nullable();
            $t->string('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        (require base_path('database/migrations/2026_12_08_000001_create_health_referrals_tables.php'))->up();

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Cruz', 'barangay_id' => 1, 'birthdate' => '1950-03-03'],
            ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Reyes', 'barangay_id' => 2, 'birthdate' => '1952-04-04'],
        ]);
        DB::table('admins')->insert(['id' => 1, 'username' => 'head', 'role' => 'head_admin', 'active' => 1]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 7, 'username' => 'alca', 'full_name' => 'Alcadesma Admin', 'role' => 'barangay_admin', 'status' => 'Active', 'barangay_id' => 1],
            ['id' => 8, 'username' => 'bato', 'full_name' => 'Bato Admin', 'role' => 'barangay_admin', 'status' => 'Active', 'barangay_id' => 2],
        ]);

        // Health flags need many tables; the referral only needs the flag of the senior.
        $flags = \Mockery::mock(SeniorHealthFlags::class);
        $flags->shouldReceive('forSenior')->andReturnUsing(fn (int $id) => $id === 1
            ? (object) ['senior_id' => 1, 'level' => 'urgent', 'full_name' => 'Ana Cruz', 'untreated' => collect(['Hypertension', 'Diabetes'])]
            : (object) ['senior_id' => $id, 'level' => null, 'full_name' => 'Ben Reyes', 'untreated' => collect()]);
        $flags->shouldReceive('letterConditions')->andReturnUsing(fn ($item) => $item->untreated);
        $this->app->instance(SeniorHealthFlags::class, $flags);
    }

    /** A small real JPEG (no GD on this machine). */
    private function jpeg(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01" . random_bytes(64) . "\xFF\xD9");
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'OSCA Head']);
    }

    private function asBarangay(int $id = 7)
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => $id, 'account_source' => 'barangay_admin', 'full_name' => $id === 7 ? 'Alcadesma Admin' : 'Bato Admin']);
    }

    private function asSenior(int $id = 1)
    {
        return $this->withoutMiddleware()->withSession(['senior_id' => $id, 'role' => null, 'admin_id' => null]);
    }

    private function issueForAna(): object
    {
        $this->asHead()->post(route('admin.reports.health.referral', 1))->assertSessionHas('success');

        return DB::table('health_referrals')->where('senior_id', 1)->first();
    }

    public function test_issuing_a_referral_keeps_a_record_and_tells_the_senior_and_barangay(): void
    {
        $referral = $this->issueForAna();

        $this->assertSame('referred', $referral->status);
        $this->assertSame('Hypertension, Diabetes', $referral->reason);
        $this->assertSame(1, (int) $referral->barangay_id);
        $this->assertSame('HR-' . now()->format('Y') . '-' . str_pad((string) $referral->id, 4, '0', STR_PAD_LEFT), $referral->reference_no);
        $this->assertSame(1, DB::table('health_referral_updates')->where('health_referral_id', $referral->id)->count());
        $this->assertTrue(DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', 1)->where('type', 'health_referral')->exists());
        $this->assertTrue(DB::table('notifications')->where('recipient_barangay_id', 1)->where('type', 'health_referral')->exists());

        // Issuing again while it is still open does not make a second referral.
        $this->asHead()->post(route('admin.reports.health.referral', 1));
        $this->assertSame(1, DB::table('health_referrals')->count());

        // A senior without a flag gets no referral.
        $this->asHead()->post(route('admin.reports.health.referral', 2))->assertRedirect(route('admin.reports.health'));
        $this->assertSame(0, DB::table('health_referrals')->where('senior_id', 2)->count());
    }

    public function test_health_monitoring_tabs_show_new_referrals_for_the_right_barangay_only(): void
    {
        $this->issueForAna();
        \App\Services\HealthMonitoringCounts::forget();

        $this->assertSame(['urgent' => 0, 'flagged' => 0, 'referred' => 1, 'open' => 1], \App\Services\HealthMonitoringCounts::for(1));
        $this->assertSame(0, \App\Services\HealthMonitoringCounts::for(2)['referred']);

        $this->asBarangay()->get(route('barangay.health_referrals.index'))->assertOk()
            ->assertSee('Health Monitoring')->assertSee('Check-ups')->assertSee('1 new')
            ->assertSee('New referral from OSCA, no follow-up yet');
        \App\Services\HealthMonitoringCounts::forget();
        $this->asBarangay(8)->get(route('barangay.health_referrals.index'))->assertOk()
            ->assertDontSee('1 new')->assertDontSee('New referral from OSCA, no follow-up yet');
        \App\Services\HealthMonitoringCounts::forget();
        $this->asHead()->get(route('admin.health_referrals.index'))->assertOk()->assertSee('Check-ups')->assertSee('1 new');
    }

    public function test_health_profile_shows_referral_history_to_head_and_barangay_only(): void
    {
        $referral = $this->issueForAna();
        $render = function (string $role) {
            session(['role' => $role]);

            return view('partials.health_referrals.senior_history', ['senior' => (object) ['id' => 1]])->render();
        };

        $head = $render('head_admin');
        $this->assertStringContainsString($referral->reference_no, $head);
        $this->assertStringContainsString(route('admin.health_referrals.show', $referral->id), $head);
        $this->assertStringContainsString(route('barangay.health_referrals.show', $referral->id), $render('barangay_admin'));
        $this->assertStringNotContainsString($referral->reference_no, $render('encoder'));
    }

    public function test_barangay_posts_status_remarks_and_files_for_its_own_seniors_only(): void
    {
        $referral = $this->issueForAna();

        $this->asBarangay()->get(route('barangay.health_referrals.index'))->assertOk()->assertSee('Cruz, Ana')->assertSee($referral->reference_no);
        $this->asBarangay(8)->get(route('barangay.health_referrals.index'))->assertOk()->assertDontSee('Cruz, Ana');
        $this->asBarangay(8)->get(route('barangay.health_referrals.show', $referral->id))->assertNotFound();
        $this->asBarangay(8)->post(route('barangay.health_referrals.update', $referral->id), ['status' => 'resolved'])->assertNotFound();

        // Nothing to save.
        $this->asBarangay()->post(route('barangay.health_referrals.update', $referral->id), ['status' => 'referred'])->assertSessionHasErrors('remarks');

        $this->asBarangay()->post(route('barangay.health_referrals.update', $referral->id), [
            'status' => 'checked_up',
            'checkup_date' => now()->subDay()->toDateString(),
            'remarks' => 'Seen at the RHU. BP 150/90, maintenance medicine given.',
            'files' => [$this->jpeg('summary.jpg'), UploadedFile::fake()->create('rx.pdf', 100, 'application/pdf')],
            'kinds' => ['checkup_summary', 'prescription'],
        ])->assertRedirect(route('barangay.health_referrals.show', $referral->id));

        $this->assertSame('checked_up', DB::table('health_referrals')->where('id', $referral->id)->value('status'));
        $this->assertSame(['checkup_summary', 'prescription'], DB::table('health_referral_files')->orderBy('id')->pluck('kind')->all());
        foreach (DB::table('health_referral_files')->pluck('path') as $path) {
            Storage::disk(HealthReferrals::DISK)->assertExists($path);
        }
        $this->assertTrue(DB::table('notifications')->where('recipient_id', 1)->where('title', 'Update sa iyong health referral')->exists());

        $this->asBarangay()->get(route('barangay.health_referrals.show', $referral->id))->assertOk()
            ->assertSee('BP 150/90')->assertSee('Check-up summary')->assertSee('Prescription')->assertSee('Checked up');

        // Only files that are photos or PDFs.
        $this->asBarangay()->post(route('barangay.health_referrals.update', $referral->id), [
            'remarks' => 'x', 'files' => [UploadedFile::fake()->create('virus.exe', 10)], 'kinds' => ['other'],
        ])->assertSessionHasErrors('files.0');

        // Resolved closes the referral.
        $this->asBarangay()->post(route('barangay.health_referrals.update', $referral->id), ['status' => 'resolved', 'remarks' => 'BP normal now.']);
        $this->assertNotNull(DB::table('health_referrals')->where('id', $referral->id)->value('closed_at'));
    }

    public function test_the_senior_prints_the_letter_and_the_barangay_sees_who_was_given_one(): void
    {
        $referral = $this->issueForAna();
        $list = fn (int $account = 7) => $this->asBarangay($account)->get(route('barangay.health_referrals.index'))->assertOk();
        $list()->assertSee('Cruz, Ana')->assertSee('Not yet printed');

        $this->asSenior()->get(route('senior.health_referrals.letter', $referral->id))->assertOk()
            ->assertSee($referral->reference_no)->assertSee('Hypertension, Diabetes')->assertDontSee('contenteditable="true" spellcheck', false);
        $this->asSenior(2)->get(route('senior.health_referrals.letter', $referral->id))->assertNotFound();
        $this->asSenior(2)->post(route('senior.health_referrals.printed', $referral->id))->assertNotFound();

        $this->asSenior()->post(route('senior.health_referrals.printed', $referral->id))->assertNoContent();
        $this->asSenior()->post(route('senior.health_referrals.printed', $referral->id))->assertNoContent();
        $this->assertSame(1, DB::table('health_referral_updates')->where('remarks', HealthReferrals::PRINTED)->count());
        $list()->assertDontSee('Not yet printed')->assertSee('Printed');
        $list(8)->assertDontSee('Cruz, Ana');

        // The Barangay can print it for a senior without an account, only for its own seniors.
        $this->asBarangay()->get(route('barangay.health_referrals.letter', $referral->id))->assertOk()->assertSee('Ana Cruz');
        $this->asBarangay(8)->get(route('barangay.health_referrals.letter', $referral->id))->assertNotFound();
        $this->asBarangay(8)->post(route('barangay.health_referrals.printed', $referral->id))->assertNotFound();
    }

    public function test_senior_sees_history_and_uploads_but_cannot_change_status(): void
    {
        $referral = $this->issueForAna();

        $this->asSenior()->post(route('senior.health_referrals.update', $referral->id), [
            'status' => 'resolved',
            'remarks' => 'Nagpa-check-up na po ako.',
            'files' => [$this->jpeg('reseta.jpg')],
            'kinds' => ['prescription'],
        ])->assertRedirect(route('senior.health_profile') . '#healthReferrals');

        $this->assertSame('referred', DB::table('health_referrals')->where('id', $referral->id)->value('status'));
        $update = DB::table('health_referral_updates')->where('author_type', 'senior')->first();
        $this->assertNull($update->status);
        $this->assertSame('Nagpa-check-up na po ako.', $update->remarks);
        $this->assertTrue(DB::table('notifications')->where('recipient_barangay_id', 1)->where('title', 'Health referral update')->exists());

        // Another senior cannot post on it.
        $this->asSenior(2)->post(route('senior.health_referrals.update', $referral->id), ['remarks' => 'x'])->assertNotFound();

        // Empty update.
        $this->asSenior()->post(route('senior.health_referrals.update', $referral->id), [])->assertSessionHasErrors('referral_' . $referral->id);

        $history = HealthReferrals::forSenior(1);
        $this->assertCount(1, $history);
        $this->assertCount(2, $history->first()->updates);
        $this->assertSame('prescription', $history->first()->updates->first()->files->first()->kind);
    }

    public function test_files_open_only_for_the_senior_their_barangay_and_the_head(): void
    {
        $referral = $this->issueForAna();
        $this->asSenior()->post(route('senior.health_referrals.update', $referral->id), [
            'files' => [$this->jpeg('summary.jpg')], 'kinds' => ['checkup_summary'],
        ]);
        $fileId = (int) DB::table('health_referral_files')->value('id');

        $this->asSenior()->get(route('health_referrals.file', $fileId))->assertOk();
        $this->asBarangay()->get(route('health_referrals.file', $fileId))->assertOk();
        $this->asHead()->get(route('health_referrals.file', $fileId))->assertOk();

        $this->asSenior(2)->get(route('health_referrals.file', $fileId))->assertForbidden();
        $this->asBarangay(8)->get(route('health_referrals.file', $fileId))->assertForbidden();
        $this->withoutMiddleware()->withSession(['senior_id' => null, 'role' => null, 'admin_id' => null])
            ->get(route('health_referrals.file', $fileId))->assertForbidden();
    }

    public function test_head_sees_every_referral_view_only(): void
    {
        $referral = $this->issueForAna();

        $this->asHead()->get(route('admin.health_referrals.index'))->assertOk()->assertSee('Cruz, Ana')->assertSee('Alcadesma')->assertSee('View only');
        $this->asHead()->get(route('admin.health_referrals.index', ['status' => 'resolved']))->assertOk()->assertDontSee('Cruz, Ana');
        $this->asHead()->get(route('admin.health_referrals.show', $referral->id))->assertOk()
            ->assertSee($referral->reference_no)->assertSee('Referral letter issued for: Hypertension, Diabetes.')
            ->assertDontSee('Save update');
    }
}
