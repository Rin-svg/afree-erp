<?php

declare(strict_types=1);

namespace Afree\Service\Domain;

enum InterventionStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
