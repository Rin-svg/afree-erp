<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Sales\Contracts\Events\QuoteAccepted;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Quote;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** The customer accepted a sent quote; it can now be converted into an order. */
final class AcceptQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $quoteId): Quote
    {
        return $this->database->transaction(function () use ($quoteId): Quote {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->canDecide()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'accept');
            }

            $before = $quote->status;
            $quote->status = SalesQuoteStatus::Accepted->value;
            $quote->accepted_at = Carbon::now();
            $quote->save();

            $this->events->publish(new QuoteAccepted(
                $quote->id,
                $quote->number,
                $quote->customer_id,
                $quote->money()->amount(),
                $quote->currency,
            ));

            $this->audit->record('sales.quote.accepted', 'afreesales_quote', $quote->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $quote->status],
            ]);

            return $quote;
        });
    }
}
