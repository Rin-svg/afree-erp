<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/** Kind of commercial follow-up recorded on a lead or an opportunity. */
enum ActivityType: string
{
    case Call = 'call';
    case Email = 'email';
    case Meeting = 'meeting';
    case Task = 'task';
    case Note = 'note';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
