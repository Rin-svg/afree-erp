<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\Quote;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Updates the header of a draft quote (customer, validity date, notes). */
final class UpdateQuote
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly CustomerCheck $customers,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $quoteId, array $data): Quote
    {
        return $this->database->transaction(function () use ($quoteId, $data): Quote {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->isEditable()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'update');
            }

            $before = $quote->only(['customer_id', 'valid_until', 'notes']);

            if (is_string($data['customer_id'] ?? null) && $data['customer_id'] !== '') {
                $customer = $this->customers->assertActiveCustomer($data['customer_id']);
                $quote->customer_id = $customer->id;
                $quote->customer_name = $customer->name;
            }

            if (array_key_exists('valid_until', $data)) {
                $quote->valid_until = is_string($data['valid_until']) && $data['valid_until'] !== ''
                    ? Carbon::parse($data['valid_until'])
                    : null;
            }

            if (array_key_exists('notes', $data)) {
                $quote->notes = is_string($data['notes']) && $data['notes'] !== '' ? $data['notes'] : null;
            }

            $quote->save();

            $this->audit->record('sales.quote.updated', 'afreesales_quote', $quote->id, [
                'before' => $before,
                'after' => $quote->only(['customer_id', 'valid_until', 'notes']),
            ]);

            return $quote;
        });
    }
}
