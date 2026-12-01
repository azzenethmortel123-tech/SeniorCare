<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('federation_broadcast_recipients')) {
            Schema::create('federation_broadcast_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('broadcast_id')->constrained('federation_broadcasts')->cascadeOnDelete();
                $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
                $table->unsignedBigInteger('notification_id')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamps();
                $table->unique(['broadcast_id', 'barangay_id'], 'fbr_broadcast_barangay_uq');
                $table->index(['barangay_id', 'acknowledged_at'], 'fbr_barangay_ack_idx');
            });
        } else {
            if (!Schema::hasIndex('federation_broadcast_recipients', ['broadcast_id', 'barangay_id'], 'unique')) {
                Schema::table('federation_broadcast_recipients', function (Blueprint $table) {
                    $table->unique(['broadcast_id', 'barangay_id'], 'fbr_broadcast_barangay_uq');
                });
            }
            if (!Schema::hasIndex('federation_broadcast_recipients', ['barangay_id', 'acknowledged_at'], 'index')) {
                Schema::table('federation_broadcast_recipients', function (Blueprint $table) {
                    $table->index(['barangay_id', 'acknowledged_at'], 'fbr_barangay_ack_idx');
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('federation_broadcast_recipients');
    }
};
