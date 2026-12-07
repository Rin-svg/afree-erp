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
 * Contacts and addresses of a partner (afree_partners, part of Sarah).
 */
final class PartnerContactsAddressesTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'partners.contact.read', 'partners.contact.manage',
        'partners.address.read', 'partners.address.manage',
    ];

    private string $acme;

    private string $partner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
        $this->partner = $this->createPartner($this->acme, 'Société Ndiaye SARL');
    }

    // ---------- Contacts ----------

    public function test_a_partner_can_have_two_contacts_and_only_one_primary(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);

        $first = $this->withToken($token)->postJson($this->url('contacts'), [
            'first_name' => 'Amadou', 'last_name' => 'Ndiaye', 'job_title' => 'Directeur', 'email' => 'amadou@ndiaye.example',
        ])->assertCreated()->assertJsonPath('data.is_primary', true); // first contact = primary

        $this->forgetAuthentication();
        $this->withToken($token)->postJson($this->url('contacts'), [
            'first_name' => 'Awa', 'last_name' => 'Fotso', 'job_title' => 'Comptable', 'is_primary' => true,
        ])->assertCreated()->assertJsonPath('data.is_primary', true);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson($this->url('contacts'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.last_name', 'Fotso'); // primary listed first

        $this->assertDatabaseHas('afreepartners_contact', ['id' => $first->json('data.id'), 'is_primary' => false]);
        $this->assertSame(1, DB::table('afreepartners_contact')->where('is_primary', true)->count());
        $this->assertSame(2, DB::table('base_audit_log')->where('action', 'partners.contact.added')->count());
    }

    public function test_a_contact_can_be_updated_and_removed(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
        $id = $this->withToken($token)->postJson($this->url('contacts'), ['first_name' => 'Amadou', 'last_name' => 'Ndiaye'])
            ->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson($this->url("contacts/{$id}"), ['phone' => '+237 600 00 00 00'])
            ->assertOk()
            ->assertJsonPath('data.phone', '+237 600 00 00 00');

        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson($this->url("contacts/{$id}"))->assertNoContent();
        $this->assertDatabaseMissing('afreepartners_contact', ['id' => $id]);
    }

    public function test_removing_the_primary_contact_promotes_another_one(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
        $primary = $this->withToken($token)->postJson($this->url('contacts'), ['first_name' => 'A', 'last_name' => 'One'])->json('data.id');
        $this->forgetAuthentication();
        $other = $this->withToken($token)->postJson($this->url('contacts'), ['first_name' => 'B', 'last_name' => 'Two'])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson($this->url("contacts/{$primary}"))->assertNoContent();

        $this->assertDatabaseHas('afreepartners_contact', ['id' => $other, 'is_primary' => true]);
    }

    public function test_an_invalid_contact_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);

        $this->withToken($token)->postJson($this->url('contacts'), ['first_name' => 'Amadou', 'email' => 'not-an-email'])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('afreepartners_contact')->count());
    }

    // ---------- Addresses ----------

    public function test_a_partner_can_have_a_billing_and_a_delivery_address(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);

        $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'billing', 'line1' => 'Rue Joss', 'city' => 'Douala', 'country' => 'cm',
        ])->assertCreated()
            ->assertJsonPath('data.country', 'CM')
            ->assertJsonPath('data.is_default', true);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'delivery', 'line1' => 'Avenue Kennedy', 'city' => 'Yaoundé', 'country' => 'CM',
        ])->assertCreated()->assertJsonPath('data.is_default', true); // default of its own type

        $this->forgetAuthentication();
        $this->withToken($token)->getJson($this->url('addresses').'?type=delivery')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.city', 'Yaoundé');
    }

    public function test_only_one_default_address_per_type(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
        $old = $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'billing', 'line1' => 'Rue Joss', 'city' => 'Douala', 'country' => 'CM',
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'billing', 'line1' => 'Bonapriso', 'city' => 'Douala', 'country' => 'CM', 'is_default' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('afreepartners_address', ['id' => $old, 'is_default' => false]);
        $this->assertSame(1, DB::table('afreepartners_address')->where('type', 'billing')->where('is_default', true)->count());
    }

    public function test_an_unknown_address_type_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);

        $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'holiday', 'line1' => 'Plage', 'city' => 'Kribi', 'country' => 'CM',
        ])->assertUnprocessable();

        $this->assertSame(0, DB::table('afreepartners_address')->count());
    }

    // ---------- Business rules and security ----------

    public function test_an_archived_partner_cannot_receive_a_contact_or_an_address(): void
    {
        DB::table('afreepartners_partner')->where('id', $this->partner)->update(['status' => 'archived']);
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);

        $this->withToken($token)->postJson($this->url('contacts'), ['first_name' => 'A', 'last_name' => 'B'])
            ->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($token)->postJson($this->url('addresses'), [
            'type' => 'billing', 'line1' => 'Rue Joss', 'city' => 'Douala', 'country' => 'CM',
        ])->assertStatus(409);

        // Still readable.
        $this->forgetAuthentication();
        $this->withToken($token)->getJson($this->url('contacts'))->assertOk();
    }

    public function test_an_unknown_partner_returns_404(): void
    {
        $token = $this->tokenFor($this->acme, 'sales@acme.test', self::ALL);
        $unknown = (string) Str::uuid();

        $this->withToken($token)->getJson("/api/v1/partners/{$unknown}/contacts")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/partners/{$unknown}/addresses", [
            'type' => 'billing', 'line1' => 'Rue Joss', 'city' => 'Douala', 'country' => 'CM',
        ])->assertNotFound();
    }

    public function test_a_partner_of_another_organization_is_invisible(): void
    {
        $globex = $this->createOrganization('Globex');
        $token = $this->tokenFor($globex, 'spy@globex.test', self::ALL);

        $this->withToken($token)->getJson($this->url('contacts'))->assertNotFound();
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->getJson($this->url('contacts'))->assertUnauthorized();

        $readOnly = $this->tokenFor($this->acme, 'reader@acme.test', ['partners.contact.read', 'partners.address.read']);
        $this->withToken($readOnly)->postJson($this->url('contacts'), ['first_name' => 'A', 'last_name' => 'B'])
            ->assertForbidden();
        $this->forgetAuthentication();
        $this->withToken($readOnly)->postJson($this->url('addresses'), [
            'type' => 'billing', 'line1' => 'Rue Joss', 'city' => 'Douala', 'country' => 'CM',
        ])->assertForbidden();

        $this->assertSame(0, DB::table('afreepartners_contact')->count());
        $this->assertSame(0, DB::table('afreepartners_address')->count());
    }

    // ---------- Helpers ----------

    private function url(string $path): string
    {
        return "/api/v1/partners/{$this->partner}/{$path}";
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** Inserted directly: the partner API (Yann's part) is not needed here. */
    private function createPartner(string $organization, string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('afreepartners_partner')->insert([
            'id' => $id, 'organization_id' => $organization, 'name' => $name,
            'is_customer' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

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
