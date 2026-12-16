<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Site;
use Afree\Org\Infrastructure\Team;
use Afree\Org\Infrastructure\TeamMember;
use Afree\Org\OrgServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Web screens of the organization module (afree_org): profile, sites,
 * departments, teams and team members.
 */
final class OrgWebInterfaceTest extends TestCase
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

    public function test_org_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $organization = $this->createOrganization();
        $withoutPermissions = $this->userIn($organization, []);
        $reader = $this->userIn($organization, ['org.site.read']);

        $this->actingAs($withoutPermissions)->get(route('org.index'))->assertOk();
        $this->actingAs($withoutPermissions)->get(route('org.sites.index'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('org.profile.edit'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('org.accounts.index'))->assertForbidden();
        $this->actingAs($withoutPermissions)->get(route('dashboard'))->assertOk()->assertDontSee('/org/sites', false);

        $this->actingAs($reader)->get(route('org.sites.index'))
            ->assertOk()
            ->assertSee(__('org::ui.sites.heading'))
            ->assertSee(__('org::ui.sites.empty'));
        $this->actingAs($reader)->get(route('org.sites.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/org', false)
            ->assertSee('/org/sites', false);
    }

    public function test_profile_sites_departments_and_teams_work_from_the_web_screens(): void
    {
        $organization = $this->createOrganization();
        $admin = $this->userIn($organization, self::ALL);
        $lead = $this->userIn($organization, [], 'Responsable Tests');

        $this->actingAs($admin)->get(route('org.index'))
            ->assertOk()
            ->assertSee(__('org::ui.home.heading'))
            ->assertSee(__('org::ui.home.sites_title'))
            ->assertHeader(
                'Content-Security-Policy',
                "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'",
            );

        $this->get(route('org.profile.edit'))->assertOk()->assertSee(__('org::ui.profile.heading'));
        $this->put(route('org.profile.update'), [
            'legal_name' => 'Acme SARL',
            'trade_name' => 'Acme',
            'website' => 'https://acme.example',
            'city' => 'Douala',
        ])->assertSessionHas('status', __('org::ui.profile.saved'));
        $this->get(route('org.profile.edit'))->assertSee('Acme SARL');

        $this->post(route('org.sites.store'), [
            'code' => 'DLA-01',
            'name' => 'Site de Douala',
            'city' => 'Douala',
            'country_code' => 'CM',
            'is_headquarters' => '1',
        ])->assertSessionHas('status', __('org::ui.sites.created'));

        $site = Site::query()->where('code', 'DLA-01')->firstOrFail();
        $this->get(route('org.sites.index'))->assertOk()->assertSee('Site de Douala');
        $this->get(route('org.sites.edit', ['site' => $site->id]))->assertOk()->assertSee('Site de Douala');
        $this->patch(route('org.sites.update', ['site' => $site->id]), [
            'name' => 'Site de Douala Centre',
            'is_headquarters' => '1',
            'is_active' => '0',
        ])->assertSessionHas('status', __('org::ui.sites.updated'));
        $site->refresh();
        $this->assertSame('Site de Douala Centre', $site->name);
        $this->assertFalse($site->is_active);

        $this->post(route('org.departments.store'), [
            'code' => 'OPS',
            'name' => 'Opérations',
            'site_id' => $site->id,
        ])->assertSessionHas('status', __('org::ui.departments.created'));

        $department = Department::query()->where('code', 'OPS')->firstOrFail();
        $this->get(route('org.departments.index'))->assertOk()->assertSee('Opérations');
        $this->patch(route('org.departments.update', ['department' => $department->id]), [
            'parent_id' => $department->id,
        ])->assertSessionHasErrors('parent_id');
        $this->patch(route('org.departments.update', ['department' => $department->id]), [
            'name' => 'Opérations & Logistique',
            'site_id' => $site->id,
            'is_active' => '1',
        ])->assertSessionHas('status', __('org::ui.departments.updated'));
        $this->assertSame('Opérations & Logistique', $department->refresh()->name);

        $this->post(route('org.teams.store'), [
            'code' => 'NORD',
            'name' => 'Équipe Nord',
            'department_id' => $department->id,
            'lead_user_id' => $lead->id,
        ])->assertSessionHas('status', __('org::ui.teams.created'));

        $team = Team::query()->where('code', 'NORD')->firstOrFail();
        $this->get(route('org.teams.show', ['team' => $team->id]))
            ->assertOk()
            ->assertSee('Équipe Nord')
            ->assertSee('Responsable Tests');
        $this->get(route('org.teams.index'))->assertOk()->assertSee('Équipe Nord');
        $this->patch(route('org.teams.update', ['team' => $team->id]), [
            'name' => 'Équipe Grand Nord',
            'is_active' => '1',
        ])->assertSessionHas('status', __('org::ui.teams.updated'));
        $this->assertSame('Équipe Grand Nord', $team->refresh()->name);

        $member = $this->userIn($organization, [], 'Membre Tests');
        $this->post(route('org.teams.members.store', ['team' => $team->id]), [
            'user_id' => $member->id,
            'role' => 'member',
        ])->assertSessionHas('status', __('org::ui.teams.member_added'));
        $teamMember = TeamMember::query()->where('team_id', $team->id)->where('user_id', $member->id)->firstOrFail();
        $this->get(route('org.teams.show', ['team' => $team->id]))->assertSee('Membre Tests');

        $this->post(route('org.teams.members.store', ['team' => $team->id]), [
            'user_id' => $member->id,
        ])->assertSessionHasErrors('user_id');

        $this->delete(route('org.teams.members.destroy', ['team' => $team->id, 'member' => $teamMember->id]))
            ->assertSessionHas('status', __('org::ui.teams.member_removed'));
        $this->assertDatabaseMissing('org_team_members', ['id' => $teamMember->id]);

        $this->assertDatabaseHas('base_audit_log', [
            'organization_id' => $organization,
            'action' => 'org.team.member_removed',
        ]);
    }

    public function test_screens_only_touch_the_current_organization(): void
    {
        $acme = $this->createOrganization();
        $globex = $this->createOrganization();
        $acmeAdmin = $this->userIn($acme, self::ALL);
        $globexAdmin = $this->userIn($globex, self::ALL);

        $siteId = (string) Str::uuid();
        DB::table('org_sites')->insert([
            'id' => $siteId,
            'organization_id' => $acme,
            'code' => 'ACME-1',
            'name' => 'Site Acme',
            'is_headquarters' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($globexAdmin)->get(route('org.sites.index'))
            ->assertOk()
            ->assertDontSee('Site Acme');
        $this->actingAs($globexAdmin)->get(route('org.sites.edit', ['site' => $siteId]))
            ->assertNotFound();

        $member = $this->userIn($acme, [], 'Membre Acme');
        $this->actingAs($globexAdmin)->post(route('org.teams.store'), [
            'code' => 'CROSS',
            'name' => 'Équipe croisée',
            'lead_user_id' => $member->id,
        ])->assertSessionHasErrors('lead_user_id');

        $this->actingAs($acmeAdmin)->get(route('org.sites.index'))
            ->assertOk()
            ->assertSee('Site Acme');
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

    /**
     * @param  list<string>  $permissions
     */
    private function userIn(string $organizationId, array $permissions, string $name = 'Test User'): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => $name,
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        return $user;
    }
}
