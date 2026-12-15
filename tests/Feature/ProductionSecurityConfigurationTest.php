<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use LogicException;
use Tests\TestCase;

final class ProductionSecurityConfigurationTest extends TestCase
{
    public function test_production_startup_rejects_unsafe_application_settings(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');
        config([
            'app.debug' => true,
            'app.key' => '',
            'app.url' => 'http://erp.example.com',
            'session.secure' => false,
            'session.encrypt' => false,
            'session.http_only' => false,
            'session.same_site' => 'none',
            'session.driver' => 'file',
            'mail.default' => 'log',
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Unsafe production configuration:');
        (new AppServiceProvider($this->app))->boot();
    }

    public function test_production_startup_accepts_required_cookie_and_transport_settings(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => 'https://erp.example.com',
            'session.secure' => true,
            'session.encrypt' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.driver' => 'redis',
            'mail.default' => 'smtp',
        ]);

        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('production', $this->app->environment());
    }
}
