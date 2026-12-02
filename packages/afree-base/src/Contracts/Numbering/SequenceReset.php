<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Numbering;

use DateTimeInterface;

enum SequenceReset: string
{
    /** FAC-00042: one counter for the life of the organization. */
    case Never = 'never';

    /** FAC-2026-00042: the counter restarts every calendar year. */
    case Yearly = 'yearly';

    /** FAC-202612-00042: the counter restarts every month. */
    case Monthly = 'monthly';

    public function period(DateTimeInterface $date): string
    {
        return match ($this) {
            self::Never => '',
            self::Yearly => $date->format('Y'),
            self::Monthly => $date->format('Ym'),
        };
    }
}
