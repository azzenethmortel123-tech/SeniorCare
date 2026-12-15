<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyNoticeTest extends TestCase
{
    public function test_privacy_notice_is_reachable_from_the_banner_on_public_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('privacyNoticeBanner', false)
            ->assertSee('SeniorCare uses an essential cookie to keep you signed in and secure forms.')
            ->assertSee(route('privacy.notice'), false)
            ->assertSee('id="privacyNoticeDismiss"', false);

        $this->get(route('privacy.notice'))
            ->assertOk()
            ->assertSee('Data Privacy Notice')
            ->assertSee('Walang tracking o advertising cookies.');
    }
}
