<?php

namespace Tests\Feature;

use App\Http\Middleware\NoStore;
use App\Http\Middleware\RedirectIfSignedIn;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SignedInRedirectTest extends TestCase
{
    private function visit(array $session, string $method = 'GET')
    {
        $request = Request::create('/senior/login', $method);
        $request->setLaravelSession(tap(app('session')->driver('array'))->put($session));
        app()->instance('request', $request);
        session()->put($session);

        return (new RedirectIfSignedIn())->handle($request, fn () => new Response('login page'));
    }

    public function test_signed_in_users_go_back_to_their_own_dashboard(): void
    {
        $this->assertSame(route('senior.dashboard'), $this->visit(['senior_id' => 5])->headers->get('Location'));
        session()->flush();
        $this->assertSame(route('admin.encoder.dashboard'), $this->visit(['role' => 'encoder', 'admin_id' => 1])->headers->get('Location'));
        session()->flush();
        $this->assertSame(route('barangay.dashboard'), $this->visit(['role' => 'barangay_admin', 'admin_id' => 2])->headers->get('Location'));

        foreach (RedirectIfSignedIn::ADMIN_HOME as $routeName) {
            $this->assertTrue(Route::has($routeName), $routeName . ' must exist');
        }
    }

    public function test_guests_see_the_page_and_it_is_not_cached(): void
    {
        session()->flush();
        $response = $this->visit([]);

        $this->assertSame('login page', $response->getContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_public_pages_use_the_redirect_and_help_stays_open(): void
    {
        foreach (['senior.login.form', 'senior.register', 'senior.password.request', 'admin.login', 'login.choice', 'about'] as $name) {
            $this->assertContains('portal.guest', Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }
        $this->assertContains('portal.guest', Route::getRoutes()->match(Request::create('/', 'GET'))->gatherMiddleware());
        $this->assertNotContains('portal.guest', Route::getRoutes()->getByName('help.track')->gatherMiddleware());
        $this->assertNotContains('portal.guest', Route::getRoutes()->getByName('senior.login')->gatherMiddleware(), 'Signing in itself is not blocked.');
    }

    public function test_no_store_headers(): void
    {
        $response = NoStore::apply(new Response('x'));

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }
}
