<?php

declare(strict_types=1);

namespace Afree\Purchase\Http;

use Afree\Purchase\Application\AddPurchaseOrderLine;
use Afree\Purchase\Application\ApprovePurchaseOrder;
use Afree\Purchase\Application\CancelPurchaseOrder;
use Afree\Purchase\Application\ClosePurchaseOrder;
use Afree\Purchase\Application\CreatePurchaseOrder;
use Afree\Purchase\Application\GetPurchaseOrder;
use Afree\Purchase\Application\ListPurchaseOrders;
use Afree\Purchase\Application\PurchaseRecords;
use Afree\Purchase\Application\RejectPurchaseOrder;
use Afree\Purchase\Application\RemovePurchaseOrderLine;
use Afree\Purchase\Application\SubmitPurchaseOrder;
use Afree\Purchase\Application\UpdatePurchaseOrder;
use Afree\Purchase\Application\UpdatePurchaseOrderLine;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Afree\Purchase\Infrastructure\PurchaseReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class PurchaseOrderController
{
    use MapsPurchaseErrors;

    public function index(Request $request, ListPurchaseOrders $listOrders): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => PurchaseRules::statusFilter(),
            'supplier_id' => ['sometimes', 'uuid'],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listOrders([
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'supplier_id' => is_string($input['supplier_id'] ?? null) ? $input['supplier_id'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        /** @var list<PurchaseOrder> $orders */
        $orders = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (PurchaseOrder $order): array => $order->toApiArray(), $orders),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreatePurchaseOrder $createOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::orderCreate());
        $order = $this->mapErrors(static fn (): PurchaseOrder => $createOrder($input));

        return new JsonResponse(['data' => $order->toApiArray()], 201);
    }

    public function show(string $order, GetPurchaseOrder $getOrder, PurchaseRecords $records): JsonResponse
    {
        $found = $this->mapErrors(static fn (): PurchaseOrder => $getOrder($order));

        return new JsonResponse(['data' => [
            ...$found->toApiArray(),
            'lines' => $records->lines($found)->map(static fn (PurchaseOrderLine $line): array => $line->toApiArray())->all(),
            'receipts' => $records->receipts($found)->map(static fn (PurchaseReceipt $receipt): array => $receipt->toApiArray())->all(),
        ]]);
    }

    public function update(string $order, Request $request, UpdatePurchaseOrder $updateOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::orderUpdate());
        $updated = $this->mapErrors(static fn (): PurchaseOrder => $updateOrder($order, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function submit(string $order, SubmitPurchaseOrder $submitOrder): JsonResponse
    {
        $submitted = $this->mapErrors(static fn (): PurchaseOrder => $submitOrder($order));

        return new JsonResponse(['data' => $submitted->toApiArray()]);
    }

    public function approve(string $order, ApprovePurchaseOrder $approveOrder): JsonResponse
    {
        $approved = $this->mapErrors(static fn (): PurchaseOrder => $approveOrder($order));

        return new JsonResponse(['data' => $approved->toApiArray()]);
    }

    public function reject(string $order, Request $request, RejectPurchaseOrder $rejectOrder): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $rejected = $this->mapErrors(static fn (): PurchaseOrder => $rejectOrder($order, $input['reason']));

        return new JsonResponse(['data' => $rejected->toApiArray()]);
    }

    public function cancel(string $order, Request $request, CancelPurchaseOrder $cancelOrder): JsonResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $cancelled = $this->mapErrors(static fn (): PurchaseOrder => $cancelOrder($order, $input['reason'] ?? null));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }

    public function close(string $order, ClosePurchaseOrder $closeOrder): JsonResponse
    {
        $closed = $this->mapErrors(static fn (): PurchaseOrder => $closeOrder($order));

        return new JsonResponse(['data' => $closed->toApiArray()]);
    }

    public function storeLine(string $order, Request $request, AddPurchaseOrderLine $addLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::lineCreate());
        $line = $this->mapErrors(static fn (): PurchaseOrderLine => $addLine($order, $input));

        return new JsonResponse(['data' => $line->toApiArray()], 201);
    }

    public function updateLine(string $order, string $line, Request $request, UpdatePurchaseOrderLine $updateLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::lineUpdate());
        $updated = $this->mapErrors(static fn (): PurchaseOrderLine => $updateLine($order, $line, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroyLine(string $order, string $line, RemovePurchaseOrderLine $removeLine): Response
    {
        $this->mapErrors(static function () use ($removeLine, $order, $line): bool {
            $removeLine($order, $line);

            return true;
        });

        return response()->noContent();
    }
}
