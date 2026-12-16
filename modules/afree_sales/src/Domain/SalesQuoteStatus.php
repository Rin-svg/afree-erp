<?php

declare(strict_types=1);

namespace Afree\Sales\Domain;

/**
 * Lifecycle of a sales quote:
 * draft -> sent -> accepted or rejected;
 * draft or sent -> cancelled.
 */
enum SalesQuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function canSend(): bool
    {
        return $this === self::Draft;
    }

    public function canDecide(): bool
    {
        return $this === self::Sent;
    }

    public function canConvert(): bool
    {
        return $this === self::Accepted;
    }

    public function canCancel(): bool
    {
        return $this === self::Draft || $this === self::Sent;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
