<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Purchase\Application\Orders\ApprovePurchaseOrder;
use Afree\Purchase\Application\Orders\CreatePurchaseOrder;
use Afree\Purchase\Application\Receipts\RecordGoodsReceipt;
use Afree\Purchase\Contracts\Events\GoodsReceived;
use Afree\Purchase\Contracts\Events\PurchaseOrderApproved;
use Afree\Purchase\Contracts\Events\PurchaseOrderCreated;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PurchaseOrderWorkflowTest extends TestCase
{
    use PurchaseTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activatePurchase();
    }

    public function test_full_purchase_order_approval_and_receipt_workflow(): void
    {
        Event::fake([
            PurchaseOrderCreated::class,
            PurchaseOrderApproved::class,
            GoodsReceived::class,
        ]);

        $orgId = (string) Str::uuid();
        $supplierId = (string) Str::uuid();
        $creatorId = (string) Str::uuid();
        $approverId = (string) Str::uuid();
        $warehouseId = (string) Str::uuid();

        /** @var CreatePurchaseOrder $createOrder */
        $createOrder = $this->app->make(CreatePurchaseOrder::class);

        $order = $createOrder->handle(
            organizationId: $orgId,
            reference: 'PO-2026-001',
            supplierId: $supplierId,
            supplierName: 'Acme Supplies',
            currency: 'USD',
            lines: [
                [
                    'product_id' => (string) Str::uuid(),
                    'description' => 'Industrial Widgets',
                    'quantity_ordered' => 10,
                    'unit_price' => 25.50,
                ],
            ],
            expectedDeliveryOn: '2026-12-20',
            notes: 'Priority order',
            createdBy: $creatorId,
        );

        $this->assertSame(PurchaseOrderStatus::Draft, $order->status);
        $this->assertSame('255.00', (string) $order->total_amount);
        $this->assertCount(1, $order->lines);
        Event::assertDispatched(PurchaseOrderCreated::class);

        /** @var ApprovePurchaseOrder $approveOrder */
        $approveOrder = $this->app->make(ApprovePurchaseOrder::class);

        try {
            $approveOrder->handle(
                $orgId,
                (string) $order->id,
                $creatorId,
            );

            $this->fail('Expected DomainException when creator approves own order.');
        } catch (DomainException) {
            // Expected self-approval guard
        }

        $approvedOrder = $approveOrder->handle(
            $orgId,
            (string) $order->id,
            $approverId,
        );

        $this->assertSame(PurchaseOrderStatus::Approved, $approvedOrder->status);
        $this->assertSame($approverId, $approvedOrder->approved_by);
        Event::assertDispatched(PurchaseOrderApproved::class);

        $lineId = (string) $approvedOrder->lines->first()->id;

        /** @var RecordGoodsReceipt $recordReceipt */
        $recordReceipt = $this->app->make(RecordGoodsReceipt::class);

        $partialReceipt = $recordReceipt->handle(
            organizationId: $orgId,
            orderId: (string) $order->id,
            reference: 'GR-2026-001',
            receivedOn: '2026-12-16',
            receivedLines: [
                [
                    'order_line_id' => $lineId,
                    'quantity_received' => 4,
                ],
            ],
            warehouseId: $warehouseId,
            receivedBy: $approverId,
        );

        $this->assertNotSame('', $partialReceipt->id);
        $this->assertSame(
            PurchaseOrderStatus::PartiallyReceived,
            $approvedOrder->fresh()->status
        );

        $this->assertSame(
            '4.000',
            (string) $approvedOrder->fresh()->lines->first()->quantity_received
        );

        try {
            $recordReceipt->handle(
                organizationId: $orgId,
                orderId: (string) $order->id,
                reference: 'GR-2026-EXCESS',
                receivedOn: '2026-12-17',
                receivedLines: [
                    [
                        'order_line_id' => $lineId,
                        'quantity_received' => 7,
                    ],
                ],
                warehouseId: $warehouseId,
            );

            $this->fail('Expected DomainException when receipt exceeds ordered quantity.');
        } catch (DomainException) {
            // Expected over-receipt guard
        }

        $recordReceipt->handle(
            organizationId: $orgId,
            orderId: (string) $order->id,
            reference: 'GR-2026-002',
            receivedOn: '2026-12-18',
            receivedLines: [
                [
                    'order_line_id' => $lineId,
                    'quantity_received' => 6,
                ],
            ],
            warehouseId: $warehouseId,
        );

        $finalOrder = $approvedOrder->fresh(['lines']);

        $this->assertSame(PurchaseOrderStatus::Received, $finalOrder->status);

        $this->assertSame(
            '10.000',
            (string) $finalOrder->lines->first()->quantity_received
        );

        Event::assertDispatched(GoodsReceived::class);
    }

    public function test_invalid_transitions_and_missing_entities_are_rejected(): void
    {
        $orgId = (string) Str::uuid();
        $supplierId = (string) Str::uuid();
        $creatorId = (string) Str::uuid();
        $approverId = (string) Str::uuid();
        $warehouseId = (string) Str::uuid();

        /** @var CreatePurchaseOrder $createOrder */
        $createOrder = $this->app->make(CreatePurchaseOrder::class);

        /** @var RecordGoodsReceipt $recordReceipt */
        $recordReceipt = $this->app->make(RecordGoodsReceipt::class);

        $order = $createOrder->handle(
            organizationId: $orgId,
            reference: 'PO-2026-ERR',
            supplierId: $supplierId,
            supplierName: 'Acme Supplies',
            currency: 'USD',
            lines: [
                [
                    'product_id' => (string) Str::uuid(),
                    'description' => 'Item A',
                    'quantity_ordered' => 5,
                    'unit_price' => 10.00,
                ],
            ],
            createdBy: $creatorId,
        );

        $lineId = (string) $order->lines->first()->id;

        $this->expectException(DomainException::class);

        $recordReceipt->handle(
            organizationId: $orgId,
            orderId: (string) $order->id,
            reference: 'GR-DRAFT-FAIL',
            receivedOn: '2026-12-16',
            receivedLines: [
                [
                    'order_line_id' => $lineId,
                    'quantity_received' => 1,
                ],
            ],
            warehouseId: $warehouseId,
            receivedBy: $approverId,
        );
    }

    public function test_cannot_approve_already_approved_order(): void
    {
        $createOrder = $this->app->make(CreatePurchaseOrder::class);
        $approveOrder = $this->app->make(ApprovePurchaseOrder::class);

        $orgId = (string) Str::uuid();

        $order = $createOrder->handle(
            organizationId: $orgId,
            reference: 'PO-2026-DUP',
            supplierId: (string) Str::uuid(),
            supplierName: 'Acme Supplies',
            currency: 'USD',
            lines: [
                [
                    'product_id' => (string) Str::uuid(),
                    'description' => 'Item B',
                    'quantity_ordered' => 2,
                    'unit_price' => 15.00,
                ],
            ],
            createdBy: (string) Str::uuid(),
        );

        $approveOrder->handle(
            $orgId,
            (string) $order->id,
            (string) Str::uuid(),
        );

        $this->expectException(DomainException::class);

        $approveOrder->handle(
            $orgId,
            (string) $order->id,
            (string) Str::uuid(),
        );
    }
}
