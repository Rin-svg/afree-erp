<?php

declare(strict_types=1);

namespace Afree\Hr\Domain\Enums;

enum ContractStatus: string
{
    case Active = 'active';
    case Ended = 'ended';
}
