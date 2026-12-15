<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Inventory\Application\Adjustments\StockLevels;
use Afree\Inventory\Application\Adjustments\StockMovements;
use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Physical inventory and adjustments (afree_inventory, part of leandrafouda72).
 *
 * The stock levels and the movement service belong to another part of the
 * module: they are replaced here by in-memory fakes behind the two ports.
 */
final class InventoryAdjustmentsTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = ['inventory.stock.read', 'inventory.adjustment.create', 'inventory.adjustment.validate'];

    private const string URL = '/api/v1/inventory/adjustments';

    private string $acme;

    private string $warehouse;

    /** @var array<string, string> book quantities, keyed "product|warehouse" */
    private array $book = [];

    /** @var list<array{product: string, warehouse: string, quantity: string, adjustment: string}> */
    private array $movements = [];

    private ?string $failOnProduct = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
        $this->bindFakePorts();

        $this->acme = $this->createOrganization('Acme');
        $this->warehouse = $this->createWarehouse($this->acme, 'DLA-01');
    }

    public function test_a_count_is_recorded_as_a_draft_without_touching_stock(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $rice = (string) Str::uuid();

        $this->withToken($token)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'reason' => 'Inventaire de fin de mois',
            'lines' => [['product_id' => $rice, 'counted_quantity' => '8.5']],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.lines.0.counted_quantity', '8.500')
            ->assertJsonPath('data.lines.0.difference', null);

        $this->assertSame([], $this->movements);
        $this->assertSame(1, DB::table('inventory_adjustment_lines')->count());
    }

    public function test_validation_turns_every_difference_into_one_movement(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        [$rice, $oil, $sugar] = [(string) Str::uuid(), (string) Str::uuid(), (string) Str::uuid()];
        $this->book["{$rice}|{$this->warehouse}"] = '10.000';
        $this->book["{$oil}|{$this->warehouse}"] = '5.000';
        // Sugar is not stocked yet: its book quantity is zero.

        $id = $this->withToken($token)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'lines' => [
                ['product_id' => $rice, 'counted_quantity' => '8'],   // 2 missing
                ['product_id' => $oil, 'counted_quantity' => '5'],    // as expected
                ['product_id' => $sugar, 'counted_quantity' => '3'],  // 3 found
            ],
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/validate")
            ->assertOk()
            ->assertJsonPath('data.status', 'validated')
            ->assertJsonPath('data.lines.0.expected_quantity', '10.000')
            ->assertJsonPath('data.lines.0.difference', '-2.000')
            ->assertJsonPath('data.lines.1.difference', '0.000')
            ->assertJsonPath('data.lines.2.expected_quantity', '0.000')
            ->assertJsonPath('data.lines.2.difference', '3.000');

        // One movement per non-zero difference, none for the oil.
        $this->assertSame([
            ['product' => $rice, 'warehouse' => $this->warehouse, 'quantity' => '-2.000', 'adjustment' => $id],
            ['product' => $sugar, 'warehouse' => $this->warehouse, 'quantity' => '3.000', 'adjustment' => $id],
        ], $this->movements);
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'inventory.adjustment.validated')->count());
    }

    public function test_an_adjustment_cannot_be_validated_twice(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $id = $this->createDraft($token, '4');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/validate")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/validate")
            ->assertStatus(409)
            ->assertHeader('Content-Type', 'application/problem+json');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/cancel")->assertStatus(409);

        $this->assertCount(1, $this->movements);
    }

    public function test_a_cancelled_adjustment_changes_nothing(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $id = $this->createDraft($token, '4');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/validate")->assertStatus(409);

        $this->assertSame([], $this->movements);
    }

    public function test_if_one_movement_fails_nothing_is_kept(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        [$rice, $oil] = [(string) Str::uuid(), (string) Str::uuid()];
        $this->book["{$oil}|{$this->warehouse}"] = '5.000';
        $this->failOnProduct = $oil; // e.g. part of the oil is reserved for a customer

        $id = $this->withToken($token)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'lines' => [
                ['product_id' => $rice, 'counted_quantity' => '2'],
                ['product_id' => $oil, 'counted_quantity' => '1'],
            ],
        ])->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$id}/validate")->assertStatus(409);

        $this->assertDatabaseHas('inventory_adjustments', ['id' => $id, 'status' => 'draft']);
        $this->assertSame(0, DB::table('inventory_adjustment_lines')->whereNotNull('difference')->count());
    }

    public function test_adjustments_are_listed_and_shown(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $draft = $this->createDraft($token, '1');
        $this->forgetAuthentication();
        $validated = $this->createDraft($token, '2');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::URL."/{$validated}/validate")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL.'?status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $draft);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::URL."/{$validated}")
            ->assertOk()
            ->assertJsonPath('data.status', 'validated');
    }

    public function test_an_invalid_count_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $rice = (string) Str::uuid();
        $invalid = [
            'no line' => ['warehouse_id' => $this->warehouse, 'lines' => []],
            'negative quantity' => ['warehouse_id' => $this->warehouse, 'lines' => [['product_id' => $rice, 'counted_quantity' => '-1']]],
            'four decimals' => ['warehouse_id' => $this->warehouse, 'lines' => [['product_id' => $rice, 'counted_quantity' => '1.2345']]],
            'product counted twice' => ['warehouse_id' => $this->warehouse, 'lines' => [
                ['product_id' => $rice, 'counted_quantity' => '1'],
                ['product_id' => $rice, 'counted_quantity' => '2'],
            ]],
            'unknown warehouse' => ['warehouse_id' => (string) Str::uuid(), 'lines' => [['product_id' => $rice, 'counted_quantity' => '1']]],
        ];

        foreach ($invalid as $payload) {
            $this->forgetAuthentication();
            $this->withToken($token)->postJson(self::URL, $payload)->assertUnprocessable();
        }

        $this->assertSame(0, DB::table('inventory_adjustments')->count(), 'nothing may be stored');
    }

    public function test_an_adjustment_of_another_organization_is_invisible(): void
    {
        $token = $this->tokenFor($this->acme, 'stock@acme.test', self::ALL);
        $id = $this->createDraft($token, '4');

        $globex = $this->createOrganization('Globex');
        $spy = $this->tokenFor($globex, 'spy@globex.test', self::ALL);

        $this->withToken($spy)->getJson(self::URL."/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($spy)->postJson(self::URL."/{$id}/validate")->assertNotFound();
        $this->forgetAuthentication();
        // A warehouse of another organization cannot be counted either.
        $this->withToken($spy)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'lines' => [['product_id' => (string) Str::uuid(), 'counted_quantity' => '1']],
        ])->assertUnprocessable();

        $this->assertSame([], $this->movements);
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();

        $counter = $this->tokenFor($this->acme, 'counter@acme.test', ['inventory.stock.read', 'inventory.adjustment.create']);
        $id = $this->createDraft($counter, '4');
        $this->forgetAuthentication();
        // Whoever counts cannot validate their own count without the validate permission.
        $this->withToken($counter)->postJson(self::URL."/{$id}/validate")->assertForbidden();

        $reader = $this->tokenFor($this->acme, 'reader@acme.test', ['inventory.stock.read']);
        $this->withToken($reader)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'lines' => [['product_id' => (string) Str::uuid(), 'counted_quantity' => '1']],
        ])->assertForbidden();

        $this->assertSame([], $this->movements);
        $this->assertSame(1, DB::table('inventory_adjustments')->count());
    }

    // ---------- Helpers ----------

    private function bindFakePorts(): void
    {
        $test = $this;

        $this->app->instance(StockLevels::class, new class($test) implements StockLevels
        {
            public function __construct(private readonly InventoryAdjustmentsTest $test) {}

            public function quantityOnHand(string $productId, string $warehouseId): string
            {
                return $this->test->bookQuantity($productId, $warehouseId);
            }
        });

        $this->app->instance(StockMovements::class, new class($test) implements StockMovements
        {
            public function __construct(private readonly InventoryAdjustmentsTest $test) {}

            public function recordAdjustment(string $productId, string $warehouseId, string $signedQuantity, string $adjustmentId, ?string $userId): void
            {
                $this->test->recordMovement($productId, $warehouseId, $signedQuantity, $adjustmentId);
            }
        });
    }

    public function bookQuantity(string $productId, string $warehouseId): string
    {
        return $this->book["{$productId}|{$warehouseId}"] ?? '0.000';
    }

    public function recordMovement(string $productId, string $warehouseId, string $signedQuantity, string $adjustmentId): void
    {
        if ($productId === $this->failOnProduct) {
            throw InsufficientStock::forLine(new StockLine($productId, $warehouseId, ltrim($signedQuantity, '-')), '0.000');
        }

        $this->movements[] = ['product' => $productId, 'warehouse' => $warehouseId, 'quantity' => $signedQuantity, 'adjustment' => $adjustmentId];
    }

    private function createDraft(string $token, string $counted): string
    {
        return (string) $this->withToken($token)->postJson(self::URL, [
            'warehouse_id' => $this->warehouse,
            'lines' => [['product_id' => (string) Str::uuid(), 'counted_quantity' => $counted]],
        ])->assertCreated()->json('data.id');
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
