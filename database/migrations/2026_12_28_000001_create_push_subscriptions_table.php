<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phones and computers that turned on push notifications (the bell, even when the site is closed).
 * Owner: a senior, an admin (admins table) or a barangay admin (barangay_admin_accounts).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('push_subscriptions')) {
            return;
        }
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 20); // senior | admin | barangay_admin
            $table->unsignedBigInteger('owner_id');
            $table->string('role', 40)->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->index(['owner_type', 'owner_id']);
            $table->index(['owner_type', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
