<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminPrivateMessagingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);

        foreach (['chat_messages', 'conversations', 'seniors', 'admins', 'barangay_admin_accounts'] as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }

        DB::statement('CREATE TABLE admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(255),
            full_name VARCHAR(255),
            role VARCHAR(50),
            active INTEGER DEFAULT 1
        )');
        DB::statement('CREATE TABLE barangay_admin_accounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(255),
            brgy_staff_name VARCHAR(255),
            role VARCHAR(50),
            status VARCHAR(30),
            archived_at DATETIME
        )');
        DB::statement('CREATE TABLE seniors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            first_name VARCHAR(255),
            last_name VARCHAR(255),
            birthdate DATE NULL,
            status VARCHAR(30),
            active INTEGER,
            is_deceased INTEGER,
            barangay_id INTEGER
        )');
        DB::statement('CREATE TABLE senior_birthday_incentives (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            year INTEGER,
            status VARCHAR(30)
        )');
        DB::statement('CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            recipient_type VARCHAR(30),
            recipient_role VARCHAR(50) NULL,
            recipient_barangay_id INTEGER NULL,
            title VARCHAR(255),
            message TEXT NULL,
            link VARCHAR(255) NULL,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME NULL
        )');
        DB::statement('CREATE TABLE conversations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NULL,
            recipient_role VARCHAR(50) NULL,
            conversation_type VARCHAR(20) DEFAULT "senior",
            admin_sender_id INTEGER NULL,
            admin_sender_source VARCHAR(30) NULL,
            admin_recipient_id INTEGER NULL,
            admin_recipient_source VARCHAR(30) NULL,
            last_message_at DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');
        DB::statement('CREATE TABLE chat_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            conversation_id INTEGER,
            sender_type VARCHAR(30),
            sender_id INTEGER,
            sender_source VARCHAR(30) NULL,
            body TEXT,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME
        )');

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head One', 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'staff', 'full_name' => 'Staff Two', 'role' => 'staff', 'active' => 1],
            ['id' => 3, 'username' => 'encoder', 'full_name' => 'Encoder Three', 'role' => 'encoder', 'active' => 1],
            ['id' => 4, 'username' => 'system', 'full_name' => 'System Four', 'role' => 'system_admin', 'active' => 1],
        ]);
    }

    public function test_private_admin_messages_are_visible_only_to_participants_and_system_admin_can_use_messaging(): void
    {
        $this->assertDatabaseHas('admins', ['id' => 2, 'active' => 1]);
        $response = $this->withSession($this->adminSession(1, 'head_admin'))
            ->post('http://localhost/admin/messages/compose', [
                'recipient' => 'admin:admins:2',
                'body' => 'Private admin message',
            ]);
        $response->assertRedirect(route('admin.chat.show', ['id' => 1]));

        $this->assertDatabaseHas('conversations', [
            'id' => 1,
            'conversation_type' => 'admin',
            'senior_id' => null,
            'admin_sender_id' => 1,
            'admin_sender_source' => 'admins',
            'admin_recipient_id' => 2,
            'admin_recipient_source' => 'admins',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => 1,
            'sender_id' => 1,
            'sender_source' => 'admins',
            'body' => 'Private admin message',
        ]);
        $inboundMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => 1,
            'sender_type' => 'admin',
            'sender_id' => 2,
            'sender_source' => 'admins',
            'body' => 'Unread reply for the sender',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $otherInboundMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => 1,
            'sender_type' => 'admin',
            'sender_id' => 3,
            'sender_source' => 'admins',
            'body' => 'Unread from another participant',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $ownUnreadMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => 1,
            'sender_type' => 'admin',
            'sender_id' => 1,
            'sender_source' => 'admins',
            'body' => 'Outgoing unread message',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->withSession($this->adminSession(1, 'head_admin'))
            ->get('http://localhost/admin/messages')
            ->assertOk()
            ->assertSee('id="sidebarPanel"', false)
            ->assertSee('Messages &amp; Inquiries', false)
            ->assertSee('id="sidebarToggle"', false);
        $this->withSession($this->adminSession(1, 'head_admin'))
            ->get('http://localhost/admin/messages/1')
            ->assertOk()
            ->assertSee('id="sidebarPanel"', false)
            ->assertSee('Private admin message');
        $this->assertDatabaseHas('chat_messages', ['id' => $inboundMessageId, 'is_read' => 0]);
        $this->assertDatabaseHas('chat_messages', ['id' => $otherInboundMessageId, 'is_read' => 0]);
        $this->assertDatabaseHas('chat_messages', ['id' => $ownUnreadMessageId, 'is_read' => 0]);

        $this->withSession($this->adminSession(1, 'head_admin'))
            ->post('http://localhost/admin/messages/1/read')
            ->assertRedirect(route('admin.chat.show', ['id' => 1, 'read_receipt' => 1]));
        $this->assertDatabaseHas('chat_messages', ['id' => $inboundMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $otherInboundMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $ownUnreadMessageId, 'is_read' => 0]);

        $this->withSession($this->adminSession(1, 'head_admin'))
            ->get('http://localhost/admin/messages/compose')
            ->assertOk()
            ->assertSee('id="sidebarPanel"', false)
            ->assertSee('Select a recipient');

        $this->withSession($this->adminSession(3, 'encoder'))
            ->get('http://localhost/admin/messages')
            ->assertOk()
            ->assertDontSee('Private admin message');
        $this->withSession($this->adminSession(3, 'encoder'))
            ->get('http://localhost/admin/messages/1')
            ->assertForbidden();
        $this->withSession($this->adminSession(3, 'encoder'))
            ->post('http://localhost/admin/messages/1/read')
            ->assertForbidden();

        $this->withSession($this->adminSession(2, 'staff'))
            ->get('http://localhost/admin/messages/1')
            ->assertOk()
            ->assertSee('Head One')
            ->assertSee('Private admin message')
            ->assertDontSee('id="sidebarPanel"', false)
            ->assertSee('bubble-them', false);

        $staffConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => null,
            'recipient_role' => null,
            'conversation_type' => 'admin',
            'admin_sender_id' => 1,
            'admin_sender_source' => 'admins',
            'admin_recipient_id' => 2,
            'admin_recipient_source' => 'admins',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $staffInboundId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $staffConversationId,
            'sender_type' => 'admin',
            'sender_id' => 1,
            'sender_source' => 'admins',
            'body' => 'New inbound for staff',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $this->withSession($this->adminSession(2, 'staff'))
            ->get("http://localhost/admin/messages/{$staffConversationId}")
            ->assertOk();
        $this->assertDatabaseHas('chat_messages', ['id' => $staffInboundId, 'is_read' => 0]);
        $this->withSession($this->adminSession(2, 'staff'))
            ->post("http://localhost/admin/messages/{$staffConversationId}/read")
            ->assertRedirect(route('admin.chat.show', ['id' => $staffConversationId, 'read_receipt' => 1]));
        $this->assertDatabaseHas('chat_messages', ['id' => $staffInboundId, 'is_read' => 1]);

        $this->withSession($this->adminSession(2, 'staff'))
            ->post('http://localhost/admin/messages/1/reply', ['body' => 'Private reply'])
            ->assertRedirect();

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => 1,
            'sender_id' => 2,
            'sender_source' => 'admins',
            'body' => 'Private reply',
        ]);

        $this->withSession($this->adminSession(4, 'system_admin'))
            ->get('http://localhost/admin/messages/compose')
            ->assertOk()
            ->assertSee('Select a recipient')
            ->assertDontSee('id="sidebarPanel"', false);
        $this->withSession($this->adminSession(4, 'system_admin'))
            ->get('http://localhost/admin/messages/api/list')
            ->assertForbidden();
    }

    public function test_admin_senior_conversation_get_is_read_only_and_post_marks_only_senior_messages(): void
    {
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
            'barangay_id' => 10,
        ]);
        $conversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'head_admin',
            'conversation_type' => 'senior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $seniorMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Senior incoming',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $adminMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'admin',
            'sender_id' => 1,
            'sender_source' => 'admins',
            'body' => 'Admin outgoing',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->withSession($this->adminSession(1, 'head_admin'))
            ->get("http://localhost/admin/messages/{$conversationId}")
            ->assertOk()
            ->assertSee('Senior incoming');
        $this->assertDatabaseHas('chat_messages', ['id' => $seniorMessageId, 'is_read' => 0]);

        $this->withSession($this->adminSession(1, 'head_admin'))
            ->post("http://localhost/admin/messages/{$conversationId}/read")
            ->assertRedirect(route('admin.chat.show', ['id' => $conversationId, 'read_receipt' => 1]));
        $this->assertDatabaseHas('chat_messages', ['id' => $seniorMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $adminMessageId, 'is_read' => 0]);

        DB::table('conversations')->where('id', $conversationId)->update(['recipient_role' => 'encoder']);
        $this->withSession($this->adminSession(1, 'head_admin'))
            ->post("http://localhost/admin/messages/{$conversationId}/read")
            ->assertForbidden();
        $this->assertDatabaseHas('chat_messages', ['id' => $adminMessageId, 'is_read' => 0]);
    }

    public function test_staff_conversation_get_is_read_only_and_post_marks_only_inbound_senior_messages(): void
    {
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
            'barangay_id' => 10,
        ]);
        $conversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'staff',
            'conversation_type' => 'senior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $inboundMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Incoming for staff',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $outgoingMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $conversationId,
            'sender_type' => 'admin',
            'sender_id' => 2,
            'sender_source' => 'admins',
            'body' => 'Outgoing from staff',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $staffSession = $this->adminSession(2, 'staff');
        $this->withSession($staffSession)
            ->get(route('staff.messages.show', $conversationId))
            ->assertOk()
            ->assertSee('Incoming for staff');
        $this->assertDatabaseHas('chat_messages', ['id' => $inboundMessageId, 'is_read' => 0]);

        $this->withSession($staffSession)
            ->post(route('staff.messages.read', $conversationId))
            ->assertRedirect(route('staff.messages.show', ['id' => $conversationId, 'read_receipt' => 1]));
        $this->assertDatabaseHas('chat_messages', ['id' => $inboundMessageId, 'is_read' => 1]);
        $this->assertDatabaseHas('chat_messages', ['id' => $outgoingMessageId, 'is_read' => 0]);

        $wrongRoleConversationId = DB::table('conversations')->insertGetId([
            'senior_id' => 1,
            'recipient_role' => 'encoder',
            'conversation_type' => 'senior',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $wrongRoleMessageId = DB::table('chat_messages')->insertGetId([
            'conversation_id' => $wrongRoleConversationId,
            'sender_type' => 'senior',
            'sender_id' => 1,
            'body' => 'Not addressed to staff',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        $this->withSession($staffSession)
            ->post(route('staff.messages.read', $wrongRoleConversationId))
            ->assertNotFound();
        $this->assertDatabaseHas('chat_messages', ['id' => $wrongRoleMessageId, 'is_read' => 0]);
    }

    private function adminSession(int $id, string $role): array
    {
        return [
            'admin_id' => $id,
            'role' => $role,
            'account_source' => 'admins',
        ];
    }
}
