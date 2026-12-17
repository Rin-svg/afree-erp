<?php

declare(strict_types=1);

namespace Afree\Sales\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Sales\Application\PrepareQuoteFromOpportunity;

/**
 * Listens to crm.opportunity_won.v1 and prepares a draft quote for the
 * customer of the won opportunity. Idempotent: a redelivered message is
 * applied only once.
 */
final class PrepareQuoteFromWonOpportunity implements EventListener
{
    public const string CONSUMER_NAME = 'sales.prepare_quote_from_won_opportunity';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly PrepareQuoteFromOpportunity $prepareQuote,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            ($this->prepareQuote)($event);
        });
    }
}
