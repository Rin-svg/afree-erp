<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use App\Security\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AccountAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private string $organizationId;

    private User $administrator;

    private string $memberRoleId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizationId = $this->createOrganization();
        $this->administrator = User::query()->create([
            'organization_id' => $this->organizationId,
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'a-strong-password',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $administratorRoleId = $roles->createRole(
            $this->organizationId,
            'administrator',
            'Administrateur',
            administrator: true,
        );
        $roles->assign($this->administrator, $administratorRoleId);
        $this->administrator->forceFill([
            'mfa_secret' => Crypt::encryptString('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'),
            'mfa_enabled_at' => now(),
        ])->save();
        $this->administrator->refresh();
        $this->memberRoleId = $roles->createRole(
            $this->organizationId,
            'member',
            'Membre',
            ['base.audit.read'],
        );
    }

    public function test_administrator_can_create_users_with_only_roles_in_their_organization(): void
    {
        $this->actingAs($this->administrator)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Utilisateurs de l’organisation');

        $this->actingAs($this->administrator)->post(route('admin.users.store'), [
            'name' => 'New member',
            'email' => 'member@example.com',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'role_ids' => [$this->memberRoleId],
        ])->assertRedirect(route('admin.users'));

        $member = User::query()->where('email', 'member@example.com')->firstOrFail();
        $this->assertSame($this->organizationId, $member->organization_id);
        $this->assertDatabaseHas('base_user_roles', [
            'user_id' => $member->id,
            'role_id' => $this->memberRoleId,
        ]);
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $this->administrator->id,
            'action' => 'base.user.created',
            'subject_id' => $member->id,
        ]);

        $this->actingAs($this->administrator)->patch(route('admin.users.update', $member->id), [
            'name' => $member->name,
            'email' => $member->email,
            'is_active' => '1',
            'role_ids' => [$this->memberRoleId],
        ])->assertRedirect(route('admin.users'));
        $this->assertSame(0, $member->fresh()?->auth_version);

        $foreignOrganizationId = $this->createOrganization();
        $foreignRoleId = $this->app->make(RoleManager::class)->createRole(
            $foreignOrganizationId,
            'foreign',
            'Foreign role',
            ['base.audit.read'],
        );

        $this->actingAs($this->administrator)->from(route('admin.users'))->post(route('admin.users.store'), [
            'name' => 'Cross organization',
            'email' => 'cross@example.com',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'role_ids' => [$foreignRoleId],
        ])->assertRedirect(route('admin.users'))->assertSessionHasErrors('role_ids.0');

        $this->assertDatabaseMissing('base_users', ['email' => 'cross@example.com']);
    }

    public function test_disabling_a_user_revokes_tokens_and_invalidates_old_sessions(): void
    {
        $member = User::query()->create([
            'organization_id' => $this->organizationId,
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'a-long-enough-password',
        ]);
        $this->app->make(RoleManager::class)->assign($member, $this->memberRoleId);
        $token = $member->createToken('integration', ['base.audit.read'])->accessToken;

        $this->actingAs($this->administrator)->patch(route('admin.users.update', $member->id), [
            'name' => $member->name,
            'email' => $member->email,
            'is_active' => '0',
            'role_ids' => [$this->memberRoleId],
        ])->assertRedirect(route('admin.users'));

        $this->assertFalse($member->fresh()?->is_active);
        $this->assertSame(1, $member->fresh()?->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $this->administrator->id,
            'action' => 'base.user.updated',
            'subject_id' => $member->id,
        ]);

        $this->actingAs($this->administrator)->patch(route('admin.users.update', $member->id), [
            'name' => $member->name,
            'email' => $member->email,
            'is_active' => '1',
            'role_ids' => [$this->memberRoleId],
        ])->assertRedirect(route('admin.users'));

        $member->refresh();
        $this->assertTrue($member->is_active);
        $this->assertSame(2, $member->auth_version);
        $this->actingAs($member)->withSession(['auth_version' => 0])->get('/')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_administrator_cannot_remove_their_own_or_last_administrator_access(): void
    {
        $administratorRoleId = DB::table('base_user_roles')
            ->where('user_id', $this->administrator->id)
            ->value('role_id');

        $this->actingAs($this->administrator)->from(route('admin.users'))->patch(
            route('admin.users.update', $this->administrator->id),
            [
                'name' => $this->administrator->name,
                'email' => $this->administrator->email,
                'is_active' => '0',
                'role_ids' => [(string) $administratorRoleId],
            ],
        )->assertRedirect(route('admin.users'))->assertSessionHasErrors('role_ids');

        $this->assertTrue($this->administrator->fresh()?->is_active);
    }

    public function test_only_authorized_users_can_manage_roles(): void
    {
        $member = User::query()->create([
            'organization_id' => $this->organizationId,
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'a-long-enough-password',
        ]);
        $this->app->make(RoleManager::class)->assign($member, $this->memberRoleId);

        $this->actingAs($member)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($this->administrator)->get(route('admin.roles'))
            ->assertOk()
            ->assertSee('Rôles et permissions');
    }

    public function test_administrator_can_reset_another_users_lost_mfa_factor(): void
    {
        $member = User::query()->create([
            'organization_id' => $this->organizationId,
            'name' => 'Member',
            'email' => 'mfa-member@example.com',
            'password' => 'a-long-enough-password',
        ]);
        $member->forceFill([
            'mfa_secret' => Crypt::encryptString('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'),
            'mfa_enabled_at' => now(),
        ])->save();
        $this->app->make(MfaService::class)->replaceRecoveryCodes($member);
        $token = $member->createToken('mfa-member', ['base.audit.read'])->accessToken;

        $this->actingAs($this->administrator)->delete(route('admin.users.mfa.reset', $member->id))
            ->assertRedirect(route('admin.users'));

        $member->refresh();
        $this->assertNull($member->mfa_enabled_at);
        $this->assertNull($member->mfa_secret);
        $this->assertSame(1, $member->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseMissing('base_user_recovery_codes', ['user_id' => $member->id]);
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $this->administrator->id,
            'action' => 'base.user.mfa_reset',
            'subject_id' => $member->id,
        ]);
    }

    public function test_administrator_can_create_and_update_least_privilege_roles(): void
    {
        $this->actingAs($this->administrator)->post(route('admin.roles.store'), [
            'code' => 'sales_viewer',
            'name' => 'Consultation ventes',
            'permissions' => ['base.audit.read'],
        ])->assertRedirect(route('admin.roles'));

        $roleId = DB::table('base_roles')
            ->where('organization_id', $this->organizationId)
            ->where('code', 'sales_viewer')
            ->value('id');
        $this->assertDatabaseHas('base_role_permissions', [
            'role_id' => $roleId,
            'permission_code' => 'base.audit.read',
        ]);

        $this->actingAs($this->administrator)->patch(route('admin.roles.update', $roleId), [
            'permissions' => [],
        ])->assertRedirect(route('admin.roles'));

        $this->assertDatabaseMissing('base_role_permissions', [
            'role_id' => $roleId,
            'permission_code' => 'base.audit.read',
        ]);
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organization '.substr($id, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
