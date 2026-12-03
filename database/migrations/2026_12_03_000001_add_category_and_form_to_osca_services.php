<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Services: a category for the senior Services page, and an optional downloadable form. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('osca_services')) {
            return;
        }
        Schema::table('osca_services', function (Blueprint $table) {
            if (!Schema::hasColumn('osca_services', 'category')) {
                $table->string('category', 20)->nullable()->after('office');
            }
            if (!Schema::hasColumn('osca_services', 'form_path')) {
                $table->string('form_path')->nullable()->after('description');
            }
            if (!Schema::hasColumn('osca_services', 'form_name')) {
                $table->string('form_name', 150)->nullable()->after('form_path');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('osca_services')) {
            return;
        }
        Schema::table('osca_services', function (Blueprint $table) {
            foreach (['category', 'form_path', 'form_name'] as $column) {
                if (Schema::hasColumn('osca_services', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
