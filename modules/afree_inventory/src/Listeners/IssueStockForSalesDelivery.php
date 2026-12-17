<?php

declare(strict_types=1);

namespace Afree\Inventory\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Application\Reservations\ConsumeReservation;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Infrastructure\Warehouse;
use DomainException;
use UnexpectedValueException;

/**
 * Écoute sales.delivery_recorded.v1 : chaque ligne livrée sort du stock
 * (mouvement out, source sales.delivery). Si la ligne avait une réservation
 * confirmée, elle est consommée : la quantité livrée sort du réservé et la
 * réservation passe à l'état « Livré » (ou garde le reste pour une livraison
 * partielle). Sans réservation, la sortie se fait sur l'entrepôt par défaut.
 *
 * Idempotent : un message livré deux fois ne sort le stock qu'une fois.
 */
final class IssueStockForSalesDelivery implements EventListener
{
    public const string CONSUMER_NAME = 'inventory.issue_stock_for_sales_delivery';

    public const string SOURCE_TYPE = 'sales.delivery';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly ConsumeReservation $consumeReservation,
        private readonly RecordStockMovement $movements,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $deliveryId = $this->requiredString($event->payload, 'delivery_id');
            $orderId = $this->requiredString($event->payload, 'order_id');
            $lines = $event->payload['lines'] ?? null;

            if (! is_array($lines) || $lines === []) {
                throw new UnexpectedValueException("L'événement de livraison ne contient aucune ligne.");
            }

            /** @var list<array<string, mixed>> $ordered */
            $ordered = [];

            foreach ($lines as $line) {
                if (! is_array($line)) {
                    throw new UnexpectedValueException('Chaque ligne de livraison doit être un objet.');
                }

                $ordered[] = $line;
            }

            // Même ordre de verrouillage pour toutes les livraisons.
            usort($ordered, static fn (array $left, array $right): int => strcmp(
                (string) ($left['product_id'] ?? '').'|'.(string) ($left['order_line_id'] ?? ''),
                (string) ($right['product_id'] ?? '').'|'.(string) ($right['order_line_id'] ?? ''),
            ));

            foreach ($ordered as $line) {
                $productId = $this->requiredString($line, 'product_id');
                $quantity = $this->requiredString($line, 'quantity');
                $orderLineId = is_string($line['order_line_id'] ?? null) ? $line['order_line_id'] : '';

                $warehouseId = $this->consumeReservation->forDeliveryLine(
                    salesOrderId: $orderId,
                    salesOrderLineId: $orderLineId,
                    productId: $productId,
                    quantity: Quantity::fromDecimal($quantity),
                ) ?? $this->defaultWarehouse();

                $this->movements->handle(
                    $productId,
                    $warehouseId,
                    MovementType::Out,
                    $quantity,
                    self::SOURCE_TYPE,
                    $deliveryId,
                );
            }
        });
    }

    /** Entrepôt par défaut quand la ligne livrée n'avait pas de réservation. */
    private function defaultWarehouse(): string
    {
        $warehouse = Warehouse::query()
            ->orderByDesc('is_default')
            ->orderBy('created_at')
            ->first();

        if (! $warehouse instanceof Warehouse) {
            throw new DomainException('Aucun entrepôt actif pour enregistrer la sortie de stock.');
        }

        return (string) $warehouse->id;
    }

    /** @param array<string, mixed> $payload */
    private function requiredString(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;

        if (! is_string($value) || $value === '') {
            throw new UnexpectedValueException("Champ [{$key}] absent ou invalide dans l'événement de livraison.");
        }

        return $value;
    }
}
