<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorChatReadReceiptTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['chat_messages', 'conversations', 'admins', 'seniors'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->string('account_claim_status')->default('active');
        });

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable();
            $table->string('full_name')->nullable();
            $table->string('role')->nullable();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('recipient_role');
            $table->string('conversation_type')->default('senior');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->string('sender_type');
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('sender_source')->nullable();
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'status' => 'Approved', 'active' => 1, 'account_claim_status' => 'active'],
            ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Cruz', 'status' => 'Approved', 'active' => 1, 'account_claim_status' => 'active'],
        ]);
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'head',
            'full_name' => 'OSCA Head',
            'role' => 'head_admin',
        ]);
        DB::table('conversations')->insert([
            ['id' => 11, 'senior_id' => 1, 'recipient_role' => 'head_admin', 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['id' => 22, 'senior_id' => 2, 'recipient_role' => 'head_admin', 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('chat_messages')->insert([
            ['id' => 1, 'conversation_id' => 11, 'sender_type' => 'admin', 'sender_id' => 1, 'sender_source' => 'admins', 'body' => 'Inbound reply', 'is_read' => 0, 'created_at' => now()],
            ['id' => 2, 'conversation_id' => 11, 'sender_type' => 'senior', 'sender_id' => 1, 'sender_source' => null, 'body' => 'Outgoing message', 'is_read' => 0, 'created_at' => now()],
            ['id' => 3, 'conversation_id' => 22, 'sender_type' => 'admin', 'sender_id' => 1, 'sender_source' => 'admins', 'body' => 'Another senior reply', 'is_read' => 0, 'created_at' => now()],
        ]);
    }

    public function test_senior_conversation_get_is_read_only_and_post_marks_only_own_inbound_messages(): void
    {
        $session = ['senior_id' => 1];

        $this->withSession($session)
            ->get(route('senior.chat.show', 11))
            ->assertOk()
            ->assertSee('Inbound reply');
        $this->assertDatabaseHas('chat_messages', ['id' => 1, 'is_read' => 0]);
        $this->assertDatabaseHas('chat_messages', ['id' => 2, 'is_read' => 0]);

        $this->withSession($session)
            ->post(route('senior.chat.read', 11))
            ->assertRedirect(route('senior.chat.show', ['id' => 11, 'read_receipt' => 1]));
        $this->assertDatabaseHas('chat_messages', ['id' => 1, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => 2, 'is_read' => 0]);
        $this->assertDatabaseHas('chat_messages', ['id' => 3, 'is_read' => 0]);

        $this->withSession($session)
            ->post(route('senior.chat.read', 22))
            ->assertNotFound();
        $this->assertDatabaseHas('chat_messages', ['id' => 3, 'is_read' => 0]);
    }
}
