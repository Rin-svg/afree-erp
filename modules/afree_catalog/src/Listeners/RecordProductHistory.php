<?php

declare(strict_types=1);

namespace Afree\Catalog\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Catalog\Application\History\ProductHistoryRecorder;

/**
 * Alimente catalog_product_history à partir des 4 événements du catalogue.
 * Déclaré dans module.json (events.subscribes) et idempotent : un message livré deux fois n'écrit qu'une ligne.
 */
final class RecordProductHistory implements EventListener
{
    public const string CONSUMER_NAME = 'catalog.record_product_history';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly ProductHistoryRecorder $productHistoryRecorder,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->productHistoryRecorder->record($event);
        });
    }
}
