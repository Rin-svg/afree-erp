<?php

declare(strict_types=1);

namespace Afree\Purchase\Domain;

/**
 * Lifecycle of a purchase order:
 * draft -> submitted -> approved or rejected;
 * approved -> received once every line is fully received -> closed;
 * draft, submitted or approved -> cancelled.
 */
enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Received = 'received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function canSubmit(): bool
    {
        return $this === self::Draft;
    }

    public function canDecide(): bool
    {
        return $this === self::Submitted;
    }

    public function canReceive(): bool
    {
        return $this === self::Approved;
    }

    public function canCancel(): bool
    {
        return $this === self::Draft || $this === self::Submitted || $this === self::Approved;
    }

    public function canClose(): bool
    {
        return $this === self::Received;
    }

    public function isClosed(): bool
    {
        return $this === self::Rejected || $this === self::Closed || $this === self::Cancelled;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
