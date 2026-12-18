<?php

namespace Tests\Feature;

use App\Http\Middleware\InjectPageLoader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class PageLoaderTest extends TestCase
{
    private function run_(string $path, $response, array $server = [])
    {
        $request = Request::create($path, 'GET', [], [], [], $server);

        return (new InjectPageLoader())->handle($request, fn () => $response);
    }

    public function test_html_pages_get_the_loader_once(): void
    {
        $html = '<html><head><title>x</title></head><body><p>Hi</p></body></html>';
        $out = $this->run_('/senior/dashboard', new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']));
        $this->assertStringContainsString('osca-motion.css?v=4"><link rel="stylesheet" href="/assets/css/osca-a11y.css?v=3"><link rel="manifest"', $out->getContent());
        $this->assertSame(1, substr_count($out->getContent(), 'osca-motion.css'));

        $this->assertSame(1, substr_count($out->getContent(), 'osca-loader.js'));
        $this->assertStringContainsString('data-lang="tl"', $out->getContent());
        $this->assertStringEndsWith('</script></body></html>', $out->getContent());

        $again = (new InjectPageLoader())->handle(Request::create('/x'), fn () => $out);
        $this->assertSame(1, substr_count($again->getContent(), 'osca-loader.js'));
    }

    public function test_admin_pages_use_english(): void
    {
        $out = $this->run_('/admin/treasurer', new Response('<body></body>', 200, ['Content-Type' => 'text/html']));

        $this->assertStringContainsString('data-lang="en"', $out->getContent());
    }

    public function test_json_downloads_and_ajax_are_left_alone(): void
    {
        $json = $this->run_('/api', new JsonResponse(['ok' => true]));
        $this->assertStringNotContainsString('osca-loader', $json->getContent());

        $download = $this->run_('/x', new Response('<body></body>', 200, ['Content-Type' => 'text/html', 'Content-Disposition' => 'attachment; filename=a.html']));
        $this->assertStringNotContainsString('osca-loader', $download->getContent());

        $ajax = $this->run_('/x', new Response('<body></body>', 200, ['Content-Type' => 'text/html']), ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $this->assertStringNotContainsString('osca-loader', $ajax->getContent());
    }
}
