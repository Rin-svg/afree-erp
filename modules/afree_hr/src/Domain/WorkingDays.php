<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

use DateTimeImmutable;

/**
 * Jours ouvrés : du lundi au vendredi. Les jours fériés ne sont pas encore
 * gérés (ils dépendent du pays de l'organisation).
 */
final class WorkingDays
{
    public static function between(string $from, string $to): int
    {
        $day = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        $count = 0;

        while ($day <= $end) {
            if ((int) $day->format('N') <= 5) {
                $count++;
            }
            $day = $day->modify('+1 day');
        }

        return $count;
    }
}
