<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Présence d'un employé sur une journée. */
enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
