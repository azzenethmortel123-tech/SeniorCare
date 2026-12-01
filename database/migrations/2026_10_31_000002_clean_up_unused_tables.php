<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database housekeeping:
 *  - drops tables nothing in the app uses anymore (only when they are empty);
 *  - removes the face-login columns (face login was removed);
 *  - clears expired sessions and cache rows.
 */
return new class extends Migration
{
    /** Tables with no remaining code that reads or writes them. */
    private const UNUSED_TABLES = ['activity_logs', 'requirements'];

    public function up(): void
    {
        foreach (self::UNUSED_TABLES as $table) {
            // Never drop a table that still holds rows.
            if (Schema::hasTable($table) && DB::table($table)->count() === 0) {
                Schema::disableForeignKeyConstraints();
                Schema::drop($table);
                Schema::enableForeignKeyConstraints();
            }
        }

        foreach (['face_descriptor', 'biometric_consent_at'] as $column) {
            if (Schema::hasColumn('seniors', $column)) {
                Schema::table('seniors', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        if (Schema::hasTable('sessions')) {
            $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();
            DB::table('sessions')->where('last_activity', '<', $cutoff)->delete();
        }

        if (Schema::hasTable('cache')) {
            DB::table('cache')->where('expiration', '<', now()->getTimestamp())->delete();
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->enum('actor_type', ['admin', 'barangay_admin', 'senior']);
                $table->unsignedBigInteger('actor_id');
                $table->string('role', 50)->nullable();
                $table->string('action', 100);
                $table->text('details')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->index(['actor_type', 'actor_id'], 'actor_idx');
            });
        }

        if (!Schema::hasTable('requirements')) {
            Schema::create('requirements', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('service_id')->nullable();
                $table->text('requirement')->nullable();
                $table->enum('required_for', [
                    'Beneficiary', 'Representative-Sick', 'Representative-Deceased',
                    'Representative-Relocated', 'Provincial Incentive', 'Municipal Incentive',
                ]);
                $table->string('copies_needed', 50)->nullable();
                $table->timestamps();
            });
        }
    }
};
