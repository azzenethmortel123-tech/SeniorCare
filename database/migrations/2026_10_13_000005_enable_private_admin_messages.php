<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->unsignedBigInteger('senior_id')->nullable()->change();
            $table->string('recipient_role')->nullable()->change();
            $table->string('conversation_type', 20)->default('senior')->after('recipient_role');
            $table->unsignedBigInteger('admin_sender_id')->nullable();
            $table->string('admin_sender_source', 30)->nullable();
            $table->unsignedBigInteger('admin_recipient_id')->nullable();
            $table->string('admin_recipient_source', 30)->nullable();
            $table->index(['admin_sender_source', 'admin_sender_id'], 'conversations_admin_sender_index');
            $table->index(['admin_recipient_source', 'admin_recipient_id'], 'conversations_admin_recipient_index');
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('sender_source', 30)->nullable()->after('sender_id');
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn('sender_source');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_admin_sender_index');
            $table->dropIndex('conversations_admin_recipient_index');
            $table->dropColumn([
                'conversation_type',
                'admin_sender_id',
                'admin_sender_source',
                'admin_recipient_id',
                'admin_recipient_source',
            ]);
            $table->unsignedBigInteger('senior_id')->nullable(false)->change();
            $table->enum('recipient_role', ['head_admin', 'encoder', 'staff', 'barangay_admin'])->nullable(false)->change();
        });
    }
};
