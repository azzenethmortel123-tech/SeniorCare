<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('senior_archive_requests')) {
            Schema::table('senior_archive_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('senior_archive_requests', 'federation_forwarded_by')) {
                    $table->unsignedBigInteger('federation_forwarded_by')->nullable();
                }
                if (!Schema::hasColumn('senior_archive_requests', 'federation_forwarded_at')) {
                    $table->timestamp('federation_forwarded_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('federation_broadcasts')) {
            Schema::create('federation_broadcasts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->string('title', 150);
                $table->text('message');
                $table->unsignedInteger('recipient_count')->default(0);
                $table->timestamp('created_at')->useCurrent();
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('federation_broadcasts');

        if (Schema::hasTable('senior_archive_requests')) {
            Schema::table('senior_archive_requests', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('senior_archive_requests', 'federation_forwarded_by')) {
                    $columns[] = 'federation_forwarded_by';
                }
                if (Schema::hasColumn('senior_archive_requests', 'federation_forwarded_at')) {
                    $columns[] = 'federation_forwarded_at';
                }
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
