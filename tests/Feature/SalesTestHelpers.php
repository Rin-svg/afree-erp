<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Partners\PartnersServiceProvider;
use Afree\Sales\SalesServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared set-up of the afree_sales tests: organizations, users with roles,
 * API tokens, a customer written into the partners' table as afree_partners
 * would have done, and the catalog fakes as product and price source.
 */
trait SalesTestHelpers
{
    /** Every permission of the sales module. */
    private const array SALES_ALL = [
        'sales.quote.read', 'sales.quote.create', 'sales.quote.update', 'sales.quote.manage',
        'sales.order.read', 'sales.order.create', 'sales.order.update', 'sales.order.confirm', 'sales.order.cancel',
        'sales.delivery.read', 'sales.delivery.create',
    ];

    private const string WAREHOUSE_ID = '01900000-0000-7000-8000-000000000401';

    private CatalogFakes $catalog;

    private function activateSales(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_sales'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(SalesServiceProvider::class);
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

    private function createCustomer(string $organizationId, string $name = 'Boulangerie Mvondo', string $status = 'active', bool $customer = true): string
    {
        $id = (string) Str::uuid();
        DB::table('afreepartners_partner')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'name' => $name,
            'is_customer' => $customer,
            'is_supplier' => ! $customer,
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
    private function createQuoteViaApi(string $token, string $customerId, array $lines = [], array $extra = []): string
    {
        $this->forgetAuthentication();
        $response = $this->withToken($token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $customerId,
            'lines' => $lines !== [] ? $lines : [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000'],
                ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '1.000'],
            ],
            ...$extra,
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    /** @param list<array<string, mixed>> $lines */
    private function createOrderViaApi(string $token, string $customerId, array $lines = []): string
    {
        $this->forgetAuthentication();
        $response = $this->withToken($token)->postJson('/api/v1/sales/orders', [
            'customer_id' => $customerId,
            'lines' => $lines !== [] ? $lines : [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000', 'warehouse_id' => self::WAREHOUSE_ID],
                ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '1.000'],
            ],
        ])->assertCreated();

        return (string) $response->json('data.id');
    }
}
