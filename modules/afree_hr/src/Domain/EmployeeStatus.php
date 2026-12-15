<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** État du dossier d'un employé. */
enum EmployeeStatus: string
{
    case Active = 'active';
    case Terminated = 'terminated';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
