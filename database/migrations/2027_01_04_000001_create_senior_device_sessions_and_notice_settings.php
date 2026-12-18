<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Senior Account Settings: the devices a senior is signed in on (so they can sign one out),
 * and whether general notices also come by email or SMS. Both notice switches start on,
 * so nothing changes for seniors until they turn one off.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('senior_device_sessions')) {
            Schema::create('senior_device_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('senior_id');
                $table->string('session_id', 255)->nullable();
                $table->string('device_name', 120);
                $table->timestamp('last_activity')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->index(['senior_id', 'revoked_at']);
            });
        }

        if (Schema::hasTable('seniors')) {
            Schema::table('seniors', function (Blueprint $table) {
                if (! Schema::hasColumn('seniors', 'notify_email')) {
                    $table->boolean('notify_email')->default(true);
                }
                if (! Schema::hasColumn('seniors', 'notify_sms')) {
                    $table->boolean('notify_sms')->default(true);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_device_sessions');

        if (Schema::hasTable('seniors')) {
            foreach (['notify_email', 'notify_sms'] as $column) {
                if (Schema::hasColumn('seniors', $column)) {
                    Schema::table('seniors', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }
};
