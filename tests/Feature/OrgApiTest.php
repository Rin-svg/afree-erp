<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Org\Infrastructure\Site;
use Afree\Org\OrgServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * API of the organization module (afree_org): sites, departments, teams,
 * team members and the company profile.
 */
final class OrgApiTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'org.site.read', 'org.site.manage',
        'org.department.read', 'org.department.manage',
        'org.team.read', 'org.team.manage',
        'org.profile.manage', 'org.account.manage',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_org'])->assertSuccessful();
        $this->app->register(OrgServiceProvider::class);
    }

    public function test_the_org_api_requires_a_token_and_the_matching_permission(): void
    {
        $organization = $this->createOrganization();
        $reader = $this->tokenFor($organization, 'reader@acme.test', ['org.site.read']);
        $none = $this->tokenFor($organization, 'none@acme.test', []);

        $this->getJson('/api/v1/org/sites')->assertUnauthorized();

        $this->forgetAuthentication();
        $this->withToken($none)->getJson('/api/v1/org/sites')->assertForbidden();

        $this->forgetAuthentication();
        $this->withToken($reader)->getJson('/api/v1/org/sites')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_sites_departments_and_teams_follow_their_rules_through_the_api(): void
    {
        $organization = $this->createOrganization();
        $token = $this->tokenFor($organization, 'admin@acme.test', self::ALL);
        $leadId = $this->userIn($organization, 'lead@acme.test')->id;

        $this->withToken($token)->postJson('/api/v1/org/sites', [
            'code' => 'DLA-01',
            'name' => '<b>Douala</b>',
            'city' => 'Douala',
            'country_code' => 'cm',
        ])->assertCreated()
            ->assertJsonPath('data.code', 'DLA-01')
            ->assertJsonPath('data.name', 'Douala');

        $siteId = (string) $this->withToken($token)->getJson('/api/v1/org/sites')->json('data.0.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson('/api/v1/org/sites', ['code' => 'DLA-01', 'name' => 'Doublon'])
            ->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($token)->postJson('/api/v1/org/departments', [
            'code' => 'OPS',
            'name' => 'Opérations',
            'site_id' => $siteId,
        ])->assertCreated();

        $departmentId = (string) DB::table('org_departments')->where('code', 'OPS')->value('id');

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson("/api/v1/org/departments/{$departmentId}", ['parent_id' => $departmentId])
            ->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($token)->postJson('/api/v1/org/teams', [
            'code' => 'NORD',
            'name' => 'Équipe Nord',
            'department_id' => $departmentId,
            'lead_user_id' => $leadId,
        ])->assertCreated()
            ->assertJsonPath('data.code', 'NORD');

        $teamId = (string) $this->withToken($token)->getJson('/api/v1/org/teams')->json('data.0.id');

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson("/api/v1/org/teams/{$teamId}", ['name' => 'Équipe Grand Nord'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Équipe Grand Nord');

        $this->assertDatabaseHas('base_audit_log', [
            'organization_id' => $organization,
            'action' => 'org.site.created',
        ]);
    }

    public function test_team_members_are_added_listed_and_removed(): void
    {
        $organization = $this->createOrganization();
        $token = $this->tokenFor($organization, 'admin@acme.test', self::ALL);
        $memberId = $this->userIn($organization, 'member@acme.test')->id;

        $teamId = (string) $this->withToken($token)->postJson('/api/v1/org/teams', [
            'code' => 'SUD',
            'name' => 'Équipe Sud',
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/org/teams/{$teamId}/members", [
            'user_id' => $memberId,
            'role' => 'lead',
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $memberId)
            ->assertJsonPath('data.role', 'lead');

        $memberRowId = (string) DB::table('org_team_members')->where('team_id', $teamId)->value('id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/org/teams/{$teamId}/members", ['user_id' => $memberId])
            ->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/org/teams/{$teamId}/members")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson("/api/v1/org/teams/{$teamId}/members/{$memberRowId}")
            ->assertNoContent();

        $this->assertDatabaseHas('base_audit_log', [
            'organization_id' => $organization,
            'action' => 'org.team.member_removed',
        ]);
    }

    public function test_the_company_profile_is_read_and_saved(): void
    {
        $organization = $this->createOrganization();
        $token = $this->tokenFor($organization, 'profile@acme.test', ['org.profile.manage']);

        $this->withToken($token)->getJson('/api/v1/org/profile')
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->forgetAuthentication();
        $this->withToken($token)->putJson('/api/v1/org/profile', [
            'legal_name' => 'Acme SARL',
            'website' => 'javascript:alert(1)',
        ])->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($token)->putJson('/api/v1/org/profile', [
            'legal_name' => 'Acme SARL',
            'trade_name' => 'Acme',
            'email' => 'contact@acme.test',
            'website' => 'https://acme.example',
        ])->assertOk()
            ->assertJsonPath('data.legal_name', 'Acme SARL');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/org/profile')
            ->assertOk()
            ->assertJsonPath('data.legal_name', 'Acme SARL');
    }

    public function test_organizations_are_isolated(): void
    {
        $acme = $this->createOrganization();
        $globex = $this->createOrganization();
        $acmeToken = $this->tokenFor($acme, 'admin@acme.test', self::ALL);
        $globexToken = $this->tokenFor($globex, 'admin@globex.test', self::ALL);

        $siteId = (string) $this->withToken($acmeToken)->postJson('/api/v1/org/sites', [
            'code' => 'ACME-1',
            'name' => 'Site Acme',
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/org/sites')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $this->forgetAuthentication();
        $this->withToken($globexToken)->patchJson("/api/v1/org/sites/{$siteId}", ['name' => 'Volé'])
            ->assertNotFound();

        $otherUser = $this->userIn($acme, 'other@acme.test');

        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson('/api/v1/org/teams', [
            'code' => 'CROSS',
            'name' => 'Cross',
            'lead_user_id' => $otherUser->id,
        ])->assertUnprocessable();

        $this->assertSame('Site Acme', Site::query()->withoutGlobalScopes()->whereKey($siteId)->value('name'));
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organisation '.$id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function userIn(string $organizationId, string $email): User
    {
        return User::query()->create([
            'organization_id' => $organizationId,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function tokenFor(string $organizationId, string $email, array $permissions): string
    {
        $user = $this->userIn($organizationId, $email);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
