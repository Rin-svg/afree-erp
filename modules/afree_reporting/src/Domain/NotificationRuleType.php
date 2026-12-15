<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

enum NotificationRuleType: string
{
    /** Déclenchée par inventory.stock_level_low.v1. Le seuil est optionnel. */
    case StockBelowThreshold = 'stock_below_threshold';

    /** Déclenchée par billing.invoice_overdue.v1. */
    case InvoiceOverdue = 'invoice_overdue';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::StockBelowThreshold => 'Stock sous le seuil',
            self::InvoiceOverdue => 'Facture en retard',
        };
    }
}
