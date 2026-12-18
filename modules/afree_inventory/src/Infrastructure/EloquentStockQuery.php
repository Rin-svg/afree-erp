<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Services\StockQuery;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Implémentation SQL de StockQuery : lit uniquement les niveaux des entrepôts actifs.
 *
 * Les tables sont interrogées directement avec un filtre explicite sur l'organisation
 * courante : pas de modèle Eloquent, donc pas de scope automatique à oublier.
 */
final class EloquentStockQuery implements StockQuery
{
    private const string LEVELS_TABLE = 'inventory_stock_levels';

    private const string WAREHOUSES_TABLE = 'inventory_warehouses';

    private const array COLUMNS = [
        'l.product_id',
        'l.warehouse_id',
        'l.quantity_on_hand',
        'l.quantity_reserved',
        'w.code as warehouse_code',
        'w.name as warehouse_name',
    ];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function levelOf(string $productId, string $warehouseId): ?StockLevelSummary
    {
        $row = $this->activeLevels()
            ->where('l.product_id', $productId)
            ->where('l.warehouse_id', $warehouseId)
            ->first(self::COLUMNS);

        return $row === null ? null : self::summary($row);
    }

    /** @return list<StockLevelSummary> */
    public function levelsOf(string $productId): array
    {
        return $this->activeLevels()
            ->where('l.product_id', $productId)
            ->orderBy('w.code')
            ->orderBy('l.warehouse_id')
            ->get(self::COLUMNS)
            ->map(static fn (object $row): StockLevelSummary => self::summary($row))
            ->values()
            ->all();
    }

    public function availableQuantity(string $productId): string
    {
        $thousandths = 0;

        foreach ($this->levelsOf($productId) as $level) {
            // StockLevelSummary garantit trois décimales : "40.000" -> 40000.
            $thousandths += (int) str_replace('.', '', $level->availableQuantity());
        }

        return self::format($thousandths);
    }

    private function activeLevels(): Builder
    {
        $organizationId = $this->organizations->require();

        return $this->database->table(self::LEVELS_TABLE.' as l')
            ->join(self::WAREHOUSES_TABLE.' as w', 'w.id', '=', 'l.warehouse_id')
            ->where('l.organization_id', $organizationId)
            ->where('w.organization_id', $organizationId)
            ->whereNull('w.deleted_at');
    }

    /** Le DTO normalise les valeurs SQL ("40", "40.5") à la lecture. */
    private static function summary(object $row): StockLevelSummary
    {
        return new StockLevelSummary(
            productId: (string) $row->product_id,
            warehouseId: (string) $row->warehouse_id,
            quantityOnHand: (string) $row->quantity_on_hand,
            quantityReserved: (string) $row->quantity_reserved,
            warehouseCode: $row->warehouse_code === null ? null : (string) $row->warehouse_code,
            warehouseName: $row->warehouse_name === null ? null : (string) $row->warehouse_name,
        );
    }

    private static function format(int $thousandths): string
    {
        return intdiv($thousandths, 1000).'.'.str_pad((string) ($thousandths % 1000), 3, '0', STR_PAD_LEFT);
    }
}
