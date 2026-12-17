<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Genre d'une personne (employé ou enfant). */
enum Gender: string
{
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
