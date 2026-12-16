<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Quote;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Cancels a draft or sent quote. */
final class CancelQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $quoteId, ?string $reason = null): Quote
    {
        return $this->database->transaction(function () use ($quoteId, $reason): Quote {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->canCancel()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'cancel');
            }

            $reason = $reason !== null ? trim($reason) : '';
            $before = $quote->status;
            $quote->status = SalesQuoteStatus::Cancelled->value;
            $quote->cancel_reason = $reason !== '' ? $reason : null;
            $quote->cancelled_at = Carbon::now();
            $quote->save();

            $this->audit->record('sales.quote.cancelled', 'afreesales_quote', $quote->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $quote->status, 'cancel_reason' => $quote->cancel_reason],
            ]);

            return $quote;
        });
    }
}
