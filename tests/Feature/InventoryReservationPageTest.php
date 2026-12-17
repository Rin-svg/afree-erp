<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Inventory\Application\Reservations\RequestReservation;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\Reservation;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\InMemoryStockLedger;
use Tests\TestCase;

/**
 * Écran « Réservations de stock » : accès protégé par permission, filtres,
 * libération par formulaire, isolation par organisation et entrée de menu.
 */
final class InventoryReservationPageTest extends TestCase
{
    use RefreshDatabase;

    private const string PRODUCT_ID = '01900000-0000-7000-8000-000000000401';

    private const string WAREHOUSE_ID = '01900000-0000-7000-8000-000000000402';

    private const string LINE_ID = '01900000-0000-7000-8000-000000000403';

    private const string ORDER_ID = '01900000-0000-7000-8000-000000000499';

    private InMemoryStockLedger $stock;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->stock = new InMemoryStockLedger;
        $this->app->instance(StockLedger::class, $this->stock);
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '10.000');
    }

    public function test_the_page_requires_a_permission(): void
    {
        $user = $this->createUser('sans.droit@example.com');

        $this->actingAs($user)->get('/inventory')->assertForbidden();
    }

    public function test_the_page_lists_reservations_and_loads_its_assets(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');

        $this->reserve('3.000');

        $this->actingAs($this->manager)
            ->get('/inventory')
            ->assertOk()
            ->assertSee('Réservations de stock')
            ->assertSee('Réservé')
            ->assertSee('3.000')
            ->assertSee('css/inventory-reservations.css')
            ->assertSee('js/alpine-csp.min.js')
            ->assertSee('js/inventory-reservations.js');
    }

    public function test_the_page_filters_by_status(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');

        $this->reserve('3.000');

        $this->actingAs($this->manager)
            ->get('/inventory?status=refused')
            ->assertOk()
            ->assertSee('Aucune réservation pour le moment');
    }

    public function test_a_manager_releases_a_reservation_from_the_page(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');

        $this->reserve('3.000');
        $reservationId = (string) DB::table('inventory_reservations')->value('id');

        $this->actingAs($this->manager)
            ->post('/inventory/reservations/'.$reservationId.'/release')
            ->assertRedirect('/inventory')
            ->assertSessionHas('status', 'Réservation libérée : la quantité est revenue au stock.');

        $this->assertDatabaseHas('inventory_reservations', [
            'id' => $reservationId,
            'status' => 'released',
        ]);
        $this->assertSame('0.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
    }

    public function test_another_organization_cannot_see_or_release_the_reservation(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');
        $this->reserve('3.000');
        $reservationId = (string) DB::table('inventory_reservations')->value('id');

        $other = $this->createUserWithRole('autre@example.com');

        $this->actingAs($other)->get('/inventory')
            ->assertOk()
            ->assertDontSee(self::PRODUCT_ID);

        $this->actingAs($other)
            ->post('/inventory/reservations/'.$reservationId.'/release')
            ->assertRedirect('/inventory')
            ->assertSessionHas('error', 'Réservation introuvable dans votre organisation.');

        $this->assertDatabaseHas('inventory_reservations', [
            'id' => $reservationId,
            'status' => 'confirmed',
        ]);
    }

    public function test_the_page_filters_and_counts_delivered_reservations(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');

        $this->reserve('3.000');
        DB::table('inventory_reservations')->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $this->actingAs($this->manager)
            ->get('/inventory?status=delivered')
            ->assertOk()
            ->assertSee('Livrées')
            ->assertSee('inv-badge is-delivered', escape: false)
            ->assertSee('Livrée le')
            ->assertSee('3.000');

        $this->actingAs($this->manager)
            ->get('/inventory?status=confirmed')
            ->assertOk()
            ->assertSee('Aucune réservation pour le moment');
    }

    public function test_the_dashboard_shows_the_reservations_menu_for_a_manager(): void
    {
        $this->manager = $this->createUserWithRole('gestionnaire@example.com');

        $this->actingAs($this->manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Réservations de stock')
            ->assertSee('href="/inventory"', escape: false);
    }

    private function reserve(string $quantity): Reservation
    {
        return $this->app->make(OrganizationContext::class)->runAs(
            $this->manager->organization_id,
            fn (): Reservation => $this->app->make(RequestReservation::class)(
                salesOrderId: self::ORDER_ID,
                salesOrderLineId: self::LINE_ID,
                productId: self::PRODUCT_ID,
                warehouseId: self::WAREHOUSE_ID,
                quantity: Quantity::fromDecimal($quantity),
            ),
        );
    }

    private function createUserWithRole(string $email): User
    {
        $user = $this->createUser($email);
        $roles = $this->app->make(RoleManager::class);

        $roleId = $roles->createRole(
            $user->organization_id,
            'gestionnaire_stock',
            'Gestionnaire de stock',
            ['inventory.stock.read', 'inventory.reservation.manage'],
        );

        $roles->assign($user, $roleId);

        return $user;
    }

    private function createUser(string $email): User
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Organisation '.substr($organizationId, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Gestionnaire',
            'email' => $email,
            'password' => 'a-strong-password',
        ]);
    }
}
