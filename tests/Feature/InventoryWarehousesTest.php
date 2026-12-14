<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Warehouses of the stock module (afree_inventory, part of leandrafouda72).
 */
final class InventoryWarehousesTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = ['inventory.stock.read', 'inventory.warehouse.manage'];

    private const string URL = '/api/v1/inventory/warehouses';

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
        $this->acme = $this->createOrganization('Acme');
    }

    public function test_the_first_warehouse_becomes_the_default_one(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);

        $this->withToken($token)->postJson(self::URL, ['code' => 'dla-01', 'name' => 'Douala Bonabéri', 'address' => 'Zone industrielle'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'DLA-01') // stored in upper case
            ->assertJsonPath('data.is_default', true);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé'])
            ->assertCreated()
            ->assertJsonPath('data.is_default', false);

        $this->assertSame(2, DB::table('base_audit_log')->where('action', 'inventory.warehouse.created')->count());
    }

    public function test_only_one_default_warehouse_per_organization(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $first = $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala'])->json('data.id');

        $this->forgetAuthentication();
        $second = $this->withToken($token)->postJson(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé', 'is_default' => true])
            ->assertCreated()
            ->assertJsonPath('data.is_default', true)
            ->json('data.id');

        $this->assertDatabaseHas('inventory_warehouses', ['id' => $first, 'is_default' => false]);
        $this->assertSame(1, DB::table('inventory_warehouses')->where('is_default', true)->count());

        // Moving the default flag back with an update.
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::URL."/{$first}", ['is_default' => true])
            ->assertOk()
            ->assertJsonPath('data.is_default', true);
        $this->assertDatabaseHas('inventory_warehouses', ['id' => $second, 'is_default' => false]);

        // The default flag cannot simply be removed.
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::URL."/{$first}", ['is_default' => false])
            ->assertOk()
            ->assertJsonPath('data.is_default', true);
    }

    public function test_warehouses_are_listed_shown_and_updated(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->withToken($token)->postJson(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé']);
        $this->forgetAuthentication();
        $id = $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala', 'is_default' => true])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'DLA-01'); // default listed first

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::URL."/{$id}", ['name' => 'Douala Bonabéri'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Douala Bonabéri')
            ->assertJsonPath('data.code', 'DLA-01');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL."/{$id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Douala Bonabéri');
    }

    public function test_a_code_already_used_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala']);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL, ['code' => 'dla-01', 'name' => 'Autre'])
            ->assertStatus(409)
            ->assertHeader('Content-Type', 'application/problem+json');

        $this->forgetAuthentication();
        $other = $this->withToken($token)->postJson(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé'])->json('data.id');
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::URL."/{$other}", ['code' => 'DLA-01'])->assertStatus(409);

        $this->assertSame(2, DB::table('inventory_warehouses')->count());
    }

    public function test_an_invalid_warehouse_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);

        $this->withToken($token)->postJson(self::URL, ['name' => 'Sans code'])->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL, ['code' => 'DLA 01!', 'name' => 'Douala'])->assertUnprocessable();

        $this->assertSame(0, DB::table('inventory_warehouses')->count());
    }

    public function test_archiving_the_default_warehouse_promotes_the_oldest_one(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $default = $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala'])->json('data.id');
        $this->forgetAuthentication();
        $other = $this->withToken($token)->postJson(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé'])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson(self::URL."/{$default}")->assertNoContent();

        $this->assertSoftDeleted('inventory_warehouses', ['id' => $default]);
        $this->assertDatabaseHas('inventory_warehouses', ['id' => $other, 'is_default' => true]);

        // An archived warehouse is no longer listed and its code is free again.
        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL)->assertOk()->assertJsonCount(1, 'data');
        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL."/{$default}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala (nouveau)'])->assertCreated();
    }

    public function test_an_unknown_warehouse_returns_404(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $unknown = (string) Str::uuid();

        $this->withToken($token)->getJson(self::URL."/{$unknown}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::URL."/{$unknown}", ['name' => 'X'])->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson(self::URL."/{$unknown}")->assertNotFound();
    }

    public function test_a_warehouse_of_another_organization_is_invisible(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $id = $this->withToken($token)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala'])->json('data.id');

        $globex = $this->createOrganization('Globex');
        $spy = $this->tokenFor($globex, 'spy@globex.test', self::ALL);

        $this->withToken($spy)->getJson(self::URL)->assertOk()->assertJsonCount(0, 'data');
        $this->forgetAuthentication();
        $this->withToken($spy)->getJson(self::URL."/{$id}")->assertNotFound();

        // The same code is free in another organization.
        $this->forgetAuthentication();
        $this->withToken($spy)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala Globex'])->assertCreated();
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();

        $readOnly = $this->tokenFor($this->acme, 'reader@acme.test', ['inventory.stock.read']);
        $this->withToken($readOnly)->getJson(self::URL)->assertOk();
        $this->forgetAuthentication();
        $this->withToken($readOnly)->postJson(self::URL, ['code' => 'DLA-01', 'name' => 'Douala'])->assertForbidden();

        $nothing = $this->tokenFor($this->acme, 'nobody@acme.test', []);
        $this->withToken($nothing)->getJson(self::URL)->assertForbidden();

        $this->assertSame(0, DB::table('inventory_warehouses')->count());
    }

    // ---------- Helpers ----------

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
        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organization, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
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
