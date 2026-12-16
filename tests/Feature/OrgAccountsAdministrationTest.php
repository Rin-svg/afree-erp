<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Identity\User;
use Afree\Org\OrgServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Account administration screen of the organization module (afree_org),
 * backed by the public AccountAdministration contract of the base package.
 */
final class OrgAccountsAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private string $organizationId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_org'])->assertSuccessful();
        $this->app->register(OrgServiceProvider::class);
        $this->organizationId = $this->createOrganization();
    }

    public function test_account_screens_require_the_permission_and_manage_accounts(): void
    {
        $manager = $this->userWith('manager@acme.test', ['org.account.manage']);
        $viewer = $this->userWith('viewer@acme.test', ['org.site.read']);
        $memberRoleId = $this->roleWith('member', 'Membre', ['org.site.read']);

        $this->actingAs($viewer)->get(route('org.accounts.index'))->assertForbidden();

        $this->actingAs($manager)->get(route('org.accounts.index'))
            ->assertOk()
            ->assertSee(__('org::ui.accounts.heading'))
            ->assertSee('viewer@acme.test');

        $this->get(route('org.accounts.create'))->assertOk()->assertSee(__('org::ui.accounts.create_heading'));

        $this->post(route('org.accounts.store'), [
            'name' => 'Nouveau Membre',
            'email' => 'new.member@acme.test',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'role_ids' => [$memberRoleId],
        ])->assertSessionHas('status', __('org::ui.accounts.created'));

        $created = User::query()->where('email', 'new.member@acme.test')->firstOrFail();
        $this->assertSame($this->organizationId, $created->organization_id);
        $this->assertDatabaseHas('base_user_roles', ['user_id' => $created->id, 'role_id' => $memberRoleId]);
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $manager->id,
            'action' => 'base.user.created',
            'subject_id' => $created->id,
        ]);

        $token = $created->createToken('session', ['org.site.read'])->accessToken;
        $this->get(route('org.accounts.edit', ['user' => $created->id]))
            ->assertOk()
            ->assertSee('new.member@acme.test');

        $this->patch(route('org.accounts.update', ['user' => $created->id]), [
            'name' => 'Membre Modifié',
            'email' => 'new.member@acme.test',
            'is_active' => '0',
            'role_ids' => [$memberRoleId],
        ])->assertSessionHas('status', __('org::ui.accounts.updated'));

        $created->refresh();
        $this->assertSame('Membre Modifié', $created->name);
        $this->assertFalse($created->is_active);
        $this->assertSame(1, $created->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);

        $this->post(route('org.accounts.store'), [
            'name' => 'Doublon',
            'email' => 'new.member@acme.test',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'role_ids' => [$memberRoleId],
        ])->assertSessionHasErrors('email');
    }

    public function test_a_lost_mfa_factor_can_be_reset_for_another_account(): void
    {
        $manager = $this->userWith('manager@acme.test', ['org.account.manage']);
        $target = $this->userWith('mfa@acme.test', ['org.site.read']);
        $target->forceFill([
            'mfa_secret' => 'test-secret',
            'mfa_enabled_at' => now(),
            'mfa_last_counter' => 5,
        ])->save();
        $token = $target->createToken('mfa-session', ['org.site.read'])->accessToken;
        DB::table('base_user_recovery_codes')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $target->id,
            'code_hash' => 'hash',
            'created_at' => now(),
            'used_at' => null,
        ]);

        $this->actingAs($manager)->delete(route('org.accounts.mfa.reset', ['user' => $target->id]))
            ->assertSessionHas('status', __('org::ui.accounts.mfa_reset'));

        $target->refresh();
        $this->assertNull($target->mfa_secret);
        $this->assertNull($target->mfa_enabled_at);
        $this->assertNull($target->mfa_last_counter);
        $this->assertSame(1, $target->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseMissing('base_user_recovery_codes', ['user_id' => $target->id]);
        $this->assertDatabaseHas('base_audit_log', [
            'action' => 'base.user.mfa_reset',
            'subject_id' => $target->id,
        ]);
    }

    public function test_administrator_safeguards_and_organization_scope_are_enforced(): void
    {
        $roles = $this->app->make(RoleManager::class);
        $administratorRoleId = $roles->createRole(
            $this->organizationId,
            'administrator',
            'Administrateur',
            ['org.account.manage'],
            administrator: true,
        );
        $managerRoleId = $this->roleWith('manager', 'Manager', ['org.account.manage']);
        $actor = $this->userWith('actor@acme.test', ['org.account.manage']);
        $actor->forceFill(['mfa_enabled_at' => now()])->save();
        $roles->assign($actor, $administratorRoleId);
        $this->actingAs($actor)->patch(route('org.accounts.update', ['user' => $actor->id]), [
            'name' => $actor->name,
            'email' => $actor->email,
            'is_active' => '0',
            'role_ids' => [$administratorRoleId],
        ])->assertSessionHasErrors('role_ids');

        $manager = $this->userWith('last.admin@acme.test', ['org.account.manage']);
        $roles->unassign($manager, $managerRoleId);
        $roles->assign($manager, $administratorRoleId);

        $this->actingAs($actor)->patch(route('org.accounts.update', ['user' => $manager->id]), [
            'name' => $manager->name,
            'email' => $manager->email,
            'is_active' => '0',
            'role_ids' => [$administratorRoleId],
        ])->assertSessionHasNoErrors();

        $other = $this->userWith('other@acme.test', ['org.account.manage']);
        $foreignOrganization = $this->createOrganization();
        $foreignRoleId = $this->app->make(RoleManager::class)->createRole(
            $foreignOrganization,
            'foreign',
            'Foreign role',
            ['org.account.manage'],
        );

        $this->actingAs($other)->get(route('org.accounts.edit', ['user' => $actor->id]))
            ->assertOk();
        $this->actingAs($other)->get(route('org.accounts.edit', ['user' => (string) Str::uuid()]))
            ->assertNotFound();

        $this->actingAs($other)->post(route('org.accounts.store'), [
            'name' => 'Cross',
            'email' => 'cross@acme.test',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'role_ids' => [$foreignRoleId],
        ])->assertSessionHasErrors('role_ids');

        $contract = $this->app->make(AccountAdministration::class);
        $this->assertFalse($contract->userExists((string) Str::uuid()));
        foreach ($contract->listUsers() as $account) {
            $this->assertNotSame('cross@acme.test', $account['email']);
        }
    }

    public function test_the_last_administrator_is_protected_from_another_manager(): void
    {
        $roles = $this->app->make(RoleManager::class);
        $administratorRoleId = $roles->createRole(
            $this->organizationId,
            'administrator',
            'Administrateur',
            ['org.account.manage'],
            administrator: true,
        );
        $managerRoleId = $this->roleWith('manager', 'Manager', ['org.account.manage']);
        $manager = $this->userWith('manager@acme.test', ['org.account.manage']);
        $admin = $this->userWith('admin@acme.test', ['org.account.manage']);
        $roles->assign($admin, $administratorRoleId);

        $this->actingAs($manager)->patch(route('org.accounts.update', ['user' => $admin->id]), [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => '0',
            'role_ids' => [$managerRoleId],
        ])->assertSessionHasErrors('role_ids');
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
    private function userWith(string $email, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $this->organizationId,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);

        $roleId = $this->roleWith('role_'.Str::lower(Str::random(6)), 'Rôle', $permissions);
        $this->app->make(RoleManager::class)->assign($user, $roleId);

        return $user;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function roleWith(string $code, string $name, array $permissions): string
    {
        return $this->app->make(RoleManager::class)->createRole($this->organizationId, $code, $name, $permissions);
    }
}
