<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_are_applied_to_http_responses(): void
    {
        Route::middleware('web')->get('/testing/security-headers', static fn (): array => ['ok' => true]);

        $this->get('/testing/security-headers')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeader(
                'Content-Security-Policy',
                "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'",
            );
    }

    public function test_hsts_is_only_applied_to_secure_requests(): void
    {
        $middleware = new SecurityHeaders;

        $http = Request::create('/testing/security-hsts', 'GET');
        $httpResponse = $middleware->handle($http, static fn (): Response => new Response);
        $this->assertFalse($httpResponse->headers->has('Strict-Transport-Security'));

        $https = Request::create('/testing/security-hsts', 'GET', server: ['HTTPS' => 'on']);
        $httpsResponse = $middleware->handle($https, static fn (): Response => new Response);
        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $httpsResponse->headers->get('Strict-Transport-Security'),
        );
    }

    public function test_api_routes_are_rate_limited(): void
    {
        Route::middleware('throttle:api')->get('/api/v1/testing/security-rate-limit', static fn (): array => [
            'ok' => true,
        ]);

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->getJson('/api/v1/testing/security-rate-limit')->assertOk();
        }

        $this->getJson('/api/v1/testing/security-rate-limit')
            ->assertTooManyRequests();
    }
}
