<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Quotes API of afree_sales: creation with catalog pricing, totals, lifecycle
 * (send, accept, reject, cancel), lines, conversion into an order and access
 * control.
 */
final class SalesQuoteApiTest extends TestCase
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

    public function test_a_quote_is_priced_through_the_catalog_and_numbered_without_gap(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $this->customer,
            'valid_until' => '2027-01-15',
            'lines' => [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000'],
                ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '1.000'],
            ],
        ])->assertCreated();

        $response
            ->assertJsonPath('data.number', 'DEV-2026-00001')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.customer_name', 'Boulangerie Mvondo')
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonPath('data.subtotal', '305.00')
            ->assertJsonPath('data.tax_total', '58.71')
            ->assertJsonPath('data.total', '363.71');

        $id = (string) $response->json('data.id');

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'sales.quote_created', 'event_version' => 1, 'organization_id' => $this->acme]);
        $this->assertDatabaseHas('base_audit_log', ['action' => 'sales.quote.created', 'subject_id' => $id]);

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/quotes/{$id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.lines')
            ->assertJsonPath('data.lines.0.sku', 'RIZ-25')
            ->assertJsonPath('data.lines.0.total_excl_tax', '300.00')
            ->assertJsonPath('data.lines.0.tax_rate', '19.2500')
            ->assertJsonPath('data.lines.0.total_incl_tax', '357.75')
            ->assertJsonPath('data.lines.1.sku', 'SRV-LIVRAISON')
            ->assertJsonPath('data.lines.1.total_tax', '0.96');
    }

    public function test_an_explicit_unit_price_overrides_the_resolved_price(): void
    {
        $response = $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $this->customer,
            'lines' => [
                ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '2.000', 'unit_price' => '28.50'],
            ],
        ])->assertCreated();

        $response
            ->assertJsonPath('data.subtotal', '57.00')
            ->assertJsonPath('data.tax_total', '10.97')
            ->assertJsonPath('data.total', '67.97');
    }

    public function test_a_quote_needs_an_active_customer_and_an_active_product(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => '01900000-0000-7000-8000-000000000999',
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        $archived = $this->createCustomer($this->acme, 'Ancien client', status: 'archived');
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $archived,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        $supplierOnly = $this->createCustomer($this->acme, 'Fournisseur', customer: false);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $supplierOnly,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $this->customer,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        $this->assertSame(0, DB::table('afreesales_quote')->count());
    }

    public function test_quote_lifecycle_send_accept_and_convert_once(): void
    {
        $quoteId = $this->createQuoteViaApi($this->token, $this->customer);

        // A draft quote can be modified; a sent one cannot.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/send")->assertOk()->assertJsonPath('data.status', 'sent');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/sales/quotes/{$quoteId}", ['notes' => 'late change'])->assertConflict();

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'sales.quote_accepted', 'organization_id' => $this->acme]);

        $this->forgetAuthentication();
        $converted = $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/convert", [
            'warehouse_id' => self::WAREHOUSE_ID,
            'expected_delivery_date' => '2026-12-20',
        ])->assertCreated();

        $converted
            ->assertJsonPath('data.number', 'CMD-2026-00001')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.quote_id', $quoteId)
            ->assertJsonPath('data.total', '363.71')
            ->assertJsonCount(2, 'data.lines')
            ->assertJsonPath('data.lines.0.warehouse_id', self::WAREHOUSE_ID)
            ->assertJsonPath('data.lines.1.warehouse_id', self::WAREHOUSE_ID);

        $this->assertDatabaseHas('afreesales_quote', ['id' => $quoteId, 'converted_order_id' => (string) $converted->json('data.id')]);
        $this->assertDatabaseHas('base_outbox', ['event_name' => 'sales.order_created', 'organization_id' => $this->acme]);

        // A quote converts only once.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/convert")->assertConflict();

        // An accepted quote cannot be rejected or cancelled any more.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/reject")->assertConflict();
    }

    public function test_a_quote_can_be_rejected_or_cancelled_and_an_empty_quote_cannot_be_sent(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/sales/quotes', ['customer_id' => $this->customer])
            ->assertCreated()
            ->assertJsonPath('data.total', '0.00');
        $emptyId = (string) DB::table('afreesales_quote')->value('id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$emptyId}/send")->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$emptyId}/cancel", ['reason' => 'Doublon'])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $rejectedId = $this->createQuoteViaApi($this->token, $this->customer);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$rejectedId}/send")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$rejectedId}/reject", ['reason' => 'Trop cher'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Trop cher');

        $this->assertDatabaseHas('base_outbox', ['event_name' => 'sales.quote_rejected', 'organization_id' => $this->acme]);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$rejectedId}/accept")->assertConflict();
    }

    public function test_lines_are_added_updated_and_removed_on_a_draft_quote(): void
    {
        $quoteId = $this->createQuoteViaApi($this->token, $this->customer, [
            ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '2.000'],
        ]);

        $this->forgetAuthentication();
        $added = $this->withToken($this->token)->postJson("/api/v1/sales/quotes/{$quoteId}/lines", [
            'product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
            'quantity' => '1.000',
        ])->assertCreated();

        $lineId = (string) $added->json('data.id');

        $this->forgetAuthentication();
        $this->withToken($this->token)->patchJson("/api/v1/sales/quotes/{$quoteId}/lines/{$lineId}", ['quantity' => '3.000'])
            ->assertOk()
            ->assertJsonPath('data.total_incl_tax', '17.89');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/quotes/{$quoteId}")
            ->assertOk()
            ->assertJsonPath('data.subtotal', '75.00')
            ->assertJsonPath('data.total', '89.44');

        $this->forgetAuthentication();
        $this->withToken($this->token)->deleteJson("/api/v1/sales/quotes/{$quoteId}/lines/{$lineId}")->assertNoContent();

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson("/api/v1/sales/quotes/{$quoteId}")
            ->assertOk()
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.total', '71.55');
    }

    public function test_quotes_are_scoped_to_their_organization_and_need_permissions(): void
    {
        $quoteId = $this->createQuoteViaApi($this->token, $this->customer);

        // No token: unauthorized.
        $this->forgetAuthentication();
        $this->flushHeaders()->getJson('/api/v1/sales/quotes')->assertUnauthorized();

        // Token without the permission: forbidden.
        $reader = $this->tokenFor($this->acme, ['sales.order.read']);
        $this->forgetAuthentication();
        $this->withToken($reader)->getJson('/api/v1/sales/quotes')->assertForbidden();

        // Another organization cannot see the quote.
        $globex = $this->createOrganization('Globex');
        $globexCustomer = $this->createCustomer($globex, 'Client Globex');
        $globexToken = $this->tokenFor($globex, self::SALES_ALL);
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson("/api/v1/sales/quotes/{$quoteId}")->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($globexToken)->getJson('/api/v1/sales/quotes')->assertJsonCount(0, 'data');
        $this->forgetAuthentication();
        $this->withToken($globexToken)->postJson('/api/v1/sales/quotes', [
            'customer_id' => $this->customer,
            'lines' => [['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '1.000']],
        ])->assertUnprocessable();

        // Listing filters by text and customer.
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/sales/quotes?q=dev-2026')->assertOk()->assertJsonPath('meta.total', 1);
        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson('/api/v1/sales/quotes?customer_id='.$globexCustomer)->assertOk()->assertJsonPath('meta.total', 0);
    }
}
