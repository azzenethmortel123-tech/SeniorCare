<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Announcements the MSWDO sends to OSCA (the Federation), which forwards them to the Barangay Presidents. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mswdo_announcements')) {
            return;
        }

        Schema::create('mswdo_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('message');
            $table->date('event_date')->nullable();
            $table->string('event_time', 5)->nullable();
            $table->string('venue', 150)->nullable();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->string('sent_by_name', 150)->nullable();
            $table->unsignedBigInteger('broadcast_id')->nullable();
            $table->timestamp('forwarded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mswdo_announcements');
    }
};
