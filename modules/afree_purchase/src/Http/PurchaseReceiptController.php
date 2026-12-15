<?php

declare(strict_types=1);

namespace Afree\Purchase\Http;

use Afree\Purchase\Application\GetReceipt;
use Afree\Purchase\Application\ListOrderReceipts;
use Afree\Purchase\Application\ReceivePurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class PurchaseReceiptController
{
    use MapsPurchaseErrors;

    public function indexForOrder(string $order, ListOrderReceipts $listReceipts): JsonResponse
    {
        $receipts = $this->mapErrors(static fn () => $listReceipts($order));

        return new JsonResponse([
            'data' => $receipts->map(static fn (PurchaseReceipt $receipt): array => $receipt->toApiArray())->all(),
        ]);
    }

    public function store(string $order, Request $request, ReceivePurchaseOrder $receiveOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(PurchaseRules::receipt());
        $receipt = $this->mapErrors(static fn (): PurchaseReceipt => $receiveOrder($order, $input));

        return new JsonResponse(['data' => $receipt->toApiArray(true)], 201);
    }

    public function show(string $receipt, GetReceipt $getReceipt): JsonResponse
    {
        $found = $this->mapErrors(static fn (): PurchaseReceipt => $getReceipt($receipt));

        return new JsonResponse(['data' => $found->toApiArray(true)]);
    }
}
