<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Http\Problems\ProblemDetailsRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

final class ProblemDetailsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->app->forgetInstance(ProblemDetailsRenderer::class);

        Route::get('/api/v1/testing/crash', static function (): never {
            throw new RuntimeException('database password is hunter2');
        });
        Route::post('/api/v1/testing/validate', static function (Request $request): array {
            return $request->validate(['name' => ['required', 'string']]);
        });
        Route::get('/api/v1/testing/domain', static function (): never {
            throw new class('Only 3 units are available.') extends RuntimeException implements ProvidesProblemDetails
            {
                public function problemStatus(): int
                {
                    return 409;
                }

                public function problemType(): string
                {
                    return 'insufficient-stock';
                }

                public function problemTitle(): string
                {
                    return 'Insufficient stock.';
                }

                public function problemExtensions(): array
                {
                    return ['available_quantity' => '3.000'];
                }
            };
        });
    }

    public function test_unexpected_errors_do_not_leak_internal_details(): void
    {
        $response = $this->getJson('/api/v1/testing/crash', [CorrelationContext::HEADER => 'req-0123456789']);

        $response->assertStatus(500)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader(CorrelationContext::HEADER, 'req-0123456789')
            ->assertExactJson([
                'type' => 'about:blank',
                'title' => 'Internal Server Error',
                'status' => 500,
                'detail' => 'An unexpected error occurred.',
                'instance' => '/api/v1/testing/crash',
                'correlation_id' => 'req-0123456789',
            ]);
        $this->assertStringNotContainsString('hunter2', (string) $response->getContent());
    }

    public function test_validation_errors_follow_rfc_9457_with_field_errors(): void
    {
        $this->postJson('/api/v1/testing/validate', [])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'https://afree-erp.dev/problems/validation-error')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_domain_exceptions_describe_their_own_problem(): void
    {
        $this->getJson('/api/v1/testing/domain')
            ->assertStatus(409)
            ->assertJsonPath('type', 'https://afree-erp.dev/problems/insufficient-stock')
            ->assertJsonPath('title', 'Insufficient stock.')
            ->assertJsonPath('detail', 'Only 3 units are available.')
            ->assertJsonPath('available_quantity', '3.000');
    }

    public function test_unknown_api_routes_are_problem_documents(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 404)
            ->assertJsonPath('title', 'Not Found');
    }

    public function test_html_pages_keep_the_default_error_rendering(): void
    {
        $response = $this->get('/page-that-does-not-exist');

        $response->assertNotFound();
        $this->assertStringNotContainsString('problem+json', (string) $response->headers->get('Content-Type'));
    }
}
