<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('senior_documents')) {
            return;
        }

        Schema::table('senior_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('senior_documents', 'document_category')) {
                $table->string('document_category', 50)->nullable()->after('doc_type');
            }
            if (!Schema::hasColumn('senior_documents', 'service_slug')) {
                $table->string('service_slug', 100)->nullable()->after('document_category');
            }
            if (!Schema::hasColumn('senior_documents', 'service_name')) {
                $table->string('service_name', 150)->nullable()->after('service_slug');
            }
            if (!Schema::hasIndex('senior_documents', ['senior_id', 'document_category'])) {
                $table->index(['senior_id', 'document_category']);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('senior_documents')) {
            return;
        }

        Schema::table('senior_documents', function (Blueprint $table) {
            if (Schema::hasIndex('senior_documents', ['senior_id', 'document_category'])) {
                $table->dropIndex(['senior_id', 'document_category']);
            }
            $columns = array_values(array_filter(
                ['document_category', 'service_slug', 'service_name'],
                fn (string $column) => Schema::hasColumn('senior_documents', $column)
            ));
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
