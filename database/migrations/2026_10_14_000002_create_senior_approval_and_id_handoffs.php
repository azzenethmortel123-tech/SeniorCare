<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications') && !Schema::hasColumn('notifications', 'recipient_barangay_id')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('recipient_barangay_id')->nullable()->index();
            });
        }

        if (!Schema::hasTable('senior_id_handoffs')) {
            Schema::create('senior_id_handoffs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('senior_id')->nullable()->unique();
                $table->timestamp('federation_notified_at')->nullable();
                $table->timestamp('barangay_notified_at')->nullable();
                $table->timestamp('senior_notified_at')->nullable();
                $table->timestamps();
            });

            $highestNumericId = 0;
            if (Schema::hasTable('seniors')) {
                foreach (DB::table('seniors')->whereNotNull('osca_id_no')->pluck('osca_id_no') as $existingId) {
                    if (preg_match('/^\d+$/', (string) $existingId)) {
                        $highestNumericId = max($highestNumericId, (int) $existingId);
                    }
                }
            }

            if ($highestNumericId > 0) {
                DB::table('senior_id_handoffs')->insert([
                    'id' => $highestNumericId,
                    'senior_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('senior_id_handoffs')->where('id', $highestNumericId)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_id_handoffs');

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'recipient_barangay_id')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex(['recipient_barangay_id']);
                $table->dropColumn('recipient_barangay_id');
            });
        }
    }
};
