<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;
use Afree\Inventory\Contracts\Services\StockQuery;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Afree\Inventory\Infrastructure\EloquentStockReceiver;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Contrat d'écriture du stock (afree_inventory, partie de Megane) :
 * StockReceiver branché sur EloquentStockReceiver, RecordStockMovement et les vraies tables.
 */
final class InventoryStockReceiverTest extends TestCase
{
    use RefreshDatabase;

    private string $acme;

    private string $other;

    private string $warehouse;

    private string $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->other = $this->createOrganization('Autre');
        $this->warehouse = $this->createWarehouse($this->acme, 'MAIN');
        $this->rice = (string) Str::uuid();
    }

    public function test_the_contract_is_bound_to_the_eloquent_implementation(): void
    {
        $this->assertInstanceOf(EloquentStockReceiver::class, $this->app->make(StockReceiver::class));
    }

    public function test_receive_adds_stock_and_writes_one_movement(): void
    {
        $receiptId = (string) Str::uuid();
        $actorId = (string) Str::uuid();
        $line = new StockLine($this->rice, $this->warehouse, '5.000');

        $this->inAcme(function () use ($line, $receiptId, $actorId): void {
            $this->app->make(StockReceiver::class)->receive(
                $line,
                sourceType: 'purchase_receipt',
                sourceId: $receiptId,
                actorId: $actorId,
            );
        });

        $this->assertSame('5.000', $this->onHand());
        $this->assertSame(1, DB::table('inventory_movements')->count());
        $movement = DB::table('inventory_movements')->first();
        $this->assertSame('in', $movement->type);
        $this->assertSame('5.000', number_format((float) $movement->quantity_delta, 3, '.', ''));
        $this->assertSame('purchase_receipt', $movement->source_type);
        $this->assertSame($receiptId, $movement->source_id);
        $this->assertSame($actorId, $movement->created_by);
        $this->assertSame($this->acme, $movement->organization_id);
    }

    public function test_issue_removes_stock_and_writes_one_movement(): void
    {
        $orderId = (string) Str::uuid();
        $line = new StockLine($this->rice, $this->warehouse, '2.000');

        $this->inAcme(function () use ($line, $orderId): void {
            $receiver = $this->app->make(StockReceiver::class);
            $receiver->receive(new StockLine($this->rice, $this->warehouse, '5.000'), 'purchase_receipt', (string) Str::uuid());
            $receiver->issue($line, sourceType: 'sales_order', sourceId: $orderId);
        });

        $this->assertSame('3.000', $this->onHand());
        $out = DB::table('inventory_movements')->where('type', 'out')->first();
        $this->assertNotNull($out);
        $this->assertSame('-2.000', number_format((float) $out->quantity_delta, 3, '.', ''));
        $this->assertSame('sales_order', $out->source_type);
        $this->assertSame($orderId, $out->source_id);
    }

    public function test_issue_throws_insufficient_stock_and_keeps_stock_unchanged(): void
    {
        $line = new StockLine($this->rice, $this->warehouse, '4.000');

        $this->inAcme(function (): void {
            $this->app->make(StockReceiver::class)->receive(
                new StockLine($this->rice, $this->warehouse, '2.000'),
                'purchase_receipt',
                (string) Str::uuid(),
            );
        });

        try {
            $this->inAcme(function () use ($line): void {
                $this->app->make(StockReceiver::class)->issue($line, 'sales_order', (string) Str::uuid());
            });
            $this->fail('issue() doit lever InsufficientStock.');
        } catch (InsufficientStock $exception) {
            $this->assertStringContainsString('demandé 4.000', $exception->getMessage());
            $this->assertStringContainsString('disponible 2.000', $exception->getMessage());
        }

        $this->assertSame('2.000', $this->onHand());
        $this->assertSame(0, DB::table('inventory_movements')->where('type', 'out')->count());
    }

    public function test_issue_on_a_product_without_stock_is_refused(): void
    {
        $line = new StockLine($this->rice, $this->warehouse, '1.000');

        $this->expectException(InsufficientStock::class);

        try {
            $this->inAcme(function () use ($line): void {
                $this->app->make(StockReceiver::class)->issue($line, 'sales_order', (string) Str::uuid());
            });
        } finally {
            $this->assertSame(0, DB::table('inventory_movements')->count());
        }
    }

    public function test_invalid_quantity_is_rejected_before_touching_the_stock(): void
    {
        foreach (['0.000', '-2.000', 'abc'] as $quantity) {
            try {
                $this->inAcme(function () use ($quantity): void {
                    $this->app->make(StockReceiver::class)->receive(
                        new StockLine($this->rice, $this->warehouse, $quantity),
                        'purchase_receipt',
                        (string) Str::uuid(),
                    );
                });
                $this->fail("La quantité [{$quantity}] aurait dû être refusée.");
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('inventory.invalid_quantity', $exception->getMessage());
            }
        }

        $this->assertSame(0, DB::table('inventory_stock_levels')->count());
        $this->assertSame(0, DB::table('inventory_movements')->count());
    }

    public function test_start_and_stop_tracking_are_idempotent(): void
    {
        $this->inAcme(function (): void {
            $receiver = $this->app->make(StockReceiver::class);

            $receiver->startTracking($this->rice);
            $receiver->startTracking($this->rice);

            $this->assertSame(1, DB::table('inventory_stock_trackings')->count());
            $this->assertNull(DB::table('inventory_stock_trackings')->value('stopped_at'));

            $receiver->stopTracking($this->rice, 'catalog.product_archived');
            $stopped = DB::table('inventory_stock_trackings')->first();
            $this->assertNotNull($stopped->stopped_at);
            $this->assertSame('catalog.product_archived', $stopped->stop_reason);

            $receiver->stopTracking($this->rice, 'other.reason');
            $again = DB::table('inventory_stock_trackings')->first();
            $this->assertSame($stopped->stopped_at, $again->stopped_at);
            $this->assertSame('catalog.product_archived', $again->stop_reason);

            $receiver->startTracking($this->rice);
            $restarted = DB::table('inventory_stock_trackings')->first();
            $this->assertNull($restarted->stopped_at);
            $this->assertNull($restarted->stop_reason);
        });
    }

    public function test_stock_written_in_one_organization_is_invisible_to_another(): void
    {
        $this->inAcme(function (): void {
            $this->app->make(StockReceiver::class)->receive(
                new StockLine($this->rice, $this->warehouse, '5.000'),
                'purchase_receipt',
                (string) Str::uuid(),
            );
        });

        $this->assertSame(
            '0.000',
            $this->app->make(OrganizationContext::class)->runAs(
                $this->other,
                fn (): string => $this->app->make(StockQuery::class)->availableQuantity($this->rice),
            ),
        );
    }

    // ---------- Helpers ----------

    private function onHand(): string
    {
        $value = DB::table('inventory_stock_levels')
            ->where('organization_id', $this->acme)
            ->where('product_id', $this->rice)
            ->where('warehouse_id', $this->warehouse)
            ->value('quantity_on_hand');

        return number_format((float) $value, 3, '.', '');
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
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult
     */
    private function inAcme(callable $work): mixed
    {
        return $this->app->make(OrganizationContext::class)->runAs($this->acme, $work);
    }
}
