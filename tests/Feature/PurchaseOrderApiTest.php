<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;
use Afree\Purchase\Contracts\Services\PurchaseOrderStatusUpdater;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderQuery;
use Afree\Purchase\Infrastructure\EloquentPurchaseOrderStatusUpdater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PurchaseOrderApiTest extends TestCase
{
    use PurchaseTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activatePurchase();
    }

    public function test_contracts_are_bound_in_container(): void
    {
        $this->assertInstanceOf(EloquentPurchaseOrderQuery::class, $this->app->make(PurchaseOrderQuery::class));
        $this->assertInstanceOf(EloquentPurchaseOrderStatusUpdater::class, $this->app->make(PurchaseOrderStatusUpdater::class));
    }

    public function test_order_lifecycle_over_http(): void
    {
        $org = $this->createOrganization();
        $author = $this->tokenFor($org, ['purchase.order.read', 'purchase.order.create']);
        $buyer = $this->tokenFor($org, [
            'purchase.order.read', 'purchase.order.approve', 'purchase.order.cancel', 'purchase.receipt.create',
        ]);

        $created = $this->withToken($author)->postJson('/api/v1/purchase/orders', $this->purchaseOrderPayload());
        $created->assertCreated()->assertJsonPath('data.status', 'draft');
        $orderId = (string) $created->json('data.id');
        $lineId = (string) $created->json('data.lines.0.id');

        $this->forgetAuthentication();
        $this->withToken($buyer)->getJson('/api/v1/purchase/orders')
            ->assertOk()
            ->assertJsonFragment(['reference' => 'PO-API-001']);

        $this->postJson("/api/v1/purchase/orders/{$orderId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/purchase/orders/{$orderId}/receipts", [
            'reference' => 'GR-API-001',
            'received_on' => '2026-12-16',
            'lines' => [['order_line_id' => $lineId, 'quantity_received' => 5]],
        ])->assertCreated();

        $this->postJson("/api/v1/purchase/orders/{$orderId}/cancel", ['reason' => 'Déjà reçue'])
            ->assertStatus(409);
    }

    public function test_author_cannot_approve_own_order(): void
    {
        $org = $this->createOrganization();
        $token = $this->tokenFor($org, ['purchase.order.read', 'purchase.order.create', 'purchase.order.approve']);

        $orderId = (string) $this->withToken($token)
            ->postJson('/api/v1/purchase/orders', $this->purchaseOrderPayload())
            ->assertCreated()
            ->json('data.id');

        $this->postJson("/api/v1/purchase/orders/{$orderId}/approve")->assertStatus(409);
    }

    public function test_missing_permission_is_refused(): void
    {
        $token = $this->tokenFor($this->createOrganization(), ['purchase.order.read']);

        $this->withToken($token)
            ->postJson('/api/v1/purchase/orders', $this->purchaseOrderPayload())
            ->assertForbidden();
    }

    public function test_another_organization_cannot_reach_the_order(): void
    {
        $author = $this->tokenFor($this->createOrganization(), ['purchase.order.read', 'purchase.order.create']);
        $outsider = $this->tokenFor($this->createOrganization('Autre'), ['purchase.order.read', 'purchase.order.approve']);

        $orderId = (string) $this->withToken($author)
            ->postJson('/api/v1/purchase/orders', $this->purchaseOrderPayload())
            ->assertCreated()
            ->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($outsider)->getJson("/api/v1/purchase/orders/{$orderId}")->assertNotFound();
        $this->postJson("/api/v1/purchase/orders/{$orderId}/approve")->assertNotFound();
    }
}
