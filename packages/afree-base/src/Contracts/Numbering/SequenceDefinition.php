<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Numbering;

use InvalidArgumentException;

/**
 * Describes a document numbering sequence, for example customer invoices:
 *
 *     new SequenceDefinition('billing.invoice', 'FAC', SequenceReset::Yearly)
 *     // FAC-2026-00001, FAC-2026-00002, ...
 */
final readonly class SequenceDefinition
{
    public function __construct(
        public string $key,
        public string $prefix,
        public SequenceReset $reset = SequenceReset::Yearly,
        public int $padding = 5,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $key) !== 1 || strlen($key) > 64) {
            throw new InvalidArgumentException("Invalid sequence key [{$key}]: expected \"<module>.<document>\".");
        }

        if (preg_match('/^[A-Z][A-Z0-9]{0,9}$/', $prefix) !== 1) {
            throw new InvalidArgumentException("Invalid sequence prefix [{$prefix}].");
        }

        if ($padding < 1 || $padding > 12) {
            throw new InvalidArgumentException('Sequence padding must be between 1 and 12.');
        }
    }

    public function format(string $period, int $number): string
    {
        $parts = [$this->prefix];

        if ($period !== '') {
            $parts[] = $period;
        }

        $parts[] = str_pad((string) $number, $this->padding, '0', STR_PAD_LEFT);

        return implode('-', $parts);
    }
}
