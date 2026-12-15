<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Partner CRUD API (afree_partners, part of Yann's issue #7).
 */
final class PartnerCrudApiTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'partners.partner.read', 'partners.partner.create',
        'partners.partner.update', 'partners.partner.archive',
    ];

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
    }

    public function test_a_partner_can_be_created_read_updated_and_archived(): void
    {
        $created = $this->withToken($this->token)->postJson('/api/v1/partners', [
            'name' => 'Société Ndiaye SARL',
            'is_customer' => true,
            'email' => 'contact@ndiaye.example',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Société Ndiaye SARL')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_customer', true)
            ->assertJsonPath('data.is_supplier', false);

        $id = (string) $created->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/partners/{$id}")
            ->assertOk()
            ->assertJsonPath('data.email', 'contact@ndiaye.example');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/partners/{$id}", [
            'phone' => '+237 600 00 00 00',
            'is_supplier' => true,
        ])->assertOk()
            ->assertJsonPath('data.phone', '+237 600 00 00 00')
            ->assertJsonPath('data.is_supplier', true);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/partners/{$id}/archive")
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'partners.partner_created', 'event_version' => 1, 'organization_id' => $this->acme]);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'partners.partner_updated']);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'partners.partner_archived']);
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'partners.partner.created')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'partners.partner.updated')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'partners.partner.archived')->count());

        $payload = json_decode((string) DB::table('base_outbox')->where('event_name', 'partners.partner_created')->value('payload'), true);
        $this->assertSame($id, $payload['partner_id']);
        $this->assertSame('Société Ndiaye SARL', $payload['name']);
    }

    public function test_a_partner_must_be_customer_or_supplier(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/partners', ['name' => 'Sans rôle'])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('afreepartners_partner')->count());
        $this->assertSame(0, DB::table('base_outbox')->count());
    }

    public function test_removing_both_roles_is_refused_and_reverts_the_update(): void
    {
        $id = $this->createPartnerViaApi();

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/partners/{$id}", [
            'name' => 'Nom modifié',
            'is_customer' => false,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('afreepartners_partner', ['id' => $id, 'name' => 'Société Ndiaye SARL', 'is_customer' => true]);
    }

    public function test_a_partner_name_cannot_be_emptied(): void
    {
        $id = $this->createPartnerViaApi();

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/partners/{$id}", ['name' => '   '])
            ->assertUnprocessable();

        $this->assertDatabaseHas('afreepartners_partner', ['id' => $id, 'name' => 'Société Ndiaye SARL']);
    }

    public function test_an_archived_partner_is_read_only_and_archiving_twice_is_a_no_op(): void
    {
        $id = $this->createPartnerViaApi();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/partners/{$id}/archive")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/partners/{$id}", ['phone' => '+237 600 00 00 00'])
            ->assertStatus(409);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/partners/{$id}/archive")
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/partners/{$id}")->assertOk();

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'partners.partner_archived')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'partners.partner.archived')->count());
    }

    public function test_an_unknown_partner_returns_404(): void
    {
        $unknown = (string) Str::uuid();

        $this->withToken($this->token)->getJson("/api/v1/partners/{$unknown}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/partners/{$unknown}", ['phone' => '1'])->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/partners/{$unknown}/archive")->assertNotFound();
    }

    public function test_partners_of_another_organization_are_invisible(): void
    {
        $id = $this->createPartnerViaApi();
        $globex = $this->createOrganization('Globex');
        $spy = $this->tokenFor($globex, 'spy@globex.test', self::ALL);

        $this->forgetAuthentication();
        $this->withToken($spy)->getJson("/api/v1/partners/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($spy)->getJson('/api/v1/partners')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->postJson('/api/v1/partners', ['name' => 'Anonyme', 'is_customer' => true])
            ->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, 'reader@acme.test', ['partners.partner.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson('/api/v1/partners', ['name' => 'Anonyme', 'is_customer' => true])
            ->assertForbidden();

        $this->assertSame(0, DB::table('afreepartners_partner')->count());
    }

    private function createPartnerViaApi(): string
    {
        $id = (string) $this->withToken($this->token)->postJson('/api/v1/partners', [
            'name' => 'Société Ndiaye SARL',
            'is_customer' => true,
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();

        return $id;
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organization, string $email, array $permissions): string
    {
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($organization, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
