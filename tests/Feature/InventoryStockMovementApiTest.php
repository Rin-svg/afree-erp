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

final class InventoryStockMovementApiTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCT = '0190aaaa-0000-7000-8000-000000000001';

    private const WAREHOUSE = '0190aaaa-0000-7000-8000-000000000002';

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
        $this->organization = $this->createOrganization();
    }

    public function test_requests_without_authentication_are_refused(): void
    {
        $this->getJson('/api/v1/inventory/stock')->assertUnauthorized();
        $this->postJson('/api/v1/inventory/movements', $this->payload('in', '5.000'))->assertUnauthorized();
    }

    public function test_users_without_permission_are_forbidden(): void
    {
        $token = $this->tokenFor($this->organization, 'sans-droit@example.com', []);

        $this->withToken($token)->getJson('/api/v1/inventory/stock')->assertForbidden();
        $this->forgetAuthentication();
        $this->withToken($token)
            ->postJson('/api/v1/inventory/movements', $this->payload('in', '5.000'))
            ->assertForbidden();
    }

    public function test_an_entry_then_an_exit_update_the_available_stock(): void
    {
        $token = $this->tokenFor(
            $this->organization,
            'magasinier@example.com',
            ['inventory.movement.create', 'inventory.stock.read'],
        );

        $this->withToken($token)
            ->postJson('/api/v1/inventory/movements', $this->payload('in', '10.000'))
            ->assertCreated();
        $this->forgetAuthentication();

        $this->withToken($token)
            ->postJson('/api/v1/inventory/movements', $this->payload('out', '4.000'))
            ->assertCreated();
        $this->forgetAuthentication();

        $stock = $this->withToken($token)
            ->getJson('/api/v1/inventory/stock?product='.self::PRODUCT)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertEqualsWithDelta(6.0, (float) $stock->json('data.0.quantity_available'), 0.0001);
    }

    public function test_an_invalid_quantity_is_rejected(): void
    {
        $token = $this->tokenFor($this->organization, 'magasinier@example.com', ['inventory.movement.create']);

        $this->withToken($token)
            ->postJson('/api/v1/inventory/movements', $this->payload('in', '-3'))
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('inventory_movements')->count());
    }

    public function test_stock_of_another_organization_is_not_visible(): void
    {
        $token = $this->tokenFor($this->organization, 'lecteur@example.com', ['inventory.stock.read']);
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->createOrganization(),
            'product_id' => self::PRODUCT,
            'warehouse_id' => self::WAREHOUSE,
            'quantity_on_hand' => '9.000',
            'quantity_reserved' => '0.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/inventory/stock?product='.self::PRODUCT)
            ->assertOk()
            ->assertJsonCount(0, 'data');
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

        return $user->createToken('inventory-test', ['*'])->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    /** @return array<string, string> */
    private function payload(string $type, string $quantity): array
    {
        return [
            'product_id' => self::PRODUCT,
            'warehouse_id' => self::WAREHOUSE,
            'type' => $type,
            'quantity' => $quantity,
        ];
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
