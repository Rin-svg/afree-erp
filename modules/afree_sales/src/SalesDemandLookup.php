<?php

declare(strict_types=1);

namespace Afree\Sales;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Sales\Contracts\SalesDemand;
use Illuminate\Database\ConnectionInterface;

/**
 * Somme, par produit, des quantités commandées qui ne sont pas encore
 * livrées, sur les commandes validées ou partiellement livrées.
 */
final class SalesDemandLookup implements SalesDemand
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function pendingByProduct(): array
    {
        $organizationId = $this->organizations->require();

        $rows = $this->database->table('afreesales_order_line as l')
            ->join('afreesales_order as o', 'o.id', '=', 'l.order_id')
            ->where('o.organization_id', $organizationId)
            ->where('l.organization_id', $organizationId)
            ->whereIn('o.status', ['validated', 'partially_delivered'])
            ->get(['l.product_id', 'l.quantity', 'l.delivered_quantity']);

        /** @var array<string, int> $pending */
        $pending = [];

        foreach ($rows as $row) {
            $productId = (string) $row->product_id;
            $remaining = self::thousandths((string) $row->quantity) - self::thousandths((string) $row->delivered_quantity);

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
