<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Purchase orders API of afree_purchase: draft creation, lines, listing,
 * submission, approval, rejection, cancellation and closing.
 */
final class PurchaseOrderApiTest extends TestCase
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

    public function test_a_purchase_order_is_created_listed_updated_and_its_lines_are_managed(): void
    {
        $id = $this->createOrderViaApi(['expected_date' => '2027-02-15', 'notes' => 'Livraison entrepôt']);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.supplier_id', $this->supplier)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total', '200.00')
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonPath('data.expected_date', '2027-02-15')
            ->assertJsonPath('data.notes', 'Livraison entrepôt')
            ->assertJsonPath('data.lines.0.sku', 'RIZ-25')
            ->assertJsonPath('data.lines.0.name', 'Riz 25 kg')
            ->assertJsonPath('data.lines.0.quantity', '10.000')
            ->assertJsonPath('data.lines.0.received_quantity', '0.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '10.000')
            ->assertJsonPath('data.lines.0.unit_price', '20.00')
            ->assertJsonPath('data.lines.0.line_total', '200.00')
            ->assertJsonPath('data.receipts', []);

        $number = (string) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$id}")->json('data.number');
        $this->assertMatchesRegularExpression('/^BC-\d{4}-\d{5}$/', $number);

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/purchase/purchase-orders/{$id}", [
            'notes' => 'Livraison au dépôt central',
            'expected_date' => '2027-03-01',
        ])->assertOk()
            ->assertJsonPath('data.notes', 'Livraison au dépôt central')
            ->assertJsonPath('data.expected_date', '2027-03-01');

        // Add a line: without unit price the catalog cost price applies.
        $this->forgetAuthentication();
        $secondLine = (string) $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$id}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
            'quantity' => '2',
        ])->assertCreated()
            ->assertJsonPath('data.sku', 'SRV-LIVRAISON')
            ->assertJsonPath('data.unit_price', '0.00')
            ->assertJsonPath('data.line_total', '0.00')
            ->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/purchase/purchase-orders/{$id}/lines/{$secondLine}", [
            'quantity' => '3',
            'unit_price' => '5.00',
        ])->assertOk()
            ->assertJsonPath('data.quantity', '3.000')
            ->assertJsonPath('data.line_total', '15.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$id}")
            ->assertOk()
            ->assertJsonPath('data.total', '215.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->deleteJson("/api/v1/purchase/purchase-orders/{$id}/lines/{$secondLine}")->assertNoContent();

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.total', '200.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/purchase/purchase-orders?q='.urlencode($number))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/purchase/purchase-orders?status=draft&supplier_id='.$this->supplier)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // LIKE wildcards typed by the user are searched literally.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', [
            'supplier_id' => $this->supplier,
            'notes' => 'Remise 100% fidélité',
        ])->assertCreated();
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/purchase/purchase-orders?q='.urlencode('100%'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'purchase.order_created')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'purchase.order.updated')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'purchase.order.line_added')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'purchase.order.line_removed')->count());
    }

    public function test_business_rules_on_creation_and_lines_are_enforced(): void
    {
        $customer = $this->createCustomer($this->acme);
        $archivedSupplier = $this->createSupplier($this->acme, 'Ancien fournisseur', 'archived');
        $foreignSupplier = $this->createSupplier($this->createOrganization('Globex'), 'Fournisseur Globex');

        $invalidOrders = [
            [],
            ['supplier_id' => $customer],
            ['supplier_id' => $archivedSupplier],
            ['supplier_id' => $foreignSupplier],
            ['supplier_id' => (string) Str::uuid()],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => (string) Str::uuid(), 'quantity' => '1']]],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID, 'quantity' => '1']]],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '0']]],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1.2345']]],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1', 'unit_price' => '-1']]],
            ['supplier_id' => $this->supplier, 'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1', 'unit_price' => '10.555']]],
            ['supplier_id' => $this->supplier, 'currency' => 'EURO'],
        ];

        foreach ($invalidOrders as $payload) {
            $this->forgetAuthentication();
            $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', $payload)->assertUnprocessable();
        }

        $this->assertSame(0, DB::table('afreepurchase_order')->count());

        // An empty draft cannot be submitted, and a submitted order is read-only.
        $this->forgetAuthentication();
        $emptyId = (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', ['supplier_id' => $this->supplier])
            ->assertCreated()
            ->assertJsonPath('data.total', '0.00')
            ->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$emptyId}/submit")->assertUnprocessable();
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $emptyId, 'status' => 'draft']);

        $this->forgetAuthentication();
        $line = (string) $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$emptyId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '2',
            'unit_price' => '22.00',
        ])->assertCreated()->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$emptyId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/purchase/purchase-orders/{$emptyId}", ['notes' => 'Trop tard'])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$emptyId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '1',
        ])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/purchase/purchase-orders/{$emptyId}/lines/{$line}", ['quantity' => '5'])->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->deleteJson("/api/v1/purchase/purchase-orders/{$emptyId}/lines/{$line}")->assertStatus(409);
    }

    public function test_the_order_goes_through_submission_approval_rejection_and_cancellation(): void
    {
        // Approving a draft is refused.
        $draft = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/approve")->assertStatus(409);

        // Rejection needs a reason and closes the order.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/reject", ['reason' => ' '])->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/reject", ['reason' => 'Budget insuffisant'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Budget insuffisant');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$draft}/approve")->assertStatus(409);

        // Cancellation is possible before any receipt.
        $other = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$other}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$other}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$other}/cancel", ['reason' => 'Fournisseur indisponible'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Fournisseur indisponible');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$other}/submit")->assertStatus(409);

        // Closing is only possible once every line is received.
        $approved = $this->createApprovedOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$approved}/close")->assertStatus(409);

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'purchase.order_submitted', 'event_version' => 1]);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'purchase.order_rejected', 'event_version' => 1]);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'purchase.order_approved', 'event_version' => 1]);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'purchase.order_cancelled', 'event_version' => 1]);
    }

    public function test_orders_of_another_organization_are_invisible(): void
    {
        $id = $this->createOrderViaApi();
        $globex = $this->createOrganization('Globex');
        $globexToken = $this->tokenFor($globex, self::PURCHASE_ALL);

        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/purchase/purchase-orders/{$id}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->patchJson("/api/v1/purchase/purchase-orders/{$id}", ['notes' => 'Piratage'])->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson("/api/v1/purchase/purchase-orders/{$id}/submit")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/purchase/purchase-orders')->assertOk()->assertJsonCount(0, 'data');

        // A Globex user cannot order from an Acme supplier.
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson('/api/v1/purchase/purchase-orders', ['supplier_id' => $this->supplier])->assertUnprocessable();

        $this->assertDatabaseHas('afreepurchase_order', ['id' => $id, 'notes' => 'Livraison entrepôt']);
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->postJson('/api/v1/purchase/purchase-orders', ['supplier_id' => $this->supplier])->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, ['purchase.order.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson('/api/v1/purchase/purchase-orders', ['supplier_id' => $this->supplier])->assertForbidden();
        $this->forgetAuthentication();
        $this->withToken($reader)->getJson('/api/v1/purchase/purchase-orders')->assertOk();

        $id = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson("/api/v1/purchase/purchase-orders/{$id}/submit")->assertForbidden();
        $this->forgetAuthentication();
        $this->withToken($reader)->postJson("/api/v1/purchase/purchase-orders/{$id}/approve")->assertForbidden();

        $this->assertSame(1, DB::table('afreepurchase_order')->count());
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $id, 'status' => 'draft']);
    }

    /** @param array<string, mixed> $overrides */
    private function createOrderViaApi(array $overrides = []): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', [
            'supplier_id' => $this->supplier,
            'notes' => 'Livraison entrepôt',
            'lines' => [[
                'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
                'quantity' => '10',
                'unit_price' => '20.00',
            ]],
            ...$overrides,
        ])->assertCreated()->json('data.id');
    }

    private function createApprovedOrderViaApi(): string
    {
        $id = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$id}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$id}/approve")->assertOk();

        return $id;
    }
}
