<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Movements;

use Afree\Inventory\Application\Alerts\CheckStockLevel;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Infrastructure\Models\StockLevel;
use Afree\Inventory\Infrastructure\Models\StockMovement;
use Illuminate\Support\Facades\DB;

final class RecordStockMovement
{
    public function __construct(private readonly CheckStockLevel $checkStockLevel) {}

    /**
     * @param  string  $quantity  Quantité positive, chaîne décimale (ex. "5.000").
     *                            Le signe est déduit du type de mouvement.
     */
    public function handle(
        string $productId,
        string $warehouseId,
        MovementType $type,
        string $quantity,
        ?string $sourceType = null,
        ?string $sourceId = null,
        ?string $userId = null,
    ): StockMovement {
        if (! preg_match('/^\d+(\.\d{1,3})?$/', $quantity) || (float) $quantity <= 0) {
            throw new \InvalidArgumentException('inventory.invalid_quantity');
        }

        $outgoing = in_array($type, [MovementType::Out, MovementType::TransferOut], true);

        return DB::transaction(function () use ($productId, $warehouseId, $type, $quantity, $sourceType, $sourceId, $userId, $outgoing): StockMovement {
            $level = StockLevel::query()->firstOrCreate(
                ['product_id' => $productId, 'warehouse_id' => $warehouseId],
                ['quantity_on_hand' => 0, 'quantity_reserved' => 0],
            );

            // Mise à jour atomique : pas de float, pas de course entre deux requêtes.
            $query = StockLevel::query()->whereKey($level->getKey());
            if ($outgoing) {
                $updated = $query
                    ->whereRaw('quantity_on_hand - quantity_reserved >= CAST( ? AS DECIMAL(14,3))', [$quantity])
                    ->update(['quantity_on_hand' => DB::raw('quantity_on_hand - '.$quantity)]);
                if ($updated === 0) {
                    // À remplacer par Contracts\Exceptions\InsufficientStock (Megane).
                    throw new \DomainException('inventory.insufficient_stock');
                }
            } else {
                $query->update(['quantity_on_hand' => DB::raw('quantity_on_hand + '.$quantity)]);
            }

            $movement = StockMovement::query()->create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => $type->value,
                'quantity_delta' => $outgoing ? '-'.$quantity : $quantity,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'created_by' => $userId,
            ]);

            // Low stock alert (leandrafouda72): sent once when the available
            // quantity goes under the minimum of this product in this warehouse.
            ($this->checkStockLevel)($warehouseId, $productId);

            return $movement;
        });
    }
}
