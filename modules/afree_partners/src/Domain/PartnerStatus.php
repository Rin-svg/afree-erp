<?php

declare(strict_types=1);

namespace Afree\Partners\Domain;

/**
 * A partner is either active or archived. Archiving is the only way to retire
 * a partner: its rows are never deleted, so history keeps working.
 */
enum PartnerStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
