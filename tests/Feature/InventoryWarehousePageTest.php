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
 * Écran « Entrepôts » : lecture protégée, création, modification et
 * archivage par formulaire, erreurs lisibles, isolation et entrée de menu.
 */
final class InventoryWarehousePageTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/inventory/warehouses';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
    }

    public function test_the_page_requires_a_permission(): void
    {
        $user = $this->createUser('sans.droit@example.com');

        $this->actingAs($user)->get(self::URL)->assertForbidden();
        $this->actingAs($user)->get(self::URL.'/create')->assertForbidden();
    }

    public function test_an_empty_page_invites_to_create_the_first_warehouse(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun entrepôt pour le moment')
            ->assertSee('Nouvel entrepôt')
            ->assertSee('css/inventory-warehouses.css')
            ->assertSee('js/inventory-warehouses.js')
            ->assertSee('js/alpine-csp.min.js');
    }

    public function test_a_manager_creates_warehouses_from_the_form(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');

        $this->actingAs($manager)
            ->get(self::URL.'/create')
            ->assertOk()
            ->assertSee("C'est votre premier entrepôt", false);

        $this->actingAs($manager)
            ->post(self::URL, ['code' => 'dla-01', 'name' => 'Entrepôt de Douala', 'address' => 'Akwa, Douala'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Entrepôt DLA-01 « Entrepôt de Douala » créé.');

        $this->actingAs($manager)
            ->post(self::URL, ['code' => 'YDE-01', 'name' => 'Entrepôt de Yaoundé'])
            ->assertRedirect(self::URL);

        $this->assertDatabaseHas('inventory_warehouses', ['code' => 'DLA-01', 'is_default' => true]);
        $this->assertDatabaseHas('inventory_warehouses', ['code' => 'YDE-01', 'is_default' => false, 'address' => null]);

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSeeInOrder(['DLA-01', 'Par défaut', 'YDE-01', 'Actif'])
            ->assertSee('Akwa, Douala');
    }

    public function test_a_new_warehouse_can_become_the_default_one(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->post(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé', 'is_default' => '1'])
            ->assertRedirect(self::URL);

        $this->assertDatabaseHas('inventory_warehouses', ['code' => 'DLA-01', 'is_default' => false]);
        $this->assertDatabaseHas('inventory_warehouses', ['code' => 'YDE-01', 'is_default' => true]);
    }

    public function test_invalid_or_taken_codes_are_refused_with_a_readable_message(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->from(self::URL.'/create')
            ->post(self::URL, ['code' => '<script>alert(1)</script>', 'name' => 'Piège'])
            ->assertRedirect(self::URL.'/create')
            ->assertSessionHasErrors(['code']);

        $this->actingAs($manager)
            ->from(self::URL.'/create')
            ->post(self::URL, ['code' => 'dla-01', 'name' => 'Doublon'])
            ->assertRedirect(self::URL.'/create')
            ->assertSessionHasErrors(['code' => 'Le code DLA-01 est déjà utilisé par un autre entrepôt actif.'])
            ->assertSessionHasInput('name', 'Doublon');

        $this->assertSame(1, DB::table('inventory_warehouses')->count());
    }

    public function test_a_manager_edits_a_warehouse(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $id = $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->get(self::URL.'/'.$id.'/edit')
            ->assertOk()
            ->assertSee('Modifier l&#039;entrepôt DLA-01', false)
            ->assertSee('value="DLA-01"', false);

        $this->actingAs($manager)
            ->patch(self::URL.'/'.$id, ['code' => 'dla-02', 'name' => 'Dépôt Bonabéri', 'address' => 'Bonabéri'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Entrepôt DLA-02 enregistré.');

        $this->assertDatabaseHas('inventory_warehouses', [
            'id' => $id,
            'code' => 'DLA-02',
            'name' => 'Dépôt Bonabéri',
            'is_default' => true,
        ]);
    }

    public function test_archiving_the_default_warehouse_promotes_the_oldest_one(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $first = $this->createWarehouse($manager, 'DLA-01');
        $this->createWarehouse($manager, 'YDE-01');

        $this->actingAs($manager)
            ->post(self::URL.'/'.$first.'/archive')
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Entrepôt DLA-01 archivé. Son historique est conservé.');

        $this->assertSoftDeleted('inventory_warehouses', ['id' => $first]);
        $this->assertDatabaseHas('inventory_warehouses', ['code' => 'YDE-01', 'is_default' => true]);

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertDontSee('wh-code">DLA-01', false);

        $this->actingAs($manager)
            ->get(self::URL.'?archived=1')
            ->assertOk()
            ->assertSee('Entrepôts archivés')
            ->assertSee('wh-code">DLA-01', false)
            ->assertSee('Archivé');
    }

    public function test_a_reader_sees_the_list_but_cannot_change_it(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $id = $this->createWarehouse($manager, 'DLA-01');

        $reader = User::query()->create([
            'organization_id' => $manager->organization_id,
            'name' => 'Lecteur',
            'email' => 'lecteur@example.com',
            'password' => 'a-strong-password',
        ]);
        $this->grant($reader, 'lecteur_stock', ['inventory.stock.read']);

        $this->actingAs($reader)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('wh-code">DLA-01', false)
            ->assertSee('Lecture seule')
            ->assertDontSee('Nouvel entrepôt');

        $this->actingAs($reader)->post(self::URL, ['code' => 'YDE-01', 'name' => 'Yaoundé'])->assertForbidden();
        $this->actingAs($reader)->post(self::URL.'/'.$id.'/archive')->assertForbidden();
        $this->assertNotSoftDeleted('inventory_warehouses', ['id' => $id]);
    }

    public function test_another_organization_cannot_see_edit_or_archive_the_warehouse(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $id = $this->createWarehouse($manager, 'DLA-01');

        $other = $this->createManager('autre@example.com');

        $this->actingAs($other)->get(self::URL)->assertOk()->assertDontSee('wh-code">DLA-01', false);

        $this->actingAs($other)
            ->get(self::URL.'/'.$id.'/edit')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Entrepôt introuvable dans votre organisation.');

        $this->actingAs($other)
            ->patch(self::URL.'/'.$id, ['code' => 'PIRATE', 'name' => 'Piraté'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Entrepôt introuvable dans votre organisation.');

        $this->actingAs($other)
            ->post(self::URL.'/'.$id.'/archive')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Entrepôt introuvable dans votre organisation.');

        $this->assertDatabaseHas('inventory_warehouses', ['id' => $id, 'code' => 'DLA-01', 'deleted_at' => null]);
    }

    public function test_the_dashboard_shows_the_warehouses_menu(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Entrepôts')
            ->assertSee('href="/inventory/warehouses"', escape: false);
    }

    private function createWarehouse(User $manager, string $code): string
    {
        $this->actingAs($manager)
            ->post(self::URL, ['code' => $code, 'name' => 'Entrepôt '.$code])
            ->assertRedirect(self::URL);

        return (string) DB::table('inventory_warehouses')->where('code', $code)->value('id');
    }

    private function createManager(string $email): User
    {
        $user = $this->createUser($email);
        $this->grant($user, 'gestionnaire_stock', ['inventory.stock.read', 'inventory.warehouse.manage']);

        return $user;
    }

    /** @param list<string> $permissions */
    private function grant(User $user, string $code, array $permissions): void
    {
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($user->organization_id, $code, ucfirst(str_replace('_', ' ', $code)), $permissions));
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
