<?php

declare(strict_types=1);

namespace Afree\Inventory\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Inventory\Application\Reservations\RequestReservation;
use Afree\Inventory\Domain\Reservations\Quantity;
use UnexpectedValueException;

/**
 * Écoute la demande de réservation de sales et réserve chaque ligne.
 *
 * Format attendu du payload (sales.stock_reservation_requested.v1) :
 * {
 *   "sales_order_id": "uuid",
 *   "lines": [
 *     {"sales_order_line_id": "uuid", "product_id": "uuid",
 *      "warehouse_id": "uuid", "quantity": "2.000"}
 *   ]
 * }
 *
 * Idempotent : un message livré deux fois n'écrit qu'une réservation.
 */
final class ReserveStockForSalesOrder implements EventListener
{
    public const string CONSUMER_NAME = 'inventory.reserve_stock_for_sales_order';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly RequestReservation $requestReservation,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $salesOrderId = $this->requiredString($event->payload, 'sales_order_id');
            $lines = $event->payload['lines'] ?? null;

            if (! is_array($lines) || $lines === []) {
                throw new UnexpectedValueException('La demande de réservation ne contient aucune ligne.');
            }

            /** @var list<array<string, mixed>> $ordered */
            $ordered = [];

            foreach ($lines as $line) {
                if (! is_array($line)) {
                    throw new UnexpectedValueException('Chaque ligne de la demande doit être un objet.');
                }

                $ordered[] = $line;
            }

            // Toujours verrouiller dans le même ordre (entrepôt puis produit) :
            // deux commandes qui demandent les mêmes articles ne peuvent pas
            // se bloquer mutuellement.
            usort($ordered, static fn (array $left, array $right): int => strcmp(
                (string) ($left['warehouse_id'] ?? '').'|'.(string) ($left['product_id'] ?? ''),
                (string) ($right['warehouse_id'] ?? '').'|'.(string) ($right['product_id'] ?? ''),
            ));

            foreach ($ordered as $line) {
                ($this->requestReservation)(
                    salesOrderId: $salesOrderId,
                    salesOrderLineId: $this->optionalString($line, 'sales_order_line_id'),
                    productId: $this->requiredString($line, 'product_id'),
                    warehouseId: $this->requiredString($line, 'warehouse_id'),
                    quantity: Quantity::fromDecimal($this->requiredString($line, 'quantity')),
                );
            }
        });
    }

    /** @param array<string, mixed> $payload */
    private function requiredString(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value) || $value === '') {
            throw new UnexpectedValueException("Champ [{$key}] absent ou invalide dans la demande de réservation.");
        }

        return $value;
    }

    /** @param array<string, mixed> $payload */
    private function optionalString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
