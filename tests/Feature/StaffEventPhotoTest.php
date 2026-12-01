<?php

namespace Tests\Feature;

use App\Http\Controllers\StaffController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffEventPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('archived')->default(false);
            $table->string('approval_status')->default('approved');
            $table->timestamps();
        });
    }

    public function test_staff_can_upload_a_photo_for_an_ended_event_and_show_it_on_the_homepage(): void
    {
        Storage::fake('public');

        $eventId = DB::table('events')->insertGetId([
            'title' => 'Community Wellness Day',
            'date' => now()->subDay()->toDateString(),
            'description' => 'A health and wellness program for local seniors.',
            'archived' => 1,
            'approval_status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request = Request::create('/staff/events/' . $eventId . '/photo', 'POST');
        $request->files->set('photo', UploadedFile::fake()->create('wellness-day.jpg', 100, 'image/jpeg'));
        $response = app(StaffController::class)->uploadEventPhoto($request, $eventId);
        $this->assertSame(route('staff.events', ['archived' => 1]), $response->getTargetUrl());

        $photoPath = DB::table('events')->where('id', $eventId)->value('photo_path');
        $this->assertNotEmpty($photoPath);
        Storage::disk('public')->assertExists($photoPath);

        $homepage = view('welcome', [
            'eventHistory' => DB::table('events')
                ->where('approval_status', 'approved')
                ->where('archived', 1)
                ->whereNotNull('photo_path')
                ->get(),
        ])->render();

        $this->assertStringContainsString('Community Wellness Day', $homepage);
        $this->assertStringContainsString('A health and wellness program for local seniors.', $homepage);
        $this->assertStringContainsString(asset('storage/' . $photoPath), $homepage);
    }
}
