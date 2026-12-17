<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/** The submitted CRM data breaks a business rule. */
final class CrmInvalid extends \DomainException
{
    public static function emptyName(): self
    {
        return new self('Le nom du prospect est obligatoire.');
    }

    public static function emptyTitle(): self
    {
        return new self("Le titre de l'opportunité est obligatoire.");
    }

    public static function emptySubject(): self
    {
        return new self("L'objet de l'activité est obligatoire.");
    }

    public static function unknownPartner(string $partnerId): self
    {
        return new self("Le partenaire {$partnerId} n'existe pas dans votre organisation.");
    }

    public static function archivedPartner(string $partnerId): self
    {
        return new self("Le partenaire {$partnerId} est archivé : il ne peut pas être rattaché à une affaire.");
    }

    public static function partnerIsNotCustomer(string $partnerId): self
    {
        return new self("Le partenaire {$partnerId} n'est pas un client.");
    }

    public static function missingOrigin(): self
    {
        return new self('Une opportunité doit être rattachée à un prospect ou à un client.');
    }

    public static function leadNotOpen(string $leadId): self
    {
        return new self("Le prospect {$leadId} est clos : aucune nouvelle opportunité ne peut lui être rattachée.");
    }

    public static function closedStage(string $stage): self
    {
        return new self("L'étape « {$stage} » ferme l'opportunité : utilisez les actions « gagner » ou « perdre ».");
    }

    public static function wonWithoutCustomer(): self
    {
        return new self('Une opportunité gagnée doit être rattachée à un client.');
    }

    public static function lostWithoutReason(): self
    {
        return new self('La raison de la perte est obligatoire.');
    }

    public static function disqualifiedWithoutReason(): self
    {
        return new self('La raison de la disqualification est obligatoire.');
    }

    public static function invalidProbability(): self
    {
        return new self('La probabilité doit être comprise entre 0 et 100.');
    }

    public static function invalidAmount(string $reason): self
    {
        return new self("Montant invalide : {$reason}");
    }

    public static function foreignCurrency(string $currency, string $default): self
    {
        return new self("Devise {$currency} refusée : le CRM travaille dans une seule devise ({$default}), le multi-devises est hors du périmètre du MVP.");
    }

    public static function unknownUser(string $userId): self
    {
        return new self("L'utilisateur {$userId} n'est pas un utilisateur actif de votre organisation.");
    }

    public static function activityTarget(): self
    {
        return new self('Une activité suit exactement un prospect ou une opportunité.');
    }
}
