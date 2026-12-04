<?php

namespace Tests\Feature;

use Tests\TestCase;

class SignedInRedirectHttpTest extends TestCase
{
    public function test_back_to_login_pages_while_signed_in_returns_to_the_dashboard(): void
    {
        $this->withSession(['role' => 'encoder', 'admin_id' => 1])->get('/admin/login')
            ->assertRedirect(route('admin.encoder.dashboard'))
            ->assertHeader('Pragma', 'no-cache');
        $this->withSession(['role' => 'head_admin', 'admin_id' => 1])->get('/senior/register')
            ->assertRedirect(route('admin.head.dashboard'));

        $this->flushSession();
        $this->withSession(['senior_id' => 7])->get('/login')->assertRedirect(route('senior.dashboard'));
        $this->withSession(['senior_id' => 7])->get('/senior/login')->assertRedirect(route('senior.dashboard'));
    }

    public function test_signed_out_visitors_see_the_login_page_without_caching(): void
    {
        $response = $this->get('/login')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
