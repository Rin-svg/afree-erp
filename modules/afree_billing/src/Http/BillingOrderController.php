<?php

declare(strict_types=1);

namespace Afree\Billing\Http;

use Afree\Billing\Application\AddBillingOrderLine;
use Afree\Billing\Application\ApproveBillingOrder;
use Afree\Billing\Application\BillingRecords;
use Afree\Billing\Application\CancelBillingOrder;
use Afree\Billing\Application\CloseBillingOrder;
use Afree\Billing\Application\CreateBillingOrder;
use Afree\Billing\Application\GetBillingOrder;
use Afree\Billing\Application\ListBillingOrders;
use Afree\Billing\Application\RejectBillingOrder;
use Afree\Billing\Application\RemoveBillingOrderLine;
use Afree\Billing\Application\SubmitBillingOrder;
use Afree\Billing\Application\UpdateBillingOrder;
use Afree\Billing\Application\UpdateBillingOrderLine;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Billing\Infrastructure\BillingReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class BillingOrderController
{
    use MapsBillingErrors;

    public function index(Request $request, ListBillingOrders $listOrders): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => BillingRules::statusFilter(),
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

        /** @var list<BillingOrder> $orders */
        $orders = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (BillingOrder $order): array => $order->toApiArray(), $orders),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreateBillingOrder $createOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::orderCreate());
        $order = $this->mapErrors(static fn (): BillingOrder => $createOrder($input));

        return new JsonResponse(['data' => $order->toApiArray()], 201);
    }

    public function show(string $order, GetBillingOrder $getOrder, BillingRecords $records): JsonResponse
    {
        $found = $this->mapErrors(static fn (): BillingOrder => $getOrder($order));

        return new JsonResponse(['data' => [
            ...$found->toApiArray(),
            'lines' => $records->lines($found)->map(static fn (BillingOrderLine $line): array => $line->toApiArray())->all(),
            'receipts' => $records->receipts($found)->map(static fn (BillingReceipt $receipt): array => $receipt->toApiArray())->all(),
        ]]);
    }

    public function update(string $order, Request $request, UpdateBillingOrder $updateOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::orderUpdate());
        $updated = $this->mapErrors(static fn (): BillingOrder => $updateOrder($order, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function submit(string $order, SubmitBillingOrder $submitOrder): JsonResponse
    {
        $submitted = $this->mapErrors(static fn (): BillingOrder => $submitOrder($order));

        return new JsonResponse(['data' => $submitted->toApiArray()]);
    }

    public function approve(string $order, ApproveBillingOrder $approveOrder): JsonResponse
    {
        $approved = $this->mapErrors(static fn (): BillingOrder => $approveOrder($order));

        return new JsonResponse(['data' => $approved->toApiArray()]);
    }

    public function reject(string $order, Request $request, RejectBillingOrder $rejectOrder): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $rejected = $this->mapErrors(static fn (): BillingOrder => $rejectOrder($order, $input['reason']));

        return new JsonResponse(['data' => $rejected->toApiArray()]);
    }

    public function cancel(string $order, Request $request, CancelBillingOrder $cancelOrder): JsonResponse
    {
        /** @var array{reason?: string|null} $input */
        $input = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $cancelled = $this->mapErrors(static fn (): BillingOrder => $cancelOrder($order, $input['reason'] ?? null));

        return new JsonResponse(['data' => $cancelled->toApiArray()]);
    }

    public function close(string $order, CloseBillingOrder $closeOrder): JsonResponse
    {
        $closed = $this->mapErrors(static fn (): BillingOrder => $closeOrder($order));

        return new JsonResponse(['data' => $closed->toApiArray()]);
    }

    public function storeLine(string $order, Request $request, AddBillingOrderLine $addLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::lineCreate());
        $line = $this->mapErrors(static fn (): BillingOrderLine => $addLine($order, $input));

        return new JsonResponse(['data' => $line->toApiArray()], 201);
    }

    public function updateLine(string $order, string $line, Request $request, UpdateBillingOrderLine $updateLine): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::lineUpdate());
        $updated = $this->mapErrors(static fn (): BillingOrderLine => $updateLine($order, $line, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroyLine(string $order, string $line, RemoveBillingOrderLine $removeLine): Response
    {
        $this->mapErrors(static function () use ($removeLine, $order, $line): bool {
            $removeLine($order, $line);

            return true;
        });

        return response()->noContent();
    }
}
