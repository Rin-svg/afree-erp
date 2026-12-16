<?php

declare(strict_types=1);

namespace Afree\Hr\Domain\Enums;

enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Pending => in_array($target, [self::Approved, self::Rejected, self::Cancelled], true),
            self::Approved => $target === self::Cancelled,
            self::Rejected, self::Cancelled => false,
        };
    }
}
