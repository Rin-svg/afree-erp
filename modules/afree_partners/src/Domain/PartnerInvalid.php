<?php

declare(strict_types=1);

namespace Afree\Partners\Domain;

/** The submitted partner data breaks a business rule. */
final class PartnerInvalid extends \DomainException
{
    public static function missingRole(): self
    {
        return new self('Un partenaire doit être client et/ou fournisseur.');
    }

    public static function emptyName(): self
    {
        return new self('Le nom du partenaire est obligatoire.');
    }

    public static function invalidHeader(): self
    {
        return new self('En-tête CSV invalide : la colonne « name » est obligatoire.');
    }

    public static function tooManyRows(int $maximum): self
    {
        return new self("Le fichier dépasse la limite de {$maximum} lignes.");
    }
}
