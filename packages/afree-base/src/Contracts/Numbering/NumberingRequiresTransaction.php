<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Numbering;

use LogicException;

/**
 * A number taken outside a transaction would be committed immediately and
 * lost if storing the document then failed, leaving a gap.
 */
final class NumberingRequiresTransaction extends LogicException
{
    public static function forSequence(string $key): self
    {
        return new self("Document numbers for [{$key}] must be taken inside the transaction that stores the document.");
    }
}
