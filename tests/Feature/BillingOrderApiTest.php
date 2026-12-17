<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Billing\Contracts\BillingOrderDirectory;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Billing orders API (afree_billing): lifecycle, supplier and product checks
 * through the public contracts of afree_partners and afree_catalog, receipts,
 * permissions, organization isolation and outbox events.
 */
final class BillingOrderApiTest extends TestCase
{
    use BillingTestHelpers;
    use RefreshDatabase;

    private string $acme;

    private string $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateBilling();
        $this->acme = $this->createOrganization('Acme');
        $this->supplier = $this->createSupplier($this->acme);
    }

    public function test_an_order_runs_from_draft_to_closed_with_partial_receipts(): void
    {
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);

        $created = $this->withToken($token)->postJson('/api/v1/billing/billing-orders', [
            'supplier_id' => $this->supplier,
            'expected_date' => '2027-01-15',
            'notes' => 'Commande de rentrée',
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000']],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonPath('data.total', '220.00')
            ->assertJsonPath('data.supplier_id', $this->supplier);

        $orderId = (string) $created->json('data.id');
        $this->assertMatchesRegularExpression('/^BC-\d{4}-00001$/', (string) $created->json('data.number'));

        $this->forgetAuthentication();
        $lineId = (string) $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.lines.0.sku', 'RIZ-25')
            ->assertJsonPath('data.lines.0.name', 'Riz 25 kg')
            ->assertJsonPath('data.lines.0.line_total', '220.00')
            ->json('data.lines.0.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
            'quantity' => '2.000',
            'unit_price' => '5.00',
        ])->assertCreated();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.total', '230.00');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        // A submitted order is locked.
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson("/api/v1/billing/billing-orders/{$orderId}", ['notes' => 'Trop tard'])->assertStatus(409);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // First receipt: 4 of 10 bags, the order stays approved.
        $this->forgetAuthentication();
        $receipt = $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '4.000']],
            'note' => 'Première livraison',
        ])->assertCreated()
            ->assertJsonPath('data.note', 'Première livraison')
            ->assertJsonCount(1, 'data.lines');

        $receiptId = (string) $receipt->json('data.id');
        $this->assertMatchesRegularExpression('/^BR-\d{4}-00001$/', (string) $receipt->json('data.number'));

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.lines.0.received_quantity', '4.000')
            ->assertJsonPath('data.lines.0.remaining_quantity', '6.000');

        // Receiving more than the remaining quantity is refused.
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '7.000']],
        ])->assertStatus(422);

        // A partially received order cannot be cancelled.
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/cancel")->assertStatus(409);

        // Second receipt: the remaining 6 bags, the order becomes received.
        $this->forgetAuthentication();
        $secondLineId = (string) $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->json('data.lines.1.id');
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/receipts", [
            'lines' => [
                ['order_line_id' => $lineId, 'quantity' => '6.000'],
                ['order_line_id' => $secondLineId, 'quantity' => '2.000'],
            ],
        ])->assertCreated();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'received')
            ->assertJsonCount(2, 'data.receipts');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/receipts/{$receiptId}")
            ->assertOk()
            ->assertJsonPath('data.number', $receipt->json('data.number'));

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}/receipts")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        // A closed order is read-only.
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
            'quantity' => '1.000',
        ])->assertStatus(409);

        $published = DB::table('base_outbox')->orderBy('created_at')->pluck('event_name')->all();
        $this->assertContains('billing.order_created', $published);
        $this->assertContains('billing.order_submitted', $published);
        $this->assertContains('billing.order_approved', $published);
        $this->assertContains('billing.order_received', $published);
        $this->assertContains('billing.order_closed', $published);
        $this->assertSame(2, DB::table('base_outbox')->where('event_name', 'billing.order_received')->count());
        $this->assertSame(0, DB::table('base_outbox')->where('event_name', 'billing.order_rejected')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'billing.order.created')->count());
    }

    public function test_an_order_is_rejected_with_a_reason_or_cancelled_before_any_receipt(): void
    {
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);

        $submittedId = $this->createOrderViaApi($token, $this->supplier);
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$submittedId}/submit")->assertOk();

        // A reason is required to reject.
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$submittedId}/reject", [])->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$submittedId}/reject", ['reason' => 'Prix trop élevé'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Prix trop élevé');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$submittedId}/approve")->assertStatus(409);

        $approvedId = $this->approvedOrderViaApi($token, $this->supplier);
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$approvedId}/cancel", ['reason' => 'Besoin annulé'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Besoin annulé');

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'billing.order_rejected')->count());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'billing.order_cancelled')->count());
    }

    public function test_supplier_and_product_are_checked_through_the_real_contracts(): void
    {
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);
        $customerOnly = $this->createSupplier($this->acme, 'Client seulement', supplier: false, customer: true);
        $archivedSupplier = $this->createSupplier($this->acme, 'Ancien fournisseur', status: 'archived');
        $otherSupplier = $this->createSupplier($this->createOrganization('Globex'), 'Fournisseur étranger');

        foreach ([$customerOnly, $archivedSupplier, $otherSupplier, (string) Str::uuid()] as $refusedSupplier) {
            $this->forgetAuthentication();
            $this->withToken($token)->postJson('/api/v1/billing/billing-orders', ['supplier_id' => $refusedSupplier])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('billing');
        }

        $this->forgetAuthentication();
        $this->withToken($token)->postJson('/api/v1/billing/billing-orders', [
            'supplier_id' => $this->supplier,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        // Without a unit price, the product cost price applies (22.00).
        $orderId = $this->createOrderViaApi($token, $this->supplier, [
            ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '3.500'],
        ]);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.lines.0.unit_price', '22.00')
            ->assertJsonPath('data.lines.0.line_total', '77.00')
            ->assertJsonPath('data.total', '77.00');

        // The two refused calls above published nothing: only the successful order has an event.
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'billing.order_created')->count());
    }

    public function test_orders_are_isolated_by_organization_and_exposed_by_the_directory(): void
    {
        $acmeToken = $this->tokenFor($this->acme, self::BILLING_ALL);
        $orderId = $this->createOrderViaApi($acmeToken, $this->supplier);

        $otherOrganization = $this->createOrganization('Globex');
        $otherToken = $this->tokenFor($otherOrganization, self::BILLING_ALL);

        $this->withToken($otherToken)->getJson("/api/v1/billing/billing-orders/{$orderId}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($otherToken)->getJson('/api/v1/billing/billing-orders')->assertOk()->assertJsonCount(0, 'data');

        $directory = $this->app->make(BillingOrderDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $this->assertTrue($context->runAs($this->acme, static fn (): bool => $directory->exists($orderId)));
        $this->assertNull($context->runAs($otherOrganization, static fn () => $directory->lookup($orderId)));

        $summary = $context->runAs($this->acme, static fn () => $directory->lookup($orderId));
        $this->assertNotNull($summary);
        $this->assertSame($this->supplier, $summary->supplierId);
        $this->assertSame('draft', $summary->status);
        $this->assertFalse($summary->isApproved());
        $this->assertSame('220.00', $summary->total->amount());
    }

    public function test_requests_without_permission_or_token_are_refused(): void
    {
        $readerToken = $this->tokenFor($this->acme, ['billing.order.read']);

        $this->withToken($readerToken)->getJson('/api/v1/billing/billing-orders')->assertOk();
        $this->forgetAuthentication();
        $this->withToken($readerToken)->postJson('/api/v1/billing/billing-orders', ['supplier_id' => $this->supplier])->assertForbidden();
        $this->forgetAuthentication();
        $this->flushHeaders()->getJson('/api/v1/billing/billing-orders')->assertUnauthorized();
    }

    public function test_the_order_list_is_filtered_by_status_search_and_supplier(): void
    {
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);
        $firstId = $this->createOrderViaApi($token, $this->supplier, [], ['notes' => 'Riz de marque']);
        $secondId = $this->createOrderViaApi($token, $this->supplier);
        $otherSupplier = $this->createSupplier($this->acme, 'Autre Fournisseur');
        $this->createOrderViaApi($token, $otherSupplier);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/billing/billing-orders')->assertOk()->assertJsonCount(3, 'data');

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/billing/billing-orders?q=marque')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstId);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/billing/billing-orders?supplier_id='.$otherSupplier)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$secondId}/submit")->assertOk();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson('/api/v1/billing/billing-orders?status=submitted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $secondId);
    }
}
