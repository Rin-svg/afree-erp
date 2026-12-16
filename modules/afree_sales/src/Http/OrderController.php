<?php

declare(strict_types=1);

namespace Afree\Sales\Http;

use Afree\Sales\Application\AddOrderLine;
use Afree\Sales\Application\CancelOrder;
use Afree\Sales\Application\CreateOrder;
use Afree\Sales\Application\GetOrder;
use Afree\Sales\Application\ListOrders;
use Afree\Sales\Application\RemoveOrderLine;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Application\UpdateOrder;
use Afree\Sales\Application\UpdateOrderLine;
use Afree\Sales\Application\ValidateOrder;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class OrderController
{
    use MapsSalesErrors;

    public function index(Request $request, ListOrders $listOrders): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => SalesRules::orderStatusFilter(),
            'customer_id' => ['sometimes', 'uuid'],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listOrders([
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'customer_id' => is_string($input['customer_id'] ?? null) ? $input['customer_id'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        /** @var list<SalesOrder> $orders */
        $orders = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (SalesOrder $order): array => $order->toApiArray(), $orders),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreateOrder $createOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::orderCreate());
        $order = $this->mapErrors(static fn (): SalesOrder => $createOrder($input));

        return new JsonResponse(['data' => $order->toApiArray()], 201);
    }

    public function show(string $order, GetOrder $getOrder, SalesRecords $records): JsonResponse
    {
        $found = $this->mapErrors(static fn (): SalesOrder => $getOrder($order));

        return new JsonResponse(['data' => [
            ...$found->toApiArray(),
            'lines' => $records->orderLines($found)->map(static fn (SalesOrderLine $line): array => $line->toApiArray())->all(),
            'deliveries' => $records->deliveries($found)->map(static fn (Delivery $delivery): array => $delivery->toApiArray())->all(),
        ]]);
    }

    public function update(string $order, Request $request, UpdateOrder $updateOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::orderUpdate());
        $updated = $this->mapErrors(static fn (): SalesOrder => $updateOrder($order, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function storeLine(string $order, Request $request, AddOrderLine $addLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineCreate());
        $line = $this->mapErrors(static fn (): SalesOrderLine => $addLine($order, $input));

        return new JsonResponse(['data' => $line->toApiArray()], 201);
    }

    public function updateLine(string $order, string $line, Request $request, UpdateOrderLine $updateLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::lineUpdate());
        $updated = $this->mapErrors(static fn (): SalesOrderLine => $updateLine($order, $line, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroyLine(string $order, string $line, RemoveOrderLine $removeLine): Response
    {
        $this->mapErrors(static function () use ($removeLine, $order, $line): bool {
            $removeLine($order, $line);

            return true;
        });

        return response()->noContent();
    }

    public function validateOrder(string $order, ValidateOrder $validateOrder): JsonResponse
    {
        $validated = $this->mapErrors(static fn (): SalesOrder => $validateOrder($order));

        return new JsonResponse(['data' => $validated->toApiArray()]);
    }

    public function cancel(string $order, Request $request, CancelOrder $cancelOrder): JsonResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $cancelled = $this->mapErrors(static fn (): SalesOrder => $cancelOrder($order, $input['reason'] ?? null));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }
}
