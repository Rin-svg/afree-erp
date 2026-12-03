<?php

declare(strict_types=1);

namespace Tests\Feature;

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
        Route::middleware('web')->get('/testing/security-hsts', static fn (): array => ['ok' => true]);

        $this->get('/testing/security-hsts')->assertHeaderMissing('Strict-Transport-Security');
        $this->withServerVariables(['HTTPS' => 'on'])
            ->get('/testing/security-hsts')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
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
