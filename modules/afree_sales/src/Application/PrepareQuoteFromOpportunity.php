<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Infrastructure\Quote;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Log;

/**
 * Turns a won CRM opportunity (event crm.opportunity_won.v1) into a draft
 * quote for its customer, so the salesperson only has to add the lines. The
 * quote keeps the opportunity id; an opportunity never yields two quotes.
 *
 * The CRM is reached through its event only: no class or table of afree_crm
 * is used. When the customer can no longer receive a quote (archived in the
 * meantime), nothing is created and the event is acknowledged.
 */
final class PrepareQuoteFromOpportunity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CreateQuote $createQuote,
    ) {}

    public function __invoke(EventEnvelope $event): ?Quote
    {
        $opportunityId = $event->payload['opportunity_id'] ?? null;
        $customerId = $event->payload['partner_id'] ?? null;

        if (! is_string($opportunityId) || $opportunityId === '' || ! is_string($customerId) || $customerId === '') {
            return null;
        }

        if (Quote::query()->where('crm_opportunity_id', $opportunityId)->exists()) {
            return null;
        }

        $title = is_string($event->payload['title'] ?? null) ? $event->payload['title'] : '';
        $amount = is_string($event->payload['amount'] ?? null) ? $event->payload['amount'] : '0.00';
        $currency = is_string($event->payload['currency'] ?? null) ? $event->payload['currency'] : null;

        try {
            return $this->database->transaction(function () use ($opportunityId, $customerId, $title, $amount, $currency): Quote {
                $quote = ($this->createQuote)([
                    'customer_id' => $customerId,
                    'currency' => $currency,
                    'notes' => __('sales::ui.quotes.from_crm_notes', ['title' => $title, 'amount' => $amount.' '.($currency ?? '')]),
                ]);

                $quote->crm_opportunity_id = $opportunityId;
                $quote->save();

                return $quote;
            });
        } catch (SalesInvalid $e) {
            Log::warning('Devis non préparé pour une opportunité CRM gagnée.', [
                'opportunity_id' => $opportunityId,
                'customer_id' => $customerId,
                'reason' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
