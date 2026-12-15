<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\PersonalAccessToken;
use Afree\Base\Identity\User;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ApiTokensTest extends TestCase
{
    use RefreshDatabase;

    private string $organization;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->register(DemoServiceProvider::class);
        // Several organizations: nothing may be guessed, the token decides.
        $this->createOrganization();
        $this->organization = $this->createOrganization();
        $this->user = User::query()->create([
            'organization_id' => $this->organization,
            'name' => 'Intégration',
            'email' => 'api@example.com',
            'password' => 'a-long-passphrase',
        ]);
        DB::table('demo_probe')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->organization,
            'status' => 'ready',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_a_token_with_the_ability_reaches_a_protected_route_in_its_organization(): void
    {
        $this->grant('demo.probe.read');
        $token = $this->user->createToken('test', ['demo.probe.read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/demo/probes')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_api_clients_without_a_json_accept_header_get_a_401_problem(): void
    {
        // A plain curl call: no Accept header, no token. Must not try to
        // redirect to a login page.
        $this->get('/api/v1/demo/probes')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'https://afree-erp.dev/problems/unauthenticated');
    }

    public function test_a_token_cannot_use_a_permission_outside_its_abilities(): void
    {
        $this->grant('demo.probe.read');
        $token = $this->user->createToken('menu only', ['base.audit.read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/demo/probes')
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_a_token_never_exceeds_the_rights_of_its_user(): void
    {
        $token = $this->user->createToken('everything', ['*'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/demo/probes')->assertForbidden();
    }

    public function test_expired_and_unknown_tokens_are_rejected(): void
    {
        $this->grant('demo.probe.read');
        $expired = $this->user->createToken('old', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($expired)->getJson('/api/v1/demo/probes')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken('1|not-a-real-token')->getJson('/api/v1/demo/probes')->assertUnauthorized();
    }

    public function test_tokens_are_stored_hashed_in_the_core_table(): void
    {
        $plain = $this->user->createToken('test', ['demo.probe.read'])->plainTextToken;

        $row = DB::table('base_personal_access_tokens')->sole();
        $this->assertSame($this->user->id, $row->tokenable_id);
        $this->assertStringNotContainsString(explode('|', $plain)[1], (string) $row->token);
        $this->assertInstanceOf(PersonalAccessToken::class, PersonalAccessToken::findToken($plain));
    }

    public function test_the_command_issues_a_limited_token(): void
    {
        $this->artisan('afree:tokens:issue', [
            'email' => 'API@example.com',
            'name' => 'Intégration comptable',
            '--ability' => ['demo.probe.read'],
            '--expires' => 30,
        ])->expectsOutputToContain('Copy this token now')->assertSuccessful();

        $token = PersonalAccessToken::query()->sole();
        $this->assertSame(['demo.probe.read'], $token->abilities);
        $this->assertTrue($token->expires_at?->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_the_command_gives_tokens_a_bounded_default_expiration(): void
    {
        $this->artisan('afree:tokens:issue', [
            'email' => 'api@example.com',
            'name' => 'Default expiry',
            '--ability' => ['demo.probe.read'],
        ])->expectsOutputToContain('Copy this token now')->assertSuccessful();

        $token = PersonalAccessToken::query()->sole();
        $this->assertTrue($token->expires_at?->between(now()->addDays(89), now()->addDays(91)));
    }

    public function test_the_command_rejects_unbounded_or_excessive_expiration_values(): void
    {
        foreach (['0', '-1', '366', '1.5', '1e2'] as $days) {
            $this->artisan('afree:tokens:issue', [
                'email' => 'api@example.com',
                'name' => 'Invalid expiry',
                '--ability' => ['demo.probe.read'],
                '--expires' => $days,
            ])->assertExitCode(2);
        }

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_the_cli_token_issuer_is_disabled_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->artisan('afree:tokens:issue', [
            'email' => 'api@example.com',
            'name' => 'Production token',
            '--ability' => ['demo.probe.read'],
        ])->expectsOutputToContain('issue tokens from the authenticated account security page')
            ->assertFailed();

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_a_user_can_create_and_revoke_only_their_own_scoped_tokens(): void
    {
        $this->grant('demo.probe.read');

        $response = $this->actingAs($this->user)->post('/account/api-tokens', [
            'name' => 'ERP integration',
            'abilities' => ['demo.probe.read'],
            'expires_in_days' => 30,
        ]);

        $response->assertOk()
            ->assertViewIs('account.api-token-created')
            ->assertSee('Copiez-le maintenant', false);

        $plainTextToken = null;
        $response->assertViewHas('plainTextToken', function (mixed $value) use (&$plainTextToken): bool {
            $plainTextToken = $value;

            return is_string($value);
        });
        $token = PersonalAccessToken::query()->sole();
        $response->assertSee(e((string) $plainTextToken), false);
        $this->assertSame($token->getKey(), PersonalAccessToken::findToken((string) $plainTextToken)?->getKey());

        $this->assertSame(['demo.probe.read'], $token->abilities);
        $this->assertTrue($token->expires_at?->between(now()->addDays(29), now()->addDays(31)));
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $this->user->id,
            'action' => 'base.token.issued',
            'subject_id' => (string) $token->getKey(),
        ]);

        $otherUser = User::query()->create([
            'organization_id' => $this->organization,
            'name' => 'Other user',
            'email' => 'other@example.com',
            'password' => 'a-long-passphrase',
        ]);
        $otherToken = $otherUser->createToken('not yours', ['demo.probe.read'])->accessToken;

        $this->delete(route('account.api-tokens.destroy', $otherToken->getKey()))->assertNotFound();
        $this->assertDatabaseHas('base_personal_access_tokens', ['id' => $otherToken->getKey()]);

        $this->delete(route('account.api-tokens.destroy', $token->getKey()))
            ->assertRedirect(route('account.api-tokens'));
        $this->assertDatabaseMissing('base_personal_access_tokens', ['id' => $token->getKey()]);
        $this->assertDatabaseHas('base_audit_log', [
            'actor_id' => $this->user->id,
            'action' => 'base.token.revoked',
            'subject_id' => (string) $token->getKey(),
        ]);
    }

    public function test_a_user_cannot_issue_a_token_with_permissions_they_do_not_have(): void
    {
        $this->actingAs($this->user)->from('/account/api-tokens')->post('/account/api-tokens', [
            'name' => 'Overbroad token',
            'abilities' => ['demo.probe.read'],
        ])->assertRedirect('/account/api-tokens')->assertSessionHasErrors('abilities');

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_the_command_refuses_unknown_permissions_and_users(): void
    {
        $this->artisan('afree:tokens:issue', ['email' => 'api@example.com', 'name' => 'x', '--ability' => ['demo.probe.fly']])
            ->expectsOutputToContain('Unknown permission(s): demo.probe.fly')
            ->assertExitCode(2);
        $this->artisan('afree:tokens:issue', ['email' => 'api@example.com', 'name' => 'x'])->assertExitCode(2);
        $this->artisan('afree:tokens:issue', ['email' => 'nobody@example.com', 'name' => 'x', '--ability' => ['*']])->assertFailed();

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    private function grant(string $permission): void
    {
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($this->user, $roles->createRole($this->organization, 'integration', 'Intégration', [$permission]));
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
