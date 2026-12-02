<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Observability\CorrelationContext;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class CorrelationIdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/testing/echo', static fn (CorrelationContext $correlation): array => [
            'correlation_id' => $correlation->current(),
        ]);
    }

    public function test_a_well_formed_incoming_correlation_id_is_kept_and_echoed(): void
    {
        $this->getJson('/api/v1/testing/echo', [CorrelationContext::HEADER => 'req-0123456789'])
            ->assertOk()
            ->assertHeader(CorrelationContext::HEADER, 'req-0123456789')
            ->assertJsonPath('correlation_id', 'req-0123456789');
    }

    public function test_a_correlation_id_is_generated_when_missing_or_malformed(): void
    {
        $generated = $this->getJson('/api/v1/testing/echo');
        $id = (string) $generated->headers->get(CorrelationContext::HEADER);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
        $generated->assertJsonPath('correlation_id', $id);

        $malformed = $this->getJson('/api/v1/testing/echo', [CorrelationContext::HEADER => 'bad id!']);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f-]{36}$/',
            (string) $malformed->headers->get(CorrelationContext::HEADER),
        );
    }

    public function test_the_correlation_id_is_shared_with_logs_and_jobs_through_context(): void
    {
        $this->getJson('/api/v1/testing/echo', [CorrelationContext::HEADER => 'trace-abcdef12']);

        $this->assertSame('trace-abcdef12', Context::get('correlation_id'));
    }

    public function test_console_code_gets_a_stable_generated_id(): void
    {
        $correlation = $this->app->make(CorrelationContext::class);

        $this->assertSame($correlation->current(), $correlation->current());
    }
}
