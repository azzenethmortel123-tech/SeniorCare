<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The printed lists used at payout: the list posted in the barangay, the payout checklist, and the quarterly No Show list. */
class PensionPayoutListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status'); $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('osca_id_no')->nullable();
            $table->string('first_name'); $table->string('middle_name')->nullable(); $table->string('last_name'); $table->date('birthdate')->nullable();
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id(); $table->string('title'); $table->date('date_released')->nullable(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('release_type')->nullable();
            $table->string('approval_status')->nullable(); $table->unsignedBigInteger('social_pension_roster_import_id')->nullable(); $table->boolean('archived')->default(false); $table->decimal('total_budget', 12, 2)->nullable(); $table->string('funding_agency')->nullable(); $table->string('funding_level')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id(); $table->unsignedBigInteger('allowance_release_id'); $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 10, 2)->default(0); $table->string('status')->default('Not Yet Claimed'); $table->text('remarks')->nullable();
        });

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Conrazon'], ['id' => 2, 'name' => 'Poblacion']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active']);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 1, 'osca_id_no' => 'OSCA-1', 'first_name' => 'Rufina', 'middle_name' => 'Perez', 'last_name' => 'Abaja', 'birthdate' => '1951-02-23'],
            ['id' => 2, 'barangay_id' => 1, 'osca_id_no' => 'OSCA-2', 'first_name' => 'Nida', 'middle_name' => 'Mariano', 'last_name' => 'Panaligan', 'birthdate' => '1951-02-23'],
            ['id' => 3, 'barangay_id' => 2, 'osca_id_no' => 'OSCA-3', 'first_name' => 'Lito', 'middle_name' => null, 'last_name' => 'Garcia', 'birthdate' => '1949-07-13'],
        ]);
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Social Pension Release', 'date_released' => '2026-02-20', 'release_type' => 'pension', 'approval_status' => 'approved'],
            ['id' => 2, 'title' => 'Draft release', 'date_released' => '2026-05-20', 'release_type' => 'pension', 'approval_status' => 'pending_approval'],
        ]);
        DB::table('allowances')->insert([
            ['allowance_release_id' => 1, 'senior_id' => 2, 'amount' => 3000, 'status' => 'No Show'],
            ['allowance_release_id' => 1, 'senior_id' => 1, 'amount' => 3000, 'status' => 'Claimed'],
            ['allowance_release_id' => 1, 'senior_id' => 3, 'amount' => 3000, 'status' => 'Not Yet Claimed'],
            ['allowance_release_id' => 2, 'senior_id' => 1, 'amount' => 3000, 'status' => 'Not Yet Claimed'],
        ]);
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
    }

    private function barangay()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 5]);
    }

    public function test_the_list_to_post_has_names_and_barangay_only(): void
    {
        $html = $this->asHead()->get(route('admin.head.allowances.payout_list', ['releaseId' => 1, 'type' => 'posting']))->assertOk()->getContent();

        $this->assertStringContainsString('1<sup>st</sup> Quarter of Social Pension Payout 2026', $html);
        // Alphabetical, LAST, FIRST MIDDLE, in capitals.
        $this->assertLessThan(strpos($html, 'PANALIGAN, NIDA MARIANO'), strpos($html, 'ABAJA, RUFINA PEREZ'));
        $this->assertStringContainsString('CONRAZON', $html);
        $this->assertStringContainsString('GARCIA, LITO', $html);
        // Put up in public: no amount, OSCA ID or birthday.
        foreach (['3,000', 'OSCA-1', '23-Feb-51', 'Feb 23'] as $private) {
            $this->assertStringNotContainsString($private, $html);
        }
    }

    public function test_the_checklist_has_a_blank_remarks_column_and_the_barangay_sees_only_its_own(): void
    {
        $html = $this->barangay()->get(route('barangay.allowances.payout_list', ['releaseId' => 1, 'type' => 'checklist']))->assertOk()->getContent();

        $this->assertStringContainsString('REMARKS', $html);
        $this->assertStringContainsString('Address (Brgy.)', $html);
        $this->assertStringContainsString('ABAJA, RUFINA PEREZ', $html);
        $this->assertStringNotContainsString('GARCIA', $html);
        $this->assertStringNotContainsString('3,000', $html);

        // Not approved yet: the Barangay cannot print it; the Head sees it marked as not approved.
        $this->barangay()->get(route('barangay.allowances.payout_list', ['releaseId' => 2]))->assertNotFound();
        $this->asHead()->get(route('admin.head.allowances.payout_list', ['releaseId' => 2]))->assertOk()->assertSee('Not approved yet');
    }

    public function test_the_head_can_print_one_barangay(): void
    {
        $html = $this->asHead()->get(route('admin.head.allowances.payout_list', ['releaseId' => 1, 'barangay_id' => 2]))->assertOk()->getContent();
        $this->assertStringContainsString('GARCIA, LITO', $html);
        $this->assertStringNotContainsString('ABAJA', $html);
    }

    public function test_the_no_show_list_has_the_quarter_title_and_birthday(): void
    {
        $html = $this->barangay()->get(route('barangay.allowances.no_show_report', 1))->assertOk()->getContent();

        $this->assertStringContainsString('1st Quarter No Show 2026', $html);
        $this->assertStringContainsString('PANALIGAN, NIDA MARIANO', $html);
        $this->assertStringContainsString('23-Feb-51', $html);
        $this->assertStringNotContainsString('ABAJA', $html);
    }

    public function test_the_reports_viewer_lists_the_payout_papers_and_the_releases(): void
    {
        $keys = array_column(\App\Services\ReportCatalog::head(), 'key');
        foreach (['seniors', 'payout_posting', 'payout_checklist', 'no_show'] as $key) {
            $this->assertContains($key, $keys);
        }
        $posting = collect(\App\Services\ReportCatalog::head())->firstWhere('key', 'payout_posting');
        $this->assertTrue($posting['release']);
        $this->assertStringContainsString('__ID__', $posting['url']);

        // The Head sees every release; a Barangay only approved ones.
        $this->assertSame([2, 1], array_column(\App\Services\ReportCatalog::releases(), 'id'));
        $this->withSession(['role' => 'barangay_admin', 'admin_id' => 5]);
        $this->assertSame([1], array_column(\App\Services\ReportCatalog::barangayReleases(), 'id'));
    }

    public function test_a_page_opened_as_paper_gets_only_the_paper_view(): void
    {
        $request = \Illuminate\Http\Request::create('/admin/allowances/release/1/payout-list', 'GET', ['paper' => 1]);
        $response = (new \App\Http\Middleware\InjectPageLoader())->handle($request, fn () => response('<html><head></head><body><p>List</p></body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']));

        $this->assertStringContainsString('osca-paper-view.js', $response->getContent());
        $this->assertStringNotContainsString('osca-loader.js', $response->getContent());
    }
}
