<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Family access: one family member per senior can sign in to the senior's portal
 * (view, apply, RSVP) after the senior's Barangay approves the request.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The family member's phone or computer shows in the senior's device list and is signed out with the access.
        if (Schema::hasTable('senior_device_sessions') && !Schema::hasColumn('senior_device_sessions', 'family_account_id')) {
            Schema::table('senior_device_sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('family_account_id')->nullable()->index();
            });
        }
        if (Schema::hasTable('senior_family_accounts')) {
            return;
        }

        Schema::create('senior_family_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->index();
            $table->string('full_name', 150);
            $table->string('relation', 40);
            $table->string('phone', 20)->nullable();
            // Unique among pending and approved requests only (checked in the app): a rejected name can be used again.
            $table->string('username', 60)->index();
            $table->string('password');
            // pending, approved, rejected, revoked
            $table->string('status', 12)->default('pending')->index();
            $table->string('review_note', 255)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->string('reviewed_by_name', 150)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_family_accounts');
        if (Schema::hasColumn('senior_device_sessions', 'family_account_id')) {
            Schema::table('senior_device_sessions', function (Blueprint $table) {
                $table->dropIndex(['family_account_id']);
                $table->dropColumn('family_account_id');
            });
        }
    }
};
