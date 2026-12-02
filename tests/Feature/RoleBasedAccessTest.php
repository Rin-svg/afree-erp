<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Organizations\CrossOrganizationWrite;
use Afree\Base\Identity\User;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class RoleBasedAccessTest extends TestCase
{
    use RefreshDatabase;

    private RoleManager $roles;

    private string $organization;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->register(DemoServiceProvider::class);
        $this->roles = $this->app->make(RoleManager::class);
        $this->organization = $this->createOrganization();
        $this->user = $this->createUser($this->organization, 'agent@example.com');
    }

    public function test_users_without_a_granting_role_are_denied(): void
    {
        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));
    }

    public function test_a_role_grants_its_permissions_to_its_members(): void
    {
        $role = $this->roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read']);
        $this->roles->assign($this->user, $role);

        $this->assertTrue(Gate::forUser($this->user)->allows('demo.probe.read'));
        $this->assertTrue($this->user->can('demo.probe.read'));
        $this->assertFalse(Gate::forUser($this->user)->allows('base.roles.manage'));
    }

    public function test_revoking_and_unassigning_take_effect_immediately(): void
    {
        $role = $this->roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read']);
        $this->roles->assign($this->user, $role);
        $this->assertTrue(Gate::forUser($this->user)->allows('demo.probe.read'));

        $this->roles->revoke($role, 'demo.probe.read');
        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));

        $this->roles->grant($role, 'demo.probe.read');
        $this->roles->unassign($this->user, $role);
        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));
    }

    public function test_a_role_of_another_organization_cannot_be_assigned(): void
    {
        $foreignRole = $this->roles->createRole($this->createOrganization(), 'admin', 'Admin', [], administrator: true);

        $this->expectException(CrossOrganizationWrite::class);
        $this->roles->assign($this->user, $foreignRole);
    }

    public function test_a_role_left_in_another_organization_grants_nothing(): void
    {
        $otherOrganization = $this->createOrganization();
        $foreignRole = $this->roles->createRole($otherOrganization, 'admin', 'Admin', [], administrator: true);
        DB::table('base_user_roles')->insert([
            'user_id' => $this->user->id,
            'role_id' => $foreignRole,
            'created_at' => now(),
        ]);

        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));
    }

    public function test_administrator_roles_hold_every_registered_permission_but_nothing_else(): void
    {
        $role = $this->roles->createRole($this->organization, 'admin', 'Administrateur', administrator: true);
        $this->roles->assign($this->user, $role);
        $authorizer = $this->app->make(Authorizer::class);

        $this->assertTrue($authorizer->allows($this->user, 'demo.probe.read'));
        $this->assertTrue($authorizer->allows($this->user, 'base.users.manage'));
        $this->assertFalse($authorizer->allows($this->user, 'demo.probe.unknown'));
    }

    public function test_permissions_of_a_disabled_module_are_denied(): void
    {
        $role = $this->roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read']);
        $this->roles->assign($this->user, $role);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->forgetScopedInstances();

        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));
    }

    public function test_inactive_users_are_denied(): void
    {
        $role = $this->roles->createRole($this->organization, 'admin', 'Admin', administrator: true);
        $this->roles->assign($this->user, $role);
        $this->user->is_active = false;

        $this->assertFalse(Gate::forUser($this->user)->allows('demo.probe.read'));
    }

    public function test_unknown_permissions_cannot_be_granted(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('demo.probe.fly');

        $this->roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read', 'demo.probe.fly']);
    }

    public function test_other_gate_abilities_are_left_to_their_own_definitions(): void
    {
        Gate::define('publish-report', static fn (User $user): bool => $user->email === 'agent@example.com');

        $this->assertTrue(Gate::forUser($this->user)->allows('publish-report'));
    }

    public function test_protected_module_routes_require_authentication_and_permission(): void
    {
        $this->getJson('/api/v1/demo/probes')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json');

        $this->actingAs($this->user)->getJson('/api/v1/demo/probes')
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json');

        $role = $this->roles->createRole($this->organization, 'lecteur', 'Lecteur', ['demo.probe.read']);
        $this->roles->assign($this->user, $role);
        DB::table('demo_probe')->insert([
            ['id' => (string) Str::uuid(), 'organization_id' => $this->organization, 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'organization_id' => $this->createOrganization(), 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->app->forgetScopedInstances();

        $this->actingAs($this->user)->getJson('/api/v1/demo/probes')
            ->assertOk()
            ->assertExactJson(['data' => ['count' => 1]]);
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

    private function createUser(string $organization, string $email): User
    {
        return User::query()->create([
            'organization_id' => $organization,
            'name' => 'Agent',
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
    }
}
