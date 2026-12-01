<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['announcements', 'events'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'approval_status')) {
                    $table->string('approval_status', 20)->default('approved');
                }
                if (!Schema::hasColumn($tableName, 'submitted_by')) {
                    $table->unsignedBigInteger('submitted_by')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'reviewed_by')) {
                    $table->unsignedBigInteger('reviewed_by')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['events', 'announcements'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $columns = array_values(array_filter(
                    ['approval_status', 'submitted_by', 'reviewed_by', 'reviewed_at'],
                    fn ($column) => Schema::hasColumn($tableName, $column)
                ));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
