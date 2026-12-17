<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

use DomainException;

/** Une réception déjà reçue ou annulée ne peut plus changer. */
final class ExpectedReceiptClosed extends DomainException
{
    public static function because(ExpectedReceiptStatus $status): self
    {
        return new self("Cette réception est déjà {$status->value}.");
    }
}
