<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Sales\Contracts\Events\QuoteRejected;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Quote;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** The customer rejected a sent quote. */
final class RejectQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $quoteId, ?string $reason = null): Quote
    {
        return $this->database->transaction(function () use ($quoteId, $reason): Quote {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->canDecide()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'reject');
            }

            $reason = $reason !== null ? trim($reason) : '';
            $before = $quote->status;
            $quote->status = SalesQuoteStatus::Rejected->value;
            $quote->rejection_reason = $reason !== '' ? $reason : null;
            $quote->rejected_at = Carbon::now();
            $quote->save();

            $this->events->publish(new QuoteRejected($quote->id, $quote->number, $quote->rejection_reason));

            $this->audit->record('sales.quote.rejected', 'afreesales_quote', $quote->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $quote->status, 'rejection_reason' => $quote->rejection_reason],
            ]);

            return $quote;
        });
    }
}
