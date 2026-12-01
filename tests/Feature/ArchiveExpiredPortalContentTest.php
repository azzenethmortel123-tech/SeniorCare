<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPortalController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ArchiveExpiredPortalContentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('event_barangays');
        Schema::dropIfExists('events');
        Schema::dropIfExists('announcements');

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->nullable();
            $table->date('date');
            $table->time('time')->nullable();
            $table->text('description')->nullable();
            $table->string('target_audience')->nullable();
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
        });
        Schema::create('event_barangays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('barangay_id');
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->nullable();
            $table->text('purpose')->nullable();
            $table->string('place')->nullable();
            $table->date('date');
            $table->time('time')->nullable();
            $table->string('audience')->nullable();
            $table->text('barangay_ids')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_scheduled_command_archives_only_approved_past_content(): void
    {
        $pastDate = today()->subDay()->toDateString();
        $today = today()->toDateString();
        $futureDate = today()->addDay()->toDateString();

        DB::table('events')->insert([
            ['title' => 'Past approved event', 'date' => $pastDate, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Past pending event', 'date' => $pastDate, 'approval_status' => 'pending', 'archived' => 0],
            ['title' => 'Today event', 'date' => $today, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Future event', 'date' => $futureDate, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Already archived event', 'date' => $pastDate, 'approval_status' => 'approved', 'archived' => 1],
        ]);
        DB::table('announcements')->insert([
            ['title' => 'Past approved announcement', 'date' => $pastDate, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Past pending announcement', 'date' => $pastDate, 'approval_status' => 'pending', 'archived' => 0],
            ['title' => 'Today announcement', 'date' => $today, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Future announcement', 'date' => $futureDate, 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Already archived announcement', 'date' => $pastDate, 'approval_status' => 'approved', 'archived' => 1],
        ]);

        Artisan::call('portal-content:archive-expired');

        $this->assertDatabaseHas('events', ['title' => 'Past approved event', 'archived' => 1]);
        $this->assertDatabaseHas('events', ['title' => 'Past pending event', 'archived' => 0]);
        $this->assertDatabaseHas('events', ['title' => 'Today event', 'archived' => 0]);
        $this->assertDatabaseHas('events', ['title' => 'Future event', 'archived' => 0]);
        $this->assertDatabaseHas('events', ['title' => 'Already archived event', 'archived' => 1]);

        $this->assertDatabaseHas('announcements', ['title' => 'Past approved announcement', 'archived' => 1]);
        $this->assertDatabaseHas('announcements', ['title' => 'Past pending announcement', 'archived' => 0]);
        $this->assertDatabaseHas('announcements', ['title' => 'Today announcement', 'archived' => 0]);
        $this->assertDatabaseHas('announcements', ['title' => 'Future announcement', 'archived' => 0]);
        $this->assertDatabaseHas('announcements', ['title' => 'Already archived announcement', 'archived' => 1]);
    }

    public function test_event_and_announcement_listing_actions_do_not_archive_records(): void
    {
        DB::table('events')->insert([
            'title' => 'Past approved event',
            'date' => today()->subDay()->toDateString(),
            'approval_status' => 'approved',
            'archived' => 0,
        ]);
        DB::table('announcements')->insert([
            'title' => 'Past approved announcement',
            'date' => today()->subDay()->toDateString(),
            'approval_status' => 'approved',
            'archived' => 0,
        ]);

        $controller = app(AdminPortalController::class);
        $controller->events(Request::create('/head_admin/events', 'GET'));
        $controller->announcements(Request::create('/head_admin/announcements', 'GET'));

        $this->assertDatabaseHas('events', ['title' => 'Past approved event', 'archived' => 0]);
        $this->assertDatabaseHas('announcements', ['title' => 'Past approved announcement', 'archived' => 0]);
    }
}
