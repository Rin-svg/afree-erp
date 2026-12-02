<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\HasOrganization;
use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class OrganizationContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('afree.organization')->get('/api/v1/testing/organization', static fn (
            OrganizationContext $organizations,
        ): array => ['organization_id' => $organizations->id()]);
    }

    public function test_require_fails_closed_without_an_organization(): void
    {
        $organizations = $this->app->make(OrganizationContext::class);

        $this->assertNull($organizations->id());
        $this->expectException(MissingOrganizationContext::class);
        $organizations->require();
    }

    public function test_run_as_restores_the_previous_organization_even_on_failure(): void
    {
        $organizations = $this->app->make(OrganizationContext::class);
        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        $organizations->set($first);

        $seen = $organizations->runAs($second, static fn () => $organizations->require());
        $this->assertSame($second, $seen);
        $this->assertSame($first, $organizations->id());

        try {
            $organizations->runAs($second, static function (): never {
                throw new RuntimeException('boom');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame($first, $this->app->make(OrganizationContext::class)->id());
    }

    public function test_the_organization_travels_through_laravel_context_for_logs_and_jobs(): void
    {
        $id = (string) Str::uuid();
        $this->app->make(OrganizationContext::class)->set($id);

        $this->assertSame($id, Context::get('organization_id'));
        $this->assertArrayHasKey('organization_id', Context::dehydrate()['data'] ?? []);
    }

    public function test_only_uuids_are_accepted(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(OrganizationContext::class)->set("1' OR '1'='1");
    }

    public function test_the_authenticated_user_decides_the_organization_not_the_client(): void
    {
        $this->createOrganization();
        $userOrganization = $this->createOrganization();
        $user = new class(['id' => 1, 'organization_id' => $userOrganization]) extends GenericUser implements HasOrganization
        {
            public function organizationId(): string
            {
                return (string) $this->attributes['organization_id'];
            }
        };

        $this->actingAs($user)
            ->getJson('/api/v1/testing/organization?organization_id='.Str::uuid(), [
                'X-Organization-Id' => (string) Str::uuid(),
            ])
            ->assertOk()
            ->assertJsonPath('organization_id', $userOrganization);
    }

    public function test_a_single_organization_installation_is_resolved_without_authentication(): void
    {
        $organization = $this->createOrganization();

        $this->getJson('/api/v1/testing/organization')->assertJsonPath('organization_id', $organization);
    }

    public function test_no_organization_is_guessed_when_several_exist(): void
    {
        $this->createOrganization();
        $this->createOrganization();

        $this->getJson('/api/v1/testing/organization')->assertJsonPath('organization_id', null);
    }

    public function test_the_single_organization_fallback_can_be_disabled(): void
    {
        config(['afree.organizations.single_organization_fallback' => false]);
        $this->createOrganization();

        $this->getJson('/api/v1/testing/organization')->assertJsonPath('organization_id', null);
    }

    public function test_missing_organization_is_reported_as_a_problem_document(): void
    {
        Route::middleware('afree.organization')->get(
            '/api/v1/testing/scoped',
            static fn (OrganizationContext $organizations): array => ['id' => $organizations->require()],
        );

        $this->getJson('/api/v1/testing/scoped')
            ->assertForbidden()
            ->assertJsonPath('type', 'https://afree-erp.dev/problems/organization-required');
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organisation '.substr($id, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
