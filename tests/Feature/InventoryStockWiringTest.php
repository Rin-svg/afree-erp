<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Inventory\Application\Adjustments\StockLevels;
use Afree\Inventory\Application\Adjustments\StockMovements;
use Afree\Inventory\Application\Alerts\AvailableStock;
use Afree\Inventory\Infrastructure\Stock\AdjustmentMovements;
use Afree\Inventory\Infrastructure\Stock\AvailableStockFromTable;
use Afree\Inventory\Infrastructure\Stock\StockLevelsFromTable;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Adjustments and stock alerts plugged into the real stock tables and the
 * movement service (leandrafouda72). No fake here: every figure comes from
 * inventory_stock_levels and inventory_movements.
 */
final class InventoryStockWiringTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'inventory.stock.read',
        'inventory.movement.create',
        'inventory.adjustment.create',
        'inventory.adjustment.validate',
        'inventory.alert.manage',
    ];

    private const string URL = '/api/v1/inventory';

    private string $acme;

    private string $warehouse;

    private string $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->warehouse = $this->createWarehouse($this->acme, 'DLA-01');
        $this->rice = (string) Str::uuid();
    }

    public function test_the_ports_are_bound_to_the_real_stock(): void
    {
        $this->assertInstanceOf(StockLevelsFromTable::class, $this->app->make(StockLevels::class));
        $this->assertInstanceOf(AdjustmentMovements::class, $this->app->make(StockMovements::class));
        $this->assertInstanceOf(AvailableStockFromTable::class, $this->app->make(AvailableStock::class));
    }

    public function test_a_missing_quantity_lowers_the_real_stock(): void
    {
        $token = $this->tokenFor('stock@acme.test');
        $this->move($token, 'in', '10');

        $id = $this->countedAdjustment($token, '8');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/adjustments/{$id}/validate")
            ->assertOk()
            ->assertJsonPath('data.lines.0.expected_quantity', '10.000')
            ->assertJsonPath('data.lines.0.difference', '-2.000');

        $this->assertSame('8.000', $this->onHand());
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $this->rice,
            'type' => 'out',
            'source_type' => AdjustmentMovements::SOURCE_TYPE,
            'source_id' => $id,
        ]);
    }

    public function test_a_surplus_raises_the_real_stock(): void
    {
        $token = $this->tokenFor('stock@acme.test');
        $this->move($token, 'in', '5');

        $id = $this->countedAdjustment($token, '8.5');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/adjustments/{$id}/validate")
            ->assertOk()
            ->assertJsonPath('data.lines.0.difference', '3.500');

        $this->assertSame('8.500', $this->onHand());
        $this->assertSame(1, DB::table('inventory_movements')->where('source_id', $id)->where('type', 'in')->count());
    }

    public function test_a_count_equal_to_the_stock_records_no_movement(): void
    {
        $token = $this->tokenFor('stock@acme.test');
        $this->move($token, 'in', '4');

        $id = $this->countedAdjustment($token, '4');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/adjustments/{$id}/validate")->assertOk();

        $this->assertSame(0, DB::table('inventory_movements')->where('source_id', $id)->count());
        $this->assertSame('4.000', $this->onHand());
    }

    public function test_a_movement_rejects_sql_injection_in_quantity(): void
    {
        $token = $this->tokenFor('stock@acme.test');
        $this->move($token, 'in', '10');
        $this->forgetAuthentication();

        $this->withToken($token)->postJson(self::URL.'/movements', [
            'product_id' => $this->rice,
            'warehouse_id' => $this->warehouse,
            'type' => 'in',
            'quantity' => '1; DROP TABLE inventory_stock_levels;--',
        ])->assertUnprocessable();

        $this->assertSame('10.000', $this->onHand());
        $this->assertDatabaseHas('inventory_stock_levels', [
            'product_id' => $this->rice,
            'warehouse_id' => $this->warehouse,
        ]);
    }

    public function test_a_movement_under_the_minimum_sends_one_alert(): void
    {
        $token = $this->tokenFor('stock@acme.test');
        $this->move($token, 'in', '50');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL.'/thresholds', [
            'warehouse_id' => $this->warehouse,
            'product_id' => $this->rice,
            'minimum_quantity' => '10',
        ])->assertCreated()->assertJsonPath('data.is_below', false);

        $this->move($token, 'out', '45'); // 5 left: under the minimum
        $this->move($token, 'out', '1');  // still under: no second alert

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'inventory.stock_level_low')->count());
        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL.'/stock-alerts')
            ->assertOk()
            ->assertJsonPath('data.0.last_available_quantity', '4.000');
    }

    public function test_reserved_stock_is_not_counted_as_available(): void
    {
        $this->tokenFor('stock@acme.test');
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(), 'organization_id' => $this->acme,
            'product_id' => $this->rice, 'warehouse_id' => $this->warehouse,
            'quantity_on_hand' => 10, 'quantity_reserved' => 7,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $available = $this->inAcme(fn (): string => $this->app->make(AvailableStock::class)->available($this->warehouse, $this->rice));
        $onHand = $this->inAcme(fn (): string => $this->app->make(StockLevels::class)->quantityOnHand($this->rice, $this->warehouse));

        $this->assertSame('3.000', $available);
        $this->assertSame('10.000', $onHand);
    }

    // ---------- Helpers ----------

    private function move(string $token, string $type, string $quantity): void
    {
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL.'/movements', [
            'product_id' => $this->rice,
            'warehouse_id' => $this->warehouse,
            'type' => $type,
            'quantity' => $quantity,
        ])->assertCreated();
    }

    private function countedAdjustment(string $token, string $counted): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($token)->postJson(self::URL.'/adjustments', [
            'warehouse_id' => $this->warehouse,
            'lines' => [['product_id' => $this->rice, 'counted_quantity' => $counted]],
        ])->assertCreated()->json('data.id');
    }

    private function onHand(): string
    {
        $value = DB::table('inventory_stock_levels')
            ->where('product_id', $this->rice)
            ->where('warehouse_id', $this->warehouse)
            ->value('quantity_on_hand');

        return number_format((float) $value, 3, '.', '');
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function inAcme(callable $callback): mixed
    {
        return $this->app->make(OrganizationContext::class)->runAs($this->acme, $callback);
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    private function createWarehouse(string $organization, string $code): string
    {
        $id = (string) Str::uuid();
        DB::table('inventory_warehouses')->insert([
            'id' => $id, 'organization_id' => $organization, 'code' => $code, 'name' => $code,
            'is_default' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    private function tokenFor(string $email): string
    {
        $user = User::query()->create([
            'organization_id' => $this->acme,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($this->acme, 'role_'.Str::lower(Str::random(6)), 'Rôle', self::ALL));
        $this->forgetAuthentication();

        return $user->createToken('test', self::ALL)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
