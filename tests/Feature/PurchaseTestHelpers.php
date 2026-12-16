<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\CatalogServiceProvider;
use Afree\Partners\PartnersServiceProvider;
use Afree\Purchase\PurchaseServiceProvider;
use Illuminate\Support\Str;

trait PurchaseTestHelpers
{
    use CrmTestHelpers;

    private function activatePurchase(): void
    {
        $this->artisan('afree:modules:activate', [
            'module' => 'afree_partners',
        ])->assertSuccessful();

        $this->artisan('afree:modules:activate', [
            'module' => 'afree_catalog',
        ])->assertSuccessful();

        $this->artisan('afree:modules:activate', [
            'module' => 'afree_purchase',
        ])->assertSuccessful();

        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(CatalogServiceProvider::class);
        $this->app->register(PurchaseServiceProvider::class);
    }

    /**
     * @return array{
     *     reference: string,
     *     supplier_id: string,
     *     supplier_name: string,
     *     currency: string,
     *     expected_delivery_on: string,
     *     notes: string,
     *     lines: list<array{
     *         id: string,
     *         product_id: string,
     *         description: string,
     *         quantity_ordered: int,
     *         unit_price: int
     *     }>
     * }
     */
    private function purchaseOrderPayload(): array
    {
        return [
            'reference' => 'PO-API-001',
            'supplier_id' => (string) Str::uuid(),
            'supplier_name' => 'Fournisseur Test',
            'currency' => 'XAF',
            'expected_delivery_on' => '2026-12-25',
            'notes' => 'Commande API',
            'lines' => [
                [
                    'id' => (string) Str::uuid(),
                    'product_id' => (string) Str::uuid(),
                    'description' => 'Article test',
                    'quantity_ordered' => 5,
                    'unit_price' => 1000,
                ],
            ],
        ];
    }
}
