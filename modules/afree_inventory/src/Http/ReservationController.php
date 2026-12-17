<?php

declare(strict_types=1);

namespace Afree\Inventory\Http;

use Afree\Inventory\Application\Reservations\ReleaseReservation;
use Afree\Inventory\Application\Reservations\RequestReservation;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Infrastructure\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Contrôleur mince : validation et réponse HTTP, les règles sont dans les cas d'usage. */
final class ReservationController
{
    public function index(Request $request): JsonResponse
    {
        /** @var array<string, mixed> $filters */
        $filters = $request->validate([
            'sales_order_id' => ['sometimes', 'uuid'],
            'status' => ['sometimes', 'string', 'in:confirmed,refused,released,delivered'],
        ]);

        $query = Reservation::query()->orderByDesc('created_at');

        if (isset($filters['sales_order_id'])) {
            $query->where('sales_order_id', (string) $filters['sales_order_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        return new JsonResponse([
            'data' => $query->limit(100)->get()
                ->map(static fn (Reservation $reservation): array => $reservation->toApiArray())
                ->all(),
        ]);
    }

    public function store(Request $request, RequestReservation $requestReservation): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'sales_order_id' => ['required', 'uuid'],
            'sales_order_line_id' => ['sometimes', 'nullable', 'uuid'],
            'product_id' => ['required', 'uuid'],
            'warehouse_id' => ['required', 'uuid'],
            'quantity' => ['required', 'string', 'regex:/^\d{1,11}(\.\d{1,3})?$/'],
        ], [
            'quantity.regex' => 'La quantité doit être un nombre décimal avec trois décimales au maximum.',
        ]);

        $reservation = $requestReservation(
            salesOrderId: (string) $input['sales_order_id'],
            salesOrderLineId: isset($input['sales_order_line_id']) ? (string) $input['sales_order_line_id'] : null,
            productId: (string) $input['product_id'],
            warehouseId: (string) $input['warehouse_id'],
            quantity: Quantity::fromDecimal((string) $input['quantity']),
        );

        return new JsonResponse(['data' => $reservation->toApiArray()], 201);
    }

    public function release(string $reservation, ReleaseReservation $releaseReservation): JsonResponse
    {
        return new JsonResponse(['data' => $releaseReservation($reservation)->toApiArray()]);
    }
}
