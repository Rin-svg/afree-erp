<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Une demande de congé mal formée (dates, période vide...). */
final class LeaveRequestInvalid extends \DomainException
{
    public static function endBeforeStart(): self
    {
        return new self('La date de fin doit être après la date de début.');
    }

    public static function acrossYears(): self
    {
        return new self('Un congé ne peut pas couvrir deux années : faites deux demandes.');
    }

    public static function noWorkingDay(): self
    {
        return new self('La période choisie ne contient aucun jour ouvré.');
    }

    public static function beforeHire(): self
    {
        return new self('Le congé commence avant la date d\'embauche.');
    }
}
