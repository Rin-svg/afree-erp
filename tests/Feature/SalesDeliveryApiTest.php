<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Deliveries API of afree_sales: partial and full deliveries, over-delivery
 * guard, delivery numbers, cancellation lock and event publication.
 */
final class SalesDeliveryApiTest extends TestCase
{
    use RefreshDatabase;
    use SalesTestHelpers;

    private string $acme;

    private string $token;

    private string $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateSales();
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::SALES_ALL);
        $this->customer = $this->createCustomer($this->acme);
    }

    public function test_partial_then_full_delivery_moves_the_order_to_delivered(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        // A draft order cannot be delivered.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => (string) DB::table('afreesales_order_line')->orderBy('created_at')->orderBy('id')->value('id'), 'quantity' => '1.000']],
        ])->assertConflict();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $lineIds = DB::table('afreesales_order_line')
            ->where('order_id', $orderId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id', 'sku')
            ->all();

        $riceLine = (string) $lineIds['RIZ-25'];
        $serviceLine = (string) $lineIds['SRV-LIVRAISON'];

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'delivered_at' => '2026-12-17',
            'note' => 'Premier camion',
            'lines' => [
                ['order_line_id' => $riceLine, 'quantity' => '8.000'],
                ['order_line_id' => $serviceLine, 'quantity' => '1.000'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.number', 'BL-2026-00001')
            ->assertJsonPath('data.order_id', $orderId);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_delivered')
            ->assertJsonPath('data.lines.0.delivered_quantity', '8.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '2.000');

        // Over-delivery is refused and leaves the order unchanged.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '3.000']],
        ])->assertUnprocessable();

        $this->assertSame(1, DB::table('afreesales_delivery')->where('order_id', $orderId)->count());

        // A partially delivered order cannot be cancelled.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel")->assertConflict();

        // Delivering the rest completes the order.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '2.000']],
        ])->assertCreated()
            ->assertJsonPath('data.number', 'BL-2026-00002');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.lines.0.delivered_quantity', '10.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '0.000');

        $this->assertNotNull(DB::table('afreesales_order')->where('id', $orderId)->value('delivered_at'));
        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'sales.delivery_recorded')->where('organization_id', $this->acme)->count());

        // A delivered order accepts no more deliveries nor cancellation.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '1.000']],
        ])->assertConflict();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel")->assertConflict();
    }

    public function test_deliveries_are_listed_and_shown_with_their_lines(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $lineId = (string) DB::table('afreesales_order_line')->where('order_id', $orderId)->orderBy('sku')->value('id');

        $this->forgetAuthentication();
        $created = $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '1.000']],
        ])->assertCreated();

        $deliveryId = (string) $created->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/orders/{$orderId}/deliveries")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.number', 'BL-2026-00001');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/deliveries/{$deliveryId}")
            ->assertOk()
            ->assertJsonPath('data.number', 'BL-2026-00001')
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.lines.0.quantity', '1.000');

        // Another organization cannot read the delivery.
        $globex = $this->createOrganization('Globex');
        $globexToken = $this->tokenFor($globex, self::SALES_ALL);
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/sales/deliveries/{$deliveryId}")->assertNotFound();

        // A token without the delivery permission is refused.
        $noDelivery = $this->tokenFor($this->acme, ['sales.order.read']);
        $this->forgetAuthentication();
        $this->withToken($noDelivery)->getJson("/api/v1/sales/orders/{$orderId}/deliveries")->assertForbidden();
    }

    public function test_a_delivery_with_an_unknown_line_is_rejected(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/deliveries", [
            'lines' => [['order_line_id' => '01900000-0000-7000-8000-000000000999', 'quantity' => '1.000']],
        ])->assertNotFound();

        $this->assertSame(0, DB::table('afreesales_delivery')->count());
    }
}
