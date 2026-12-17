<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Already made on a server where it ran before this fix: nothing to do.
        if (Schema::hasTable('admin_device_sessions')) {
            return;
        }

        Schema::create('admin_device_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->string('session_id', 191)->unique();
            $table->string('device_name', 190);
            $table->string('remember_token_hash', 64)->nullable()->unique();
            $table->timestamp('remembered_until')->nullable();
            // A default is needed: strict MariaDB/MySQL refuses a NOT NULL timestamp without one.
            $table->timestamp('last_activity')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['admin_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_device_sessions');
    }
};
