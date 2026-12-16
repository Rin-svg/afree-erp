<?php

declare(strict_types=1);

namespace Afree\Hr\Domain\Enums;

enum ContractType: string
{
    case Cdi = 'cdi';
    case Cdd = 'cdd';
    case Internship = 'internship';
    case Consultant = 'consultant';
}
