<?php

declare(strict_types=1);

namespace Afree\Sales\Domain;

/**
 * Lifecycle of a sales order:
 * draft -> validated -> partially_delivered -> delivered;
 * draft or validated -> cancelled.
 */
enum SalesOrderStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case PartiallyDelivered = 'partially_delivered';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function canValidate(): bool
    {
        return $this === self::Draft;
    }

    public function canDeliver(): bool
    {
        return $this === self::Validated || $this === self::PartiallyDelivered;
    }

    public function canCancel(): bool
    {
        return $this === self::Draft || $this === self::Validated;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
