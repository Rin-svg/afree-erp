<?php

declare(strict_types=1);

namespace Tests\Feature\Org;

use Afree\Base\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

final class OrgModuleTest extends TestCase
{
    public function test_module_manifest_is_valid(): void
    {
        $this->artisan('afree:modules:validate')
            ->assertExitCode(0);
    }

    public function test_security_headers_middleware_sets_xss_and_nosniff_headers(): void
    {
        $middleware = new SecurityHeaders;
        $response = $middleware->handle(
            Request::create('/api/v1/org/sites', 'GET'),
            static fn (): Response => new Response('ok', 200),
        );

        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertSame(
            "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'",
            $response->headers->get('Content-Security-Policy'),
        );
    }
}
