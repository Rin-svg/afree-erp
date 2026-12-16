<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\QuoteLine;
use Illuminate\Database\ConnectionInterface;

/** Adds a product line to a draft quote and recomputes its totals. */
final class AddQuoteLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $quoteId, array $data): QuoteLine
    {
        return $this->database->transaction(function () use ($quoteId, $data): QuoteLine {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->isEditable()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'add line');
            }

            $priced = $this->lineBuilder->price($quote->customer_id, $quote->currency, $data);

            /** @var QuoteLine $line */
            $line = QuoteLine::query()->create(['quote_id' => $quote->id, ...$priced->lineValues()]);
            $this->totals->recalculateQuote($quote);

            $this->audit->record('sales.quote.line_added', 'afreesales_quote_line', $line->id, [
                'after' => $line->only(['quote_id', 'product_id', 'sku', 'quantity', 'unit_price', 'total_incl_tax']),
            ]);

            return $line;
        });
    }
}
