<?php

declare(strict_types=1);

namespace Afree\Purchase\Http;

use Afree\Purchase\Application\Orders\ApprovePurchaseOrder;
use Afree\Purchase\Application\Orders\CancelPurchaseOrder;
use Afree\Purchase\Application\Orders\CreatePurchaseOrder;
use Afree\Purchase\Application\Receipts\RecordGoodsReceipt;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PurchaseOrderController
{
    use MapsPurchaseErrors;

    public function index(Request $request): JsonResponse
    {
        $orgId = (string) $request->user()->organization_id;

        $orders = PurchaseOrder::query()
            ->with('lines')
            ->where('organization_id', $orgId)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $orders]);
    }

    public function show(Request $request, string $order): JsonResponse
    {
        $orgId = (string) $request->user()->organization_id;

        $record = PurchaseOrder::query()
            ->with(['lines', 'receipts.lines'])
            ->where('organization_id', $orgId)
            ->findOrFail($order);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request, CreatePurchaseOrder $useCase): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'supplier_id' => ['required', 'uuid'],
            'supplier_name' => ['required', 'string', 'max:200'],
            'currency' => ['required', 'string', 'size:3'],
            'expected_delivery_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['nullable', 'uuid'],
            'lines.*.description' => ['required', 'string', 'max:500'],
            'lines.*.quantity_ordered' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'gte:0'],
        ]);

        $order = $this->mapErrors(fn () => $useCase->handle(
            organizationId: (string) $request->user()->organization_id,
            reference: $validated['reference'],
            supplierId: $validated['supplier_id'],
            supplierName: $validated['supplier_name'],
            currency: $validated['currency'],
            lines: $validated['lines'],
            expectedDeliveryOn: $validated['expected_delivery_on'] ?? null,
            notes: $validated['notes'] ?? null,
            createdBy: (string) $request->user()->id,
        ));

        return response()->json(['data' => $order], 201);
    }

    public function approve(
        Request $request,
        string $order,
        ApprovePurchaseOrder $useCase
    ): JsonResponse {
        $updated = $this->mapErrors(
            fn () => $useCase->handle(
                organizationId: (string) $request->user()->organization_id,
                orderId: $order,
                approvedBy: (string) $request->user()->id,
            )
        );

        return response()->json(['data' => $updated]);
    }

    public function cancel(
        Request $request,
        string $order,
        CancelPurchaseOrder $useCase
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->mapErrors(
            fn () => $useCase->handle(
                organizationId: (string) $request->user()->organization_id,
                orderId: $order,
                reason: $validated['reason'] ?? null,
            )
        );

        return response()->json(['data' => $updated]);
    }

    public function receive(
        Request $request,
        string $order,
        RecordGoodsReceipt $useCase
    ): JsonResponse {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
            'received_on' => ['required', 'date'],
            'warehouse_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.order_line_id' => ['required', 'uuid'],
            'lines.*.quantity_received' => ['required', 'numeric', 'gt:0'],
        ]);

        $receipt = $this->mapErrors(fn () => $useCase->handle(
            organizationId: (string) $request->user()->organization_id,
            orderId: $order,
            reference: $validated['reference'],
            receivedOn: $validated['received_on'],
            receivedLines: $validated['lines'],
            warehouseId: $validated['warehouse_id'] ?? '',
            receivedBy: (string) $request->user()->id,
            notes: $validated['notes'] ?? null,
        ));

        return response()->json(['data' => $receipt], 201);
    }
}
