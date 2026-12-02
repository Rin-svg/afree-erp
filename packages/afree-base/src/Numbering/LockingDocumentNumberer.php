<?php

declare(strict_types=1);

namespace Afree\Base\Numbering;

use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\NumberingRequiresTransaction;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use DateTimeInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Gapless numbering with a row lock on the counter:
 *
 * 1. INSERT ... ON CONFLICT DO NOTHING creates the counter of a new period
 *    (a concurrent creator waits on the primary key, then does nothing);
 * 2. SELECT ... FOR UPDATE locks the counter until the caller's transaction
 *    ends, so a concurrent caller waits instead of reading the same value;
 * 3. the incremented value is written in the same transaction, so a
 *    rollback of the document also rolls back the counter.
 */
final class LockingDocumentNumberer implements DocumentNumberer
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    /**
     * @throws QueryException when the counter cannot be locked (lock timeout, deadlock)
     */
    public function next(SequenceDefinition $sequence, ?DateTimeInterface $documentDate = null): string
    {
        if ($this->database->transactionLevel() === 0) {
            throw NumberingRequiresTransaction::forSequence($sequence->key);
        }

        $organizationId = $this->organizations->require();
        $period = $sequence->reset->period($documentDate ?? Carbon::now());
        $key = [
            'organization_id' => $organizationId,
            'sequence_key' => $sequence->key,
            'period' => $period,
        ];

        $this->database->table('base_document_sequences')->insertOrIgnore([
            ...$key,
            'last_number' => 0,
            'updated_at' => Carbon::now(),
        ]);

        $current = $this->database->table('base_document_sequences')
            ->where($key)
            ->lockForUpdate()
            ->value('last_number');

        if ($current === null) {
            throw new RuntimeException("Counter for [{$sequence->key}] could not be read.");
        }

        $next = (int) $current + 1;

        $this->database->table('base_document_sequences')->where($key)->update([
            'last_number' => $next,
            'updated_at' => Carbon::now(),
        ]);

        return $sequence->format($period, $next);
    }
}
