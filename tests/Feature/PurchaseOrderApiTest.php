<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;
use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderQuery;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderStatusUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PurchaseOrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_contracts_are_bound_in_container(): void
    {
        $this->assertInstanceOf(
            EloquentPurchaseOrderQuery::class,
            $this->app->make(PurchaseOrderQuery::class)
        );

        $this->assertInstanceOf(
            EloquentPurchaseOrderStatusUpdater::class,
            $this->app->make(PurchaseOrderStatusUpdater::class)
        );
    }

    public function test_purchase_order_api_lifecycle_and_conflict_guards(): void
    {
        Gate::before(static fn (): bool => true);

        $orgId = (string) Str::uuid();
        $creatorId = (string) Str::uuid();
        $approverId = (string) Str::uuid();
        $supplierId = (string) Str::uuid();
        $lineId = (string) Str::uuid();

        if (DB::getSchemaBuilder()->hasTable('base_organizations')) {
            DB::table('base_organizations')->insert([
                'id' => $orgId,
                'name' => 'Org Test',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $creator = new User();
        $creator->forceFill([
            'id' => $creatorId,
            'organization_id' => $orgId,
            'name' => 'Creator Test',
            'email' => 'creator-'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('secret'),
            'is_active' => true,
            'auth_version' => 1,
            'mfa_enabled_at' => now(),
        ]);

        $approver = new User();
        $approver->forceFill([
            'id' => $approverId,
            'organization_id' => $orgId,
            'name' => 'Approver Test',
            'email' => 'approver-'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('secret'),
            'is_active' => true,
            'auth_version' => 1,
            'mfa_enabled_at' => now(),
        ]);

        $this->actingAs($creator, 'sanctum');

        $createResponse = $this->postJson('/api/v1/purchase/orders', [
            'reference' => 'PO-API-001',
            'supplier_id' => $supplierId,
            'supplier_name' => 'Fournisseur Test',
            'currency' => 'XAF',
            'expected_delivery_on' => '2026-12-25',
            'notes' => 'Commande API',
            'lines' => [
                [
                    'id' => $lineId,
                    'product_id' => (string) Str::uuid(),
                    'description' => 'Article test',
                    'quantity_ordered' => 5,
                    'unit_price' => 1000,
                ],
            ],
        ]);

        $createResponse->assertStatus(201);
        $orderId = (string) $createResponse->json('data.id');
        $createdLineId = (string) $createResponse->json('data.lines.0.id');

        $this->getJson('/api/v1/purchase/orders')
            ->assertOk()
            ->assertJsonFragment(['reference' => 'PO-API-001']);

        $this->postJson("/api/v1/purchase/orders/{$orderId}/approve")
            ->assertStatus(409);

        $this->actingAs($approver, 'sanctum');

        $this->postJson("/api/v1/purchase/orders/{$orderId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/purchase/orders/{$orderId}/receipts", [
            'reference' => 'GR-API-001',
            'received_on' => '2026-12-16',
            'lines' => [
                [
                    'order_line_id' => $createdLineId,
                    'quantity_received' => 5,
                ],
            ],
        ])->assertStatus(201);

        $this->postJson("/api/v1/purchase/orders/{$orderId}/cancel", [
            'reason' => 'Déjà reçue',
        ])->assertStatus(409);
    }
}
