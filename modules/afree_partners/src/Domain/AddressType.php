<?php

declare(strict_types=1);

namespace Afree\Partners\Domain;

enum AddressType: string
{
    case Billing = 'billing';
    case Delivery = 'delivery';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
