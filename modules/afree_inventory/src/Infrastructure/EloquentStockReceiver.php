<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Infrastructure\Models\StockTracking;
use DomainException;
use Illuminate\Database\ConnectionInterface;
use InvalidArgumentException;

/**
 * Implémentation Eloquent de StockReceiver.
 *
 * issue() et receive() passent par RecordStockMovement (moteur des mouvements, propriété de
 * l'issue #27). Chaque appel écrit un mouvement : la déduplication des réessais revient à
 * l'appelant (Idempotency pour les listeners, idempotence d'événement pour les autres).
 *
 * startTracking() / stopTracking() sont idempotents : une ligne inventory_stock_trackings par
 * produit et par organisation, arrêtée au lieu d'être supprimée.
 *
 * Dépend de la branche mouvements (#27) pour MovementType, RecordStockMovement et les tables
 * inventory_stock_levels / inventory_movements.
 */
final class EloquentStockReceiver implements StockReceiver
{
    private const string LEVELS_TABLE = 'inventory_stock_levels';

    public function __construct(
        private readonly RecordStockMovement $movements,
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function startTracking(string $productId): void
    {
        StockTracking::query()->updateOrCreate(
            ['product_id' => $productId],
            ['stopped_at' => null, 'stop_reason' => null],
        );
    }

    public function stopTracking(string $productId, string $reason): void
    {
        $tracking = StockTracking::query()->firstOrCreate(['product_id' => $productId]);

        if ($tracking->stopped_at !== null) {
            return;
        }

        $tracking->forceFill([
            'stopped_at' => now(),
            'stop_reason' => $reason,
        ])->save();
    }

    public function issue(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void
    {
        $this->assertValidLine($line);

        try {
            $this->movements->handle(
                $line->productId,
                $line->warehouseId,
                MovementType::Out,
                $line->quantity,
                $sourceType,
                $sourceId,
                $actorId,
            );
        } catch (DomainException $exception) {
            // Le moteur (#27) signale le manque de stock par ce message, pas encore par
            // InsufficientStock : on traduit ici pour respecter le contrat.
            if ($exception->getMessage() !== 'inventory.insufficient_stock') {
                throw $exception;
            }

            throw InsufficientStock::forLine($line, $this->availableQuantity($line));
        }
    }

    public function receive(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void
    {
        $this->assertValidLine($line);

        $this->movements->handle(
            $line->productId,
            $line->warehouseId,
            MovementType::In,
            $line->quantity,
            $sourceType,
            $sourceId,
            $actorId,
        );
    }

    private function assertValidLine(StockLine $line): void
    {
        if (! $line->isValid()) {
            throw new InvalidArgumentException('inventory.invalid_quantity');
        }
    }

    private function availableQuantity(StockLine $line): string
    {
        $row = $this->database->table(self::LEVELS_TABLE)
            ->where('organization_id', $this->organizations->require())
            ->where('product_id', $line->productId)
            ->where('warehouse_id', $line->warehouseId)
            ->first(['quantity_on_hand', 'quantity_reserved']);

        if ($row === null) {
            return '0.000';
        }

        return (new StockLevelSummary(
            productId: $line->productId,
            warehouseId: $line->warehouseId,
            quantityOnHand: (string) $row->quantity_on_hand,
            quantityReserved: (string) $row->quantity_reserved,
        ))->availableQuantity();
    }
}
