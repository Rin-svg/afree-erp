<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Services\StockQuery;
use Afree\Inventory\Infrastructure\EloquentStockQuery;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Contrat de lecture du stock (afree_inventory, partie de Megane) :
 * StockQuery branché sur EloquentStockQuery et sur les vraies tables.
 * Uniquement les entrepôts actifs de l'organisation courante sont comptés.
 */
final class InventoryStockQueryTest extends TestCase
{
    use RefreshDatabase;

    private string $acme;

    private string $other;

    private string $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->other = $this->createOrganization('Autre');
        $this->rice = (string) Str::uuid();
    }

    public function test_the_contract_is_bound_to_the_eloquent_implementation(): void
    {
        $this->assertInstanceOf(EloquentStockQuery::class, $this->app->make(StockQuery::class));
    }

    public function test_level_of_returns_null_when_the_product_is_not_stocked(): void
    {
        $warehouse = $this->createWarehouse($this->acme, 'MAIN');

        $level = $this->inOrganization(
            $this->acme,
            fn (): ?StockLevelSummary => $this->app->make(StockQuery::class)->levelOf($this->rice, $warehouse),
        );

        $this->assertNull($level);
    }

    public function test_levels_of_a_product_are_sorted_by_active_warehouse_code(): void
    {
        $warehouseB = $this->createWarehouse($this->acme, 'B-02');
        $warehouseA = $this->createWarehouse($this->acme, 'A-01');
        $archived = $this->createWarehouse($this->acme, 'C-99');

        $this->createLevel($this->acme, $this->rice, $warehouseB, '5.000', '1.000');
        $this->createLevel($this->acme, $this->rice, $warehouseA, '10.000', '0.000');
        $this->createLevel($this->acme, $this->rice, $archived, '99.000', '0.000');
        $this->createLevel($this->acme, (string) Str::uuid(), $warehouseA, '42.000', '0.000');

        DB::table('inventory_warehouses')->where('id', $archived)->update(['deleted_at' => now()]);

        $rice = $this->rice;
        $this->inOrganization($this->acme, function () use ($rice, $warehouseA, $warehouseB, $archived): void {
            $query = $this->app->make(StockQuery::class);
            $levels = $query->levelsOf($rice);

            $this->assertCount(2, $levels);
            $this->assertSame($warehouseA, $levels[0]->warehouseId);
            $this->assertSame($warehouseB, $levels[1]->warehouseId);

            $this->assertSame('4.000', $query->levelOf($rice, $warehouseB)?->availableQuantity());
            $this->assertSame('10.000', $query->levelOf($rice, $warehouseA)?->availableQuantity());
            $this->assertNull($query->levelOf($rice, $archived));
            $this->assertSame('14.000', $query->availableQuantity($rice));
        });
    }

    public function test_levels_of_expose_the_warehouse_code_and_name(): void
    {
        $warehouse = $this->createWarehouse($this->acme, 'MAIN');

        $this->createLevel($this->acme, $this->rice, $warehouse, '8.000', '2.000');
        DB::table('inventory_warehouses')->where('id', $warehouse)->update(['name' => 'Entrepot principal']);

        $rice = $this->rice;
        $levels = $this->inOrganization(
            $this->acme,
            fn (): array => $this->app->make(StockQuery::class)->levelsOf($rice),
        );

        $this->assertCount(1, $levels);
        $this->assertSame('MAIN', $levels[0]->warehouseCode);
        $this->assertSame('Entrepot principal', $levels[0]->warehouseName);
        $this->assertSame('6.000', $levels[0]->availableQuantity());
    }

    public function test_available_quantity_never_goes_below_zero(): void
    {
        $warehouse = $this->createWarehouse($this->acme, 'MAIN');
        $this->createLevel($this->acme, $this->rice, $warehouse, '2.000', '5.000');

        $available = $this->inOrganization(
            $this->acme,
            fn (): string => $this->app->make(StockQuery::class)->availableQuantity($this->rice),
        );

        $this->assertSame('0.000', $available);
    }

    public function test_another_organization_cannot_see_the_stock(): void
    {
        $acmeWarehouse = $this->createWarehouse($this->acme, 'MAIN');
        $otherWarehouse = $this->createWarehouse($this->other, 'MAIN');

        $this->createLevel($this->acme, $this->rice, $acmeWarehouse, '3.000', '0.000');
        $this->createLevel($this->other, $this->rice, $otherWarehouse, '7.000', '0.000');

        $seenByAcme = $this->inOrganization(
            $this->acme,
            fn (): string => $this->app->make(StockQuery::class)->availableQuantity($this->rice),
        );
        $seenByOther = $this->inOrganization(
            $this->other,
            fn (): string => $this->app->make(StockQuery::class)->availableQuantity($this->rice),
        );

        $this->assertSame('3.000', $seenByAcme);
        $this->assertSame('7.000', $seenByOther);
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createWarehouse(string $organizationId, string $code): string
    {
        $id = (string) Str::uuid();
        DB::table('inventory_warehouses')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'code' => $code,
            'name' => $code,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createLevel(
        string $organizationId,
        string $productId,
        string $warehouseId,
        string $onHand,
        string $reserved,
    ): void {
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $organizationId,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity_on_hand' => $onHand,
            'quantity_reserved' => $reserved,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult
     */
    private function inOrganization(string $organizationId, callable $work): mixed
    {
        return $this->app->make(OrganizationContext::class)->runAs($organizationId, $work);
    }
}
