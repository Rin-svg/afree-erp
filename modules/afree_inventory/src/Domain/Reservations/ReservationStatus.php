<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain\Reservations;

/** États possibles d'une réservation de stock. */
enum ReservationStatus: string
{
    case Confirmed = 'confirmed';
    case Refused = 'refused';
    case Released = 'released';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Réservé',
            self::Refused => 'Refusé',
            self::Released => 'Libéré',
            self::Delivered => 'Livré',
        };
    }

    public function cssClass(): string
    {
        return match ($this) {
            self::Confirmed => 'is-confirmed',
            self::Refused => 'is-refused',
            self::Released => 'is-released',
            self::Delivered => 'is-delivered',
        };
    }
}
