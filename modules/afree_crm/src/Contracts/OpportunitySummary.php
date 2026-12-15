<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts;

use Afree\Base\Contracts\Money\Money;

/**
 * Read-only view of an opportunity, safe to hand over to other modules
 * through the OpportunityDirectory contract. It never exposes the Eloquent
 * model.
 */
final readonly class OpportunitySummary
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $partnerId,
        public string $stage,
        public Money $amount,
        public int $probability,
    ) {}

    public function isWon(): bool
    {
        return $this->stage === 'won';
    }
}
