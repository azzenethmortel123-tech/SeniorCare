<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_applications')) {
            return;
        }

        Schema::table('service_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('service_applications', 'requirement_file_path')) {
                $table->string('requirement_file_path')->nullable()->after('remarks');
            }
            if (!Schema::hasColumn('service_applications', 'requirement_file_name')) {
                $table->string('requirement_file_name')->nullable()->after('requirement_file_path');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('service_applications')) {
            return;
        }

        Schema::table('service_applications', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('service_applications', 'requirement_file_path')) {
                $columns[] = 'requirement_file_path';
            }
            if (Schema::hasColumn('service_applications', 'requirement_file_name')) {
                $columns[] = 'requirement_file_name';
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
