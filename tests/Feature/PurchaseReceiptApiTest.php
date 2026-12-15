<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Goods receipts API of afree_purchase: partial and full receipts, remaining
 * quantities, and the approved -> received -> closed flow.
 */
final class PurchaseReceiptApiTest extends TestCase
{
    use PurchaseTestHelpers;
    use RefreshDatabase;

    private string $acme;

    private string $token;

    private string $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activatePurchase();
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, self::PURCHASE_ALL);
        $this->supplier = $this->createSupplier($this->acme);
    }

    public function test_a_partial_receipt_keeps_the_order_approved_and_a_full_receipt_marks_it_received(): void
    {
        [$orderId, $riceLine, $deliveryLine] = $this->approvedOrderWithTwoLines();

        $this->forgetAuthentication();
        $firstReceipt = $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'received_at' => '2026-12-01',
            'note' => 'Première livraison',
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '4']],
        ])->assertCreated()
            ->assertJsonPath('data.order_id', $orderId)
            ->assertJsonPath('data.note', 'Première livraison')
            ->assertJsonPath('data.lines.0.order_line_id', $riceLine)
            ->assertJsonPath('data.lines.0.quantity', '4.000')
            ->json('data');

        $this->assertIsArray($firstReceipt);
        $this->assertMatchesRegularExpression('/^BR-\d{4}-\d{5}$/', (string) $firstReceipt['number']);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.received_at', null)
            ->assertJsonPath('data.lines.0.received_quantity', '4.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '6.000')
            ->assertJsonPath('data.lines.1.received_quantity', '0.000')
            ->assertJsonPath('data.receipts.0.id', $firstReceipt['id']);

        // Over-receiving a line is refused, and nothing is written.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '7']],
        ])->assertUnprocessable();

        // A zero quantity, a duplicate line and an empty receipt are refused.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '0']],
        ])->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [
                ['order_line_id' => $riceLine, 'quantity' => '1'],
                ['order_line_id' => $riceLine, 'quantity' => '2'],
            ],
        ])->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [],
        ])->assertUnprocessable();

        $this->assertSame(1, DB::table('afreepurchase_receipt')->count());

        // Receiving the remaining quantities marks the order as received.
        $this->forgetAuthentication();
        $second = $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [
                ['order_line_id' => $riceLine, 'quantity' => '6'],
                ['order_line_id' => $deliveryLine, 'quantity' => '2'],
            ],
        ])->assertCreated()->json('data');

        $this->assertIsArray($second);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'received')
            ->assertJsonPath('data.lines.0.received_quantity', '10.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '0.000')
            ->assertJsonPath('data.lines.1.received_quantity', '2.000');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $firstReceipt['id']);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/purchase/receipts/'.$second['id'])
            ->assertOk()
            ->assertJsonPath('data.id', $second['id'])
            ->assertJsonCount(2, 'data.lines');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/close")->assertStatus(409);

        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'purchase.order_received')->count());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'purchase.order_closed')->count());
        $this->assertSame(2, DB::table('base_audit_log')->where('action', 'purchase.order.received')->count());
    }

    public function test_receipts_require_an_approved_order_and_lines_of_that_order(): void
    {
        [, $draftLine] = $this->approvedOrderWithTwoLines();
        $approved = $this->createOrderViaApiWithLines();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/approve")->assertOk();

        // Draft, submitted: cannot be received.
        $draft = $this->createOrderViaApiWithLines();
        $this->forgetAuthentication();
        $draftLineId = (string) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$draft}")
            ->assertOk()->json('data.lines.0.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/receipts", [
            'lines' => [['order_line_id' => $draftLineId, 'quantity' => '1']],
        ])->assertStatus(409);

        // A line from another order is refused.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/receipts", [
            'lines' => [['order_line_id' => $draftLine, 'quantity' => '1']],
        ])->assertUnprocessable();

        // An unknown line is refused.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/receipts", [
            'lines' => [['order_line_id' => (string) Str::uuid(), 'quantity' => '1']],
        ])->assertUnprocessable();

        // A partially received order cannot be cancelled any more.
        $this->forgetAuthentication();
        $approvedLine = (string) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$approved}")
            ->assertOk()->json('data.lines.0.id');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/receipts", [
            'lines' => [['order_line_id' => $approvedLine, 'quantity' => '1']],
        ])->assertCreated();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/cancel", ['reason' => 'Trop tard'])->assertStatus(409);

        // An approved order without any receipt can be cancelled; it is then closed to receipts.
        $cancelled = $this->createOrderViaApiWithLines();
        $this->forgetAuthentication();
        $cancelledLine = (string) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$cancelled}")
            ->assertOk()->json('data.lines.0.id');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$cancelled}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$cancelled}/approve")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$cancelled}/cancel")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$cancelled}/receipts", [
            'lines' => [['order_line_id' => $cancelledLine, 'quantity' => '1']],
        ])->assertStatus(409);
    }

    public function test_receipts_permissions_and_organization_isolation(): void
    {
        [$orderId, $riceLine] = $this->approvedOrderWithTwoLines();

        $this->forgetAuthentication();
        $this->flushHeaders();
        $this->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '1']],
        ])->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, ['purchase.receipt.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->getJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '1']],
        ])->assertForbidden();

        $globexToken = $this->tokenFor($this->createOrganization('Globex'), self::PURCHASE_ALL);
        $receiptId = (string) $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '1']],
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/purchase/receipts/{$receiptId}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $riceLine, 'quantity' => '1']],
        ])->assertNotFound();

        $this->assertSame(1, DB::table('afreepurchase_receipt')->count());
    }

    /**
     * @return array{0: string, 1: string, 2: string} order id, rice line id, delivery line id
     */
    private function approvedOrderWithTwoLines(): array
    {
        $orderId = (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', [
            'supplier_id' => $this->supplier,
            'lines' => [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10', 'unit_price' => '20.00'],
                ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '2', 'unit_price' => '5.00'],
            ],
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/approve")->assertOk();

        $this->forgetAuthentication();
        $lines = (array) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$orderId}")
            ->assertOk()->json('data.lines');

        return [$orderId, (string) $lines[0]['id'], (string) $lines[1]['id']];
    }

    private function createOrderViaApiWithLines(): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', [
            'supplier_id' => $this->supplier,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '5', 'unit_price' => '20.00']],
        ])->assertCreated()->json('data.id');
    }
}
