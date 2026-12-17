<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Situation familiale d'un employé. */
enum MaritalStatus: string
{
    case Single = 'single';
    case Married = 'married';
    case Partnered = 'partnered';
    case Divorced = 'divorced';
    case Widowed = 'widowed';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
