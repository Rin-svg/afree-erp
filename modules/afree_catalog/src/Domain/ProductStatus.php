<?php

declare(strict_types=1);

namespace Afree\Catalog\Domain;

enum ProductStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
