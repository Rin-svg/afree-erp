<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

enum MovementType: string
{
    case In = 'in';
    case Out = 'out';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Adjustment = 'adjustment';
}
