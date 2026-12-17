<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The number cards on top of a page open the same list, filtered. */
class ClickableStatCardsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', fn ($t) => [$t->id(), $t->string('name')]);
        Schema::create('admins', function ($t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('role');
            $t->boolean('active')->default(true);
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
        Schema::create('events', function ($t) {
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->date('date');
            $t->string('target_audience')->nullable();
            $t->string('approval_status')->default('approved');
            $t->timestamp('federation_forwarded_at')->nullable();
            $t->boolean('archived')->default(false);
        });
        Schema::create('event_barangays', fn ($t) => [$t->id(), $t->unsignedBigInteger('event_id'), $t->unsignedBigInteger('barangay_id')]);

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 7, 'username' => 'alca', 'full_name' => 'Alcadesma Admin', 'role' => 'barangay_admin', 'status' => 'Active', 'barangay_id' => 1]);
    }

    private function asBarangay()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 7, 'account_source' => 'barangay_admin', 'barangay_id' => 1, 'full_name' => 'Alcadesma Admin']);
    }

    private function event(string $title, string $date, bool $archived = false, ?int $onlyBarangay = null): void
    {
        $id = DB::table('events')->insertGetId([
            'title' => $title, 'date' => $date, 'archived' => $archived,
            'approval_status' => 'approved', 'federation_forwarded_at' => now(),
        ]);
        if ($onlyBarangay) {
            DB::table('event_barangays')->insert(['event_id' => $id, 'barangay_id' => $onlyBarangay]);
        }
    }

    public function test_barangay_event_cards_count_and_open_the_same_list(): void
    {
        $this->event('Wellness Day Today', now()->toDateString());
        $this->event('Zumba Next Week', now()->addWeek()->toDateString());
        $this->event('Old Assembly', now()->subYear()->toDateString(), true);
        $this->event('Bato Only Meeting', now()->addDays(2)->toDateString(), false, 2);

        $this->asBarangay()->get(route('barangay.events'))->assertOk()
            ->assertSee(route('barangay.events', ['show' => 'today']), false)
            ->assertSee('Wellness Day Today')->assertSee('Zumba Next Week')
            ->assertDontSee('Old Assembly')->assertDontSee('Bato Only Meeting')
            ->assertViewHas('stats', ['total' => 2, 'upcoming' => 2, 'today' => 1, 'archived' => 1]);

        $this->asBarangay()->get(route('barangay.events', ['show' => 'today']))->assertOk()
            ->assertSee('Wellness Day Today')->assertDontSee('Zumba Next Week');

        $this->asBarangay()->get(route('barangay.events', ['show' => 'archived']))->assertOk()
            ->assertSee('Old Assembly')->assertDontSee('Wellness Day Today');
    }

    public function test_service_stage_cards_link_to_the_filtered_list(): void
    {
        $html = view('partials.service_board.stats', [
            'totals' => ['processing' => 3, 'claimed' => 2, 'rejected' => 1],
            'stage' => 'claimed',
            'stageUrl' => fn ($key) => route('barangay.applications.service', ['service' => 'all', 'stage' => $key]),
        ])->render();

        foreach (['processing', 'claimed', 'rejected'] as $stage) {
            $this->assertStringContainsString(e(route('barangay.applications.service', ['service' => 'all', 'stage' => $stage])), $html);
        }
        $this->assertSame(1, substr_count($html, 'is-current'));

        // Without a link the cards stay plain, as before.
        $plain = view('partials.service_board.stats', ['totals' => ['processing' => 3]])->render();
        $this->assertStringNotContainsString('<a ', $plain);
    }
}
