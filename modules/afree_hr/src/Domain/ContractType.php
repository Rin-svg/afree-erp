<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Type de contrat de travail. */
enum ContractType: string
{
    case Cdi = 'cdi';
    case Cdd = 'cdd';
    case Internship = 'stage';
    case Interim = 'interim';
    case Freelance = 'freelance';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
