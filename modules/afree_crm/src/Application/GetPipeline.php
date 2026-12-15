<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;

/**
 * Summarizes the pipeline of the current organization: for each stage, the
 * number of opportunities and their total and weighted amounts. Totals are
 * kept per currency: amounts in different currencies are never added up.
 */
final class GetPipeline
{
    /**
     * @return array{stages: list<array{stage: string, count: int, totals: list<array{currency: string, amount: string, weighted_amount: string}>}>, open_count: int}
     */
    public function __invoke(): array
    {
        /** @var array<string, array{count: int, totals: array<string, array{amount: Money, weighted: Money}>}> $stages */
        $stages = [];

        foreach (OpportunityStage::cases() as $stage) {
            $stages[$stage->value] = ['count' => 0, 'totals' => []];
        }

        foreach (Opportunity::query()->lazyById(500) as $opportunity) {
            /** @var Opportunity $opportunity */
            $bucket = &$stages[$opportunity->stage];
            $bucket['count']++;

            $money = $opportunity->money();
            $currency = $money->currency();
            $current = $bucket['totals'][$currency] ?? ['amount' => Money::zero($currency), 'weighted' => Money::zero($currency)];

            $bucket['totals'][$currency] = [
                'amount' => $current['amount']->plus($money),
                'weighted' => $current['weighted']->plus($opportunity->weightedMoney()),
            ];
            unset($bucket);
        }

        $result = [];
        $open = 0;

        foreach ($stages as $stage => $bucket) {
            ksort($bucket['totals']);

            $result[] = [
                'stage' => $stage,
                'count' => $bucket['count'],
                'totals' => array_map(static fn (array $total, string $currency): array => [
                    'currency' => $currency,
                    'amount' => $total['amount']->amount(),
                    'weighted_amount' => $total['weighted']->amount(),
                ], $bucket['totals'], array_keys($bucket['totals'])),
            ];

            if (OpportunityStage::from($stage)->isOpen()) {
                $open += $bucket['count'];
            }
        }

        return ['stages' => $result, 'open_count' => $open];
    }
}
