<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use App\Security\MfaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MfaAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'MFA test organization',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->administrator = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'MFA admin',
            'email' => 'mfa-admin@example.com',
            'password' => 'a-strong-password',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roleId = $roles->createRole($organizationId, 'administrator', 'Administrateur', administrator: true);
        $roles->assign($this->administrator, $roleId);
    }

    public function test_privileged_users_must_enroll_before_using_the_application(): void
    {
        $this->actingAs($this->administrator)->get('/')
            ->assertRedirect(route('account.security'))
            ->assertSessionHas('status');

        $this->get(route('account.security'))->assertOk()
            ->assertSee('Configurer la double authentification');
    }

    public function test_privileged_users_without_mfa_cannot_use_protected_api_routes(): void
    {
        $this->actingAs($this->administrator)
            ->getJson('/api/v1/base/menu')
            ->assertForbidden();
    }

    public function test_mfa_enrollment_shows_recovery_codes_once_and_enables_admin_access(): void
    {
        $token = $this->administrator->createToken('before-mfa', ['base.users.manage'])->accessToken;
        $this->actingAs($this->administrator)
            ->post(route('account.security.mfa.setup'))
            ->assertRedirect(route('account.security'));

        $setupPage = $this->get(route('account.security'))->assertOk();
        $secret = $setupPage->viewData('pendingSecret');
        $this->assertIsString($secret);
        $code = $this->app->make(MfaService::class)->codeAt($secret, time());

        $this->post(route('account.security.mfa.enable'), ['code' => $code])
            ->assertRedirect(route('account.security'));

        $this->assertDatabaseHas('base_users', [
            'id' => $this->administrator->id,
            'mfa_enabled_at' => $this->administrator->fresh()?->mfa_enabled_at,
        ]);
        $this->assertNotSame($secret, DB::table('base_users')->where('id', $this->administrator->id)->value('mfa_secret'));
        $this->assertDatabaseCount('base_user_recovery_codes', 10);
        $this->assertSame(1, $this->administrator->fresh()?->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);

        $securityPage = $this->get(route('account.security'))->assertOk();
        $codes = $securityPage->viewData('recoveryCodes');
        $this->assertCount(10, $codes);
        $securityPage->assertSee($codes[0]);
        $this->get(route('account.security'))->assertDontSee($codes[0]);

        $this->administrator->refresh();
        $this->actingAs($this->administrator)->get('/')->assertOk();
    }

    public function test_recovery_codes_are_one_time_login_credentials(): void
    {
        $recoveryCode = $this->enableMfaAndGetRecoveryCode();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', [
            'email' => $this->administrator->email,
            'password' => 'a-strong-password',
        ])->assertRedirect(route('login.mfa'));

        $this->from(route('login.mfa'))->post(route('login.mfa.verify'), ['code' => $recoveryCode])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->administrator);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', [
            'email' => $this->administrator->email,
            'password' => 'a-strong-password',
        ])->assertRedirect(route('login.mfa'));
        $this->from(route('login.mfa'))->post(route('login.mfa.verify'), ['code' => $recoveryCode])
            ->assertRedirect(route('login.mfa'))
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_totp_codes_cannot_be_replayed(): void
    {
        $service = $this->app->make(MfaService::class);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->actingAs($this->administrator)->post(route('account.security.mfa.setup'));
        $secret = $this->get(route('account.security'))->viewData('pendingSecret');
        $code = $service->codeAt($secret, time());

        $this->post(route('account.security.mfa.enable'), ['code' => $code])
            ->assertRedirect(route('account.security'));
        $this->post('/logout');
        $this->post('/login', [
            'email' => $this->administrator->email,
            'password' => 'a-strong-password',
        ])->assertRedirect(route('login.mfa'));

        $this->from(route('login.mfa'))->post(route('login.mfa.verify'), ['code' => $code])
            ->assertRedirect(route('login.mfa'))
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_disabling_mfa_requires_reauthentication_and_revokes_tokens(): void
    {
        $service = $this->app->make(MfaService::class);
        $this->actingAs($this->administrator)->post(route('account.security.mfa.setup'));
        $secret = $this->get(route('account.security'))->viewData('pendingSecret');
        $this->post(route('account.security.mfa.enable'), [
            'code' => $service->codeAt($secret, time()),
        ]);
        $this->administrator->refresh();
        $token = $this->administrator->createToken('admin-integration', ['base.users.manage'])->accessToken;

        $this->from(route('account.security'))->delete(route('account.security.mfa.disable'), [
            'password' => 'a-strong-password',
            'code' => $service->codeAt($secret, time() + 30),
        ])->assertRedirect(route('login'));

        $this->assertNull($this->administrator->fresh()?->mfa_enabled_at);
        $this->assertSame(2, $this->administrator->fresh()?->auth_version);
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertGuest();
    }

    private function enableMfaAndGetRecoveryCode(): string
    {
        $this->actingAs($this->administrator)->post(route('account.security.mfa.setup'));
        $secret = $this->get(route('account.security'))->viewData('pendingSecret');
        $code = $this->app->make(MfaService::class)->codeAt($secret, time());
        $this->post(route('account.security.mfa.enable'), ['code' => $code]);
        $recoveryCodes = $this->get(route('account.security'))->viewData('recoveryCodes');
        $this->assertCount(10, $recoveryCodes);

        return $recoveryCodes[0];
    }
}
