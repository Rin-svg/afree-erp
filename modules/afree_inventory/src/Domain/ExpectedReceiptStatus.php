<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

/** État d'une réception attendue. Seule « pending » compte dans le prévisionnel. */
enum ExpectedReceiptStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Cancelled = 'cancelled';
}
