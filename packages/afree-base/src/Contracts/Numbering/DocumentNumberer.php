<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Numbering;

use Afree\Base\Contracts\Organizations\MissingOrganizationContext;
use DateTimeInterface;
use Illuminate\Database\QueryException;

/**
 * Hands out gapless document numbers per organization, sequence and period.
 *
 * Must be called inside the transaction that stores the document: the
 * counter row stays locked until that transaction ends, so concurrent
 * documents are numbered one after the other, and a rollback gives the
 * number back. Keep that transaction short; it serializes every document of
 * the same sequence.
 */
interface DocumentNumberer
{
    /**
     * @param  DateTimeInterface|null  $documentDate  selects the period (defaults to now)
     *
     * @throws NumberingRequiresTransaction
     * @throws MissingOrganizationContext
     * @throws QueryException when the counter cannot be locked (lock timeout, deadlock)
     */
    public function next(SequenceDefinition $sequence, ?DateTimeInterface $documentDate = null): string;
}
