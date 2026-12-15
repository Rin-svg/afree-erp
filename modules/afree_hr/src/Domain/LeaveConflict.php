<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** La demande est correcte mais entre en conflit avec l'état actuel. */
final class LeaveConflict extends \DomainException
{
    public static function overlap(): self
    {
        return new self('L\'employé a déjà un congé demandé ou validé sur cette période.');
    }

    public static function insufficientBalance(string $remaining): self
    {
        return new self("Solde insuffisant : il reste {$remaining} jour(s) pour ce type de congé.");
    }

    public static function notPending(string $status): self
    {
        return new self("La demande n'est plus en attente (statut : {$status}).");
    }

    public static function selfApproval(): self
    {
        return new self('On ne peut pas valider ou refuser sa propre demande de congé.');
    }
}
