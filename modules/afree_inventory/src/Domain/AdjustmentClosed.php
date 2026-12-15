<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

use DomainException;

/**
 * The adjustment has already been validated or cancelled.
 */
final class AdjustmentClosed extends DomainException
{
    public static function because(AdjustmentStatus $status): self
    {
        $state = $status === AdjustmentStatus::Validated ? 'déjà validé' : 'annulé';

        return new self("Cet inventaire est {$state} et ne peut plus être modifié.");
    }
}
