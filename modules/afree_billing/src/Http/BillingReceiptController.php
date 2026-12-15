<?php

declare(strict_types=1);

namespace Afree\Billing\Http;

use Afree\Billing\Application\GetReceipt;
use Afree\Billing\Application\ListOrderReceipts;
use Afree\Billing\Application\ReceiveBillingOrder;
use Afree\Billing\Infrastructure\BillingReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class BillingReceiptController
{
    use MapsBillingErrors;

    public function indexForOrder(string $order, ListOrderReceipts $listReceipts): JsonResponse
    {
        $receipts = $this->mapErrors(static fn () => $listReceipts($order));

        return new JsonResponse([
            'data' => $receipts->map(static fn (BillingReceipt $receipt): array => $receipt->toApiArray())->all(),
        ]);
    }

    public function store(string $order, Request $request, ReceiveBillingOrder $receiveOrder): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(BillingRules::receipt());
        $receipt = $this->mapErrors(static fn (): BillingReceipt => $receiveOrder($order, $input));

        return new JsonResponse(['data' => $receipt->toApiArray(true)], 201);
    }

    public function show(string $receipt, GetReceipt $getReceipt): JsonResponse
    {
        $found = $this->mapErrors(static fn (): BillingReceipt => $getReceipt($receipt));

        return new JsonResponse(['data' => $found->toApiArray(true)]);
    }
}
