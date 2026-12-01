<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - A photo of the death or transfer document on a Barangay report.
 * - The help desk: tickets from seniors (with a random ticket number they can track) and the
 *   replies of the Support agent or the System Admin.
 * - The Support agent role.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('senior_archive_requests') && !Schema::hasColumn('senior_archive_requests', 'proof_document_path')) {
            Schema::table('senior_archive_requests', function (Blueprint $table) {
                $table->string('proof_document_path')->nullable();
            });
        }

        if (!Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_no', 20)->unique();
                $table->unsignedBigInteger('senior_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('osca_id_no', 80)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('category', 30)->default('inquiry');
                $table->text('message');
                $table->string('source', 20)->default('portal');
                $table->unsignedBigInteger('application_id')->nullable();
                $table->string('status', 20)->default('open')->index();
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->timestamp('escalated_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_ticket_messages')) {
            Schema::create('support_ticket_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
                $table->string('author_type', 20);
                $table->unsignedBigInteger('author_id')->nullable();
                $table->string('author_name', 150)->nullable();
                $table->text('body');
                $table->boolean('internal')->default(false);
                $table->string('sent_via', 20)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        // admins.role is an ENUM on MySQL: add the Support agent (and the Treasurer, if still missing).
        if (Schema::hasTable('admins') && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM admins WHERE Field = 'role'");
            if ($column && str_starts_with(strtolower($column->Type), 'enum(') && !str_contains(strtolower($column->Type), "'support_agent'")) {
                DB::statement("ALTER TABLE admins MODIFY role ENUM('head_admin','barangay_admin','encoder','staff','system_admin','mswdo_president','federation_president','lgu_admin','treasurer','support_agent') NOT NULL");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
        if (Schema::hasTable('senior_archive_requests') && Schema::hasColumn('senior_archive_requests', 'proof_document_path')) {
            Schema::table('senior_archive_requests', fn (Blueprint $table) => $table->dropColumn('proof_document_path'));
        }
    }
};
