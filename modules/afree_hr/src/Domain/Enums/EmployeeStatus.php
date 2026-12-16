<?php

declare(strict_types=1);

namespace Afree\Hr\Domain\Enums;

enum EmployeeStatus: string
{
    case Active = 'active';
    case Terminated = 'terminated';
}
