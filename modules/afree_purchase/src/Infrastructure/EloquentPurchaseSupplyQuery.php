<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Purchase\Contracts\Services\PurchaseSupplyQuery;
use Illuminate\Database\ConnectionInterface;

/**
 * Somme, par produit, des quantités commandées qui ne sont pas encore
 * reçues, sur les commandes fournisseurs approuvées ou partiellement reçues.
 */
final class EloquentPurchaseSupplyQuery implements PurchaseSupplyQuery
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function pendingByProduct(): array
    {
        $organizationId = $this->organizations->require();

        $rows = $this->database->table('afreepurchase_order_lines as l')
            ->join('afreepurchase_orders as o', 'o.id', '=', 'l.order_id')
            ->where('o.organization_id', $organizationId)
            ->where('l.organization_id', $organizationId)
            ->whereIn('o.status', ['approved', 'partially_received'])
            ->whereNotNull('l.product_id')
            ->get(['l.product_id', 'l.quantity_ordered', 'l.quantity_received']);

        /** @var array<string, int> $pending */
        $pending = [];

        foreach ($rows as $row) {
            $productId = (string) $row->product_id;
            $remaining = self::thousandths((string) $row->quantity_ordered) - self::thousandths((string) $row->quantity_received);

            if ($remaining > 0) {
                $pending[$productId] = ($pending[$productId] ?? 0) + $remaining;
            }
        }

        $result = [];

        foreach ($pending as $productId => $total) {
            $result[$productId] = self::format($total);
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
        return intdiv($thousandths, 1000).'.'.str_pad((string) ($thousandths % 1000), 3, '0', STR_PAD_LEFT);
    }
}
