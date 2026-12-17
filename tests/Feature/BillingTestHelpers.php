<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Billing\BillingServiceProvider;
use Afree\Catalog\CatalogServiceProvider;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared set-up of the afree_billing tests: organizations, users with roles,
 * API tokens, suppliers written into the partners' table as afree_partners
 * writes them, and the catalog fakes as product source.
 */
trait BillingTestHelpers
{
    /** Every permission of the billing module. */
    private const array BILLING_ALL = [
        'billing.order.read', 'billing.order.create', 'billing.order.update',
        'billing.order.submit', 'billing.order.approve', 'billing.order.cancel',
        'billing.receipt.read', 'billing.receipt.create',
    ];

    private CatalogFakes $catalog;

    private function activateBilling(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_billing'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(CatalogServiceProvider::class);
        $this->app->register(BillingServiceProvider::class);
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

    private function createSupplier(
        string $organizationId,
        string $name = 'Grossiste Mvondo',
        string $status = 'active',
        bool $supplier = true,
        bool $customer = false,
    ): string {
        $id = (string) Str::uuid();
        DB::table('afreepartners_partner')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'name' => $name,
            'is_customer' => $customer,
            'is_supplier' => $supplier,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  array<string, mixed>  $extra
     */
    private function createOrderViaApi(string $token, string $supplierId, array $lines = [], array $extra = []): string
    {
        $this->forgetAuthentication();
        $response = $this->withToken($token)->postJson('/api/v1/billing/billing-orders', [
            'supplier_id' => $supplierId,
            'lines' => $lines !== [] ? $lines : [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000'],
            ],
            ...$extra,
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    /** Takes a draft order to the approved status through the API. */
    private function approvedOrderViaApi(string $token, string $supplierId): string
    {
        $orderId = $this->createOrderViaApi($token, $supplierId);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/submit")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/approve")->assertOk();

        return $orderId;
    }
}
