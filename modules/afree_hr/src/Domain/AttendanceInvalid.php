<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

final class AttendanceInvalid extends \DomainException
{
    public static function futureDate(): self
    {
        return new self('On ne peut pas saisir une présence pour une date future.');
    }

    public static function outsideContract(): self
    {
        return new self('La date est en dehors de la période d\'emploi de l\'employé.');
    }

    public static function checkOutBeforeCheckIn(): self
    {
        return new self('L\'heure de départ doit être après l\'heure d\'arrivée.');
    }

    public static function hoursForAbsence(): self
    {
        return new self('Une absence ne peut pas avoir d\'heures d\'arrivée ou de départ.');
    }
}
