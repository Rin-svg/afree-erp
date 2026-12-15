<?php

declare(strict_types=1);

namespace Afree\Catalog\Domain;

enum ProductType: string
{
    case Storable = 'storable';
    case Consumable = 'consumable';
    case Service = 'service';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
