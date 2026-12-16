<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Sends a draft quote to the customer. It must contain at least one line. */
final class SendQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $quoteId): Quote
    {
        return $this->database->transaction(function () use ($quoteId): Quote {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->canSend()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'send');
            }

            if (! QuoteLine::query()->where('quote_id', $quote->id)->exists()) {
                throw SalesInvalid::noLines();
            }

            $before = $quote->status;
            $quote->status = SalesQuoteStatus::Sent->value;
            $quote->sent_at = Carbon::now();
            $quote->save();

            $this->audit->record('sales.quote.sent', 'afreesales_quote', $quote->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $quote->status],
            ]);

            return $quote;
        });
    }
}
