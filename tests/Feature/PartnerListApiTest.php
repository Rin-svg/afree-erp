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
 * Listing, filtering and pagination of partners (issue #7).
 */
final class PartnerListApiTest extends TestCase
{
    use RefreshDatabase;

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');

        $this->insertPartner($this->acme, 'Alpha SARL', customer: true, supplier: false);
        $this->insertPartner($this->acme, 'Beta SA', customer: false, supplier: true);
        $this->insertPartner($this->acme, 'Gamma & Fils', customer: true, supplier: false, status: 'archived');
        $this->insertPartner($this->createOrganization('Globex'), 'Delta Ltd', customer: true, supplier: false);
    }

    public function test_partners_are_listed_with_stable_order_and_pagination(): void
    {
        $token = $this->tokenFor('reader@acme.test');

        $this->withToken($token)->getJson('/api/v1/partners')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Alpha SARL')
            ->assertJsonPath('data.1.name', 'Beta SA')
            ->assertJsonPath('data.2.name', 'Gamma & Fils')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 50);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 3);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Gamma & Fils');
    }

    public function test_filters_narrow_the_list(): void
    {
        $token = $this->tokenFor('reader@acme.test');

        $this->withToken($token)->getJson('/api/v1/partners?status=archived')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Gamma & Fils');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?q=beta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Beta SA');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?is_supplier=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Beta SA');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?is_customer=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_invalid_filters_are_refused(): void
    {
        $token = $this->tokenFor('reader@acme.test');

        $this->withToken($token)->getJson('/api/v1/partners?status=on_hold')->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/partners?per_page=500')->assertUnprocessable();
    }

    public function test_listing_requires_a_token_and_the_read_permission(): void
    {
        $this->getJson('/api/v1/partners')->assertUnauthorized();

        $withoutPermission = $this->tokenFor('other@acme.test', ['partners.contact.read']);
        $this->forgetAuthentication();
        $this->withToken($withoutPermission)->getJson('/api/v1/partners')->assertForbidden();
    }

    private function insertPartner(string $organization, string $name, bool $customer, bool $supplier, string $status = 'active'): void
    {
        DB::table('afreepartners_partner')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $organization,
            'name' => $name,
            'is_customer' => $customer,
            'is_supplier' => $supplier,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $email, array $permissions = ['partners.partner.read']): string
    {
        $user = User::query()->create([
            'organization_id' => $this->acme,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($this->acme, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
