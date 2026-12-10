<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Mail\Events\MessageSending;
use App\Models\Notification;
use App\Services\AuthLockoutService;
use App\Services\SystemSettingsService;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class SystemAdminAccountCreationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->string('position', 60)->nullable();
            $table->unsignedBigInteger('osca_member_id')->nullable();
            $table->string('switch_role', 40)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('username')->unique();
            $table->string('password')->nullable();
            $table->string('brgy_staff_name')->nullable();
            $table->string('role')->default('barangay_admin');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
        });

        Schema::create('osca_members', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 40);
            $table->string('position', 150);
            $table->string('position_key', 40)->nullable();
            $table->string('member_name', 150);
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'system-admin',
            'full_name' => 'System Admin',
            'password' => 'test-hash',
            'role' => 'system_admin',
            'active' => 1,
        ]);
    }

    private const SESSION = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

    private function member(string $key, string $name, array $extra = []): int
    {
        return DB::table('osca_members')->insertGetId([
            'group_key' => \App\Services\OscaPositions::group($key),
            'position' => \App\Services\OscaPositions::label($key),
            'position_key' => $key,
            'member_name' => $name,
        ] + $extra);
    }

    private function account(array $fields): \Illuminate\Testing\TestResponse
    {
        return $this->withSession(self::SESSION)->post(route('admin.system.accounts.store'), $fields + [
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);
    }

    public function test_an_office_account_is_made_for_an_osca_member_and_takes_their_name_and_position(): void
    {
        $rosa = $this->member('job_order', 'Rosa Cruz');

        $this->account(['username' => 'encoder-rosa', 'role' => 'encoder', 'osca_member_id' => $rosa, 'full_name' => 'Typed Name'])
            ->assertRedirect(route('admin.system.accounts'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'username' => 'encoder-rosa',
            'full_name' => 'Rosa Cruz',
            'role' => 'encoder',
            'position' => 'Job Order',
            'osca_member_id' => $rosa,
            'active' => 1,
        ]);

        // One account per member.
        $this->account(['username' => 'encoder-rosa-2', 'role' => 'encoder', 'osca_member_id' => $rosa])
            ->assertSessionHasErrors('osca_member_id');
        $this->assertDatabaseMissing('admins', ['username' => 'encoder-rosa-2']);

        // An office account needs a member.
        $this->account(['username' => 'nobody', 'role' => 'encoder', 'full_name' => 'Nobody'])
            ->assertSessionHasErrors('osca_member_id');
    }

    public function test_the_position_decides_the_role(): void
    {
        $head = $this->member('osca_head', 'Gavina Cay');
        $federation = $this->member('federation_president', 'Maura Javier');
        $secretary = $this->member('assistant_secretary', 'Jean Mansalapuz');
        $jobOrder = $this->member('job_order', 'Liza Timbal');
        $archived = $this->member('job_order', 'Old Staff', ['archived_at' => now()]);
        $other = DB::table('osca_members')->insertGetId(['group_key' => 'executive', 'position' => 'Municipal Mayor', 'member_name' => 'Mayor']);

        // Wrong role for the position.
        $this->account(['username' => 'head-as-encoder', 'role' => 'encoder', 'osca_member_id' => $head])->assertSessionHasErrors('osca_member_id');
        $this->account(['username' => 'jo-as-head', 'role' => 'head_admin', 'osca_member_id' => $jobOrder])->assertSessionHasErrors('osca_member_id');
        $this->account(['username' => 'fed-as-sysad', 'role' => 'system_admin', 'osca_member_id' => $federation])->assertSessionHasErrors('osca_member_id');
        // Not an account position, or no longer a member.
        $this->account(['username' => 'mayor', 'role' => 'encoder', 'osca_member_id' => $other])->assertSessionHasErrors('osca_member_id');
        $this->account(['username' => 'old', 'role' => 'encoder', 'osca_member_id' => $archived])->assertSessionHasErrors('osca_member_id');

        $this->account(['username' => 'head', 'role' => 'head_admin', 'osca_member_id' => $head])->assertSessionHas('success');
        $this->account(['username' => 'fed', 'role' => 'federation_president', 'osca_member_id' => $federation])->assertSessionHas('success');
        // The System Admin is chosen from the encoder positions.
        $this->account(['username' => 'sysad', 'role' => 'system_admin', 'osca_member_id' => $secretary])->assertSessionHas('success');
        $this->account(['username' => 'jo', 'role' => 'encoder', 'osca_member_id' => $jobOrder])->assertSessionHas('success');

        foreach (['head' => 'head_admin', 'fed' => 'federation_president', 'sysad' => 'system_admin', 'jo' => 'encoder'] as $username => $role) {
            $this->assertDatabaseHas('admins', ['username' => $username, 'role' => $role]);
        }
        foreach (['head-as-encoder', 'jo-as-head', 'fed-as-sysad', 'mayor', 'old'] as $username) {
            $this->assertDatabaseMissing('admins', ['username' => $username]);
        }

        foreach (['staff', 'support_agent', 'mswdo_president', 'lgu_admin', 'treasurer', 'budget', ''] as $bad) {
            $this->account(['full_name' => 'Bad ' . $bad, 'username' => 'bad-' . $bad, 'role' => $bad, 'osca_member_id' => $jobOrder])
                ->assertSessionHasErrors('role');
            $this->assertDatabaseMissing('admins', ['username' => 'bad-' . $bad]);
        }

        // Editing keeps the member and checks the role against the position.
        $id = DB::table('admins')->where('username', 'jo')->value('id');
        $this->withSession(self::SESSION)->post(route('admin.system.accounts.update', $id), [
            'username' => 'jo', 'role' => 'head_admin', 'osca_member_id' => $jobOrder,
        ])->assertSessionHasErrors('osca_member_id');
        $this->withSession(self::SESSION)->post(route('admin.system.accounts.update', $id), [
            'username' => 'jo', 'role' => 'system_admin', 'osca_member_id' => $jobOrder,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('admins', ['id' => $id, 'role' => 'system_admin', 'full_name' => 'Liza Timbal', 'position' => 'Job Order']);

        // The System Admin cannot take away their own role.
        $this->withSession(self::SESSION)->post(route('admin.system.accounts.update', 1), [
            'username' => 'system-admin', 'role' => 'encoder', 'osca_member_id' => $this->member('job_order', 'Free Staff'),
        ])->assertSessionHas('error');
        $this->assertDatabaseHas('admins', ['id' => 1, 'role' => 'system_admin']);
    }

    public function test_osca_members_hold_only_account_positions_and_their_accounts_follow_them(): void
    {
        $members = route('admin.system.osca_members.store');

        $this->withSession(self::SESSION)->post($members, ['position_key' => 'municipal_mayor', 'member_name' => 'Mayor'])
            ->assertSessionHasErrors('position_key');
        $this->withSession(self::SESSION)->post($members, ['position_key' => 'osca_head', 'member_name' => 'Gavina Cay'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('osca_members', ['member_name' => 'Gavina Cay', 'position' => 'OSCA Head', 'position_key' => 'osca_head', 'group_key' => 'office_leader']);

        // One OSCA Head at a time; several Job Order staff.
        $this->withSession(self::SESSION)->post($members, ['position_key' => 'osca_head', 'member_name' => 'Second Head'])
            ->assertSessionHasErrors('position_key');
        $this->withSession(self::SESSION)->post($members, ['position_key' => 'job_order', 'member_name' => 'Liza Timbal'])->assertSessionHas('success');
        $this->withSession(self::SESSION)->post($members, ['position_key' => 'job_order', 'member_name' => 'Evelyn Bico'])->assertSessionHas('success');
        $this->assertSame(2, DB::table('osca_members')->where('position_key', 'job_order')->count());

        $liza = (int) DB::table('osca_members')->where('member_name', 'Liza Timbal')->value('id');
        $this->account(['username' => 'liza', 'role' => 'encoder', 'osca_member_id' => $liza])->assertSessionHas('success');
        $accountId = DB::table('admins')->where('username', 'liza')->value('id');

        // A new name and position reach the account; the role changes to fit the new position.
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.update', $liza), [
            'member_name' => 'Liza F. Timbal', 'position_key' => 'federation_president',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('admins', ['id' => $accountId, 'full_name' => 'Liza F. Timbal', 'role' => 'federation_president', 'position' => 'Federation President']);

        // A member with an active account cannot be archived.
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.archive', $liza))->assertSessionHas('error');
        $this->assertNull(DB::table('osca_members')->where('id', $liza)->value('archived_at'));
        DB::table('admins')->where('id', $accountId)->update(['active' => 0]);
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.archive', $liza))->assertSessionHas('success');

        // An older entry without a position can be archived, or given a position.
        $mayor = DB::table('osca_members')->insertGetId(['group_key' => 'executive', 'position' => 'Municipal Mayor', 'member_name' => 'Mayor']);
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.update', $mayor), ['member_name' => 'Mayor'])
            ->assertSessionHas('success');
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.update', $mayor), ['member_name' => 'Mayor', 'position_key' => 'job_order'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('osca_members', ['id' => $mayor, 'position_key' => 'job_order', 'group_key' => 'office_staff']);

        $this->withSession(self::SESSION)->get(route('admin.system.osca_members'))->assertOk()->assertSee('Create account');
        $this->withSession(self::SESSION)->get(route('admin.system.accounts.create', ['member' => $mayor]))->assertOk()->assertSee('Mayor · Job Order');
    }

    public function test_an_encoder_who_is_also_the_system_admin_switches_with_the_password(): void
    {
        $jean = $this->member('assistant_secretary', 'Jean Mansalapuz');
        $head = $this->member('osca_head', 'Gavina Cay');

        $this->account(['username' => 'jean', 'role' => 'encoder', 'osca_member_id' => $jean, 'can_switch' => '1'])->assertSessionHas('success');
        $this->account(['username' => 'gavina', 'role' => 'head_admin', 'osca_member_id' => $head, 'can_switch' => '1'])->assertSessionHas('success');
        $this->assertDatabaseHas('admins', ['username' => 'jean', 'role' => 'encoder', 'switch_role' => 'system_admin']);
        // The OSCA Head has no second role.
        $this->assertDatabaseHas('admins', ['username' => 'gavina', 'role' => 'head_admin', 'switch_role' => null]);

        $id = (int) DB::table('admins')->where('username', 'jean')->value('id');
        $asJean = ['admin_id' => $id, 'account_source' => 'admins', 'role' => 'encoder', 'full_name' => 'Jean Mansalapuz'];

        $this->withSession($asJean)->get(route('admin.switch_role'))->assertOk()->assertSee('Switch to System Admin');
        $this->withSession($asJean)->post(route('admin.switch_role.submit'), ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->assertSame('encoder', session('role'));

        $this->withSession($asJean)->post(route('admin.switch_role.submit'), ['password' => 'secure-password'])
            ->assertRedirect(route('admin.system.dashboard'));
        $this->assertSame('system_admin', session('role'));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'role_switched', 'target_id' => $id]);

        // Working as System Admin with the encoder account, and back again.
        $asJeanAdmin = ['role' => 'system_admin'] + $asJean;
        $this->withSession($asJeanAdmin)->get(route('admin.system.settings', ['section' => 'general']))->assertOk();
        $this->withSession($asJeanAdmin)->get(route('admin.switch_role'))->assertOk()->assertSee('Switch to Encoder');

        // An account without a second role cannot switch, and loses the System Admin pages once it is taken away.
        $headId = (int) DB::table('admins')->where('username', 'gavina')->value('id');
        $this->withSession(['admin_id' => $headId, 'account_source' => 'admins', 'role' => 'head_admin'])
            ->get(route('admin.switch_role'))->assertForbidden();
        DB::table('admins')->where('id', $id)->update(['switch_role' => null]);
        $this->withSession($asJeanAdmin)->get(route('admin.system.settings', ['section' => 'general']))->assertRedirect(route('admin.login'));

        // The System Admin cannot remove the switch from their own account while using it.
        DB::table('admins')->where('id', $id)->update(['switch_role' => 'system_admin']);
        $this->withSession($asJeanAdmin)->post(route('admin.system.accounts.update', $id), [
            'username' => 'jean', 'role' => 'encoder', 'osca_member_id' => $jean,
        ])->assertSessionHas('error');
        $this->assertSame('system_admin', DB::table('admins')->where('id', $id)->value('switch_role'));
    }

    public function test_a_barangay_admin_is_made_only_for_a_barangay_without_an_account(): void
    {
        DB::table('barangays')->insert([['id' => 4, 'name' => 'Bato'], ['id' => 5, 'name' => 'Malo']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 9, 'barangay_id' => 4, 'username' => 'old-bato', 'brgy_staff_name' => 'Old Admin', 'status' => 'Active']);
        $session = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

        // Bato already has an account: it is left out of the list and cannot get a second one.
        $this->withSession($session)->get(route('admin.system.accounts.create'))->assertOk()
            ->assertSee('Malo · no representative yet')->assertDontSee('Bato · ');
        $this->withSession($session)->post(route('admin.system.accounts.store'), [
            'full_name' => 'Lito Ramos', 'username' => 'bato-lito', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => 'barangay_admin', 'barangay_id' => 4,
        ])->assertSessionHasErrors('barangay_id');
        $this->assertDatabaseMissing('barangay_admin_accounts', ['username' => 'bato-lito']);
        DB::table('barangay_admin_accounts')->where('id', 9)->update(['status' => 'Inactive']);

        $this->withSession($session)->post(route('admin.system.accounts.store'), [
            'full_name' => 'Lito Ramos', 'username' => 'bato-lito', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => 'barangay_admin',
        ])->assertSessionHasErrors('barangay_id');

        $this->withSession($session)->post(route('admin.system.accounts.store'), [
            'full_name' => 'Lito Ramos', 'username' => 'bato-lito', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => 'barangay_admin', 'barangay_id' => 4, 'contact_number' => '0917 000 1111', 'email' => 'lito@example.com', 'address' => 'Barangay Hall, Bato',
        ])->assertRedirect(route('admin.system.accounts'))->assertSessionHas('success');

        $this->assertDatabaseHas('barangay_admin_accounts', [
            'username' => 'bato-lito', 'brgy_staff_name' => 'Lito Ramos', 'barangay_id' => 4, 'role' => 'barangay_admin',
            'phone' => '0917 000 1111', 'email' => 'lito@example.com', 'address' => 'Barangay Hall, Bato', 'status' => 'Active',
        ]);
        $this->assertSame('Inactive', DB::table('barangay_admin_accounts')->where('id', 9)->value('status'));
        $this->assertDatabaseMissing('admins', ['username' => 'bato-lito']);
    }

    public function test_the_osca_directory_shows_one_person_per_barangay_with_the_member_photo(): void
    {
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato'], ['id' => 3, 'name' => 'Conrazon']]);
        DB::table('barangay_admin_accounts')->insert([
            ['barangay_id' => 1, 'username' => 'alc-old', 'brgy_staff_name' => 'Dolores M. Macalindong', 'status' => 'Inactive'],
            ['barangay_id' => 1, 'username' => 'alc', 'brgy_staff_name' => 'Dolores M. Macalindong', 'status' => 'Active'],
            ['barangay_id' => 2, 'username' => 'bato', 'brgy_staff_name' => 'Bernabe Orepol', 'status' => 'Active'],
        ]);
        DB::table('osca_members')->insert(['group_key' => 'barangay', 'position' => 'Barangay President', 'member_name' => 'Dolores M. Macalindong',
            'barangay_id' => 1, 'photo_path' => 'osca/members/dolores.jpg']);
        $this->member('job_order', 'Liza Timbal', ['photo_path' => 'osca/members/liza.jpg']);
        $this->member('job_order', 'Old Staff', ['archived_at' => now()]);

        $rows = \App\Services\OscaDirectory::barangayPresidents();
        $this->assertSame(['Alcadesma', 'Bato', 'Conrazon'], $rows->pluck('barangay')->all());
        $this->assertSame(['Dolores M. Macalindong', 'Bernabe Orepol', null], $rows->pluck('name')->all());
        $this->assertStringEndsWith('storage/osca/members/dolores.jpg', $rows[0]->photo_url);
        $this->assertNull($rows[1]->photo_url);

        $staff = \App\Services\OscaDirectory::officeMembers()->flatten(1);
        $this->assertSame(['Liza Timbal'], $staff->pluck('member_name')->all());
        $this->assertStringEndsWith('storage/osca/members/liza.jpg', $staff->first()->photo_url);
    }

    public function test_one_photo_per_person_from_the_profile_box_or_osca_members(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        Schema::table('admins', fn (Blueprint $table) => $table->string('photo_path')->nullable());
        Schema::table('barangay_admin_accounts', fn (Blueprint $table) => $table->string('photo_path')->nullable());
        DB::table('barangays')->insert(['id' => 4, 'name' => 'Bato']);
        $liza = $this->member('job_order', 'Liza Timbal');
        $this->account(['username' => 'liza', 'role' => 'encoder', 'osca_member_id' => $liza])->assertSessionHas('success');
        $id = (int) DB::table('admins')->where('username', 'liza')->value('id');
        $asLiza = ['admin_id' => $id, 'account_source' => 'admins', 'role' => 'encoder'];

        // Uploaded from her own profile box: it becomes her OSCA member photo.
        $url = $this->withoutMiddleware()->withSession($asLiza)
            ->postJson(route('admin.profile.photo.store'), ['photo' => \Illuminate\Http\UploadedFile::fake()->create('liza.jpg', 20, 'image/jpeg')])
            ->assertOk()->json('url');
        $path = DB::table('osca_members')->where('id', $liza)->value('photo_path');
        $this->assertNotNull($path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith('storage/' . $path, $url);
        $this->assertNull(DB::table('admins')->where('id', $id)->value('photo_path'));
        $this->withSession($asLiza);
        $this->assertSame($url, \App\Services\AdminProfileCard::current()['photo']);

        // Changed in OSCA Members: the profile box shows the new one.
        $this->withSession(self::SESSION)->post(route('admin.system.osca_members.update', $liza), [
            'member_name' => 'Liza Timbal', 'position_key' => 'job_order', 'photo' => \Illuminate\Http\UploadedFile::fake()->create('new.jpg', 20, 'image/jpeg'),
        ])->assertSessionHas('success');
        $newPath = DB::table('osca_members')->where('id', $liza)->value('photo_path');
        $this->assertNotSame($path, $newPath);
        $this->withSession($asLiza);
        $this->assertStringEndsWith('storage/' . $newPath, \App\Services\AdminProfileCard::current()['photo']);

        // A Barangay Admin's photo is the barangay representative's photo.
        DB::table('barangay_admin_accounts')->insert(['id' => 9, 'barangay_id' => 4, 'username' => 'bato', 'brgy_staff_name' => 'Lito Ramos', 'status' => 'Active']);
        $this->withoutMiddleware()->withSession(['admin_id' => 9, 'account_source' => 'barangay_admin', 'role' => 'barangay_admin'])
            ->postJson(route('admin.profile.photo.store'), ['photo' => \Illuminate\Http\UploadedFile::fake()->create('lito.jpg', 20, 'image/jpeg')])->assertOk();
        $this->assertDatabaseHas('osca_members', ['group_key' => 'barangay', 'barangay_id' => 4, 'member_name' => 'Lito Ramos']);
        $this->assertNotNull(DB::table('osca_members')->where('barangay_id', 4)->value('photo_path'));

        // Removing it from the profile box removes it everywhere.
        $this->withoutMiddleware()->withSession($asLiza)->postJson(route('admin.profile.photo.destroy'))->assertOk();
        $this->assertNull(DB::table('osca_members')->where('id', $liza)->value('photo_path'));
    }

    public function test_system_admin_can_save_smtp_settings_with_an_encrypted_password(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.smtp.update'), [
            'smtp_enabled' => '1',
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => '587',
            'smtp_encryption' => 'tls',
            'smtp_username' => 'osca@example.test',
            'smtp_password' => 'smtp-test-secret',
            'smtp_from_address' => 'no-reply@example.test',
            'smtp_from_name' => 'OSCA SeniorCare',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'smtp']));

        $storedPassword = DB::table('system_settings')
            ->where('setting_key', 'smtp_password')
            ->value('setting_value');

        $this->assertNotSame('smtp-test-secret', $storedPassword);
        $this->assertSame('smtp-test-secret', Crypt::decryptString($storedPassword));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'updated_smtp_settings']);
    }

    public function test_notification_switch_and_lockout_policy_take_effect(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.notifications.update'), [
            'notifications_email_enabled' => '1',
            'notifications_sms_enabled' => '0',
            'notifications_in_app_enabled' => '0',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'notifications']));

        Notification::notifySenior(42, 'status_update', 'Test', 'Test message');
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => 42,
            'is_read' => 1,
        ]);

        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.security.update'), [
            'security_lockout_attempts' => '5',
            'security_lockout_hours' => '12',
            'security_form_lock_attempts' => '2',
            'form_lock_amount' => '45',
            'form_lock_unit' => 'seconds',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'security']));

        $lockout = app(AuthLockoutService::class);
        $this->assertSame(5, $lockout->maxAttempts());
        $this->assertSame(12, $lockout->lockoutDurationHours());
        $this->assertSame(2, \App\Services\LoginFormLock::tries());
        $this->assertSame(45, \App\Services\LoginFormLock::seconds());
        $this->assertSame('45 seconds', \App\Services\LoginFormLock::describe(45));
        $this->assertSame('1 minute 30 seconds', \App\Services\LoginFormLock::describe(90));

        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'])
            ->post(route('admin.system.settings.security.update'), [
                'security_lockout_attempts' => '5', 'security_lockout_hours' => '12',
                'security_form_lock_attempts' => '2', 'form_lock_amount' => '2', 'form_lock_unit' => 'minutes',
            ])->assertRedirect();
        $this->assertSame(120, \App\Services\LoginFormLock::seconds());

        SystemSettingsService::set('notifications_email_enabled', '0');
        $this->assertFalse(Event::until(new MessageSending(new Email(), [])));
    }

    public function test_system_admin_settings_sections_render(): void
    {
        $session = [
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ];

        foreach ([
            'smtp' => 'Email (SMTP)',
            'notifications' => 'Notification Settings',
            'security' => 'Security',
            'backup' => 'Database Backup',
            'general' => 'General Settings',
        ] as $section => $heading) {
            $this->withSession($session)
                ->get(route('admin.system.settings', ['section' => $section]))
                ->assertOk()
                ->assertSee($heading);
        }
    }
}
