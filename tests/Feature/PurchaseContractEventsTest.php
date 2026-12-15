<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Purchase\Contracts\Events\OrderApproved;
use Afree\Purchase\Contracts\Events\OrderCancelled;
use Afree\Purchase\Contracts\Events\OrderClosed;
use Afree\Purchase\Contracts\Events\OrderCreated;
use Afree\Purchase\Contracts\Events\OrderReceived;
use Afree\Purchase\Contracts\Events\OrderRejected;
use Afree\Purchase\Contracts\Events\OrderSubmitted;
use Afree\Purchase\Contracts\PurchaseOrderDirectory;
use Afree\Purchase\Contracts\PurchaseOrderSummary;
use Afree\Purchase\Http\Web\MoneyFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Public contract and integration events of afree_purchase. Other modules
 * (billing, reporting) must never read the module's tables directly.
 */
final class PurchaseContractEventsTest extends TestCase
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

    public function test_the_manifest_registers_the_directory_and_it_stays_inside_the_organization(): void
    {
        $orderId = $this->createOrderViaApi();

        $directory = $this->app->make(PurchaseOrderDirectory::class);
        $context = $this->app->make(OrganizationContext::class);

        $summary = $context->runAs($this->acme, static fn (): ?PurchaseOrderSummary => $directory->lookup($orderId));

        $this->assertInstanceOf(PurchaseOrderSummary::class, $summary);
        $this->assertSame($this->supplier, $summary->supplierId);
        $this->assertSame('draft', $summary->status);
        $this->assertTrue($summary->total->equals(Money::of('200.00', 'XAF')));
        $this->assertFalse($summary->isApproved());
        $this->assertNull($context->runAs($this->acme, static fn (): ?PurchaseOrderSummary => $directory->lookup((string) Str::uuid())));

        $globex = $this->createOrganization('Globex');
        $this->assertFalse($context->runAs($globex, static fn (): bool => $directory->exists($orderId)));
        $this->assertNull($context->runAs($globex, static fn (): ?PurchaseOrderSummary => $directory->lookup($orderId)));

        // Once approved, the summary reports it as ready to invoice.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/approve")->assertOk();

        $approved = $context->runAs($this->acme, static fn (): ?PurchaseOrderSummary => $directory->lookup($orderId));
        $this->assertNotNull($approved);
        $this->assertTrue($approved->isApproved());
    }

    public function test_the_purchase_cycle_publishes_versioned_events_after_commit(): void
    {
        $events = EventPublisherFake::install($this->app);

        $orderId = $this->createOrderViaApi();
        $events->assertPublished(OrderCreated::class, fn (OrderCreated $event): bool => $event->orderId === $orderId
            && $event->supplierId === $this->supplier
            && $event->total === '200.00'
            && $event->currency === 'XAF');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/submit")
            ->assertOk()->assertJsonPath('data.status', 'submitted');
        $events->assertPublished(OrderSubmitted::class, static fn (OrderSubmitted $event): bool => $event->orderId === $orderId);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $events->assertPublished(OrderApproved::class, fn (OrderApproved $event): bool => $event->orderId === $orderId
            && $event->supplierId === $this->supplier);

        $this->forgetAuthentication();
        $lineId = (string) $this->withToken($this->token)->getJson("/api/v1/purchase/purchase-orders/{$orderId}")
            ->assertOk()->json('data.lines.0.id');

        $this->forgetAuthentication();
        $receipt = $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '4']],
        ])->assertCreated()->json('data');
        $this->assertIsArray($receipt);
        $events->assertPublished(OrderReceived::class, static fn (OrderReceived $event): bool => $event->orderId === $orderId
            && $event->receiptId === $receipt['id']
            && $event->status === 'approved');

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '6']],
        ])->assertCreated();
        $events->assertPublished(OrderReceived::class, static fn (OrderReceived $event): bool => $event->status === 'received', times: 1);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$orderId}/close")->assertOk();
        $events->assertPublished(OrderClosed::class, static fn (OrderClosed $event): bool => $event->orderId === $orderId);
        $events->assertNotPublished(OrderRejected::class);
        $events->assertNotPublished(OrderCancelled::class);

        // Rejected and cancelled orders publish their own events.
        $rejected = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$rejected}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$rejected}/reject", ['reason' => 'Prix trop élevé'])
            ->assertOk();
        $events->assertPublished(OrderRejected::class, static fn (OrderRejected $event): bool => $event->orderId === $rejected
            && $event->reason === 'Prix trop élevé');

        $cancelled = $this->createOrderViaApi();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$cancelled}/cancel", ['reason' => 'Doublon'])
            ->assertOk();
        $events->assertPublished(OrderCancelled::class, static fn (OrderCancelled $event): bool => $event->orderId === $cancelled
            && $event->reason === 'Doublon');

        $this->assertSame('purchase.order_received', OrderReceived::eventName());
        $this->assertSame(1, OrderReceived::eventVersion());
    }

    public function test_a_refused_action_publishes_nothing(): void
    {
        $this->forgetAuthentication();
        $empty = (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', ['supplier_id' => $this->supplier])
            ->assertCreated()->json('data.id');

        $events = EventPublisherFake::install($this->app);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$empty}/submit")->assertUnprocessable();
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$empty}/approve")->assertStatus(409);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/purchase/purchase-orders/{$empty}/reject", ['reason' => 'Non'])->assertStatus(409);

        $events->assertNothingPublished();
        $this->assertDatabaseHas('afreepurchase_order', ['id' => $empty, 'status' => 'draft']);
    }

    public function test_amounts_are_displayed_without_floats(): void
    {
        $this->assertSame("1\u{202F}500\u{202F}000,50 XAF", MoneyFormat::display('1500000.50', 'XAF', 'fr'));
        $this->assertSame('1,500,000.50 XAF', MoneyFormat::display('1500000.50', 'XAF', 'en'));
        $this->assertSame('0.00 EUR', MoneyFormat::display('0.00', 'EUR', 'en'));
    }

    private function createOrderViaApi(): string
    {
        $this->forgetAuthentication();

        return (string) $this->withToken($this->token)->postJson('/api/v1/purchase/purchase-orders', [
            'supplier_id' => $this->supplier,
            'lines' => [[
                'product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID,
                'quantity' => '10',
                'unit_price' => '20.00',
            ]],
        ])->assertCreated()->json('data.id');
    }
}
