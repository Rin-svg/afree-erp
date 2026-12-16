<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sales orders API of afree_sales: draft edition, validation with the outbox
 * events for reporting and inventory, cancellation and organisation isolation.
 */
final class SalesOrderApiTest extends TestCase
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

    public function test_an_order_is_created_edited_and_validated_with_outbox_events(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.number', 'CMD-2026-00001')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.stock_status', 'not_required')
            ->assertJsonPath('data.total', '363.71')
            ->assertJsonCount(2, 'data.lines');

        // Draft edition: update header, add, update and remove a line.
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/sales/orders/{$orderId}", ['notes' => 'Livrer avant midi'])
            ->assertOk()
            ->assertJsonPath('data.notes', 'Livrer avant midi');

        $this->forgetAuthentication();
        $added = $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
            'quantity' => '1.000',
            'unit_price' => '4.00',
        ])->assertCreated();

        $lineId = (string) $added->json('data.id');
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/sales/orders/{$orderId}/lines/{$lineId}", ['quantity' => '2.000'])->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->deleteJson("/api/v1/sales/orders/{$orderId}/lines/{$lineId}")->assertNoContent();

        // Validation needs a warehouse on every storable line.
        $rawOrder = $this->createOrderViaApi($this->token, $this->customer, [
            ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '2.000'],
        ]);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$rawOrder}/validate")->assertUnprocessable();
        $this->assertDatabaseHas('afreesales_order', ['id' => $rawOrder, 'status' => 'draft']);

        // The seller assigns the warehouse of the storable line, then validates.
        $this->forgetAuthentication();
        $rawLineId = (string) $this->withToken($this->token)->getJson("/api/v1/sales/orders/{$rawOrder}")->json('data.lines.0.id');
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/sales/orders/{$rawOrder}/lines/{$rawLineId}", [
            'warehouse_id' => self::WAREHOUSE_ID,
        ])->assertOk()->assertJsonPath('data.warehouse_id', self::WAREHOUSE_ID);

        // Validation publishes reporting and inventory events.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$rawOrder}/validate")
            ->assertOk()
            ->assertJsonPath('data.status', 'validated')
            ->assertJsonPath('data.stock_status', 'pending');

        $validated = DB::table('base_outbox')->where('event_name', 'sales.order_validated')->where('organization_id', $this->acme)->get();
        $this->assertCount(1, $validated);

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $validated->first()->payload, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('CMD-2026-00002', $payload['order_number']);
        $this->assertSame($this->customer, $payload['customer_id']);
        $this->assertSame('Boulangerie Mvondo', $payload['customer_name']);
        $this->assertSame('XAF', $payload['currency']);
        $this->assertArrayHasKey('validated_at', $payload);

        /** @var list<array<string, mixed>> $lines */
        $lines = $payload['lines'];
        $this->assertCount(1, $lines);
        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $lines[0]['product_id']);
        $this->assertSame('Riz 25 kg', $lines[0]['product_name']);
        $this->assertSame('2.000', $lines[0]['quantity']);
        $this->assertSame('60.00', $lines[0]['total_excl_tax']);

        $requested = DB::table('base_outbox')->where('event_name', 'sales.stock_reservation_requested')->where('organization_id', $this->acme)->get();
        $this->assertCount(1, $requested);

        /** @var array<string, mixed> $requestPayload */
        $requestPayload = json_decode((string) $requested->first()->payload, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($rawOrder, $requestPayload['sales_order_id']);

        /** @var list<array<string, mixed>> $requestLines */
        $requestLines = $requestPayload['lines'];
        $this->assertCount(1, $requestLines);
        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $requestLines[0]['product_id']);
        $this->assertSame(self::WAREHOUSE_ID, $requestLines[0]['warehouse_id']);
        $this->assertSame('2.000', $requestLines[0]['quantity']);
        $this->assertNotSame('', $requestLines[0]['sales_order_line_id']);

        $this->assertDatabaseHas('afreesales_order_line', ['order_id' => $rawOrder, 'reservation_status' => 'pending', 'warehouse_id' => self::WAREHOUSE_ID]);

        // A validated order is read-only and cannot be cancelled once delivered.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$rawOrder}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '1.000',
        ])->assertConflict();
    }

    public function test_a_service_only_order_requires_no_stock_and_has_no_reservation_event(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer, [
            ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '2.000'],
        ]);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")
            ->assertOk()
            ->assertJsonPath('data.status', 'validated')
            ->assertJsonPath('data.stock_status', 'not_required');

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'sales.order_validated', 'organization_id' => $this->acme]);
        $this->assertDatabaseMissing('base_outbox', ['event_name' => 'sales.stock_reservation_requested']);
    }

    public function test_an_empty_order_cannot_be_validated(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/sales/orders', ['customer_id' => $this->customer])->assertCreated();
        $orderId = (string) DB::table('afreesales_order')->value('id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertUnprocessable();
        $this->assertDatabaseHas('afreesales_order', ['id' => $orderId, 'status' => 'draft']);
    }

    public function test_a_validated_order_can_be_cancelled_and_publishes_the_cancellation(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel", ['reason' => 'Commande annulée par le client'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Commande annulée par le client');

        $cancelled = DB::table('base_outbox')->where('event_name', 'sales.order_cancelled')->where('organization_id', $this->acme)->get();
        $this->assertCount(1, $cancelled);

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $cancelled->first()->payload, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($orderId, $payload['sales_order_id']);
        $this->assertSame('Commande annulée par le client', $payload['reason']);

        // A cancelled order is final.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel")->assertConflict();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertConflict();
    }

    public function test_a_draft_order_can_be_cancelled_without_reservation(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_orders_are_isolated_per_organization_and_filterable(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        $globex = $this->createOrganization('Globex');
        $this->createCustomer($globex, 'Client Globex');
        $globexToken = $this->tokenFor($globex, self::SALES_ALL);

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/sales/orders/{$orderId}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/sales/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertNotFound();

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/sales/orders?status=draft&q=cmd-2026')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/sales/orders?status=cancelled')->assertOk()->assertJsonPath('meta.total', 0);

        // Without the confirm permission, validation is refused.
        $clerk = $this->tokenFor($this->acme, ['sales.order.read', 'sales.order.create']);
        $this->forgetAuthentication();
        $this->withToken($clerk)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertForbidden();
    }
}
