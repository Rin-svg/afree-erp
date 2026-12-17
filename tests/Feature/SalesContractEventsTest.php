<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Sales\Contracts\Events\OrderCancelled;
use Afree\Sales\Contracts\Events\OrderValidated;
use Afree\Sales\Contracts\Events\StockReservationRequested;
use Afree\Sales\Contracts\SalesOrderDirectory;
use Afree\Sales\Contracts\SalesOrderLineSummary;
use Afree\Sales\Contracts\SalesOrderSummary;
use Afree\Sales\Listeners\TrackStockReservation;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Contracts of afree_sales: the published events follow the payloads expected
 * by afree_reporting and afree_inventory, the public SalesOrderDirectory
 * works, and the listener of the stock answers updates the order status.
 */
final class SalesContractEventsTest extends TestCase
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

    public function test_order_validated_and_reservation_events_follow_the_consumer_contracts(): void
    {
        $events = EventPublisherFake::install($this->app);
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $events->assertPublished(OrderValidated::class, static function (OrderValidated $event) use ($orderId): bool {
            /** @var array<string, mixed> $payload */
            $payload = $event->payload();

            return $event->orderId === $orderId
                && $payload['order_id'] === $orderId
                && $payload['order_number'] === 'CMD-2026-00001'
                && $payload['customer_id'] === $event->customerId
                && $payload['customer_name'] === 'Boulangerie Mvondo'
                && $payload['currency'] === 'XAF'
                && is_string($payload['validated_at'])
                && is_array($payload['lines'])
                && count($payload['lines']) === 2;
        }, times: 1);

        $events->assertPublished(StockReservationRequested::class, static function (StockReservationRequested $event) use ($orderId): bool {
            /** @var array<string, mixed> $payload */
            $payload = $event->payload();
            /** @var list<array<string, mixed>> $lines */
            $lines = is_array($payload['lines']) ? $payload['lines'] : [];

            return $event->salesOrderId === $orderId
                && $payload['sales_order_id'] === $orderId
                && count($lines) === 1
                && $lines[0]['product_id'] !== ''
                && $lines[0]['warehouse_id'] === self::WAREHOUSE_ID
                && $lines[0]['quantity'] === '10.000'
                && is_string($lines[0]['sales_order_line_id']);
        }, times: 1);

        // The event names match the subscriptions declared by the consumers.
        $this->assertSame('sales.order_validated.v1', $this->keyOf(new OrderValidated('o', 'n', 'c', 'name', 'XAF', '2026-12-16', [])));
        $this->assertSame('sales.stock_reservation_requested.v1', $this->keyOf(new StockReservationRequested('o', [])));
        $this->assertSame('sales.order_cancelled.v1', $this->keyOf(new OrderCancelled('o', 'n', null)));

        // Cancellation publishes the field expected by afree_inventory.
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/cancel")->assertOk();
        $events->assertPublished(OrderCancelled::class, static fn (OrderCancelled $event): bool => $event->payload()['sales_order_id'] === $orderId);
    }

    public function test_the_public_directory_exposes_confirmed_orders(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);

        $directory = $this->app->make(SalesOrderDirectory::class);
        $this->forgetAuthentication();

        $this->app->make(OrganizationContext::class)->runAs($this->acme, static function () use ($directory, $orderId): void {
            $draft = $directory->lookup($orderId);
            self::assertInstanceOf(SalesOrderSummary::class, $draft);
            self::assertSame('CMD-2026-00001', $draft->number);
            self::assertFalse($draft->isConfirmed());
            self::assertTrue($draft->total->equals(Money::of('363.71', 'XAF')));
            self::assertSame('Boulangerie Mvondo', $draft->customerName);
            self::assertCount(2, $draft->lines);
            $riceLine = array_values(array_filter(
                $draft->lines,
                static fn (SalesOrderLineSummary $line): bool => $line->quantityOrdered === '10.000',
            ))[0] ?? null;
            self::assertNotNull($riceLine);
            self::assertSame('0.000', $riceLine->quantityDelivered);
            self::assertFalse($directory->exists('01900000-0000-7000-8000-000000000999'));
        });

        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();
        $this->forgetAuthentication();

        $this->app->make(OrganizationContext::class)->runAs($this->acme, static function () use ($directory, $orderId): void {
            $validated = $directory->lookup($orderId);
            self::assertInstanceOf(SalesOrderSummary::class, $validated);
            self::assertTrue($validated->isConfirmed());
        });

        $globex = $this->createOrganization('Globex');
        $this->app->make(OrganizationContext::class)->runAs($globex, static function () use ($directory, $orderId): void {
            self::assertNull($directory->lookup($orderId));
        });
    }

    public function test_the_stock_answers_update_the_order_and_are_applied_once(): void
    {
        $orderId = $this->createOrderViaApi($this->token, $this->customer);
        $this->forgetAuthentication();
        $this->withToken($this->token)->postJson("/api/v1/sales/orders/{$orderId}/validate")->assertOk();

        $lineIds = DB::table('afreesales_order_line')->where('order_id', $orderId)->orderBy('sku')->pluck('id')->all();
        $this->assertCount(2, $lineIds);
        $storableLine = (string) DB::table('afreesales_order_line')->where('order_id', $orderId)->where('is_storable', true)->value('id');

        $listener = $this->app->make(TrackStockReservation::class);

        $reservedEnvelope = $this->envelope('inventory.stock_reserved', 'msg-1', [
            'sales_order_id' => $orderId,
            'sales_order_line_id' => $storableLine,
            'product_id' => '01900000-0000-7000-8000-000000000301',
            'warehouse_id' => self::WAREHOUSE_ID,
            'quantity' => '10.000',
        ]);

        $this->app->make(OrganizationContext::class)->runAs($this->acme, static function () use ($listener, $reservedEnvelope): void {
            $listener->handle($reservedEnvelope);
        });

        $this->assertDatabaseHas('afreesales_order', ['id' => $orderId, 'stock_status' => 'reserved']);
        $this->assertDatabaseHas('afreesales_order_line', ['id' => $storableLine, 'reservation_status' => 'reserved']);

        // Redelivered message: nothing changes twice.
        $this->app->make(OrganizationContext::class)->runAs($this->acme, static function () use ($listener, $reservedEnvelope): void {
            $listener->handle($reservedEnvelope);
        });
        $this->assertDatabaseHas('afreesales_order', ['id' => $orderId, 'stock_status' => 'reserved']);

        // A refusal on the same line puts the order in refused.
        $refusedEnvelope = $this->envelope('inventory.stock_reservation_refused', 'msg-2', [
            'sales_order_id' => $orderId,
            'sales_order_line_id' => $storableLine,
            'reason' => 'Quantité disponible insuffisante.',
        ]);

        $this->app->make(OrganizationContext::class)->runAs($this->acme, static function () use ($listener, $refusedEnvelope): void {
            $listener->handle($refusedEnvelope);
        });

        $this->assertDatabaseHas('afreesales_order', ['id' => $orderId, 'stock_status' => 'refused']);
        $this->assertDatabaseHas('afreesales_order_line', ['id' => $storableLine, 'reservation_status' => 'refused']);
    }

    private function keyOf(IntegrationEvent $event): string
    {
        return EventEnvelope::listenerKey($event::eventName(), $event::eventVersion());
    }

    /** @param array<string, mixed> $payload */
    private function envelope(string $name, string $messageId, array $payload): EventEnvelope
    {
        return new EventEnvelope(
            messageId: $messageId,
            name: $name,
            version: 1,
            organizationId: $this->acme,
            correlationId: null,
            occurredAt: new DateTimeImmutable,
            payload: $payload,
            attempt: 1,
        );
    }
}
