<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Money;

/**
 * Rounding rules applied when an operation produces more precision than a
 * monetary amount can store (two decimal places).
 */
enum Rounding: string
{
    /** Round half away from zero: 0.005 -> 0.01, -0.005 -> -0.01. */
    case HalfUp = 'half_up';

    /** Banker's rounding: ties go to the nearest even cent. */
    case HalfEven = 'half_even';

    /** Truncate toward zero. */
    case Down = 'down';

    /** Round away from zero as soon as there is a remainder. */
    case Up = 'up';

    /** Refuse any operation that would lose precision. */
    case Unnecessary = 'unnecessary';
}
