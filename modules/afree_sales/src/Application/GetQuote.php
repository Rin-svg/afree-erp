<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Infrastructure\Quote;

/** Returns one quote of the current organization or a not-found error. */
final class GetQuote
{
    public function __construct(private readonly SalesRecords $records) {}

    public function __invoke(string $quoteId): Quote
    {
        return $this->records->quote($quoteId);
    }
}
