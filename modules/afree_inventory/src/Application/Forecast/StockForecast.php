<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Forecast;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Purchase\Contracts\Services\PurchaseSupplyQuery;
use Afree\Sales\Contracts\SalesDemand;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;

/**
 * Stock prévisionnel : pour chaque produit, le stock disponible (physique
 * moins réservé), la quantité commandée par les clients (sales), la quantité
 * achetée restant à recevoir (purchase), le seuil de stock et le disponible
 * prévisionnel = disponible + achetée - commandée.
 *
 * La demande client et l'approvisionnement sont lus à travers les contrats
 * publics de sales et purchase ; s'ils ne sont pas là, ils valent zéro.
 * Tous les calculs se font en millièmes entiers : aucun flottant.
 */
final class StockForecast
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
        private readonly Container $container,
    ) {}

    /**
     * @return list<array{
     *     product_id: string,
     *     quantity_on_hand: string,
     *     quantity_reserved: string,
     *     quantity_available: string,
     *     quantity_ordered: string,
     *     quantity_purchased: string,
     *     threshold: string|null,
     *     forecast_available: string,
     *     below_threshold: bool
     * }>
     */
    public function all(): array
    {
        $organizationId = $this->organizations->require();

        $levels = $this->database->table('inventory_stock_levels as l')
            ->join('inventory_warehouses as w', 'w.id', '=', 'l.warehouse_id')
            ->where('l.organization_id', $organizationId)
            ->where('w.organization_id', $organizationId)
            ->whereNull('w.deleted_at')
            ->get(['l.product_id', 'l.quantity_on_hand', 'l.quantity_reserved']);

        $thresholds = $this->database->table('inventory_stock_thresholds as t')
            ->join('inventory_warehouses as w', 'w.id', '=', 't.warehouse_id')
            ->where('t.organization_id', $organizationId)
            ->where('w.organization_id', $organizationId)
            ->whereNull('w.deleted_at')
            ->get(['t.product_id', 't.minimum_quantity']);

        /** @var array<string, int> $onHand */
        $onHand = [];
        /** @var array<string, int> $reserved */
        $reserved = [];
        /** @var array<string, int> $minimum */
        $minimum = [];

        foreach ($levels as $level) {
            $productId = (string) $level->product_id;
            $onHand[$productId] = ($onHand[$productId] ?? 0) + self::thousandths((string) $level->quantity_on_hand);
            $reserved[$productId] = ($reserved[$productId] ?? 0) + self::thousandths((string) $level->quantity_reserved);
        }

        foreach ($thresholds as $threshold) {
            $productId = (string) $threshold->product_id;
            $minimum[$productId] = ($minimum[$productId] ?? 0) + self::thousandths((string) $threshold->minimum_quantity);
        }

        $ordered = $this->demand();
        $purchased = $this->supply();

        $products = array_unique(array_merge(
            array_keys($onHand),
            array_keys($minimum),
            array_keys($ordered),
            array_keys($purchased),
        ));

        sort($products);

        $rows = [];

        foreach ($products as $productId) {
            $product = (string) $productId;
            $available = max(0, ($onHand[$product] ?? 0) - ($reserved[$product] ?? 0));
            $orderedNow = $ordered[$product] ?? 0;
            $purchasedNow = $purchased[$product] ?? 0;
            $forecast = $available + $purchasedNow - $orderedNow;
            $threshold = $minimum[$product] ?? null;

            $rows[] = [
                'product_id' => $product,
                'quantity_on_hand' => self::format($onHand[$product] ?? 0),
                'quantity_reserved' => self::format($reserved[$product] ?? 0),
                'quantity_available' => self::format($available),
                'quantity_ordered' => self::format($orderedNow),
                'quantity_purchased' => self::format($purchasedNow),
                'threshold' => $threshold === null ? null : self::format($threshold),
                'forecast_available' => self::format($forecast),
                'below_threshold' => $threshold !== null && $available < $threshold,
            ];
        }

        return $rows;
    }

    /** @return array<string, int> product_id => millièmes commandés */
    private function demand(): array
    {
        if (! $this->container->bound(SalesDemand::class)) {
            return [];
        }

        return self::toThousandths($this->container->make(SalesDemand::class)->pendingByProduct());
    }

    /** @return array<string, int> product_id => millièmes achetés */
    private function supply(): array
    {
        if (! $this->container->bound(PurchaseSupplyQuery::class)) {
            return [];
        }

        return self::toThousandths($this->container->make(PurchaseSupplyQuery::class)->pendingByProduct());
    }

    /** @param array<string, string> $quantities */
    private static function toThousandths(array $quantities): array
    {
        $result = [];

        foreach ($quantities as $productId => $quantity) {
            $result[(string) $productId] = self::thousandths($quantity);
        }

        return $result;
    }

    private static function thousandths(string $decimal): int
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $decimal, $matches) !== 1) {
            return 0;
        }

        $fraction = str_pad($matches[3] ?? '', 3, '0');
        $value = ((int) $matches[2]) * 1000 + (int) $fraction;

        return $matches[1] === '-' ? -$value : $value;
    }

    private static function format(int $thousandths): string
    {
        $absolute = abs($thousandths);
        $sign = $thousandths < 0 ? '-' : '';

        return $sign.intdiv($absolute, 1000).'.'.str_pad((string) ($absolute % 1000), 3, '0', STR_PAD_LEFT);
    }
}
