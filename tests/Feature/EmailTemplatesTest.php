<?php

namespace Tests\Feature;

use App\Mail\SeniorStatusChangedMail;
use App\Mail\ServiceApplicationUpdateMail;
use App\Models\Senior;
use App\Services\EmailTemplates;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    private const SYSTEM_ADMIN = [
        'admin_id' => 1,
        'account_source' => 'admins',
        'role' => 'system_admin',
        'full_name' => 'System Admin',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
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
            'id' => 1, 'username' => 'system-admin', 'full_name' => 'System Admin',
            'password' => 'test-hash', 'role' => 'system_admin', 'active' => 1,
        ]);
    }

    private function senior(string $firstName = 'Maria'): Senior
    {
        $senior = new Senior();
        $senior->first_name = $firstName;

        return $senior;
    }

    public function test_emails_use_the_default_wording_until_it_is_changed(): void
    {
        $mail = new SeniorStatusChangedMail($this->senior(), 'Approved');

        $this->assertSame('OSCA SeniorCare - Update sa Application', $mail->envelope()->subject);
        $html = $mail->render();
        $this->assertStringContainsString('Naaprubahan ang iyong registration', $html);
        $this->assertStringContainsString('Magandang araw, Maria.', $html);
    }

    public function test_returned_and_rejected_registrations_use_their_own_wording(): void
    {
        $returned = new SeniorStatusChangedMail($this->senior(), 'Returned', 'Kulang ang birth certificate.');
        $this->assertSame('OSCA SeniorCare - Ibinalik ang Iyong Registration', $returned->envelope()->subject);
        $this->assertStringContainsString('May kailangang ayusin sa iyong registration', $returned->render());
        $this->assertStringContainsString('Kulang ang birth certificate.', $returned->render());

        EmailTemplates::save('status_rejected', ['heading' => 'Pasensya na, {name}']);
        $rejected = new SeniorStatusChangedMail($this->senior(), 'Rejected', 'Hindi tugma ang ID.');
        $this->assertStringContainsString('Pasensya na, Maria', $rejected->render());
        $this->assertStringNotContainsString('Pasensya na', $returned->render());
    }

    public function test_system_admin_can_change_an_email_and_placeholders_are_filled_in(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.email_templates.update', 'status_approved'), [
                'action' => 'save',
                'subject' => 'Approved na, {name}!',
                'heading' => 'Congrats {name}',
                'body' => "Hello {name}, approved ka na.\n\nKunin ang ID sa <b>Barangay</b>.",
            ])
            ->assertRedirect(route('admin.system.settings', ['section' => 'messages']))
            ->assertSessionHas('success');

        $mail = new SeniorStatusChangedMail($this->senior(), 'Approved');
        $this->assertSame('Approved na, Maria!', $mail->envelope()->subject);

        $html = $mail->render();
        $this->assertStringContainsString('Congrats Maria', $html);
        $this->assertStringContainsString('Hello Maria, approved ka na.', $html);
        // Typed HTML is shown as text, never run, and blank lines become paragraphs.
        $this->assertStringContainsString('&lt;b&gt;Barangay&lt;/b&gt;', $html);
        $this->assertSame(2, substr_count($html, '<p style="margin:0 0 12px;">'));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'updated_email_template', 'target_name' => 'status_approved']);
    }

    public function test_reset_and_empty_fields_go_back_to_the_default_text(): void
    {
        EmailTemplates::save('service_update', ['subject' => 'Custom subject', 'heading' => '']);
        $this->assertTrue(EmailTemplates::isCustomized('service_update'));
        $this->assertSame('Update sa iyong application', EmailTemplates::text('service_update', 'heading'));

        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.email_templates.update', 'service_update'), ['action' => 'reset'])
            ->assertRedirect(route('admin.system.settings', ['section' => 'messages']));

        $this->assertFalse(EmailTemplates::isCustomized('service_update'));
        $mail = new ServiceApplicationUpdateMail('Maria', 'ID Replacement', 'OSCA Office', [], 'Pending', 'Natanggap.');
        $this->assertSame('OSCA SeniorCare - Update sa Service Application', $mail->envelope()->subject);
    }

    public function test_settings_page_lists_templates_and_preview_shows_the_sample_email(): void
    {
        EmailTemplates::save('footer', ['body' => 'Custom na footer ng OSCA.']);

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings', ['section' => 'messages']))
            ->assertOk()
            ->assertSee('Email Templates')
            ->assertSee('Registration received')
            ->assertSee('Customized');

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings.email_templates.preview', 'temporary_password'))
            ->assertOk()
            ->assertSee('Magandang araw, Juan.')
            ->assertSee('Temp-4821')
            ->assertSee('Custom na footer ng OSCA.');

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings.email_templates.preview', 'not_a_template'))
            ->assertNotFound();
    }

    public function test_only_the_system_admin_can_change_email_templates(): void
    {
        $this->withSession(['admin_id' => 2, 'account_source' => 'admins', 'role' => 'encoder'])
            ->post(route('admin.system.settings.email_templates.update', 'footer'), ['action' => 'save', 'body' => 'Hacked'])
            ->assertStatus(302);

        $this->assertFalse(EmailTemplates::isCustomized('footer'));
    }

    public function test_the_button_top_line_and_labels_can_all_be_changed(): void
    {
        EmailTemplates::save('footer', ['brand' => 'OSCA Bansud Office', 'button' => 'Mag-login', 'link_text' => 'Pumunta sa portal']);
        EmailTemplates::save('status_rejected', ['reason_label' => 'Paliwanag:']);

        $html = (new SeniorStatusChangedMail($this->senior(), 'Rejected', 'Hindi tugma ang ID.'))->render();
        $this->assertStringContainsString('OSCA Bansud Office', $html);
        $this->assertStringContainsString('Mag-login', $html);
        $this->assertStringContainsString('Paliwanag:', $html);
        $this->assertStringContainsString('Pumunta sa portal', $html);
    }

    public function test_without_a_saved_link_the_button_opens_this_site(): void
    {
        $html = (new SeniorStatusChangedMail($this->senior(), 'Approved'))->render();
        $this->assertStringContainsString('href="' . rtrim(url('/'), '/') . '"', $html);
        $this->assertStringNotContainsString('freepage', $html);
    }

    public function test_one_site_link_changes_both_the_emails_and_the_sms(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.site_link.update'), ['public_site_url' => 'osca.example.ph/portal'])
            ->assertRedirect(route('admin.system.settings', ['section' => 'messages']))
            ->assertSessionHas('success');

        $html = (new SeniorStatusChangedMail($this->senior(), 'Approved'))->render();
        $this->assertStringContainsString('href="https://osca.example.ph/portal"', $html);
        \App\Services\SmsTemplates::save('status_approved', 'Approved ka na, {name}. Mag-login sa {link}', true);
        $this->assertSame('Approved ka na, Maria. Mag-login sa https://osca.example.ph/portal', \App\Services\SmsTemplates::text('status_approved', ['name' => 'Maria']));

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings', ['section' => 'messages']))
            ->assertOk()
            ->assertSee('Site Link')
            ->assertSee('Email Templates')
            ->assertSee('SMS Messages');
    }

    public function test_a_wrong_site_link_is_refused(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.site_link.update'), ['public_site_url' => 'not a link'])
            ->assertSessionHasErrors('public_site_url');
    }

    public function test_an_old_email_link_becomes_the_site_link(): void
    {
        \App\Services\SystemSettingsService::set('email_tpl.footer.link', 'https://old.example.ph');

        $this->withSession(self::SYSTEM_ADMIN)->get(route('admin.system.settings', ['section' => 'emails']))->assertOk()->assertSee('Site Link');

        $this->assertSame('https://old.example.ph', \App\Services\SystemSettingsService::siteUrl());
        $this->assertNull(\App\Services\SystemSettingsService::get('email_tpl.footer.link'));
    }

    public function test_step_messages_are_editable_and_keep_the_reason(): void
    {
        EmailTemplates::save('service_steps', ['msg_rejected' => 'Hindi natuloy ang aplikasyon.', 'reason_label' => 'Bakit:']);

        $this->assertSame('Hindi natuloy ang aplikasyon. Bakit: Kulang ang ID.', \App\Http\Controllers\FederationPresidentController::stepMessage('Rejected', 'Kulang ang ID.'));
        $this->assertSame('Hindi natuloy ang aplikasyon.', \App\Http\Controllers\FederationPresidentController::stepMessage('Rejected'));
        $this->assertStringContainsString('Mayor', \App\Http\Controllers\FederationPresidentController::stepMessage('Forwarded'));
    }
}
