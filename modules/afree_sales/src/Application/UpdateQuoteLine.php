<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\QuoteLine;
use Illuminate\Database\ConnectionInterface;

/** Updates a line of a draft quote (product, quantity or unit price). */
final class UpdateQuoteLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $quoteId, string $lineId, array $data): QuoteLine
    {
        return $this->database->transaction(function () use ($quoteId, $lineId, $data): QuoteLine {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->isEditable()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'update line');
            }

            $line = $this->records->quoteLine($quote, $lineId, lock: true);
            $previous = new PricedLine(
                productId: $line->product_id,
                sku: $line->sku,
                name: $line->name,
                unitId: $line->unit_id,
                isStorable: (bool) $line->is_storable,
                quantity: (string) $line->quantity,
                unitPrice: bcadd((string) $line->unit_price, '0', 2),
                taxRate: (string) $line->tax_rate,
                totalExclTax: bcadd((string) $line->total_excl_tax, '0', 2),
                totalTax: bcadd((string) $line->total_tax, '0', 2),
                totalInclTax: bcadd((string) $line->total_incl_tax, '0', 2),
            );

            $priced = $this->lineBuilder->price($quote->customer_id, $quote->currency, $data, $previous);
            $line->fill($priced->lineValues());
            $line->save();
            $this->totals->recalculateQuote($quote);

            $this->audit->record('sales.quote.line_updated', 'afreesales_quote_line', $line->id, [
                'after' => $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'total_incl_tax']),
            ]);

            return $line;
        });
    }
}
