<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RbacAuthorizer;
use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Ui\Test\UiTestServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SharedExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_change_the_interface_language(): void
    {
        $this->from('/login')->post(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect('/login');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="en">', escape: false)
            ->assertSee('Welcome to Afree-ERP')
            ->assertSee('Sign in');
    }

    public function test_user_can_save_a_name_and_language_preference(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => 'Alex Example',
            'locale' => 'en',
        ])->assertRedirect(route('account.profile'));

        $this->assertDatabaseHas('base_users', [
            'id' => $user->id,
            'name' => 'Alex Example',
            'locale' => 'en',
        ]);
        $this->assertDatabaseHas('base_audit_log', [
            'organization_id' => $user->organization_id,
            'actor_id' => $user->id,
            'action' => 'base.user.settings_updated',
            'subject_id' => $user->id,
        ]);

        $this->get(route('account.profile'))
            ->assertOk()
            ->assertSee('<html lang="en">', escape: false)
            ->assertSee('Profile and preferences')
            ->assertSee('Alex Example');
    }

    public function test_each_user_can_upload_and_view_only_their_own_profile_photo(): void
    {
        Storage::fake('local');
        $user = $this->createUser();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/YqgAAAAASUVORK5CYII=', true);

        $this->actingAs($user)->patch(route('account.profile.update'), [
            'name' => $user->name,
            'locale' => $user->locale,
            'profile_photo' => UploadedFile::fake()->createWithContent('avatar.png', $png),
        ])->assertRedirect(route('account.profile'));

        $user->refresh();
        $this->assertIsString($user->profile_photo_path);
        Storage::disk('local')->assertExists($user->profile_photo_path);
        $this->get(route('account.profile.photo'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        $this->get(route('account.profile'))
            ->assertOk()
            ->assertSee('profile-photo-viewer')
            ->assertSee(__('ui.account.profile_photo_view'))
            ->assertSee(route('account.profile.photo'), false);

        $this->actingAs($this->createUser())->get(route('account.profile.photo'))->assertNotFound();
    }

    public function test_activated_modules_are_visible_and_open_their_overviews(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get(route('modules.inventory'))->assertNotFound();
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_crm'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_hr'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_reporting'])->assertSuccessful();
        $roleId = $this->app->make(RoleManager::class)->createRole(
            (string) $user->organization_id,
            'module_reader',
            'Module reader',
            [
                'crm.opportunity.read',
                'demo.probe.read',
                'hr.employee.read',
                'inventory.stock.read',
                'reporting.dashboard.read',
            ],
        );
        $this->app->make(RoleManager::class)->assign($user, $roleId);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(__('modules')['demo.section'])
            ->assertSee(__('modules')['inventory.section'])
            ->assertSee(__('modules')['crm.section'])
            ->assertSee(__('modules')['hr.section'])
            ->assertSee(__('modules')['reporting.section'])
            ->assertSee('/modules/inventory', false);

        $this->get(route('modules.demo'))
            ->assertOk()
            ->assertSee(__('modules')['demo.name']);
        $this->get(route('demo.probes'))
            ->assertOk()
            ->assertSee(__('modules')['demo.probes']);
        $this->get(route('modules.inventory'))
            ->assertOk()
            ->assertSee(__('modules')['inventory.name'])
            ->assertSee(__('ui.module_overview.notice'));
    }

    public function test_user_language_falls_back_to_the_organization_default(): void
    {
        $user = $this->createUser();
        DB::table('base_organizations')->where('id', $user->organization_id)->update(['locale' => 'en']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en">', escape: false)
            ->assertSee('Your business applications');
    }

    public function test_shared_account_and_administration_screens_render_in_english(): void
    {
        $user = $this->createUser();
        $this->artisan('afree:modules:discover')->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_ui_test'])->assertSuccessful();
        $this->app->register(UiTestServiceProvider::class);
        DB::table('base_organizations')->where('id', $user->organization_id)->update(['locale' => 'en']);
        $roleId = (string) Str::uuid();
        DB::table('base_roles')->insert([
            'id' => $roleId,
            'organization_id' => $user->organization_id,
            'code' => 'administrator',
            'name' => 'Administrator',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('base_role_permissions')->insert([
            ['role_id' => $roleId, 'permission_code' => 'base.organization.manage'],
            ['role_id' => $roleId, 'permission_code' => 'base.users.manage'],
            ['role_id' => $roleId, 'permission_code' => 'base.roles.manage'],
        ]);
        DB::table('base_user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
        ]);
        $user->forceFill(['mfa_enabled_at' => now()])->save();

        $this->actingAs($user)->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Profile and preferences')
            ->assertDontSee('ui.');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Test module')
            ->assertDontSee('ui.');
        $this->get(route('account.security'))
            ->assertOk()
            ->assertSee('Account security')
            ->assertDontSee('ui.');
        $this->get(route('account.api-tokens'))
            ->assertOk()
            ->assertSee('API tokens')
            ->assertDontSee('ui.');
        $this->get(route('admin.organization'))
            ->assertOk()
            ->assertSee('Organization settings')
            ->assertDontSee('ui.');
        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Organization users')
            ->assertDontSee('ui.');
        $this->get(route('admin.roles'))
            ->assertOk()
            ->assertSee('Roles and permissions')
            ->assertSee('Manage organization settings')
            ->assertDontSee('ui.');
    }

    public function test_organization_settings_require_permission_and_update_only_the_current_organization(): void
    {
        $user = $this->createUser();
        $otherOrganizationId = $this->createOrganization();

        $this->actingAs($user)->get(route('admin.organization'))->assertForbidden();

        $roleId = (string) Str::uuid();
        DB::table('base_roles')->insert([
            'id' => $roleId,
            'organization_id' => $user->organization_id,
            'code' => 'organization_manager',
            'name' => 'Organization manager',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('base_role_permissions')->insert([
            'role_id' => $roleId,
            'permission_code' => 'base.organization.manage',
        ]);
        DB::table('base_user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
        ]);
        $this->app->make(RbacAuthorizer::class)->flush();
        $user->forceFill(['mfa_enabled_at' => now()])->save();

        $this->actingAs($user)->get(route('admin.organization'))->assertOk();
        $this->patch(route('admin.organization.update'), [
            'name' => 'Updated workspace',
            'legal_name' => 'Updated workspace Ltd.',
            'currency' => 'eur',
            'locale' => 'en',
            'timezone' => 'Europe/Paris',
        ])->assertRedirect(route('admin.organization'));

        $this->assertDatabaseHas('base_organizations', [
            'id' => $user->organization_id,
            'name' => 'Updated workspace',
            'legal_name' => 'Updated workspace Ltd.',
            'currency' => 'EUR',
            'locale' => 'en',
            'timezone' => 'Europe/Paris',
        ]);
        $this->assertDatabaseHas('base_organizations', [
            'id' => $otherOrganizationId,
            'name' => 'Organisation '.$otherOrganizationId,
            'locale' => 'fr',
        ]);
        $this->assertDatabaseHas('base_audit_log', [
            'organization_id' => $user->organization_id,
            'actor_id' => $user->id,
            'action' => 'base.organization.settings_updated',
            'subject_id' => $user->organization_id,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="en">', escape: false);

        $this->patch(route('admin.organization.update'), [
            'name' => 'Invalid update',
            'currency' => 'US',
            'locale' => 'en',
            'timezone' => 'Not/A_Timezone',
        ])->assertSessionHasErrors(['currency', 'timezone']);
        $this->assertDatabaseMissing('base_organizations', [
            'id' => $user->organization_id,
            'name' => 'Invalid update',
        ]);
    }

    private function createUser(): User
    {
        return User::query()->create([
            'organization_id' => $this->createOrganization(),
            'name' => 'Test User',
            'email' => 'test.'.Str::random(8).'@example.com',
            'password' => 'a-strong-password',
        ]);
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
}
