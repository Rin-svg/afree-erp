<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Notifications\NotificationRuleEvaluator;

/**
 * Reçoit inventory.stock_level_low.v1 et déclenche les règles « stock sous le seuil ».
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class NotifyStockLevelLow implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.notify_stock_level_low';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly NotificationRuleEvaluator $rules,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->rules->onStockLevelLow($event);
        });
    }
}
