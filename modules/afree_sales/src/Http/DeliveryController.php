<?php

declare(strict_types=1);

namespace Afree\Sales\Http;

use Afree\Sales\Application\GetDelivery;
use Afree\Sales\Application\ListDeliveries;
use Afree\Sales\Application\RecordDelivery;
use Afree\Sales\Application\SalesRecords;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\DeliveryLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class DeliveryController
{
    use MapsSalesErrors;

    public function store(string $order, Request $request, RecordDelivery $recordDelivery): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(SalesRules::delivery());
        $delivery = $this->mapErrors(static fn (): Delivery => $recordDelivery($order, $input));

        return new JsonResponse(['data' => $delivery->toApiArray()], 201);
    }

    public function index(string $order, ListDeliveries $listDeliveries): JsonResponse
    {
        $deliveries = $this->mapErrors(static fn () => $listDeliveries($order));

        return new JsonResponse([
            'data' => $deliveries->map(static fn (Delivery $delivery): array => $delivery->toApiArray())->all(),
        ]);
    }

    public function show(string $delivery, GetDelivery $getDelivery, SalesRecords $records): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Delivery => $getDelivery($delivery));

        return new JsonResponse(['data' => [
            ...$found->toApiArray(),
            'lines' => $records->deliveryLines($found)->map(static fn (DeliveryLine $line): array => $line->toApiArray())->all(),
        ]]);
    }
}
