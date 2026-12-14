<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\SeniorIdHandoffController;
use Tests\TestCase;

class BarangayFloatingChatAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml forces SQLite :memory:; reset only these isolated chat fixture tables.
        Schema::disableForeignKeyConstraints();
        foreach ([
            'notifications',
            'senior_id_handoffs',
            'sitio_zones',
            'barangays',
            'chat_messages',
            'conversations',
            'seniors',
            'barangay_admin_accounts',
            'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('sitio_zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('name');
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
        });
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->string('recipient_role')->nullable();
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
        Schema::create('senior_id_handoffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->timestamp('barangay_notified_at')->nullable();
            $table->timestamp('id_ready_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('barangays')->insert([
            ['id' => 10, 'name' => 'Old Barangay'],
            ['id' => 20, 'name' => 'Current Barangay'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 5,
            'barangay_id' => 10,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 10, 'first_name' => 'Ana', 'last_name' => 'Able', 'status' => 'Approved', 'active' => 1],
            ['id' => 2, 'barangay_id' => 20, 'first_name' => 'Ben', 'last_name' => 'Baker', 'status' => 'Approved', 'active' => 1],
        ]);
    }

    public function test_barangay_admin_can_start_list_open_and_reply_to_same_barangay_conversations(): void
    {
        $this->asBarangayAdmin();

        $start = $this->postJson(route('admin.chat.api.start'), [
            'senior_id' => 1,
            'body' => 'Hello Ana',
        ])->assertOk()
            ->assertJsonPath('ok', true);
        $conversationId = $start->json('conversation_id');

        $this->getJson(route('admin.chat.api.list'))
            ->assertOk()
            ->assertJsonPath('conversations.0.senior_name', 'Able, Ana');

        $this->getJson(route('admin.chat.api.seniors'))
            ->assertOk()
            ->assertJsonPath('seniors.0.id', 1);

        $this->getJson(route('admin.chat.api.show', $conversationId))
            ->assertOk()
            ->assertJsonPath('senior_name', 'Able, Ana');
        $adminMessageId = DB::table('chat_messages')
            ->where('conversation_id', $conversationId)
            ->value('id');
        $seniorMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Unread senior message',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $this->getJson(route('admin.chat.api.show', $conversationId))
            ->assertOk();
        $this->assertDatabaseHas('chat_messages', ['id' => $seniorMessageId, 'is_read' => 0]);

        $this->postJson(route('admin.chat.api.read', $conversationId))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('marked_read', 1);
        $this->assertDatabaseHas('chat_messages', ['id' => $seniorMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $adminMessageId, 'is_read' => 0]);

        $this->postJson(route('admin.chat.api.read', $conversationId))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('marked_read', 0);
        $this->assertDatabaseHas('chat_messages', ['id' => $seniorMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $adminMessageId, 'is_read' => 0]);

        $this->postJson(route('admin.chat.api.reply', $conversationId), [
            'body' => 'Reply to Ana',
        ])->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversationId,
            'body' => 'Reply to Ana',
        ]);
    }

    public function test_unauthorized_admin_role_cannot_mark_api_messages_read(): void
    {
        DB::table('admins')->insert([
            'id' => 9,
            'role' => 'system_admin',
            'active' => 1,
        ]);
        $conversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'head_admin',
            'last_message_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $messageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Unread message for another admin role',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->withSession([
            'admin_id' => 9,
            'account_source' => 'admins',
            'role' => 'system_admin',
        ])->postJson(route('admin.chat.api.read', $conversationId))
            ->assertForbidden();

        $this->assertDatabaseHas('chat_messages', [
            'id' => $messageId,
            'is_read' => 0,
        ]);
    }

    public function test_barangay_admin_cannot_start_a_conversation_using_a_forged_other_barangay_senior_id(): void
    {
        $this->asBarangayAdmin();

        $this->postJson(route('admin.chat.api.start'), [
            'senior_id' => 2,
            'body' => 'Unauthorized message',
        ])->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);

        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_barangay_admin_cannot_open_or_reply_to_a_forged_other_barangay_conversation_id(): void
    {
        $conversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 2,
            'recipient_role' => 'barangay_admin',
            'last_message_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $wrongRecipientConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'encoder',
            'last_message_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $forgedConversationMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'senior',
            'sender_id' => 2,
            'body' => 'Cross-Barangay unread message',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $wrongRecipientMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $wrongRecipientConversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Wrong-recipient unread message',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $this->asBarangayAdmin();

        $this->getJson(route('admin.chat.api.show', $conversationId))
            ->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);

        $this->postJson(route('admin.chat.api.reply', $conversationId), [
            'body' => 'Unauthorized reply',
        ])->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);

        $this->postJson(route('admin.chat.api.reply', $wrongRecipientConversationId), [
            'body' => 'Wrong recipient role',
        ])->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);

        $this->postJson(route('admin.chat.api.read', $conversationId))
            ->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);
        $this->postJson(route('admin.chat.api.read', $wrongRecipientConversationId))
            ->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);
        $this->postJson(route('admin.chat.api.read', 999999))
            ->assertNotFound()
            ->assertExactJson(['error' => 'Not found']);

        $this->assertDatabaseHas('chat_messages', ['id' => $forgedConversationMessageId, 'is_read' => 0]);
        $this->assertDatabaseHas('chat_messages', ['id' => $wrongRecipientMessageId, 'is_read' => 0]);
    }

    public function test_current_persisted_barangay_assignment_overrides_stale_session_scope(): void
    {
        DB::table('barangay_admin_accounts')->where('id', 5)->update(['barangay_id' => 20]);
        $otherBarangayConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'barangay_admin',
            'last_message_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $assignedBarangayConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 2,
            'recipient_role' => 'barangay_admin',
            'last_message_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $formerAssignmentMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $otherBarangayConversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Unread in former assignment',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $currentAssignmentMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $assignedBarangayConversationId,
            'sender_type' => 'senior',
            'sender_id' => 2,
            'body' => 'Unread in current assignment',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $this->asBarangayAdmin(10);

        $this->post(route('admin.chat.read', $otherBarangayConversationId))
            ->assertForbidden();
        $this->assertDatabaseHas('chat_messages', ['id' => $formerAssignmentMessageId, 'is_read' => 0]);
        $this->post(route('admin.chat.read', $assignedBarangayConversationId))
            ->assertRedirect(route('admin.chat.show', [
                'id' => $assignedBarangayConversationId,
                'read_receipt' => 1,
            ]));
        $this->assertDatabaseHas('chat_messages', ['id' => $currentAssignmentMessageId, 'is_read' => 1]);

        $this->getJson(route('admin.chat.api.seniors'))
            ->assertOk()
            ->assertJsonCount(1, 'seniors')
            ->assertJsonPath('seniors.0.id', 2);

        $this->getJson(route('admin.chat.api.list'))
            ->assertOk()
            ->assertJsonCount(1, 'conversations')
            ->assertJsonPath('conversations.0.id', $assignedBarangayConversationId);

        $this->postJson(route('admin.chat.api.start'), [
            'senior_id' => 1,
            'body' => 'Use stale scope',
        ])->assertNotFound();

        $this->postJson(route('admin.chat.api.reply', $otherBarangayConversationId), [
            'body' => 'Reply through stale scope',
        ])->assertNotFound();
        $this->postJson(route('admin.chat.api.read', $otherBarangayConversationId))
            ->assertNotFound();
        $this->assertDatabaseHas('chat_messages', ['id' => $formerAssignmentMessageId, 'is_read' => 0]);

        $this->postJson(route('admin.chat.api.reply', $assignedBarangayConversationId), [
            'body' => 'Reply within assigned Barangay',
        ])->assertOk()
            ->assertJsonPath('ok', true);

        DB::table('chat_messages')->where('id', $currentAssignmentMessageId)->update(['is_read' => 0]);
        $this->postJson(route('admin.chat.api.read', $assignedBarangayConversationId))
            ->assertOk()
            ->assertJsonPath('marked_read', 1);
        $this->assertDatabaseHas('chat_messages', ['id' => $currentAssignmentMessageId, 'is_read' => 1]);
    }

    public function test_barangay_portal_context_and_registration_action_use_the_current_assignment(): void
    {
        DB::table('barangay_admin_accounts')->where('id', 5)->update(['barangay_id' => 20]);
        $this->asBarangayAdmin(10);

        $view = app(BarangayController::class)->registerSenior();

        $this->assertSame(20, (int) $view->getData()['lockedBarangayId']);
        $this->assertSame('Current Barangay', $view->getData()['lockedBarangayName']);

        $this->post(route('barangay.seniors.status', 1), [
            'status' => 'Interview',
        ])->assertNotFound();

        $this->assertSame(20, (int) session('barangay_id'));
    }

    public function test_legacy_chat_reply_uses_current_assignment_after_reassignment(): void
    {
        DB::table('barangay_admin_accounts')->where('id', 5)->update(['barangay_id' => 20]);
        $oldConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'barangay_admin',
            'conversation_type' => 'senior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $currentConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 2,
            'recipient_role' => 'barangay_admin',
            'conversation_type' => 'senior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->asBarangayAdmin(10);

        $this->post(route('admin.chat.reply', $oldConversationId), [
            'body' => 'Former Barangay reply',
        ])->assertForbidden();

        $this->assertDatabaseCount('chat_messages', 0);

        $this->post(route('admin.chat.reply', $currentConversationId), [
            'body' => 'Current Barangay reply',
        ])->assertRedirect();

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $currentConversationId,
            'body' => 'Current Barangay reply',
        ]);
    }

    public function test_handoff_list_and_collection_are_limited_to_the_current_assignment(): void
    {
        DB::table('barangay_admin_accounts')->where('id', 5)->update(['barangay_id' => 20]);
        DB::table('senior_id_handoffs')->insert([
            ['id' => 101, 'senior_id' => 1, 'id_ready_at' => now()],
            ['id' => 102, 'senior_id' => 2, 'id_ready_at' => now()],
        ]);
        $this->asBarangayAdmin(10);

        $view = app(SeniorIdHandoffController::class)->barangayNotifications();
        $handoffs = $view->getData()['handoffs'];
        $this->assertCount(1, $handoffs);
        $this->assertSame(2, (int) $handoffs->first()->senior_id);

        $this->post(route('barangay.seniors.id_collected', 1))
            ->assertNotFound();
        $this->assertDatabaseHas('senior_id_handoffs', [
            'id' => 101,
            'collected_at' => null,
        ]);

        $this->post(route('barangay.seniors.id_collected', 2))
            ->assertRedirect(route('barangay.id_notifications'));
        $this->assertDatabaseMissing('senior_id_handoffs', [
            'id' => 102,
            'collected_at' => null,
        ]);
    }

    public function test_notification_actions_do_not_use_a_stale_barangay_scope(): void
    {
        DB::table('barangay_admin_accounts')->where('id', 5)->update(['barangay_id' => 20]);
        DB::table('notifications')->insert([
            [
                'id' => 1,
                'recipient_type' => 'admin',
                'recipient_role' => 'barangay_admin',
                'recipient_barangay_id' => 10,
                'type' => 'test',
                'title' => 'Former Barangay',
                'message' => 'Former scope',
                'link' => null,
                'is_read' => 0,
            ],
            [
                'id' => 2,
                'recipient_type' => 'admin',
                'recipient_role' => 'barangay_admin',
                'recipient_barangay_id' => 20,
                'type' => 'test',
                'title' => 'Current Barangay',
                'message' => 'Current scope',
                'link' => '/barangay/seniors',
                'is_read' => 0,
            ],
            [
                'id' => 3,
                'recipient_type' => 'admin',
                'recipient_role' => 'encoder',
                'recipient_barangay_id' => 20,
                'type' => 'test',
                'title' => 'Wrong role',
                'message' => 'Not for this role',
                'link' => null,
                'is_read' => 0,
            ],
        ]);
        $this->asBarangayAdmin(10);

        $this->get(route('admin.notifications.open', 1))
            ->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id' => 1, 'is_read' => 0]);

        $this->get(route('admin.notifications.open', 2))
            ->assertRedirect('/barangay/seniors');
        $this->assertDatabaseHas('notifications', ['id' => 2, 'is_read' => 1]);

        $this->post(route('admin.notifications.mark_one_read', 2))
            ->assertRedirect('/barangay/seniors');
        $this->assertDatabaseHas('notifications', ['id' => 2, 'is_read' => 1]);
        $this->post(route('admin.notifications.mark_one_read', 3))
            ->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id' => 3, 'is_read' => 0]);
        $this->post(route('admin.notifications.mark_one_read', 999999))
            ->assertNotFound();

        DB::table('notifications')->where('is_read', 0)->update(['is_read' => 0]);
        $this->post(route('admin.notifications.mark_read'))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', ['id' => 1, 'is_read' => 0]);
        $this->assertDatabaseHas('notifications', ['id' => 2, 'is_read' => 1]);
    }

    private function asBarangayAdmin(int $staleSessionBarangayId = 10): void
    {
        $this->withSession([
            'admin_id' => 5,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => $staleSessionBarangayId,
        ]);
    }
}
