<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\EncoderController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PortalContentListFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->date('date');
            $t->boolean('archived')->default(0);
            $t->text('description')->nullable();
            $t->string('target_audience')->default('Panglahatan');
            $t->string('category')->nullable();
            $t->string('approval_status')->default('approved');
            $t->timestamps();
        });
        Schema::create('event_barangays', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('event_id'), $t->unsignedBigInteger('barangay_id'), $t->timestamp('created_at')->nullable()]);
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('purpose');
            $t->string('place');
            $t->date('date');
            $t->time('time');
            $t->string('audience')->nullable();
            $t->boolean('archived')->default(0);
            $t->string('category')->nullable();
            $t->string('approval_status')->default('approved');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type')->nullable();
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->string('link')->nullable();
            $t->boolean('is_read')->default(0);
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->date('birthdate')->nullable();
            $t->boolean('active')->default(1);
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('status')->nullable();
        });
        Schema::create('senior_birthday_incentives', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->integer('year'), $t->string('status')->nullable()]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('events')->insert([
            ['id' => 1, 'title' => 'Medical Mission', 'date' => now()->addDays(3)->toDateString(), 'approval_status' => 'pending', 'target_audience' => 'Seniors', 'category' => null, 'description' => 'Libreng check-up'],
            ['id' => 2, 'title' => 'Zumba', 'date' => now()->toDateString(), 'approval_status' => 'approved', 'target_audience' => 'Panglahatan', 'category' => null, 'description' => null],
        ]);
        DB::table('event_barangays')->insert(['event_id' => 1, 'barangay_id' => 1]);
        DB::table('announcements')->insert([
            ['title' => 'Pension Payout', 'purpose' => 'Kunin ang pension', 'place' => 'Covered Court', 'date' => now()->addDay()->toDateString(), 'time' => '09:00:00', 'audience' => 'Seniors', 'approval_status' => 'pending'],
            ['title' => 'Meeting', 'purpose' => 'Officers meeting', 'place' => 'OSCA Office', 'date' => now()->subDay()->toDateString(), 'time' => '14:00:00', 'audience' => 'Officers', 'approval_status' => 'approved'],
        ]);
        view()->share('errors', new ViewErrorBag());
    }

    public function test_head_announcements_renders_with_filters(): void
    {
        session(['admin_id' => 1, 'role' => 'head_admin']);
        $html = app(AdminPortalController::class)->announcements(Request::create('/head_admin/announcements', 'GET'))->render();
        $this->assertStringContainsString('Announcements for Review', $html);
        $this->assertStringContainsString('Pension Payout', $html);

        $filtered = app(AdminPortalController::class)->announcements(Request::create('/head_admin/announcements', 'GET', ['status' => 'approved', 'audience' => 'Officers', 'period' => 'past']))->render();
        $this->assertStringContainsString('Meeting', $filtered);
        $this->assertStringNotContainsString('Pension Payout', $filtered);
    }

    public function test_encoder_events_renders_with_filters_and_unassigned_count(): void
    {
        session(['admin_id' => 2, 'role' => 'encoder']);
        $view = app(EncoderController::class)->events(Request::create('/admin/encoder/events', 'GET'));
        $this->assertSame(1, $view->getData()['stats']['unassigned']);
        $html = $view->render();
        $this->assertStringContainsString('Medical Mission', $html);

        $unassigned = app(EncoderController::class)->events(Request::create('/admin/encoder/events', 'GET', ['coverage' => 'unassigned', 'period' => 'today']))->render();
        $this->assertStringContainsString('Zumba', $unassigned);
        $this->assertStringNotContainsString('Medical Mission</span>', $unassigned);
    }

    public function test_encoder_announcements_renders_with_filters(): void
    {
        session(['admin_id' => 2, 'role' => 'encoder']);
        $html = app(EncoderController::class)->announcements(Request::create('/admin/encoder/announcements', 'GET', ['status' => 'pending']))->render();
        $this->assertStringContainsString('Pension Payout', $html);
        $this->assertStringNotContainsString('Officers meeting', $html);
    }
}
