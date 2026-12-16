<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Illuminate\Database\ConnectionInterface;

/** Removes a line from a draft quote and recomputes its totals. */
final class RemoveQuoteLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $quoteId, string $lineId): void
    {
        $this->database->transaction(function () use ($quoteId, $lineId): void {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->isEditable()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'remove line');
            }

            $line = $this->records->quoteLine($quote, $lineId, lock: true);
            $line->delete();
            $this->totals->recalculateQuote($quote);

            $this->audit->record('sales.quote.line_removed', 'afreesales_quote_line', $lineId, [
                'before' => ['quote_id' => $quote->id, 'product_id' => $line->product_id, 'quantity' => $line->quantity],
            ]);
        });
    }
}
