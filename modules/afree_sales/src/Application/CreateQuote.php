<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Sales\Contracts\Events\QuoteCreated;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesQuoteStatus;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Creates a draft quote with its customer (checked through the partners'
 * contract) and optional lines (products priced through the catalog
 * contracts). The quote number comes from the gapless document numbering of
 * the core. The quote, its lines, the outbox event and the audit entry live in
 * one transaction.
 */
final class CreateQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CustomerCheck $customers,
        private readonly SalesAmounts $amounts,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Quote
    {
        return $this->database->transaction(function () use ($data): Quote {
            $customer = $this->customers->assertActiveCustomer(is_string($data['customer_id'] ?? null) ? $data['customer_id'] : '');
            $currency = $this->amounts->currency($data['currency'] ?? null);
            $now = Carbon::now();
            $number = $this->numberer->next(new SequenceDefinition('sales.quote', 'DEV', SequenceReset::Yearly), $now);
            $validUntil = $data['valid_until'] ?? null;

            /** @var Quote $quote */
            $quote = Quote::query()->create([
                'number' => $number,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'status' => SalesQuoteStatus::Draft->value,
                'currency' => $currency,
                'subtotal' => '0.00',
                'tax_total' => '0.00',
                'total' => '0.00',
                'valid_until' => is_string($validUntil) && $validUntil !== '' ? $validUntil : null,
                'notes' => is_string($data['notes'] ?? null) && $data['notes'] !== '' ? $data['notes'] : null,
            ]);

            $lines = $data['lines'] ?? [];

            if (is_array($lines)) {
                foreach ($lines as $lineData) {
                    if (! is_array($lineData)) {
                        throw SalesInvalid::missingProduct();
                    }

                    /** @var array<string, mixed> $lineData */
                    $priced = $this->lineBuilder->price($customer->id, $currency, $lineData);
                    /** @var QuoteLine $line */
                    $line = QuoteLine::query()->create(['quote_id' => $quote->id, ...$priced->lineValues()]);
                }
            }

            $this->totals->recalculateQuote($quote);
            $quote->refresh();

            $this->events->publish(new QuoteCreated(
                $quote->id,
                $quote->number,
                $quote->customer_id,
                $quote->money()->amount(),
                $quote->currency,
            ));

            $this->audit->record('sales.quote.created', 'afreesales_quote', $quote->id, [
                'after' => $quote->only(['number', 'customer_id', 'status', 'currency', 'total']),
            ]);

            return $quote;
        });
    }
}
