<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ADMIN_ROLES = [
        'head_admin',
        'barangay_admin',
        'encoder',
        'staff',
        'system_admin',
        'mswdo_president',
        'federation_president',
    ];

    public function up(): void
    {
        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'role')) {
            $this->updateAdminRoleEnum(self::ADMIN_ROLES);
        }

        if (!Schema::hasTable('senior_list_reports')) {
            Schema::create('senior_list_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('submitted_by')->nullable();
                $table->string('submitted_by_name', 150);
                $table->string('title', 150);
                $table->unsignedInteger('senior_count');
                $table->json('filters')->nullable();
                $table->json('senior_snapshot');
                $table->timestamps();

                $table->index('created_at');
                $table->index('submitted_by');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_list_reports');

        if (Schema::hasTable('admins') && Schema::hasColumn('admins', 'role')) {
            $this->updateAdminRoleEnum([
                'head_admin',
                'barangay_admin',
                'encoder',
                'staff',
                'system_admin',
            ]);
        }
    }

    private function updateAdminRoleEnum(array $roles): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $enumValues = implode(',', array_map(
            static fn (string $role): string => "'" . str_replace("'", "''", $role) . "'",
            $roles
        ));

        DB::statement("ALTER TABLE admins MODIFY role ENUM({$enumValues}) NOT NULL");
    }
};
