<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Inventory\Application\Alerts\AvailableStock;
use Afree\Inventory\Application\Alerts\CheckStockLevel;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\InMemoryAvailableStock;
use Tests\TestCase;

/**
 * Stock thresholds and the StockLevelLow alert (afree_inventory, part of leandrafouda72).
 *
 * The stock levels belong to another part of the module: they are replaced
 * here by an in-memory fake behind the AvailableStock port.
 */
final class InventoryStockAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = ['inventory.stock.read', 'inventory.alert.manage'];

    private const string URL = '/api/v1/inventory';

    private InMemoryAvailableStock $stock;

    private string $acme;

    private string $warehouse;

    private string $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
        $this->stock = new InMemoryAvailableStock;
        $this->app->instance(AvailableStock::class, $this->stock);

        $this->acme = $this->createOrganization('Acme');
        $this->warehouse = $this->createWarehouse($this->acme, 'DLA-01');
        $this->rice = (string) Str::uuid();
    }

    public function test_a_threshold_is_set_and_changed(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '50');

        $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))
            ->assertCreated()
            ->assertJsonPath('data.minimum_quantity', '10.000')
            ->assertJsonPath('data.is_below', false);

        // Same warehouse and product: the minimum is changed, not duplicated.
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('20.5'))
            ->assertOk()
            ->assertJsonPath('data.minimum_quantity', '20.500');

        $this->assertSame(1, DB::table('inventory_stock_thresholds')->count());
        $this->assertSame(0, $this->alertsSent());
    }

    public function test_the_alert_is_sent_once_when_the_stock_goes_under_the_minimum(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '50');
        $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))->assertCreated();

        $this->stock->put($this->warehouse, $this->rice, '8');
        $this->assertTrue($this->check(), 'first crossing: alert');
        $this->stock->put($this->warehouse, $this->rice, '5');
        $this->assertFalse($this->check(), 'still under: no second alert');

        $this->assertSame(1, $this->alertsSent());
        $payload = json_decode((string) DB::table('base_outbox')->where('event_name', 'inventory.stock_level_low')->value('payload'), true);
        $this->assertSame([
            'product_id' => $this->rice,
            'warehouse_id' => $this->warehouse,
            'quantity_available' => '8.000',
            'minimum_quantity' => '10.000',
        ], $payload);
    }

    public function test_the_alert_is_rearmed_when_the_stock_comes_back(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '50');
        $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))->assertCreated();

        $this->stock->put($this->warehouse, $this->rice, '4');
        $this->assertTrue($this->check());
        $this->stock->put($this->warehouse, $this->rice, '10'); // back to the minimum: not under any more
        $this->assertFalse($this->check());
        $this->stock->put($this->warehouse, $this->rice, '9.999');
        $this->assertTrue($this->check(), 'new crossing: new alert');

        $this->assertSame(2, $this->alertsSent());
    }

    public function test_a_product_already_under_its_new_minimum_is_alerted_at_once(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '3');

        $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))
            ->assertCreated()
            ->assertJsonPath('data.is_below', true)
            ->assertJsonPath('data.last_available_quantity', '3.000');

        $this->assertSame(1, $this->alertsSent());

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL.'/stock-alerts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.product_id', $this->rice);
    }

    public function test_a_product_without_threshold_is_never_alerted(): void
    {
        $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '0');

        $this->assertFalse($this->check());
        $this->assertSame(0, $this->alertsSent());
    }

    public function test_a_threshold_is_removed(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '50');
        $id = $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->deleteJson(self::URL."/thresholds/{$id}")->assertNoContent();

        $this->stock->put($this->warehouse, $this->rice, '1');
        $this->assertFalse($this->check());
        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL.'/thresholds')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_an_invalid_threshold_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $invalid = [
            ['warehouse_id' => $this->warehouse, 'product_id' => $this->rice],
            $this->threshold('-1'),
            $this->threshold('1.2345'),
            [...$this->threshold('10'), 'warehouse_id' => (string) Str::uuid()],
        ];

        foreach ($invalid as $payload) {
            $this->forgetAuthentication();
            $this->withToken($token)->postJson(self::URL.'/thresholds', $payload)->assertUnprocessable();
        }

        $this->assertSame(0, DB::table('inventory_stock_thresholds')->count());
    }

    public function test_thresholds_of_another_organization_are_invisible(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $this->stock->put($this->warehouse, $this->rice, '1');
        $id = $this->withToken($token)->postJson(self::URL.'/thresholds', $this->threshold('10'))->json('data.id');

        $globex = $this->createOrganization('Globex');
        $spy = $this->tokenFor($globex, 'spy@globex.test', self::ALL);

        $this->withToken($spy)->getJson(self::URL.'/stock-alerts')->assertOk()->assertJsonCount(0, 'data');
        $this->forgetAuthentication();
        $this->withToken($spy)->deleteJson(self::URL."/thresholds/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        // A warehouse of another organization cannot get a threshold either.
        $this->withToken($spy)->postJson(self::URL.'/thresholds', $this->threshold('5'))->assertUnprocessable();
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->getJson(self::URL.'/stock-alerts')->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, 'reader@acme.test', ['inventory.stock.read']);
        $this->withToken($reader)->getJson(self::URL.'/stock-alerts')->assertOk();
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson(self::URL.'/thresholds', $this->threshold('10'))->assertForbidden();

        $this->assertSame(0, DB::table('inventory_stock_thresholds')->count());
    }

    // ---------- Helpers ----------

    /** @return array{warehouse_id: string, product_id: string, minimum_quantity: string} */
    private function threshold(string $minimum): array
    {
        return ['warehouse_id' => $this->warehouse, 'product_id' => $this->rice, 'minimum_quantity' => $minimum];
    }

    /** Runs the check as a stock movement would, inside the Acme organization. */
    private function check(): bool
    {
        /** @var OrganizationContext $organizations */
        $organizations = $this->app->make(OrganizationContext::class);

        return $organizations->runAs($this->acme, fn (): bool => $this->app->make(CheckStockLevel::class)($this->warehouse, $this->rice));
    }

    private function alertsSent(): int
    {
        return DB::table('base_outbox')->where('event_name', 'inventory.stock_level_low')->count();
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** Inserted directly: the warehouse API is tested in InventoryWarehousesTest. */
    private function createWarehouse(string $organization, string $code): string
    {
        $id = (string) Str::uuid();
        DB::table('inventory_warehouses')->insert([
            'id' => $id, 'organization_id' => $organization, 'code' => $code, 'name' => $code,
            'is_default' => true, 'created_at' => now(), 'updated_at' => now(),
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
