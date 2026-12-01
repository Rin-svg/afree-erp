<?php

declare(strict_types=1);

namespace Afree\Base\Modules;

enum ModuleState: string
{
    case Discovered = 'discovered';
    case Installed = 'installed';
    case Active = 'active';
    case Disabled = 'disabled';
    case Error = 'error';
}
