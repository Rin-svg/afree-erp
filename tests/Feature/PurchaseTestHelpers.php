<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Partners\PartnersServiceProvider;
use Afree\Purchase\PurchaseServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared set-up of the afree_purchase tests: organizations, users with roles,
 * API tokens, suppliers written straight into the partners' table (as
 * afree_partners would do) and the Catalog fakes registered in the container
 * while the real product domain is not implemented yet.
 */
trait PurchaseTestHelpers
{
    /** Every permission of the purchase module. */
    private const array PURCHASE_ALL = [
        'purchase.order.read', 'purchase.order.create', 'purchase.order.update', 'purchase.order.submit',
        'purchase.order.approve', 'purchase.order.cancel', 'purchase.receipt.read', 'purchase.receipt.create',
    ];

    private CatalogFakes $catalog;

    private function activatePurchase(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_purchase'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(PurchaseServiceProvider::class);

        $this->catalog = CatalogFakes::withDemoData();
        $this->catalog->registerInContainer($this->app);
    }

    private function createOrganization(string $name = 'Acme'): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function userIn(string $organizationId, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Test User',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        return $user;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organizationId, array $permissions): string
    {
        $user = $this->userIn($organizationId, $permissions);
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    private function createSupplier(string $organizationId, string $name = 'Grossiste Ndiaye SARL', string $status = 'active'): string
    {
        return $this->createPartner($organizationId, $name, isCustomer: false, isSupplier: true, status: $status);
    }

    private function createCustomer(string $organizationId, string $name = 'Client SA'): string
    {
        return $this->createPartner($organizationId, $name, isCustomer: true, isSupplier: false, status: 'active');
    }

    private function createPartner(string $organizationId, string $name, bool $isCustomer, bool $isSupplier, string $status): string
    {
        $id = (string) Str::uuid();
        DB::table('afreepartners_partner')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'name' => $name,
            'is_customer' => $isCustomer,
            'is_supplier' => $isSupplier,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
