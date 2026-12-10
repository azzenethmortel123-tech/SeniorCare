<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flags on uploaded requirements (App\Services\DocumentFlags): what the upload check was unsure of, and the
 * admin's own flag (suspicious, wrong ID, not an ID). senior_documents.file_hash finds the same file
 * used by another senior.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_applications') && !Schema::hasColumn('service_applications', 'document_flags')) {
            Schema::table('service_applications', function (Blueprint $table) {
                $table->text('document_flags')->nullable();
            });
        }
        if (Schema::hasTable('senior_documents') && !Schema::hasColumn('senior_documents', 'file_hash')) {
            Schema::table('senior_documents', function (Blueprint $table) {
                $table->string('file_hash', 40)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('service_applications', 'document_flags')) {
            Schema::table('service_applications', fn (Blueprint $table) => $table->dropColumn('document_flags'));
        }
        if (Schema::hasColumn('senior_documents', 'file_hash')) {
            Schema::table('senior_documents', function (Blueprint $table) {
                $table->dropIndex(['file_hash']);
                $table->dropColumn('file_hash');
            });
        }
    }
};
