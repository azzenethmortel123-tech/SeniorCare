<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_applications')) {
            return;
        }

        if (!Schema::hasTable('service_application_status_logs')) {
            Schema::create('service_application_status_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('application_id');
                $table->string('from_step_status', 100)->nullable();
                $table->string('to_step_status', 100);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['application_id', 'created_at']);
                $table->foreign('application_id')
                    ->references('id')
                    ->on('service_applications')
                    ->onDelete('cascade');
            });
        }

        $applications = DB::table('service_applications')
            ->select('id', 'step_status', 'applied_at')
            ->get();

        foreach ($applications as $application) {
            if (!DB::table('service_application_status_logs')->where('application_id', $application->id)->exists()) {
                DB::table('service_application_status_logs')->insert([
                    'application_id' => $application->id,
                    'from_step_status' => null,
                    'to_step_status' => $application->step_status ?: 'Pending',
                    'note' => 'Initial application status',
                    'created_at' => $application->applied_at ?: now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_application_status_logs');
    }
};
